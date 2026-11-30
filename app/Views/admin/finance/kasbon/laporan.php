<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>
Laporan Kasbon Pegawai
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php 
  $kasbon = $kasbon ?? ($list ?? []);
?>
<div class="container-fluid px-0">
  <div class="row align-items-center mb-3">
    <div class="col">
      <h4 class="mb-0 fw-bold">Laporan Kasbon & Pinjaman Pegawai</h4>
      <div class="text-muted small">Rekapitulasi catatan pinjaman, setoran angsuran, dan saldo utang berjalan.</div>
    </div>
    <div class="col-auto">
      <a href="<?= site_url('admin/finance/kasbon') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Kembali ke Kasbon
      </a>
      <button onclick="window.print()" class="btn btn-outline-primary btn-sm ms-1">
        <i class="bi bi-printer"></i> Cetak Laporan
      </button>
    </div>
  </div>

  <?= $this->include('admin/finance/laporan/_nav') ?>

  <!-- Filter Card -->
  <div class="card border-0 shadow-sm mb-3 d-print-none">
    <div class="card-body">
      <form method="get" class="row g-2 align-items-end">
        <div class="col-md-3">
          <label class="form-label small fw-semibold">Bulan Pinjaman</label>
          <select name="bulan" class="form-select form-select-sm">
            <option value="">- Semua Bulan -</option>
            <?php for ($i = 1; $i <= 12; $i++): ?>
              <option value="<?= $i ?>" <?= ($bulan == $i) ? 'selected' : '' ?>>
                <?= finance_month_name($i) ?>
              </option>
            <?php endfor ?>
          </select>
        </div>

        <div class="col-md-4">
          <label class="form-label small fw-semibold">Cari Nama Pegawai</label>
          <input type="text" name="nama" class="form-control form-control-sm" placeholder="Ketik nama pegawai..." value="<?= esc($nama ?? '') ?>">
        </div>

        <div class="col-md-3 d-flex gap-2">
          <button type="submit" class="btn btn-primary btn-sm flex-fill">
            <i class="bi bi-filter"></i> Filter
          </button>
          <a href="<?= site_url('admin/finance/kasbon/laporan') ?>" class="btn btn-light btn-sm border">Reset</a>
        </div>
      </form>
    </div>
  </div>

  <!-- Tabel Rekap Kasbon -->
  <div class="card border-0 shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-bordered table-striped mb-0 align-middle">
          <thead class="table-light small text-center">
            <tr>
              <th width="40">#</th>
              <th>Tanggal Pinjam</th>
              <th>Nama Pegawai / Guru</th>
              <th>Nominal Pinjaman</th>
              <th>Telah Dibayar</th>
              <th>Sisa Pinjaman</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($kasbon)): ?>
              <tr><td colspan="7" class="text-center py-4 text-muted">Data pinjaman kasbon tidak ditemukan sesuai filter.</td></tr>
            <?php else: ?>
              <?php 
                $sumPinjam = 0; 
                $sumBayar = 0; 
                $sumSisa = 0; 
              ?>
              <?php foreach ($kasbon as $i => $k): ?>
                <?php 
                  $sisa = $k['jumlah'] - $k['dibayar'];
                  $sumPinjam += $k['jumlah'];
                  $sumBayar  += $k['dibayar'];
                  $sumSisa   += $sisa;
                  $isLunas   = $k['status'] === 'lunas';
                ?>
                <tr>
                  <td class="text-center"><?= $i + 1 ?></td>
                  <td class="text-center"><?= date('d/m/Y', strtotime($k['tanggal'])) ?></td>
                  <td class="fw-semibold ps-3"><?= esc($k['nama']) ?></td>
                  <td class="text-end pe-3"><?= format_rupiah($k['jumlah']) ?></td>
                  <td class="text-end pe-3 text-success"><?= format_rupiah($k['dibayar']) ?></td>
                  <td class="text-end pe-3 fw-bold <?= $sisa > 0 ? 'text-danger' : 'text-muted' ?>"><?= format_rupiah($sisa) ?></td>
                  <td class="text-center">
                    <span class="badge <?= $isLunas ? 'bg-success' : 'bg-warning text-dark' ?>">
                      <?= ucfirst($k['status']) ?>
                    </span>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
          <?php if (!empty($kasbon)): ?>
            <tfoot class="table-light fw-bold">
              <tr>
                <td colspan="3" class="text-center">TOTAL KESELURUHAN:</td>
                <td class="text-end pe-3"><?= format_rupiah($sumPinjam) ?></td>
                <td class="text-end pe-3 text-success"><?= format_rupiah($sumBayar) ?></td>
                <td class="text-end pe-3 text-danger"><?= format_rupiah($sumSisa) ?></td>
                <td></td>
              </tr>
            </tfoot>
          <?php endif; ?>
        </table>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
