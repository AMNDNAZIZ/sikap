<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>
<?= esc($title ?? 'Dashboard Keuangan') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
  // Sapaan dinamis berdasarkan jam
  $hour = (int) date('H');
  if ($hour >= 4 && $hour < 11) {
      $sapaan = 'Selamat Pagi';
      $sapaanIcon = 'bi-brightness-alt-high';
  } elseif ($hour >= 11 && $hour < 15) {
      $sapaan = 'Selamat Siang';
      $sapaanIcon = 'bi-sun';
  } elseif ($hour >= 15 && $hour < 18) {
      $sapaan = 'Selamat Sore';
      $sapaanIcon = 'bi-sunset';
  } else {
      $sapaan = 'Selamat Malam';
      $sapaanIcon = 'bi-moon-stars';
  }

  $hariIndo  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
  $bulanIndo = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  $tglFormat = $hariIndo[date('w')] . ', ' . date('j') . ' ' . $bulanIndo[(int) date('n')] . ' ' . date('Y');
  $taLabel   = $activeYear['year'] ?? ($activeYear['nama'] ?? 'Aktif');
?>

<style>
  .fin-hero {
    background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 55%, #084298 100%);
    color: #fff;
    border-radius: 1.15rem;
    padding: 1.5rem 1.75rem;
    margin-bottom: 1.25rem;
    box-shadow: 0 8px 24px rgba(13, 110, 253, 0.18);
  }
  .fin-hero-title {
    font-size: 1.45rem;
    font-weight: 700;
    margin-bottom: 0.25rem;
  }
  .fin-hero-subtitle {
    font-size: 0.88rem;
    opacity: 0.9;
    margin-bottom: 0;
  }
  .fin-quick-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 0.75rem;
    margin-bottom: 1.35rem;
  }
  @media (max-width: 575.98px) {
    .fin-quick-grid {
      grid-template-columns: repeat(2, 1fr);
    }
  }
  .fin-quick-btn {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 0.95rem;
    padding: 0.85rem 1rem;
    text-decoration: none;
    color: #1e293b;
    font-weight: 600;
    font-size: 0.88rem;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
  }
  .fin-quick-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
    border-color: #cbd5e1;
    color: #0d6efd;
  }
  .fin-quick-icon {
    width: 40px;
    height: 40px;
    border-radius: 0.75rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 1.15rem;
    flex-shrink: 0;
  }
  .fin-stat-card {
    position: relative;
    overflow: hidden;
    border-radius: 1rem;
    padding: 1.15rem 1.2rem;
    color: #fff;
    height: 100%;
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
  }
  .fin-stat-bg-icon {
    position: absolute;
    right: -8px;
    bottom: -10px;
    font-size: 4rem;
    opacity: 0.16;
    pointer-events: none;
  }
  .fin-stat-title {
    font-size: 0.8rem;
    font-weight: 600;
    opacity: 0.92;
    margin-bottom: 0.25rem;
  }
  .fin-stat-value {
    font-size: 1.35rem;
    font-weight: 800;
    line-height: 1.2;
    word-break: break-word;
  }
  @media (max-width: 575.98px) {
    .fin-stat-value {
      font-size: 1.08rem;
    }
  }
  .fin-pos-card {
    transition: transform 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
  }
  .fin-pos-card:hover {
    transform: translateY(-2px);
    border-color: #93c5fd !important;
    box-shadow: 0 4px 12px rgba(13, 110, 253, 0.08);
  }
</style>

<div class="container-fluid px-2 px-md-4 pb-5 pt-2">

  <!-- HERO BANNER -->
  <div class="fin-hero">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
      <div>
        <div class="d-inline-flex align-items-center gap-2 bg-white bg-opacity-25 px-3 py-1 rounded-pill mb-2" style="font-size: 0.78rem;">
          <i class="bi <?= $sapaanIcon ?>"></i>
          <span><?= esc($tglFormat) ?> &bull; Tahun Ajaran <?= esc($taLabel) ?></span>
        </div>
        <h2 class="fin-hero-title"><?= esc($sapaan) ?>, <?= esc($userName ?? 'Pengelola Keuangan') ?></h2>
        <p class="fin-hero-subtitle">
          Kelola administrasi pembayaran, tagihan SPP, dan arus kas sekolah secara akurat dan terintegrasi.
        </p>
      </div>
      <div class="mt-2 mt-md-0 text-md-end">
        <span class="badge bg-white text-primary px-3 py-2 rounded-pill shadow-sm" style="font-size: 0.8rem;">
          <i class="bi bi-shield-check me-1"></i> <?= esc(finance_role_label()) ?>
        </span>
      </div>
    </div>
  </div>

  <?php if (empty($posSummary)): ?>
    <div class="card border-0 shadow-sm rounded-4 mb-4 bg-light border-start border-primary border-4">
      <div class="card-body p-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
          <div>
            <h5 class="fw-bold mb-1"><i class="bi bi-stars text-primary me-2"></i>Mulai Pembukuan Keuangan Sekolah Anda</h5>
            <p class="text-muted mb-0 small">Belum ada Pos Pembayaran yang dikonfigurasi. Buat Pos Pembayaran (misal SPP, Gedung) dan atur tarif tagihan untuk memulai operasional kasir.</p>
          </div>
          <div class="d-flex gap-2">
            <a href="<?= base_url('admin/finance/pos-bayar') ?>" class="btn btn-primary rounded-pill btn-sm px-3">
              <i class="bi bi-plus-circle me-1"></i> 1. Buat Pos Bayar
            </a>
            <a href="<?= base_url('admin/finance/jenis-bayar') ?>" class="btn btn-outline-primary rounded-pill btn-sm px-3">
              <i class="bi bi-receipt me-1"></i> 2. Atur Tarif Tagihan
            </a>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <!-- QUICK ACTION SHORTCUTS -->
  <div class="fin-quick-grid">
    <a href="<?= base_url('admin/finance/pembayaran') ?>" class="fin-quick-btn">
      <div class="fin-quick-icon" style="background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);">
        <i class="bi bi-credit-card-2-front-fill"></i>
      </div>
      <span>Bayar SPP</span>
    </a>

    <a href="<?= base_url('admin/students') ?>" class="fin-quick-btn">
      <div class="fin-quick-icon" style="background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);">
        <i class="bi bi-people-fill"></i>
      </div>
      <span>Data Siswa</span>
    </a>

    <a href="<?= base_url('admin/finance/transaksi-pos') ?>" class="fin-quick-btn">
      <div class="fin-quick-icon" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
        <i class="bi bi-arrow-left-right"></i>
      </div>
      <span>Arus Kas</span>
    </a>

    <a href="<?= base_url('admin/finance/laporan/harian') ?>" class="fin-quick-btn">
      <div class="fin-quick-icon" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
        <i class="bi bi-bar-chart-fill"></i>
      </div>
      <span>Laporan</span>
    </a>
  </div>

  <!-- SUMMARY STAT METRICS (4 Kartu Rangkuman Utama seperti di aplikasi bayaran) -->
  <div class="row g-2 g-md-3 mb-4">
    <!-- 1. Siswa Aktif -->
    <div class="col-6 col-md-3">
      <div class="fin-stat-card" style="background: linear-gradient(135deg, #06b6d4 0%, #0284c7 100%);">
        <i class="bi bi-mortarboard-fill fin-stat-bg-icon"></i>
        <div>
          <div class="fin-stat-title">Siswa Aktif</div>
          <div class="fin-stat-value"><?= number_format((int) ($siswaAktif ?? 0), 0, ',', '.') ?></div>
        </div>
        <div class="d-flex align-items-center gap-1 mt-2 text-white-50" style="font-size: 0.74rem;">
          <i class="bi bi-check-circle-fill text-white"></i> Tahun Ini (<?= esc($taLabel) ?>)
        </div>
      </div>
    </div>

    <!-- 2. Penerimaan Hari Ini -->
    <div class="col-6 col-md-3">
      <div class="fin-stat-card" style="background: linear-gradient(135deg, #10b981 0%, #047857 100%);">
        <i class="bi bi-wallet2 fin-stat-bg-icon"></i>
        <div>
          <div class="fin-stat-title">Penerimaan Hari Ini</div>
          <div class="fin-stat-value"><?= esc(format_rupiah($todayIncome ?? 0)) ?></div>
        </div>
        <div class="d-flex align-items-center gap-1 mt-2 text-white-50" style="font-size: 0.74rem;">
          <i class="bi bi-arrow-down-left text-white"></i> Realtime Masuk
        </div>
      </div>
    </div>

    <!-- 3. Kasbon Belum Lunas -->
    <div class="col-6 col-md-3">
      <div class="fin-stat-card" style="background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%);">
        <i class="bi bi-journal-arrow-down fin-stat-bg-icon"></i>
        <div>
          <div class="fin-stat-title">Kasbon Belum Lunas</div>
          <div class="fin-stat-value"><?= esc(format_rupiah($totalTunggakanKasbon ?? 0)) ?></div>
        </div>
        <div class="d-flex align-items-center gap-1 mt-2 text-white-50" style="font-size: 0.74rem;">
          <i class="bi bi-clock-history text-white"></i> Piutang Staf / Pegawai
        </div>
      </div>
    </div>

    <!-- 4. Kas Real -->
    <div class="col-6 col-md-3">
      <div class="fin-stat-card" style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);">
        <i class="bi bi-cash-stack fin-stat-bg-icon"></i>
        <div>
          <div class="fin-stat-title">Kas Real</div>
          <div class="fin-stat-value"><?= esc(format_rupiah($kasReal ?? 0)) ?></div>
        </div>
        <div class="d-flex align-items-center gap-1 mt-2 text-white-50" style="font-size: 0.74rem;" title="Saldo Pos Bulanan (<?= esc(format_rupiah($saldoBulanan ?? 0)) ?>) dikurangi Kasbon. Total Semua Pos: <?= esc(format_rupiah($totalSaldoSemuaPos ?? 0)) ?>">
          <i class="bi bi-bank text-white"></i> Saldo Bersih (Pos Bulanan - Kasbon)
        </div>
      </div>
    </div>
  </div>

  <!-- SECTION: SALDO POS BAYAR -->
  <div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-header bg-white border-0 pt-3 pb-2 px-3 px-md-4 d-flex justify-content-between align-items-center">
      <div class="d-flex align-items-center gap-2">
        <div class="p-2 rounded-3 bg-primary bg-opacity-10 text-primary">
          <i class="bi bi-piggy-bank-fill"></i>
        </div>
        <div>
          <h6 class="mb-0 fw-bold">Saldo Pos Bayar</h6>
          <small class="text-muted" style="font-size: 0.76rem;">
            Saldo kas yang tersedia pada masing-masing pos (Total Semua Pos: <strong><?= esc(format_rupiah($totalSaldoSemuaPos ?? 0)) ?></strong>)
          </small>
        </div>
      </div>
      <a href="<?= base_url('admin/finance/transaksi-pos') ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1" style="font-size: 0.78rem;">
        Detail <i class="bi bi-chevron-right ms-1"></i>
      </a>
    </div>
    <div class="card-body px-3 px-md-4 pb-4 pt-2">
      <div class="row g-2 g-md-3">
        <?php if (!empty($posSummary)): ?>
          <?php foreach ($posSummary as $item): ?>
            <div class="col-6 col-md-3">
              <a href="<?= base_url('admin/finance/transaksi-pos/detail/' . (int) $item['pos']['id']) ?>" class="text-decoration-none">
                <div class="p-3 rounded-3 bg-light border h-100 d-flex flex-column justify-content-between fin-pos-card">
                  <span class="text-muted fw-semibold text-truncate" style="font-size: 0.82rem;" title="<?= esc($item['pos']['nama_pos']) ?>">
                    <?= esc($item['pos']['nama_pos']) ?>
                  </span>
                  <div class="mt-2">
                    <span class="fs-6 fw-bold text-primary d-block">
                      <?= esc(format_rupiah($item['saldo'])) ?>
                    </span>
                    <div class="d-flex flex-wrap gap-1 mt-1">
                      <span class="badge bg-success-subtle text-success" style="font-size: 0.68rem;">Tersedia</span>
                      <?php if (($item['unsynced'] ?? 0) > 0): ?>
                        <span class="badge bg-warning text-dark" style="font-size: 0.68rem;" title="Dana penerimaan kasir yang belum disinkron ke buku kas pos">
                          Belum Sinkron: <?= esc(format_rupiah($item['unsynced'])) ?>
                        </span>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </a>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="col-12 text-center text-muted py-3">Belum ada data pos bayar aktif.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- SECTION: TAGIHAN PER POS BAYAR -->
  <div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-header bg-white border-0 pt-3 pb-2 px-3 px-md-4 d-flex justify-content-between align-items-center">
      <div class="d-flex align-items-center gap-2">
        <div class="p-2 rounded-3 bg-danger bg-opacity-10 text-danger">
          <i class="bi bi-receipt-cutoff"></i>
        </div>
        <div>
          <h6 class="mb-0 fw-bold">Tagihan Per Pos Bayar</h6>
          <small class="text-muted" style="font-size: 0.76rem;">Total beban tagihan siswa tahun ajaran aktif (<?= esc($taLabel) ?>)</small>
        </div>
      </div>
      <a href="<?= base_url('admin/finance/laporan/tagihan') ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3 py-1" style="font-size: 0.78rem;">
        Lihat <i class="bi bi-chevron-right ms-1"></i>
      </a>
    </div>
    <div class="card-body px-3 px-md-4 pb-4 pt-2">
      <div class="row g-2 g-md-3">
        <?php if (!empty($tagihanPerPos)): ?>
          <?php foreach ($tagihanPerPos as $tagihan): ?>
            <div class="col-6 col-md-3">
              <div class="p-3 rounded-3 bg-light border h-100 d-flex flex-column justify-content-between">
                <span class="text-muted fw-semibold text-truncate" style="font-size: 0.82rem;" title="<?= esc($tagihan['nama']) ?>">
                  <?= esc($tagihan['nama']) ?>
                </span>
                <div class="mt-2">
                  <span class="fs-6 fw-bold text-danger d-block">
                    <?= esc(format_rupiah($tagihan['jumlah'])) ?>
                  </span>
                  <span class="badge bg-danger-subtle text-danger mt-1" style="font-size: 0.68rem;">Total Tagihan</span>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="col-12 text-center text-muted py-3">Belum ada data tagihan untuk tahun ajaran aktif.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- SECTION: 10 TRANSAKSI KASIR TERAKHIR -->
  <div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-0 pt-3 pb-2 px-3 px-md-4 d-flex justify-content-between align-items-center">
      <div class="d-flex align-items-center gap-2">
        <div class="p-2 rounded-3 bg-info bg-opacity-10 text-info">
          <i class="bi bi-clock-history"></i>
        </div>
        <div>
          <h6 class="mb-0 fw-bold">Transaksi Kasir Terakhir</h6>
          <small class="text-muted" style="font-size: 0.76rem;">10 pembayaran siswa paling mutakhir yang diterima loket</small>
        </div>
      </div>
      <a href="<?= base_url('admin/finance/laporan/harian') ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1" style="font-size: 0.78rem;">
        Laporan Harian <i class="bi bi-chevron-right ms-1"></i>
      </a>
    </div>
    <div class="card-body px-3 px-md-4 pb-4 pt-2">
      <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Siswa</th>
              <th>Jenis Bayar</th>
              <th>Metode &amp; Tanggal</th>
              <th class="text-end">Jumlah</th>
              <th class="text-end">Kuitansi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($recentPayments)): ?>
              <tr><td colspan="5" class="text-center text-muted py-3">Belum ada transaksi pembayaran.</td></tr>
            <?php else: ?>
              <?php foreach ($recentPayments as $p): ?>
                <tr>
                  <td>
                    <div class="fw-semibold text-truncate" style="max-width: 180px;"><?= esc($p['student_name']) ?></div>
                    <small class="text-muted">NIS: <?= esc($p['nis']) ?></small>
                  </td>
                  <td>
                    <span class="fw-semibold small"><?= esc($p['nama_jenis_bayar']) ?></span>
                  </td>
                  <td>
                    <small class="text-muted"><?= esc($p['cara_bayar']) ?> &bull; <?= date('d/m/Y', strtotime($p['tanggal'])) ?></small>
                  </td>
                  <td class="text-end fw-bold text-primary"><?= esc(format_rupiah($p['jumlah_bayar'])) ?></td>
                  <td class="text-end">
                    <a href="<?= base_url('admin/finance/pembayaran/cetak/' . (int) $p['id']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2" title="Cetak Kuitansi">
                      <i class="bi bi-printer"></i>
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>

<?= $this->endSection() ?>
