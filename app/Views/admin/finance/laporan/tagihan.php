<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid px-4 pb-5">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
      <h1 class="mt-4 fw-bold"><i class="bi bi-file-earmark-ruled text-primary me-2"></i>Rekapitulasi Tagihan Siswa per Kelas</h1>
      <p class="text-muted mb-0">Laporan rekapitulasi nilai buku tagihan, total pelunasan, dan sisa tunggakan per kelas.</p>
    </div>
    <?php if ($kelasId): ?>
      <div class="d-flex gap-2">
        <a href="<?= site_url("admin/finance/laporan/tagihan-detail-kelas/{$kelasId}?tahun_ajaran_id={$tahunAjaranId}") ?>"
           class="btn btn-outline-primary rounded-pill px-3" target="_blank">
          <i class="bi bi-file-earmark-spreadsheet me-1"></i> Cetak Detail Matriks Kelas
        </a>
        <a href="<?= site_url("admin/finance/laporan/tagihan/print?kelas_id={$kelasId}&tahun_ajaran_id={$tahunAjaranId}") ?>"
           class="btn btn-outline-secondary rounded-pill px-3" target="_blank">
          <i class="bi bi-printer me-1"></i> Cetak Ringkasan
        </a>
        <a href="<?= site_url("admin/finance/laporan/tagihan/export?kelas_id={$kelasId}&tahun_ajaran_id={$tahunAjaranId}") ?>"
           class="btn btn-success rounded-pill px-3">
          <i class="bi bi-file-earmark-excel me-1"></i> Ekspor Excel
        </a>
      </div>
    <?php endif; ?>
  </div>

  <?= $this->include('admin/finance/laporan/_nav') ?>

  <div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3">
      <form method="get" class="row g-2 align-items-end">
        <div class="col-md-4">
          <label class="form-label small fw-semibold text-muted mb-1">Tahun Ajaran</label>
          <select name="tahun_ajaran_id" class="form-select" onchange="this.form.submit()">
            <?php foreach ($semuaTahunAjaran as $ta): ?>
              <option value="<?= $ta['id'] ?>" <?= $tahunAjaranId == $ta['id'] ? 'selected' : '' ?>>
                <?= esc($ta['year'] ?? ($ta['nama'] ?? '')) ?> <?= !empty($ta['is_active'] ?? $ta['aktif']) ? '(Aktif)' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-5">
          <label class="form-label small fw-semibold text-muted mb-1">Pilih Kelas</label>
          <select name="kelas_id" class="form-select" required>
            <option value="">-- Pilih Kelas --</option>
            <?php foreach ($kelasList as $k): ?>
              <option value="<?= $k['kelas_id'] ?>" <?= $kelasId == $k['kelas_id'] ? 'selected' : '' ?>>
                <?= esc($k['nama_kelas']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <button class="btn btn-primary w-100 rounded-pill"><i class="bi bi-filter me-1"></i> Tampilkan Data</button>
        </div>
      </form>
    </div>
  </div>

  <?php if ($kelasId && empty($data)): ?>
    <div class="card border-0 shadow-sm rounded-4">
      <div class="card-body text-center py-5">
        <i class="bi bi-inbox text-muted fs-1 mb-2"></i>
        <p class="text-muted mb-0">Tidak ada siswa aktif atau data tagihan pada kelas ini untuk Tahun Ajaran <strong><?= esc($tahun) ?></strong>.</p>
      </div>
    </div>
  <?php elseif (!empty($data)): ?>
    <div class="card border-0 shadow-sm rounded-4">
      <div class="card-header bg-white border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
        <h5 class="fw-bold mb-0">Daftar Tagihan Siswa (<?= count($data) ?> Siswa)</h5>
      </div>
      <div class="card-body p-4">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th width="50">#</th>
                <th width="120">NIS</th>
                <th>Nama Siswa</th>
                <th class="text-center" width="120">Status Kelas</th>
                <th class="text-end">Total Tagihan</th>
                <th class="text-end">Total Dibayar</th>
                <th class="text-end">Sisa Tunggakan</th>
                <th class="text-center" width="130">Status</th>
                <th width="120" class="text-center">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php
                $totalTagihan = 0;
                $totalBayar   = 0;
                $totalSisa    = 0;
                foreach ($data as $i => $row):
                  $totalTagihan += $row['total'];
                  $totalBayar   += $row['dibayar'];
                  $totalSisa    += $row['sisa'];
                  $siswaId = $row['siswa']['siswa_id'];
              ?>
                <tr>
                  <td><?= $i + 1 ?></td>
                  <td class="font-monospace"><?= esc($row['siswa']['nis']) ?></td>
                  <td class="fw-semibold"><?= esc($row['siswa']['nama']) ?></td>
                  <td class="text-center">
                    <span class="badge bg-light text-dark border"><?= esc($row['siswa']['status']) ?></span>
                  </td>
                  <td class="text-end fw-semibold"><?= esc(format_rupiah($row['total'])) ?></td>
                  <td class="text-end text-success fw-semibold"><?= esc(format_rupiah($row['dibayar'])) ?></td>
                  <td class="text-end text-danger fw-bold"><?= esc(format_rupiah($row['sisa'])) ?></td>
                  <td class="text-center">
                    <?php if ($row['status'] === 'Lunas'): ?>
                      <span class="badge bg-success-subtle text-success border border-success-subtle">Lunas</span>
                    <?php elseif ($row['status'] === 'Kurang Bayar'): ?>
                      <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Kurang Bayar</span>
                    <?php else: ?>
                      <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Belum Bayar</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-center">
                    <a href="<?= site_url('admin/finance/laporan/tagihan-detail/' . $siswaId . ($tahunAjaranId ? '?tahun_ajaran_id=' . $tahunAjaranId : '')) ?>"
                       target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                      <i class="bi bi-eye me-1"></i> Rincian
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot class="table-light fw-bold">
              <tr>
                <td colspan="4" class="text-end">TOTAL KESELURUHAN KELAS:</td>
                <td class="text-end"><?= esc(format_rupiah($totalTagihan)) ?></td>
                <td class="text-end text-success"><?= esc(format_rupiah($totalBayar)) ?></td>
                <td class="text-end text-danger"><?= esc(format_rupiah($totalSisa)) ?></td>
                <td colspan="2"></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<?= $this->endSection() ?>
