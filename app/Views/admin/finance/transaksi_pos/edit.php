<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>
Edit Transaksi Kas: <?= esc($pos['nama_pos']) ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-fluid px-4 pb-5">
  <div class="row align-items-center mb-4">
    <div class="col">
      <h4 class="mb-0 fw-bold">Edit Transaksi Kas: <span class="text-primary"><?= esc($pos['nama_pos']) ?></span></h4>
      <div class="text-muted small">Perbarui data pencatatan transaksi manual kas pos pembayaran ini.</div>
    </div>
    <div class="col-auto">
      <a href="<?= base_url("admin/finance/transaksi-pos/detail/{$pos['id']}") ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Riwayat
      </a>
    </div>
  </div>

  <?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3">
      <i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc(session()->getFlashdata('error')) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <div class="card border-0 shadow-sm rounded-4 col-12 col-md-8 col-lg-6">
    <div class="card-body p-4">
      <form method="post" action="<?= base_url("admin/finance/transaksi-pos/update/{$transaksi['id']}") ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="pos_bayar_id" value="<?= (int) $transaksi['pos_bayar_id'] ?>">

        <div class="mb-3">
          <label class="form-label small fw-semibold text-muted">Jenis Transaksi</label>
          <div>
            <?php if ($transaksi['tipe'] === 'masuk'): ?>
              <span class="badge bg-success bg-opacity-10 text-success fs-6 px-3 py-2"><i class="bi bi-arrow-down-left-circle me-1"></i> Pemasukan Kas</span>
            <?php else: ?>
              <span class="badge bg-danger bg-opacity-10 text-danger fs-6 px-3 py-2"><i class="bi bi-arrow-up-right-circle me-1"></i> Pengeluaran Kas</span>
            <?php endif; ?>
          </div>
        </div>

        <div class="mb-3">
          <label for="tanggal" class="form-label small fw-semibold">Tanggal Transaksi <span class="text-danger">*</span></label>
          <input type="date" name="tanggal" id="tanggal" value="<?= esc($transaksi['tanggal']) ?>" class="form-control" required>
        </div>

        <div class="mb-3">
          <label for="jumlah" class="form-label small fw-semibold">Nominal (Rp) <span class="text-danger">*</span></label>
          <input type="text" name="jumlah" id="jumlah" value="<?= number_format((float) $transaksi['jumlah'], 0, ',', '.') ?>" class="form-control input-angka fw-semibold" required>
        </div>

        <div class="mb-4">
          <label for="keterangan" class="form-label small fw-semibold">Keterangan / Uraian <span class="text-danger">*</span></label>
          <textarea name="keterangan" id="keterangan" class="form-control" rows="3" placeholder="Uraian peruntukan kas..." required><?= esc($transaksi['keterangan']) ?></textarea>
        </div>

        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-primary px-4">
            <i class="bi bi-check-circle me-1"></i> Simpan Perubahan
          </button>
          <a href="<?= base_url("admin/finance/transaksi-pos/detail/{$pos['id']}") ?>" class="btn btn-light border px-4">
            Batal
          </a>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.input-angka').forEach(input => {
    input.addEventListener('input', function () {
      const raw = this.value.replace(/\D/g, '');
      this.dataset.raw = raw;
      this.value = new Intl.NumberFormat('id-ID').format(raw);
    });
  });

  document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function () {
      form.querySelectorAll('.input-angka').forEach(input => {
        if (input.dataset.raw) input.value = input.dataset.raw;
      });
    });
  });
});
</script>
<?= $this->endSection() ?>
