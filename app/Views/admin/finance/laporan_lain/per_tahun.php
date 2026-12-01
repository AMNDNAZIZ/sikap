<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid px-4 pb-5">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
      <h1 class="mt-4 fw-bold"><i class="bi bi-calendar2-check text-primary me-2"></i>Laporan Penerimaan per Tahun Ajaran</h1>
      <p class="text-muted mb-0">Rekapitulasi total kas pembayaran yang masuk dalam satu tahun ajaran penuh.</p>
    </div>
    <?php if (!empty($data)): ?>
      <div>
        <a class="btn btn-success rounded-pill px-3"
           href="<?= base_url('admin/finance/laporan-lain/export-per-tahun') . "?tahun=$tahun&pos=$pos" ?>">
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
        <div class="col-md-5">
          <label class="form-label small fw-semibold text-muted mb-1">Pilih Tahun Ajaran</label>
          <select name="tahun" id="tahun" class="form-select" required>
            <option value="">-- Pilih Tahun Ajaran --</option>
            <?php foreach($tahunList as $ta): ?>
              <option value="<?= $ta['id'] ?>" <?= (isset($tahun) && $tahun==$ta['id']) ? 'selected' : '' ?>>
                <?= esc($ta['year'] ?? ($ta['nama'] ?? '')) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-5">
          <label class="form-label small fw-semibold text-muted mb-1">Pos Pembayaran (Opsional)</label>
          <select name="pos" id="pos" class="form-select">
            <option value="">-- Semua Pos Pembayaran --</option>
            <?php foreach($posList as $posItem): ?>
              <option value="<?= $posItem['id'] ?>" <?= (isset($pos) && $pos==$posItem['id']) ? 'selected' : '' ?>>
                <?= esc($posItem['nama_pos']) ?>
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
        <h5 class="fw-bold mb-0">Total Penerimaan Tahun Ajaran <?= esc($data['tahun_ajaran']) ?></h5>
      </div>
      <div class="card-body p-4">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Tahun Ajaran</th>
                <th class="text-end" width="250">Total Kas Penerimaan</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td class="fw-semibold fs-5"><?= esc($data['tahun_ajaran']) ?></td>
                <td class="text-end fw-bold text-success fs-5"><?= esc(format_rupiah($data['total'])) ?></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<?= $this->endSection() ?>
