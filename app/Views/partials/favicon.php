<?php
/**
 * Partial Favicon Seragam ESPATA
 * Prioritas: $school['logo'] -> $school_logo / setting school_logo -> query school_profile -> fallback uploads/logo/espata.png
 */
if (!function_exists('base_url') && function_exists('helper')) {
    try {
        helper('url');
    } catch (\Throwable $e) {
        // Fallback path relatif jika helper url belum siap
    }
}

$faviconLogo = '';
if (isset($school) && is_array($school) && !empty($school['logo'])) {
    $faviconLogo = (string) $school['logo'];
} elseif (!empty($school_logo)) {
    $faviconLogo = (string) $school_logo;
} elseif (function_exists('get_setting')) {
    try {
        $faviconLogo = (string) get_setting('school_logo', '');
    } catch (\Throwable $e) {
        $faviconLogo = '';
    }
} elseif (!isset($school) && class_exists(\Config\Database::class)) {
    try {
        $dbFav = \Config\Database::connect();
        $rowFav = $dbFav->table('school_profile')->select('logo')->get()->getRowArray();
        if (!empty($rowFav['logo'])) {
            $faviconLogo = (string) $rowFav['logo'];
        }
    } catch (\Throwable $e) {
        $faviconLogo = '';
    }
}

$faviconLogo = trim(str_replace('\\', '/', $faviconLogo));
$relPath     = 'uploads/logo/espata.png';

if ($faviconLogo !== '') {
    $candidateRel = str_starts_with($faviconLogo, 'uploads/')
        ? ltrim($faviconLogo, '/')
        : 'uploads/logo/' . ltrim($faviconLogo, '/');

    if (defined('FCPATH')) {
        if (is_file(FCPATH . $candidateRel)) {
            $relPath = $candidateRel;
        }
    } else {
        $relPath = $candidateRel;
    }
}

$ext = strtolower((string) pathinfo($relPath, PATHINFO_EXTENSION));
$mimeType = match ($ext) {
    'ico'        => 'image/x-icon',
    'jpg', 'jpeg'=> 'image/jpeg',
    'webp'       => 'image/webp',
    'svg'        => 'image/svg+xml',
    'gif'        => 'image/gif',
    default      => 'image/png',
};

$faviconHref = function_exists('base_url') ? base_url($relPath) : '/' . ltrim($relPath, '/');
$escFav      = static fn(string $v): string => function_exists('esc')
    ? (string) esc($v)
    : htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>
<link rel="icon" type="<?= $escFav($mimeType) ?>" href="<?= $escFav($faviconHref) ?>">
<link rel="shortcut icon" type="<?= $escFav($mimeType) ?>" href="<?= $escFav($faviconHref) ?>">
<link rel="apple-touch-icon" href="<?= $escFav($faviconHref) ?>">
