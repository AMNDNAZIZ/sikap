<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>
<?= esc($title ?? 'Data Kasbon Pegawai') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
  $canEdit = $canEdit ?? false;
  $kasbon  = $kasbon ?? ($list ?? []);
  $flashSuccess = session()->getFlashdata('success') ?? session()->getFlashdata('message') ?? session()->getFlashdata('msg');
  $flashError   = session()->getFlashdata('error');
?>
<div class="container-fluid px-0">
  <div class="row align-items-center mb-3 g-2">
    <div class="col">
      <h4 class="mb-0 fw-bold"><i class="bi bi-journal-text text-primary me-2"></i><?= esc($title ?? 'Data Kasbon') ?></h4>
      <div class="text-muted small">Pencatatan pinjaman, angsuran cicilan, dan sisa utang pegawai/guru.</div>
    </div>
    <div class="col-auto">
      <a href="<?= site_url('admin/finance/kasbon/laporan') ?>" class="btn btn-outline-info btn-sm">
        <i class="bi bi-file-earmark-bar-graph me-1"></i> Laporan Kasbon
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

  <!-- Pencarian & Total Sisa Pinjaman -->
  <div class="row g-3 mb-3">
    <div class="col-12 col-md-6">
      <div class="card border-0 shadow-sm bg-info bg-opacity-10 h-100">
        <div class="card-body py-3 d-flex align-items-center justify-content-between">
          <div>
            <div class="text-muted small fw-semibold">Total Sisa Pinjaman Seluruh Kasbon</div>
            <div class="fs-4 fw-bold text-danger"><?= format_rupiah($totalTunggakan ?? 0) ?></div>
          </div>
          <i class="bi bi-wallet2 fs-1 text-info opacity-75"></i>
        </div>
      </div>
    </div>

    <div class="col-12 col-md-6">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body d-flex align-items-center">
          <form method="get" action="<?= site_url('admin/finance/kasbon') ?>" class="w-100 row g-2 align-items-center">
            <div class="col-12 col-sm-6">
              <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari nama..." value="<?= esc($q ?? '') ?>">
            </div>
            <div class="col-7 col-sm-3">
              <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <option value="belum" <?= (($status ?? '') === 'belum') ? 'selected' : '' ?>>Belum Lunas</option>
                <option value="lunas" <?= (($status ?? '') === 'lunas') ? 'selected' : '' ?>>Lunas</option>
              </select>
            </div>
            <div class="col-5 col-sm-3 d-flex gap-1">
              <button class="btn btn-secondary btn-sm flex-fill" type="submit">Filter</button>
              <?php if (!empty($q) || !empty($status)): ?>
                <a href="<?= site_url('admin/finance/kasbon') ?>" class="btn btn-light btn-sm border" title="Reset">✕</a>
              <?php endif; ?>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Form Inline Tambah Kasbon (Sesuai Bayaran) -->
  <?php if ($canEdit): ?>
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-header bg-white py-2 fw-semibold">
        <i class="bi bi-plus-circle text-primary me-1"></i> Tambah Kasbon Baru
      </div>
      <div class="card-body py-3">
        <form method="post" action="<?= site_url('admin/finance/kasbon/save') ?>" class="row g-2 align-items-end form-kasbon-input">
          <?= csrf_field() ?>
          <div class="col-12 col-md-3">
            <label class="form-label small fw-semibold mb-1">Tanggal</label>
            <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= esc(old('tanggal', date('Y-m-d'))) ?>" required>
          </div>
          <div class="col-12 col-md-4">
            <label class="form-label small fw-semibold mb-1">Nama Peminjam</label>
            <input type="text" name="nama" class="form-control form-control-sm" list="listPegawaiKasbon"
              value="<?= esc(old('nama', '')) ?>" placeholder="Ketik atau pilih nama pegawai/guru" required autocomplete="off">
            <datalist id="listPegawaiKasbon">
              <?php if (!empty($teacherList)): ?>
                <?php foreach ($teacherList as $t): ?>
                  <option value="<?= esc($t['name'] ?? '') ?>">
                <?php endforeach; ?>
              <?php endif; ?>
            </datalist>
          </div>
          <div class="col-12 col-md-3">
            <label class="form-label small fw-semibold mb-1">Nominal (Rp)</label>
            <input type="text" name="jumlah" class="form-control form-control-sm input-angka"
              value="<?= esc(old('jumlah', '')) ?>" placeholder="Contoh: 500.000" inputmode="numeric" required>
          </div>
          <div class="col-12 col-md-2">
            <button type="submit" class="btn btn-primary btn-sm w-100">
              <i class="bi bi-plus-lg me-1"></i> Tambah Kasbon
            </button>
          </div>
        </form>
      </div>
    </div>
  <?php endif; ?>

  <!-- Tabel Kasbon -->
  <div class="card border-0 shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-bordered table-hover table-sm mb-0 align-middle">
          <thead class="table-light small">
            <tr>
              <th class="text-center" width="50">No</th>
              <th>Tanggal</th>
              <th>Nama</th>
              <th class="text-end">Jumlah</th>
              <th class="text-end">Dibayar</th>
              <th class="text-end">Sisa</th>
              <th class="text-center">Status</th>
              <th class="text-center" width="170">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($kasbon)): ?>
              <tr><td colspan="8" class="text-center py-4 text-muted">Belum ada data kasbon.</td></tr>
            <?php else: ?>
              <?php
                $noOffset = (max(1, (int) ($currentPage ?? 1)) - 1) * max(1, (int) ($perPage ?? 20));
              ?>
              <?php foreach ($kasbon as $i => $k): ?>
                <?php
                  $sisa    = max(0.0, (float) $k['jumlah'] - (float) $k['dibayar']);
                  $isLunas = ($k['status'] === 'lunas');
                ?>
                <tr>
                  <td class="text-center"><?= $noOffset + $i + 1 ?></td>
                  <td><?= date('d-m-Y', strtotime($k['tanggal'])) ?></td>
                  <td class="fw-semibold"><?= esc($k['nama']) ?></td>
                  <td class="text-end"><?= format_rupiah($k['jumlah']) ?></td>
                  <td class="text-end text-success"><?= format_rupiah($k['dibayar']) ?></td>
                  <td class="text-end fw-bold <?= $sisa > 0 ? 'text-danger' : 'text-muted' ?>"><?= format_rupiah($sisa) ?></td>
                  <td class="text-center">
                    <span class="badge <?= $isLunas ? 'bg-success' : 'bg-danger' ?>">
                      <?= ucfirst($k['status']) ?>
                    </span>
                  </td>
                  <td class="text-center">
                    <?php if ($canEdit): ?>
                      <?php if (!$isLunas): ?>
                        <a href="<?= site_url('admin/finance/kasbon/riwayat/' . $k['id']) ?>" class="btn btn-sm btn-warning">
                          Bayar
                        </a>
                      <?php else: ?>
                        <a href="<?= site_url('admin/finance/kasbon/riwayat/' . $k['id']) ?>" class="btn btn-sm btn-info text-white">
                          Rincian
                        </a>
                        <form method="post" action="<?= site_url('admin/finance/kasbon/delete/' . $k['id']) ?>" style="display:inline"
                          onsubmit="return confirm('Hapus kasbon?')">
                          <?= csrf_field() ?>
                          <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                        </form>
                      <?php endif; ?>
                    <?php else: ?>
                      <a href="<?= site_url('admin/finance/kasbon/riwayat/' . $k['id']) ?>" class="btn btn-sm btn-outline-info">
                        Rincian
                      </a>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php if (!empty($kasbon)): ?>
      <?php
        $currPage  = max(1, (int) ($currentPage ?? 1));
        $limitPage = max(1, (int) ($perPage ?? 20));
        $totalData = (int) ($totalRows ?? count($kasbon));
        $fromRow   = (($currPage - 1) * $limitPage) + 1;
        $toRow     = min($totalData, $fromRow + count($kasbon) - 1);
      ?>
      <div class="card-footer bg-white border-top py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="small text-muted">
          Menampilkan <strong><?= $fromRow ?>–<?= $toRow ?></strong> dari <strong><?= $totalData ?></strong> data kasbon (<?= $limitPage ?> per halaman)
        </div>
        <?php if (isset($pager) && $pager->getPageCount('default') > 1): ?>
          <div class="ms-auto">
            <?= $pager->links('default', 'bootstrap') ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
document.querySelectorAll('.input-angka').forEach(function (input) {
  input.addEventListener('input', function () {
    const raw = input.value.replace(/\D/g, '');
    input.dataset.raw = raw;
    input.value = raw ? Number(raw).toLocaleString('id-ID') : '';
  });
});

document.querySelectorAll('.form-kasbon-input').forEach(function (form) {
  form.addEventListener('submit', function () {
    const numInput = form.querySelector('.input-angka');
    if (numInput) {
      const raw = numInput.dataset.raw || numInput.value.replace(/\D/g, '');
      numInput.value = raw;
    }
  });
});
</script>

<?= $this->endSection() ?>
