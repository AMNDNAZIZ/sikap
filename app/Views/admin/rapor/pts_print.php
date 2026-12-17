<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Rapor PTS – <?= esc($class['name'] ?? '') ?> – Semester <?= esc($semester) ?></title>
  <?= $this->include('partials/favicon') ?>
  <style>
    @page { size: portrait; margin: 1.5cm 1.5cm; }
    * { box-sizing: border-box; }
    body {
      font-family: 'Times New Roman', Times, serif;
      font-size: 11pt;
      color: #000;
      line-height: 1.4;
      margin: 0;
    }

    /* ── Satu halaman per siswa ── */
    .rapor-page { 
      page-break-after: always; 
      page-break-inside: avoid; 
      position: relative;
    }
    .rapor-page:last-child { page-break-after: auto; }

    /* ── Watermark Background Logo ── */
    .watermark-container {
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      opacity: 0.08;
      width: 380px;
      pointer-events: none;
      z-index: 0;
      text-align: center;
    }
    .watermark-container img {
      width: 100%;
      height: auto;
      display: block;
    }
    .content-relative {
      position: relative;
      z-index: 1;
    }

    /* ── KOP Surat ── */
    .kop-surat {
      width: 100%;
      text-align: center;
      margin-bottom: 2px;
    }
    .kop-surat img {
      width: 100%;
      height: auto;
      display: block;
    }
    .kop-fallback {
      border: 1px solid #ccc;
      padding: 12px;
      text-align: center;
      font-size: 9pt;
      color: #888;
      margin-bottom: 4px;
    }
    .kop-divider {
      border-top: 3px double #000;
      margin-bottom: 8px;
    }
    .garis-divider {
      border-top: 2px double #000;
      margin-bottom: 8px;
    }

    /* ── Judul Rapor ── */
    .judul-rapor {
      text-align: center;
      font-size: 13pt;
      font-weight: bold;
      text-transform: uppercase;
      margin: 8px 0 10px;
      letter-spacing: 0.5px;
    }
    .sub-judul {
      text-align: center;
      font-size: 10pt;
      margin-bottom: 10px;
    }

    /* ── Identitas Siswa — 2 kolom ── */
    .identitas-outer {
      border: 0px;
      padding: 7px 10px;
      margin-bottom: 3px;
    }
    .identitas-grid {
      display: table;
      width: 100%;
      border-collapse: collapse;
    }
    .identitas-col {
      display: table-cell;
      width: 50%;
      vertical-align: top;
      padding: 1px 0;
    }
    .pisah-col {
      display: table-cell;
      width: 20%;
      vertical-align: top;
      padding: 1px 0;
    }
    .identitas-col:first-child { padding-right: 14px; }
    .identitas-col:last-child  { padding-left: 14px; border-left: 0px solid #ccc; }

    .id-row {
      display: table;
      width: 100%;
      margin-bottom: 1px;
    }
    .id-label {
      display: table-cell;
      width: 110px;
      font-size: 10pt;
      vertical-align: top;
    }
    .id-sep   { display: table-cell; width: 12px; font-size: 10pt; vertical-align: top; }
    .id-value { display: table-cell; font-size: 10pt; font-weight: bold; vertical-align: top; }

    /* ── Tabel Nilai ── */
    .nilai-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 12px;
      font-size: 10.5pt;
    }
    .nilai-table th, .nilai-table td {
      border: 1px solid #000;
      padding: 4px 6px;
      vertical-align: middle;
    }
    .nilai-table thead th {
      background: #dde8f0;
      text-align: center;
      font-size: 10pt;
    }
    .nilai-table td.nomor { text-align: center; width: 32px; }
    .nilai-table td.angka { text-align: center; width: 120px; }
    .nilai-table td.kosong { text-align: center; color: #888; font-style: italic; }

    /* ── Ketidakhadiran ── */
    .absen-section { margin-bottom: 14px; }
    .absen-label {
      font-size: 10.5pt;
      font-weight: bold;
      margin-bottom: 4px;
    }
    .absen-table { border-collapse: collapse; font-size: 10.5pt; }
    .absen-table td, .absen-table th {
      border: 1px solid #000;
      padding: 3px 14px;
      text-align: center;
      min-width: 80px;
    }
    .absen-table th { background: #f0f0f0; font-weight: bold; }

    /* ── Tanda Tangan ── */
    /* Garis di BAWAH nama, sepanjang nama → pakai border-bottom pada elemen nama */
    .ttd-section {
      display: table;
      width: 100%;
      margin-top: 22px;
      page-break-inside: avoid;
      clear: both;
    }
    .ttd-col {
      display: table-cell;
      width: 50%;
      text-align: center;
      vertical-align: top;
      padding: 0 16px;
    }
    .ttd-role { font-size: 10.5pt; margin-bottom: 0; }
    .ttd-space { 
      height: 128px; 
      position: relative;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .ttd-img {
      max-height: 56px;
      max-width: 140px;
      display: block;
      margin: auto;
    }
    .ttd-img-kepsek {
      height: 123px;
      width: auto;
      max-width: 308px;
      object-fit: contain;
      display: block;
      margin: auto;
    }
    .ttd-nama {
      font-size: 10.5pt;
      font-weight: bold;
      display: inline-block;
      border-bottom: 1px solid #000; /* garis DI BAWAH nama */
      padding-bottom: 1px;
    }
    .ttd-nip { font-size: 9.5pt; margin-top: 2px; color: #000; }

    /* ── Utilitas ── */
    .fw-bold { font-weight: bold; }
    .small   { font-size: 9pt; }

    /* ── Print control ── */
    .no-print {
      background: #f8f9fa;
      padding: 10px 14px;
      border-bottom: 1px solid #ddd;
      margin-bottom: 18px;
      font-family: Arial, sans-serif;
      font-size: 10pt;
    }
    @media print {
      .no-print { display: none; }
      body { margin: 0; }
    }
  </style>
</head>
<body onload="window.print()">

  <div class="no-print">
    <button onclick="window.print()" style="padding:5px 15px;cursor:pointer;">🖨️ Cetak Sekarang</button>
    <button onclick="window.close()" style="padding:5px 15px;cursor:pointer;margin-left:10px;">❌ Tutup</button>
    <span style="margin-left:16px;color:#555;">
      Rapor PTS – <?= esc($class['name'] ?? '-') ?> –
      Semester <?= $semester == '1' ? '1 (Ganjil)' : '2 (Genap)' ?> –
      <?= esc($activeYear['year'] ?? '-') ?> | <?= count($reportData) ?> siswa
    </span>
  </div>

<?php foreach ($reportData as $entry):
    $stu = $entry['student'];
    $att = $entry['attendance'];
    $rows = $entry['rows'];
    $ekskul = $entry['ekskul'] ?? [];
?>
  <div class="rapor-page">
    <?php if ($showWatermark && !empty($logoBase64)): ?>
      <div class="watermark-container">
        <img src="<?= $logoBase64 ?>" alt="Watermark Logo">
      </div>
    <?php endif; ?>

    <div class="content-relative">
      <!-- ═══ 1. KOP SURAT ═══ -->
      <?php if (!empty($kopBase64)): ?>
        <div class="kop-surat">
          <img src="<?= $kopBase64 ?>" alt="Kop Surat">
        </div>
      <?php else: ?>
        <div class="kop-fallback">[ KOP Surat — <?= esc(strtoupper($school['name'] ?? 'NAMA SEKOLAH')) ?> ]<br>
          <small>Upload kop surat di menu Pengaturan → KOP Surat</small></div>
      <?php endif; ?>
    <!--<div class="kop-divider"></div>-->
   

    <!-- ═══ 3. IDENTITAS SISWA — 2 kolom ═══ -->
    <div class="identitas-outer">
      <div class="identitas-grid">
        <!-- Kolom kiri -->
        <div class="identitas-col">
          <div class="id-row">
            <span class="id-label">Nama</span>
            <span class="id-sep">:</span>
            <span class="id-value"><?= esc($stu['name']) ?></span>
          </div>
          <div class="id-row">
            <span class="id-label">NIS/NISN</span>
            <span class="id-sep">:</span>
            <span class="id-value"><?= esc(($stu['nis'] ?: '-') . ' / ' . ($stu['nisn'] ?: '-')) ?></span>
          </div>
          <div class="id-row">
            <span class="id-label">Nama Sekolah</span>
            <span class="id-sep">:</span>
            <span class="id-value"><?= esc($school['name'] ?? '-') ?></span>
          </div>
          <div class="id-row">
            <span class="id-label">Alamat</span>
            <span class="id-sep">:</span>
            <span class="id-value"><?= esc($school['address'] ?? '-') ?></span>
          </div>
        </div>
        <div class="pisah-col">
        </div>
        <!-- Kolom kanan -->
        <div class="identitas-col">
          <div class="id-row">
            <span class="id-label">Kelas</span>
            <span class="id-sep">:</span>
            <span class="id-value"><?= esc($class['name']) ?></span>
          </div>
          <div class="id-row">
            <span class="id-label">Fase</span>
            <span class="id-sep">:</span>
            <span class="id-value"><?= esc($fase) ?></span>
          </div>
          <div class="id-row">
            <span class="id-label">Semester</span>
            <span class="id-sep">:</span>
            <span class="id-value"><?= $semester ?></span>
          </div>
          <div class="id-row">
            <span class="id-label">Tahun Pelajaran</span>
            <span class="id-sep">:</span>
            <span class="id-value"><?= esc($activeYear['year'] ?? '-') ?></span>
          </div>
        </div>
      </div>
    </div>
    <div class="garis-divider"></div>
    <!-- ═══ 2. JUDUL ═══ -->
    <div class="judul-rapor">Laporan Hasil Belajar Tengah Semester</div>

    <!-- ═══ 4. TABEL NILAI ═══ -->
    <table class="nilai-table">
      <thead>
        <tr>
          <th class="nomor">No</th>
          <th style="text-align:left;">Mata Pelajaran</th>
          <th>Nilai Materi<br><span class="small">(Rata-rata Formatif)</span></th>
          <th>Nilai PTS</th>
        </tr>
      </thead>
      <tbody>
        <?php $no = 1; foreach ($rows as $row): ?>
          <tr>
            <td class="nomor"><?= $no++ ?></td>
            <td><?= esc($row['subject_name']) ?></td>
            <td class="angka <?= $row['nilai_materi'] === null ? 'kosong' : '' ?>">
              <?= $row['nilai_materi'] !== null ? number_format($row['nilai_materi'], 1) : '-' ?>
            </td>
            <td class="angka <?= $row['nilai_pts'] === null ? 'kosong' : '' ?>">
              <?= $row['nilai_pts'] !== null ? number_format($row['nilai_pts'], 1) : '-' ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <!-- ═══ 5. EKSTRAKURIKULER ═══ -->
    <div class="absen-section">
      <div class="absen-label">Ekstrakurikuler</div>
      <table class="nilai-table" style="margin-bottom: 0;">
        <thead>
          <tr>
            <th class="nomor" style="width: 32px;">No</th>
            <th style="text-align: left;">Kegiatan Ekstrakurikuler</th>
            <th style="width: 120px;">Predikat</th>
            <th style="text-align: left;">Keterangan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($ekskul)): ?>
            <tr>
              <td colspan="4" class="kosong" style="text-align: center; padding: 6px; color: #777; font-style: italic;">
                Tidak mengikuti kegiatan ekstrakurikuler.
              </td>
            </tr>
          <?php else: ?>
            <?php $ne = 1; foreach ($ekskul as $ek): ?>
              <tr>
                <td class="nomor"><?= $ne++ ?></td>
                <td><?= esc($ek['ekskul_name']) ?></td>
                <td class="angka" style="font-weight: 600;"><?= esc($ek['predicate']) ?></td>
                <td><?= esc($ek['description'] ?: '-') ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- ═══ 6. KETIDAKHADIRAN (otomatis dari absensi) ═══ -->
    <div class="absen-section">
      <div class="absen-label">Ketidakhadiran</div>
      <table class="absen-table">
        <thead>
          <tr>
            <th>Sakit (hari)</th>
            <th>Izin (hari)</th>
            <th>Alpa (hari)</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td><?= (int) $att['sakit'] ?></td>
            <td><?= (int) $att['izin'] ?></td>
            <td><?= (int) $att['alpa'] ?></td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- ═══ 6. TANDA TANGAN — garis di bawah nama ═══ -->
    <div style="clear:both;"></div>
    <div class="ttd-section">
      <div class="ttd-col">
        <div class="ttd-role">Mengetahui,</div>
        <div class="ttd-role">Kepala Sekolah</div>
        <div class="ttd-space">
          <?php if ($showSignature && !empty($principalSigBase64)): ?>
            <img src="<?= $principalSigBase64 ?>" alt="TTD Kepala Sekolah" class="ttd-img-kepsek">
          <?php endif; ?>
        </div>
        <div><span class="ttd-nama"><?= esc($school['headmaster'] ?? 'Kepala Sekolah') ?></span></div>
        <div class="ttd-nip">NIP <?= esc($school['principal_nip'] ?? '-') ?></div>
      </div>
      <div class="ttd-col">
        <div class="ttd-role"><?= esc($titimangsaCity) ?>, <?= esc($titimangsaDate) ?></div>
        <div class="ttd-role">Wali Kelas</div>
        <div class="ttd-space">
          <?php if ($showSignature && !empty($waliSigBase64)): ?>
            <img src="<?= $waliSigBase64 ?>" alt="TTD Wali Kelas" class="ttd-img">
          <?php endif; ?>
        </div>
        <div><span class="ttd-nama"><?= esc($class['wali_name'] ?? 'Wali Kelas') ?></span></div>
        <div class="ttd-nip">NIP <?= esc($class['wali_nip'] ?? '-') ?></div>
      </div>
    </div>

    </div><!-- /.content-relative -->
  </div><!-- /.rapor-page -->
<?php endforeach; ?>

</body>
</html>
