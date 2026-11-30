<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid px-4 pb-5">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
      <h1 class="mt-4 fw-bold"><i class="bi bi-calendar-day text-primary me-2"></i>Laporan Penerimaan Kas Harian</h1>
      <p class="text-muted mb-0">Rekapitulasi penerimaan kasir loket pembayaran berdasarkan tanggal transaksi harian.</p>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= site_url('admin/finance/laporan/harian/print?date=' . $tanggal . '&tahun_ajaran_id=' . ($tahun_ajaran_id ?? '') . '&jenis_bayar_id=' . ($jenis_bayar_id ?? '')) ?>" target="_blank" class="btn btn-outline-secondary rounded-pill px-3">
        <i class="bi bi-printer me-1"></i> Cetak Dokumen
      </a>
      <a href="<?= site_url('admin/finance/laporan/harian/export?date=' . $tanggal . '&tahun_ajaran_id=' . ($tahun_ajaran_id ?? '') . '&jenis_bayar_id=' . ($jenis_bayar_id ?? '')) ?>" class="btn btn-success rounded-pill px-3">
        <i class="bi bi-file-earmark-excel me-1"></i> Ekspor Excel
      </a>
    </div>
  </div>

  <?= $this->include('admin/finance/laporan/_nav') ?>

  <div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3">
      <form method="get" class="row g-2 align-items-end">
        <div class="col-md-3">
          <label class="form-label small fw-semibold text-muted mb-1">Tanggal Transaksi</label>
          <input type="date" name="tanggal" value="<?= esc($tanggal) ?>" class="form-control" required>
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold text-muted mb-1">Tahun Ajaran</label>
          <select name="tahun_ajaran_id" class="form-select" onchange="this.form.submit()">
            <option value="">Semua Tahun Ajaran</option>
            <?php foreach ($tahun_ajaran as $ta): ?>
              <option value="<?= $ta['id'] ?>" <?= (isset($tahun_ajaran_id) && $tahun_ajaran_id == $ta['id']) ? 'selected' : '' ?>>
                <?= esc($ta['year'] ?? ($ta['nama'] ?? '')) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label small fw-semibold text-muted mb-1">Pos / Jenis Bayar</label>
          <select name="jenis_bayar_id" class="form-select">
            <option value="">Semua Pos Bayar</option>
            <?php foreach ($jenis_bayar as $jb): ?>
              <option value="<?= $jb['id'] ?>" <?= (isset($jenis_bayar_id) && $jenis_bayar_id == $jb['id']) ? 'selected' : '' ?>>
                <?= esc($jb['nama_jenis_bayar']) ?>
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

  <div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
      <h5 class="fw-bold mb-0">Rincian Transaksi Tanggal <?= date('d F Y', strtotime($tanggal)) ?></h5>
      <?php if (!empty($data)): ?>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle py-1 px-3 rounded-pill">
          <?= count($data) ?> Transaksi
        </span>
      <?php endif; ?>
    </div>
    <div class="card-body p-4">
      <?php if (empty($data)): ?>
        <div class="text-center py-5">
          <i class="bi bi-inbox text-muted fs-1 mb-2"></i>
          <p class="text-muted mb-0">Belum ada transaksi kasir pada tanggal dan filter yang dipilih.</p>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead class="table-light">
              <tr>
                <th width="50">#</th>
                <th width="120">NIS</th>
                <th>Nama Siswa</th>
                <th>Jenis Bayaran</th>
                <th class="text-end" width="180">Jumlah Bayar</th>
                <th>Keterangan</th>
              </tr>
            </thead>
            <tbody>
              <?php
                $no = 1;
                $total = 0;
                foreach ($data as $row):
                  $total += $row['jumlah'];
              ?>
                <tr>
                  <td><?= $no++; ?></td>
                  <td class="font-monospace"><?= esc($row['nis']) ?></td>
                  <td class="fw-semibold"><?= esc($row['nama']) ?></td>
                  <td>
                    <?= esc($row['jenis']) ?>
                    <span class="badge bg-light text-dark border ms-1"><?= ucfirst($row['tipe']) ?></span>
                  </td>
                  <td class="text-end fw-bold text-success"><?= esc(format_rupiah($row['jumlah'])) ?></td>
                  <td class="text-muted small"><?= esc($row['keterangan'] ?? '-') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot class="table-light fw-bold">
              <tr>
                <td colspan="4" class="text-end">Total Kas Masuk Harian:</td>
                <td class="text-end text-success fs-6"><?= esc(format_rupiah($total)) ?></td>
                <td></td>
              </tr>
            </tfoot>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
