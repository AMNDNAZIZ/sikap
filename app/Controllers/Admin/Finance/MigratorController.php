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

        $redirectQuery = ['source_db' => $dbName];
        if ($config['host'] !== '') {
            $redirectQuery['source_host'] = $config['host'];
            $redirectQuery['source_user'] = $config['user'];
            $redirectQuery['source_port'] = $config['port'];
        }
        $redirectUrl = 'admin/finance/migrator?' . http_build_query($redirectQuery);

        if ($result['success']) {
            if (!empty($result['truncate'])) {
                $msg = "Migrasi ulang bersih (Fresh Import) berhasil diselesaikan! Database keuangan diisi ulang dengan pelacakan ID Sumber: "
                    . "{$result['migrated_pos']} Pos, {$result['migrated_jenis']} Jenis Bayar, "
                    . "{$result['inserted_tagihan']} Tagihan, {$result['inserted_bayar']} Pembayaran, "
                    . "{$result['inserted_tx_pos']} Arus Kas, {$result['inserted_kasbon']} Kasbon, "
                    . "{$result['inserted_angsuran']} Angsuran, dan {$result['migrated_student_records']} Riwayat Kelas Siswa.";
            } else {
                $msg = "Sinkronisasi cerdas berbasis ID Sumber berhasil diselesaikan! "
                    . "Baru ditambahkan: {$result['inserted_tagihan']} tagihan, {$result['inserted_bayar']} pembayaran, {$result['inserted_tx_pos']} arus kas, {$result['inserted_kasbon']} kasbon, {$result['inserted_angsuran']} angsuran. "
                    . "Diperbarui: {$result['updated_tagihan']} tagihan, {$result['updated_bayar']} pembayaran, {$result['updated_tx_pos']} arus kas, {$result['updated_kasbon']} kasbon. "
                    . "Dihapus (penyesuaian sumber): {$result['deleted_tagihan']} tagihan, {$result['deleted_bayar']} pembayaran, {$result['deleted_tx_pos']} arus kas. "
                    . "Tetap dipertahankan tanpa duplikasi: {$result['reused_tagihan']} tagihan, {$result['reused_bayar']} pembayaran, {$result['reused_tx_pos']} arus kas.";
            }
            return redirect()->to($redirectUrl)->with('message', $msg);
        }

        return redirect()->to($redirectUrl)->with('error', $result['message'] ?? 'Gagal memproses migrasi data.');
    }
}
