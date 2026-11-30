<?php

namespace App\Controllers\Admin\Finance;

use App\Controllers\BaseController;
use App\Libraries\FinanceWaGateway;
use App\Models\SettingsModel;

class WaSettingsController extends BaseController
{
    protected SettingsModel $settingsModel;

    public function __construct()
    {
        $this->settingsModel = new SettingsModel();
        helper(['finance', 'authorization']);
    }

    public function index()
    {
        if (!can_access_finance()) {
            return redirect()->to(base_url('dashboard'))->with('error', 'Akses ditolak.');
        }

        $canManage = can_manage_finance_all();

        $token              = (string) get_setting('finance_wa_token', '');
        $sender             = (string) get_setting('finance_wa_sender', '');
        $templateTagihan    = (string) get_setting('finance_wa_template', finance_default_wa_tagihan_template());
        $templatePembayaran = (string) get_setting('finance_wa_template_pembayaran', finance_default_wa_pembayaran_template());

        $schoolName = (string) get_setting('school_name', 'ESPATA School');
        $kontak     = (string) get_setting('finance_info_call_center', get_setting('school_phone', '0812-3456-7890'));

        // Data dummy untuk live preview interaktif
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

        return view('admin/finance/wa_settings/index', [
            'canManage'              => $canManage,
            'token'                  => $token,
            'sender'                 => $sender,
            'templateTagihan'        => $templateTagihan,
            'templatePembayaran'     => $templatePembayaran,
            'schoolName'             => $schoolName,
            'kontak'                 => $kontak,
            'previewDataTagihan'     => $previewDataTagihan,
            'previewDataPembayaran'  => $previewDataPembayaran,
        ]);
    }

    public function save()
    {
        if (!can_manage_finance_all()) {
            return redirect()->back()->with('error', 'Hanya Staf Utama / Admin Keuangan yang berhak mengubah konfigurasi WhatsApp.');
        }

        $token              = trim((string) $this->request->getPost('finance_wa_token'));
        $sender             = trim((string) $this->request->getPost('finance_wa_sender'));
        $templateTagihan    = $this->request->getPost('finance_wa_template');
        $templatePembayaran = $this->request->getPost('finance_wa_template_pembayaran');

        if (trim((string) $templateTagihan) === '') {
            $templateTagihan = finance_default_wa_tagihan_template();
        }
        if (trim((string) $templatePembayaran) === '') {
            $templatePembayaran = finance_default_wa_pembayaran_template();
        }

        $this->settingsModel->setValue('finance_wa_token', $token);
        $this->settingsModel->setValue('finance_wa_sender', $sender);
        $this->settingsModel->setValue('finance_wa_template', $templateTagihan);
        $this->settingsModel->setValue('finance_wa_template_pembayaran', $templatePembayaran);

        return redirect()->to(base_url('admin/finance/wa-settings'))->with('success', 'Konfigurasi Token dan Template Notifikasi WhatsApp berhasil disimpan.');
    }

    public function testSend()
    {
        if (!can_manage_finance_all()) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Akses ditolak. Kewenangan tidak memadai.',
            ]);
        }

        $targetPhone = trim((string) $this->request->getPost('target_phone'));
        $tipe        = trim((string) $this->request->getPost('tipe')); // 'tagihan' | 'pembayaran'

        if (empty($targetPhone)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nomor WhatsApp tujuan wajib diisi.',
            ]);
        }

        $schoolName = (string) get_setting('school_name', 'ESPATA School');
        $kontak     = (string) get_setting('finance_info_call_center', get_setting('school_phone', '-'));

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

        $gateway = FinanceWaGateway::instance();
        $res     = $gateway->send($targetPhone, $message);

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
