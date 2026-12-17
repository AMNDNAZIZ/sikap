<?php

/**
 * Finance Helper
 * Standar pemformatan nominal rupiah, bulan akademik (Kalender 1..12 diurutkan Juli-Juni),
 * dan format nomor WhatsApp wali murid untuk modul Keuangan ESPATA.
 */

if (!function_exists('format_rupiah')) {
    function format_rupiah($value, bool $withPrefix = true): string
    {
        $num = (float) ($value ?? 0);
        $formatted = number_format($num, 0, ',', '.');
        return $withPrefix ? 'Rp ' . $formatted : $formatted;
    }
}

if (!function_exists('finance_academic_month_order')) {
    /**
     * Urutan bulan dalam 1 tahun ajaran (Juli s.d. Juni) memakai nomor bulan kalender (1..12).
     */
    function finance_academic_month_order(): array
    {
        return [7, 8, 9, 10, 11, 12, 1, 2, 3, 4, 5, 6];
    }
}

if (!function_exists('finance_month_name')) {
    /**
     * Mengubah nomor bulan kalender (1..12) menjadi nama bulan Bahasa Indonesia.
     */
    function finance_month_name(?int $calendarMonth): string
    {
        $map = [
            1  => 'Januari',
            2  => 'Februari',
            3  => 'Maret',
            4  => 'April',
            5  => 'Mei',
            6  => 'Juni',
            7  => 'Juli',
            8  => 'Agustus',
            9  => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
        return $map[(int) $calendarMonth] ?? '-';
    }
}

if (!function_exists('finance_academic_month_name')) {
    /**
     * Mengubah urutan bulan tahun ajaran (1=Juli ... 12=Juni) menjadi nama bulan.
     */
    function finance_academic_month_name(?int $academicMonthIndex): string
    {
        $map = [
            1  => 'Juli',
            2  => 'Agustus',
            3  => 'September',
            4  => 'Oktober',
            5  => 'November',
            6  => 'Desember',
            7  => 'Januari',
            8  => 'Februari',
            9  => 'Maret',
            10 => 'April',
            11 => 'Mei',
            12 => 'Juni',
        ];
        return $map[(int) $academicMonthIndex] ?? finance_month_name($academicMonthIndex);
    }
}

if (!function_exists('finance_academic_to_calendar_month')) {
    /**
     * Mengonversi indeks bulan tahun ajaran aplikasi bayaran (1=Juli ... 12=Juni)
     * menjadi angka bulan kalender (7=Juli ... 12=Desember, 1=Januari ... 6=Juni) yang digunakan ESPATA.
     */
    function finance_academic_to_calendar_month(int $academicMonthIndex): int
    {
        $map = [
            1  => 7,
            2  => 8,
            3  => 9,
            4  => 10,
            5  => 11,
            6  => 12,
            7  => 1,
            8  => 2,
            9  => 3,
            10 => 4,
            11 => 5,
            12 => 6,
        ];
        return $map[$academicMonthIndex] ?? $academicMonthIndex;
    }
}

if (!function_exists('finance_format_wa_phone')) {
    function finance_format_wa_phone(?string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $phone);
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        return $digits;
    }
}

if (!function_exists('finance_student_wa')) {
    /**
     * Ambil nomor telepon/WA utama siswa dari data master students ESPATA.
     * Prioritas: parent_phone -> guardian_phone -> phone.
     */
    function finance_student_wa(?array $student): string
    {
        if (empty($student)) {
            return '';
        }
        foreach (['parent_phone', 'guardian_phone', 'phone'] as $field) {
            $val = trim((string) ($student[$field] ?? ''));
            if ($val !== '') {
                return $val;
            }
        }
        return '';
    }
}

if (!function_exists('finance_payment_methods')) {
    function finance_payment_methods(): array
    {
        return ['Tunai', 'Transfer', 'KJP', 'BPMS'];
    }
}

if (!function_exists('get_setting')) {
    /**
     * Membaca pengaturan dari tabel `settings` ESPATA dengan nilai default fallback.
     */
    function get_setting(string $key, $default = null)
    {
        static $settingsModel = null;
        if ($settingsModel === null) {
            $settingsModel = new \App\Models\SettingsModel();
        }
        $val = $settingsModel->getValue($key);
        return ($val !== null && $val !== '') ? $val : $default;
    }
}

if (!function_exists('is_super_admin')) {
    /**
     * Memeriksa apakah pengguna saat ini adalah Super Admin Utama sistem.
     * Super Admin Utama adalah akun root (ID = 1 atau username 'admin').
     */
    function is_super_admin(?array $user = null): bool
    {
        $u = $user ?? session()->get('user');
        if (empty($u)) {
            return false;
        }
        $id = (int) ($u['id'] ?? 0);
        $username = strtolower((string) ($u['username'] ?? ''));
        return $id === 1 || $username === 'admin';
    }
}

if (!function_exists('finance_user_role')) {
    /**
     * Mengambil tingkat kewenangan keuangan dari pengguna yang sedang login.
     * Return: 'full' | 'bulanan' | 'bebas' | 'readonly' | 'none'
     */
    function finance_user_role(): string
    {
        $session = session();
        if (!$session->get('logged_in')) {
            return 'none';
        }

        $user = $session->get('user');
        if (empty($user)) {
            return 'none';
        }

        $userId = (int) ($user['id'] ?? 0);
        $roleId = (int) ($user['role_id'] ?? 0);

        // 1. Super Admin Utama (ID 1 atau username 'admin') selalu memiliki hak penuh keuangan
        if (is_super_admin($user)) {
            return 'full';
        }

        // 2. Kepala Sekolah (Role 2) selalu bersifat Read-Only (Auditor/Eksekutif)
        if ($roleId === 2) {
            return 'readonly';
        }

        // 3. Administrator Tambahan (Role 1 selain Super Admin) dan Staf (Role 7):
        // Tidak otomatis mendapat hak keuangan. Wajib memiliki atribut finance_role khusus.
        // Jika finance_role adalah 'none' (Admin Teknis / IT / Operator), mereka TIDAK BISA mengakses modul keuangan.
        if ($roleId === 1 || $roleId === 7) {
            $fRole = $user['finance_role'] ?? null;
            if ($fRole === null && $userId > 0) {
                try {
                    $row = db_connect()->table('users')->select('finance_role')->where('id', $userId)->get()->getRowArray();
                    $fRole = $row['finance_role'] ?? 'none';
                    $user['finance_role'] = $fRole;
                    $session->set('user', $user);
                } catch (\Throwable $e) {
                    $fRole = 'none';
                }
            }
            return in_array($fRole, ['full', 'bulanan', 'bebas', 'readonly'], true) ? $fRole : 'none';
        }

        return 'none';
    }
}

if (!function_exists('can_access_finance')) {
    /**
     * Memeriksa apakah pengguna berhak membuka modul keuangan sekolah swasta
     */
    function can_access_finance(): bool
    {
        if (function_exists('is_school_swasta') && !is_school_swasta()) {
            return false;
        }
        return finance_user_role() !== 'none';
    }
}

if (!function_exists('can_manage_finance_all')) {
    /**
     * Staf Utama / Admin yang berhak mengelola master, tarif, void, dan seluruh sub-modul
     */
    function can_manage_finance_all(): bool
    {
        return finance_user_role() === 'full';
    }
}

if (!function_exists('can_pay_finance_bulanan')) {
    /**
     * Berhak memproses pembayaran tagihan bulanan (SPP)
     * (Staf Utama atau Staf Kedua - Kasir Bulanan)
     */
    function can_pay_finance_bulanan(): bool
    {
        return in_array(finance_user_role(), ['full', 'bulanan'], true);
    }
}

if (!function_exists('can_pay_finance_bebas')) {
    /**
     * Berhak memproses pembayaran tagihan bebas (DSP, Gedung, Seragam, dll)
     * (Staf Utama atau Staf Ketiga - Kasir Bebas)
     */
    function can_pay_finance_bebas(): bool
    {
        return in_array(finance_user_role(), ['full', 'bebas'], true);
    }
}

if (!function_exists('is_finance_readonly')) {
    /**
     * Menandakan apakah pengguna hanya memiliki hak pantau (Read-Only)
     * (Kepala Sekolah atau Staf Yayasan)
     */
    function is_finance_readonly(): bool
    {
        return finance_user_role() === 'readonly';
    }
}

if (!function_exists('finance_role_label')) {
    /**
     * Label representasi manusia untuk tingkat kewenangan keuangan
     */
    function finance_role_label(?string $role = null): string
    {
        $r = $role ?? finance_user_role();
        $map = [
            'full'     => 'Staf Utama / Admin Keuangan (Akses Penuh)',
            'bulanan'  => 'Staf Kedua (Kasir Bulanan)',
            'bebas'    => 'Staf Ketiga (Kasir Bebas)',
            'readonly' => 'Staf Yayasan / Auditor (Read-Only)',
            'none'     => 'Bukan Pengelola Keuangan (Tidak Ada Akses)',
        ];
        return $map[$r] ?? 'Tidak Dikenal';
    }
}

if (!function_exists('finance_default_wa_tagihan_template')) {
    function finance_default_wa_tagihan_template(): string
    {
        return "*PEMBERITAHUAN TAGIHAN / TUNGGAKAN*\n"
            . "{nama_sekolah}\n\n"
            . "Yth. Orang Tua / Wali Murid dari:\n"
            . "Nama  : {nama}\n"
            . "NIS   : {nis}\n"
            . "Kelas : {kelas}\n"
            . "Batas : s.d. {bulan}\n\n"
            . "Rincian Tagihan:\n"
            . "{rincian}\n\n"
            . "*Total Tagihan: {total}*\n\n"
            . "Mohon untuk segera melakukan penyelesaian pembayaran melalui loket kasir sekolah atau transfer rekening.\n"
            . "Info & Konfirmasi: {no_hp_sekolah}";
    }
}

if (!function_exists('finance_default_wa_pembayaran_template')) {
    function finance_default_wa_pembayaran_template(): string
    {
        return "*BUKTI PEMBAYARAN - {nama_sekolah}*\n\n"
            . "Alhamdulillah, terima kasih pembayaran telah berhasil kami terima:\n"
            . "Nama    : {nama}\n"
            . "NIS     : {nis}\n"
            . "Kelas   : {kelas}\n"
            . "Tanggal : {tanggal_bayar}\n\n"
            . "Rincian Pembayaran:\n"
            . "{rincian_bayar}\n\n"
            . "*Total Dibayar : {total_bayar}*\n"
            . "Sisa Tagihan   : {sisa_tagihan}\n"
            . "Kasir/Petugas  : {nama_kasir}\n\n"
            . "_Simpan pesan digital ini sebagai bukti tanda terima pembayaran sah._\n"
            . "Info/Konfirmasi: {no_hp_sekolah}";
    }
}

if (!function_exists('finance_build_wa_tagihan_message')) {
    /**
     * Membangun teks notifikasi tagihan/tunggakan dengan mengganti placeholder secara dinamis
     */
    function finance_build_wa_tagihan_message(array $params, ?string $customTemplate = null): string
    {
        $template = $customTemplate ?: (string) get_setting('finance_wa_template', finance_default_wa_tagihan_template());
        if (trim($template) === '') {
            $template = finance_default_wa_tagihan_template();
        }

        $namaSekolah = $params['nama_sekolah'] ?? get_setting('school_name', 'ESPATA');
        $kontak = $params['no_hp_sekolah'] ?? $params['kontak_sekolah'] ?? get_setting('finance_info_call_center', get_setting('school_phone', '-'));
        $total = isset($params['total']) ? (is_numeric($params['total']) ? format_rupiah($params['total']) : $params['total']) : 'Rp 0';

        $map = [
            '{nama_sekolah}'   => $namaSekolah,
            '{nama}'           => $params['nama'] ?? '-',
            '{nis}'            => $params['nis'] ?? '-',
            '{kelas}'          => $params['kelas'] ?? '-',
            '{bulan}'          => $params['bulan'] ?? '-',
            '{rincian}'        => $params['rincian'] ?? '-',
            '{total}'          => $total,
            '{total_tunggakan}'=> $total,
            '{no_hp_sekolah}'  => $kontak,
            '{kontak_sekolah}' => $kontak,
        ];

        return str_replace(array_keys($map), array_values($map), $template);
    }
}

if (!function_exists('finance_build_wa_pembayaran_message')) {
    /**
     * Membangun teks notifikasi bukti pembayaran dengan mengganti placeholder secara dinamis
     */
    function finance_build_wa_pembayaran_message(array $params, ?string $customTemplate = null): string
    {
        $template = $customTemplate ?: (string) get_setting('finance_wa_template_pembayaran', finance_default_wa_pembayaran_template());
        if (trim($template) === '') {
            $template = finance_default_wa_pembayaran_template();
        }

        $namaSekolah = $params['nama_sekolah'] ?? get_setting('school_name', 'ESPATA');
        $kontak = $params['no_hp_sekolah'] ?? $params['kontak_sekolah'] ?? get_setting('finance_info_call_center', get_setting('school_phone', '-'));
        $totalBayar = isset($params['total_bayar']) ? (is_numeric($params['total_bayar']) ? format_rupiah($params['total_bayar']) : $params['total_bayar']) : 'Rp 0';
        $sisaTagihan = isset($params['sisa_tagihan']) ? (is_numeric($params['sisa_tagihan']) ? format_rupiah($params['sisa_tagihan']) : $params['sisa_tagihan']) : 'Rp 0';

        $map = [
            '{nama_sekolah}'   => $namaSekolah,
            '{nama}'           => $params['nama'] ?? '-',
            '{nis}'            => $params['nis'] ?? '-',
            '{kelas}'          => $params['kelas'] ?? '-',
            '{tanggal_bayar}'  => $params['tanggal_bayar'] ?? date('d-m-Y'),
            '{rincian_bayar}'  => $params['rincian_bayar'] ?? '-',
            '{total_bayar}'    => $totalBayar,
            '{sisa_tagihan}'   => $sisaTagihan,
            '{nama_kasir}'     => $params['nama_kasir'] ?? (session('user')['fullname'] ?? 'Kasir Keuangan'),
            '{no_hp_sekolah}'  => $kontak,
            '{kontak_sekolah}' => $kontak,
        ];

        return str_replace(array_keys($map), array_values($map), $template);
    }
}

if (!function_exists('finance_wa_direct_url')) {
    /**
     * Menghasilkan URL direct link WhatsApp Web/App (wa.me)
     */
    function finance_wa_direct_url(string $phone, string $message): string
    {
        $formattedPhone = finance_format_wa_phone($phone);
        return 'https://api.whatsapp.com/send?phone=' . urlencode($formattedPhone) . '&text=' . rawurlencode($message);
    }
}

if (!function_exists('finance_sanitize_support_contacts')) {
    /**
     * Sanitasi array input form kontak bantuan & konfirmasi multi-nomor.
     *
     * @return array<int, array{label: string, name: string, phone: string}>
     */
    function finance_sanitize_support_contacts(array $labels, array $names, array $phones): array
    {
        $result = [];
        $count  = max(count($labels), count($names), count($phones));
        for ($i = 0; $i < $count; $i++) {
            $label = trim((string) ($labels[$i] ?? ''));
            $name  = trim((string) ($names[$i] ?? ''));
            $phone = trim((string) ($phones[$i] ?? ''));
            if ($label === '' && $name === '' && $phone === '') {
                continue;
            }
            if ($phone === '') {
                continue;
            }
            $result[] = [
                'label' => $label !== '' ? $label : 'Layanan Bantuan & Konfirmasi',
                'name'  => $name,
                'phone' => $phone,
            ];
        }
        return $result;
    }
}

if (!function_exists('finance_parse_legacy_call_center')) {
    /**
     * Konversi nilai tunggal lama `finance_info_call_center` menjadi daftar kontak terstruktur.
     *
     * @return array<int, array{label: string, name: string, phone: string}>
     */
    function finance_parse_legacy_call_center(?string $raw): array
    {
        $raw = trim((string) $raw);
        if ($raw === '' || $raw === '-') {
            return [];
        }

        $lines  = preg_split('/[\r\n;]+/', $raw) ?: [];
        $result = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $name  = '';
            $phone = $line;
            if (preg_match('/^(.*?)\s*\(([^)]+)\)\s*$/', $line, $m)) {
                $phone = trim($m[1]);
                $name  = trim($m[2]);
            }
            $result[] = [
                'label' => 'Layanan Bantuan & Konfirmasi',
                'name'  => $name,
                'phone' => $phone,
            ];
        }
        return $result;
    }
}

if (!function_exists('finance_get_support_contacts')) {
    /**
     * Mengambil daftar kontak layanan bantuan & konfirmasi (dengan fallback nilai lama).
     *
     * @return array<int, array{label: string, name: string, phone: string}>
     */
    function finance_get_support_contacts(?string $legacyCallCenter = null): array
    {
        $rawJson = get_setting('finance_support_contacts', null);
        if (is_string($rawJson) && trim($rawJson) !== '') {
            $decoded = json_decode($rawJson, true);
            if (is_array($decoded)) {
                $normalized = [];
                foreach ($decoded as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $phone = trim((string) ($row['phone'] ?? ''));
                    if ($phone === '') {
                        continue;
                    }
                    $normalized[] = [
                        'label' => trim((string) ($row['label'] ?? '')) ?: 'Layanan Bantuan & Konfirmasi',
                        'name'  => trim((string) ($row['name'] ?? '')),
                        'phone' => $phone,
                    ];
                }
                return $normalized;
            }
        }

        $legacy = $legacyCallCenter !== null
            ? $legacyCallCenter
            : (string) get_setting('finance_info_call_center', '');

        return finance_parse_legacy_call_center($legacy);
    }
}

if (!function_exists('finance_format_primary_call_center')) {
    /**
     * Membentuk teks ringkas kontak utama untuk kompatibilitas placeholder `{no_hp_sekolah}`.
     */
    function finance_format_primary_call_center(array $contacts): string
    {
        if (empty($contacts)) {
            return '';
        }
        $first = $contacts[0];
        $phone = trim((string) ($first['phone'] ?? ''));
        $name  = trim((string) ($first['name'] ?? ''));
        $label = trim((string) ($first['label'] ?? ''));
        $note  = $name !== '' ? $name : ($label !== '' && $label !== 'Layanan Bantuan & Konfirmasi' ? $label : '');
        return $note !== '' ? ($phone . ' (' . $note . ')') : $phone;
    }
}

if (!function_exists('finance_sanitize_archive_links')) {
    /**
     * Sanitasi daftar tautan eksternal arsip pembayaran tahun sebelumnya (hanya http/https).
     *
     * @return array<int, array{label: string, url: string}>
     */
    function finance_sanitize_archive_links(array $labels, array $urls): array
    {
        $result = [];
        $count  = max(count($labels), count($urls));
        for ($i = 0; $i < $count; $i++) {
            $label = trim((string) ($labels[$i] ?? ''));
            $url   = trim((string) ($urls[$i] ?? ''));
            if ($url === '' || !preg_match('#^https?://#i', $url) || !filter_var($url, FILTER_VALIDATE_URL)) {
                continue;
            }
            $result[] = [
                'label' => $label !== '' ? $label : 'Arsip Pembayaran Tahun Sebelumnya',
                'url'   => $url,
            ];
        }
        return $result;
    }
}

if (!function_exists('finance_get_archive_links')) {
    /**
     * Mengambil daftar tautan eksternal arsip pembayaran tahun sebelumnya (opsional).
     *
     * @return array<int, array{label: string, url: string}>
     */
    function finance_get_archive_links(): array
    {
        $rawJson = get_setting('finance_archive_links', '');
        if (!is_string($rawJson) || trim($rawJson) === '') {
            return [];
        }
        $decoded = json_decode($rawJson, true);
        if (!is_array($decoded)) {
            return [];
        }

        $labels = [];
        $urls   = [];
        foreach ($decoded as $row) {
            if (!is_array($row)) {
                continue;
            }
            $labels[] = $row['label'] ?? '';
            $urls[]   = $row['url'] ?? '';
        }
        return finance_sanitize_archive_links($labels, $urls);
    }
}

