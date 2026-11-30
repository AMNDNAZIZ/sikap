<?php

namespace App\Controllers\Admin\Finance;

use App\Controllers\BaseController;
use App\Models\Finance\FinJenisBayarModel;
use App\Models\Finance\FinPosBayarModel;
use App\Models\Finance\FinTransaksiPosModel;

class PosBayarController extends BaseController
{
    protected FinPosBayarModel $posModel;

    public function __construct()
    {
        $this->posModel = new FinPosBayarModel();
        helper(['authorization', 'finance', 'audit']);
    }

    public function index()
    {
        require_permission('finance.billing', base_url('dashboard'));

        return view('admin/finance/pos_bayar/index', [
            'title'     => 'Manajemen Pos Bayar',
            'list'      => $this->posModel->orderBy('nama_pos', 'ASC')->findAll(),
            'canManage' => can_manage_finance_all(),
        ]);
    }

    public function save()
    {
        if (!can_manage_finance_all()) {
            return redirect()->back()->with('error', 'Akses ditolak. Pengaturan Pos Bayar hanya dapat dilakukan oleh Staf Utama / Bendahara.');
        }

        $id = (int) ($this->request->getPost('id') ?? 0);
        $namaPos = trim(strip_tags((string) $this->request->getPost('nama_pos')));
        $keterangan = trim(strip_tags((string) $this->request->getPost('keterangan')));
        $aktif = $this->request->getPost('aktif') ? 1 : 0;

        if ($namaPos === '') {
            return redirect()->back()->with('error', 'Nama Pos Bayar wajib diisi.');
        }

        $payload = [
            'nama_pos'   => $namaPos,
            'keterangan' => $keterangan,
            'aktif'      => $aktif,
        ];

        if ($id > 0) {
            $old = $this->posModel->find($id);
            $payload['id'] = $id;
            $this->posModel->save($payload);
            audit_log('finance_pos_update', 'fin_pos_bayar', (string) $id, $old, $payload);
        } else {
            $newId = $this->posModel->insert($payload, true);
            audit_log('finance_pos_create', 'fin_pos_bayar', (string) $newId, null, $payload);
        }

        return redirect()->to(base_url('admin/finance/pos-bayar'))->with('success', 'Pos Bayar berhasil disimpan.');
    }

    public function delete($id)
    {
        if (!can_manage_finance_all()) {
            return redirect()->back()->with('error', 'Akses ditolak. Pengaturan Pos Bayar hanya dapat dilakukan oleh Staf Utama / Bendahara.');
        }

        $id = (int) $id;
        $pos = $this->posModel->find($id);
        if (!$pos) {
            return redirect()->back()->with('error', 'Pos Bayar tidak ditemukan.');
        }

        $usedJenis = (new FinJenisBayarModel())->where('pos_bayar_id', $id)->countAllResults();
        $usedTrx = (new FinTransaksiPosModel())->where('pos_bayar_id', $id)->countAllResults();
        if ($usedJenis > 0 || $usedTrx > 0) {
            return redirect()->back()->with('error', 'Pos Bayar tidak dapat dihapus karena masih digunakan oleh Jenis Bayar atau Arus Kas. Nonaktifkan saja bila tidak lagi dipakai.');
        }

        $this->posModel->delete($id);
        audit_log('finance_pos_delete', 'fin_pos_bayar', (string) $id, $pos, null);

        return redirect()->back()->with('success', 'Pos Bayar berhasil dihapus.');
    }
}
