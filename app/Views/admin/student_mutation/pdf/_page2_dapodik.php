<?php
/**
 * Halaman 2 — Surat Keterangan Dikeluarkan dari Aplikasi Dapodik (tanpa nomor & tanpa QR)
 * Tata letak & posisi tanda tangan 1:1 dengan contoh dokumen F4.
 */
$dotsShort = '.............................';

$schoolName    = $school['name'] ?? '.........................';
$cityDisplay   = $school['city_display'] ?? 'Jakarta';
$principalName = trim((string) ($school['principal_name'] ?? '')) ?: $dotsShort;
$principalNip  = trim((string) ($school['principal_nip'] ?? '')) ?: $dotsShort;

$studentName  = trim((string) ($student['name'] ?? '')) ?: $dotsShort;
$studentNik   = trim((string) ($student['nik'] ?? '')) ?: $dotsShort;
$studentNisn  = trim((string) ($student['nisn'] ?? '')) ?: $dotsShort;
$birthPlace   = trim((string) ($student['birth_place'] ?? ''));
$birthDateTxt = \App\Services\MutationLetterService::formatTanggalIndo($student['birth_date'] ?? null);
$ttlText      = ($birthPlace !== '' ? $birthPlace . ', ' : '') . $birthDateTxt;
$className    = trim((string) ($student['class_name'] ?? '')) ?: '-';
$semester     = trim((string) ($student['semester'] ?? '')) ?: '-';

$tanggalIndo  = \App\Services\MutationLetterService::formatTanggalIndo($letter['mutation_date'] ?? null);
$tahunMutasi  = $letter['year'] ?? date('Y', strtotime($letter['mutation_date'] ?? 'now'));
?>
<div class="page-sheet">
  <?= view('admin/student_mutation/pdf/_kop_dinas', ['kop' => $kop]) ?>

  <div class="std-content">
    <div class="std-title">
      <div>SURAT KETERANGAN</div>
      <div>DIKELUARKAN DARI APLIKASI DAPODIK</div>
    </div>

    <p class="std-para">
      Yang bertanda tangan di bawah ini Kepala <?= esc($schoolName) ?> dengan ini menerangkan bahwa peserta didik kami :
    </p>

    <table class="std-data-table" width="100%" cellpadding="0" cellspacing="0">
      <tr>
        <td class="std-d-label">Nama</td>
        <td class="std-d-colon">:</td>
        <td class="std-d-val"><?= esc(mb_strtoupper($studentName, 'UTF-8')) ?></td>
      </tr>
      <tr>
        <td class="std-d-label">Tempat dan Tanggal Lahir</td>
        <td class="std-d-colon">:</td>
        <td class="std-d-val"><?= esc($ttlText) ?></td>
      </tr>
      <tr>
        <td class="std-d-label">Kelas / Semester</td>
        <td class="std-d-colon">:</td>
        <td class="std-d-val">Kelas : <?= esc($className) ?> &nbsp;&nbsp; Semester : <?= esc($semester) ?></td>
      </tr>
      <tr>
        <td class="std-d-label">Nomor Induk Kependudukan (NIK)</td>
        <td class="std-d-colon">:</td>
        <td class="std-d-val"><?= esc($studentNik) ?></td>
      </tr>
      <tr>
        <td class="std-d-label">Nomor Induk Siswa Nasional (NISN)</td>
        <td class="std-d-colon">:</td>
        <td class="std-d-val"><?= esc($studentNisn) ?></td>
      </tr>
      <tr>
        <td class="std-d-label">Asal Sekolah</td>
        <td class="std-d-colon">:</td>
        <td class="std-d-val"><?= esc($schoolName) ?></td>
      </tr>
    </table>

    <p class="std-para">
      Nama tersebut di atas telah kami MUTASIKAN dari Aplikasi Data Pokok Pendidikan (DAPODIK) Tahun <?= esc($tahunMutasi) ?> di <?= esc($schoolName) ?>, adapun surat mutasinya akan kami kirimkan menyusul.
    </p>

    <p class="std-para">
      Demikian keterangan ini kami sampaikan untuk dapat digunakan sebagaimana mestinya. Atas perhatiannya kami ucapkan terima kasih.
    </p>

    <!-- Tanda Tangan Halaman 2 — 1:1 kanan rata kiri (x=345) -->
    <div class="std-sig-right">
      <div><?= esc($cityDisplay) ?>, <?= esc($tanggalIndo) ?></div>
      <div>Kepala <?= esc($schoolName) ?></div>
      <div class="std-sig-space"></div>
      <div class="sig-bold"><?= esc($principalName) ?></div>
      <div class="sig-bold">NIP. <?= esc($principalNip) ?></div>
    </div>
  </div>
</div>
