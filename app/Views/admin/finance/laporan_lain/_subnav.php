<div class="d-flex flex-wrap gap-2 mb-3">
  <a href="<?= base_url('admin/finance/laporan-lain/per-tahun') ?>"
     class="btn btn-sm rounded-pill px-3 <?= (url_is('admin/finance/laporan-lain') || url_is('admin/finance/laporan-lain/per-tahun')) ? 'btn-primary' : 'btn-outline-secondary' ?>">
    <i class="bi bi-calendar2-check me-1"></i> Rekap Per Tahun Ajaran
  </a>
  <a href="<?= base_url('admin/finance/laporan-lain/per-bulan') ?>"
     class="btn btn-sm rounded-pill px-3 <?= url_is('admin/finance/laporan-lain/per-bulan') ? 'btn-primary' : 'btn-outline-secondary' ?>">
    <i class="bi bi-calendar3-range me-1"></i> Rekap Bulanan (Juli–Juni)
  </a>
  <a href="<?= base_url('admin/finance/laporan-lain/rentang') ?>"
     class="btn btn-sm rounded-pill px-3 <?= url_is('admin/finance/laporan-lain/rentang') ? 'btn-primary' : 'btn-outline-secondary' ?>">
    <i class="bi bi-calendar-event me-1"></i> Rekap Rentang Tanggal
  </a>
</div>
