<?php

namespace App\Controllers\Admin\Finance;

use App\Controllers\BaseController;
use App\Models\AcademicYearModel;
use App\Models\Finance\FinJenisBayarModel;
use App\Models\Finance\FinPembayaranModel;
use App\Models\Finance\FinPosBayarModel;
use App\Models\Finance\FinTransaksiPosModel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class TransaksiPosController extends BaseController
{
    protected FinTransaksiPosModel $trxModel;
    protected FinPosBayarModel $posModel;
    protected FinJenisBayarModel $jenisBayarModel;
    protected FinPembayaranModel $pembayaranModel;

    public function __construct()
    {
        $this->trxModel         = new FinTransaksiPosModel();
        $this->posModel         = new FinPosBayarModel();
        $this->jenisBayarModel  = new FinJenisBayarModel();
        $this->pembayaranModel  = new FinPembayaranModel();
        helper(['authorization', 'finance', 'audit']);
    }

    public function index()
    {
        require_permission('finance.cashflow', base_url('dashboard'));

        $posList = $this->posModel->where('aktif', 1)->orderBy('nama_pos', 'ASC')->findAll();
        $db = \Config\Database::connect();
        $data = [];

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

            // Hitung pembayaran siswa yang belum disinkron
            $jenisIds = $this->jenisBayarModel->where('pos_bayar_id', $pos['id'])->findColumn('id') ?: [0];
            $unsynced = $db->table('fin_pembayaran p')
                ->join('fin_tagihan_siswa t', 't.id = p.tagihan_id')
                ->whereIn('t.jenis_bayar_id', $jenisIds)
                ->where('p.sinkron_id IS NULL')
                ->selectSum('p.jumlah_bayar')
                ->get()
                ->getRowArray()['jumlah_bayar'] ?? 0;

            // Tentukan tipe pos (Bulanan / Bebas) & hak kelola
            $isBulanan = $db->table('fin_jenis_bayar')->where('pos_bayar_id', $pos['id'])->where('tipe', 'bulanan')->countAllResults() > 0;
            $isBebas   = $db->table('fin_jenis_bayar')->where('pos_bayar_id', $pos['id'])->where('tipe', 'bebas')->countAllResults() > 0;

            $canManage = false;
            if (can_manage_finance_all()) {
                $canManage = true;
            } elseif (finance_user_role() === 'bulanan' && $isBulanan) {
                $canManage = true;
            } elseif (finance_user_role() === 'bebas' && $isBebas) {
                $canManage = true;
            }

            $data[] = [
                'pos'       => $pos,
                'masuk'     => (float) $masuk,
                'keluar'    => (float) $keluar,
                'saldo'     => $saldo,
                'unsynced'  => (float) $unsynced,
                'isBulanan' => $isBulanan,
                'isBebas'   => $isBebas,
                'canManage' => $canManage,
            ];
        }

        return view('admin/finance/transaksi_pos/index', [
            'title'   => 'Arus Kas Pos Bayar',
            'posList' => $data,
        ]);
    }

    public function sinkron($posId)
    {
        if (is_finance_readonly()) {
            return redirect()->back()->with('error', 'Akses ditolak. Akun Anda berstatus Read-Only.');
        }

        $posId = (int) $posId;
        $pos = $this->posModel->find($posId);
        if (!$pos) {
            return redirect()->back()->with('error', 'Pos Bayar tidak ditemukan.');
        }

        $db = \Config\Database::connect();
        $isBulanan = $db->table('fin_jenis_bayar')->where('pos_bayar_id', $posId)->where('tipe', 'bulanan')->countAllResults() > 0;
        $isBebas   = $db->table('fin_jenis_bayar')->where('pos_bayar_id', $posId)->where('tipe', 'bebas')->countAllResults() > 0;

        if (!can_manage_finance_all()) {
            if ($isBulanan && !can_pay_finance_bulanan()) {
                return redirect()->back()->with('error', 'Akses ditolak. Anda tidak berwenang mengelola kas Pos Bayar Bulanan.');
            }
            if ($isBebas && !can_pay_finance_bebas()) {
                return redirect()->back()->with('error', 'Akses ditolak. Anda tidak berwenang mengelola kas Pos Bayar Bebas.');
            }
        }

        $jenisBayarIds = $this->jenisBayarModel->where('pos_bayar_id', $posId)->findColumn('id');
        if (empty($jenisBayarIds)) {
            return redirect()->back()->with('error', 'Tidak ada jenis bayar yang terhubung ke Pos ini.');
        }

        $db = \Config\Database::connect();
        $pembayaran = $db->table('fin_pembayaran p')
            ->select('p.id, p.jumlah_bayar')
            ->join('fin_tagihan_siswa t', 't.id = p.tagihan_id')
            ->whereIn('t.jenis_bayar_id', $jenisBayarIds)
            ->where('p.sinkron_id IS NULL')
            ->get()
            ->getResultArray();

        if (empty($pembayaran)) {
            return redirect()->back()->with('error', 'Tidak ada pembayaran baru yang perlu disinkronkan.');
        }

        $total = array_sum(array_column($pembayaran, 'jumlah_bayar'));
        $payIds = array_column($pembayaran, 'id');
        $user = session()->get('user');
        $userId = (int) ($user['id'] ?? 0);

        $db->transBegin();
        try {
            $trxId = $this->trxModel->insert([
                'pos_bayar_id' => $posId,
                'tanggal'      => date('Y-m-d'),
                'tipe'         => 'masuk',
                'jumlah'       => $total,
                'keterangan'   => 'Sinkronisasi otomatis dari ' . count($payIds) . ' transaksi pembayaran siswa (' . $pos['nama_pos'] . ')',
                'created_by'   => $userId > 0 ? $userId : null,
            ], true);

            $this->trxModel->update($trxId, ['sinkron_id' => $trxId]);

            $db->table('fin_pembayaran')
                ->whereIn('id', $payIds)
                ->update([
                    'sinkron_id'       => $trxId,
                    'sinkronisasi_pos' => date('Y-m-d H:i:s'),
                ]);

            $db->transCommit();
            audit_log('finance_sinkron_pos', 'fin_transaksi_pos', (string) $trxId, null, [
                'pos_bayar_id' => $posId,
                'total'        => $total,
                'items_count'  => count($payIds),
            ]);

            return redirect()->to(base_url("admin/finance/transaksi-pos/detail/{$posId}"))
                ->with('success', 'Sinkronisasi berhasil! Dana ' . format_rupiah($total) . ' telah dibukukan ke Arus Kas Pos.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[TransaksiPosController::sinkron] ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal memproses sinkronisasi pos.');
        }
    }

    public function detail($posId)
    {
        require_permission('finance.cashflow', base_url('dashboard'));

        $posId = (int) $posId;
        $pos = $this->posModel->find($posId);
        if (!$pos) {
            return redirect()->to(base_url('admin/finance/transaksi-pos'))->with('error', 'Pos Bayar tidak ditemukan.');
        }

        $start = trim((string) $this->request->getGet('start'));
        $end   = trim((string) $this->request->getGet('end'));
        $tipe  = trim((string) $this->request->getGet('tipe'));

        $db = \Config\Database::connect();
        $builder = $db->table('fin_transaksi_pos tp')
            ->select('tp.*, u.fullname as petugas_name')
            ->join('users u', 'u.id = tp.created_by', 'left')
            ->where('tp.pos_bayar_id', $posId);

        if ($start !== '') {
            $builder->where('tp.tanggal >=', $start);
        }
        if ($end !== '') {
            $builder->where('tp.tanggal <=', $end);
        }
        if (in_array($tipe, ['masuk', 'keluar'], true)) {
            $builder->where('tp.tipe', $tipe);
        }

        $list = $builder->orderBy('tp.tanggal', 'DESC')->orderBy('tp.id', 'DESC')->get()->getResultArray();

        $totalMasuk = 0;
        $totalKeluar = 0;
        foreach ($list as $row) {
            if ($row['tipe'] === 'masuk') {
                $totalMasuk += (float) $row['jumlah'];
            } else {
                $totalKeluar += (float) $row['jumlah'];
            }
        }

        $isBulanan = $db->table('fin_jenis_bayar')->where('pos_bayar_id', $pos['id'])->where('tipe', 'bulanan')->countAllResults() > 0;
        $isBebas   = $db->table('fin_jenis_bayar')->where('pos_bayar_id', $pos['id'])->where('tipe', 'bebas')->countAllResults() > 0;

        $canManage = false;
        if (can_manage_finance_all()) {
            $canManage = true;
        } elseif (finance_user_role() === 'bulanan' && $isBulanan) {
            $canManage = true;
        } elseif (finance_user_role() === 'bebas' && $isBebas) {
            $canManage = true;
        }

        return view('admin/finance/transaksi_pos/detail', [
            'title'       => 'Detail Arus Kas: ' . $pos['nama_pos'],
            'pos'         => $pos,
            'list'        => $list,
            'totalMasuk'  => $totalMasuk,
            'totalKeluar' => $totalKeluar,
            'saldo'       => $totalMasuk - $totalKeluar,
            'start'       => $start,
            'end'         => $end,
            'tipe'        => $tipe,
            'canManage'   => $canManage,
            'isBulanan'   => $isBulanan,
            'isBebas'     => $isBebas,
        ]);
    }

    public function keluar()
    {
        if (is_finance_readonly()) {
            return redirect()->back()->with('error', 'Akses ditolak. Akun Anda berstatus Read-Only.');
        }

        $posId = (int) $this->request->getPost('pos_bayar_id');
        $rawJml = preg_replace('/[^0-9]/', '', (string) ($this->request->getPost('jumlah') ?? '0'));
        $jumlah = (float) $rawJml;
        $tanggal = trim((string) ($this->request->getPost('tanggal') ?? date('Y-m-d')));
        $keterangan = trim(strip_tags((string) $this->request->getPost('keterangan')));

        if ($posId <= 0 || $jumlah <= 0 || $keterangan === '') {
            return redirect()->back()->with('error', 'Pos Bayar, Nominal Pengeluaran, dan Keterangan wajib diisi.');
        }

        $db = \Config\Database::connect();
        $isBulanan = $db->table('fin_jenis_bayar')->where('pos_bayar_id', $posId)->where('tipe', 'bulanan')->countAllResults() > 0;
        $isBebas   = $db->table('fin_jenis_bayar')->where('pos_bayar_id', $posId)->where('tipe', 'bebas')->countAllResults() > 0;

        if (!can_manage_finance_all()) {
            if ($isBulanan && !can_pay_finance_bulanan()) {
                return redirect()->back()->with('error', 'Akses ditolak. Anda tidak berwenang mengelola kas Pos Bayar Bulanan.');
            }
            if ($isBebas && !can_pay_finance_bebas()) {
                return redirect()->back()->with('error', 'Akses ditolak. Anda tidak berwenang mengelola kas Pos Bayar Bebas.');
            }
        }

        $user = session()->get('user');
        $userId = (int) ($user['id'] ?? 0);

        $id = $this->trxModel->insert([
            'pos_bayar_id' => $posId,
            'tanggal'      => $tanggal,
            'tipe'         => 'keluar',
            'jumlah'       => $jumlah,
            'keterangan'   => $keterangan,
            'sinkron_id'   => null,
            'created_by'   => $userId > 0 ? $userId : null,
        ], true);

        audit_log('finance_pos_keluar', 'fin_transaksi_pos', (string) $id, null, [
            'pos_bayar_id' => $posId,
            'jumlah'       => $jumlah,
            'keterangan'   => $keterangan,
        ]);

        return redirect()->to(base_url("admin/finance/transaksi-pos/detail/{$posId}"))
            ->with('success', 'Pengeluaran kas berhasil dicatat.');
    }

    public function masuk()
    {
        if (is_finance_readonly()) {
            return redirect()->back()->with('error', 'Akses ditolak. Akun Anda berstatus Read-Only.');
        }

        $posId = (int) $this->request->getPost('pos_bayar_id');
        $rawJml = preg_replace('/[^0-9]/', '', (string) ($this->request->getPost('jumlah') ?? '0'));
        $jumlah = (float) $rawJml;
        $tanggal = trim((string) ($this->request->getPost('tanggal') ?? date('Y-m-d')));
        $keterangan = trim(strip_tags((string) $this->request->getPost('keterangan')));

        if ($posId <= 0 || $jumlah <= 0 || $keterangan === '') {
            return redirect()->back()->with('error', 'Pos Bayar, Nominal Pemasukan, dan Keterangan wajib diisi.');
        }

        $db = \Config\Database::connect();
        $isBulanan = $db->table('fin_jenis_bayar')->where('pos_bayar_id', $posId)->where('tipe', 'bulanan')->countAllResults() > 0;
        $isBebas   = $db->table('fin_jenis_bayar')->where('pos_bayar_id', $posId)->where('tipe', 'bebas')->countAllResults() > 0;

        if (!can_manage_finance_all()) {
            if ($isBulanan && !can_pay_finance_bulanan()) {
                return redirect()->back()->with('error', 'Akses ditolak. Anda tidak berwenang mengelola kas Pos Bayar Bulanan.');
            }
            if ($isBebas && !can_pay_finance_bebas()) {
                return redirect()->back()->with('error', 'Akses ditolak. Anda tidak berwenang mengelola kas Pos Bayar Bebas.');
            }
        }

        $user = session()->get('user');
        $userId = (int) ($user['id'] ?? 0);

        $id = $this->trxModel->insert([
            'pos_bayar_id' => $posId,
            'tanggal'      => $tanggal,
            'tipe'         => 'masuk',
            'jumlah'       => $jumlah,
            'keterangan'   => $keterangan,
            'sinkron_id'   => null,
            'created_by'   => $userId > 0 ? $userId : null,
        ], true);

        audit_log('finance_pos_masuk_manual', 'fin_transaksi_pos', (string) $id, null, [
            'pos_bayar_id' => $posId,
            'jumlah'       => $jumlah,
            'keterangan'   => $keterangan,
        ]);

        return redirect()->to(base_url("admin/finance/transaksi-pos/detail/{$posId}"))
            ->with('success', 'Pemasukan kas manual berhasil dicatat.');
    }

    public function delete($id)
    {
        if (!can_manage_finance_all()) {
            return redirect()->back()->with('error', 'Akses ditolak. Penghapusan mutasi kas hanya dapat dilakukan oleh Staf Utama / Bendahara.');
        }

        $id = (int) $id;
        $trx = $this->trxModel->find($id);
        if (!$trx) {
            return redirect()->back()->with('error', 'Transaksi kas tidak ditemukan.');
        }

        $db = \Config\Database::connect();
        $db->transBegin();
        try {
            // Jika transaksi ini adalah hasil sinkronisasi pembayaran siswa, un-sync pembayaran terkait
            if (!empty($trx['sinkron_id']) && (int) $trx['sinkron_id'] === $id) {
                $db->table('fin_pembayaran')
                    ->where('sinkron_id', $id)
                    ->update([
                        'sinkron_id'       => null,
                        'sinkronisasi_pos' => null,
                    ]);
            }

            $this->trxModel->delete($id);
            $db->transCommit();

            audit_log('finance_pos_delete_trx', 'fin_transaksi_pos', (string) $id, $trx, null);
            return redirect()->back()->with('success', 'Transaksi kas berhasil dihapus.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[TransaksiPosController::delete] ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal menghapus transaksi kas.');
        }
    }

    public function export($posId)
    {
        require_permission('finance.cashflow', base_url('dashboard'));

        $posId = (int) $posId;
        $pos = $this->posModel->find($posId);
        if (!$pos) {
            return redirect()->back()->with('error', 'Pos tidak ditemukan.');
        }

        $start = trim((string) $this->request->getGet('start'));
        $end   = trim((string) $this->request->getGet('end'));

        $db = \Config\Database::connect();
        $builder = $db->table('fin_transaksi_pos tp')
            ->select('tp.*, u.fullname as petugas_name')
            ->join('users u', 'u.id = tp.created_by', 'left')
            ->where('tp.pos_bayar_id', $posId);

        if ($start !== '') {
            $builder->where('tp.tanggal >=', $start);
        }
        if ($end !== '') {
            $builder->where('tp.tanggal <=', $end);
        }

        $list = $builder->orderBy('tp.tanggal', 'ASC')->orderBy('tp.id', 'ASC')->get()->getResultArray();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Arus Kas ' . substr($pos['nama_pos'], 0, 20));

        $sheet->setCellValue('A1', 'LAPORAN ARUS KAS POS BAYAR: ' . strtoupper($pos['nama_pos']));
        $sheet->setCellValue('A2', 'Periode: ' . ($start ?: 'Awal') . ' s.d ' . ($end ?: 'Sekarang'));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $headers = ['No', 'Tanggal', 'Tipe', 'Pemasukan (Rp)', 'Pengeluaran (Rp)', 'Keterangan', 'Petugas'];
        $col = 'A';
        foreach ($headers as $h) {
            $sheet->setCellValue($col . '4', $h);
            $sheet->getStyle($col . '4')->getFont()->setBold(true);
            $col++;
        }

        $rowNum = 5;
        $totalMasuk = 0;
        $totalKeluar = 0;

        foreach ($list as $i => $row) {
            $masuk = $row['tipe'] === 'masuk' ? (float) $row['jumlah'] : 0;
            $keluar = $row['tipe'] === 'keluar' ? (float) $row['jumlah'] : 0;
            $totalMasuk += $masuk;
            $totalKeluar += $keluar;

            $sheet->setCellValue('A' . $rowNum, $i + 1);
            $sheet->setCellValue('B' . $rowNum, $row['tanggal']);
            $sheet->setCellValue('C' . $rowNum, ucfirst($row['tipe']));
            $sheet->setCellValue('D' . $rowNum, $masuk);
            $sheet->setCellValue('E' . $rowNum, $keluar);
            $sheet->setCellValue('F' . $rowNum, $row['keterangan'] ?: '-');
            $sheet->setCellValue('G' . $rowNum, $row['petugas_name'] ?: '-');
            $rowNum++;
        }

        // Baris Total
        $sheet->setCellValue('A' . $rowNum, 'TOTAL');
        $sheet->setCellValue('D' . $rowNum, $totalMasuk);
        $sheet->setCellValue('E' . $rowNum, $totalKeluar);
        $sheet->setCellValue('F' . $rowNum, 'SALDO AKHIR: ' . ($totalMasuk - $totalKeluar));
        $sheet->getStyle('A' . $rowNum . ':G' . $rowNum)->getFont()->setBold(true);

        foreach (range('A', 'G') as $c) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }

        $filename = 'Arus_Kas_' . preg_replace('/[^a-zA-Z0-9]/', '_', $pos['nama_pos']) . '_' . date('Ymd_His') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}
