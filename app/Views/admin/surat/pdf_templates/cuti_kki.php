<?php
$isCutiKki = true;
$letter['subject'] = 'Berita Acara Serah Terima Pekerjaan Selama Cuti';
$months = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$formatDate = static function (string $value) use ($months): string {
    $date = strtotime($value);
    return $date === false ? '-' : date('j', $date) . ' ' . $months[date('n', $date)] . ' ' . date('Y', $date);
};
$values = [
    '{hari}' => $days[date('w', strtotime($letter['issued_at']))],
    '{tanggal}' => $formatDate($letter['issued_at']),
];
foreach ($letter['letter_data'] as $key => $value) {
    if (str_starts_with($key, 'kki_')) {
        $values['{' . substr($key, 4) . '}'] = in_array($key, ['kki_mulai', 'kki_selesai'], true)
            ? $formatDate($value) : esc($value);
    }
}
ob_start();
include __DIR__ . '/_isi_cuti_kki.php';
$processed_body = strtr(ob_get_clean(), $values);
include __DIR__ . '/surat_custom.php';
