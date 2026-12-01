<?php
$bulanMap = [
  7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober',
  11 => 'November', 12 => 'Desember',
  1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
  5 => 'Mei', 6 => 'Juni'
];
$grouped = is_array($data) ? array_column($data, 'total', 'bulan') : [];
?>

<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid px-4 pb-5">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
      <h1 class="mt-4 fw-bold"><i class="bi bi-calendar3-range text-primary me-2"></i>Laporan Penerimaan Bulanan per Tahun Ajaran</h1>
      <p class="text-muted mb-0">Distribusi kas masuk setiap bulan akademik (Juli s.d. Juni) dalam satu tahun ajaran.</p>
    </div>
    <?php if (!empty($data)): ?>
      <div>
        <a class="btn btn-success rounded-pill px-3"
           href="<?= base_url('admin/finance/laporan-lain/export-per-bulan') . "?tahun=$tahun" ?>">
          <i class="bi bi-file-earmark-excel me-1"></i> Ekspor Excel
        </a>
      </div>
    <?php endif; ?>
  </div>

  <?= $this->include('admin/finance/laporan/_nav') ?>
  <?= $this->include('admin/finance/laporan_lain/_subnav') ?>

  <div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3">
      <form method="get" class="row g-2 align-items-end">
        <div class="col-md-6">
          <label class="form-label small fw-semibold text-muted mb-1">Pilih Tahun Ajaran</label>
          <select name="tahun" id="tahun" class="form-select" required>
            <option value="">-- Pilih Tahun Ajaran --</option>
            <?php foreach($tahunList as $ta): ?>
              <option value="<?= $ta['id'] ?>" <?= ($tahun == $ta['id']) ? 'selected' : '' ?>>
                <?= esc($ta['year'] ?? ($ta['nama'] ?? '')) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <button type="submit" class="btn btn-primary w-100 rounded-pill"><i class="bi bi-filter me-1"></i> Tampilkan</button>
        </div>
      </form>
    </div>
  </div>

  <?php if(isset($data)): ?>
    <div class="card border-0 shadow-sm rounded-4">
      <div class="card-header bg-white border-0 pt-4 px-4 fw-bold">
        <h5 class="fw-bold mb-0">Rincian Penerimaan Bulanan (Tahun Ajaran Terpilih)</h5>
      </div>
      <div class="card-body p-4">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th width="80">Urutan</th>
                <th>Bulan Akademik</th>
                <th class="text-end" width="250">Total Penerimaan</th>
              </tr>
            </thead>
            <tbody>
              <?php 
                $grandTotal = 0;
                $no = 1;
                foreach ($bulanMap as $num => $nama): 
                  $val = (float)($grouped[$num] ?? 0);
                  $grandTotal += $val;
              ?>
                <tr>
                  <td><?= $no++ ?></td>
                  <td class="fw-semibold"><?= $nama ?></td>
                  <td class="text-end fw-bold <?= $val > 0 ? 'text-success' : 'text-muted' ?>">
                    <?= esc(format_rupiah($val)) ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot class="table-light fw-bold">
              <tr>
                <td colspan="2" class="text-end">Total Akumulasi 12 Bulan:</td>
                <td class="text-end text-success fs-5"><?= esc(format_rupiah($grandTotal)) ?></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<?= $this->endSection() ?>
