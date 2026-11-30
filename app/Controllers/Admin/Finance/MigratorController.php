<?php

namespace App\Controllers\Admin\Finance;

use App\Controllers\BaseController;
use App\Services\Finance\BayaranMigratorService;

class MigratorController extends BaseController
{
    protected BayaranMigratorService $migratorService;

    public function __construct()
    {
        $this->migratorService = new BayaranMigratorService();
        helper(['finance', 'form']);
    }

    public function index()
    {
        $dbName = $this->request->getGet('source_db') ?: 'bayaran';
        $config = [
            'host' => trim((string) ($this->request->getGet('source_host') ?? '')),
            'user' => trim((string) ($this->request->getGet('source_user') ?? '')),
            'pass' => (string) ($this->request->getGet('source_pass') ?? ''),
            'port' => (int) ($this->request->getGet('source_port') ?? 0),
        ];

        $preview = $this->migratorService->getPreview($dbName, $config);

        return view('admin/finance/migrator/index', [
            'title'     => 'Migrator Data Aplikasi Bayaran',
            'source_db' => $dbName,
            'config'    => $config,
            'preview'   => $preview,
        ]);
    }

    public function preview()
    {
        $dbName = $this->request->getGet('source_db') ?: 'bayaran';
        $config = [
            'host' => trim((string) ($this->request->getGet('source_host') ?? '')),
            'user' => trim((string) ($this->request->getGet('source_user') ?? '')),
            'pass' => (string) ($this->request->getGet('source_pass') ?? ''),
            'port' => (int) ($this->request->getGet('source_port') ?? 0),
        ];

        $preview = $this->migratorService->getPreview($dbName, $config);

        return $this->response->setJSON($preview);
    }

    public function execute()
    {
        $dbName = $this->request->getPost('source_db') ?: 'bayaran';
        $truncate = (bool) $this->request->getPost('truncate_first');
        $config = [
            'host' => trim((string) ($this->request->getPost('source_host') ?? '')),
            'user' => trim((string) ($this->request->getPost('source_user') ?? '')),
            'pass' => (string) ($this->request->getPost('source_pass') ?? ''),
            'port' => (int) ($this->request->getPost('source_port') ?? 0),
        ];

        $result = $this->migratorService->executeMigration($dbName, $truncate, $config);

        if ($result['success']) {
            if (!empty($result['truncate'])) {
                $msg = "Migrasi ulang bersih (Fresh Import) berhasil diselesaikan! Database keuangan diisi ulang: {$result['migrated_pos']} Pos, {$result['migrated_jenis']} Jenis Bayar, {$result['inserted_tagihan']} Tagihan, {$result['inserted_bayar']} Pembayaran, {$result['inserted_tx_pos']} Arus Kas, {$result['inserted_kasbon']} Kasbon, {$result['inserted_angsuran']} Angsuran, dan {$result['migrated_student_records']} Riwayat Kelas Siswa.";
            } else {
                $msg = "Sinkronisasi cerdas berhasil diselesaikan! Data baru: {$result['inserted_tagihan']} tagihan, {$result['inserted_bayar']} kuitansi pembayaran, {$result['inserted_tx_pos']} arus kas, {$result['inserted_kasbon']} kasbon, {$result['inserted_angsuran']} angsuran. Pembaruan data: {$result['updated_tagihan']} tagihan disinkronkan statusnya, {$result['updated_kasbon']} status kasbon diperbarui. Data yang sudah ada sebelumnya ({$result['reused_tagihan']} tagihan &amp; {$result['reused_bayar']} pembayaran) dipertahankan tanpa duplikasi.";
            }
            return redirect()->to('admin/finance/migrator')->with('message', $msg);
        }

        return redirect()->to('admin/finance/migrator')->with('error', $result['message'] ?? 'Gagal memproses migrasi data.');
    }
}
