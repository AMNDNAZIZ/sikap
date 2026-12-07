<?php
/**
 * Master Template PDF Paket Surat Mutasi Keluar SD (F4 — 215.9mm x 330.2mm / 612.1 x 936.1 pt)
 * Mendukung cetak 1 paket (4 halaman) atau per surat (?doc=1|2|3|4).
 *
 * @var array       $snapshot    Data snapshot immutable
 * @var string      $doc         'paket' | '1' | '2' | '3' | '4'
 * @var string|null $qr_data_uri QR code PNG data URI (hanya ditampilkan di halaman 1)
 */
$school      = $snapshot['school'] ?? [];
$kop         = $school['kop'] ?? \App\Libraries\KopDinasBuilder::build($school);
$letter      = $snapshot['letter'] ?? [];
$student     = $snapshot['student'] ?? [];
$parent      = $snapshot['parent'] ?? [];
$destination = $snapshot['destination'] ?? [];

$pages = match ($doc ?? 'paket') {
    '1'     => ['admin/student_mutation/pdf/_page1_pengantar'],
    '2'     => ['admin/student_mutation/pdf/_page2_dapodik'],
    '3'     => ['admin/student_mutation/pdf/_page3_kelakuan_baik'],
    '4'     => ['admin/student_mutation/pdf/_page4_permohonan'],
    default => [
        'admin/student_mutation/pdf/_page1_pengantar',
        'admin/student_mutation/pdf/_page2_dapodik',
        'admin/student_mutation/pdf/_page3_kelakuan_baik',
        'admin/student_mutation/pdf/_page4_permohonan',
    ],
};

$pageData = [
    'school'      => $school,
    'kop'         => $kop,
    'letter'      => $letter,
    'student'     => $student,
    'parent'      => $parent,
    'destination' => $destination,
    'qr_data_uri' => $qr_data_uri ?? null,
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <style>
    @page {
      size: 612.1pt 936.1pt;
      margin: 20pt 38pt 20pt 38pt;
    }
    * {
      box-sizing: border-box;
    }
    body {
      margin: 0;
      padding: 0;
      font-family: Arial, Helvetica, sans-serif;
      font-size: 11.5pt;
      color: #000000;
      line-height: 1.32;
    }
    .page-break {
      page-break-after: always;
    }
    .sig-bold {
      font-weight: bold;
    }

    /* ===== KOP SURAT DINAS TEKS ===== */
    .kop-wrap {
      width: 100%;
      margin-bottom: 10pt;
    }
    .kop-table {
      width: 100%;
      border-collapse: collapse;
    }
    .kop-logo-cell {
      width: 58pt;
      vertical-align: middle;
      text-align: left;
      padding-right: 6pt;
    }
    .kop-logo-img {
      width: 52pt;
      height: auto;
      max-height: 64pt;
      display: block;
    }
    .kop-spacer-cell {
      width: 16pt;
    }
    .kop-text-cell {
      text-align: center;
      vertical-align: middle;
      line-height: 1.18;
    }
    .kop-line-1,
    .kop-line-2,
    .kop-line-3 {
      font-size: 11pt;
      font-weight: normal;
      letter-spacing: 0.1pt;
    }
    .kop-school-name {
      font-size: 15pt;
      font-weight: bold;
      margin-top: 2pt;
      margin-bottom: 1pt;
    }
    .kop-address,
    .kop-email {
      font-size: 9.5pt;
      font-weight: normal;
    }
    .kop-postal {
      text-align: right;
      font-family: "Times New Roman", Times, serif;
      font-size: 9.5pt;
      margin-top: -1pt;
      margin-bottom: 2pt;
    }
    .kop-divider {
      border-bottom: 1.8pt solid #000000;
      margin-top: 2pt;
    }

    /* ===== HALAMAN 1: SURAT PENGANTAR ===== */
    .p1-content {
      padding: 0 14pt;
      font-size: 10.5pt;
      line-height: 1.22;
    }
    .p1-header-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 4pt;
      margin-bottom: 8pt;
    }
    .p1-header-table td {
      vertical-align: top;
      padding: 0.5pt 0;
    }
    .p1-h-label {
      width: 52pt;
    }
    .p1-h-colon {
      width: 8pt;
      text-align: center;
    }
    .p1-h-val {
      width: 208pt;
      padding-right: 10pt;
    }
    .p1-h-right {
      width: 240pt;
    }
    .p1-yth {
      display: inline-block;
      margin-left: -26pt;
      width: 22pt;
    }
    .p1-city-indent {
      padding-left: 30pt !important;
    }
    .p1-body-indent {
      padding-left: 54pt;
    }
    .p1-opening {
      margin-bottom: 7pt;
      text-align: justify;
    }
    .p1-data-table {
      width: 100%;
      border-collapse: collapse;
    }
    .p1-data-table td {
      vertical-align: top;
      padding: 0.8pt 0;
    }
    .p1-d-no {
      width: 20pt;
    }
    .p1-d-label {
      width: 192pt;
    }
    .p1-d-colon {
      width: 10pt;
      text-align: center;
    }
    .p1-d-val {
      width: auto;
    }
    .p1-enc-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 1pt;
      margin-left: 16pt;
    }
    .p1-enc-table td {
      vertical-align: top;
      padding: 0.5pt 0;
    }
    .p1-enc-key {
      width: 16pt;
    }
    .p1-enc-val {
      text-align: justify;
    }
    .p1-closing {
      margin-top: 8pt;
      margin-bottom: 10pt;
      text-align: justify;
    }

    /* Tanda Tangan Halaman 1 — 1:1 */
    .p1-sig-top {
      width: 100%;
      border-collapse: collapse;
      margin-top: 2pt;
    }
    .p1-sig-top td {
      vertical-align: top;
      line-height: 1.22;
    }
    .p1-sig-left {
      width: 52%;
      padding-left: 14pt;
      padding-right: 10pt;
    }
    .p1-sig-right {
      width: 48%;
      padding-left: 6pt;
    }
    .p1-sig-space-left {
      height: 44pt;
    }
    .p1-sig-space-right {
      height: 70pt;
    }
    .p1-sig-bottom {
      width: 100%;
      border-collapse: collapse;
      margin-top: 10pt;
    }
    .p1-qr-cell {
      width: 20%;
      vertical-align: bottom;
      text-align: left;
      padding-left: 14pt;
    }
    .p1-qr-img {
      width: 54pt;
      height: 54pt;
      display: block;
    }
    .p1-qr-caption {
      font-size: 6.5pt;
      color: #444444;
      line-height: 1.15;
      margin-top: 2pt;
    }
    .p1-sudin-cell {
      width: 60%;
      vertical-align: top;
      text-align: center;
      line-height: 1.22;
    }
    .p1-qr-spacer {
      width: 20%;
    }
    .p1-sudin-meta {
      margin: 0 auto 2pt auto;
      border-collapse: collapse;
      text-align: left;
    }
    .p1-sudin-meta td {
      padding: 0.4pt 2pt;
    }
    .p1-sm-lbl {
      width: 58pt;
    }
    .p1-sudin-menyetujui {
      margin-top: 1pt;
    }
    .p1-sudin-title {
      margin-top: 1pt;
    }
    .p1-sig-space-sudin {
      height: 40pt;
    }

    /* ===== HALAMAN 2 & 3: SURAT KETERANGAN ===== */
    .std-content {
      padding: 0 14pt;
      font-size: 11.5pt;
      line-height: 1.5;
    }
    .std-title {
      text-align: center;
      font-size: 13.5pt;
      font-weight: bold;
      margin-top: 18pt;
      margin-bottom: 24pt;
      line-height: 1.3;
    }
    .std-para {
      margin: 0 0 16pt 0;
      text-align: justify;
    }
    .p3-content .p3-para {
      font-size: 11pt;
      line-height: 1.48;
    }
    .std-data-table {
      width: 100%;
      border-collapse: collapse;
      margin: 4pt 0 18pt 0;
      padding-left: 16pt;
    }
    .std-data-table td {
      vertical-align: top;
      padding: 3.5pt 0;
      font-size: 11.5pt;
    }
    .std-d-label {
      width: 194pt;
      padding-left: 16pt !important;
    }
    .std-d-colon {
      width: 12pt;
      text-align: center;
    }
    .std-d-val {
      width: auto;
    }
    .std-sig-right {
      margin-top: 26pt;
      margin-left: 274pt;
      line-height: 1.35;
      font-size: 11.5pt;
    }
    .std-sig-space {
      height: 76pt;
    }

    /* ===== HALAMAN 4: SURAT PERMOHONAN ORANG TUA ===== */
    .p4-content {
      font-size: 11.5pt;
      line-height: 1.38;
    }
    .p4-title {
      text-align: center;
      font-size: 12pt;
      font-weight: bold;
      margin-top: 16pt;
      margin-bottom: 24pt;
    }
    .p4-recipient {
      margin-bottom: 22pt;
      line-height: 1.38;
    }
    .p4-salutation {
      margin-bottom: 14pt;
      line-height: 1.38;
    }
    .p4-parent-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 10pt;
    }
    .p4-parent-table td {
      vertical-align: top;
      padding: 2pt 0;
    }
    .p4-p-label {
      width: 210pt;
    }
    .p4-p-colon {
      width: 12pt;
      text-align: center;
    }
    .p4-p-val {
      width: auto;
    }
    .p4-bridge {
      margin: 8pt 0 10pt 0;
    }
    .p4-student-table {
      margin-bottom: 16pt;
    }
    .p4-student-table td {
      padding: 2.5pt 0;
    }
    .p4-para {
      margin: 0 0 14pt 0;
      text-align: justify;
      line-height: 1.42;
    }
    .p4-sig-right {
      margin-top: 24pt;
      margin-left: 262pt;
      line-height: 1.38;
    }
    .p4-sig-space {
      height: 74pt;
    }
  </style>
</head>
<body>
  <?php
  $totalPages = count($pages);
  foreach ($pages as $idx => $viewPath):
  ?>
    <div class="<?= ($idx < $totalPages - 1) ? 'page-break' : '' ?>">
      <?= view($viewPath, $pageData) ?>
    </div>
  <?php endforeach ?>
</body>
</html>
