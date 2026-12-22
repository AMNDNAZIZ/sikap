<?php

namespace App\Libraries;

// 🎯 Standar Skill Diterapkan: test-case-writing

final class LegerPdfLetterhead
{
    /**
     * Siapkan kop untuk A4 lanskap. Gambar yang tidak sesuai memakai kop teks.
     */
    public static function prepare(?string $dataUri): ?array
    {
        if (!$dataUri) {
            return null;
        }

        $parts = explode(',', $dataUri, 2);
        if (count($parts) !== 2 || !in_array($parts[0], ['data:image/png;base64', 'data:image/jpeg;base64'], true)) {
            return null;
        }

        $bytes = base64_decode($parts[1], true);
        $size = $bytes !== false ? @getimagesizefromstring($bytes) : false;
        if (!$size || !in_array($size[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)) {
            return null;
        }

        [$width, $height] = $size;
        // Gambar kecil atau persegi dapat berupa gambar pengganti dari PDF.
        if ($width < 100 || $height < 10 || $width < 2 * $height) {
            return null;
        }

        // Lebar area cetak A4 lanskap 281 mm, tinggi kop dibatasi agar tidak membuat halaman kosong.
        $widthMm = min(281.0, 33.5 * $width / $height);

        return [
            'src' => 'data:' . $size['mime'] . ';base64,' . base64_encode($bytes),
            'widthMm' => $widthMm,
            'heightMm' => $widthMm * $height / $width,
        ];
    }
}
