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

        $builder = $this->kasbonModel->orderBy('tanggal', 'DESC')->orderBy('id', 'DESC');
        if ($q !== '') {
            $builder->like('nama', $q);
        }
        if (in_array($status, ['belum', 'lunas'], true)) {
            $builder->where('status', $status);
        }

        $list = $builder->findAll();
        $totalTunggakan = 0;
        foreach ($list as $k) {
            $totalTunggakan += max(0, (float) $k['jumlah'] - (float) $k['dibayar']);
        }

        $teacherList = (new TeacherModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll();

        return view('admin/finance/kasbon/index', [
            'title'          => 'Utang Piutang / Kasbon Pegawai',
            'list'           => $list,
            'kasbon'         => $list,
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

        if ($namaPeminjam === '' || $jumlah <= 0) {
            return redirect()->back()->with('error', 'Nama Peminjam dan Nominal Pinjaman wajib diisi.');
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

        return redirect()->to(base_url('admin/finance/kasbon'))->with('success', 'Pinjaman kasbon berhasil ditambahkan.');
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
            return redirect()->back()->with('error', 'Nominal angsuran harus lebih dari 0.');
        }

        $kasbon = $this->kasbonModel->find($kasbonId);
        if (!$kasbon || $kasbon['status'] === 'lunas') {
            return redirect()->back()->with('error', 'Kasbon tidak ditemukan atau sudah lunas.');
        }

        $sisa = max(0, (float) $kasbon['jumlah'] - (float) $kasbon['dibayar']);
        $jumlahBayar = min($jumlah, $sisa);

        $user = session()->get('user');
        $userId = (int) ($user['id'] ?? 0);

        $db = \Config\Database::connect();
        $db->transBegin();
        try {
            $this->bayarModel->insert([
                'kasbon_id'  => $kasbonId,
                'tanggal'    => $tanggal,
                'jumlah'     => $jumlahBayar,
                'keterangan' => $keterangan ?: 'Angsuran Kasbon',
                'created_by' => $userId > 0 ? $userId : null,
            ]);

            $dibayarBaru = (float) $kasbon['dibayar'] + $jumlahBayar;
            $statusBaru = ($dibayarBaru >= (float) $kasbon['jumlah']) ? 'lunas' : 'belum';

            $this->kasbonModel->update($kasbonId, [
                'dibayar' => $dibayarBaru,
                'status'  => $statusBaru,
            ]);

            $db->transCommit();
            audit_log('finance_kasbon_bayar', 'fin_kasbon_bayar', (string) $kasbonId, null, [
                'kasbon_id' => $kasbonId,
                'jumlah'    => $jumlahBayar,
            ]);

            return redirect()->to(base_url("admin/finance/kasbon/riwayat/{$kasbonId}"))
                ->with('success', 'Angsuran kasbon berhasil dicatat.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[KasbonController::bayar] ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal memproses angsuran kasbon.');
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

        return view('admin/finance/kasbon/riwayat', [
            'title'     => 'Riwayat Kasbon: ' . $kasbon['nama'],
            'kasbon'    => $kasbon,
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

        $kasbon = $this->kasbonModel->find($angsuran['kasbon_id']);
        if (!$kasbon) {
            return redirect()->back()->with('error', 'Kasbon induk tidak ditemukan.');
        }

        $db = \Config\Database::connect();
        $db->transBegin();
        try {
            $this->bayarModel->delete($id);
            $dibayarBaru = max(0, (float) $kasbon['dibayar'] - (float) $angsuran['jumlah']);
            $statusBaru = ($dibayarBaru >= (float) $kasbon['jumlah'] && (float) $kasbon['jumlah'] > 0) ? 'lunas' : 'belum';

            $this->kasbonModel->update($kasbon['id'], [
                'dibayar' => $dibayarBaru,
                'status'  => $statusBaru,
            ]);

            $db->transCommit();
            audit_log('finance_kasbon_hapus_angsuran', 'fin_kasbon_bayar', (string) $id, $angsuran, null);
            return redirect()->back()->with('success', 'Angsuran kasbon berhasil dibatalkan.');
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
        if (!$kasbon || $kasbon['status'] !== 'lunas') {
            return redirect()->back()->with('error', 'Kasbon belum lunas atau tidak ditemukan, tidak bisa dihapus.');
        }

        $db = \Config\Database::connect();
        $db->transBegin();
        try {
            $this->bayarModel->where('kasbon_id', $id)->delete();
            $this->kasbonModel->delete($id);
            $db->transCommit();

            audit_log('finance_kasbon_delete', 'fin_kasbon', (string) $id, $kasbon, null);
            return redirect()->to(base_url('admin/finance/kasbon'))->with('success', 'Kasbon lunas berhasil dihapus.');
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
        $kasbon = $this->kasbonModel->find($id);
        if (!$kasbon) {
            return redirect()->back()->with('error', 'Kasbon tidak ditemukan.');
        }

        $bayarList = $this->bayarModel->where('kasbon_id', $id)->orderBy('tanggal', 'ASC')->findAll();
        $school = (new SchoolModel())->first() ?: [];

        return view('admin/finance/kasbon/cetak', [
            'kasbon'    => $kasbon,
            'bayarList' => $bayarList,
            'school'    => $school,
        ]);
    }

    public function laporan()
    {
        require_permission('finance.kasbon', base_url('dashboard'));

        $bulan = trim((string) $this->request->getGet('bulan'));
        $nama = trim((string) $this->request->getGet('nama'));

        $builder = $this->kasbonModel->orderBy('tanggal', 'DESC');
        if ($bulan !== '') {
            $builder->where("DATE_FORMAT(tanggal, '%Y-%m')", $bulan);
        }
        if ($nama !== '') {
            $builder->like('nama', $nama);
        }

        $list = $builder->findAll();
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
}
