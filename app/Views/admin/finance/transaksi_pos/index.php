<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid px-4 pb-5">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
      <h2 class="mt-4 fw-bold mb-1"><i class="bi bi-currency-exchange text-primary me-2"></i>Transaksi Pos Bayar</h2>
      <p class="text-muted mb-0">Kelola arus kas masuk dan pengeluaran per Pos Bayar serta sinkronkan penerimaan loket kasir ke buku kas pos.</p>
    </div>
  </div>

  <?php if (session()->getFlashdata('success') || session()->getFlashdata('message') || session()->getFlashdata('msg')): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3">
      <i class="bi bi-check-circle-fill me-2"></i><?= esc(session()->getFlashdata('success') ?: (session()->getFlashdata('message') ?: session()->getFlashdata('msg'))) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3">
      <i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc(session()->getFlashdata('error')) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <?php if (empty($posList)): ?>
    <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
      <i class="bi bi-wallet-x fs-1 text-secondary mb-2"></i>
      <h5 class="fw-bold">Belum Ada Pos Bayar Aktif</h5>
      <p class="mb-0">Tambahkan Pos Bayar terlebih dahulu di menu Master Pos Pembayaran.</p>
    </div>
  <?php else: ?>
    <?php foreach ($posList as $pos): ?>
      <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-0 pt-4 px-4 pb-3 d-flex justify-content-between flex-column flex-md-row align-items-start align-items-md-center gap-2">
          <div class="d-flex align-items-center gap-2">
            <span class="fs-5 fw-bold text-dark"><?= esc($pos['nama']) ?></span>
            <?php if (!empty($pos['keterangan'])): ?>
              <span class="badge bg-light text-muted border"><?= esc($pos['keterangan']) ?></span>
            <?php endif ?>
          </div>

          <?php if (!empty($pos['canManage'])): ?>
            <form method="post" action="<?= base_url('admin/finance/transaksi-pos/sinkron/' . (int) $pos['id']) ?>" class="mt-2 mt-md-0" onsubmit="return confirm('Bukukan dan sinkronkan penerimaan kas siswa ke Pos <?= esc($pos['nama']) ?>?')">
              <?= csrf_field() ?>
              <button type="submit" class="btn btn-sm <?= ($pos['unsynced'] > 0) ? 'btn-success fw-bold' : 'btn-outline-secondary' ?> rounded-pill px-3 shadow-sm">
                <i class="bi bi-arrow-repeat me-1"></i> Sinkron Pemasukan
                <?php if ($pos['unsynced'] > 0): ?>
                  <span class="badge bg-light text-dark ms-1">
                    Rp <?= number_format($pos['unsynced'], 0, ',', '.') ?>
                  </span>
                <?php else: ?>
                  <span class="badge bg-success-subtle text-success ms-1">
                    <i class="bi bi-check-circle me-1"></i>Sudah Sinkron
                  </span>
                <?php endif ?>
              </button>
            </form>
          <?php endif ?>
        </div>

        <div class="card-body px-4 pb-4 pt-0">
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <a href="<?= base_url('admin/finance/transaksi-pos/detail/' . (int) $pos['id']) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
              <i class="bi bi-file-text me-1"></i> Lihat Riwayat / Buku Kas
            </a>
          </div>

          <div class="table-responsive">
            <table class="table w-auto mb-3 align-middle border rounded-3">
              <thead class="table-light text-center small">
                <tr>
                  <th class="px-4 py-2">Total Masuk</th>
                  <th class="px-4 py-2">Total Keluar</th>
                  <th class="px-4 py-2">Saldo Akhir</th>
                </tr>
              </thead>
              <tbody>
                <tr class="text-center">
                  <td class="text-success fw-bold px-4 py-2">Rp <?= number_format($pos['masuk'], 0, ',', '.') ?></td>
                  <td class="text-danger fw-bold px-4 py-2">Rp <?= number_format($pos['keluar'], 0, ',', '.') ?></td>
                  <td class="text-primary fw-bold px-4 py-2 fs-6">Rp <?= number_format($pos['saldo'], 0, ',', '.') ?></td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Formulir Pencatatan Pemasukan Manual (Khusus Pos Bulanan) -->
          <?php if (!empty($pos['canManage']) && !empty($pos['isBulanan'])): ?>
            <div class="p-3 bg-success bg-opacity-10 border border-success border-opacity-25 rounded-3 mb-3">
              <span class="small fw-bold text-success d-block mb-2"><i class="bi bi-plus-circle me-1"></i> Catat Pemasukan Kas Manual:</span>
              <form method="post" action="<?= base_url('admin/finance/transaksi-pos/masuk') ?>" class="row g-2 align-items-end">
                <?= csrf_field() ?>
                <input type="hidden" name="pos_bayar_id" value="<?= (int) $pos['id'] ?>">
                <div class="col-12 col-md-3">
                  <label class="form-label small text-muted mb-1">Tanggal</label>
                  <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-12 col-md-3">
                  <label class="form-label small text-muted mb-1">Jumlah Pemasukan (Rp)</label>
                  <input type="text" name="jumlah" class="form-control form-control-sm input-angka fw-semibold" placeholder="Contoh: 500.000" required>
                </div>
                <div class="col-12 col-md-4">
                  <label class="form-label small text-muted mb-1">Keterangan Sumber Dana</label>
                  <input type="text" name="keterangan" class="form-control form-control-sm" placeholder="Contoh: Bantuan operasional / donasi" required>
                </div>
                <div class="col-12 col-md-2">
                  <button type="submit" class="btn btn-success btn-sm w-100 fw-bold rounded-pill">
                    <i class="bi bi-plus-circle me-1"></i> Catat Pemasukan
                  </button>
                </div>
              </form>
            </div>
          <?php endif ?>

          <!-- Formulir Pencatatan Pengeluaran Kas Operasional -->
          <?php if (!empty($pos['canManage'])): ?>
            <div class="p-3 bg-danger bg-opacity-10 border border-danger border-opacity-25 rounded-3">
              <span class="small fw-bold text-danger d-block mb-2"><i class="bi bi-dash-circle me-1"></i> Catat Pengeluaran Kas Operasional:</span>
              <form method="post" action="<?= base_url('admin/finance/transaksi-pos/keluar') ?>" class="row g-2 align-items-end">
                <?= csrf_field() ?>
                <input type="hidden" name="pos_bayar_id" value="<?= (int) $pos['id'] ?>">
                <div class="col-12 col-md-3">
                  <label class="form-label small text-muted mb-1">Tanggal</label>
                  <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-12 col-md-3">
                  <label class="form-label small text-muted mb-1">Jumlah Pengeluaran (Rp)</label>
                  <input type="text" name="jumlah" class="form-control form-control-sm input-angka fw-semibold" placeholder="Contoh: 150.000" required>
                </div>
                <div class="col-12 col-md-4">
                  <label class="form-label small text-muted mb-1">Keperluan / Keterangan</label>
                  <input type="text" name="keterangan" class="form-control form-control-sm" placeholder="Contoh: Pembelian ATK / konsumsi rapat" required>
                </div>
                <div class="col-12 col-md-2">
                  <button type="submit" class="btn btn-danger btn-sm w-100 fw-bold rounded-pill">
                    <i class="bi bi-dash-circle me-1"></i> Catat Pengeluaran
                  </button>
                </div>
              </form>
            </div>
          <?php endif ?>

        </div>
      </div>
    <?php endforeach ?>
  <?php endif ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.input-angka').forEach(input => {
    input.addEventListener('input', () => {
      const raw = input.value.replace(/\D/g, '');
      input.dataset.raw = raw;
      input.value = raw ? new Intl.NumberFormat('id-ID').format(raw) : '';
    });
  });

  document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', () => {
      form.querySelectorAll('.input-angka').forEach(input => {
        if (input.dataset.raw) input.value = input.dataset.raw;
      });
    });
  });
});
</script>

<?= $this->endSection() ?>
