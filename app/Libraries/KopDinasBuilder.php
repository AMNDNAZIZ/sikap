<?php

namespace App\Libraries;

/**
 * KopDinasBuilder — Membangun struktur data Kop Surat Dinas berbasis teks
 * dari profil sekolah (`school_profile`), termasuk logo daerah (regional_logo)
 * apabila tersedia di disk.
 */
class KopDinasBuilder
{
    public static function build(array $school): array
    {
        $dinasLevel = (($school['dinas_level'] ?? 'provinsi') === 'kota') ? 'kota' : 'provinsi';
        $province   = trim((string) ($school['province'] ?? ''));
        $city       = trim((string) ($school['city_regency'] ?? ''));
        $district   = self::cleanDistrict((string) ($school['district'] ?? ''));
        $address    = trim((string) ($school['address'] ?? ''));
        $phone      = trim((string) ($school['phone'] ?? ''));
        $email      = trim((string) ($school['email'] ?? ''));
        $postalCode = trim((string) ($school['postal_code'] ?? ''));
        $sudinRaw   = trim((string) ($school['sudin_region'] ?? ''));
        $schoolName = trim((string) ($school['name'] ?? 'SEKOLAH DASAR'));

        // Baris 1 Kop: PEMERINTAH PROVINSI ... / PEMERINTAH KOTA ...
        if ($dinasLevel === 'kota') {
            $regionRaw = $city !== '' ? $city : $province;
            $regionClean = self::stripPrefix($regionRaw, ['pemerintah kota', 'pemerintah kabupaten', 'kota administrasi', 'kota', 'kabupaten', 'kab.']);
            $isKab = (bool) preg_match('/^(pemerintah\s+)?kab(\.|upaten)\b/i', $regionRaw);
            $prefixUpper = $isKab ? 'PEMERINTAH KABUPATEN' : 'PEMERINTAH KOTA';
            $prefixTitle = $isKab ? 'Kabupaten' : 'Kota';
            $line1 = $regionClean !== ''
                ? $prefixUpper . ' ' . mb_strtoupper($regionClean, 'UTF-8')
                : $prefixUpper;
            $dinasTarget = 'Dinas Pendidikan ' . $prefixTitle . ($regionClean !== '' ? ' ' . $regionClean : '');
        } else {
            $regionRaw = $province !== '' ? $province : $city;
            $regionClean = self::stripPrefix($regionRaw, ['pemerintah provinsi', 'provinsi', 'prov.', 'prov']);
            $line1 = $regionClean !== ''
                ? 'PEMERINTAH PROVINSI ' . mb_strtoupper($regionClean, 'UTF-8')
                : 'PEMERINTAH PROVINSI';
            $dinasTarget = 'Dinas Pendidikan Provinsi' . ($regionClean !== '' ? ' ' . $regionClean : '');
        }

        // Baris 3 Kop: Wilayah Suku Dinas (opsional)
        $line3 = $sudinRaw !== '' ? mb_strtoupper($sudinRaw, 'UTF-8') : '';

        // Baris 5 Kop: Alamat + Kecamatan + Telepon
        $addrParts = [];
        if ($address !== '') {
            $addrParts[] = $address;
        }
        if ($district !== '') {
            $addrParts[] = 'Kecamatan ' . $district;
        }
        if ($phone !== '') {
            $addrParts[] = 'Telepon ' . $phone;
        }
        $addressLine = implode(' ', $addrParts);

        // Baris 6 Kop: Email
        $emailLine = $email !== '' ? 'Email ' . $email : '';

        // Baris 7 Kop: Kode Pos
        $postalLine = $postalCode !== '' ? 'Kode Pos ' . $postalCode : '';

        // Label Kepala Sudin untuk blok Menyetujui halaman 1
        $kepalaSudinTitle = self::buildKepalaSudinTitle($sudinRaw, $dinasTarget);

        // Nama kota singkat untuk titimangsa (misal "Jakarta" atau "Jakarta Barat")
        $cityDisplay = self::cleanCityDisplay($city !== '' ? $city : $province);

        // Logo daerah base64 (jika tersedia)
        $regionalLogoBase64 = self::resolveRegionalLogoBase64($school);

        return [
            'line1'                => $line1,
            'line2'                => 'DINAS PENDIDIKAN',
            'line3'                => $line3,
            'school_name_upper'    => mb_strtoupper($schoolName, 'UTF-8'),
            'school_name'          => $schoolName,
            'address_line'         => $addressLine,
            'email_line'           => $emailLine,
            'postal_line'          => $postalLine,
            'dinas_level'          => $dinasLevel,
            'dinas_target'         => $dinasTarget,
            'district'             => $district,
            'city_display'         => $cityDisplay,
            'address_raw'          => $address,
            'sudin_region'         => $sudinRaw,
            'kepala_sudin_title'   => $kepalaSudinTitle,
            'regional_logo_base64' => $regionalLogoBase64,
        ];
    }

    public static function cleanDistrict(string $district): string
    {
        $district = trim($district);
        if ($district === '') {
            return '';
        }
        return trim((string) preg_replace('/^(kecamatan|kec\.?)\s+/i', '', $district));
    }

    public static function cleanCityDisplay(string $city): string
    {
        $city = trim($city);
        if ($city === '') {
            return 'Jakarta';
        }
        $cleaned = trim((string) preg_replace('/^(kota\s+administrasi|kota|kabupaten|kab\.?|provinsi|prov\.?)\s+/i', '', $city));
        return $cleaned !== '' ? $cleaned : $city;
    }

    private static function stripPrefix(string $text, array $prefixes): string
    {
        $text = trim($text);
        foreach ($prefixes as $prefix) {
            $pattern = '/^' . preg_quote($prefix, '/') . '\s+/i';
            if (preg_match($pattern, $text)) {
                return trim((string) preg_replace($pattern, '', $text));
            }
        }
        return $text;
    }

    private static function buildKepalaSudinTitle(string $sudinRaw, string $dinasTarget): string
    {
        if ($sudinRaw === '') {
            return 'Kepala ' . $dinasTarget;
        }
        if (preg_match('/^suku\s+dinas\s+pendidikan\s+(.+)$/i', $sudinRaw, $m)) {
            $rest = trim((string) preg_replace('/kota\s+administrasi\s+/i', '', $m[1]));
            return 'Kepala Sudin Pendidikan ' . $rest;
        }
        if (preg_match('/^sudin\s+pendidikan\s+(.+)$/i', $sudinRaw, $m)) {
            return 'Kepala Sudin Pendidikan ' . trim($m[1]);
        }
        if (stripos($sudinRaw, 'kepala ') === 0) {
            return $sudinRaw;
        }
        return 'Kepala ' . $sudinRaw;
    }

    private static function resolveRegionalLogoBase64(array $school): ?string
    {
        $candidates = [];
        if (! empty($school['regional_logo'])) {
            $rel = ltrim((string) $school['regional_logo'], '/');
            $candidates[] = FCPATH . $rel;
            $candidates[] = FCPATH . 'uploads/logo/' . basename($rel);
        }
        // Fallback jika sekolah belum upload regional_logo: gunakan logo daerah default bila ada
        $candidates[] = FCPATH . 'uploads/logo/logo_daerah_default.png';

        foreach ($candidates as $path) {
            if (is_file($path) && is_readable($path)) {
                $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'jpg', 'jpeg' => 'image/jpeg',
                    'gif'         => 'image/gif',
                    'webp'        => 'image/webp',
                    default       => 'image/png',
                };
                $raw = @file_get_contents($path);
                if ($raw !== false && $raw !== '') {
                    return 'data:' . $mime . ';base64,' . base64_encode($raw);
                }
            }
        }

        return null;
    }
}
