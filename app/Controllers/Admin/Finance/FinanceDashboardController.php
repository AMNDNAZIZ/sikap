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

        $activeYear = (new AcademicYearModel())->getActiveYear();
        $today = date('Y-m-d');

        // Total Penerimaan Hari Ini
        $db = \Config\Database::connect();
        $todayIncome = $db->table('fin_pembayaran')
            ->where('tanggal', $today)
            ->selectSum('jumlah_bayar')
            ->get()
            ->getRowArray()['jumlah_bayar'] ?? 0;

        // Saldo per Pos Bayar
        $posList = (new FinPosBayarModel())->where('aktif', 1)->findAll();
        $posSummary = [];
        $totalSaldoSemuaPos = 0;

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
            $jenisIds = (new FinJenisBayarModel())->where('pos_bayar_id', $pos['id'])->findColumn('id') ?: [0];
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

        // Total Sisa Kasbon Pegawai Belum Lunas
        $kasbonList = (new FinKasbonModel())->where('status', 'belum')->findAll();
        $totalTunggakanKasbon = 0;
        foreach ($kasbonList as $kb) {
            $totalTunggakanKasbon += max(0, (float) $kb['jumlah'] - (float) $kb['dibayar']);
        }

        // 10 Transaksi Pembayaran Terakhir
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
            'activeYear'           => $activeYear,
            'todayIncome'          => (float) $todayIncome,
            'totalSaldoSemuaPos'   => $totalSaldoSemuaPos,
            'totalTunggakanKasbon' => $totalTunggakanKasbon,
            'posSummary'           => $posSummary,
            'recentPayments'       => $recentPayments,
        ]);
    }
}
