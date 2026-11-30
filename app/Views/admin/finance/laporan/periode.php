<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid px-4 pb-5">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
      <h1 class="mt-4 fw-bold"><i class="bi bi-calendar-range text-primary me-2"></i>Laporan Penerimaan Kas per Periode</h1>
      <p class="text-muted mb-0">Rekapitulasi transaksi pembayaran kasir dalam rentang tanggal kalender tertentu.</p>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= site_url("admin/finance/laporan/periode/print?start={$start}&end={$end}&kelas_id={$kelasId}") ?>" target="_blank" class="btn btn-outline-secondary rounded-pill px-3">
        <i class="bi bi-printer me-1"></i> Cetak Dokumen
      </a>
      <a href="<?= site_url("admin/finance/laporan/periode/export?start={$start}&end={$end}&kelas_id={$kelasId}") ?>" class="btn btn-success rounded-pill px-3">
        <i class="bi bi-file-earmark-excel me-1"></i> Ekspor Excel
      </a>
    </div>
  </div>

  <?= $this->include('admin/finance/laporan/_nav') ?>

  <div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3">
      <form method="get" class="row g-2 align-items-end">
        <div class="col-md-3">
          <label class="form-label small fw-semibold text-muted mb-1">Dari Tanggal</label>
          <input type="date" name="start" value="<?= esc($start) ?>" class="form-control" required>
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold text-muted mb-1">Sampai Tanggal</label>
          <input type="date" name="end" value="<?= esc($end) ?>" class="form-control" required>
        </div>
        <div class="col-md-4">
          <label class="form-label small fw-semibold text-muted mb-1">Pilih Kelas</label>
          <select name="kelas_id" class="form-select">
            <option value="">Semua Kelas</option>
            <?php foreach ($kelasList as $k): ?>
              <option value="<?= $k['kelas_id'] ?>" <?= $kelasId == $k['kelas_id'] ? 'selected' : '' ?>>
                <?= esc($k['nama_kelas']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <button class="btn btn-primary w-100 rounded-pill"><i class="bi bi-filter me-1"></i> Tampilkan</button>
        </div>
      </form>
    </div>
  </div>

  <?php if (empty($data)): ?>
    <div class="card border-0 shadow-sm rounded-4">
      <div class="card-body text-center py-5">
        <i class="bi bi-inbox text-muted fs-1 mb-2"></i>
        <p class="text-muted mb-0">Tidak ada transaksi pembayaran pada rentang tanggal dan kelas yang dipilih.</p>
      </div>
    </div>
  <?php else: ?>
    <?php $totalKeseluruhan = 0; ?>
    <?php foreach ($data as $kelas => $siswaList): ?>
      <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-0 pt-4 px-4 fw-bold">
          <i class="bi bi-building me-2 text-primary"></i>Kelas: <?= esc($kelas) ?>
        </div>
        <div class="card-body p-4">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th width="50">#</th>
                  <th>NIS - Nama Siswa</th>
                  <th>Jenis Bayaran</th>
                  <th class="text-end" width="180">Jumlah Bayar</th>
                  <th>Keterangan</th>
                </tr>
              </thead>
              <tbody>
                <?php $no = 1; $subTotal = 0; ?>
                <?php foreach ($siswaList as $siswa => $transList): ?>
                  <?php foreach ($transList as $jenis => $row): ?>
                    <?php
                      $subTotal += $row['jumlah'];
                      $totalKeseluruhan += $row['jumlah'];
                    ?>
                    <tr>
                      <td><?= $no++; ?></td>
                      <td class="fw-semibold"><?= esc($siswa) ?></td>
                      <td>
                        <?= esc(is_array($row) && isset($row['jenis']) ? $row['jenis'] : $jenis) ?>
                        <span class="badge bg-light text-dark border ms-1"><?= esc($row['tipe']) ?></span>
                      </td>
                      <td class="text-end fw-bold text-success"><?= esc(format_rupiah($row['jumlah'])) ?></td>
                      <td class="text-muted small"><?= esc($row['keterangan'] ?? '-') ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endforeach; ?>
              </tbody>
              <tfoot class="table-light fw-bold">
                <tr>
                  <td colspan="3" class="text-end">Total Kelas <?= esc($kelas) ?>:</td>
                  <td class="text-end text-success"><?= esc(format_rupiah($subTotal)) ?></td>
                  <td></td>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
      </div>
    <?php endforeach; ?>

    <div class="alert alert-success border-0 shadow-sm rounded-4 p-4 mb-4">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <h5 class="mb-0 fw-bold">Total Keseluruhan Periode Ini</h5>
          <small class="text-muted">Dari <?= date('d M Y', strtotime($start)) ?> s.d. <?= date('d M Y', strtotime($end)) ?></small>
        </div>
        <h3 class="mb-0 fw-bold text-success"><?= esc(format_rupiah($totalKeseluruhan)) ?></h3>
      </div>
    </div>
  <?php endif; ?>
</div>

<?= $this->endSection() ?>
