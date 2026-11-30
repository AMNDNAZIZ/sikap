<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>
Riwayat Pembayaran Kasbon
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-fluid px-0">
  <div class="row align-items-center mb-3">
    <div class="col">
      <h4 class="mb-0 fw-bold">Riwayat Pembayaran Kasbon: <span class="text-primary"><?= esc($kasbon['nama']) ?></span></h4>
      <div class="text-muted small">Rincian pinjaman dan histori penyetoran angsuran cicilan.</div>
    </div>
    <div class="col-auto">
      <a href="<?= site_url('admin/finance/kasbon') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Kembali ke Daftar Kasbon
      </a>
    </div>
  </div>

  <?php if (session()->getFlashdata('message')): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <?= session()->getFlashdata('message') ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <?= session()->getFlashdata('error') ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <!-- Ringkasan Kasbon Card -->
  <div class="row g-3 mb-4">
    <div class="col-md-7">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-header bg-white py-2 fw-semibold">Informasi Peminjam</div>
        <div class="card-body">
          <table class="table table-borderless table-sm mb-0">
            <tr>
              <th width="180">Nama Pegawai / Guru</th>
              <td>: <strong><?= esc($kasbon['nama']) ?></strong></td>
            </tr>
            <tr>
              <th>Tanggal Pinjam</th>
              <td>: <?= date('d/m/Y', strtotime($kasbon['tanggal'])) ?></td>
            </tr>
            <tr>
              <th>Nominal Pinjaman</th>
              <td>: <?= format_rupiah($kasbon['jumlah']) ?></td>
            </tr>
            <tr>
              <th>Total Angsuran Masuk</th>
              <td class="text-success">: <?= format_rupiah($kasbon['dibayar']) ?></td>
            </tr>
            <tr>
              <th>Sisa Pinjaman</th>
              <td class="text-danger fw-bold">: <?= format_rupiah($kasbon['jumlah'] - $kasbon['dibayar']) ?></td>
            </tr>
            <tr>
              <th>Status</th>
              <td>: 
                <span class="badge <?= $kasbon['status'] === 'lunas' ? 'bg-success' : 'bg-warning text-dark' ?>">
                  <?= ucfirst($kasbon['status']) ?>
                </span>
              </td>
            </tr>
          </table>
        </div>
      </div>
    </div>

    <!-- Form Setor Angsuran (Jika Belum Lunas) -->
    <div class="col-md-5">
      <?php if ($kasbon['status'] !== 'lunas'): ?>
        <div class="card border-0 shadow-sm h-100 border-top border-primary border-3">
          <div class="card-header bg-white py-2 fw-semibold text-primary">
            <i class="bi bi-cash-coin me-1"></i> Setor Angsuran Kasbon
          </div>
          <div class="card-body">
            <form method="post" action="<?= site_url('admin/finance/kasbon/bayar') ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="kasbon_id" value="<?= $kasbon['id'] ?>">

              <div class="mb-2">
                <label class="form-label small fw-semibold">Tanggal Setor</label>
                <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
              </div>

              <div class="mb-2">
                <label class="form-label small fw-semibold">Jumlah Angsuran (Rp)</label>
                <input type="number" name="jumlah" class="form-control form-control-sm" min="1000" max="<?= ($kasbon['jumlah'] - $kasbon['dibayar']) ?>" placeholder="Contoh: 100000" required>
                <small class="text-muted">Maksimal: <?= format_rupiah($kasbon['jumlah'] - $kasbon['dibayar']) ?></small>
              </div>

              <div class="mb-3">
                <label class="form-label small fw-semibold">Keterangan / Catatan</label>
                <input type="text" name="keterangan" class="form-control form-control-sm" placeholder="Contoh: Potong gaji bulan November">
              </div>

              <button type="submit" class="btn btn-primary btn-sm w-100">
                <i class="bi bi-check-circle"></i> Simpan Pembayaran Angsuran
              </button>
            </form>
          </div>
        </div>
      <?php else: ?>
        <div class="card border-0 shadow-sm h-100 bg-success bg-opacity-10 d-flex align-items-center justify-content-center p-4 text-center">
          <i class="bi bi-check-circle-fill fs-1 text-success mb-2"></i>
          <h5 class="fw-bold text-success">Pinjaman Telah Lunas</h5>
          <p class="text-muted small mb-0">Seluruh kewajiban pinjaman atas nama ini telah diselesaikan.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Riwayat Pembayaran Angsuran -->
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-2 fw-semibold">Riwayat Pembayaran Angsuran</div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover table-striped mb-0 align-middle">
          <thead class="table-light small">
            <tr>
              <th class="text-center" width="50">#</th>
              <th>Tanggal Setor</th>
              <th class="text-end">Jumlah Angsuran</th>
              <th>Keterangan</th>
              <th class="text-center" width="160">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($bayar)): ?>
              <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada riwayat pembayaran angsuran untuk pinjaman ini.</td></tr>
            <?php else: ?>
              <?php foreach ($bayar as $i => $b): ?>
                <tr>
                  <td class="text-center"><?= $i + 1 ?></td>
                  <td><?= date('d/m/Y', strtotime($b['tanggal'])) ?></td>
                  <td class="text-end fw-semibold text-success"><?= format_rupiah($b['jumlah']) ?></td>
                  <td><?= esc($b['keterangan'] ?? '-') ?></td>
                  <td class="text-center">
                    <a href="<?= site_url('admin/finance/kasbon/cetak/' . $b['id']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2" title="Cetak Kuitansi">
                      <i class="bi bi-printer"></i> Cetak
                    </a>
                    <form method="post" action="<?= site_url('admin/finance/kasbon/hapus-angsuran/' . $b['id']) ?>" style="display:inline;" onsubmit="return confirm('Batalkan pembayaran angsuran ini?')">
                      <?= csrf_field() ?>
                      <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Hapus Angsuran">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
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
