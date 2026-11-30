<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid px-4 pb-5">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div>
      <h1 class="mt-4 fw-bold"><i class="bi bi-buildings text-primary me-2"></i>Laporan Pembagian SPP Yayasan</h1>
      <p class="text-muted mb-0">Laporan kalkulasi pembagian hasil penerimaan SPP antara operasional sekolah dan rekening Yayasan.</p>
    </div>
    <div class="mt-3 mt-md-0 d-flex gap-2">
      <?php if (!empty($canManage)): ?>
        <button type="button" class="btn btn-outline-primary rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalPersentase">
          <i class="bi bi-gear-fill me-1"></i> Atur Persentase Yayasan (<?= esc($persentase) ?>%)
        </button>
      <?php endif; ?>
      <a href="<?= base_url("admin/finance/laporan/yayasan/print?tahun_ajaran_id={$tahunAjaranId}&bulan={$bulan}") ?>" target="_blank" class="btn btn-outline-secondary rounded-pill px-3 shadow-sm">
        <i class="bi bi-printer me-1"></i> Cetak
      </a>
      <a href="<?= base_url("admin/finance/laporan/yayasan/export?tahun_ajaran_id={$tahunAjaranId}&bulan={$bulan}") ?>" class="btn btn-success rounded-pill px-3 shadow-sm">
        <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
      </a>
    </div>
  </div>

  <?= $this->include('admin/finance/laporan/_nav') ?>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm"><i class="bi bi-check-circle-fill me-2"></i><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
  <?php endif; ?>

  <div class="card border-0 shadow-sm mb-4" style="border-radius: 15px;">
    <div class="card-body">
      <form method="get" class="row g-3 align-items-end">
        <div class="col-md-4">
          <label class="form-label small fw-bold text-muted">Tahun Ajaran</label>
          <select name="tahun_ajaran_id" class="form-select">
            <?php foreach ($semuaTahunAjaran as $ta): ?>
              <option value="<?= $ta['id'] ?>" <?= $tahunAjaranId == $ta['id'] ? 'selected' : '' ?>>
                <?= esc($ta['year'] ?? ($ta['nama'] ?? '')) ?> <?= !empty($ta['is_active'] ?? $ta['aktif']) ? '(Aktif)' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label small fw-bold text-muted">Bulan Pembayaran</label>
          <select name="bulan" class="form-select" required>
            <?php 
              $bulanList = [
                7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni'
              ];
              foreach ($bulanList as $num => $name): 
            ?>
              <option value="<?= $num ?>" <?= $bulan == $num ? 'selected' : '' ?>><?= $name ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <button class="btn btn-primary w-100 fw-bold shadow-none"><i class="bi bi-search me-2"></i>Tampilkan Laporan</button>
        </div>
      </form>
    </div>
  </div>

  <?php if (empty($data)): ?>
    <div class="alert alert-info border-0 shadow-sm" style="border-left: 4px solid #0dcaf0 !important;">
      <i class="bi bi-info-circle me-2"></i> Tidak ada data penerimaan bulanan (SPP) pada bulan ini.
    </div>
  <?php else: ?>
    <div class="card border-0 shadow-sm" style="border-radius: 15px;">
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="ps-4">#</th>
                <th>Tanggal Bayar</th>
                <th>NIS - Nama Siswa</th>
                <th>Kelas</th>
                <th>Jenis Pembayaran</th>
                <th>Bulan Tagihan</th>
                <th class="text-end pe-4">Jumlah Bayar</th>
              </tr>
            </thead>
            <tbody>
              <?php $no = 1; ?>
              <?php foreach ($data as $row): ?>
                <tr>
                  <td class="ps-4"><?= $no++; ?></td>
                  <td><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                  <td><span class="fw-bold"><?= esc($row['nis']) ?></span> - <?= esc($row['nama']) ?></td>
                  <td><span class="badge bg-secondary"><?= esc($row['nama_kelas']) ?></span></td>
                  <td><?= esc($row['nama_jenis_bayar']) ?></td>
                  <?php 
                    $bulanNama = [
                      1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                      5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                      9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                    ];
                  ?>
                  <td><?= isset($bulanNama[$row['tagihan_bulan']]) ? $bulanNama[$row['tagihan_bulan']] : '-' ?></td>
                  <td class="text-end pe-4 fw-bold">Rp <?= number_format($row['jumlah_bayar'], 0, ',', '.') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot class="table-light">
              <tr>
                <th colspan="6" class="text-end">Total Penerimaan SPP Bulan Ini:</th>
                <th class="text-end pe-4 text-primary fs-5">Rp <?= number_format($totalPenerimaan, 0, ',', '.') ?></th>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>

    <!-- Ringkasan Alokasi Pembagian Yayasan vs Operasional Sekolah -->
    <div class="row mt-4">
      <div class="col-lg-6 ms-auto">
        <div class="card border-0 shadow-sm rounded-4" style="border-left: 5px solid #0d6efd !important;">
          <div class="card-body p-4">
            <h5 class="fw-bold text-dark border-bottom pb-2 mb-3">
              <i class="bi bi-pie-chart-fill text-primary me-2"></i>Rekapitulasi Bagian Yayasan & Sekolah
            </h5>
            <div class="d-flex justify-content-between mb-2">
              <span class="text-muted">Total Penerimaan SPP:</span>
              <span class="fw-bold fs-6">Rp <?= number_format($totalPenerimaan, 0, ',', '.') ?></span>
            </div>
            <div class="d-flex justify-content-between mb-2">
              <span class="text-muted">Persentase Bagian Yayasan:</span>
              <span class="fw-bold text-primary"><?= esc($persentase) ?>%</span>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="fw-bold text-success"><i class="bi bi-arrow-right-short"></i> Alokasi Untuk Yayasan:</span>
              <span class="fw-bold text-success fs-5">Rp <?= number_format($totalYayasan, 0, ',', '.') ?></span>
            </div>
            <hr class="my-2">
            <div class="d-flex justify-content-between mb-1">
              <span class="text-muted">Persentase Operasional Sekolah:</span>
              <span class="fw-bold text-secondary"><?= esc($persenSekolah ?? (100 - $persentase)) ?>%</span>
            </div>
            <div class="d-flex justify-content-between align-items-center">
              <span class="fw-bold text-primary"><i class="bi bi-arrow-right-short"></i> Operasional Sekolah:</span>
              <span class="fw-bold text-primary fs-5">Rp <?= number_format($totalSekolah ?? ($totalPenerimaan - $totalYayasan), 0, ',', '.') ?></span>
            </div>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>

</div>

<!-- Modal Atur Persentase Yayasan -->
<?php if (!empty($canManage)): ?>
<div class="modal fade" id="modalPersentase" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content rounded-4 border-0 shadow">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold"><i class="bi bi-pie-chart text-primary me-2"></i>Atur Persentase Bagian Yayasan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form action="<?= base_url('admin/finance/laporan/update-persentase-yayasan') ?>" method="post">
        <?= csrf_field() ?>
        <div class="modal-body p-4">
          <p class="text-muted small mb-3">Tentukan persentase dari penerimaan SPP (pembayaran bulanan) yang dialokasikan ke rekening Yayasan. Nilai ini akan otomatis digunakan pada kalkulasi laporan.</p>
          <div class="mb-3">
            <label class="form-label fw-semibold">Persentase Bagian Yayasan (%)</label>
            <div class="input-group">
              <input type="number" step="0.01" min="0" max="100" name="finance_persentase_yayasan" class="form-control" value="<?= esc($persentase) ?>" required>
              <span class="input-group-text fw-bold">%</span>
            </div>
            <div class="form-text text-muted">Contoh: 10 untuk 10%, 25 untuk 25%. Sisa persentase otomatis dihitung sebagai kas operasional sekolah.</div>
          </div>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="bi bi-save me-1"></i> Simpan Persentase</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?= $this->endSection() ?>
