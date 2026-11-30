<div class="card border-0 shadow-sm rounded-4 mb-4">
  <div class="card-body p-2">
    <ul class="nav nav-pills flex-nowrap overflow-auto gap-1 py-1" style="white-space: nowrap;">
      <li class="nav-item">
        <a class="nav-link rounded-pill px-3 <?= (url_is('admin/finance/laporan') || url_is('admin/finance/laporan/index')) ? 'active' : 'text-secondary' ?>" href="<?= base_url('admin/finance/laporan') ?>">
          <i class="bi bi-grid-fill me-1"></i> Direktori Hub
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link rounded-pill px-3 <?= url_is('admin/finance/laporan/harian*') ? 'active' : 'text-secondary' ?>" href="<?= base_url('admin/finance/laporan/harian') ?>">
          <i class="bi bi-calendar-day me-1"></i> Penerimaan Harian
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link rounded-pill px-3 <?= url_is('admin/finance/laporan/periode*') ? 'active' : 'text-secondary' ?>" href="<?= base_url('admin/finance/laporan/periode') ?>">
          <i class="bi bi-calendar-range me-1"></i> Penerimaan Periode
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link rounded-pill px-3 <?= (url_is('admin/finance/laporan/tagihan*') && !url_is('admin/finance/laporan/filter-tagihan*')) ? 'active' : 'text-secondary' ?>" href="<?= base_url('admin/finance/laporan/tagihan') ?>">
          <i class="bi bi-file-earmark-ruled me-1"></i> Rekap Tagihan Kelas
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link rounded-pill px-3 <?= url_is('admin/finance/laporan/filter-tagihan*') ? 'active' : 'text-secondary' ?>" href="<?= base_url('admin/finance/laporan/filter-tagihan') ?>">
          <i class="bi bi-funnel me-1"></i> Filter Detail Tagihan
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link rounded-pill px-3 <?= url_is('admin/finance/laporan/rekap-tunggakan*') ? 'active' : 'text-secondary' ?>" href="<?= base_url('admin/finance/laporan/rekap-tunggakan') ?>">
          <i class="bi bi-exclamation-octagon me-1"></i> Tunggakan &amp; WA
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link rounded-pill px-3 <?= url_is('admin/finance/laporan/yayasan*') ? 'active' : 'text-secondary' ?>" href="<?= base_url('admin/finance/laporan/yayasan') ?>">
          <i class="bi bi-buildings me-1"></i> SPP Yayasan
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link rounded-pill px-3 <?= url_is('admin/finance/laporan-lain*') ? 'active' : 'text-secondary' ?>" href="<?= base_url('admin/finance/laporan-lain') ?>">
          <i class="bi bi-bar-chart-steps me-1"></i> Tahunan &amp; Bulanan
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link rounded-pill px-3 <?= url_is('admin/finance/kasbon/laporan*') ? 'active' : 'text-secondary' ?>" href="<?= base_url('admin/finance/kasbon/laporan') ?>">
          <i class="bi bi-person-lines-fill me-1"></i> Kasbon Pegawai
        </a>
      </li>
    </ul>
  </div>
</div>
