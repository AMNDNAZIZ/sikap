<?php

namespace App\Controllers\Admin\Finance;

use App\Controllers\BaseController;
use App\Models\AcademicYearModel;
use App\Models\Finance\FinJenisBayarModel;
use App\Models\Finance\FinKasbonModel;
use App\Models\Finance\FinPembayaranModel;
use App\Models\Finance\FinPosBayarModel;
use App\Models\Finance\FinTransaksiPosModel;

class FinanceDashboardController extends BaseController
{
    public function index()
    {
        require_permission('finance.view', base_url('dashboard'));
        helper(['finance', 'authorization']);

        $user = session()->get('user') ?? [];
        $activeYear = (new AcademicYearModel())->getActiveYear();
        $tahunId = (int) ($activeYear['id'] ?? 0);
        $today = date('Y-m-d');

        $db = \Config\Database::connect();

        // 1. Jumlah Siswa Aktif Tahun Ajaran Berjalan (Selaras dengan Dashboard bayaran)
        $siswaAktif = 0;
        if ($tahunId > 0) {
            $siswaAktif = (int) ($db->table('student_records')
                ->select('COUNT(DISTINCT student_id) as total')
                ->where('academic_year_id', $tahunId)
                ->where('status', 'aktif')
                ->get()
                ->getRowArray()['total'] ?? 0);
        }

        // 2. Total Penerimaan Hari Ini
        $todayIncome = $db->table('fin_pembayaran')
            ->where('tanggal', $today)
            ->selectSum('jumlah_bayar')
            ->get()
            ->getRowArray()['jumlah_bayar'] ?? 0;

        // 3. Saldo per Pos Bayar
        $posModel = new FinPosBayarModel();
        $jenisBayarModel = new FinJenisBayarModel();
        $posList = $posModel->where('aktif', 1)->findAll();
        $posSummary = [];
        $totalSaldoSemuaPos = 0.0;

        foreach ($posList as $pos) {
            $masuk = $db->table('fin_transaksi_pos')
                ->where('pos_bayar_id', $pos['id'])
                ->where('tipe', 'masuk')
                ->selectSum('jumlah')
                ->get()
                ->getRowArray()['jumlah'] ?? 0;

            $keluar = $db->table('fin_transaksi_pos')
                ->where('pos_bayar_id', $pos['id'])
                ->where('tipe', 'keluar')
                ->selectSum('jumlah')
                ->get()
                ->getRowArray()['jumlah'] ?? 0;

            $saldo = (float) $masuk - (float) $keluar;
            $totalSaldoSemuaPos += $saldo;

            // Hitung pembayaran belum disinkronkan untuk pos ini
            $jenisIds = $jenisBayarModel->where('pos_bayar_id', $pos['id'])->findColumn('id') ?: [0];
            $unsynced = $db->table('fin_pembayaran p')
                ->join('fin_tagihan_siswa t', 't.id = p.tagihan_id')
                ->whereIn('t.jenis_bayar_id', $jenisIds)
                ->where('p.sinkron_id IS NULL')
                ->selectSum('p.jumlah_bayar')
                ->get()
                ->getRowArray()['jumlah_bayar'] ?? 0;

            $posSummary[] = [
                'pos'      => $pos,
                'masuk'    => (float) $masuk,
                'keluar'   => (float) $keluar,
                'saldo'    => $saldo,
                'unsynced' => (float) $unsynced,
            ];
        }

        // 4. Total Sisa Kasbon Pegawai Belum Lunas (Hitung langsung dari angsuran fin_kasbon_bayar seperti di bayaran)
        $kasbonList = $db->table('fin_kasbon')->get()->getResultArray();
        $totalTunggakanKasbon = 0.0;
        foreach ($kasbonList as $kb) {
            $angsuranSum = $db->table('fin_kasbon_bayar')
                ->where('kasbon_id', $kb['id'])
                ->selectSum('jumlah')
                ->get()
                ->getRowArray()['jumlah'] ?? 0;

            $dibayar = ((float) $angsuranSum > 0) ? (float) $angsuranSum : (float) ($kb['dibayar'] ?? 0);
            $sisa = (float) $kb['jumlah'] - $dibayar;
            if ($sisa > 0) {
                $totalTunggakanKasbon += $sisa;
            }
        }

        // 5. Saldo Pos Bulanan dan Kas Real (Saldo Pos Bulanan - Kasbon Belum Lunas)
        $bulananRows = $db->table('fin_jenis_bayar')
            ->select('pos_bayar_id')
            ->where('tipe', 'bulanan')
            ->distinct()
            ->get()
            ->getResultArray();
        $bulananPosIds = array_map('intval', array_column($bulananRows, 'pos_bayar_id'));

        $saldoBulanan = 0.0;
        foreach ($posSummary as $ps) {
            if (in_array((int) $ps['pos']['id'], $bulananPosIds, true)) {
                $saldoBulanan += (float) $ps['saldo'];
            }
        }
        $kasReal = $saldoBulanan - $totalTunggakanKasbon;

        // 6. Total Tagihan Per Pos Bayar Tahun Ajaran Aktif
        $tagihanPerPos = [];
        if ($tahunId > 0) {
            $jenisList = $db->table('fin_jenis_bayar')
                ->where('academic_year_id', $tahunId)
                ->get()
                ->getResultArray();

            $posNameMap = [];
            foreach ($posList as $p) {
                $posNameMap[(int) $p['id']] = $p['nama_pos'];
            }

            foreach ($jenisList as $jb) {
                $totalTagihan = $db->table('fin_tagihan_siswa')
                    ->where('jenis_bayar_id', $jb['id'])
                    ->selectSum('jumlah')
                    ->get()
                    ->getRowArray()['jumlah'] ?? 0;

                $posId = (int) $jb['pos_bayar_id'];
                if (!isset($tagihanPerPos[$posId])) {
                    $posName = $posNameMap[$posId] ?? ($posModel->find($posId)['nama_pos'] ?? 'Tidak Diketahui');
                    $tagihanPerPos[$posId] = [
                        'pos_id' => $posId,
                        'nama'   => $posName,
                        'jumlah' => 0.0,
                    ];
                }
                $tagihanPerPos[$posId]['jumlah'] += (float) $totalTagihan;
            }
        }

        // 7. 10 Transaksi Pembayaran Terakhir
        $recentPayments = $db->table('fin_pembayaran p')
            ->select('p.*, s.name as student_name, s.nis, jb.nama_jenis_bayar, jb.tipe as jenis_tipe, u.fullname as petugas_name')
            ->join('fin_tagihan_siswa t', 't.id = p.tagihan_id')
            ->join('students s', 's.id = t.student_id')
            ->join('fin_jenis_bayar jb', 'jb.id = t.jenis_bayar_id')
            ->join('users u', 'u.id = p.created_by', 'left')
            ->orderBy('p.id', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();

        return view('admin/finance/dashboard/index', [
            'title'                => 'Dashboard Keuangan',
            'userName'             => $user['fullname'] ?? ($user['username'] ?? 'Pengelola Keuangan'),
            'activeYear'           => $activeYear,
            'siswaAktif'           => $siswaAktif,
            'todayIncome'          => (float) $todayIncome,
            'totalSaldoSemuaPos'   => $totalSaldoSemuaPos,
            'saldoBulanan'         => $saldoBulanan,
            'totalTunggakanKasbon' => $totalTunggakanKasbon,
            'kasReal'              => $kasReal,
            'posSummary'           => $posSummary,
            'tagihanPerPos'        => array_values($tagihanPerPos),
            'recentPayments'       => $recentPayments,
        ]);
    }
}
