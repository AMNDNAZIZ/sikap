<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>
<?= esc($title ?? 'Riwayat Pembayaran Kasbon') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
  $bayar        = $bayar ?? ($bayarList ?? []);
  $canEdit      = $canEdit ?? false;
  $sisa         = max(0.0, (float) $kasbon['jumlah'] - (float) $kasbon['dibayar']);
  $isLunas      = ($kasbon['status'] === 'lunas' || $sisa <= 0);
  $flashSuccess = session()->getFlashdata('success') ?? session()->getFlashdata('message') ?? session()->getFlashdata('msg');
  $flashError   = session()->getFlashdata('error');
?>
<div class="container-fluid px-0">
  <div class="row align-items-center mb-3 g-2">
    <div class="col">
      <h4 class="mb-0 fw-bold">Riwayat Pembayaran Kasbon: <span class="text-primary"><?= esc($kasbon['nama']) ?></span></h4>
      <div class="text-muted small">Rincian pinjaman dan histori penyetoran angsuran cicilan.</div>
    </div>
    <div class="col-auto">
      <a href="<?= site_url('admin/finance/kasbon') ?>" class="btn btn-secondary btn-sm">
        ← Kembali
      </a>
    </div>
  </div>

  <?php if ($flashSuccess): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <i class="bi bi-check-circle-fill me-1"></i> <?= esc($flashSuccess) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <?php if ($flashError): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= esc($flashError) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <!-- Ringkasan Kasbon & Form Tambah Angsuran -->
  <div class="row g-3 mb-4">
    <div class="col-12 col-md-6">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-header bg-white py-2 fw-semibold">Rincian Kasbon</div>
        <div class="card-body">
          <table class="table table-borderless table-sm mb-0">
            <tr>
              <th width="160">Nama</th>
              <td>: <strong><?= esc($kasbon['nama']) ?></strong></td>
            </tr>
            <tr>
              <th>Tanggal Pinjam</th>
              <td>: <?= date('d-m-Y', strtotime($kasbon['tanggal'])) ?></td>
            </tr>
            <tr>
              <th>Nominal Pinjaman</th>
              <td>: <?= format_rupiah($kasbon['jumlah']) ?></td>
            </tr>
            <tr>
              <th>Total Dibayar</th>
              <td class="text-success fw-semibold">: <?= format_rupiah($kasbon['dibayar']) ?></td>
            </tr>
            <tr>
              <th>Sisa Pinjaman</th>
              <td class="<?= $sisa > 0 ? 'text-danger' : 'text-success' ?> fw-bold">: <?= format_rupiah($sisa) ?></td>
            </tr>
            <tr>
              <th>Status</th>
              <td>:
                <span class="badge <?= $isLunas ? 'bg-success' : 'bg-danger' ?>">
                  <?= ucfirst($isLunas ? 'lunas' : 'belum') ?>
                </span>
              </td>
            </tr>
          </table>
        </div>
      </div>
    </div>

    <div class="col-12 col-md-6">
      <?php if (!$isLunas && $canEdit): ?>
        <div class="card border-0 shadow-sm h-100 border-top border-success border-3">
          <div class="card-header bg-white py-2 fw-semibold text-success">
            <i class="bi bi-cash-coin me-1"></i> Tambah Angsuran
          </div>
          <div class="card-body">
            <form method="post" action="<?= site_url('admin/finance/kasbon/bayar') ?>" class="form-angsuran-kasbon">
              <?= csrf_field() ?>
              <input type="hidden" name="kasbon_id" value="<?= (int) $kasbon['id'] ?>">

              <div class="mb-2">
                <label class="form-label small fw-semibold mb-1">Tanggal</label>
                <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= esc(old('tanggal', date('Y-m-d'))) ?>" required>
              </div>

              <div class="mb-2">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <label class="form-label small fw-semibold mb-0">Jumlah</label>
                  <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="btnLunasiSisaKasbon"
                    data-sisa="<?= (int) round($sisa) ?>">
                    Isi Lunas (<?= format_rupiah($sisa) ?>)
                  </button>
                </div>
                <input type="text" name="jumlah" id="inputJumlahAngsuran" class="form-control form-control-sm input-angka"
                  value="<?= esc(old('jumlah', '')) ?>" placeholder="Masukkan nominal angsuran..." inputmode="numeric" required>
                <small class="text-muted">Maksimal sisa pinjaman: <?= format_rupiah($sisa) ?></small>
              </div>

              <div class="mb-3">
                <label class="form-label small fw-semibold mb-1">Keterangan</label>
                <input type="text" name="keterangan" class="form-control form-control-sm"
                  value="<?= esc(old('keterangan', '')) ?>" placeholder="Opsional">
              </div>

              <button type="submit" class="btn btn-success btn-sm w-100 fw-semibold">
                <i class="bi bi-check-circle me-1"></i> Bayar
              </button>
            </form>
          </div>
        </div>
      <?php elseif ($isLunas): ?>
        <div class="card border-0 shadow-sm h-100 bg-success bg-opacity-10 d-flex align-items-center justify-content-center p-4 text-center">
          <i class="bi bi-check-circle-fill fs-1 text-success mb-2"></i>
          <h5 class="fw-bold text-success">Pinjaman Telah Lunas</h5>
          <p class="text-muted small mb-0">Seluruh kewajiban pinjaman atas nama ini telah diselesaikan.</p>
        </div>
      <?php else: ?>
        <div class="card border-0 shadow-sm h-100 bg-light d-flex align-items-center justify-content-center p-4 text-center">
          <i class="bi bi-eye-fill fs-1 text-secondary mb-2"></i>
          <h6 class="fw-bold text-secondary">Mode Pantau (Read-Only)</h6>
          <p class="text-muted small mb-0">Anda hanya dapat memantau rincian dan mencetak kuitansi angsuran.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Riwayat Pembayaran Angsuran -->
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-2 fw-semibold">Riwayat Pembayaran</div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-bordered table-hover table-sm mb-0 align-middle">
          <thead class="table-light small">
            <tr>
              <th class="text-center" width="50">#</th>
              <th>Tanggal</th>
              <th class="text-end">Jumlah</th>
              <th>Keterangan</th>
              <th class="text-center" width="160">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($bayar)): ?>
              <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada pembayaran</td></tr>
            <?php else: ?>
              <?php $totalRiwayat = 0.0; ?>
              <?php foreach ($bayar as $i => $b): ?>
                <?php $totalRiwayat += (float) $b['jumlah']; ?>
                <tr>
                  <td class="text-center"><?= $i + 1 ?></td>
                  <td><?= date('d-m-Y', strtotime($b['tanggal'])) ?></td>
                  <td class="text-end fw-semibold text-success"><?= format_rupiah($b['jumlah']) ?></td>
                  <td><?= esc($b['keterangan'] ?: '-') ?></td>
                  <td class="text-center">
                    <div class="d-inline-flex gap-1">
                      <a href="<?= site_url('admin/finance/kasbon/cetak/' . $b['id']) ?>" target="_blank" class="btn btn-sm btn-secondary py-0 px-2" title="Cetak Kuitansi">
                        <i class="bi bi-printer"></i> Cetak
                      </a>
                      <?php if ($canEdit): ?>
                        <form method="post" action="<?= site_url('admin/finance/kasbon/hapus-angsuran/' . $b['id']) ?>" class="d-inline mb-0"
                          onsubmit="return confirm('Yakin hapus angsuran ini?')">
                          <?= csrf_field() ?>
                          <button type="submit" class="btn btn-sm btn-danger py-0 px-2" title="Hapus Angsuran">Hapus</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
          <?php if (!empty($bayar)): ?>
            <tfoot class="table-light fw-bold">
              <tr>
                <td colspan="2" class="text-end">Total Angsuran Masuk:</td>
                <td class="text-end text-success"><?= format_rupiah($totalRiwayat) ?></td>
                <td colspan="2"></td>
              </tr>
            </tfoot>
          <?php endif; ?>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
document.querySelectorAll('.input-angka').forEach(function (el) {
  el.addEventListener('input', function () {
    const raw = el.value.replace(/\D/g, '');
    el.dataset.raw = raw;
    el.value = raw ? Number(raw).toLocaleString('id-ID') : '';
  });
});

const btnLunasi = document.getElementById('btnLunasiSisaKasbon');
if (btnLunasi) {
  btnLunasi.addEventListener('click', function () {
    const input = document.getElementById('inputJumlahAngsuran');
    const sisa = btnLunasi.dataset.sisa || '';
    if (input && sisa) {
      input.dataset.raw = sisa;
      input.value = Number(sisa).toLocaleString('id-ID');
    }
  });
}

document.querySelectorAll('.form-angsuran-kasbon').forEach(function (form) {
  form.addEventListener('submit', function () {
    const input = form.querySelector('input[name="jumlah"]');
    if (input) {
      input.value = input.dataset.raw || input.value.replace(/\D/g, '');
    }
  });
});
</script>
<?= $this->endSection() ?>
