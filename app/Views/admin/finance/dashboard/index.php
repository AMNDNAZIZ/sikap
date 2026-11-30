<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid px-4 pb-5">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
      <h1 class="mt-4 fw-bold"><i class="bi bi-speedometer2 text-primary me-2"></i><?= esc($title) ?></h1>
      <p class="text-muted mb-0">Ringkasan transaksi pembayaran, saldo kas pos, dan status keuangan sekolah swasta.</p>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= base_url('admin/finance/pembayaran') ?>" class="btn btn-primary rounded-pill px-4">
        <i class="bi bi-wallet2 me-1"></i> Buka Loket Kasir
      </a>
      <a href="<?= base_url('admin/finance/transaksi-pos') ?>" class="btn btn-outline-primary rounded-pill px-3">
        <i class="bi bi-currency-exchange me-1"></i> Arus Kas Pos
      </a>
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

  <!-- Stat Cards -->
  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-primary text-white">
        <div class="d-flex align-items-center gap-3">
          <div class="rounded-3 bg-white bg-opacity-25 p-3 text-center" style="width: 55px; height: 55px;">
            <i class="bi bi-calendar-check fs-4"></i>
          </div>
          <div>
            <div class="small text-white-50 text-uppercase fw-semibold">Penerimaan Hari Ini</div>
            <h3 class="fw-bold mb-0 mt-1"><?= esc(format_rupiah($todayIncome)) ?></h3>
            <small class="text-white-50"><?= date('d F Y') ?></small>
          </div>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-success text-white">
        <div class="d-flex align-items-center gap-3">
          <div class="rounded-3 bg-white bg-opacity-25 p-3 text-center" style="width: 55px; height: 55px;">
            <i class="bi bi-safe fs-4"></i>
          </div>
          <div>
            <div class="small text-white-50 text-uppercase fw-semibold">Total Saldo Kas Pos</div>
            <h3 class="fw-bold mb-0 mt-1"><?= esc(format_rupiah($totalSaldoSemuaPos)) ?></h3>
            <small class="text-white-50">Dari <?= count($posSummary) ?> Pos Bayar Aktif</small>
          </div>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-danger text-white">
        <div class="d-flex align-items-center gap-3">
          <div class="rounded-3 bg-white bg-opacity-25 p-3 text-center" style="width: 55px; height: 55px;">
            <i class="bi bi-journal-minus fs-4"></i>
          </div>
          <div>
            <div class="small text-white-50 text-uppercase fw-semibold">Sisa Kasbon Pegawai</div>
            <h3 class="fw-bold mb-0 mt-1"><?= esc(format_rupiah($totalTunggakanKasbon)) ?></h3>
            <small class="text-white-50">Pinjaman belum lunas</small>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4">
    <!-- Saldo Pos Bayar & Sinkronisasi -->
    <div class="col-lg-6">
      <div class="card border-0 shadow-sm rounded-4 h-100">
        <div class="card-header bg-white border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
          <h5 class="fw-bold mb-0"><i class="bi bi-collection text-primary me-2"></i>Saldo Per Pos Bayar</h5>
          <a href="<?= base_url('admin/finance/transaksi-pos') ?>" class="small text-decoration-none">Kelola Pos →</a>
        </div>
        <div class="card-body p-4">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Pos Bayar</th>
                  <th class="text-end">Saldo Kas</th>
                  <th class="text-end">Belum Disinkron</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($posSummary)): ?>
                  <tr><td colspan="3" class="text-center text-muted py-3">Belum ada Pos Bayar aktif.</td></tr>
                <?php else: ?>
                  <?php foreach ($posSummary as $item): ?>
                    <tr>
                      <td class="fw-semibold">
                        <a href="<?= base_url('admin/finance/transaksi-pos/detail/' . (int) $item['pos']['id']) ?>" class="text-decoration-none text-dark">
                          <?= esc($item['pos']['nama_pos']) ?>
                        </a>
                      </td>
                      <td class="text-end fw-bold text-success"><?= esc(format_rupiah($item['saldo'])) ?></td>
                      <td class="text-end">
                        <?php if ($item['unsynced'] > 0): ?>
                          <span class="badge bg-warning text-dark"><?= esc(format_rupiah($item['unsynced'])) ?></span>
                        <?php else: ?>
                          <span class="text-muted small">Sinkron</span>
                        <?php endif; ?>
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

    <!-- 10 Transaksi Pembayaran Terakhir -->
    <div class="col-lg-6">
      <div class="card border-0 shadow-sm rounded-4 h-100">
        <div class="card-header bg-white border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
          <h5 class="fw-bold mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Transaksi Kasir Terakhir</h5>
          <a href="<?= base_url('admin/finance/laporan/harian') ?>" class="small text-decoration-none">Laporan Harian →</a>
        </div>
        <div class="card-body p-4">
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Siswa</th>
                  <th>Jenis Bayar</th>
                  <th class="text-end">Jumlah</th>
                  <th class="text-end">Kuitansi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($recentPayments)): ?>
                  <tr><td colspan="4" class="text-center text-muted py-3">Belum ada transaksi pembayaran.</td></tr>
                <?php else: ?>
                  <?php foreach ($recentPayments as $p): ?>
                    <tr>
                      <td>
                        <div class="fw-semibold text-truncate" style="max-width: 140px;"><?= esc($p['student_name']) ?></div>
                        <small class="text-muted">NIS: <?= esc($p['nis']) ?></small>
                      </td>
                      <td>
                        <div class="small fw-semibold"><?= esc($p['nama_jenis_bayar']) ?></div>
                        <small class="text-muted"><?= esc($p['cara_bayar']) ?> • <?= date('d/m/Y', strtotime($p['tanggal'])) ?></small>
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
  </div>
</div>

<?= $this->endSection() ?>
