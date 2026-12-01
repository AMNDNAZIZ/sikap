<?php

namespace App\Services\Finance;

use App\Models\AcademicYearModel;
use App\Models\Finance\FinPembayaranModel;
use App\Models\Finance\FinTagihanSiswaModel;
use CodeIgniter\Database\BaseConnection;

class FinancePaymentService
{
    protected BaseConnection $db;
    protected FinTagihanSiswaModel $tagihanModel;
    protected FinPembayaranModel $pembayaranModel;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->tagihanModel = new FinTagihanSiswaModel();
        $this->pembayaranModel = new FinPembayaranModel();
        helper(['finance', 'audit']);
    }

    /**
     * Cari data siswa beserta kelas pada tahun ajaran aktif berdasarkan student_id atau NIS.
     */
    public function getStudentProfile(?int $studentId = null, ?string $nis = null): ?array
    {
        $activeYear = (new AcademicYearModel())->getActiveYear();
        $activeYearId = (int) ($activeYear['id'] ?? 0);

        $builder = $this->db->table('students s')
            ->select('s.id, s.nis, s.nisn, s.name, s.parent_phone, s.guardian_phone, s.phone, c.name as nama_kelas, sr.status as status_kelas');

        if ($activeYearId > 0) {
            $builder->join('student_records sr', 'sr.student_id = s.id AND sr.academic_year_id = ' . $activeYearId, 'left');
        } else {
            $builder->join('student_records sr', 'sr.student_id = s.id', 'left');
        }

        $builder->join('classes c', 'c.id = sr.class_id', 'left');

        if ($studentId !== null) {
            $builder->where('s.id', $studentId);
        } elseif ($nis !== null && trim($nis) !== '') {
            $builder->where('s.nis', trim($nis));
        } else {
            return null;
        }

        $row = $builder->orderBy('sr.id', 'DESC')->get()->getRowArray();
        if (!$row) {
            return null;
        }

        $row['no_wa'] = finance_student_wa($row);
        return $row;
    }

    /**
     * Susun ringkasan & rincian tagihan lengkap milik siswa (format seragam untuk Kasir, Portal Siswa, Publik & API).
     */
    public function getStudentBillingData(int $studentId): array
    {
        $tagihan = $this->db->table('fin_tagihan_siswa t')
            ->select('t.*, jb.nama_jenis_bayar, jb.tipe as jenis_tipe, jb.academic_year_id, jb.pos_bayar_id, ay.year as tahun_ajaran, c.name as kelas_tagihan')
            ->join('fin_jenis_bayar jb', 'jb.id = t.jenis_bayar_id')
            ->join('academic_years ay', 'ay.id = t.academic_year_id', 'left')
            ->join('student_records sr', 'sr.student_id = t.student_id AND sr.academic_year_id = t.academic_year_id', 'left')
            ->join('classes c', 'c.id = sr.class_id', 'left')
            ->where('t.student_id', $studentId)
            ->orderBy('jb.tipe', 'ASC')
            ->orderBy('t.academic_year_id', 'DESC')
            ->orderBy('t.jenis_bayar_id', 'ASC')
            ->get()
            ->getResultArray();

        $tagihanIds = array_column($tagihan, 'id');
        $pembayaranMap = [];
        if (!empty($tagihanIds)) {
            $pembayaranRows = $this->db->table('fin_pembayaran p')
                ->select('p.*, u.fullname as petugas_nama')
                ->join('users u', 'u.id = p.created_by', 'left')
                ->whereIn('p.tagihan_id', $tagihanIds)
                ->orderBy('p.tanggal', 'DESC')
                ->orderBy('p.id', 'DESC')
                ->get()
                ->getResultArray();

            foreach ($pembayaranRows as $p) {
                $pembayaranMap[(int) $p['tagihan_id']][] = $p;
            }
        }

        $grouped = ['bulanan' => [], 'bebas' => []];
        $summary = ['total' => 0.0, 'dibayar' => 0.0, 'sisa' => 0.0];
        $monthOrderFlip = array_flip(finance_academic_month_order());

        foreach ($tagihan as $t) {
            $jbId = (int) $t['jenis_bayar_id'];
            $tipe = $t['tipe'];
            $tid = (int) $t['id'];

            if (!isset($grouped[$tipe][$jbId])) {
                $grouped[$tipe][$jbId] = [
                    'id'               => $jbId,
                    'nama'             => $t['nama_jenis_bayar'],
                    'tahun_ajaran'     => $t['tahun_ajaran'] ?? '-',
                    'kelas_tagihan'    => $t['kelas_tagihan'] ?? '-',
                    'total'            => 0.0,
                    'dibayar'          => 0.0,
                    'sisa'             => 0.0,
                    'items'            => [],
                    'pembayaran'       => [],
                ];
            }

            $jml = (float) $t['jumlah'];
            $bay = (float) $t['terbayar'];

            $latestPay = $pembayaranMap[$tid][0] ?? null;
            $t['pembayaran_id'] = $latestPay['id'] ?? null;
            $t['tanggal_pembayaran'] = $latestPay['tanggal'] ?? null;
            $t['cara_bayar_detail'] = $latestPay['cara_bayar'] ?? $t['cara_bayar'];

            $grouped[$tipe][$jbId]['total'] += $jml;
            $grouped[$tipe][$jbId]['dibayar'] += $bay;
            $grouped[$tipe][$jbId]['sisa'] += max(0, $jml - $bay);
            $grouped[$tipe][$jbId]['items'][] = $t;

            if ($tipe === 'bebas' && isset($pembayaranMap[$tid])) {
                foreach ($pembayaranMap[$tid] as $payItem) {
                    $grouped[$tipe][$jbId]['pembayaran'][] = $payItem;
                }
            }

            $summary['total'] += $jml;
            $summary['dibayar'] += $bay;
        }

        $summary['sisa'] = max(0.0, $summary['total'] - $summary['dibayar']);

        foreach ($grouped['bulanan'] as &$bulananGroup) {
            usort($bulananGroup['items'], function ($a, $b) use ($monthOrderFlip) {
                $oa = $monthOrderFlip[(int) ($a['bulan'] ?? 0)] ?? 99;
                $ob = $monthOrderFlip[(int) ($b['bulan'] ?? 0)] ?? 99;
                return $oa <=> $ob;
            });
        }
        unset($bulananGroup);

        foreach ($grouped['bebas'] as &$bebasGroup) {
            usort($bebasGroup['pembayaran'], function ($a, $b) {
                $cmp = strtotime($a['tanggal']) <=> strtotime($b['tanggal']);
                if ($cmp !== 0) {
                    return $cmp;
                }
                return ((int) ($a['angsuran_ke'] ?? $a['id'])) <=> ((int) ($b['angsuran_ke'] ?? $b['id']));
            });
        }
        unset($bebasGroup);

        return [
            'summary' => $summary,
            'bulanan' => array_values($grouped['bulanan']),
            'bebas'   => array_values($grouped['bebas']),
        ];
    }

    /**
     * Ambil payload standar pembayaran siswa via NIS untuk Portal Siswa, Cek Publik, dan API /api/payment-info.
     */
    public function getStudentPaymentPayloadByNis(string $nis, bool $includePrivateContact = false): ?array
    {
        $student = $this->getStudentProfile(null, $nis);
        if (!$student) {
            return null;
        }

        $billing = $this->getStudentBillingData((int) $student['id']);

        $siswaPayload = [
            'nis'   => $student['nis'],
            'nama'  => $student['name'],
            'kelas' => $student['nama_kelas'] ?? ($student['status_kelas'] ? ucfirst($student['status_kelas']) : '-'),
        ];
        if ($includePrivateContact) {
            $siswaPayload['no_wa'] = $student['no_wa'];
        }

        return [
            'siswa'   => $siswaPayload,
            'summary' => $billing['summary'],
            'bulanan' => $billing['bulanan'],
            'bebas'   => $billing['bebas'],
        ];
    }

    /**
     * Proses pembayaran tagihan siswa secara transaksional & aman terhadap double-submit / race condition.
     */
    public function applyPayment(array $data, ?int $userId = null): array
    {
        $tagihanId = (int) ($data['tagihan_id'] ?? 0);
        $tanggal   = trim((string) ($data['tanggal'] ?? date('Y-m-d')));
        $caraBayar = trim((string) ($data['cara_bayar'] ?? ''));

        if ($tagihanId <= 0 || $tanggal === '' || $caraBayar === '') {
            return ['success' => false, 'message' => 'Data pembayaran tidak lengkap.'];
        }

        $this->db->transBegin();
        try {
            // Lock baris tagihan agar tidak terjadi double payment bersamaan
            $tagihan = $this->db->query('SELECT * FROM fin_tagihan_siswa WHERE id = ? FOR UPDATE', [$tagihanId])->getRowArray();
            if (!$tagihan) {
                $this->db->transRollback();
                return ['success' => false, 'message' => 'Tagihan tidak ditemukan.'];
            }

            $sisa = (float) $tagihan['jumlah'] - (float) $tagihan['terbayar'];
            if ($sisa <= 0 || $tagihan['status'] === 'lunas') {
                $this->db->transRollback();
                return ['success' => false, 'message' => 'Tagihan ini sudah berstatus lunas.'];
            }

            $insert = [
                'tagihan_id' => $tagihanId,
                'tanggal'    => $tanggal,
                'cara_bayar' => $caraBayar,
                'created_by' => $userId,
            ];

            if ($tagihan['tipe'] === 'bulanan') {
                $already = $this->pembayaranModel->where('tagihan_id', $tagihanId)->first();
                if ($already) {
                    $this->db->transRollback();
                    return ['success' => false, 'message' => 'Tagihan bulan ini sudah dibayar.'];
                }
                $bayarNominal = (float) $tagihan['jumlah'];
                $insert['jumlah_bayar'] = $bayarNominal;
                $insert['angsuran_ke'] = null;
                $insert['keterangan'] = trim((string) ($data['keterangan'] ?? '')) ?: ('Pembayaran bulan ' . finance_month_name((int) $tagihan['bulan']));
            } else {
                $rawJumlah = preg_replace('/[^0-9]/', '', (string) ($data['jumlah_bayar'] ?? '0'));
                $bayarNominal = (float) $rawJumlah;
                if ($bayarNominal <= 0) {
                    $this->db->transRollback();
                    return ['success' => false, 'message' => 'Nominal bayar harus lebih dari 0.'];
                }

                $bayarNominal = min($bayarNominal, $sisa);

                // Tentukan angsuran_ke otomatis jika tidak dikirim
                $angsuranKe = (int) ($data['angsuran_ke'] ?? 0);
                if ($angsuranKe <= 0) {
                    $maxRow = $this->db->table('fin_pembayaran')
                        ->selectMax('angsuran_ke')
                        ->where('tagihan_id', $tagihanId)
                        ->get()
                        ->getRowArray();
                    $angsuranKe = ((int) ($maxRow['angsuran_ke'] ?? 0)) + 1;
                } else {
                    $dup = $this->pembayaranModel
                        ->where('tagihan_id', $tagihanId)
                        ->where('angsuran_ke', $angsuranKe)
                        ->first();
                    if ($dup) {
                        $this->db->transRollback();
                        return ['success' => false, 'message' => "Angsuran ke-{$angsuranKe} sudah tercatat."];
                    }
                }

                $insert['jumlah_bayar'] = $bayarNominal;
                $insert['angsuran_ke'] = $angsuranKe;
                $ketCustom = trim((string) ($data['keterangan'] ?? ''));
                $insert['keterangan'] = $ketCustom !== '' ? $ketCustom : "Angsuran ke-{$angsuranKe}";
            }

            $pembayaranId = $this->pembayaranModel->insert($insert, true);

            $terbayarBaru = (float) $tagihan['terbayar'] + $bayarNominal;
            $statusBaru = ($terbayarBaru >= (float) $tagihan['jumlah']) ? 'lunas' : 'belum';

            $this->tagihanModel->update($tagihanId, [
                'terbayar'   => $terbayarBaru,
                'status'     => $statusBaru,
                'cara_bayar' => $caraBayar,
            ]);

            $this->db->transCommit();

            audit_log('finance_payment', 'fin_pembayaran', (string) $pembayaranId, null, [
                'tagihan_id'   => $tagihanId,
                'student_id'   => $tagihan['student_id'],
                'jumlah_bayar' => $bayarNominal,
                'cara_bayar'   => $caraBayar,
                'tanggal'      => $tanggal,
            ]);

            return [
                'success'       => true,
                'message'       => 'Pembayaran berhasil dicatat.',
                'pembayaran_id' => $pembayaranId,
                'jumlah_bayar'  => $bayarNominal,
                'cara_bayar'    => $caraBayar,
                'keterangan'    => $insert['keterangan'],
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', '[FinancePaymentService::applyPayment] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Terjadi kesalahan sistem saat menyimpan pembayaran.'];
        }
    }

    /**
     * Pembatalan transaksi pembayaran berotorisasi.
     * Menolak pembatalan bila transaksi sudah disinkronkan ke Arus Kas Pos agar saldo tidak timpang.
     */
    public function voidPayment(int $pembayaranId): array
    {
        $this->db->transBegin();
        try {
            $pembayaran = $this->db->query('SELECT * FROM fin_pembayaran WHERE id = ? FOR UPDATE', [$pembayaranId])->getRowArray();
            if (!$pembayaran) {
                $this->db->transRollback();
                return ['success' => false, 'message' => 'Data pembayaran tidak ditemukan.'];
            }

            if (!empty($pembayaran['sinkron_id'])) {
                $this->db->transRollback();
                return ['success' => false, 'message' => 'Pembayaran ini sudah disinkronkan ke Arus Kas Pos Bayar. Hapus entri sinkronisasi di Arus Kas terlebih dahulu jika ingin membatalkannya.'];
            }

            $tagihan = $this->db->query('SELECT * FROM fin_tagihan_siswa WHERE id = ? FOR UPDATE', [$pembayaran['tagihan_id']])->getRowArray();
            if ($tagihan) {
                $terbayarBaru = max(0.0, (float) $tagihan['terbayar'] - (float) $pembayaran['jumlah_bayar']);
                $statusBaru = ($terbayarBaru >= (float) $tagihan['jumlah'] && (float) $tagihan['jumlah'] > 0) ? 'lunas' : 'belum';
                $this->tagihanModel->update($tagihan['id'], [
                    'terbayar'   => $terbayarBaru,
                    'status'     => $statusBaru,
                    'cara_bayar' => $terbayarBaru <= 0 ? null : $tagihan['cara_bayar'],
                ]);
            }

            $this->pembayaranModel->delete($pembayaranId);
            $this->db->transCommit();

            audit_log('finance_void_payment', 'fin_pembayaran', (string) $pembayaranId, $pembayaran, null);

            return ['success' => true, 'message' => 'Transaksi pembayaran berhasil dibatalkan.'];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', '[FinancePaymentService::voidPayment] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal membatalkan transaksi pembayaran.'];
        }
    }
}
