<?php

namespace App\Services\Finance;

use App\Models\Finance\FinJenisBayarModel;
use App\Models\Finance\FinTagihanSiswaModel;
use CodeIgniter\Database\BaseConnection;

class FinanceTagihanService
{
    protected BaseConnection $db;
    protected FinTagihanSiswaModel $tagihanModel;
    protected FinJenisBayarModel $jenisBayarModel;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->tagihanModel = new FinTagihanSiswaModel();
        $this->jenisBayarModel = new FinJenisBayarModel();
        helper(['finance']);
    }

    /**
     * Ambil daftar siswa pada kelas & tahun ajaran tertentu untuk seting tarif.
     */
    public function getStudentsInClass(int $classId, int $academicYearId): array
    {
        return $this->db->table('student_records sr')
            ->select('s.id as student_id, s.nis, s.nisn, s.name, s.parent_phone, s.guardian_phone, s.phone, sr.status as status_kelas, c.name as nama_kelas')
            ->join('students s', 's.id = sr.student_id')
            ->join('classes c', 'c.id = sr.class_id', 'left')
            ->where('sr.class_id', $classId)
            ->where('sr.academic_year_id', $academicYearId)
            ->where('sr.status', 'aktif')
            ->orderBy('s.name', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Generate tagihan massal satu kelas untuk jenis bayar tertentu.
     * Melewati siswa yang sudah memiliki tagihan pada jenis_bayar + tahun ajaran tersebut.
     */
    public function generateForClass(
        int $jenisBayarId,
        int $classId,
        int $academicYearId,
        float $tarifDefault,
        array $customAmounts = []
    ): array {
        $jenis = $this->jenisBayarModel->find($jenisBayarId);
        if (!$jenis) {
            return ['success' => false, 'message' => 'Jenis bayar tidak ditemukan.'];
        }

        $students = $this->getStudentsInClass($classId, $academicYearId);
        if (empty($students)) {
            return ['success' => false, 'message' => 'Tidak ada siswa aktif di kelas yang dipilih.'];
        }

        $studentIds = array_column($students, 'student_id');
        $existingRows = $this->db->table('fin_tagihan_siswa')
            ->select('DISTINCT student_id', false)
            ->whereIn('student_id', $studentIds)
            ->where('jenis_bayar_id', $jenisBayarId)
            ->where('academic_year_id', $academicYearId)
            ->get()
            ->getResultArray();
        $existingSet = array_flip(array_column($existingRows, 'student_id'));

        $now = date('Y-m-d H:i:s');
        $batch = [];
        $generatedStudents = 0;

        foreach ($students as $student) {
            $sid = (int) $student['student_id'];
            if (isset($existingSet[$sid])) {
                continue;
            }

            $rawCustom = $customAmounts[$sid] ?? null;
            $cleanCustom = $rawCustom !== null ? preg_replace('/[^0-9]/', '', (string) $rawCustom) : '';
            $amount = ($cleanCustom !== '') ? (float) $cleanCustom : $tarifDefault;

            if ($amount <= 0) {
                continue;
            }

            $generatedStudents++;
            if ($jenis['tipe'] === 'bulanan') {
                foreach (finance_academic_month_order() as $bulan) {
                    $batch[] = [
                        'student_id'       => $sid,
                        'jenis_bayar_id'   => $jenisBayarId,
                        'academic_year_id' => $academicYearId,
                        'tipe'             => 'bulanan',
                        'bulan'            => $bulan,
                        'jumlah'           => $amount,
                        'terbayar'         => 0,
                        'status'           => 'belum',
                        'created_at'       => $now,
                        'updated_at'       => $now,
                    ];
                }
            } else {
                $batch[] = [
                    'student_id'       => $sid,
                    'jenis_bayar_id'   => $jenisBayarId,
                    'academic_year_id' => $academicYearId,
                    'tipe'             => 'bebas',
                    'bulan'            => null,
                    'jumlah'           => $amount,
                    'terbayar'         => 0,
                    'status'           => 'belum',
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ];
            }
        }

        if (empty($batch)) {
            return ['success' => false, 'message' => 'Semua siswa di kelas ini sudah memiliki tagihan atau nominal tagihan 0.'];
        }

        $this->db->transBegin();
        try {
            $this->tagihanModel->insertBatch($batch);
            $this->db->transCommit();
            return [
                'success' => true,
                'message' => "Tagihan berhasil dibuat untuk {$generatedStudents} siswa (" . count($batch) . ' item tagihan).',
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', '[FinanceTagihanService::generateForClass] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal membuat tagihan secara massal.'];
        }
    }

    /**
     * Generate tagihan untuk satu siswa (misal siswa pindahan/susulan).
     */
    public function generateForStudent(int $jenisBayarId, int $studentId, int $academicYearId, float $amount): array
    {
        $jenis = $this->jenisBayarModel->find($jenisBayarId);
        if (!$jenis) {
            return ['success' => false, 'message' => 'Jenis bayar tidak ditemukan.'];
        }
        if ($amount <= 0) {
            return ['success' => false, 'message' => 'Nominal tagihan harus lebih dari 0.'];
        }

        $exists = $this->tagihanModel
            ->where('student_id', $studentId)
            ->where('jenis_bayar_id', $jenisBayarId)
            ->where('academic_year_id', $academicYearId)
            ->first();

        if ($exists) {
            return ['success' => false, 'message' => 'Siswa ini sudah memiliki tagihan untuk jenis bayar tersebut.'];
        }

        $now = date('Y-m-d H:i:s');
        $batch = [];
        if ($jenis['tipe'] === 'bulanan') {
            foreach (finance_academic_month_order() as $bulan) {
                $batch[] = [
                    'student_id'       => $studentId,
                    'jenis_bayar_id'   => $jenisBayarId,
                    'academic_year_id' => $academicYearId,
                    'tipe'             => 'bulanan',
                    'bulan'            => $bulan,
                    'jumlah'           => $amount,
                    'terbayar'         => 0,
                    'status'           => 'belum',
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ];
            }
        } else {
            $batch[] = [
                'student_id'       => $studentId,
                'jenis_bayar_id'   => $jenisBayarId,
                'academic_year_id' => $academicYearId,
                'tipe'             => 'bebas',
                'bulan'            => null,
                'jumlah'           => $amount,
                'terbayar'         => 0,
                'status'           => 'belum',
                'created_at'       => $now,
                'updated_at'       => $now,
            ];
        }

        $this->tagihanModel->insertBatch($batch);
        return ['success' => true, 'message' => 'Tagihan siswa berhasil dibuat.'];
    }

    /**
     * Perbarui nominal tarif tagihan seorang siswa (khusus item yang belum melebihi nominal baru).
     *
     * @param array<int, float> $tagihanNominalMap [tagihan_id => jumlah_baru]
     */
    public function updateStudentTariff(int $studentId, int $jenisBayarId, int $academicYearId, array $tagihanNominalMap): array
    {
        if (empty($tagihanNominalMap)) {
            return ['success' => false, 'message' => 'Tidak ada perubahan tarif yang dikirim.'];
        }

        $rows = $this->tagihanModel
            ->where('student_id', $studentId)
            ->where('jenis_bayar_id', $jenisBayarId)
            ->where('academic_year_id', $academicYearId)
            ->findAll();

        if (empty($rows)) {
            return ['success' => false, 'message' => 'Tagihan siswa tidak ditemukan.'];
        }

        $updated = 0;
        $skipped = 0;
        $this->db->transBegin();
        try {
            foreach ($rows as $row) {
                $tid = (int) $row['id'];
                if (!isset($tagihanNominalMap[$tid])) {
                    continue;
                }
                $newAmount = (float) $tagihanNominalMap[$tid];
                $paid = (float) $row['terbayar'];

                if ($newAmount <= 0 || $newAmount < $paid) {
                    $skipped++;
                    continue;
                }

                $newStatus = ($paid >= $newAmount) ? 'lunas' : 'belum';
                $this->tagihanModel->update($tid, [
                    'jumlah' => $newAmount,
                    'status' => $newStatus,
                ]);
                $updated++;
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', '[FinanceTagihanService::updateStudentTariff] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal memperbarui tarif tagihan.'];
        }

        $msg = "Tarif diperbarui ({$updated} item).";
        if ($skipped > 0) {
            $msg .= " {$skipped} item dilewati karena nilai baru lebih kecil dari yang sudah dibayar.";
        }
        return ['success' => true, 'message' => $msg];
    }

    /**
     * Hapus tagihan siswa untuk jenis bayar tertentu hanya jika belum ada pembayaran masuk.
     */
    public function deleteStudentBills(int $studentId, int $jenisBayarId, int $academicYearId): array
    {
        $paidCount = $this->tagihanModel
            ->where('student_id', $studentId)
            ->where('jenis_bayar_id', $jenisBayarId)
            ->where('academic_year_id', $academicYearId)
            ->where('terbayar >', 0)
            ->countAllResults();

        if ($paidCount > 0) {
            return ['success' => false, 'message' => 'Tagihan tidak bisa dihapus karena sudah ada riwayat pembayaran.'];
        }

        $this->tagihanModel
            ->where('student_id', $studentId)
            ->where('jenis_bayar_id', $jenisBayarId)
            ->where('academic_year_id', $academicYearId)
            ->delete();

        return ['success' => true, 'message' => 'Tagihan siswa berhasil dihapus.'];
    }
}
