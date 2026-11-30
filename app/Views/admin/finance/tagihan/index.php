<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid px-4 pb-5">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
      <h1 class="mt-4 fw-bold"><i class="bi bi-receipt-cutoff text-primary me-2"></i>Atur Tarif &amp; Tagihan Siswa</h1>
      <p class="text-muted mb-0">Kelola penetapan tarif per kelas, tarif khusus individu/beasiswa, serta penerbitan tagihan massal siswa.</p>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= base_url('admin/finance/jenis-bayar') ?>" class="btn btn-outline-primary rounded-pill px-3">
        <i class="bi bi-bookmark-star me-1"></i> Kelola Jenis Bayar
      </a>
      <a href="<?= base_url('admin/finance/pembayaran') ?>" class="btn btn-primary rounded-pill px-3">
        <i class="bi bi-cash-coin me-1"></i> Buka Kasir Pembayaran
      </a>
    </div>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
      <i class="bi bi-check-circle-fill me-2"></i><?= session()->getFlashdata('success') ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
      <i class="bi bi-exclamation-triangle-fill me-2"></i><?= session()->getFlashdata('error') ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <!-- Filter Tahun Ajaran & Info Ringkas -->
  <div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3">
      <form method="get" class="row g-2 align-items-center">
        <div class="col-md-4">
          <label class="form-label small fw-semibold text-muted mb-1">Tahun Ajaran</label>
          <select name="tahun_ajaran_id" class="form-select" onchange="this.form.submit()">
            <?php foreach ($tahunList as $ta): ?>
              <option value="<?= (int) $ta['id'] ?>" <?= (int) $ta['id'] === (int) $selectedYearId ? 'selected' : '' ?>>
                <?= esc($ta['year']) ?> <?= !empty($ta['is_active']) ? '(Aktif)' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-8 text-md-end text-muted small mt-md-4">
          <i class="bi bi-info-circle me-1"></i> Pilih salah satu Jenis Bayar di bawah untuk mengatur besaran tarif per kelas dan membuat tagihan siswa.
        </div>
      </form>
    </div>
  </div>

  <!-- Statistik Ringkas -->
  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
        <div class="d-flex align-items-center">
          <div class="rounded-circle bg-primary bg-opacity-10 p-3 text-primary me-3">
            <i class="bi bi-tags fs-4"></i>
          </div>
          <div>
            <div class="text-muted small fw-semibold">Jenis Bayar Aktif</div>
            <div class="fs-4 fw-bold"><?= (int) ($stats['total_jenis'] ?? 0) ?> Item</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
        <div class="d-flex align-items-center">
          <div class="rounded-circle bg-success bg-opacity-10 p-3 text-success me-3">
            <i class="bi bi-people fs-4"></i>
          </div>
          <div>
            <div class="text-muted small fw-semibold">Siswa Bertagihan</div>
            <div class="fs-4 fw-bold"><?= (int) ($stats['total_siswa'] ?? 0) ?> Siswa</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
        <div class="d-flex align-items-center">
          <div class="rounded-circle bg-info bg-opacity-10 p-3 text-info me-3">
            <i class="bi bi-journal-check fs-4"></i>
          </div>
          <div>
            <div class="text-muted small fw-semibold">Total Nilai Tagihan Terbit</div>
            <div class="fs-4 fw-bold text-primary"><?= esc(format_rupiah($stats['total_tagihan'] ?? 0)) ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Daftar Jenis Bayar & Status Tagihan -->
  <div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
      <h5 class="fw-bold mb-0"><i class="bi bi-list-check me-2 text-primary"></i>Pilih Jenis Bayar untuk Mengatur Tagihan</h5>
    </div>
    <div class="card-body p-4">
      <?php if (empty($jenisList)): ?>
        <div class="text-center py-5">
          <div class="mb-3">
            <i class="bi bi-clipboard-x text-muted" style="font-size: 3.5rem;"></i>
          </div>
          <h5 class="fw-bold text-dark">Belum Ada Jenis Bayar untuk Tahun Ajaran Ini</h5>
          <p class="text-muted mb-4" style="max-width: 500px; margin: 0 auto;">
            Sebelum membuat tagihan siswa, pastikan Anda telah mendefinisikan Pos Bayar (misal: SPP, Uang Gedung) dan Jenis Bayar terlebih dahulu.
          </p>
          <a href="<?= base_url('admin/finance/jenis-bayar') ?>" class="btn btn-primary rounded-pill px-4">
            <i class="bi bi-plus-circle me-1"></i> Buat Jenis Bayar Sekarang
          </a>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead class="table-light">
              <tr>
                <th width="50">#</th>
                <th>Pos Bayar</th>
                <th>Nama Jenis Bayar</th>
                <th>Tipe Pembayaran</th>
                <th>Tarif Standar</th>
                <th>Status Penerbitan Tagihan</th>
                <th width="240" class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($jenisList as $i => $row): ?>
                <tr>
                  <td><?= $i + 1 ?></td>
                  <td>
                    <span class="badge bg-light text-dark border"><?= esc($row['nama_pos'] ?? '-') ?></span>
                  </td>
                  <td class="fw-semibold">
                    <?= esc($row['nama_jenis_bayar']) ?>
                    <?php if ((int) $row['wajib'] === 1): ?>
                      <span class="badge bg-info-subtle text-info ms-1">Wajib</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($row['tipe'] === 'bulanan'): ?>
                      <span class="badge bg-success-subtle text-success border border-success-subtle">
                        <i class="bi bi-calendar3 me-1"></i> Bulanan (12 Bulan)
                      </span>
                    <?php else: ?>
                      <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                        <i class="bi bi-pie-chart me-1"></i> Bebas / Cicilan
                      </span>
                    <?php endif; ?>
                  </td>
                  <td class="fw-bold"><?= esc(format_rupiah($row['tarif_default'])) ?></td>
                  <td>
                    <?php if ((int) ($row['count_siswa'] ?? 0) > 0): ?>
                      <span class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2">
                        <i class="bi bi-check-circle me-1"></i> <?= (int) $row['count_siswa'] ?> Siswa Bertagihan
                      </span>
                      <small class="text-muted d-block mt-1">
                        Total: <?= esc(format_rupiah($row['total_nominal'] ?? 0)) ?>
                      </small>
                    <?php else: ?>
                      <span class="badge bg-warning-subtle text-warning border border-warning-subtle py-1 px-2">
                        <i class="bi bi-exclamation-circle me-1"></i> Belum ada tagihan
                      </span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end">
                    <a href="<?= base_url('admin/finance/tagihan/seting/' . (int) $row['id']) ?>" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">
                      <i class="bi bi-sliders me-1"></i> Atur Tarif &amp; Tagihan
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
