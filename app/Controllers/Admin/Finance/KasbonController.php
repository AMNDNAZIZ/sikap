<?php

namespace App\Controllers\Admin\Finance;

use App\Controllers\BaseController;
use App\Models\Finance\FinKasbonBayarModel;
use App\Models\Finance\FinKasbonModel;
use App\Models\SchoolModel;
use App\Models\TeacherModel;

class KasbonController extends BaseController
{
    protected FinKasbonModel $kasbonModel;
    protected FinKasbonBayarModel $bayarModel;

    public function __construct()
    {
        $this->kasbonModel = new FinKasbonModel();
        $this->bayarModel   = new FinKasbonBayarModel();
        helper(['authorization', 'finance', 'audit']);
    }

    public function index()
    {
        require_permission('finance.kasbon', base_url('dashboard'));

        $q = trim((string) $this->request->getGet('q'));
        $status = trim((string) $this->request->getGet('status'));
        $perPage = 20;

        // Hitung total sisa pinjaman dari seluruh data yang sesuai filter (lintas semua halaman)
        $sumModel = new FinKasbonModel();
        if ($q !== '') {
            $sumModel->like('nama', $q);
        }
        if (in_array($status, ['belum', 'lunas'], true)) {
            $sumModel->where('status', $status);
        }
        $allMatched = $this->enrichKasbonRows($sumModel->select('id, jumlah, dibayar, status')->findAll());
        $totalTunggakan = 0.0;
        foreach ($allMatched as $k) {
            $totalTunggakan += max(0.0, (float) $k['jumlah'] - (float) $k['dibayar']);
        }

        // Ambil data per 20 baris untuk tabel & pager
        $builder = $this->kasbonModel->orderBy('tanggal', 'DESC')->orderBy('id', 'DESC');
        if ($q !== '') {
            $builder->like('nama', $q);
        }
        if (in_array($status, ['belum', 'lunas'], true)) {
            $builder->where('status', $status);
        }

        $paginatedRows = $builder->paginate($perPage, 'default');
        $list = $this->enrichKasbonRows($paginatedRows);
        $pager = $this->kasbonModel->pager;

        $teacherList = (new TeacherModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll();

        return view('admin/finance/kasbon/index', [
            'title'          => 'Data Kasbon Pegawai',
            'list'           => $list,
            'kasbon'         => $list,
            'pager'          => $pager,
            'currentPage'    => (int) $pager->getCurrentPage('default'),
            'perPage'        => $perPage,
            'totalRows'      => (int) $pager->getTotal('default'),
            'canEdit'        => can_manage_finance_all(),
            'totalTunggakan' => $totalTunggakan,
            'q'              => $q,
            'status'         => $status,
            'teacherList'    => $teacherList,
        ]);
    }

    public function save()
    {
        if (!can_manage_finance_all()) {
            return redirect()->back()->with('error', 'Akses ditolak. Pengelolaan kasbon hanya dapat dilakukan oleh Staf Utama / Bendahara.');
        }

        $teacherId = (int) ($this->request->getPost('teacher_id') ?? 0);
        $namaCustom = trim(strip_tags((string) $this->request->getPost('nama')));
        $rawJml = preg_replace('/[^0-9]/', '', (string) ($this->request->getPost('jumlah') ?? '0'));
        $jumlah = (float) $rawJml;
        $tanggal = trim((string) ($this->request->getPost('tanggal') ?? date('Y-m-d')));
        $keterangan = trim(strip_tags((string) $this->request->getPost('keterangan')));

        $namaPeminjam = $namaCustom;
        if ($teacherId > 0) {
            $teacher = (new TeacherModel())->find($teacherId);
            if ($teacher) {
                $namaPeminjam = $teacher['name'];
            }
        }

        if ($namaPeminjam === '' || $tanggal === '' || $jumlah <= 0) {
            return redirect()->back()->withInput()->with('error', 'Tanggal, Nama Peminjam, dan Nominal pinjaman lebih dari 0 wajib diisi.');
        }

        $user = session()->get('user');
        $userId = (int) ($user['id'] ?? 0);

        $id = $this->kasbonModel->insert([
            'teacher_id' => $teacherId > 0 ? $teacherId : null,
            'tanggal'    => $tanggal,
            'nama'       => $namaPeminjam,
            'jumlah'     => $jumlah,
            'dibayar'    => 0,
            'status'     => 'belum',
            'keterangan' => $keterangan,
            'created_by' => $userId > 0 ? $userId : null,
        ], true);

        audit_log('finance_kasbon_create', 'fin_kasbon', (string) $id, null, [
            'nama'   => $namaPeminjam,
            'jumlah' => $jumlah,
        ]);

        return redirect()->to(base_url('admin/finance/kasbon'))->with('success', 'Kasbon berhasil ditambahkan.');
    }

    public function bayar()
    {
        if (!can_manage_finance_all()) {
            return redirect()->back()->with('error', 'Akses ditolak. Pengelolaan kasbon hanya dapat dilakukan oleh Staf Utama / Bendahara.');
        }

        $kasbonId = (int) $this->request->getPost('kasbon_id');
        $rawJml = preg_replace('/[^0-9]/', '', (string) ($this->request->getPost('jumlah') ?? '0'));
        $jumlah = (float) $rawJml;
        $tanggal = trim((string) ($this->request->getPost('tanggal') ?? date('Y-m-d')));
        $keterangan = trim(strip_tags((string) $this->request->getPost('keterangan')));

        if ($kasbonId <= 0 || $jumlah <= 0) {
            return redirect()->back()->withInput()->with('error', 'Jumlah pembayaran angsuran harus lebih dari 0.');
        }

        $user = session()->get('user');
        $userId = (int) ($user['id'] ?? 0);

        $db = \Config\Database::connect();
        $db->transBegin();
        try {
            $kasbon = $db->query('SELECT * FROM fin_kasbon WHERE id = ? FOR UPDATE', [$kasbonId])->getRowArray();
            if (!$kasbon) {
                $db->transRollback();
                return redirect()->back()->with('error', 'Data kasbon tidak ditemukan.');
            }

            $angsuranRow = $db->table('fin_kasbon_bayar')
                ->where('kasbon_id', $kasbonId)
                ->select('COUNT(id) AS cnt, COALESCE(SUM(jumlah), 0) AS total_bayar')
                ->get()
                ->getRowArray();
            $dibayarAktual = ((int) ($angsuranRow['cnt'] ?? 0) > 0)
                ? (float) ($angsuranRow['total_bayar'] ?? 0)
                : (float) ($kasbon['dibayar'] ?? 0);

            $sisa = max(0.0, (float) $kasbon['jumlah'] - $dibayarAktual);
            if ($sisa <= 0 || $kasbon['status'] === 'lunas') {
                $db->transRollback();
                return redirect()->back()->with('error', 'Kasbon ini sudah lunas.');
            }

            if ($jumlah > $sisa) {
                $db->transRollback();
                return redirect()->back()->withInput()->with(
                    'error',
                    'Jumlah pembayaran melebihi sisa pinjaman (Sisa: ' . format_rupiah($sisa) . ').'
                );
            }

            $this->bayarModel->insert([
                'kasbon_id'  => $kasbonId,
                'tanggal'    => $tanggal ?: date('Y-m-d'),
                'jumlah'     => $jumlah,
                'keterangan' => $keterangan,
                'created_by' => $userId > 0 ? $userId : null,
            ]);

            $dibayarBaru = $dibayarAktual + $jumlah;
            $statusBaru = ($dibayarBaru >= (float) $kasbon['jumlah']) ? 'lunas' : 'belum';

            $this->kasbonModel->update($kasbonId, [
                'dibayar' => $dibayarBaru,
                'status'  => $statusBaru,
            ]);

            $db->transCommit();
            audit_log('finance_kasbon_bayar', 'fin_kasbon_bayar', (string) $kasbonId, null, [
                'kasbon_id' => $kasbonId,
                'jumlah'    => $jumlah,
            ]);

            return redirect()->to(base_url("admin/finance/kasbon/riwayat/{$kasbonId}"))
                ->with('success', 'Pembayaran angsuran berhasil dicatat.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[KasbonController::bayar] ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan sistem saat memproses angsuran.');
        }
    }

    public function riwayat($id)
    {
        require_permission('finance.kasbon', base_url('dashboard'));

        $id = (int) $id;
        $kasbon = $this->kasbonModel->find($id);
        if (!$kasbon) {
            return redirect()->to(base_url('admin/finance/kasbon'))->with('error', 'Kasbon tidak ditemukan.');
        }

        $db = \Config\Database::connect();
        $bayarList = $db->table('fin_kasbon_bayar kb')
            ->select('kb.*, u.fullname as petugas_name')
            ->join('users u', 'u.id = kb.created_by', 'left')
            ->where('kb.kasbon_id', $id)
            ->orderBy('kb.tanggal', 'ASC')
            ->orderBy('kb.id', 'ASC')
            ->get()
            ->getResultArray();

        $kasbon = $this->enrichKasbonRows([$kasbon])[0];

        return view('admin/finance/kasbon/riwayat', [
            'title'     => 'Riwayat Pembayaran Kasbon: ' . $kasbon['nama'],
            'kasbon'    => $kasbon,
            'bayar'     => $bayarList,
            'bayarList' => $bayarList,
            'canEdit'   => can_manage_finance_all(),
        ]);
    }

    public function hapusAngsuran($id)
    {
        if (!can_manage_finance_all()) {
            return redirect()->back()->with('error', 'Akses ditolak. Pengelolaan kasbon hanya dapat dilakukan oleh Staf Utama / Bendahara.');
        }

        $id = (int) $id;
        $angsuran = $this->bayarModel->find($id);
        if (!$angsuran) {
            return redirect()->back()->with('error', 'Data angsuran tidak ditemukan.');
        }

        $kasbonId = (int) $angsuran['kasbon_id'];
        $kasbon = $this->kasbonModel->find($kasbonId);
        if (!$kasbon) {
            return redirect()->back()->with('error', 'Kasbon induk tidak ditemukan.');
        }

        $db = \Config\Database::connect();
        $db->transBegin();
        try {
            $this->bayarModel->delete($id);

            $angsuranRow = $db->table('fin_kasbon_bayar')
                ->where('kasbon_id', $kasbonId)
                ->select('COUNT(id) AS cnt, COALESCE(SUM(jumlah), 0) AS total_bayar')
                ->get()
                ->getRowArray();

            $dibayarBaru = ((int) ($angsuranRow['cnt'] ?? 0) > 0)
                ? (float) ($angsuranRow['total_bayar'] ?? 0)
                : 0.0;
            $statusBaru = ($dibayarBaru >= (float) $kasbon['jumlah'] && (float) $kasbon['jumlah'] > 0) ? 'lunas' : 'belum';

            $this->kasbonModel->update($kasbonId, [
                'dibayar' => $dibayarBaru,
                'status'  => $statusBaru,
            ]);

            $db->transCommit();
            audit_log('finance_kasbon_hapus_angsuran', 'fin_kasbon_bayar', (string) $id, $angsuran, null);
            return redirect()->back()->with('success', 'Angsuran berhasil dihapus.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[KasbonController::hapusAngsuran] ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal membatalkan angsuran.');
        }
    }

    public function delete($id)
    {
        if (!can_manage_finance_all()) {
            return redirect()->back()->with('error', 'Akses ditolak. Pengelolaan kasbon hanya dapat dilakukan oleh Staf Utama / Bendahara.');
        }

        $id = (int) $id;
        $kasbon = $this->kasbonModel->find($id);
        if (!$kasbon) {
            return redirect()->back()->with('error', 'Kasbon tidak ditemukan.');
        }

        $kasbonEnriched = $this->enrichKasbonRows([$kasbon])[0];
        if ($kasbonEnriched['status'] !== 'lunas') {
            return redirect()->back()->with('error', 'Kasbon belum lunas, tidak bisa dihapus.');
        }

        $db = \Config\Database::connect();
        $db->transBegin();
        try {
            $this->bayarModel->where('kasbon_id', $id)->delete();
            $this->kasbonModel->delete($id);
            $db->transCommit();

            audit_log('finance_kasbon_delete', 'fin_kasbon', (string) $id, $kasbon, null);
            return redirect()->to(base_url('admin/finance/kasbon'))->with('success', 'Kasbon berhasil dihapus.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[KasbonController::delete] ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal menghapus kasbon.');
        }
    }

    public function cetak($id)
    {
        require_permission('finance.kasbon', base_url('dashboard'));

        $id = (int) $id;
        $cicilan = $this->bayarModel->find($id);
        if (!$cicilan) {
            return redirect()->back()->with('error', 'Data pembayaran angsuran kasbon tidak ditemukan.');
        }

        $kasbon = $this->kasbonModel->find((int) $cicilan['kasbon_id']);
        if (!$kasbon) {
            return redirect()->back()->with('error', 'Data kasbon induk tidak ditemukan.');
        }

        $school = (new SchoolModel())->first() ?: [];

        return view('admin/finance/kasbon/cetak', [
            'guru'    => $kasbon,
            'kasbon'  => $kasbon,
            'cicilan' => $cicilan,
            'school'  => $school,
        ]);
    }

    public function laporan()
    {
        require_permission('finance.kasbon', base_url('dashboard'));

        $bulan = trim((string) $this->request->getGet('bulan'));
        $nama = trim((string) $this->request->getGet('nama'));

        $builder = $this->kasbonModel->orderBy('tanggal', 'DESC')->orderBy('id', 'DESC');
        if ($bulan !== '') {
            if (ctype_digit($bulan) && (int) $bulan >= 1 && (int) $bulan <= 12) {
                $builder->where('MONTH(tanggal)', (int) $bulan);
            } else {
                $builder->where("DATE_FORMAT(tanggal, '%Y-%m')", $bulan);
            }
        }
        if ($nama !== '') {
            $builder->like('nama', $nama);
        }

        $list = $this->enrichKasbonRows($builder->findAll());
        $school = (new SchoolModel())->first() ?: [];

        return view('admin/finance/kasbon/laporan', [
            'title'  => 'Laporan Kasbon Pegawai',
            'list'   => $list,
            'kasbon' => $list,
            'bulan'  => $bulan,
            'nama'   => $nama,
            'school' => $school,
        ]);
    }

    /**
     * Hitung ulang nominal dibayar & status efektif berdasarkan akumulasi angsuran di fin_kasbon_bayar
     * agar selalu selaras dengan kartu ringkasan Dashboard Keuangan.
     */
    protected function enrichKasbonRows(array $kasbonList): array
    {
        if (empty($kasbonList)) {
            return [];
        }

        $kasbonIds = array_values(array_filter(array_map('intval', array_column($kasbonList, 'id'))));
        $bayarMap = [];
        if (!empty($kasbonIds)) {
            $rows = \Config\Database::connect()->table('fin_kasbon_bayar')
                ->select('kasbon_id, COUNT(id) AS cnt, COALESCE(SUM(jumlah), 0) AS total_bayar')
                ->whereIn('kasbon_id', $kasbonIds)
                ->groupBy('kasbon_id')
                ->get()
                ->getResultArray();
            foreach ($rows as $r) {
                $bayarMap[(int) $r['kasbon_id']] = $r;
            }
        }

        foreach ($kasbonList as &$k) {
            $kid = (int) ($k['id'] ?? 0);
            $agg = $bayarMap[$kid] ?? null;
            $dibayarAktual = ($agg && (int) $agg['cnt'] > 0)
                ? (float) $agg['total_bayar']
                : (float) ($k['dibayar'] ?? 0);

            $jumlah = (float) ($k['jumlah'] ?? 0);
            $k['dibayar'] = $dibayarAktual;
            $k['status'] = ($jumlah > 0 && $dibayarAktual >= $jumlah) ? 'lunas' : 'belum';
        }
        unset($k);

        return $kasbonList;
    }
}
