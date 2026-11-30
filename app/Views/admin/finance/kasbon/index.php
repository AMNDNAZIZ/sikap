<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>
Manajemen Kasbon & Pinjaman Pegawai
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php 
  $canEdit = $canEdit ?? true; 
  $kasbon  = $kasbon ?? ($list ?? []);
?>
<div class="container-fluid px-0">
  <div class="row align-items-center mb-3">
    <div class="col">
      <h4 class="mb-0 fw-bold"><?= esc($title) ?></h4>
      <div class="text-muted small">Pencatatan pinjaman, angsuran cicilan, dan sisa utang piutang pegawai.</div>
    </div>
    <div class="col-auto d-flex gap-2">
      <a href="<?= site_url('admin/finance/kasbon/laporan') ?>" class="btn btn-outline-info btn-sm">
        <i class="bi bi-file-earmark-bar-graph"></i> Laporan Kasbon
      </a>
      <?php if ($canEdit): ?>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahKasbon">
          <i class="bi bi-plus-circle"></i> Tambah Pinjaman Baru
        </button>
      <?php endif; ?>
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

  <!-- Banner Total Tunggakan & Pencarian -->
  <div class="row g-3 mb-3">
    <div class="col-md-6">
      <div class="card border-0 shadow-sm bg-warning bg-opacity-10 text-dark">
        <div class="card-body py-3 d-flex align-items-center justify-content-between">
          <div>
            <div class="text-muted small">Total Sisa Pinjaman Belum Lunas</div>
            <div class="fs-4 fw-bold text-danger"><?= format_rupiah($totalTunggakan ?? 0) ?></div>
          </div>
          <i class="bi bi-wallet2 fs-1 text-warning opacity-75"></i>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body d-flex align-items-center">
          <form method="get" class="w-100 d-flex gap-2">
            <input type="text" name="q" class="form-control" placeholder="Cari nama pegawai / peminjam..." value="<?= esc($q ?? '') ?>">
            <button class="btn btn-secondary px-3" type="submit"><i class="bi bi-search"></i></button>
            <?php if (!empty($q)): ?>
              <a href="<?= site_url('admin/finance/kasbon') ?>" class="btn btn-light border">Reset</a>
            <?php endif; ?>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Tabel Kasbon -->
  <div class="card border-0 shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover table-striped mb-0 align-middle">
          <thead class="table-light small">
            <tr>
              <th class="text-center" width="50">No</th>
              <th>Tanggal Pinjam</th>
              <th>Nama Pegawai / Guru</th>
              <th class="text-end">Jumlah Pinjaman</th>
              <th class="text-end">Telah Dibayar</th>
              <th class="text-end">Sisa Pinjaman</th>
              <th class="text-center">Status</th>
              <?php if ($canEdit): ?><th class="text-center" width="180">Aksi</th><?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($kasbon)): ?>
              <tr><td colspan="<?= $canEdit ? 8 : 7 ?>" class="text-center py-4 text-muted">Belum ada data pinjaman kasbon.</td></tr>
            <?php else: ?>
              <?php foreach ($kasbon as $i => $k): ?>
                <?php 
                  $sisa = $k['jumlah'] - $k['dibayar'];
                  $isLunas = $k['status'] === 'lunas';
                ?>
                <tr>
                  <td class="text-center"><?= $i + 1 ?></td>
                  <td><?= date('d/m/Y', strtotime($k['tanggal'])) ?></td>
                  <td class="fw-semibold"><?= esc($k['nama']) ?></td>
                  <td class="text-end"><?= format_rupiah($k['jumlah']) ?></td>
                  <td class="text-end text-success"><?= format_rupiah($k['dibayar']) ?></td>
                  <td class="text-end fw-bold <?= $sisa > 0 ? 'text-danger' : 'text-muted' ?>"><?= format_rupiah($sisa) ?></td>
                  <td class="text-center">
                    <span class="badge <?= $isLunas ? 'bg-success' : 'bg-warning text-dark' ?>">
                      <?= ucfirst($k['status']) ?>
                    </span>
                  </td>
                  <?php if ($canEdit): ?>
                    <td class="text-center">
                      <a href="<?= site_url('admin/finance/kasbon/riwayat/' . $k['id']) ?>" class="btn btn-sm <?= $isLunas ? 'btn-outline-info' : 'btn-warning' ?>">
                        <i class="bi <?= $isLunas ? 'bi-eye' : 'bi-credit-card' ?>"></i> <?= $isLunas ? 'Rincian' : 'Bayar Angsuran' ?>
                      </a>
                      <?php if ($isLunas): ?>
                        <form method="post" action="<?= site_url('admin/finance/kasbon/delete/' . $k['id']) ?>" style="display:inline" onsubmit="return confirm('Hapus riwayat kasbon ini beserta seluruh riwayat angsurannya?')">
                          <?= csrf_field() ?>
                          <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                      <?php endif ?>
                    </td>
                  <?php endif; ?>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal Tambah Kasbon -->
<?php if ($canEdit): ?>
<div class="modal fade" id="modalTambahKasbon" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" action="<?= site_url('admin/finance/kasbon/save') ?>">
        <?= csrf_field() ?>
        <div class="modal-header">
          <h5 class="modal-title fw-bold">Tambah Pinjaman Kasbon Pegawai</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Tanggal Pinjam</label>
            <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Nama Pegawai / Guru</label>
            <input type="text" name="nama" class="form-control" list="listGuru" placeholder="Ketik atau pilih nama..." required autocomplete="off">
            <datalist id="listGuru">
              <?php if (!empty($teachers)): ?>
                <?php foreach ($teachers as $t): ?>
                  <option value="<?= esc($t['nama_lengkap'] ?? $t['nama'] ?? '') ?>">
                <?php endforeach; ?>
              <?php endif; ?>
            </datalist>
          </div>
          <div class="mb-3">
            <label class="form-label">Nominal Pinjaman (Rp)</label>
            <input type="number" name="jumlah" class="form-control" min="1000" placeholder="Contoh: 500000" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan Pinjaman</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
