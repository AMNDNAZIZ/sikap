<?php
/**
 * Halaman 4 — Surat Permohonan Pindah Sekolah dari Orang Tua/Wali (tanpa nomor & tanpa QR)
 * Tata letak & posisi tanda tangan 1:1 dengan contoh dokumen F4.
 */
$dotsShort = '.............................';

$schoolName    = $school['name'] ?? '.........................';
$schoolAddress = trim((string) ($school['address'] ?? ''));
$district      = trim((string) ($school['district'] ?? ''));
$cityRegency   = trim((string) ($school['city_regency'] ?? '')) ?: ($school['city_display'] ?? 'Jakarta');
$cityDisplay   = $school['city_display'] ?? 'Jakarta';

$schoolAddrLine = $schoolAddress;
if ($district !== '') {
    $schoolAddrLine .= ($schoolAddrLine !== '' ? ', ' : '') . 'Kecamatan ' . $district;
}

$parentName    = trim((string) ($parent['name'] ?? '')) ?: $dotsShort;
$parentJob     = trim((string) ($parent['job'] ?? '')) ?: $dotsShort;
$parentAddress = trim((string) ($parent['address'] ?? '')) ?: $dotsShort;

$studentName  = trim((string) ($student['name'] ?? '')) ?: $dotsShort;
$studentNik   = trim((string) ($student['nik'] ?? '')) ?: $dotsShort;
$studentNisn  = trim((string) ($student['nisn'] ?? '')) ?: $dotsShort;
$birthPlace   = trim((string) ($student['birth_place'] ?? ''));
$birthDateTxt = \App\Services\MutationLetterService::formatTanggalIndo($student['birth_date'] ?? null);
$ttlText      = ($birthPlace !== '' ? $birthPlace . ', ' : '') . $birthDateTxt;
$className    = trim((string) ($student['class_name'] ?? '')) ?: '-';
$semester     = trim((string) ($student['semester'] ?? '')) ?: '-';

$toSchool        = trim((string) ($destination['to_school'] ?? '')) ?: $dotsShort;
$toSchoolAddress = trim((string) ($destination['to_school_address'] ?? '')) ?: $dotsShort;
$reason          = trim((string) ($destination['reason'] ?? '')) ?: 'Permintaan Orang Tua';

$tanggalIndo  = \App\Services\MutationLetterService::formatTanggalIndo($letter['mutation_date'] ?? null);
?>
<div class="page-sheet">
  <?= view('admin/student_mutation/pdf/_kop_dinas', ['kop' => $kop]) ?>

  <div class="std-content p4-content">
    <div class="p4-title">SURAT PERMOHONAN PINDAH SEKOLAH</div>

    <div class="p4-recipient">
      <div>Kepada Yth.</div>
      <div>Kepala <?= esc($schoolName) ?></div>
      <div>di</div>
      <?php if ($schoolAddrLine !== ''): ?>
        <div><?= esc($schoolAddrLine) ?></div>
      <?php endif ?>
      <div><?= esc(\App\Libraries\KopDinasBuilder::cleanCityDisplay($cityRegency)) ?>.</div>
    </div>

    <div class="p4-salutation">
      <div>Dengan hormat,</div>
      <div>Yang bertanda tangan di bawah ini :</div>
    </div>

    <table class="p4-parent-table" width="100%" cellpadding="0" cellspacing="0">
      <tr>
        <td class="p4-p-label">N a m a</td>
        <td class="p4-p-colon">:</td>
        <td class="p4-p-val"><?= esc($parentName) ?></td>
      </tr>
      <tr>
        <td class="p4-p-label">Pekerjaan</td>
        <td class="p4-p-colon">:</td>
        <td class="p4-p-val"><?= esc($parentJob) ?></td>
      </tr>
      <tr>
        <td class="p4-p-label">Alamat</td>
        <td class="p4-p-colon">:</td>
        <td class="p4-p-val"><?= nl2br(esc($parentAddress)) ?></td>
      </tr>
    </table>

    <div class="p4-bridge">Sebagai orang tua /wali murid dari siswa :</div>

    <table class="std-data-table p4-student-table" width="100%" cellpadding="0" cellspacing="0">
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

    <p class="p4-para">
      Dengan ini mengajukan pindah sekolah untuk siswa tersebut di atas ke <?= esc($toSchool) ?> alamat <?= esc($toSchoolAddress) ?>. Dengan alasan <?= esc($reason) ?>.
    </p>

    <p class="p4-para">
      Atas perhatian dan kerjasamanya, kami ucapkan terimakasih.
    </p>

    <!-- Tanda Tangan Halaman 4 — 1:1 kanan rata kiri (x=333) -->
    <div class="p4-sig-right">
      <div><?= esc($cityDisplay) ?>, <?= esc($tanggalIndo) ?></div>
      <div>Hormat kami,</div>
      <div class="p4-sig-space"></div>
      <div class="sig-bold"><?= esc(mb_strtoupper($parentName, 'UTF-8')) ?></div>
    </div>
  </div>
</div>
