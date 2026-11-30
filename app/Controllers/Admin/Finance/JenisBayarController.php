<?php

namespace App\Controllers\Admin\Finance;

use App\Controllers\BaseController;
use App\Models\AcademicYearModel;
use App\Models\Finance\FinJenisBayarModel;
use App\Models\Finance\FinPosBayarModel;
use App\Models\Finance\FinTagihanSiswaModel;

class JenisBayarController extends BaseController
{
    protected FinJenisBayarModel $jenisModel;

    public function __construct()
    {
        $this->jenisModel = new FinJenisBayarModel();
        helper(['authorization', 'finance', 'audit']);
    }

    public function index()
    {
        require_permission('finance.billing', base_url('dashboard'));

        $yearModel = new AcademicYearModel();
        $tahunList = $yearModel->orderBy('start_date', 'DESC')->findAll();
        $activeYear = $yearModel->getActiveYear();
        $selectedYearId = (int) ($this->request->getGet('tahun_ajaran_id') ?: ($activeYear['id'] ?? 0));

        $list = [];
        if ($selectedYearId > 0) {
            $list = $this->jenisModel->withRelations()
                ->where('fin_jenis_bayar.academic_year_id', $selectedYearId)
                ->orderBy('fin_jenis_bayar.tipe', 'ASC')
                ->orderBy('fin_jenis_bayar.nama_jenis_bayar', 'ASC')
                ->findAll();
        }

        return view('admin/finance/jenis_bayar/index', [
            'title'          => 'Jenis Bayar & Pengaturan Tagihan',
            'list'           => $list,
            'posList'        => (new FinPosBayarModel())->where('aktif', 1)->orderBy('nama_pos', 'ASC')->findAll(),
            'tahunList'      => $tahunList,
            'selectedYearId' => $selectedYearId,
            'activeYear'     => $activeYear,
            'canManage'      => can_manage_finance_all(),
        ]);
    }

    public function save()
    {
        if (!can_manage_finance_all()) {
            return redirect()->back()->with('error', 'Akses ditolak. Pengaturan Jenis Bayar hanya dapat dilakukan oleh Staf Utama / Bendahara.');
        }

        $id = (int) ($this->request->getPost('id') ?? 0);
        $posBayarId = (int) $this->request->getPost('pos_bayar_id');
        $yearId = (int) $this->request->getPost('academic_year_id');
        $nama = trim(strip_tags((string) $this->request->getPost('nama_jenis_bayar')));
        $tipe = $this->request->getPost('tipe') === 'bebas' ? 'bebas' : 'bulanan';
        $tarifClean = preg_replace('/[^0-9]/', '', (string) ($this->request->getPost('tarif_default') ?? '0'));
        $tarif = $tarifClean !== '' ? (float) $tarifClean : 0;
        $wajib = $this->request->getPost('wajib') ? 1 : 0;

        if ($posBayarId <= 0 || $yearId <= 0 || $nama === '') {
            return redirect()->back()->with('error', 'Pos Bayar, Tahun Ajaran, dan Nama Jenis Bayar wajib diisi.');
        }

        $payload = [
            'pos_bayar_id'     => $posBayarId,
            'academic_year_id' => $yearId,
            'nama_jenis_bayar' => $nama,
            'tipe'             => $tipe,
            'tarif_default'    => $tarif,
            'wajib'            => $wajib,
        ];

        if ($id > 0) {
            $old = $this->jenisModel->find($id);
            $payload['id'] = $id;
            $this->jenisModel->save($payload);
            audit_log('finance_jenis_update', 'fin_jenis_bayar', (string) $id, $old, $payload);
        } else {
            $newId = $this->jenisModel->insert($payload, true);
            audit_log('finance_jenis_create', 'fin_jenis_bayar', (string) $newId, null, $payload);
        }

        return redirect()->to(base_url("admin/finance/jenis-bayar?tahun_ajaran_id={$yearId}"))
            ->with('success', 'Jenis Bayar berhasil disimpan.');
    }

    public function delete($id)
    {
        if (!can_manage_finance_all()) {
            return redirect()->back()->with('error', 'Akses ditolak. Pengaturan Jenis Bayar hanya dapat dilakukan oleh Staf Utama / Bendahara.');
        }

        $id = (int) $id;
        $jenis = $this->jenisModel->find($id);
        if (!$jenis) {
            return redirect()->back()->with('error', 'Jenis Bayar tidak ditemukan.');
        }

        $hasTagihan = (new FinTagihanSiswaModel())->where('jenis_bayar_id', $id)->countAllResults();
        if ($hasTagihan > 0) {
            return redirect()->back()->with('error', 'Jenis Bayar tidak dapat dihapus karena sudah memiliki data tagihan siswa.');
        }

        $this->jenisModel->delete($id);
        audit_log('finance_jenis_delete', 'fin_jenis_bayar', (string) $id, $jenis, null);

        return redirect()->back()->with('success', 'Jenis Bayar berhasil dihapus.');
    }
}
