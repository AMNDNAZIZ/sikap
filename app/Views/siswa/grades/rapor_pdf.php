<?php
$class              = (array) ($class ?? []);
$school             = (array) ($school ?? []);
$activeYear         = (array) ($activeYear ?? []);
$reportData         = (array) ($reportData ?? []);
$semester           = (string) ($semester ?? '1');
$fase               = (string) ($fase ?? 'A');
$titimangsaDate     = $titimangsaDate ?? date('d F Y');
$titimangsaCity     = $titimangsaCity ?? 'Jakarta';
$ttdLayout          = (string) ($ttdLayout ?? '2_baris');
$showSignature      = !empty($showSignature);
$showWatermark      = !empty($showWatermark);
$logoBase64         = $logoBase64 ?? '';
$principalSigBase64 = $principalSigBase64 ?? '';

$formatIndoDate = function ($dateStr) {
    if (empty($dateStr) || $dateStr === '0000-00-00') return '-';
    $ts = strtotime($dateStr);
    if (!$ts) return '-';
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $m = (int) date('n', $ts);
    return date('j', $ts) . ' ' . ($months[$m] ?? date('F', $ts)) . ' ' . date('Y', $ts);
};
$indoTitimangsaDate = !empty($titimangsaDate) ? $formatIndoDate($titimangsaDate) : $formatIndoDate(date('Y-m-d'));

$renderHeaderTable = function ($stu, $class, $school, $fase, $semester, $activeYear) {
    ?>
    <table class="id-table">
      <tr>
        <td style="width:65%; vertical-align:top; padding-right:14px;">
          <table class="id-inner">
            <tr><td class="id-lbl">Nama Murid</td><td class="id-sep">:</td><td><?= esc(strtoupper($stu['name'])) ?></td></tr>
            <tr><td class="id-lbl">NIS/NISN</td><td class="id-sep">:</td><td><?= esc(($stu['nis'] ?: '-') . ' / ' . ($stu['nisn'] ?: '-')) ?></td></tr>
            <tr><td class="id-lbl">Sekolah</td><td class="id-sep">:</td><td><?= esc($school['name'] ?? '-') ?></td></tr>
            <tr><td class="id-lbl">Alamat</td><td class="id-sep">:</td><td><?= esc($school['address'] ?? '-') ?></td></tr>
          </table>
        </td>
        <td style="width:35%; vertical-align:top; padding-left:10px;">
          <table class="id-inner">
            <tr><td class="id-lbl-r">Kelas</td><td class="id-sep">:</td><td><?= esc($class['name'] ?? '-') ?></td></tr>
            <tr><td class="id-lbl-r">Fase</td><td class="id-sep">:</td><td><?= esc($fase ?? 'A') ?></td></tr>
            <tr><td class="id-lbl-r">Semester</td><td class="id-sep">:</td><td><?= esc($semester) ?></td></tr>
            <tr><td class="id-lbl-r">Tahun Ajaran</td><td class="id-sep">:</td><td><?= esc($activeYear['year'] ?? '-') ?></td></tr>
          </table>
        </td>
      </tr>
    </table>
    <div class="header-divider"></div>
    <?php
};

$renderFooterBar = function ($stu, $class, $pageNum) {
    ?>
    <div class="pdf-footer">
      <table style="width:100%; border-collapse:collapse;">
        <tr>
          <td style="text-align:left; font-size:8.5pt;"><i><b><?= esc($class['name'] ?? '-') ?> &nbsp;|&nbsp; <?= esc(strtoupper($stu['name'])) ?> &nbsp;|&nbsp; <?= esc($stu['nis'] ?: $stu['nisn'] ?: '-') ?></b></i></td>
          <td style="text-align:right; font-size:8.5pt;"><i>Halaman : <?= $pageNum ?></i></td>
        </tr>
      </table>
    </div>
    <?php
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>eRapor Semester <?= esc($semester) ?></title>
  <style>
    @page {
      size: A4 portrait;
      margin: 12mm 14mm 14mm 14mm;
    }
    body {
      font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
      font-size: 9pt;
      color: #000;
      line-height: 1.35;
      margin: 0;
    }
    .page-sheet {
      position: relative;
      page-break-after: always;
    }
    .page-sheet-last {
      position: relative;
      page-break-after: auto;
    }
    .watermark {
      position: fixed;
      top: 34%;
      left: 24%;
      width: 300px;
      opacity: 0.06;
      z-index: -1;
    }
    .id-table, .id-inner {
      width: 100%;
      border-collapse: collapse;
    }
    .id-inner td {
      padding: 1px 0;
      font-size: 9pt;
      vertical-align: top;
    }
    .id-lbl   { width: 82px; }
    .id-lbl-r { width: 82px; }
    .id-sep   { width: 10px; }
    .header-divider {
      border-top: 1.5px solid #000;
      margin: 5px 0 9px;
    }
    .judul-laporan {
      text-align: center;
      font-size: 12pt;
      font-weight: bold;
      text-transform: uppercase;
      margin: 3px 0 10px;
    }
    .rapor-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 9px;
      font-size: 8.6pt;
    }
    .rapor-table th, .rapor-table td {
      border: 1px solid #000;
      padding: 4px 6px;
      vertical-align: top;
    }
    .rapor-table th {
      background-color: #f2f2f2;
      font-weight: bold;
      text-align: center;
      vertical-align: middle;
    }
    .nomor { width: 32px; text-align: center; vertical-align: middle !important; }
    .mapel { vertical-align: middle !important; }
    .angka { width: 65px; text-align: center; vertical-align: middle !important; }
    .desc  { text-align: justify; line-height: 1.35; }
    .kenaikan-box {
      border: 1px solid #000;
      text-align: center;
      padding: 6px 8px;
      margin: 8px 0;
      font-size: 9pt;
      font-weight: bold;
    }
    .ttd-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 12px;
      font-size: 9pt;
    }
    .ttd-img { max-height: 48px; max-width: 135px; }
    .ttd-img-kepsek { max-height: 85px; max-width: 160px; }
    .ttd-name { font-weight: bold; text-decoration: underline; }
    .ttd-nip { font-size: 8.5pt; }
    .pdf-footer {
      border-top: 1px solid #000;
      padding-top: 3px;
      margin-top: 12px;
    }
  </style>
</head>
<body>

<?php if ($showWatermark && !empty($logoBase64)): ?>
  <div class="watermark"><img src="<?= $logoBase64 ?>" style="width:100%;" alt="Watermark"></div>
<?php endif; ?>

<?php foreach ($reportData as $entry):
    $stu       = $entry['student'];
    $rows      = $entry['rows'];
    $koku      = $entry['kokurikuler'];
    $ekskul    = $entry['ekskul'];
    $att       = $entry['attendance'];
    $waliNote  = $entry['wali_note'];
    $promStat  = $entry['prom_status'];
    $promClass = $entry['prom_class'];
    $waliSig   = $entry['wali_signature_base64'] ?? '';

    $mapelHeight = 35;
    foreach ($rows as $r) {
        $lines = max(1, ceil(mb_strlen($r['deskripsi'] ?? '') / 50));
        $mapelHeight += 30 + ($lines * 16);
    }
    $kokuText = '';
    foreach ($koku as $k) {
        $kokuText .= ($k['deskripsi'] ?? '') . ' ';
    }
    $kokuHeight = 32 + (max(2, ceil(mb_strlen($kokuText) / 70)) * 16) + 18;
    $ekskulHeight = 32 + (max(1, count($ekskul)) * 28);
    $maxTableHeightPage1 = 680;
    $kokuOnPage1 = (($mapelHeight + $kokuHeight) <= $maxTableHeightPage1);
    $ekskulOnPage1 = $kokuOnPage1 && (($mapelHeight + $kokuHeight + $ekskulHeight) <= $maxTableHeightPage1);

    $renderKokuPdf = function ($kokuList) {
        ?>
        <table class="rapor-table" style="margin-top:8px;">
          <thead>
            <tr><th style="text-align:center;">Kokurikuler</th></tr>
          </thead>
          <tbody>
            <tr>
              <td style="padding:6px 8px; text-align:justify;">
                <?php if (empty($kokuList)): ?>
                  <span style="color:#666; font-style:italic;">Deskripsi belum diproses.</span>
                <?php else: ?>
                  <?php foreach ($kokuList as $kItem): ?>
                    <?php if (!empty($kItem['deskripsi'])): ?>
                      <p style="margin:0 0 5px 0; text-align:justify;"><?= nl2br(esc($kItem['deskripsi'])) ?></p>
                    <?php else: ?>
                      <p style="margin:0 0 5px 0; color:#666; font-style:italic;">Deskripsi belum diproses (<?= esc($kItem['kegiatan'] ?? $kItem['tema']) ?>).</p>
                    <?php endif; ?>
                  <?php endforeach; ?>
                <?php endif; ?>
              </td>
            </tr>
          </tbody>
        </table>
        <?php
    };

    $renderEkskulPdf = function ($ekskulList) {
        ?>
        <table class="rapor-table" style="margin-top:8px;">
          <thead>
            <tr>
              <th class="nomor">No</th>
              <th style="width:190px; text-align:center;">Ekstrakurikuler</th>
              <th style="text-align:center;">Keterangan</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($ekskulList)): ?>
              <tr>
                <td colspan="3" style="text-align:center; color:#666; font-style:italic;">
                  Tidak mengikuti kegiatan ekstrakurikuler pada semester ini.
                </td>
              </tr>
            <?php else: ?>
              <?php $ne = 1; foreach ($ekskulList as $ek): ?>
                <tr>
                  <td class="nomor"><?= $ne++ ?></td>
                  <td class="mapel"><?= esc($ek['ekskul_name']) ?></td>
                  <td style="text-align:justify;"><?= esc(!empty($ek['description']) ? $ek['description'] : ('Aktif dalam mengikuti kegiatan Ekstrakurikuler ' . $ek['ekskul_name'])) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
        <?php
    };
?>
  <!-- HALAMAN 1 -->
  <div class="page-sheet">
    <?= $renderHeaderTable($stu, $class, $school, $fase, $semester, $activeYear) ?>
    <div class="judul-laporan">LAPORAN HASIL BELAJAR</div>

    <table class="rapor-table">
      <thead>
        <tr>
          <th class="nomor">No</th>
          <th style="width:160px; text-align:center;">Mata Pelajaran</th>
          <th class="angka">Nilai Akhir</th>
          <th style="text-align:center;">Capaian Kompetensi</th>
        </tr>
      </thead>
      <tbody>
        <?php
          $isSmaFaseF = (function_exists('is_school_sma') && is_school_sma()) && ($fase === 'F');
          $hasGroupB  = false;
          if ($isSmaFaseF) {
              foreach ($rows as $r) {
                  if (($r['subject_group'] ?? 'A') === 'B') { $hasGroupB = true; break; }
              }
          }
        ?>
        <?php if ($isSmaFaseF && $hasGroupB): ?>
          <tr style="background-color:#f9fafb;"><td colspan="4" style="font-weight:bold;">A. KELOMPOK MATA PELAJARAN UMUM</td></tr>
          <?php $noA = 1; foreach ($rows as $row): if (($row['subject_group'] ?? 'A') !== 'B'): ?>
            <tr>
              <td class="nomor"><?= $noA++ ?></td>
              <td class="mapel"><?= esc($row['subject_name']) ?></td>
              <td class="angka"><?= $row['nilai'] !== null ? number_format($row['nilai'], 0) : '-' ?></td>
              <td class="desc"><?= $row['deskripsi'] === 'Deskripsi belum diproses.' ? '<span style="color:#666; font-style:italic;">Deskripsi belum diproses.</span>' : nl2br(esc($row['deskripsi'])) ?></td>
            </tr>
          <?php endif; endforeach; ?>
          <tr style="background-color:#f9fafb;"><td colspan="4" style="font-weight:bold;">B. KELOMPOK MATA PELAJARAN PILIHAN</td></tr>
          <?php $noB = 1; foreach ($rows as $row): if (($row['subject_group'] ?? 'A') === 'B'): ?>
            <tr>
              <td class="nomor"><?= $noB++ ?></td>
              <td class="mapel"><?= esc($row['subject_name']) ?></td>
              <td class="angka"><?= $row['nilai'] !== null ? number_format($row['nilai'], 0) : '-' ?></td>
              <td class="desc"><?= $row['deskripsi'] === 'Deskripsi belum diproses.' ? '<span style="color:#666; font-style:italic;">Deskripsi belum diproses.</span>' : nl2br(esc($row['deskripsi'])) ?></td>
            </tr>
          <?php endif; endforeach; ?>
        <?php else: ?>
          <?php $no = 1; foreach ($rows as $row): ?>
            <tr>
              <td class="nomor"><?= $no++ ?></td>
              <td class="mapel"><?= esc($row['subject_name']) ?></td>
              <td class="angka"><?= $row['nilai'] !== null ? number_format($row['nilai'], 0) : '-' ?></td>
              <td class="desc"><?= $row['deskripsi'] === 'Deskripsi belum diproses.' ? '<span style="color:#666; font-style:italic;">Deskripsi belum diproses.</span>' : nl2br(esc($row['deskripsi'])) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>

    <?php if ($kokuOnPage1) { $renderKokuPdf($koku); } ?>
    <?php if ($ekskulOnPage1) { $renderEkskulPdf($ekskul); } ?>
    <?= $renderFooterBar($stu, $class, 1) ?>
  </div>

  <!-- HALAMAN 2 -->
  <div class="page-sheet-last">
    <?= $renderHeaderTable($stu, $class, $school, $fase, $semester, $activeYear) ?>
    <?php if (!$kokuOnPage1) { $renderKokuPdf($koku); } ?>
    <?php if (!$ekskulOnPage1) { $renderEkskulPdf($ekskul); } ?>

    <table style="width:100%; border-collapse:collapse; margin-top:8px;">
      <tr>
        <td style="width:34%; vertical-align:top; padding-right:10px;">
          <table class="rapor-table" style="margin-bottom:0;">
            <thead><tr><th colspan="2">Ketidakhadiran</th></tr></thead>
            <tbody>
              <tr><td style="width:58%;">Sakit</td><td>: <?= (int) ($att['sakit'] ?? 0) ?> hari</td></tr>
              <tr><td>Izin</td><td>: <?= (int) ($att['izin'] ?? 0) ?> hari</td></tr>
              <tr><td>Tanpa Keterangan</td><td>: <?= (int) ($att['alpa'] ?? 0) ?> hari</td></tr>
            </tbody>
          </table>
        </td>
        <td style="width:66%; vertical-align:top;">
          <table class="rapor-table" style="margin-bottom:0;">
            <thead><tr><th>Catatan Wali Kelas</th></tr></thead>
            <tbody>
              <tr>
                <td style="min-height:60px; text-align:justify;">
                  <?= !empty($waliNote) ? nl2br(esc($waliNote)) : '<span style="color:#888;font-style:italic;">Belum ada catatan wali kelas.</span>' ?>
                </td>
              </tr>
            </tbody>
          </table>
        </td>
      </tr>
    </table>

    <?php if ($semester === '2'): ?>
      <div class="kenaikan-box">
        Keterangan Kenaikan Kelas :
        <?php if ($promStat === 'tinggal'): ?>
          Tinggal di kelas <?= esc($class['name']) ?>
        <?php elseif ($promStat === 'lulus'): ?>
          Lulus dari Satuan Pendidikan
        <?php else: ?>
          Naik ke kelas <?= esc($promClass ?: 'berikutnya') ?>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <table class="rapor-table" style="margin-top:8px;">
      <thead><tr><th>Tanggapan Orang Tua/Wali Murid</th></tr></thead>
      <tbody><tr><td style="height:44px;">&nbsp;</td></tr></tbody>
    </table>

    <?php if ($ttdLayout === '1_baris'): ?>
      <table class="ttd-table">
        <tr>
          <td style="width:33.3%; text-align:left; vertical-align:top;">
            &nbsp;<br>Orang Tua Murid
            <div style="height:60px;"></div>
            <div>............................................</div>
          </td>
          <td style="width:33.3%; text-align:center; vertical-align:top;">
            &nbsp;<br>Kepala Sekolah
            <div style="height:75px;">
              <?php if ($showSignature && !empty($principalSigBase64)): ?>
                <img src="<?= $principalSigBase64 ?>" alt="TTD Kepala Sekolah" class="ttd-img-kepsek">
              <?php endif; ?>
            </div>
            <div class="ttd-name"><?= esc($school['headmaster'] ?? 'Kepala Sekolah') ?></div>
            <div class="ttd-nip">NIP <?= esc(!empty($school['principal_nip']) ? $school['principal_nip'] : '-') ?></div>
          </td>
          <td style="width:33.3%; text-align:center; vertical-align:top;">
            <?= esc($titimangsaCity) ?>, <?= esc($indoTitimangsaDate) ?><br>Wali Kelas
            <div style="height:60px;">
              <?php if ($showSignature && !empty($waliSig)): ?>
                <img src="<?= $waliSig ?>" alt="TTD Wali Kelas" class="ttd-img">
              <?php endif; ?>
            </div>
            <div class="ttd-name"><?= esc($class['wali_name'] ?? 'Wali Kelas') ?></div>
            <div class="ttd-nip">NIP <?= esc(!empty($class['wali_nip']) ? $class['wali_nip'] : '-') ?></div>
          </td>
        </tr>
      </table>
    <?php else: ?>
      <table class="ttd-table">
        <tr>
          <td style="width:50%; text-align:left; vertical-align:top;">
            &nbsp;<br>Orang Tua Murid
            <div style="height:55px;"></div>
            <div>....................................................</div>
          </td>
          <td style="width:50%; text-align:center; vertical-align:top;">
            <?= esc($titimangsaCity) ?>, <?= esc($indoTitimangsaDate) ?><br>Wali Kelas
            <div style="height:55px;">
              <?php if ($showSignature && !empty($waliSig)): ?>
                <img src="<?= $waliSig ?>" alt="TTD Wali Kelas" class="ttd-img">
              <?php endif; ?>
            </div>
            <div class="ttd-name"><?= esc($class['wali_name'] ?? 'Wali Kelas') ?></div>
            <div class="ttd-nip">NIP <?= esc(!empty($class['wali_nip']) ? $class['wali_nip'] : '-') ?></div>
          </td>
        </tr>
        <tr>
          <td colspan="2" style="text-align:center; padding-top:10px; vertical-align:top;">
            Kepala Sekolah
            <div style="height:75px;">
              <?php if ($showSignature && !empty($principalSigBase64)): ?>
                <img src="<?= $principalSigBase64 ?>" alt="TTD Kepala Sekolah" class="ttd-img-kepsek">
              <?php endif; ?>
            </div>
            <div class="ttd-name"><?= esc($school['headmaster'] ?? 'Kepala Sekolah') ?></div>
            <div class="ttd-nip">NIP <?= esc(!empty($school['principal_nip']) ? $school['principal_nip'] : '-') ?></div>
          </td>
        </tr>
      </table>
    <?php endif; ?>

    <?= $renderFooterBar($stu, $class, 2) ?>
  </div>
<?php endforeach; ?>

</body>
</html>
