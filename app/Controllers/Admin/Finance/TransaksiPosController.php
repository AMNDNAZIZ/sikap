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
        usort($posList, function (array $a, array $b): int {
            $pa = $this->getPosDisplayPriority((string) ($a['nama_pos'] ?? ''));
            $pb = $this->getPosDisplayPriority((string) ($b['nama_pos'] ?? ''));
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }
            $nameCmp = strcasecmp((string) ($a['nama_pos'] ?? ''), (string) ($b['nama_pos'] ?? ''));
            if ($nameCmp !== 0) {
                return $nameCmp;
            }
            return ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0));
        });
        $db = \Config\Database::connect();
        $data = [];

        foreach ($posList as $pos) {
            $summary = $this->getPosSummary((int) $pos['id']);
            $masuk   = $summary['masuk'];
            $keluar  = $summary['keluar'];
            $saldo   = $summary['saldo'];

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
                'id'         => $pos['id'],
                'nama'       => $pos['nama_pos'],
                'keterangan' => $pos['keterangan'] ?? '',
                'masuk'      => (float) $masuk,
                'keluar'     => (float) $keluar,
                'saldo'      => (float) $saldo,
                'unsynced'   => (float) $unsynced,
                'isBulanan'  => $isBulanan,
                'isBebas'    => $isBebas,
                'canManage'  => $canManage,
                'pos'        => $pos,
            ];
        }

        return view('admin/finance/transaksi_pos/index', [
            'title'   => 'Transaksi Pos Bayar',
            'posList' => $data,
        ]);
    }

    public function sinkron($posId = null)
    {
        if (is_finance_readonly()) {
            return redirect()->back()->with('error', 'Akses ditolak. Akun Anda berstatus Read-Only.');
        }

        $posId = (int) ($posId ?: $this->request->getPost('pos_bayar_id'));
        if ($posId <= 0) {
            return redirect()->to(base_url('admin/finance/transaksi-pos'))->with('error', 'Pos Bayar tidak valid atau tidak ditentukan.');
        }

        $pos = $this->posModel->find($posId);
        if (!$pos) {
            return redirect()->to(base_url('admin/finance/transaksi-pos'))->with('error', 'Pos Bayar tidak ditemukan.');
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

        $jenisBayarIds = array_values(array_filter(array_map('intval', $this->jenisBayarModel->where('pos_bayar_id', $posId)->findColumn('id') ?: [])));
        if (empty($jenisBayarIds)) {
            return redirect()->back()->with('error', 'Tidak ada jenis bayar yang terhubung ke Pos ini.');
        }

        $user = session()->get('user');
        $userId = (int) ($user['id'] ?? 0);

        $db->transBegin();
        try {
            // Kunci baris pembayaran belum tersinkron (FOR UPDATE) agar tahan double-submit
            $placeholders = implode(',', array_fill(0, count($jenisBayarIds), '?'));
            $pembayaran = $db->query(
                "SELECT p.id, p.jumlah_bayar FROM fin_pembayaran p INNER JOIN fin_tagihan_siswa t ON t.id = p.tagihan_id WHERE t.jenis_bayar_id IN ({$placeholders}) AND p.sinkron_id IS NULL FOR UPDATE",
                $jenisBayarIds
            )->getResultArray();

            if (empty($pembayaran)) {
                $db->transRollback();
                return redirect()->back()->with('error', 'Tidak ada pembayaran baru yang perlu disinkronkan.');
            }

            $total = array_sum(array_column($pembayaran, 'jumlah_bayar'));
            $payIds = array_column($pembayaran, 'id');

            $trxId = $this->trxModel->insert([
                'pos_bayar_id' => $posId,
                'tanggal'      => date('Y-m-d'),
                'tipe'         => 'masuk',
                'jumlah'       => $total,
                'keterangan'   => 'Sinkronisasi otomatis dari pembayaran siswa',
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

        $db = \Config\Database::connect();

        // 1. Ringkasan Keseluruhan POS (Lifetime Summary) - Sesuai getPosSummary($posId) di aplikasi bayaran
        $summary = $this->getPosSummary($posId);

        // 2. Tahun Ajaran (Digunakan untuk acuan Ringkasan Bulanan)
        $academicYearModel = new AcademicYearModel();
        $semuaTahunAjaran  = $academicYearModel->orderBy('start_date', 'DESC')->orderBy('year', 'DESC')->orderBy('id', 'DESC')->findAll();
        $tahunAjaranId     = $this->request->getGet('tahun_ajaran_id');

        if ($tahunAjaranId) {
            $tahunTerpilih = $academicYearModel->find($tahunAjaranId);
        } else {
            $tahunTerpilih = $academicYearModel->where('is_active', 1)->first() ?? ($semuaTahunAjaran[0] ?? null);
            $tahunAjaranId = $tahunTerpilih['id'] ?? null;
        }

        // Ambil tahun dari format "2024/2025"
        $taName = $tahunTerpilih['year'] ?? ($tahunTerpilih['nama'] ?? '');
        $parts  = explode('/', $taName);
        if (count($parts) === 2) {
            $tahunAwal  = (int) trim($parts[0]);
            $tahunAkhir = (int) trim($parts[1]);
        } else {
            $tahunAwal  = (int) date('Y');
            $tahunAkhir = $tahunAwal + 1;
        }

        $bulanListAkademik = [
            ['nama' => 'Juli',      'bulan' => '07', 'tahun' => $tahunAwal],
            ['nama' => 'Agustus',   'bulan' => '08', 'tahun' => $tahunAwal],
            ['nama' => 'September', 'bulan' => '09', 'tahun' => $tahunAwal],
            ['nama' => 'Oktober',   'bulan' => '10', 'tahun' => $tahunAwal],
            ['nama' => 'November',  'bulan' => '11', 'tahun' => $tahunAwal],
            ['nama' => 'Desember',  'bulan' => '12', 'tahun' => $tahunAwal],
            ['nama' => 'Januari',   'bulan' => '01', 'tahun' => $tahunAkhir],
            ['nama' => 'Februari',  'bulan' => '02', 'tahun' => $tahunAkhir],
            ['nama' => 'Maret',     'bulan' => '03', 'tahun' => $tahunAkhir],
            ['nama' => 'April',     'bulan' => '04', 'tahun' => $tahunAkhir],
            ['nama' => 'Mei',       'bulan' => '05', 'tahun' => $tahunAkhir],
            ['nama' => 'Juni',      'bulan' => '06', 'tahun' => $tahunAkhir],
        ];

        // Ambil filter request
        $filterBulan = trim((string) $this->request->getGet('bulan'));
        $start       = trim((string) $this->request->getGet('start'));
        $end         = trim((string) $this->request->getGet('end'));
        $search      = trim((string) $this->request->getGet('search'));
        $tipe        = trim((string) $this->request->getGet('tipe'));

        // Jika filter bulan dipilih (format YYYY-MM), override start & end persis seperti bayaran
        if (!empty($filterBulan)) {
            $start = $filterBulan . '-01';
            $end   = date('Y-m-t', strtotime($start));
        }

        // 3. Ringkasan bulanan (sesuai rentang tahun ajaran Juli s.d. Juni)
        $startAjaran = "$tahunAwal-07-01";
        $endAjaran   = "$tahunAkhir-06-30";

        $ringkasanQuery = $db->table('fin_transaksi_pos')
            ->select("
                DATE_FORMAT(tanggal, '%Y-%m') AS bulan_tahun,
                SUM(IF(tipe='masuk', jumlah, 0)) AS total_masuk,
                SUM(IF(tipe='keluar', jumlah, 0)) AS total_keluar
            ", false)
            ->where('pos_bayar_id', $posId)
            ->where('tanggal >=', $startAjaran)
            ->where('tanggal <=', $endAjaran)
            ->groupBy("DATE_FORMAT(tanggal, '%Y-%m')")
            ->get()
            ->getResultArray();

        $ringkasanMap = [];
        foreach ($ringkasanQuery as $r) {
            $ringkasanMap[$r['bulan_tahun']] = $r;
        }

        $ringkasanBulanan = [];
        $bulanList = []; // dropdown
        foreach ($bulanListAkademik as $bln) {
            $bt = $bln['tahun'] . '-' . $bln['bulan'];
            $ringkasanBulanan[] = [
                'nama_bulan'  => $bln['nama'] . ' ' . $bln['tahun'],
                'bulan_tahun' => $bt,
                'total_masuk' => (float) ($ringkasanMap[$bt]['total_masuk'] ?? 0),
                'total_keluar'=> (float) ($ringkasanMap[$bt]['total_keluar'] ?? 0),
            ];
            $bulanList[] = [
                'value' => $bt,
                'label' => $bln['nama'] . ' ' . $bln['tahun'],
            ];
        }

        // 4. Saldo Berjalan Kumulatif (Kronologis ASC) - persis seperti bayaran
        $saldoQuery = $db->table('fin_transaksi_pos')->where('pos_bayar_id', $posId);
        if ($start !== '')  $saldoQuery->where('tanggal >=', $start);
        if ($end !== '')    $saldoQuery->where('tanggal <=', $end);
        if ($search !== '') $saldoQuery->like('keterangan', $search);
        if (in_array($tipe, ['masuk', 'keluar'], true)) $saldoQuery->where('tipe', $tipe);

        $semuaTransaksi = $saldoQuery->orderBy('tanggal', 'asc')->orderBy('id', 'asc')->get()->getResultArray();

        $saldoBerjalan = 0;
        $saldoList = [];
        foreach ($semuaTransaksi as $t) {
            $jumlah = (float) $t['jumlah'];
            $saldoBerjalan += ($t['tipe'] === 'masuk') ? $jumlah : -$jumlah;
            $saldoList[$t['id']] = $saldoBerjalan;
        }

        // 5. Transaksi untuk tampilan tabel (DESC) - persis seperti bayaran
        $transaksiQuery = $db->table('fin_transaksi_pos tp')
            ->select('tp.*, tp.sinkron_id as sinkronisasi, u.fullname as petugas_name')
            ->join('users u', 'u.id = tp.created_by', 'left')
            ->where('tp.pos_bayar_id', $posId);
        if ($start !== '')  $transaksiQuery->where('tp.tanggal >=', $start);
        if ($end !== '')    $transaksiQuery->where('tp.tanggal <=', $end);
        if ($search !== '') $transaksiQuery->like('tp.keterangan', $search);
        if (in_array($tipe, ['masuk', 'keluar'], true)) $transaksiQuery->where('tp.tipe', $tipe);

        $transaksi = $transaksiQuery->orderBy('tp.tanggal', 'desc')->orderBy('tp.id', 'desc')->get()->getResultArray();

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
            'title'            => 'Riwayat Transaksi Pos: ' . $pos['nama_pos'],
            'pos'              => $pos,
            'summary'          => $summary,
            'transaksi'        => $transaksi,
            'list'             => $transaksi,
            'saldoList'        => $saldoList,
            'semuaTahunAjaran' => $semuaTahunAjaran,
            'tahunAjaranId'    => $tahunAjaranId,
            'bulanList'        => $bulanList,
            'filterBulan'      => $filterBulan,
            'ringkasanBulanan' => $ringkasanBulanan,
            'start'            => $start,
            'end'              => $end,
            'search'           => $search,
            'tipe'             => $tipe,
            'canManage'        => $canManage,
            'isBulanan'        => $isBulanan,
            'isBebas'          => $isBebas,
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

        return redirect()->back()->with('success', 'Pengeluaran kas berhasil dicatat.');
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

        return redirect()->back()->with('success', 'Pemasukan kas manual berhasil dicatat.');
    }

    public function edit($id)
    {
        require_permission('finance.cashflow', base_url('dashboard'));

        $id = (int) $id;
        $trx = $this->trxModel->find($id);
        if (!$trx) {
            return redirect()->back()->with('error', 'Data transaksi kas tidak ditemukan.');
        }

        // Transaksi hasil sinkronisasi loket kasir tidak boleh diedit secara manual
        if (!empty($trx['sinkron_id'])) {
            return redirect()->back()->with('error', 'Transaksi otomatis hasil sinkronisasi pembayaran siswa tidak dapat diedit langsung.');
        }

        $pos = $this->posModel->find($trx['pos_bayar_id']);
        if (!$pos) {
            return redirect()->back()->with('error', 'Pos Bayar tidak ditemukan.');
        }

        return view('admin/finance/transaksi_pos/edit', [
            'title'     => 'Edit Transaksi Kas: ' . $pos['nama_pos'],
            'transaksi' => $trx,
            'pos'       => $pos,
        ]);
    }

    public function update($id)
    {
        if (is_finance_readonly()) {
            return redirect()->back()->with('error', 'Akses ditolak. Akun Anda berstatus Read-Only.');
        }

        $id = (int) $id;
        $trx = $this->trxModel->find($id);
        if (!$trx) {
            return redirect()->back()->with('error', 'Data transaksi tidak ditemukan.');
        }

        if (!empty($trx['sinkron_id'])) {
            return redirect()->back()->with('error', 'Transaksi hasil sinkronisasi tidak dapat diedit langsung.');
        }

        $posId      = (int) $this->request->getPost('pos_bayar_id');
        $rawJml     = preg_replace('/[^0-9]/', '', (string) ($this->request->getPost('jumlah') ?? '0'));
        $jumlah     = (float) $rawJml;
        $tanggal    = trim((string) ($this->request->getPost('tanggal') ?? date('Y-m-d')));
        $keterangan = trim(strip_tags((string) $this->request->getPost('keterangan')));

        if ($jumlah <= 0 || $keterangan === '') {
            return redirect()->back()->with('error', 'Nominal dan Keterangan wajib diisi.');
        }

        $this->trxModel->update($id, [
            'tanggal'    => $tanggal,
            'jumlah'     => $jumlah,
            'keterangan' => $keterangan,
        ]);

        audit_log('finance_pos_update_trx', 'fin_transaksi_pos', (string) $id, $trx, [
            'tanggal'    => $tanggal,
            'jumlah'     => $jumlah,
            'keterangan' => $keterangan,
        ]);

        return redirect()->to(base_url("admin/finance/transaksi-pos/detail/{$posId}"))
            ->with('success', 'Transaksi kas berhasil diperbarui.');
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
            if (!empty($trx['sinkron_id'])) {
                $db->table('fin_pembayaran')
                    ->where('sinkron_id', $trx['sinkron_id'])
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

    /**
     * Menghitung total pemasukan, pengeluaran, dan saldo kumulatif sepanjang waktu (lifetime) untuk suatu Pos Bayar.
     * Identik 100% dengan getPosSummary($posId) di aplikasi sumber bayaran.
     */
    private function getPosSummary(int $posId): array
    {
        $db = \Config\Database::connect();
        $masuk = $db->table('fin_transaksi_pos')
            ->where('pos_bayar_id', $posId)
            ->where('tipe', 'masuk')
            ->selectSum('jumlah')
            ->get()
            ->getRowArray()['jumlah'] ?? 0;

        $keluar = $db->table('fin_transaksi_pos')
            ->where('pos_bayar_id', $posId)
            ->where('tipe', 'keluar')
            ->selectSum('jumlah')
            ->get()
            ->getRowArray()['jumlah'] ?? 0;

        return [
            'masuk'  => (float) $masuk,
            'keluar' => (float) $keluar,
            'saldo'  => (float) $masuk - (float) $keluar,
        ];
    }

    /**
     * Prioritas urutan tampil Pos Bayar pada /admin/finance/transaksi-pos:
     * 1. SPP, 2. Kegiatan Tahunan, 3. Akhir Tahun, 4. PPDB, 5. Pos lainnya (alfabetis).
     */
    protected function getPosDisplayPriority(string $namaPos): int
    {
        $lower = strtolower(trim($namaPos));
        if (str_contains($lower, 'spp')) {
            return 1;
        }
        if (str_contains($lower, 'kegiatan')) {
            return 2;
        }
        if (str_contains($lower, 'akhir')) {
            return 3;
        }
        if (str_contains($lower, 'ppdb')) {
            return 4;
        }
        return 5;
    }
}
