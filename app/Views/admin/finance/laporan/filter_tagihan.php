<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid px-4 pb-5">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
      <h1 class="mt-4 fw-bold"><i class="bi bi-funnel text-primary me-2"></i>Laporan Filter Tagihan Siswa</h1>
      <p class="text-muted mb-0">Eksplorasi buku tagihan dengan multi-filter dinamis berdasarkan Siswa, Kelas, Tipe, dan Pos Bayar.</p>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= site_url('admin/finance/laporan/filter-tagihan/print?' . http_build_query($filter)) ?>" target="_blank" class="btn btn-outline-secondary rounded-pill px-3">
        <i class="bi bi-printer me-1"></i> Cetak Dokumen
      </a>
      <a href="<?= site_url('admin/finance/laporan/filter-tagihan/excel?' . http_build_query($filter)) ?>" class="btn btn-success rounded-pill px-3">
        <i class="bi bi-file-earmark-excel me-1"></i> Ekspor Excel
      </a>
    </div>
  </div>

  <?= $this->include('admin/finance/laporan/_nav') ?>

  <div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3">
      <form method="get" class="row g-2 align-items-end">
        <div class="col-md-3">
          <label class="form-label small fw-semibold text-muted mb-1">Tahun Ajaran</label>
          <select name="tahun_ajaran_id" class="form-select">
            <option value="">-- Semua Tahun Ajaran --</option>
            <?php foreach ($tahunAjaran as $ta): ?>
              <option value="<?= $ta['id'] ?>" <?= ($filter['tahun_ajaran_id'] == $ta['id']) ? 'selected' : '' ?>>
                <?= esc($ta['year'] ?? ($ta['nama'] ?? '')) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold text-muted mb-1">Pilih Kelas</label>
          <select name="kelas_id" class="form-select">
            <option value="">-- Semua Kelas --</option>
            <?php foreach ($kelas as $k): ?>
              <option value="<?= $k['id'] ?>" <?= ($filter['kelas_id'] == $k['id']) ? 'selected' : '' ?>>
                <?= esc($k['name'] ?? ($k['nama_kelas'] ?? '')) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label small fw-semibold text-muted mb-1">Tipe Tagihan</label>
          <select name="tipe" class="form-select">
            <option value="">-- Semua Tipe --</option>
            <option value="bulanan" <?= ($filter['tipe'] == 'bulanan') ? 'selected' : '' ?>>Bulanan</option>
            <option value="bebas" <?= ($filter['tipe'] == 'bebas') ? 'selected' : '' ?>>Bebas</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold text-muted mb-1">Pos / Jenis Bayar</label>
          <select name="jenis_bayar_id" class="form-select">
            <option value="">-- Semua Jenis Bayar --</option>
            <?php foreach ($jenisBayar as $jb): ?>
              <option value="<?= $jb['id'] ?>" <?= ($filter['jenis_bayar_id'] == $jb['id']) ? 'selected' : '' ?>>
                <?= esc($jb['nama_jenis_bayar']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-1">
          <button class="btn btn-primary w-100 rounded-pill"><i class="bi bi-filter"></i> Filter</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
      <h5 class="fw-bold mb-0">Hasil Penelusuran Tagihan</h5>
    </div>
    <div class="card-body p-4">
      <?php if (empty($tagihan)): ?>
        <div class="text-center py-5">
          <i class="bi bi-inbox text-muted fs-1 mb-2"></i>
          <p class="text-muted mb-0">Tidak ada data tagihan yang sesuai dengan kriteria filter.</p>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th width="50">#</th>
                <th width="110">NIS</th>
                <th>Nama Siswa</th>
                <th>Kelas</th>
                <th>Tahun Ajaran</th>
                <th>Jenis Bayar</th>
                <th>Tipe</th>
                <th class="text-end">Jumlah Tagihan</th>
                <th class="text-end">Sudah Dibayar</th>
                <th class="text-end">Sisa Tagihan</th>
                <th class="text-center" width="110">Status</th>
              </tr>
            </thead>
            <tbody>
              <?php $no = 1; ?>
              <?php foreach ($tagihan as $row): ?>
                <?php $sisa = (float)($row['sisa'] ?? 0); ?>
                <tr>
                  <td><?= $no++; ?></td>
                  <td class="font-monospace"><?= esc($row['nis']) ?></td>
                  <td class="fw-semibold"><?= esc($row['siswa_nama']) ?></td>
                  <td><?= esc($row['kelas_nama'] ?? '-') ?></td>
                  <td><?= esc($row['tahun_ajaran_nama'] ?? '-') ?></td>
                  <td><?= esc($row['jenis_bayar_nama']) ?></td>
                  <td><span class="badge bg-light text-dark border"><?= ucfirst(esc($row['tipe'])) ?></span></td>
                  <td class="text-end"><?= esc(format_rupiah($row['total_jumlah'] ?? $row['jumlah'])) ?></td>
                  <td class="text-end text-success fw-semibold"><?= esc(format_rupiah($row['total_terbayar'] ?? $row['terbayar'])) ?></td>
                  <td class="text-end text-danger fw-bold"><?= esc(format_rupiah($sisa)) ?></td>
                  <td class="text-center">
                    <?php if ($sisa <= 0): ?>
                      <span class="badge bg-success-subtle text-success border border-success-subtle">Lunas</span>
                    <?php else: ?>
                      <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Belum Lunas</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="mt-4">
          <?= $pager->links('default', 'bootstrap') ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
