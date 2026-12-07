<?php
/**
 * Halaman 1 — Surat Pengantar Perpindahan Peserta Didik (bernomor + QR validasi)
 * Tata letak & posisi tanda tangan 1:1 dengan contoh dokumen F4.
 */
$dotsShort = '.............................';
$dotsLong  = '...........................................';
$dotsNip   = '............................................';

$schoolName      = $school['name'] ?? '.........................';
$district        = $school['district'] ?? '...............';
$cityDisplay     = $school['city_display'] ?? 'Jakarta';
$dinasTarget     = $school['dinas_target'] ?? 'Dinas Pendidikan';
$kepalaSudinTitle = $school['kepala_sudin_title'] ?? ('Kepala ' . $dinasTarget);

$principalName   = trim((string) ($school['principal_name'] ?? '')) ?: $dotsShort;
$principalNip    = trim((string) ($school['principal_nip'] ?? '')) ?: $dotsShort;
$kasatpelName    = trim((string) ($school['kasatpel_name'] ?? '')) ?: $dotsShort;
$kasatpelNip     = trim((string) ($school['kasatpel_nip'] ?? '')) ?: $dotsShort;
$kepalaSudinName = trim((string) ($school['kepala_sudin_name'] ?? '')) ?: $dotsLong;
$kepalaSudinNip  = trim((string) ($school['kepala_sudin_nip'] ?? '')) ?: $dotsNip;

$studentName  = trim((string) ($student['name'] ?? '')) ?: $dotsShort;
$studentNik   = trim((string) ($student['nik'] ?? '')) ?: $dotsShort;
$studentNisn  = trim((string) ($student['nisn'] ?? '')) ?: $dotsShort;
$birthPlace   = trim((string) ($student['birth_place'] ?? ''));
$birthDateTxt = \App\Services\MutationLetterService::formatTanggalIndo($student['birth_date'] ?? null);
$ttlText      = ($birthPlace !== '' ? $birthPlace . ', ' : '') . $birthDateTxt;
$className    = trim((string) ($student['class_name'] ?? '')) ?: '-';
$semester     = trim((string) ($student['semester'] ?? '')) ?: '-';

$parentName    = trim((string) ($parent['name'] ?? '')) ?: $dotsShort;
$parentAddress = trim((string) ($parent['address'] ?? '')) ?: $dotsShort;

$toSchool        = trim((string) ($destination['to_school'] ?? '')) ?: $dotsShort;
$toSchoolAddress = trim((string) ($destination['to_school_address'] ?? '')) ?: $dotsShort;
$reason          = trim((string) ($destination['reason'] ?? '')) ?: 'Permintaan Orang Tua';

$letterNo      = trim((string) ($letter['letter_number'] ?? '')) ?: $dotsShort;
$sifat         = trim((string) ($letter['sifat'] ?? 'Penting')) ?: 'Penting';
$lampiranText  = trim((string) ($letter['attachment_count_text'] ?? '1 (satu) berkas')) ?: '1 (satu) berkas';
$tanggalIndo   = \App\Services\MutationLetterService::formatTanggalIndo($letter['mutation_date'] ?? null);

$enclosuresMap = $letter['enclosures_map'] ?? \App\Services\MutationLetterService::DEFAULT_ENCLOSURES;
$selectedEnc   = $letter['enclosures'] ?? array_keys($enclosuresMap);
?>
<div class="page-sheet">
  <?= view('admin/student_mutation/pdf/_kop_dinas', ['kop' => $kop]) ?>

  <div class="p1-content">
    <!-- Blok Header Surat: Nomor/Sifat/Lampiran/Hal (kiri) & Tanggal/Tujuan (kanan) -->
    <table class="p1-header-table" width="100%" cellpadding="0" cellspacing="0">
      <tr>
        <td class="p1-h-label">Nomor</td>
        <td class="p1-h-colon">:</td>
        <td class="p1-h-val"><?= esc($letterNo) ?></td>
        <td class="p1-h-right"><?= esc($tanggalIndo) ?></td>
      </tr>
      <tr>
        <td class="p1-h-label">Sifat</td>
        <td class="p1-h-colon">:</td>
        <td class="p1-h-val"><?= esc($sifat) ?></td>
        <td class="p1-h-right">&nbsp;</td>
      </tr>
      <tr>
        <td class="p1-h-label">Lampiran</td>
        <td class="p1-h-colon">:</td>
        <td class="p1-h-val"><?= esc($lampiranText) ?></td>
        <td class="p1-h-right"><span class="p1-yth">Yth.</span> Kepada Bidang TK/SD/PLB</td>
      </tr>
      <tr>
        <td class="p1-h-label">Hal</td>
        <td class="p1-h-colon">:</td>
        <td class="p1-h-val">Perpindahan Peserta Didik</td>
        <td class="p1-h-right"><?= esc($dinasTarget) ?></td>
      </tr>
      <tr>
        <td colspan="3"></td>
        <td class="p1-h-right">di</td>
      </tr>
      <tr>
        <td colspan="3"></td>
        <td class="p1-h-right p1-city-indent"><?= esc($cityDisplay) ?></td>
      </tr>
    </table>

    <!-- Badan Surat Menjorok Sejajar Titik Dua Nomor (persis x=113 di contoh) -->
    <div class="p1-body-indent">
      <div class="p1-opening">
        Dengan hormat, menindak lanjuti permohonan pindah dari orang tua/wali peserta didik :
      </div>

      <table class="p1-data-table" width="100%" cellpadding="0" cellspacing="0">
        <tr>
          <td class="p1-d-no">1.</td>
          <td class="p1-d-label">Nama Peserta Didik</td>
          <td class="p1-d-colon">:</td>
          <td class="p1-d-val"><?= esc(mb_strtoupper($studentName, 'UTF-8')) ?></td>
        </tr>
        <tr>
          <td class="p1-d-no">2.</td>
          <td class="p1-d-label">Tempat dan Tanggal Lahir</td>
          <td class="p1-d-colon">:</td>
          <td class="p1-d-val"><?= esc($ttlText) ?></td>
        </tr>
        <tr>
          <td class="p1-d-no">3.</td>
          <td class="p1-d-label">Berasal dari <?= esc($schoolName) ?></td>
          <td class="p1-d-colon">:</td>
          <td class="p1-d-val">Kelas : <?= esc($className) ?> &nbsp;&nbsp; Semester : <?= esc($semester) ?></td>
        </tr>
        <tr>
          <td class="p1-d-no">4.</td>
          <td class="p1-d-label">Nomor Induk Kependudukan (NIK)</td>
          <td class="p1-d-colon">:</td>
          <td class="p1-d-val"><?= esc($studentNik) ?></td>
        </tr>
        <tr>
          <td class="p1-d-no">5.</td>
          <td class="p1-d-label">Nomor Induk Siswa Nasional (NISN)</td>
          <td class="p1-d-colon">:</td>
          <td class="p1-d-val"><?= esc($studentNisn) ?></td>
        </tr>
        <tr>
          <td class="p1-d-no">6.</td>
          <td class="p1-d-label">Nama Orang Tua</td>
          <td class="p1-d-colon">:</td>
          <td class="p1-d-val"><?= esc($parentName) ?></td>
        </tr>
        <tr>
          <td class="p1-d-no">7.</td>
          <td class="p1-d-label">Alamat Orang Tua/Wali</td>
          <td class="p1-d-colon">:</td>
          <td class="p1-d-val"><?= nl2br(esc($parentAddress)) ?></td>
        </tr>
        <tr>
          <td class="p1-d-no">8.</td>
          <td class="p1-d-label">Sekolah Tujuan</td>
          <td class="p1-d-colon">:</td>
          <td class="p1-d-val"><?= esc($toSchool) ?></td>
        </tr>
        <tr>
          <td class="p1-d-no">9.</td>
          <td class="p1-d-label">Alamat Sekolah Tujuan</td>
          <td class="p1-d-colon">:</td>
          <td class="p1-d-val"><?= nl2br(esc($toSchoolAddress)) ?></td>
        </tr>
        <tr>
          <td class="p1-d-no">10.</td>
          <td class="p1-d-label">Alasan Pindah</td>
          <td class="p1-d-colon">:</td>
          <td class="p1-d-val"><?= esc($reason) ?></td>
        </tr>
        <tr>
          <td class="p1-d-no">11.</td>
          <td colspan="3" class="p1-d-label">Terlampir :</td>
        </tr>
      </table>

      <table class="p1-enc-table" width="100%" cellpadding="0" cellspacing="0">
        <?php foreach ($enclosuresMap as $key => $text): ?>
          <?php if (in_array($key, $selectedEnc, true)): ?>
            <tr>
              <td class="p1-enc-key"><?= esc($key) ?>.</td>
              <td class="p1-enc-val"><?= esc($text) ?></td>
            </tr>
          <?php endif ?>
        <?php endforeach ?>
      </table>

      <div class="p1-closing">
        Bersama ini kami sampaikan berkas data-data yang sudah saya teliti keabsahannya dan selanjutnya saya menunggu persetujuan perpindahan dari Bidang TK/SD/PLB <?= esc($dinasTarget) ?>.
      </div>
    </div>

    <!-- BLOK TANDA TANGAN HALAMAN 1 — 1:1 DENGAN CONTOH DOKUMEN -->
    <!-- Baris 1: Kiri Kasatpel Kecamatan (x=74) | Kanan Kepala Sekolah (x=319) -->
    <table class="p1-sig-top" width="100%" cellpadding="0" cellspacing="0">
      <tr>
        <td class="p1-sig-left">
          <div>Telah Diperiksa data Ybs.</div>
          <div>Kepala Satuan Pelaksana Dinas</div>
          <div>Pendidikan Kecamatan <?= esc($district !== '' ? $district : '...............') ?></div>
          <div class="p1-sig-space-left"></div>
          <div class="sig-bold"><?= esc($kasatpelName) ?></div>
          <div class="sig-bold">NIP. <?= esc($kasatpelNip) ?></div>
        </td>
        <td class="p1-sig-right">
          <div>Kepala <?= esc($schoolName) ?></div>
          <div class="p1-sig-space-right"></div>
          <div class="sig-bold"><?= esc($principalName) ?></div>
          <div class="sig-bold">NIP. <?= esc($principalNip) ?></div>
        </td>
      </tr>
    </table>

    <!-- Baris 2: Tengah Bawah Menyetujui Kepala Sudin + QR Validasi di pojok kiri bawah -->
    <table class="p1-sig-bottom" width="100%" cellpadding="0" cellspacing="0">
      <tr>
        <td class="p1-qr-cell">
          <?php if (! empty($qr_data_uri)): ?>
            <img src="<?= $qr_data_uri ?>" alt="QR Verifikasi" class="p1-qr-img">
            <div class="p1-qr-caption">Verifikasi Keaslian<br>Surat Resmi</div>
          <?php endif ?>
        </td>
        <td class="p1-sudin-cell">
          <table class="p1-sudin-meta" cellpadding="0" cellspacing="0">
            <tr>
              <td class="p1-sm-lbl">Nomor</td>
              <td class="p1-sm-val">: .............................</td>
            </tr>
            <tr>
              <td class="p1-sm-lbl">Tanggal</td>
              <td class="p1-sm-val">: .............................</td>
            </tr>
          </table>
          <div class="p1-sudin-menyetujui">Menyetujui,</div>
          <div class="p1-sudin-title"><?= esc($kepalaSudinTitle) ?></div>
          <div class="p1-sig-space-sudin"></div>
          <div class="sig-bold"><?= esc($kepalaSudinName) ?></div>
          <div class="sig-bold">NIP. <?= esc($kepalaSudinNip) ?></div>
        </td>
        <td class="p1-qr-spacer"></td>
      </tr>
    </table>
  </div>
</div>
