<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\SchoolModel;

class School extends BaseController
{
    public function index()
    {
        require_permission('school.manage');
        $this->ensureRegionalLogoColumnExists();

        $model = new SchoolModel();
        $data['school'] = $model->first() ?: []; // hanya 1 baris
        return view('admin/school/index', $data);
    }

    public function update()
    {
        require_permission('school.manage');
        $this->ensureRegionalLogoColumnExists();

        $model = new SchoolModel();
        $id = $this->request->getPost('id');

        $logo = $this->request->getFile('logo');
        $regionalLogo = $this->request->getFile('regional_logo');
        $visionImage = $this->request->getFile('vision_image');
        $logoName = null;
        $regionalLogoName = null;
        $visionImageName = null;

        if ($logo && $logo->isValid() && !$logo->hasMoved()) {
            // Pastikan direktori ada dan writable sebelum move()
            $logoDir = UPLOAD_PATH . 'logo';
            if (!is_dir($logoDir)) {
                mkdir($logoDir, 0755, true);
            }
            if (!is_writable($logoDir)) {
                return redirect()->back()->with('error', 'Direktori upload logo tidak dapat ditulis. Pastikan permission folder "' . $logoDir . '" adalah 755 atau 777.');
            }
            try {
                $logoName = $logo->getRandomName();
                $logo->move($logoDir, $logoName);
            } catch (\Exception $e) {
                log_message('error', 'Logo upload failed: ' . $e->getMessage() . ' | UPLOAD_PATH=' . UPLOAD_PATH . ' | FCPATH=' . FCPATH);
                return redirect()->back()->with('error', 'Gagal upload logo: ' . $e->getMessage());
            }
        }

        if ($regionalLogo && $regionalLogo->isValid() && !$regionalLogo->hasMoved()) {
            $logoDir = UPLOAD_PATH . 'logo';
            if (!is_dir($logoDir)) {
                mkdir($logoDir, 0755, true);
            }
            try {
                $regionalLogoName = $regionalLogo->getRandomName();
                $regionalLogo->move($logoDir, $regionalLogoName);
            } catch (\Exception $e) {
                log_message('error', 'Regional logo upload failed: ' . $e->getMessage());
                return redirect()->back()->with('error', 'Gagal upload logo daerah: ' . $e->getMessage());
            }
        }

        if ($visionImage && $visionImage->isValid() && !$visionImage->hasMoved()) {
            $visionDir = UPLOAD_PATH . 'vision';
            if (!is_dir($visionDir)) {
                mkdir($visionDir, 0755, true);
            }
            if (!is_writable($visionDir)) {
                return redirect()->back()->with('error', 'Direktori upload vision tidak dapat ditulis. Pastikan permission folder "' . $visionDir . '" adalah 755 atau 777.');
            }
            try {
                $visionImageName = $visionImage->getRandomName();
                $visionImage->move($visionDir, $visionImageName);
            } catch (\Exception $e) {
                log_message('error', 'Vision image upload failed: ' . $e->getMessage());
                return redirect()->back()->with('error', 'Gagal upload gambar visi: ' . $e->getMessage());
            }
        }

        $data = [
            'name' => $this->request->getPost('name'),
            'npsn' => $this->request->getPost('npsn'),
            'nis_nss_nds' => $this->request->getPost('nis_nss_nds'),
            'address' => $this->request->getPost('address'),
            'village' => $this->request->getPost('village'),
            'district' => $this->request->getPost('district'),
            'city_regency' => $this->request->getPost('city_regency'),
            'province' => $this->request->getPost('province'),
            'phone' => $this->request->getPost('phone'),
            'email' => $this->request->getPost('email'),
            'website' => $this->request->getPost('website'),
            'headmaster' => $this->request->getPost('headmaster'),
            'principal_nip' => $this->request->getPost('principal_nip'),
            'level' => $this->request->getPost('level'),
            'status' => $this->request->getPost('status'),
            'vision' => $this->request->getPost('vision'),
            'mission' => $this->request->getPost('mission'),
            'facebook' => $this->request->getPost('facebook'),
            'instagram' => $this->request->getPost('instagram'),
            'youtube' => $this->request->getPost('youtube'),
            'tiktok' => $this->request->getPost('tiktok'),
            'twitter' => $this->request->getPost('twitter'),
            'latitude' => $this->request->getPost('latitude') ?: null,
            'longitude' => $this->request->getPost('longitude') ?: null,
        ];

        // Kolom tambahan untuk Kop Dinas & Surat Mutasi (aman jika migrasi belum dijalankan)
        $db = \Config\Database::connect();
        $dinasLevel = $this->request->getPost('dinas_level');
        $dinasLevel = in_array($dinasLevel, ['kota', 'provinsi'], true) ? $dinasLevel : 'provinsi';
        $showLandingPost = $this->request->getPost('show_landing_page');
        $showLandingPage = ($showLandingPost === '0' || $showLandingPost === 0) ? 0 : 1;

        $mutationSchoolFields = [
            'show_landing_page' => $showLandingPage,
            'postal_code'       => trim((string) $this->request->getPost('postal_code')) ?: null,
            'dinas_level'       => $dinasLevel,
            'sudin_region'      => trim((string) $this->request->getPost('sudin_region')) ?: null,
            'kasatpel_name'     => trim((string) $this->request->getPost('kasatpel_name')) ?: null,
            'kasatpel_nip'      => trim((string) $this->request->getPost('kasatpel_nip')) ?: null,
            'kepala_sudin_name' => trim((string) $this->request->getPost('kepala_sudin_name')) ?: null,
            'kepala_sudin_nip'  => trim((string) $this->request->getPost('kepala_sudin_nip')) ?: null,
        ];
        foreach ($mutationSchoolFields as $col => $val) {
            if ($db->fieldExists($col, 'school_profile')) {
                $data[$col] = $val;
            }
        }

        if ($logoName) {
            $data['logo'] = $logoName;
        }

        if ($regionalLogoName) {
            $db = \Config\Database::connect();
            if ($db->fieldExists('regional_logo', 'school_profile')) {
                $data['regional_logo'] = 'uploads/logo/' . $regionalLogoName;
            } else {
                log_message('warning', 'Column regional_logo not found in school_profile, skipping field to prevent database error.');
            }
        }

        if ($visionImageName) {
            $data['vision_image'] = $visionImageName;
        }

        if ($id) {
            // Jika update, pastikan level tidak null jika ada nilai lama
            $existing = $model->find($id);
            if (empty($data['level']) && !empty($existing['level'])) {
                $data['level'] = $existing['level']; // Pertahankan nilai lama jika tidak diubah
            }
            $model->update($id, $data);
        } else {
            // Jika insert baru, level wajib diisi (bisa tambah validasi jika perlu)
            if (empty($data['level'])) {
                $data['level'] = 1; // Default ke SD jika kosong
            }
            $model->insert($data);
        }

        // Clear cached school status & landing page mode agar perubahan langsung berlaku
        cache()->delete('school_status');
        cache()->delete('school_show_landing_page');

        return redirect()->to('/admin/school')->with('success', 'Identitas sekolah berhasil disimpan');
    }

    /**
     * Memastikan kolom regional_logo tersedia di tabel school_profile secara otomatis (self-healing)
     */
    private function ensureRegionalLogoColumnExists(): void
    {
        try {
            $db = \Config\Database::connect();
            if (!$db->fieldExists('regional_logo', 'school_profile')) {
                $forge = \Config\Database::forge();
                $forge->addColumn('school_profile', [
                    'regional_logo' => [
                        'type'       => 'VARCHAR',
                        'constraint' => 255,
                        'null'       => true,
                        'default'    => null,
                        'after'      => 'logo',
                    ],
                ]);
            }
        } catch (\Throwable $e) {
            log_message('warning', '[School] Auto-add regional_logo column notice: ' . $e->getMessage());
        }
    }
}
