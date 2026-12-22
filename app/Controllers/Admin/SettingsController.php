<?php
// 🎯 Standar Skill Diterapkan: api-design-quality-review (Backend)
// Refs: rekap-file-md/TandaTanganCap/Implementation-Plan-TandaTanganCap.md

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\SettingsModel;

class SettingsController extends BaseController
{
    protected $settingsModel;

    public function __construct()
    {
        $this->settingsModel = new SettingsModel();
    }

    public function kopSurat()
    {
        $year = (int) date('Y');
        $db   = \Config\Database::connect();
        $seqRow = $db->table('letter_number_sequences')->where('year', $year)->get()->getRowArray();
        $maxRow = $db->table('outgoing_letters')
                     ->selectMax('sequence_number')
                ->where('letter_type !=', 'register_sk')
                     ->where('YEAR(issued_at)', $year)
                     ->get()->getRowArray();
        $curLastSeq = max((int)($seqRow['last_sequence'] ?? 0), (int)($maxRow['sequence_number'] ?? 0));

        $data = [
            'title'                       => 'Pengaturan Persuratan & Kop Surat',
            'kop_surat'                   => $this->settingsModel->getValue('kop_surat'),
            'current_year'                => $year,
            'last_sequence'               => $curLastSeq,
            'register_pdf_required' => $this->settingsModel->getValue('register_pdf_required'),
            'letter_number_padding'       => (int) ($this->settingsModel->getValue('letter_number_padding') ?? 3),
            'default_classification_code' => $this->settingsModel->getValue('default_classification_code') ?? 'PK.01.01',
            // Tanda Tangan & Cap Sekolah
            'ks_signature_path'           => $this->settingsModel->getValue('ks_signature_path'),
            'school_seal_path'            => $this->settingsModel->getValue('school_seal_path'),
            'use_signature'               => (bool) $this->settingsModel->getValue('use_signature'),
            'use_seal'                    => (bool) $this->settingsModel->getValue('use_seal'),
        ];

        return view('admin/settings/kop_surat', $data);
    }

    /**
     * Simpan urutan penomoran surat keluar (auto increment)
     */
    public function saveNomorSurat()
    {
        $year         = (int) ($this->request->getPost('year') ?? date('Y'));
        $lastSequence = max(0, (int) ($this->request->getPost('last_sequence') ?? 0));
        $padding      = max(1, min(6, (int) ($this->request->getPost('letter_number_padding') ?? 3)));
        $defaultCode  = trim((string)$this->request->getPost('default_classification_code') ?? 'PK.01.01');

        $db = \Config\Database::connect();
        $db->query("INSERT INTO letter_number_sequences (year, last_sequence, updated_at)
                    VALUES (?, ?, NOW())
                    ON DUPLICATE KEY UPDATE
                        last_sequence = ?,
                        updated_at    = NOW()", [$year, $lastSequence, $lastSequence]);

        $this->settingsModel->setValue('letter_number_padding', (string) $padding);
        $this->settingsModel->setValue('default_classification_code', $defaultCode ?: 'PK.01.01');

        $this->settingsModel->setValue('register_pdf_required', $this->request->getPost('register_pdf_required') === '1' ? '1' : '0');

        $nextNum = \App\Models\OutgoingLetterModel::buildLetterNumber($lastSequence + 1, $year, $padding, $defaultCode);

        return redirect()->back()->with('success', "Penomoran surat berhasil diperbarui. Nomor urut terakhir tahun {$year} diset ke {$lastSequence}. Surat berikutnya akan otomatis bernomor <strong>{$nextNum}</strong>.");
    }

    public function uploadKopSurat()
    {
        $file = $this->request->getFile('kop_file');

        if (!$file->isValid()) {
            return redirect()->back()->with('error', $file->getErrorString());
        }

        $rules = [
            'kop_file' => 'uploaded[kop_file]|is_image[kop_file]|mime_in[kop_file,image/png,image/jpeg,image/jpg]|max_size[kop_file,5120]'
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->with('error', 'File tidak valid. Pastikan format PNG/JPG dan ukuran maksimal 5MB.');
        }

        $targetDir  = FCPATH . 'uploads/settings/';
        $targetName = 'kop_surat_active.' . $file->getExtension();

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        if ($file->move($targetDir, $targetName, true)) {
            $relativePath = 'uploads/settings/' . $targetName;
            $this->settingsModel->setValue('kop_surat', $relativePath);
            return redirect()->back()->with('success', 'Kop surat berhasil diperbarui.');
        }

        return redirect()->back()->with('error', 'Gagal mengunggah file.');
    }

    /**
     * Upload Tanda Tangan Kepala Sekolah (PNG transparan, maks 150KB)
     */
    public function uploadSignature()
    {
        $file = $this->request->getFile('signature_file');

        if (!$file || !$file->isValid()) {
            return redirect()->back()->with('error', 'File tanda tangan tidak valid.');
        }

        $rules = [
            'signature_file' => 'uploaded[signature_file]|mime_in[signature_file,image/png]|max_size[signature_file,150]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->with('error', 'File tidak valid. Wajib format PNG transparan, maksimal 150 KB.');
        }

        $targetDir  = FCPATH . 'uploads/signature/';
        $targetName = 'ks_signature_active.png';

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        if ($file->move($targetDir, $targetName, true)) {
            $this->settingsModel->setValue('ks_signature_path', 'uploads/signature/' . $targetName);
            return redirect()->back()->with('success', 'Tanda tangan Kepala Sekolah berhasil diperbarui.');
        }

        return redirect()->back()->with('error', 'Gagal mengunggah tanda tangan.');
    }

    /**
     * Upload Cap Sekolah (PNG transparan, maks 500KB)
     */
    public function uploadSeal()
    {
        $file = $this->request->getFile('seal_file');

        if (!$file || !$file->isValid()) {
            return redirect()->back()->with('error', 'File cap sekolah tidak valid.');
        }

        $rules = [
            'seal_file' => 'uploaded[seal_file]|mime_in[seal_file,image/png]|max_size[seal_file,500]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->with('error', 'File tidak valid. Wajib format PNG transparan, maksimal 500 KB.');
        }

        $targetDir  = FCPATH . 'uploads/signature/';
        $targetName = 'school_seal_active.png';

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        if ($file->move($targetDir, $targetName, true)) {
            $this->settingsModel->setValue('school_seal_path', 'uploads/signature/' . $targetName);
            return redirect()->back()->with('success', 'Cap sekolah berhasil diperbarui.');
        }

        return redirect()->back()->with('error', 'Gagal mengunggah cap sekolah.');
    }

    /**
     * Simpan preferensi penggunaan tanda tangan & cap (checkbox)
     */
    public function saveSignaturePrefs()
    {
        $useSignature = $this->request->getPost('use_signature') === '1' ? '1' : '0';
        $useSeal      = $this->request->getPost('use_seal')      === '1' ? '1' : '0';

        $this->settingsModel->setValue('use_signature', $useSignature);
        $this->settingsModel->setValue('use_seal', $useSeal);

        return redirect()->back()->with('success', 'Preferensi tanda tangan & cap berhasil disimpan.');
    }

    /**
     * Halaman pengaturan integrasi pembayaran
     */
    public function payment()
    {
        helper(['finance', 'authorization']);
        $schoolName = (string) ($this->settingsModel->getValue('school_name') ?: 'ESPATA School');
        $kontak     = (string) ($this->settingsModel->getValue('finance_info_call_center') ?: $this->settingsModel->getValue('school_phone') ?: '0812-3456-7890');

        $tplTagihan = (string) ($this->settingsModel->getValue('finance_wa_template') ?: finance_default_wa_tagihan_template());
        $tplBayar   = (string) ($this->settingsModel->getValue('finance_wa_template_pembayaran') ?: finance_default_wa_pembayaran_template());

        $previewDataTagihan = [
            'nama_sekolah'   => $schoolName,
            'nama'           => 'Ahmad Budi Santoso',
            'nis'            => '2024001',
            'kelas'          => 'VII-A',
            'bulan'          => 'November',
            'rincian'        => "- SPP Bulanan (November): Rp 250.000\n- Buku & Modul: Rp 150.000",
            'total'          => 400000,
            'no_hp_sekolah'  => $kontak,
        ];

        $previewDataPembayaran = [
            'nama_sekolah'   => $schoolName,
            'nama'           => 'Ahmad Budi Santoso',
            'nis'            => '2024001',
            'kelas'          => 'VII-A',
            'tanggal_bayar'  => date('d-m-Y'),
            'rincian_bayar'  => "- SPP Bulanan (November): Rp 250.000 (Lunas)\n- Angsuran DSP: Rp 500.000",
            'total_bayar'    => 750000,
            'sisa_tagihan'   => 1200000,
            'nama_kasir'     => session('user')['fullname'] ?? 'Bendahara Sekolah',
            'no_hp_sekolah'  => $kontak,
        ];

        $rawCallCenter   = (string) ($this->settingsModel->getValue('finance_info_call_center') ?? '');
        $supportContacts = finance_get_support_contacts($rawCallCenter);
        $archiveLinks    = finance_get_archive_links();

        $data = [
            'title'                      => 'Pengaturan & Integrasi Pembayaran',
            'payment_source_mode'        => $this->settingsModel->getValue('payment_source_mode') ?? 'internal',
            'payment_api_url'            => $this->settingsModel->getValue('payment_api_url') ?? '',
            'payment_api_key'            => $this->settingsModel->getValue('payment_api_key') ?? '',
            'finance_inbound_api_key'    => $this->settingsModel->getValue('finance_inbound_api_key') ?? '',
            'finance_persentase_yayasan' => (float)($this->settingsModel->getValue('finance_persentase_yayasan') ?? 0),
            'finance_prakata'            => $this->settingsModel->getValue('finance_prakata') ?? '',
            'finance_info_rekening'      => $this->settingsModel->getValue('finance_info_rekening') ?? '',
            'finance_info_call_center'   => $rawCallCenter,
            'support_contacts'           => $supportContacts,
            'archive_links'              => $archiveLinks,
            'finance_wa_token'           => $this->settingsModel->getValue('finance_wa_token') ?? '',
            'finance_wa_sender'          => $this->settingsModel->getValue('finance_wa_sender') ?? '',
            'finance_wa_template'        => $tplTagihan,
            'finance_wa_template_pembayaran' => $tplBayar,
            'schoolName'                 => $schoolName,
            'kontak'                     => $kontak,
            'previewDataTagihan'         => $previewDataTagihan,
            'previewDataPembayaran'      => $previewDataPembayaran,
        ];

        return view('admin/settings/payment', $data);
    }

    /**
     * Simpan pengaturan integrasi pembayaran
     */
    public function savePayment()
    {
        helper(['finance']);

        $mode            = trim((string)$this->request->getPost('payment_source_mode')) ?: 'internal';
        $apiUrl          = trim((string)$this->request->getPost('payment_api_url'));
        $apiKey          = trim((string)$this->request->getPost('payment_api_key'));
        $inboundKey      = trim((string)$this->request->getPost('finance_inbound_api_key'));
        $persenYayasan   = (float)$this->request->getPost('finance_persentase_yayasan');
        $prakata         = trim((string)$this->request->getPost('finance_prakata'));
        $infoRekening    = trim((string)$this->request->getPost('finance_info_rekening'));

        $contactLabels   = (array) ($this->request->getPost('support_contact_label') ?? []);
        $contactNames    = (array) ($this->request->getPost('support_contact_name') ?? []);
        $contactPhones   = (array) ($this->request->getPost('support_contact_phone') ?? []);
        $supportContacts = finance_sanitize_support_contacts($contactLabels, $contactNames, $contactPhones);

        $archiveLabels   = (array) ($this->request->getPost('archive_link_label') ?? []);
        $archiveUrls     = (array) ($this->request->getPost('archive_link_url') ?? []);
        $archiveLinks    = finance_sanitize_archive_links($archiveLabels, $archiveUrls);

        $callCenter = !empty($supportContacts)
            ? finance_format_primary_call_center($supportContacts)
            : trim((string)$this->request->getPost('finance_info_call_center'));

        $waToken         = trim((string)$this->request->getPost('finance_wa_token'));
        $waSender        = trim((string)$this->request->getPost('finance_wa_sender'));
        $waTemplate      = trim((string)$this->request->getPost('finance_wa_template'));
        $waTemplateBayar = trim((string)$this->request->getPost('finance_wa_template_pembayaran'));

        $this->settingsModel->setValue('payment_source_mode', $mode);
        $this->settingsModel->setValue('payment_api_url', $apiUrl);
        $this->settingsModel->setValue('payment_api_key', $apiKey);
        $this->settingsModel->setValue('finance_inbound_api_key', $inboundKey);
        $this->settingsModel->setValue('finance_persentase_yayasan', (string)$persenYayasan);
        $this->settingsModel->setValue('finance_prakata', $prakata);
        $this->settingsModel->setValue('finance_info_rekening', $infoRekening);
        $this->settingsModel->setValue('finance_info_call_center', $callCenter);
        $this->settingsModel->setValue('finance_support_contacts', json_encode($supportContacts, JSON_UNESCAPED_UNICODE));
        $this->settingsModel->setValue('finance_archive_links', json_encode($archiveLinks, JSON_UNESCAPED_UNICODE));
        $this->settingsModel->setValue('finance_wa_token', $waToken);
        $this->settingsModel->setValue('finance_wa_sender', $waSender);
        if ($waTemplate !== '') {
            $this->settingsModel->setValue('finance_wa_template', $waTemplate);
        }
        if ($waTemplateBayar !== '') {
            $this->settingsModel->setValue('finance_wa_template_pembayaran', $waTemplateBayar);
        }

        return redirect()->back()->with('success', 'Pengaturan sistem keuangan & integrasi pembayaran berhasil disimpan.');
    }

    /**
     * Uji koneksi ke API pembayaran
     */
    public function testPayment()
    {
        $apiUrl = trim((string)($this->request->getPost('payment_api_url') ?: $this->settingsModel->getValue('payment_api_url')));
        $apiKey = trim((string)($this->request->getPost('payment_api_key') ?: $this->settingsModel->getValue('payment_api_key')));

        if (empty($apiUrl)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'URL Aplikasi Pembayaran belum diisi.'
            ]);
        }

        if (empty($apiKey)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'API Key wajib diisi untuk otentikasi ke aplikasi pembayaran.'
            ]);
        }

        // Uji koneksi ke endpoint /api/payment-info
        $testUrl = rtrim($apiUrl, '/') . '/api/payment-info?test=1';

        try {
            $client = \Config\Services::curlrequest();
            $response = $client->get($testUrl, [
                'headers' => [
                    'Accept'    => 'application/json',
                    'X-API-Key' => $apiKey,
                ],
                'timeout'     => 10,
                'http_errors' => false,
            ]);

            $statusCode = $response->getStatusCode();
            $rawBody    = (string) $response->getBody();
            $body       = json_decode($rawBody, true);

            if ($statusCode === 401) {
                $err = $body['messages']['error'] ?? $body['message'] ?? 'API Key tidak valid atau belum dikonfigurasi di aplikasi pembayaran.';
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Otentikasi Gagal (HTTP 401): ' . $err . ' Pastikan API Key sama persis dengan yang ada di menu Pengaturan Sekolah aplikasi pembayaran.'
                ]);
            }

            // HTTP 400 (Parameter nis diperlukan) atau 200 atau 404 menandakan API Key VALID dan endpoint merespons!
            if ($statusCode === 400 || $statusCode === 200 || $statusCode === 404) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Koneksi Berhasil! API Key valid dan ESPATA berhasil terhubung dengan sistem pembayaran.'
                ]);
            }

            return $this->response->setJSON([
                'success' => false,
                'message' => "Menerima respons HTTP $statusCode dari server pembayaran: " . substr(strip_tags($rawBody), 0, 150)
            ]);
        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal terhubung ke URL pembayaran: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Uji coba kirim pesan WhatsApp via Fonnte Gateway dari halaman Pengaturan
     */
    public function testWaSend()
    {
        helper(['finance', 'authorization']);
        if (!can_manage_finance_all()) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Akses ditolak. Hanya Staf Utama / Admin Keuangan yang berhak melakukan tes pengiriman.',
            ]);
        }

        $targetPhone = trim((string) $this->request->getPost('target_phone'));
        $tipe        = trim((string) $this->request->getPost('tipe')); // 'tagihan' | 'pembayaran'
        $customToken = trim((string) $this->request->getPost('token'));

        if (empty($targetPhone)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nomor WhatsApp tujuan wajib diisi.',
            ]);
        }

        $schoolName = (string) ($this->settingsModel->getValue('school_name') ?: 'ESPATA School');
        $kontak     = (string) ($this->settingsModel->getValue('finance_info_call_center') ?: $this->settingsModel->getValue('school_phone') ?: '-');

        if ($tipe === 'pembayaran') {
            $message = finance_build_wa_pembayaran_message([
                'nama_sekolah'  => $schoolName,
                'nama'          => 'Penerima Uji Coba',
                'nis'           => 'SIMULASI-001',
                'kelas'         => 'Kelas Simulasi',
                'tanggal_bayar' => date('d-m-Y H:i'),
                'rincian_bayar' => "- [UJI COBA] SPP Bulanan: Rp 200.000 (LUNAS)",
                'total_bayar'   => 200000,
                'sisa_tagihan'  => 0,
                'nama_kasir'    => session('user')['fullname'] ?? 'Tester Sistem',
                'no_hp_sekolah' => $kontak,
            ]);
        } else {
            $message = finance_build_wa_tagihan_message([
                'nama_sekolah'  => $schoolName,
                'nama'          => 'Penerima Uji Coba',
                'nis'           => 'SIMULASI-001',
                'kelas'         => 'Kelas Simulasi',
                'bulan'         => finance_month_name((int) date('n')),
                'rincian'       => "- [UJI COBA] SPP Bulanan: Rp 200.000\n- [UJI COBA] Biaya Seragam: Rp 150.000",
                'total'         => 350000,
                'no_hp_sekolah' => $kontak,
            ]);
        }

        $tokenToUse  = !empty($customToken) ? $customToken : (string) get_setting('finance_wa_token', '');
        $senderToUse = (string) get_setting('finance_wa_sender', '');
        $gateway     = new \App\Libraries\FinanceWaGateway($tokenToUse, $senderToUse);
        $res         = $gateway->send($targetPhone, $message);

        if ($res['status']) {
            return $this->response->setJSON([
                'success' => true,
                'message' => "Pesan uji coba ({$tipe}) berhasil dikirim ke {$targetPhone}!",
                'detail'  => $res,
                'pesan'   => $message,
            ]);
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => $res['message'] ?? 'Gagal mengirim pesan WhatsApp via Fonnte.',
            'detail'  => $res,
        ]);
    }
}

