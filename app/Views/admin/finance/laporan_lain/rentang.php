<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid px-4 pb-5">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
      <h1 class="mt-4 fw-bold"><i class="bi bi-calendar-event text-primary me-2"></i>Laporan Penerimaan Rentang Tanggal Bebas</h1>
      <p class="text-muted mb-0">Rekapitulasi penerimaan kas per tahun ajaran berdasarkan rentang tanggal kalender bebas.</p>
    </div>
    <?php if (!empty($data)): ?>
      <div>
        <a class="btn btn-success rounded-pill px-3"
           href="<?= base_url('admin/finance/laporan-lain/export-rentang') . "?start=$start&end=$end&pos=$pos" ?>">
          <i class="bi bi-file-earmark-excel me-1"></i> Ekspor Excel
        </a>
      </div>
    <?php endif; ?>
  </div>

  <?= $this->include('admin/finance/laporan/_nav') ?>
  <?= $this->include('admin/finance/laporan_lain/_subnav') ?>

  <div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3">
      <form method="GET" action="<?= base_url('admin/finance/laporan-lain/rentang') ?>" id="formFilter" class="row g-2 align-items-end">
        <div class="col-md-3">
          <label class="form-label small fw-semibold text-muted mb-1" for="start">Dari Tanggal</label>
          <input type="date" name="start" id="start" value="<?= esc($start) ?>" class="form-control" required>
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold text-muted mb-1" for="end">Sampai Tanggal</label>
          <input type="date" name="end" id="end" value="<?= esc($end) ?>" class="form-control" required>
        </div>
        <div class="col-md-4">
          <label class="form-label small fw-semibold text-muted mb-1" for="pos">Pos Pembayaran</label>
          <select name="pos" id="pos" class="form-select" required>
            <option value="">-- Pilih Pos Pembayaran --</option>
            <?php foreach ($posList as $p): ?>
              <option value="<?= $p['id'] ?>" <?= $pos == $p['id'] ? 'selected' : '' ?>>
                <?= esc($p['nama_pos']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <button class="btn btn-primary w-100 rounded-pill" type="submit" id="btnTampil" disabled><i class="bi bi-filter me-1"></i> Tampilkan</button>
        </div>
      </form>
    </div>
  </div>

  <?php if(isset($data) && $data): ?>
    <div class="card border-0 shadow-sm rounded-4">
      <div class="card-header bg-white border-0 pt-4 px-4 fw-bold">
        <h5 class="fw-bold mb-0">Hasil Rekapitulasi Rentang Tanggal</h5>
      </div>
      <div class="card-body p-4">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th width="50">No</th>
                <th>Tahun Ajaran</th>
                <th class="text-end" width="250">Total Penerimaan</th>
              </tr>
            </thead>
            <tbody>
              <?php $no = 1; $grandTotal = 0; foreach ($data as $row): $grandTotal += (float)$row['total']; ?>
                <tr>
                  <td><?= $no++ ?></td>
                  <td class="fw-semibold"><?= esc($row['tahun_ajaran']) ?></td>
                  <td class="text-end fw-bold text-success"><?= esc(format_rupiah($row['total'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot class="table-light fw-bold">
              <tr>
                <td colspan="2" class="text-end">Total Keseluruhan Rentang:</td>
                <td class="text-end text-success fs-5"><?= esc(format_rupiah($grandTotal)) ?></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>
  <?php elseif($start && $end && $pos): ?>
    <div class="card border-0 shadow-sm rounded-4">
      <div class="card-body text-center py-5">
        <i class="bi bi-inbox text-muted fs-1 mb-2"></i>
        <p class="text-muted mb-0">Tidak ada transaksi penerimaan pada rentang tanggal dan pos bayar yang dipilih.</p>
      </div>
    </div>
  <?php endif; ?>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    const startInput = document.getElementById('start');
    const endInput   = document.getElementById('end');
    const posInput   = document.getElementById('pos');
    const btnTampil  = document.getElementById('btnTampil');

    function validateForm() {
      btnTampil.disabled = !(startInput.value && endInput.value && posInput.value);
    }

    [startInput, endInput, posInput].forEach(el => {
      el.addEventListener('input', validateForm);
      el.addEventListener('change', validateForm);
    });

    validateForm();
  });
</script>
<?= $this->endSection() ?>
