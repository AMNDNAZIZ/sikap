<?php

namespace App\Database\Migrations;

use App\Libraries\NotificationRecipientResolver;
use CodeIgniter\Database\Migration;

/**
 * Membersihkan notifikasi Pengajuan Janji Temu BK bawaan kode lama:
 * 1. Menghapus notifikasi pengajuan BK yang terkirim ke Admin / Kepala Sekolah (role_id 1 & 2)
 *    maupun peringatan sistem lama "[Pemberitahuan Sistem] Penugasan Pembina Siswa Belum Diatur".
 * 2. Menghapus notifikasi pengajuan BK yang terkirim ke Guru (role_id = 3) yang bukan
 *    Wali Kelas / Guru BK sah dari siswa terkait, atau jika data janji temunya sudah tidak ada.
 * 3. Menyamarkan teks pesan lama ("Topik: ...") yang masih tersisa pada penerima sah menjadi
 *    pesan standar tanpa membocorkan isi curhat siswa.
 * 4. Tidak menyentuh notifikasi milik Siswa (role_id = 5) dan Orang Tua (role_id = 4).
 */
class CleanupLegacyBkAppointmentNotifications extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('notifications') || !$this->db->tableExists('users')) {
            return;
        }

        // Ambil seluruh notifikasi pengajuan BK (kecuali balasan status untuk Siswa & Orang Tua)
        $rows = $this->db->table('notifications n')
            ->select('n.id, n.user_id, n.title, n.message, n.related_id, u.role_id, u.related_id as u_related_id, u.related_type as u_related_type')
            ->join('users u', 'u.id = n.user_id', 'left')
            ->where('n.related_type', 'bk_appointment')
            ->groupStart()
                ->like('n.title', 'Pengajuan Janji Temu BK:', 'after')
                ->orWhere('n.title', '[Pemberitahuan Sistem] Penugasan Pembina Siswa Belum Diatur')
            ->groupEnd()
            ->get()
            ->getResultArray();

        if (empty($rows)) {
            return;
        }

        $hasAppointments = $this->db->tableExists('bk_appointments');
        $resolver        = new NotificationRecipientResolver($this->db);

        // Cache data appointment agar tidak query berulang (hindari N+1)
        $apptIds = array_values(array_unique(array_filter(array_map(
            static fn($r) => (int) ($r['related_id'] ?? 0),
            $rows
        ))));
        $apptMap = [];
        if ($hasAppointments && !empty($apptIds)) {
            $apptRows = $this->db->table('bk_appointments')
                ->select('id, student_id, counselor_id')
                ->whereIn('id', $apptIds)
                ->get()
                ->getResultArray();
            foreach ($apptRows as $ar) {
                $apptMap[(int) $ar['id']] = $ar;
            }
        }

        // Cache resolusi penerima per student_id
        $studentRecipientCache = [];
        $idsToDelete           = [];
        $idsToSanitizeMessage  = [];
        $safeMessage           = 'Siswa telah mengajukan permohonan janji temu konseling. Silakan buka menu Janji Temu untuk memverifikasi jadwal.';

        foreach ($rows as $n) {
            $notifId = (int) $n['id'];
            $userId  = (int) ($n['user_id'] ?? 0);
            $roleId  = (int) ($n['role_id'] ?? 0);
            $title   = (string) ($n['title'] ?? '');
            $message = (string) ($n['message'] ?? '');
            $apptId  = (int) ($n['related_id'] ?? 0);

            // Jangan pernah sentuh notifikasi milik Siswa (5) atau Orang Tua (4)
            if (in_array($roleId, [4, 5], true)) {
                continue;
            }

            // Hapus peringatan sistem lama dan seluruh notif pengajuan BK pada Admin/Kepsek/role selain Guru
            if ($roleId !== 3 || $title === '[Pemberitahuan Sistem] Penugasan Pembina Siswa Belum Diatur') {
                $idsToDelete[] = $notifId;
                continue;
            }

            // Jika tabel bk_appointments tidak ada atau record sudah dihapus → hapus notifikasi yatim
            if (!$hasAppointments || $apptId <= 0 || !isset($apptMap[$apptId])) {
                $idsToDelete[] = $notifId;
                continue;
            }

            $appt        = $apptMap[$apptId];
            $studentId   = (int) ($appt['student_id'] ?? 0);
            $counselorId = (int) ($appt['counselor_id'] ?? 0);

            // Cek apakah guru ini adalah penerima sah
            $isAuthorized = false;
            if ($counselorId > 0) {
                $isAuthorized = ($counselorId === $userId);
            } else {
                $userContext = [
                    'id'           => $userId,
                    'role_id'      => $roleId,
                    'related_id'   => $n['u_related_id'] ?? null,
                    'related_type' => $n['u_related_type'] ?? null,
                ];
                if ($resolver->canUserAccessAppointment($userContext, $appt)) {
                    $isAuthorized = true;
                } elseif (!str_starts_with(ltrim($message), 'Topik:')) {
                    // Format baru: lindungi Wali Kelas SMP/SMA yang sengaja disertakan siswa
                    if (!isset($studentRecipientCache[$studentId])) {
                        $studentRecipientCache[$studentId] = $resolver->resolveCounselingRecipients($studentId, null, null, true);
                    }
                    $isAuthorized = in_array($userId, $studentRecipientCache[$studentId], true);
                }
            }

            if (!$isAuthorized) {
                $idsToDelete[] = $notifId;
                continue;
            }

            // Jika penerima memang sah tapi masih berisi pesan lama dengan "Topik: ...", sanitasi pesannya
            if (str_starts_with(ltrim($message), 'Topik:')) {
                $idsToSanitizeMessage[] = $notifId;
            }
        }

        if (!empty($idsToDelete)) {
            foreach (array_chunk(array_values(array_unique($idsToDelete)), 200) as $chunk) {
                $this->db->table('notifications')->whereIn('id', $chunk)->delete();
            }
        }

        if (!empty($idsToSanitizeMessage)) {
            foreach (array_chunk(array_values(array_unique($idsToSanitizeMessage)), 200) as $chunk) {
                $this->db->table('notifications')
                    ->whereIn('id', $chunk)
                    ->set(['message' => $safeMessage])
                    ->update();
            }
        }
    }

    public function down()
    {
        // Pembersihan data salah sasaran tidak dapat dikembalikan demi privasi siswa.
    }
}
