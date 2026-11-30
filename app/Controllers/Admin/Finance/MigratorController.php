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
            $msg = "Migrasi berhasil diselesaikan! {$result['migrated_pos']} Pos, {$result['migrated_jenis']} Jenis Bayar, {$result['migrated_tagihan']} Tagihan, {$result['migrated_bayar']} Pembayaran, {$result['migrated_tx_pos']} Arus Kas, {$result['migrated_kasbon']} Kasbon, {$result['migrated_angsuran']} Angsuran, dan {$result['migrated_student_records']} Riwayat Kelas Siswa Lampau telah disalin ke database ESPATA.";
            return redirect()->to('admin/finance/migrator')->with('message', $msg);
        }

        return redirect()->to('admin/finance/migrator')->with('error', $result['message'] ?? 'Gagal memproses migrasi data.');
    }
}
