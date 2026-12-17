<?php
  $schoolNameDisplay = strtoupper(trim((string) ($school_name ?? get_setting('school_name', 'ESPATA'))));
  $appSubtitle       = 'INFORMASI PEMBAYARAN & TAGIHAN SISWA';
  $logoFile          = !empty($school_logo) ? $school_logo : get_setting('school_logo', '');
  $logoUrl           = !empty($logoFile) ? base_url('uploads/logo/' . $logoFile) : base_url('uploads/logo/espata.png');
  $supportContacts   = isset($support_contacts) && is_array($support_contacts) ? $support_contacts : [];
  $archiveLinks      = isset($archive_links) && is_array($archive_links) ? $archive_links : [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5, viewport-fit=cover">
  <title><?= esc($title ?? 'Informasi Pembayaran') ?> - <?= esc($schoolNameDisplay) ?></title>

  <?= $this->include('partials/favicon') ?>
  <meta name="theme-color" content="#059669">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@500;600;700&display=swap" rel="stylesheet">

  <!-- Bootstrap & Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    :root {
      --primary: #059669;
      --primary-hover: #047857;
      --primary-gradient: linear-gradient(135deg, #059669 0%, #10b981 100%);
      --header-gradient: linear-gradient(180deg, #065f46 0%, #059669 45%, #10b981 75%, #ecfdf5 100%);
      --bg-light: #f8fafc;
      --text-dark: #0f172a;
      --text-muted: #64748b;
      --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
      --border-radius: 18px;
    }

    * {
      box-sizing: border-box;
      -webkit-tap-highlight-color: transparent;
    }

    body {
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background-color: var(--bg-light);
      color: var(--text-dark);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      padding: 0;
      margin: 0;
      overflow-x: hidden;
    }

    /* Hero Header - Hijau Segar seperti aplikasi bayaran */
    .public-header {
      background: var(--header-gradient);
      padding: 2.75rem 1rem 5.25rem 1rem;
      color: #ffffff;
      margin-bottom: -3.5rem;
      clip-path: ellipse(150% 100% at 50% 0%);
      position: relative;
    }

    .back-home-btn {
      position: absolute;
      top: 14px;
      right: 16px;
      background: rgba(255, 255, 255, 0.18);
      color: #ffffff;
      border: 1px solid rgba(255, 255, 255, 0.35);
      backdrop-filter: blur(6px);
      font-size: 0.78rem;
      font-weight: 600;
      padding: 0.35rem 0.85rem;
      border-radius: 999px;
      text-decoration: none;
      transition: background 0.2s ease;
    }
    .back-home-btn:hover {
      background: rgba(255, 255, 255, 0.3);
      color: #ffffff;
    }

    .logo img {
      height: 86px;
      max-width: 180px;
      object-fit: contain;
      filter: drop-shadow(0 8px 18px rgba(0, 0, 0, 0.2));
      margin-bottom: 0.8rem;
      background: rgba(255, 255, 255, 0.95);
      padding: 6px 14px;
      border-radius: 16px;
      box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
    }

    .school-name {
      font-family: 'Outfit', sans-serif;
      font-weight: 700;
      letter-spacing: -0.01em;
      color: #ffffff !important;
      text-shadow: 0 2px 6px rgba(0, 0, 0, 0.25);
      font-size: 1.45rem;
      margin-bottom: 0.2rem;
      line-height: 1.25;
    }

    .app-subtitle {
      color: rgba(255, 255, 255, 0.95) !important;
      font-weight: 500;
      font-size: 0.88rem;
      letter-spacing: 0.02em;
      text-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
    }

    .main-container {
      padding-bottom: 3.5rem;
      flex: 1;
      position: relative;
      z-index: 10;
      padding-left: 0.85rem;
      padding-right: 0.85rem;
    }

    .alert-modern-prakata {
      background: #ffffff;
      border: 1px solid rgba(5, 150, 105, 0.15);
      border-left: 5px solid var(--primary);
      border-radius: var(--border-radius);
      box-shadow: var(--card-shadow);
      padding: 1rem 1.25rem;
      font-size: 0.88rem;
      color: #334155;
      line-height: 1.5;
    }

    .search-card {
      background: #ffffff;
      border: 1px solid rgba(226, 232, 240, 0.9);
      border-radius: 20px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
      overflow: hidden;
    }

    .card-header-modern {
      background: var(--primary-gradient);
      color: #ffffff;
      padding: 1.1rem 1.25rem;
      font-family: 'Outfit', sans-serif;
      font-weight: 700;
      font-size: 0.95rem;
      text-align: center;
      border: none;
      letter-spacing: 0.04em;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }

    .form-control-modern {
      border-radius: 12px;
      padding: 0.75rem 1rem;
      border: 1.5px solid #e2e8f0;
      background-color: #f8fafc;
      font-size: 16px !important; /* Mencegah auto-zoom iOS/Android */
      min-height: 48px;
      font-weight: 500;
      transition: all 0.2s ease;
    }

    .form-control-modern:focus {
      border-color: #059669;
      box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.15);
      background-color: #ffffff;
    }

    .btn-modern {
      border-radius: 12px;
      padding: 0.75rem 1.25rem;
      min-height: 46px;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      transition: all 0.2s ease;
    }

    .btn-search {
      background: var(--primary-gradient);
      border: none;
      color: white;
      box-shadow: 0 4px 15px rgba(5, 150, 105, 0.3);
    }

    .btn-search:hover, .btn-search:active {
      color: white;
      transform: translateY(-1px);
      box-shadow: 0 6px 20px rgba(5, 150, 105, 0.4);
      background: linear-gradient(135deg, #047857 0%, #059669 100%);
    }

    .btn-reset {
      background-color: #f1f5f9;
      color: #64748b;
      border: 1px solid #e2e8f0;
      text-decoration: none;
    }

    .btn-reset:hover {
      background-color: #e2e8f0;
      color: #334155;
    }

    .alert-notfound {
      border-radius: 16px;
      background: #fffbeb;
      border: 1px solid #fde68a;
      color: #92400e;
      padding: 1rem 1.25rem;
    }

    /* ================================================================
       Mobile-first Card Design - Rincian Pembayaran HP (< 768px)
       ================================================================ */
    .student-profile-card {
      background: linear-gradient(135deg, #059669 0%, #10b981 100%);
      border-radius: 20px;
      color: white;
      padding: 1.5rem;
      margin-bottom: 1rem;
      position: relative;
      overflow: hidden;
      box-shadow: 0 10px 30px rgba(5, 150, 105, 0.25);
    }
    .student-profile-card::before {
      content: '';
      position: absolute;
      top: -40px; right: -40px;
      width: 150px; height: 150px;
      background: rgba(255,255,255,0.07);
      border-radius: 50%;
    }
    .student-profile-card::after {
      content: '';
      position: absolute;
      bottom: -30px; left: -30px;
      width: 100px; height: 100px;
      background: rgba(255,255,255,0.05);
      border-radius: 50%;
    }
    .student-name {
      font-family: 'Outfit', sans-serif;
      font-size: 1.3rem;
      font-weight: 700;
      margin-bottom: 0.25rem;
    }
    .student-meta {
      font-size: 0.82rem;
      opacity: 0.88;
    }
    .student-nis-badge {
      display: inline-block;
      background: rgba(255,255,255,0.2);
      border-radius: 30px;
      padding: 0.2rem 0.75rem;
      font-size: 0.78rem;
      letter-spacing: 0.5px;
      margin-top: 0.35rem;
    }
    .status-chip {
      display: inline-flex;
      align-items: center;
      gap: 0.3rem;
      border-radius: 50px;
      padding: 0.3rem 0.9rem;
      font-size: 0.78rem;
      font-weight: 700;
      letter-spacing: 0.5px;
    }
    .status-chip.lunas  { background: #dcfce7; color: #15803d; }
    .status-chip.kurang { background: #fef9c3; color: #854d0e; }
    .status-chip.belum  { background: #fee2e2; color: #991b1b; }

    .summary-row {
      display: grid;
      grid-template-columns: 1fr 1fr 1fr;
      gap: 0.6rem;
      margin-bottom: 1rem;
    }
    .summary-box {
      background: #fff;
      border-radius: 14px;
      padding: 0.85rem 0.5rem;
      text-align: center;
      box-shadow: 0 4px 12px rgba(0,0,0,0.06);
    }
    .summary-box .s-label {
      font-size: 0.65rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: #94a3b8;
      font-weight: 600;
    }
    .summary-box .s-value {
      font-size: 0.85rem;
      font-weight: 700;
      color: #1e293b;
      margin-top: 0.2rem;
      line-height: 1.2;
      word-break: break-word;
    }
    .summary-box.s-total .s-value { color: #3b82f6; }
    .summary-box.s-bayar .s-value { color: #10b981; }
    .summary-box.s-sisa  .s-value { color: #ef4444; }

    .section-label {
      font-size: 0.7rem;
      text-transform: uppercase;
      letter-spacing: 1px;
      font-weight: 700;
      color: #94a3b8;
      padding: 0.4rem 0;
      margin-bottom: 0.5rem;
      border-bottom: 1px solid #e2e8f0;
    }

    .pay-item-card {
      background: #fff;
      border-radius: 16px;
      margin-bottom: 0.75rem;
      overflow: hidden;
      box-shadow: 0 2px 8px rgba(0,0,0,0.06);
      border: 1px solid #f1f5f9;
    }
    .pay-item-header {
      display: flex;
      align-items: center;
      gap: 0.85rem;
      padding: 0.9rem 1rem;
      cursor: pointer;
      user-select: none;
    }
    .pay-item-icon {
      width: 42px; height: 42px;
      border-radius: 12px;
      display: flex; align-items: center; justify-content: center;
      font-size: 1.1rem;
      flex-shrink: 0;
    }
    .pay-item-icon.bulanan { background: #ecfdf5; color: #10b981; }
    .pay-item-icon.bebas   { background: #eff6ff; color: #3b82f6; }
    .pay-item-info { flex: 1; min-width: 0; }
    .pay-item-name {
      font-weight: 700;
      font-size: 0.88rem;
      color: #1e293b;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .pay-item-kelas {
      font-size: 0.72rem;
      color: #94a3b8;
      margin-top: 0.2rem;
    }
    .pay-item-right {
      text-align: right;
      flex-shrink: 0;
    }
    .pay-item-amount {
      font-size: 0.82rem;
      font-weight: 700;
      color: #1e293b;
    }
    .pay-item-chevron {
      color: #cbd5e1;
      transition: transform 0.25s ease;
      margin-left: 0.5rem;
      flex-shrink: 0;
    }
    .pay-item-card.open .pay-item-chevron {
      transform: rotate(180deg);
    }
    .pay-detail-panel {
      display: none;
      border-top: 1px solid #f1f5f9;
      background: #f8fafc;
      padding: 0.75rem 1rem 1rem;
    }
    .pay-item-card.open .pay-detail-panel { display: block; }

    .progress-custom {
      height: 6px;
      border-radius: 99px;
      background: #e2e8f0;
      overflow: hidden;
      margin: 0.4rem 0;
    }
    .progress-custom .bar {
      height: 100%;
      border-radius: 99px;
      background: linear-gradient(90deg, #10b981, #34d399);
    }

    .month-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 0.45rem;
      margin-top: 0.6rem;
    }
    .month-pill {
      display: flex;
      align-items: center;
      gap: 0.4rem;
      border-radius: 10px;
      padding: 0.45rem 0.65rem;
      font-size: 0.75rem;
      font-weight: 600;
    }
    .month-pill.lunas { background: #dcfce7; color: #15803d; }
    .month-pill.belum { background: #fee2e2; color: #991b1b; }

    .riwayat-item {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      padding: 0.6rem 0;
      border-bottom: 1px dashed #e2e8f0;
      font-size: 0.8rem;
    }
    .riwayat-item:last-child { border-bottom: none; }
    .riwayat-tgl { color: #64748b; }
    .riwayat-jumlah { font-weight: 700; color: #10b981; }

    .mini-info-row {
      display: flex;
      justify-content: space-between;
      font-size: 0.78rem;
      color: #64748b;
      margin-bottom: 0.25rem;
    }
    .mini-info-row .mi-val { color: #1e293b; font-weight: 600; }

    .empty-msg {
      text-align: center;
      padding: 1rem 0;
      color: #94a3b8;
      font-size: 0.85rem;
    }

    footer {
      background: #ffffff;
      padding: 1.5rem 1rem;
      border-top: 1px solid #e2e8f0;
      color: var(--text-muted);
      font-size: 0.82rem;
    }

    footer a {
      color: var(--primary);
      text-decoration: none;
      font-weight: 600;
    }

    @media (max-width: 576px) {
      .public-header {
        padding: 3rem 1rem 4.25rem 1rem;
        margin-bottom: -2.75rem;
      }
      .logo img {
        height: 68px;
        padding: 5px 12px;
      }
      .school-name {
        font-size: 1.22rem;
      }
      .app-subtitle {
        font-size: 0.78rem;
      }
      .main-container {
        padding-left: 0.5rem;
        padding-right: 0.5rem;
      }
      .back-home-btn {
        top: 10px;
        right: 10px;
        font-size: 0.72rem;
        padding: 0.28rem 0.7rem;
      }
    }
  </style>
</head>
<body>

  <!-- Hero Header Bergradasi Hijau Segar (persis bayaran) -->
  <header class="public-header text-center">
    <a href="<?= base_url('/') ?>" class="back-home-btn">
      <i class="bi bi-arrow-left me-1"></i> Beranda
    </a>
    <div class="container logo">
      <img src="<?= esc($logoUrl) ?>" alt="Logo Sekolah" class="img-fluid" onerror="this.style.display='none'">
      <h1 class="school-name text-uppercase"><?= esc($schoolNameDisplay) ?></h1>
      <p class="app-subtitle mb-0"><?= esc($appSubtitle) ?></p>
    </div>
  </header>

  <!-- Main Body Content -->
  <div class="container main-container">
    <div class="row justify-content-center">
      <div class="col-lg-10 col-xl-9">

        <!-- Prakata / Informasi -->
        <?php if (!empty($prakata)): ?>
          <div class="alert-modern-prakata mb-3">
            <div class="d-flex align-items-center gap-2 mb-1 fw-bold text-success" style="font-size: 0.85rem;">
              <i class="bi bi-info-circle-fill"></i>
              <span>INFORMASI</span>
            </div>
            <?= nl2br(esc($prakata)) ?>
          </div>
        <?php endif; ?>

        <div class="row g-3 g-md-4">
          <!-- Kolom Kiri: Form Pencarian NIS -->
          <div class="col-12 col-md-5 col-lg-4">
            <div class="search-card mb-3">
              <div class="card-header-modern">
                <i class="bi bi-search"></i>
                <span>CEK TAGIHAN SISWA</span>
              </div>
              <div class="card-body p-3 p-md-4">
                <form method="get" action="<?= site_url('cek-tagihan') ?>" id="formCariNis">
                  <div class="mb-3">
                    <label for="nis" class="form-label fw-bold text-muted" style="font-size: 0.76rem; letter-spacing: 0.05em;">
                      NOMOR INDUK SISWA (NIS)
                    </label>
                    <input type="text" name="nis" id="nis" class="form-control form-control-modern"
                      placeholder="Masukkan NIS siswa..." required value="<?= esc($nis ?? '') ?>"
                      inputmode="numeric" autocomplete="off">
                    <div class="form-text text-muted" style="font-size: 0.75rem;">
                      Masukkan NIS siswa untuk melihat rincian pembayaran &amp; tagihan.
                    </div>
                  </div>
                  <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-modern btn-search">
                      <i class="bi bi-search"></i>
                      <span>Cari Tagihan</span>
                    </button>
                    <?php if (!empty($nis)): ?>
                      <a href="<?= site_url('cek-tagihan') ?>" class="btn btn-modern btn-reset">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        <span>Reset Pencarian</span>
                      </a>
                    <?php endif; ?>
                  </div>
                </form>
              </div>
            </div>
          </div>

          <!-- Kolom Kanan: Hasil Pencarian atau Panduan -->
          <div class="col-12 col-md-7 col-lg-8">
            <?php if (!empty($notfound)): ?>
              <div class="alert-notfound d-flex align-items-center mb-3 shadow-sm" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-3 me-3 text-warning flex-shrink-0"></i>
                <div>
                  <div class="fw-bold mb-1">Siswa Tidak Ditemukan</div>
                  <div style="font-size: 0.88rem;">
                    <?= !empty($error) ? esc($error) : 'NIS <strong>' . esc($nis) . '</strong> tidak terdaftar pada sistem atau belum aktif di tahun ajaran ini. Mohon periksa kembali NIS yang Anda masukkan.' ?>
                  </div>
                </div>
              </div>

            <?php elseif (!empty($siswa)): ?>
              <?php
                $namaSiswa = $siswa['nama'] ?? $siswa['name'] ?? $siswa['nama_lengkap'] ?? '-';
                $nisSiswa  = $siswa['nis'] ?? '-';
                $kelasSiswa = $siswa['kelas'] ?? $siswa['nama_kelas'] ?? '-';

                $sumTotal   = (float) ($summary['total'] ?? 0);
                $sumDibayar = (float) ($summary['dibayar'] ?? 0);
                $sumSisa    = (float) ($summary['sisa'] ?? max(0, $sumTotal - $sumDibayar));

                $statusOverall = 'lunas';
                if ($sumSisa > 0 && $sumDibayar == 0) {
                    $statusOverall = 'belum';
                } elseif ($sumSisa > 0) {
                    $statusOverall = 'kurang';
                }
              ?>

              <!-- ====================================================
                   TAMPILAN MOBILE (< 768px) — Kartu Accordion
                   ==================================================== -->
              <div class="d-md-none mb-3">
                <!-- Profil Siswa -->
                <div class="student-profile-card mb-3">
                  <div style="position:relative;z-index:1;">
                    <div class="student-name"><?= esc($namaSiswa) ?></div>
                    <div class="student-meta"><?= esc($kelasSiswa) ?></div>
                    <div class="student-nis-badge">
                      <i class="bi bi-person-badge me-1"></i> NIS: <?= esc($nisSiswa) ?>
                    </div>
                    <div class="mt-2">
                      <?php if ($statusOverall === 'lunas'): ?>
                        <span class="status-chip lunas"><i class="bi bi-patch-check-fill"></i> LUNAS</span>
                      <?php elseif ($statusOverall === 'kurang'): ?>
                        <span class="status-chip kurang"><i class="bi bi-exclamation-circle-fill"></i> KURANG BAYAR</span>
                      <?php else: ?>
                        <span class="status-chip belum"><i class="bi bi-x-circle-fill"></i> BELUM BAYAR</span>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>

                <!-- Ringkasan Keuangan -->
                <div class="summary-row mb-3">
                  <div class="summary-box s-total">
                    <div class="s-label">Total Tagihan</div>
                    <div class="s-value"><?= esc(format_rupiah($sumTotal)) ?></div>
                  </div>
                  <div class="summary-box s-bayar">
                    <div class="s-label">Sudah Bayar</div>
                    <div class="s-value"><?= esc(format_rupiah($sumDibayar)) ?></div>
                  </div>
                  <div class="summary-box s-sisa">
                    <div class="s-label">Sisa Tunggakan</div>
                    <div class="s-value"><?= esc(format_rupiah($sumSisa)) ?></div>
                  </div>
                </div>

                <!-- Pembayaran Bulanan (Mobile Accordion) -->
                <?php if (!empty($bulanan)): ?>
                  <div class="section-label"><i class="bi bi-calendar-month me-1"></i>Pembayaran Bulanan</div>
                  <?php foreach ($bulanan as $b): ?>
                    <?php
                      $bTotal   = (float) ($b['total'] ?? 0);
                      $bDibayar = (float) ($b['dibayar'] ?? 0);
                      $bSisa    = (float) ($b['sisa'] ?? max(0, $bTotal - $bDibayar));
                      $pct      = $bTotal > 0 ? round(($bDibayar / $bTotal) * 100) : 0;
                      $sChip    = $bDibayar == 0 ? 'belum' : ($bSisa > 0 ? 'kurang' : 'lunas');
                      $sLabel   = $sChip === 'lunas' ? 'Lunas' : ($sChip === 'kurang' ? 'Kurang Bayar' : 'Belum Bayar');
                      $sIcon    = $sChip === 'lunas' ? 'check-circle-fill' : ($sChip === 'kurang' ? 'dash-circle-fill' : 'x-circle-fill');
                      $bId      = (int) ($b['id'] ?? rand(100, 999));
                    ?>
                    <div class="pay-item-card" id="card-b-<?= $bId ?>">
                      <div class="pay-item-header" onclick="toggleCard('card-b-<?= $bId ?>')">
                        <div class="pay-item-icon bulanan"><i class="bi bi-calendar2-check"></i></div>
                        <div class="pay-item-info">
                          <div class="pay-item-name"><?= esc($b['nama']) ?></div>
                          <div class="pay-item-kelas">
                            <span class="status-chip <?= $sChip ?>" style="font-size:0.62rem;padding:0.1rem 0.5rem;">
                              <i class="bi bi-<?= $sIcon ?>"></i> <?= $sLabel ?>
                            </span>
                            <?php if (!empty($b['kelas_tagihan']) && $b['kelas_tagihan'] !== '-'): ?>
                              &nbsp;<span style="color:#94a3b8;"><?= esc($b['kelas_tagihan']) ?></span>
                            <?php endif; ?>
                          </div>
                        </div>
                        <div class="pay-item-right">
                          <div class="pay-item-amount"><?= esc(format_rupiah($bTotal)) ?></div>
                          <?php if ($bSisa > 0): ?>
                            <div style="font-size:0.68rem;color:#ef4444;font-weight:600;">
                              Sisa: <?= esc(format_rupiah($bSisa)) ?>
                            </div>
                          <?php endif; ?>
                        </div>
                        <i class="bi bi-chevron-down pay-item-chevron"></i>
                      </div>
                      <div class="pay-detail-panel">
                        <div class="mini-info-row">
                          <span>Progress Pembayaran</span>
                          <span class="mi-val"><?= $pct ?>%</span>
                        </div>
                        <div class="progress-custom"><div class="bar" style="width:<?= $pct ?>%"></div></div>
                        <div class="mini-info-row" style="margin-top:0.5rem;">
                          <span>Sudah Dibayar</span>
                          <span class="mi-val" style="color:#10b981;"><?= esc(format_rupiah($bDibayar)) ?></span>
                        </div>
                        <div class="section-label mt-2" style="font-size:0.65rem;">Rincian Per Bulan</div>
                        <div class="month-grid">
                          <?php foreach (($b['items'] ?? []) as $item): ?>
                            <?php
                              $lunasItem = (($item['status'] ?? '') === 'lunas' || (float)($item['terbayar'] ?? 0) >= (float)($item['jumlah'] ?? 0));
                              $tglBayarItem = $item['tanggal_pembayaran'] ?? null;
                              $caraBayarItem = trim((string) ($item['cara_bayar_detail'] ?? $item['cara_bayar'] ?? ''));
                            ?>
                            <div class="month-pill <?= $lunasItem ? 'lunas' : 'belum' ?>">
                              <span><?= $lunasItem ? '✅' : '⏳' ?></span>
                              <div class="min-w-0">
                                <div><?= esc(finance_month_name((int) ($item['bulan'] ?? 0))) ?></div>
                                <?php if ($lunasItem && (!empty($tglBayarItem) || $caraBayarItem !== '')): ?>
                                  <div style="font-size:0.63rem;font-weight:400;opacity:0.8;line-height:1.25;">
                                    <?php if (!empty($tglBayarItem)): ?>
                                      <?= date('d/m/Y', strtotime($tglBayarItem)) ?>
                                    <?php endif; ?>
                                    <?php if ($caraBayarItem !== ''): ?>
                                      <?= !empty($tglBayarItem) ? ' &middot; ' : '' ?><?= esc(ucfirst($caraBayarItem)) ?>
                                    <?php endif; ?>
                                  </div>
                                <?php endif; ?>
                              </div>
                            </div>
                          <?php endforeach; ?>
                        </div>
                      </div>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>

                <!-- Pembayaran Lainnya / Bebas (Mobile Accordion) -->
                <?php if (!empty($bebas)): ?>
                  <div class="section-label mt-3"><i class="bi bi-receipt me-1"></i>Pembayaran Lainnya</div>
                  <?php foreach ($bebas as $b): ?>
                    <?php
                      $bTotal   = (float) ($b['total'] ?? 0);
                      $bDibayar = (float) ($b['dibayar'] ?? 0);
                      $bSisa    = (float) ($b['sisa'] ?? max(0, $bTotal - $bDibayar));
                      $sChip    = $bDibayar == 0 ? 'belum' : ($bSisa > 0 ? 'kurang' : 'lunas');
                      $sLabel   = $sChip === 'lunas' ? 'Lunas' : ($sChip === 'kurang' ? 'Kurang Bayar' : 'Belum Bayar');
                      $sIcon    = $sChip === 'lunas' ? 'check-circle-fill' : ($sChip === 'kurang' ? 'dash-circle-fill' : 'x-circle-fill');
                      $bId      = (int) ($b['id'] ?? rand(100, 999));
                      $riwayatMob = $b['pembayaran'] ?? [];
                    ?>
                    <div class="pay-item-card" id="card-f-<?= $bId ?>">
                      <div class="pay-item-header" onclick="toggleCard('card-f-<?= $bId ?>')">
                        <div class="pay-item-icon bebas"><i class="bi bi-receipt-cutoff"></i></div>
                        <div class="pay-item-info">
                          <div class="pay-item-name"><?= esc($b['nama']) ?></div>
                          <div class="pay-item-kelas">
                            <span class="status-chip <?= $sChip ?>" style="font-size:0.62rem;padding:0.1rem 0.5rem;">
                              <i class="bi bi-<?= $sIcon ?>"></i> <?= $sLabel ?>
                            </span>
                            <?php if (!empty($b['kelas_tagihan']) && $b['kelas_tagihan'] !== '-'): ?>
                              &nbsp;<span style="color:#94a3b8;"><?= esc($b['kelas_tagihan']) ?></span>
                            <?php endif; ?>
                          </div>
                        </div>
                        <div class="pay-item-right">
                          <div class="pay-item-amount"><?= esc(format_rupiah($bTotal)) ?></div>
                          <?php if ($bSisa > 0): ?>
                            <div style="font-size:0.68rem;color:#ef4444;font-weight:600;">
                              Sisa: <?= esc(format_rupiah($bSisa)) ?>
                            </div>
                          <?php endif; ?>
                        </div>
                        <i class="bi bi-chevron-down pay-item-chevron"></i>
                      </div>
                      <div class="pay-detail-panel">
                        <div class="mini-info-row">
                          <span>Total Tagihan</span>
                          <span class="mi-val"><?= esc(format_rupiah($bTotal)) ?></span>
                        </div>
                        <div class="mini-info-row">
                          <span>Sudah Dibayar</span>
                          <span class="mi-val" style="color:#10b981;"><?= esc(format_rupiah($bDibayar)) ?></span>
                        </div>
                        <div class="mini-info-row">
                          <span>Sisa</span>
                          <span class="mi-val" style="color:#ef4444;"><?= esc(format_rupiah($bSisa)) ?></span>
                        </div>
                        <?php if (!empty($riwayatMob)): ?>
                          <div class="section-label mt-2" style="font-size:0.65rem;">Riwayat Pembayaran</div>
                          <?php foreach ($riwayatMob as $p): ?>
                            <div class="riwayat-item">
                              <div>
                                <div class="riwayat-tgl">
                                  <i class="bi bi-calendar3 me-1"></i><?= date('d/m/Y', strtotime($p['tanggal'])) ?>
                                </div>
                                <div style="color:#94a3b8;font-size:0.72rem;">
                                  <?= esc(ucfirst((string) ($p['cara_bayar'] ?? 'Tunai'))) ?>
                                  <?= !empty($p['keterangan']) ? ' &middot; ' . esc($p['keterangan']) : '' ?>
                                </div>
                              </div>
                              <div class="riwayat-jumlah">+<?= esc(format_rupiah($p['jumlah_bayar'])) ?></div>
                            </div>
                          <?php endforeach; ?>
                        <?php else: ?>
                          <div class="empty-msg">
                            <i class="bi bi-clock-history me-1"></i>Belum ada riwayat pembayaran
                          </div>
                        <?php endif; ?>
                      </div>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div><!-- /.d-md-none -->

              <!-- ====================================================
                   TAMPILAN DESKTOP (≥ 768px) — Tabel Klasik (persis bayaran)
                   ==================================================== -->
              <div class="d-none d-md-block">
                <!-- Data Siswa -->
                <div class="card mb-3 shadow-sm border-0" style="border-radius: 16px; overflow: hidden;">
                  <div class="card-header bg-primary text-white fw-semibold">Data Siswa</div>
                  <div class="card-body">
                    <table class="table table-borderless w-auto mb-0">
                      <tr>
                        <th style="width: 110px;">NIS</th>
                        <td>: <?= esc($nisSiswa) ?></td>
                      </tr>
                      <tr>
                        <th>Nama</th>
                        <td>: <strong><?= esc($namaSiswa) ?></strong></td>
                      </tr>
                      <tr>
                        <th>Kelas</th>
                        <td>: <?= esc($kelasSiswa) ?></td>
                      </tr>
                    </table>
                  </div>
                </div>

                <!-- Rangkuman Keuangan -->
                <div class="card mb-3 shadow-sm border-0" style="border-radius: 16px; overflow: hidden;">
                  <div class="card-header bg-info text-white fw-semibold">Rangkuman Keuangan</div>
                  <div class="card-body">
                    <table class="table table-borderless w-auto mb-0">
                      <tr>
                        <th style="width: 150px;">Total Tagihan</th>
                        <td>: <?= esc(format_rupiah($sumTotal)) ?></td>
                      </tr>
                      <tr>
                        <th>Dibayarkan</th>
                        <td class="text-success fw-semibold">: <?= esc(format_rupiah($sumDibayar)) ?></td>
                      </tr>
                      <tr>
                        <th>Sisa Tunggakan</th>
                        <td class="<?= $sumSisa > 0 ? 'text-danger fw-bold' : 'text-success fw-bold' ?>">: <?= esc(format_rupiah($sumSisa)) ?></td>
                      </tr>
                      <tr>
                        <th>Status</th>
                        <td>:
                          <?php if ($sumDibayar == 0 && $sumTotal > 0): ?>
                            <span class="badge bg-danger">Belum Bayar</span>
                          <?php elseif ($sumSisa > 0): ?>
                            <span class="badge bg-warning text-dark">Kurang Bayar</span>
                          <?php else: ?>
                            <span class="badge bg-success">Lunas</span>
                          <?php endif ?>
                        </td>
                      </tr>
                    </table>
                  </div>
                </div>

                <!-- Pembayaran Bulanan (Desktop) -->
                <?php if (!empty($bulanan)): ?>
                  <div class="card mb-3 shadow-sm border-0" style="border-radius: 16px; overflow: hidden;">
                    <div class="card-header bg-success text-white fw-semibold">Pembayaran Bulanan</div>
                    <div class="card-body p-0">
                      <div class="table-responsive">
                        <table class="table table-bordered m-0 align-middle">
                          <thead class="table-light">
                            <tr>
                              <th>No</th>
                              <th>Jenis Bayaran</th>
                              <th>Kelas</th>
                              <th>Tagihan</th>
                              <th>Dibayar</th>
                              <th>Tunggakan</th>
                              <th>Status</th>
                              <th>Aksi</th>
                            </tr>
                          </thead>
                          <tbody>
                            <?php foreach ($bulanan as $i => $b): ?>
                              <?php
                                $bTotal   = (float) ($b['total'] ?? 0);
                                $bDibayar = (float) ($b['dibayar'] ?? 0);
                                $bSisa    = (float) ($b['sisa'] ?? max(0, $bTotal - $bDibayar));
                                $statusClass = $bDibayar == 0 ? 'text-danger' : ($bSisa > 0 ? 'text-warning' : 'text-success');
                                $bId = (int) ($b['id'] ?? ($i + 1));
                              ?>
                              <tr>
                                <td class="<?= $statusClass ?>"><?= $i + 1 ?></td>
                                <td class="<?= $statusClass ?> fw-semibold"><?= esc($b['nama']) ?></td>
                                <td class="<?= $statusClass ?>"><?= esc($b['kelas_tagihan'] ?? '-') ?></td>
                                <td class="<?= $statusClass ?>"><?= esc(format_rupiah($bTotal)) ?></td>
                                <td class="<?= $statusClass ?>"><?= esc(format_rupiah($bDibayar)) ?></td>
                                <td class="<?= $statusClass ?>"><?= esc(format_rupiah($bSisa)) ?></td>
                                <td>
                                  <?= $bDibayar == 0
                                    ? '<span class="badge bg-danger">Belum Bayar</span>'
                                    : ($bSisa > 0
                                      ? '<span class="badge bg-warning text-dark">Kurang Bayar</span>'
                                      : '<span class="badge bg-success">Lunas</span>') ?>
                                </td>
                                <td>
                                  <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse"
                                    data-bs-target="#dt_bulanan_<?= $bId ?>">Rincian</button>
                                </td>
                              </tr>
                              <tr class="collapse" id="dt_bulanan_<?= $bId ?>">
                                <td colspan="8" class="p-0">
                                  <table class="table table-sm table-bordered table-striped table-hover mb-0">
                                    <thead class="table-light">
                                      <tr>
                                        <th>No</th>
                                        <th>Bulan</th>
                                        <th>Tagihan</th>
                                        <th>Tgl. Bayar</th>
                                        <th>Cara Bayar</th>
                                        <th>Status</th>
                                      </tr>
                                    </thead>
                                    <tbody>
                                      <?php $no = 1; foreach (($b['items'] ?? []) as $item): ?>
                                        <?php
                                          $isLunas = (($item['status'] ?? '') === 'lunas' || (float)($item['terbayar'] ?? 0) >= (float)($item['jumlah'] ?? 0));
                                          $tglBayar = $item['tanggal_pembayaran'] ?? null;
                                          $caraBayarItem = $item['cara_bayar_detail'] ?? $item['cara_bayar'] ?? '-';
                                        ?>
                                        <tr>
                                          <td><?= $no++ ?></td>
                                          <td><?= esc(finance_month_name((int) ($item['bulan'] ?? 0))) ?></td>
                                          <td><?= esc(format_rupiah($item['jumlah'] ?? 0)) ?></td>
                                          <td><?= !empty($tglBayar) ? date('d-m-Y', strtotime($tglBayar)) : '-' ?></td>
                                          <td><?= $isLunas ? esc(ucfirst((string) $caraBayarItem)) : '-' ?></td>
                                          <td>
                                            <?= $isLunas
                                              ? '<span class="badge bg-success">Lunas</span>'
                                              : '<span class="badge bg-danger">Belum</span>' ?>
                                          </td>
                                        </tr>
                                      <?php endforeach; ?>
                                    </tbody>
                                  </table>
                                </td>
                              </tr>
                            <?php endforeach; ?>
                          </tbody>
                        </table>
                      </div>
                    </div>
                  </div>
                <?php endif; ?>

                <!-- Pembayaran Bebas (Desktop) -->
                <?php if (!empty($bebas)): ?>
                  <div class="card mb-3 shadow-sm border-0" style="border-radius: 16px; overflow: hidden;">
                    <div class="card-header bg-warning text-dark fw-semibold">Pembayaran Bebas</div>
                    <div class="card-body p-0">
                      <div class="table-responsive">
                        <table class="table table-bordered m-0 align-middle">
                          <thead class="table-light">
                            <tr>
                              <th>No</th>
                              <th>Jenis Bayaran</th>
                              <th>Kelas</th>
                              <th>Tagihan</th>
                              <th>Dibayar</th>
                              <th>Tunggakan</th>
                              <th>Status</th>
                              <th>Aksi</th>
                            </tr>
                          </thead>
                          <tbody>
                            <?php foreach ($bebas as $i => $b): ?>
                              <?php
                                $bTotal   = (float) ($b['total'] ?? 0);
                                $bDibayar = (float) ($b['dibayar'] ?? 0);
                                $bSisa    = (float) ($b['sisa'] ?? max(0, $bTotal - $bDibayar));
                                $statusClass = $bDibayar == 0 ? 'text-danger' : ($bSisa > 0 ? 'text-warning' : 'text-success');
                                $bId = (int) ($b['id'] ?? ($i + 1));
                                $pembayaranDesk = $b['pembayaran'] ?? [];
                              ?>
                              <tr>
                                <td class="<?= $statusClass ?>"><?= $i + 1 ?></td>
                                <td class="<?= $statusClass ?> fw-semibold"><?= esc($b['nama']) ?></td>
                                <td class="<?= $statusClass ?>"><?= esc($b['kelas_tagihan'] ?? '-') ?></td>
                                <td class="<?= $statusClass ?>"><?= esc(format_rupiah($bTotal)) ?></td>
                                <td class="<?= $statusClass ?>"><?= esc(format_rupiah($bDibayar)) ?></td>
                                <td class="<?= $statusClass ?>"><?= esc(format_rupiah($bSisa)) ?></td>
                                <td>
                                  <?= $bDibayar == 0
                                    ? '<span class="badge bg-danger">Belum Bayar</span>'
                                    : ($bSisa > 0
                                      ? '<span class="badge bg-warning text-dark">Kurang Bayar</span>'
                                      : '<span class="badge bg-success">Lunas</span>') ?>
                                </td>
                                <td>
                                  <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse"
                                    data-bs-target="#dt_bebas_<?= $bId ?>">Rincian</button>
                                </td>
                              </tr>
                              <tr class="collapse" id="dt_bebas_<?= $bId ?>">
                                <td colspan="8" class="p-3 bg-light">
                                  <table class="table table-sm table-bordered table-striped table-hover mb-0 bg-white">
                                    <thead class="table-light">
                                      <tr>
                                        <th>No</th>
                                        <th>Tgl. Bayar</th>
                                        <th>Jml. Bayar</th>
                                        <th>Cara Bayar</th>
                                        <th>Keterangan</th>
                                      </tr>
                                    </thead>
                                    <tbody>
                                      <?php if (empty($pembayaranDesk)): ?>
                                        <tr>
                                          <td colspan="5" class="text-center text-muted">Belum ada riwayat pembayaran</td>
                                        </tr>
                                      <?php else: ?>
                                        <?php $no = 1; foreach ($pembayaranDesk as $p): ?>
                                          <tr>
                                            <td><?= $no++ ?></td>
                                            <td><?= date('d-m-Y', strtotime($p['tanggal'])) ?></td>
                                            <td><?= esc(format_rupiah($p['jumlah_bayar'])) ?></td>
                                            <td><?= esc(ucfirst((string) ($p['cara_bayar'] ?? 'Tunai'))) ?></td>
                                            <td><?= esc($p['keterangan'] ?: '-') ?></td>
                                          </tr>
                                        <?php endforeach; ?>
                                      <?php endif; ?>
                                    </tbody>
                                  </table>
                                </td>
                              </tr>
                            <?php endforeach; ?>
                          </tbody>
                        </table>
                      </div>
                    </div>
                  </div>
                <?php endif; ?>
              </div><!-- /.d-none.d-md-block -->

            <?php else: ?>
              <!-- Panduan saat halaman baru dibuka -->
              <div class="search-card p-3 p-md-4 mb-3">
                <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                  <div class="p-2 rounded-3 bg-success bg-opacity-10 text-success">
                    <i class="bi bi-info-circle-fill fs-5"></i>
                  </div>
                  <div>
                    <h6 class="mb-0 fw-bold">Petunjuk Pengecekan</h6>
                    <small class="text-muted">Cara mudah melihat rincian keuangan siswa</small>
                  </div>
                </div>
                <div style="font-size: 0.88rem; line-height: 1.6; color: #475569;">
                  <ol class="ps-3 mb-0">
                    <li class="mb-1">Ketikkan <strong>Nomor Induk Siswa (NIS)</strong> pada kotak pencarian di sebelah kiri (atau di atas pada layar HP).</li>
                    <li class="mb-1">Tekan tombol <strong>"Cari Tagihan"</strong>.</li>
                    <li>Rincian pembayaran SPP bulanan maupun tagihan bebas serta status pelunasan akan tampil secara otomatis.</li>
                  </ol>
                </div>
              </div>
            <?php endif; ?>

            <!-- Info Rekening, Layanan Bantuan Multi-Kontak & Arsip Tahun Sebelumnya -->
            <?php if (!empty($info_rekening) || !empty($supportContacts) || !empty($info_call_center) || !empty($archiveLinks)): ?>
              <div class="mt-3">
                <?php if (!empty($info_rekening)): ?>
                  <div class="card mb-3 shadow-sm" style="border-radius: 16px; border: 1px solid #e2e8f0; overflow: hidden;">
                    <div class="card-header bg-light text-dark fw-bold py-2 px-3 border-bottom d-flex align-items-center gap-2" style="font-size: 0.85rem;">
                      <i class="bi bi-bank text-primary"></i>
                      <span>INFORMASI PEMBAYARAN &amp; TRANSFER</span>
                    </div>
                    <div class="card-body p-3" style="font-size: 0.88rem; line-height: 1.6; color: #334155;">
                      <?= nl2br(esc($info_rekening)) ?>
                    </div>
                  </div>
                <?php endif; ?>

                <?php if (!empty($supportContacts) || !empty($info_call_center)): ?>
                  <div class="card shadow-sm mb-3" style="border-radius: 16px; border: 1px solid #e2e8f0; overflow: hidden;">
                    <div class="card-header bg-light text-dark fw-bold py-2 px-3 border-bottom d-flex align-items-center gap-2" style="font-size: 0.85rem;">
                      <i class="bi bi-headset text-primary"></i>
                      <span>LAYANAN BANTUAN &amp; KONFIRMASI</span>
                    </div>
                    <div class="card-body p-3" style="font-size: 0.88rem; line-height: 1.5; color: #334155;">
                      <?php if (!empty($supportContacts)): ?>
                        <div class="d-flex flex-column gap-2">
                          <?php foreach ($supportContacts as $contact): ?>
                            <?php
                              $cLabel    = trim((string) ($contact['label'] ?? 'Layanan Bantuan & Konfirmasi'));
                              $cName     = trim((string) ($contact['name'] ?? ''));
                              $cPhone    = trim((string) ($contact['phone'] ?? ''));
                              $cDigitsWa = preg_replace('/[^0-9]/', '', $cPhone);
                              $cWaHref   = (strlen($cDigitsWa) >= 8 && strlen($cDigitsWa) <= 15)
                                  ? ('https://wa.me/' . finance_format_wa_phone($cDigitsWa))
                                  : '';
                            ?>
                            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 p-2 px-3 rounded-3 border bg-light bg-opacity-50">
                              <div>
                                <div class="fw-bold text-dark" style="font-size: 0.85rem;"><?= esc($cLabel) ?></div>
                                <div class="text-muted" style="font-size: 0.84rem;">
                                  <?php if ($cName !== ''): ?>
                                    <span class="fw-semibold text-secondary"><?= esc($cName) ?></span> &bull;
                                  <?php endif; ?>
                                  <span class="font-monospace text-dark"><?= esc($cPhone) ?></span>
                                </div>
                              </div>
                              <?php if ($cWaHref !== ''): ?>
                                <a href="<?= esc($cWaHref) ?>" target="_blank" rel="noopener noreferrer"
                                  class="btn btn-success btn-sm d-inline-flex align-items-center justify-content-center gap-2 px-3 py-2 fw-semibold flex-shrink-0"
                                  style="border-radius: 10px; font-size: 0.82rem;">
                                  <i class="bi bi-whatsapp"></i>
                                  <span>Chat WhatsApp</span>
                                </a>
                              <?php endif; ?>
                            </div>
                          <?php endforeach; ?>
                        </div>
                      <?php else: ?>
                        <div><?= nl2br(esc($info_call_center)) ?></div>
                        <?php
                          $digitsWa = preg_replace('/[^0-9]/', '', (string) $info_call_center);
                          if (strlen($digitsWa) >= 9 && strlen($digitsWa) <= 15):
                              $waHref = 'https://wa.me/' . finance_format_wa_phone($digitsWa);
                        ?>
                          <a href="<?= esc($waHref) ?>" target="_blank" rel="noopener noreferrer"
                            class="btn btn-success d-inline-flex align-items-center justify-content-center gap-2 px-3 py-2 fw-semibold mt-2"
                            style="border-radius: 12px; font-size: 0.88rem;">
                            <i class="bi bi-whatsapp fs-5"></i>
                            <span>Hubungi via WhatsApp</span>
                          </a>
                        <?php endif; ?>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endif; ?>

                <?php if (!empty($archiveLinks)): ?>
                  <div class="card shadow-sm mb-2" style="border-radius: 16px; border: 1px solid #cbd5e1; overflow: hidden;">
                    <div class="card-header bg-light text-dark fw-bold py-2 px-3 border-bottom d-flex align-items-center gap-2" style="font-size: 0.85rem;">
                      <i class="bi bi-archive text-success"></i>
                      <span>ARSIP PEMBAYARAN TAHUN SEBELUMNYA</span>
                    </div>
                    <div class="card-body p-3" style="font-size: 0.86rem; color: #475569;">
                      <p class="mb-2">Untuk melihat riwayat pembayaran siswa pada tahun-tahun ajaran sebelumnya, silakan akses tautan portal arsip berikut:</p>
                      <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($archiveLinks as $arch): ?>
                          <a href="<?= esc($arch['url']) ?>" target="_blank" rel="noopener noreferrer"
                            class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-2 px-3 py-2 fw-semibold"
                            style="border-radius: 10px;">
                            <i class="bi bi-box-arrow-up-right"></i>
                            <span><?= esc($arch['label']) ?></span>
                          </a>
                        <?php endforeach; ?>
                      </div>
                    </div>
                  </div>
                <?php endif; ?>
              </div>
            <?php endif; ?>

          </div><!-- /col-right -->
        </div>

      </div>
    </div>
  </div>

  <!-- Footer -->
  <footer class="text-center mt-auto">
    <div class="container">
      <div>&copy; <?= date('Y') ?> <strong><?= esc($appSubtitle) ?></strong> &bull; <?= esc($schoolNameDisplay) ?></div>
      <?php if (!empty($school_website)): ?>
        <div class="mt-1">
          <a href="<?= esc($school_website) ?>" target="_blank" rel="noopener">
            <i class="bi bi-globe me-1"></i><?= esc($school_website) ?>
          </a>
        </div>
      <?php endif; ?>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    function toggleCard(id) {
      const el = document.getElementById(id);
      if (el) el.classList.toggle('open');
    }
  </script>
</body>
</html>
