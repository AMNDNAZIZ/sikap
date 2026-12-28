<?php

namespace App\Controllers\Siswa;

use App\Controllers\BaseController;
use App\Models\BkAppointmentModel;
use App\Models\BkCareerModel;
use App\Models\StudentModel;

class Counseling extends BaseController
{
    protected $appointmentModel;
    protected $studentModel;
    protected $careerModel;

    public function __construct()
    {
        $this->appointmentModel = new BkAppointmentModel();
        $this->studentModel     = new StudentModel();
        $this->careerModel      = new BkCareerModel();
    }

    /**
     * Ambil student_id dari session — ikuti pola controller siswa lainnya di ESPATA.
     */
    private function getStudentId(): ?int
    {
        $user = session()->get('user');
        return $user['student_id'] ?? $user['related_id'] ?? null;
    }

    public function index()
    {
        $studentId = $this->getStudentId();

        if (!$studentId) {
            return redirect()->back()->with('error', 'Data siswa tidak ditemukan. Silakan login ulang.');
        }

        $student       = $this->studentModel->find($studentId);
        $careerProfile = $this->careerModel->getByStudent($studentId);

        // Ambil daftar pembina konseling (Wali Kelas & Guru BK terplot TA aktif) untuk kelas aktif siswa
        $counselors  = [];
        $schoolLevel = 1;
        $hasBk       = false;
        $hasHomeroom = false;
        try {
            $resolver    = new \App\Libraries\NotificationRecipientResolver();
            $allowed     = $resolver->getAllowedCounselingTeacherIds($studentId);
            $schoolLevel = (int) $allowed['school_level'];
            $db          = \Config\Database::connect();

            $teacherIds = $allowed['all'];
            $teacherMap = [];
            if (!empty($teacherIds)) {
                $tRows = $db->table('teachers')
                    ->select('id, name')
                    ->whereIn('id', $teacherIds)
                    ->where('is_active', 1)
                    ->get()->getResultArray();
                foreach ($tRows as $tr) {
                    $teacherMap[(int) $tr['id']] = $tr['name'];
                }
            }

            if ($schoolLevel === 1) {
                // SD: utamakan Wali Kelas dulu, Guru BK hanya jika memang diplot untuk kelas ini
                foreach ($allowed['homeroom'] as $tId) {
                    if (isset($teacherMap[$tId])) {
                        $counselors[] = [
                            'teacher_id' => $tId,
                            'name'       => $teacherMap[$tId],
                            'role_label' => 'Wali Kelas',
                            'role_type'  => 'homeroom',
                        ];
                        $hasHomeroom = true;
                    }
                }
                foreach ($allowed['bk'] as $tId) {
                    if (isset($teacherMap[$tId]) && !in_array($tId, array_column($counselors, 'teacher_id'), true)) {
                        $counselors[] = [
                            'teacher_id' => $tId,
                            'name'       => $teacherMap[$tId],
                            'role_label' => 'Guru BK',
                            'role_type'  => 'bk',
                        ];
                        $hasBk = true;
                    }
                }
            } else {
                // SMP/SMA: utamakan Guru BK dulu, kemudian Wali Kelas sebagai opsi spesifik
                foreach ($allowed['bk'] as $tId) {
                    if (isset($teacherMap[$tId])) {
                        $counselors[] = [
                            'teacher_id' => $tId,
                            'name'       => $teacherMap[$tId],
                            'role_label' => 'Guru BK',
                            'role_type'  => 'bk',
                        ];
                        $hasBk = true;
                    }
                }
                foreach ($allowed['homeroom'] as $tId) {
                    if (isset($teacherMap[$tId]) && !in_array($tId, array_column($counselors, 'teacher_id'), true)) {
                        $counselors[] = [
                            'teacher_id' => $tId,
                            'name'       => $teacherMap[$tId],
                            'role_label' => 'Wali Kelas',
                            'role_type'  => 'homeroom',
                        ];
                        $hasHomeroom = true;
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('error', '[Siswa\Counseling::index] Gagal memuat daftar konselor: ' . $e->getMessage());
        }

        $data = [
            'title'         => 'Layanan Bimbingan Konseling',
            'appointments'  => $this->appointmentModel->getStudentAppointments($studentId),
            'student'       => $student,
            'careerProfile' => $careerProfile,
            'counselors'    => $counselors,
            'schoolLevel'   => $schoolLevel,
            'hasBk'         => $hasBk,
            'hasHomeroom'   => $hasHomeroom,
        ];

        return view('siswa/counseling/index', $data);
    }

    public function store()
    {
        $studentId = $this->getStudentId();

        if (!$studentId) {
            return redirect()->back()->with('error', 'Data siswa tidak ditemukan. Silakan login ulang.');
        }

        $topic       = trim((string) $this->request->getPost('topic'));
        $datetimeRaw = $this->request->getPost('proposed_date');

        if ($topic === '') {
            return redirect()->back()->withInput()->with('error', 'Topik atau keluhan wajib diisi.');
        }

        $requestedDate = $datetimeRaw ? date('Y-m-d', strtotime($datetimeRaw)) : null;
        $requestedTime = $datetimeRaw ? date('H:i:s', strtotime($datetimeRaw)) : null;

        $targetRaw          = trim((string) $this->request->getPost('counselor_teacher_id'));
        $includeHomeroom    = false;
        $preferredTeacherId = 0;

        if ($targetRaw === 'bk_and_homeroom') {
            $includeHomeroom = true;
        } elseif ($targetRaw !== '' && ctype_digit($targetRaw)) {
            $preferredTeacherId = (int) $targetRaw;
        }

        $resolver = new \App\Libraries\NotificationRecipientResolver();
        $allowed  = $resolver->getAllowedCounselingTeacherIds($studentId);

        // Validasi anti-IDOR: bila siswa memilih satu guru tertentu, pastikan memang Wali Kelas / Guru BK kelasnya
        if ($preferredTeacherId > 0 && !in_array($preferredTeacherId, $allowed['all'], true)) {
            return redirect()->back()->withInput()->with('error', 'Guru tujuan yang dipilih tidak sesuai dengan kelas Anda.');
        }

        // Ambil user_id aktif (mendukung teachers.user_id maupun users.related_id)
        $counselorUserId = null;
        if ($preferredTeacherId > 0) {
            $counselorUserId = $resolver->resolveUserIdForTeacher($preferredTeacherId);
        }

        $data = [
            'student_id'     => $studentId,
            'counselor_id'   => $counselorUserId,
            'topic'          => mb_substr($topic, 0, 150),
            'requested_date' => $requestedDate,
            'requested_time' => $requestedTime,
            'status'         => 'Pending',
        ];

        $this->appointmentModel->insert($data);
        $insertId = $this->appointmentModel->getInsertID();

        // Notifikasi ke penerima sah sesuai jenjang (topik dirahasiakan, DILARANG ke Admin / guru lain)
        try {
            helper('notification');
            $recipients = $resolver->resolveCounselingRecipients(
                $studentId,
                null,
                $preferredTeacherId > 0 ? $preferredTeacherId : null,
                $includeHomeroom
            );

            // Filter ketat: pastikan hanya akun Guru aktif (role_id = 3)
            if (!empty($recipients)) {
                $db = \Config\Database::connect();
                $teacherUsers = $db->table('users')
                    ->select('id')
                    ->whereIn('id', $recipients)
                    ->where('role_id', 3)
                    ->where('is_active', 1)
                    ->get()->getResultArray();
                $recipients = array_values(array_unique(array_filter(array_map('intval', array_column($teacherUsers, 'id')))));
            }

            $student     = (new \App\Models\StudentModel())->find($studentId);
            $studentName = $student['name'] ?? 'Siswa';
            $title       = 'Pengajuan Janji Temu BK: ' . $studentName;
            $msg         = 'Siswa telah mengajukan permohonan janji temu konseling. Silakan buka menu Janji Temu untuk memverifikasi jadwal.';
            $url         = base_url('admin/counseling-appointment');

            if (!empty($recipients)) {
                notify_users($recipients, 'info', $title, $msg, $url, 'bk_appointment', $insertId ?: null);
            } else {
                log_message('warning', "[Siswa\Counseling::store] Belum ada Wali Kelas atau Guru BK terkonfigurasi untuk siswa ID {$studentId}. Notifikasi tidak dikirim.");
            }
        } catch (\Throwable $e) {
            log_message('error', '[Siswa\Counseling::store] Gagal kirim notif: ' . $e->getMessage());
        }

        $targetLabel = ((int) $allowed['school_level'] === 1 && empty($allowed['bk'])) ? 'Wali Kelas' : 'Guru BK / Wali Kelas';
        return redirect()->to(base_url('siswa/counseling'))->with('success', "Pengajuan janji temu berhasil dikirim. Menunggu konfirmasi dari {$targetLabel}.");
    }

    public function cancel($id)
    {
        $studentId   = $this->getStudentId();
        $appointment = $this->appointmentModel->find($id);

        if ($appointment && (int)$appointment['student_id'] === (int)$studentId && $appointment['status'] == 'Pending') {
            $this->appointmentModel->delete($id);
            return redirect()->to(base_url('siswa/counseling'))->with('success', 'Pengajuan berhasil dibatalkan.');
        }

        return redirect()->to(base_url('siswa/counseling'))->with('error', 'Pengajuan tidak dapat dibatalkan.');
    }

    // ─── Angket Karir ────────────────────────────────────────
    public function career()
    {
        $studentId     = $this->getStudentId();
        $careerProfile = $this->careerModel->getByStudent($studentId);

        return view('siswa/counseling/career', [
            'title'         => 'Angket Penelusuran Karir & Minat Bakat',
            'careerProfile' => $careerProfile,
        ]);
    }

    public function saveCareer()
    {
        $studentId = $this->getStudentId();

        if (!$studentId) {
            return redirect()->back()->with('error', 'Data siswa tidak ditemukan.');
        }

        $data = [
            'student_id'          => $studentId,
            'post_graduate_plan'  => $this->request->getPost('post_graduate_plan'),
            'university_target'   => $this->request->getPost('university_target'),
            'major_interest'      => $this->request->getPost('major_interest'),
            'hobby'               => $this->request->getPost('hobby'),
            'talent'              => $this->request->getPost('talent'),
            'favorite_subject'    => $this->request->getPost('favorite_subject'),
            'dream_job'           => $this->request->getPost('dream_job'),
            'family_income'       => $this->request->getPost('family_income'),
            'family_support'      => $this->request->getPost('family_support') ? 1 : 0,
            'motivation'          => $this->request->getPost('motivation'),
            'filled_at'           => date('Y-m-d H:i:s'),
        ];

        $existing = $this->careerModel->getByStudent($studentId);

        if ($existing) {
            $this->careerModel->update($existing['id'], $data);
        } else {
            $this->careerModel->insert($data);
        }

        return redirect()->to(base_url('siswa/counseling'))->with('success', 'Angket penelusuran karir berhasil disimpan. Terima kasih!');
    }
}
