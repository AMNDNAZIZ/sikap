<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\NotificationRecipientResolver;
use App\Models\BkAppointmentModel;

class CounselingAppointment extends BaseController
{
    protected $appointmentModel;
    protected NotificationRecipientResolver $resolver;

    public function __construct()
    {
        $this->appointmentModel = new BkAppointmentModel();
        $this->resolver         = new NotificationRecipientResolver();
    }

    public function index()
    {
        $user  = session()->get('user') ?? [];
        $scope = $this->resolver->getCounselingAppointmentScope($user);

        if (!$scope['allowed']) {
            return view('admin/counseling_appointment/index', [
                'title'            => 'Manajemen Janji Temu Konseling',
                'appointments'     => [],
                'accessRestricted' => true,
            ]);
        }

        $allAppointments = $this->appointmentModel->getAppointmentsWithDetails();

        // Kumpulkan appointment ID di mana guru login memang tercatat sebagai penerima notifikasi sah
        // (menangani kasus SMP/SMA saat siswa secara eksplisit memilih "Guru BK & Wali Kelas")
        $notifiedAppointmentIds = [];
        $db = \Config\Database::connect();
        if ($db->tableExists('notifications') && $scope['user_id'] > 0) {
            $nRows = $db->table('notifications')
                ->select('related_id')
                ->where('user_id', $scope['user_id'])
                ->where('related_type', 'bk_appointment')
                ->where('related_id IS NOT NULL', null, false)
                ->get()->getResultArray();
            $notifiedAppointmentIds = array_values(array_unique(array_filter(array_map('intval', array_column($nRows, 'related_id')))));
        }

        $visibleAppointments = [];
        foreach ($allAppointments as $row) {
            $studentClassId = !empty($row['student_class_id']) ? (int) $row['student_class_id'] : null;
            $apptId         = (int) ($row['id'] ?? 0);
            $counselorId    = (int) ($row['counselor_id'] ?? 0);

            if ($this->resolver->canUserAccessAppointment($user, $row, $studentClassId)) {
                $visibleAppointments[] = $row;
            } elseif ($counselorId === 0 && in_array($apptId, $notifiedAppointmentIds, true)) {
                $visibleAppointments[] = $row;
            }
        }

        return view('admin/counseling_appointment/index', [
            'title'            => 'Manajemen Janji Temu Konseling',
            'appointments'     => $visibleAppointments,
            'accessRestricted' => false,
        ]);
    }

    public function updateStatus($id)
    {
        $user        = session()->get('user') ?? [];
        $appointment = $this->appointmentModel->find($id);

        if (!$appointment) {
            return redirect()->to(base_url('admin/counseling-appointment'))->with('error', 'Janji temu tidak ditemukan.');
        }

        if (!$this->canManageAppointment($user, $appointment)) {
            return redirect()->to(base_url('admin/counseling-appointment'))->with('error', 'Anda tidak memiliki hak akses untuk memproses janji temu siswa ini.');
        }

        $status      = (string) $this->request->getPost('status');
        $allowedStat = ['Pending', 'Approved', 'Rejected', 'Completed'];
        if (!in_array($status, $allowedStat, true)) {
            return redirect()->to(base_url('admin/counseling-appointment'))->with('error', 'Status janji temu tidak valid.');
        }

        $datetimeRaw = $this->request->getPost('proposed_date');

        $updateData = [
            'status'       => $status,
            'counselor_id' => (int) ($user['id'] ?? 0),
        ];

        // Split datetime-local input ke requested_date + requested_time
        if ($datetimeRaw) {
            $updateData['requested_date'] = date('Y-m-d', strtotime($datetimeRaw));
            $updateData['requested_time'] = date('H:i:s', strtotime($datetimeRaw));
        }

        $this->appointmentModel->update($id, $updateData);

        // Notifikasi ke Siswa dan Orang Tua
        try {
            helper('notification');
            $dateStr = !empty($updateData['requested_date']) ? date('d M Y', strtotime($updateData['requested_date'])) : (!empty($appointment['requested_date']) ? date('d M Y', strtotime($appointment['requested_date'])) : '');
            $timeStr = !empty($updateData['requested_time']) ? substr($updateData['requested_time'], 0, 5) : (!empty($appointment['requested_time']) ? substr($appointment['requested_time'], 0, 5) : '');
            $jadwalStr = $dateStr ? " · Jadwal: {$dateStr} {$timeStr} WIB" : '';

            notify_student_and_parents(
                (int) $appointment['student_id'],
                'info',
                'Janji Temu BK: ' . ucfirst($status),
                "Topik: {$appointment['topic']}{$jadwalStr} · Status: {$status}",
                base_url('siswa/counseling'),
                'bk_appointment',
                (int) $id
            );
        } catch (\Throwable $e) {
            log_message('error', '[CounselingAppointment::updateStatus] Gagal kirim notif: ' . $e->getMessage());
        }

        return redirect()->to(base_url('admin/counseling-appointment'))->with('success', 'Status janji temu berhasil diperbarui.');
    }

    public function delete($id)
    {
        $user        = session()->get('user') ?? [];
        $appointment = $this->appointmentModel->find($id);

        if (!$appointment) {
            return redirect()->to(base_url('admin/counseling-appointment'))->with('error', 'Janji temu tidak ditemukan.');
        }

        if (!$this->canManageAppointment($user, $appointment)) {
            return redirect()->to(base_url('admin/counseling-appointment'))->with('error', 'Anda tidak memiliki hak akses untuk menghapus janji temu siswa ini.');
        }

        $this->appointmentModel->delete($id);
        return redirect()->to(base_url('admin/counseling-appointment'))->with('success', 'Janji temu berhasil dihapus.');
    }

    /**
     * Validasi otorisasi sebelum memproses/menghapus 1 baris janji temu.
     */
    private function canManageAppointment(array $user, array $appointment): bool
    {
        if ($this->resolver->canUserAccessAppointment($user, $appointment)) {
            return true;
        }

        // Kasus SMP/SMA saat siswa memilih "Guru BK & Wali Kelas" (counselor_id = null)
        $userId      = (int) ($user['id'] ?? 0);
        $counselorId = (int) ($appointment['counselor_id'] ?? 0);
        $apptId      = (int) ($appointment['id'] ?? 0);

        if ($counselorId === 0 && $userId > 0 && $apptId > 0 && (int) ($user['role_id'] ?? 0) === 3) {
            $db = \Config\Database::connect();
            if ($db->tableExists('notifications')) {
                return (bool) $db->table('notifications')
                    ->where('user_id', $userId)
                    ->where('related_type', 'bk_appointment')
                    ->where('related_id', $apptId)
                    ->countAllResults();
            }
        }

        return false;
    }
}
