<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<?php
  $filters    = $filters ?? ['year' => '', 'month' => '', 'q' => '', 'view' => 'grouped'];
  $viewMode   = $viewMode ?? 'grouped';
  $groups     = $groups ?? [];
  $holidays   = $holidays ?? [];
  $page       = (int) ($page ?? 1);
  $perPage    = (int) ($perPage ?? 15);
  $totalRows  = (int) ($totalRows ?? 0);
  $totalGroups= (int) ($totalGroups ?? 0);
  $schoolDays = (int) ($schoolDays ?? 5);

  $monthNames = [
      1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
      5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
      9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
  ];
  $dayNames = [
      1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam',
      5 => 'Jum', 6 => 'Sab', 7 => 'Min',
  ];

  $hasActiveFilter = ($filters['year'] !== '' || $filters['month'] !== '' || $filters['q'] !== '');
  $baseQueryParams = array_filter([
      'year'  => $filters['year'],
      'month' => $filters['month'],
      'q'     => $filters['q'],
  ], static fn($v) => $v !== '');
  $urlGrouped = base_url('admin/holidays') . '?' . http_build_query(array_merge($baseQueryParams, ['view' => 'grouped']));
  $urlList    = base_url('admin/holidays') . '?' . http_build_query(array_merge($baseQueryParams, ['view' => 'list']));

  $formatShortDate = static function (string $dateStr) use ($dayNames): string {
      $ts = strtotime($dateStr);
      return $dayNames[(int) date('N', $ts)] . ', ' . date('d-m-Y', $ts);
  };
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h4 class="mb-0"><i class="bi bi-calendar2-x text-danger me-2"></i>Daftar Hari Libur</h4>
    <small class="text-muted">
      Menampilkan <strong><?= $totalRows ?></strong> tanggal libur dalam <strong><?= $totalGroups ?></strong> periode
      &bull; Skema sekolah: <strong><?= $schoolDays ?> hari/pekan</strong>
    </small>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= base_url('admin/holidays/create') ?>" class="btn btn-primary btn-sm">
      <i class="bi bi-plus-lg me-1"></i>Tambah Hari Libur
    </a>
    <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalSyncHoliday">
      <i class="bi bi-arrow-repeat me-1"></i>Sync Libur Nasional (API)
    </button>
  </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="bi bi-check-circle-fill me-2"></i><?= esc(session()->getFlashdata('success')) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endif ?>
<?php if (session()->getFlashdata('info')): ?>
  <div class="alert alert-info alert-dismissible fade show" role="alert">
    <i class="bi bi-info-circle-fill me-2"></i><?= esc(session()->getFlashdata('info')) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endif ?>
<?php if (session()->getFlashdata('error')): ?>
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc(session()->getFlashdata('error')) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endif ?>

<!-- Filter & Mode Tampilan -->
<div class="card shadow-sm border-0 mb-3">
  <div class="card-body py-2 px-3">
    <form method="get" action="<?= base_url('admin/holidays') ?>" class="row g-2 align-items-end">
      <input type="hidden" name="view" value="<?= esc($viewMode) ?>">

      <div class="col-6 col-md-2">
        <label for="filterYear" class="form-label small text-muted mb-1">Tahun</label>
        <select name="year" id="filterYear" class="form-select form-select-sm">
          <option value="">Semua Tahun</option>
          <?php foreach ($availableYears as $y): ?>
            <option value="<?= (int) $y ?>" <?= $filters['year'] === (string) $y ? 'selected' : '' ?>><?= (int) $y ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-6 col-md-2">
        <label for="filterMonth" class="form-label small text-muted mb-1">Bulan</label>
        <select name="month" id="filterMonth" class="form-select form-select-sm">
          <option value="">Semua Bulan</option>
          <?php foreach ($monthNames as $mNum => $mName): ?>
            <option value="<?= $mNum ?>" <?= $filters['month'] === (string) $mNum ? 'selected' : '' ?>><?= esc($mName) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-12 col-md-4">
        <label for="filterQuery" class="form-label small text-muted mb-1">Cari Keterangan</label>
        <input
          type="text"
          name="q"
          id="filterQuery"
          class="form-control form-control-sm"
          placeholder="Contoh: Libur Semester, Lebaran..."
          value="<?= esc($filters['q']) ?>"
        >
      </div>

      <div class="col-12 col-md-4 d-flex flex-wrap justify-content-md-end gap-2">
        <button type="submit" class="btn btn-primary btn-sm">
          <i class="bi bi-funnel me-1"></i>Filter
        </button>
        <?php if ($hasActiveFilter): ?>
          <a href="<?= base_url('admin/holidays?view=' . esc($viewMode)) ?>" class="btn btn-outline-secondary btn-sm">
            Reset
          </a>
        <?php endif; ?>
        <div class="btn-group btn-group-sm" role="group" aria-label="Mode tampilan">
          <a href="<?= esc($urlGrouped) ?>" class="btn <?= $viewMode === 'grouped' ? 'btn-dark' : 'btn-outline-dark' ?>" title="Gabungkan tanggal berurutan dengan keterangan sama">
            <i class="bi bi-collection me-1"></i>Ringkas
          </a>
          <a href="<?= esc($urlList) ?>" class="btn <?= $viewMode === 'list' ? 'btn-dark' : 'btn-outline-dark' ?>" title="Tampilkan satu baris per tanggal">
            <i class="bi bi-list-ul me-1"></i>Rinci
          </a>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Toolbar Hapus Massal -->
<div id="bulkBar" class="alert alert-warning py-2 px-3 d-none justify-content-between align-items-center flex-wrap gap-2 mb-2">
  <div class="small mb-0">
    <i class="bi bi-check2-square me-1"></i>
    <strong id="bulkSelectedCount">0</strong> hari libur dipilih.
  </div>
  <div class="d-flex gap-2">
    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnClearSelection">Batal Pilih</button>
    <button type="button" class="btn btn-danger btn-sm" id="btnBulkDelete">
      <i class="bi bi-trash me-1"></i>Hapus Terpilih
    </button>
  </div>
</div>

<!-- Tabel Data -->
<div class="card shadow-sm border-0">
  <div class="table-responsive">
    <?php if ($viewMode === 'grouped'): ?>
      <table class="table table-hover table-bordered align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th style="width: 40px;" class="text-center">
              <input type="checkbox" class="form-check-input" id="checkAllHolidays" aria-label="Pilih semua">
            </th>
            <th style="width: 50px;">#</th>
            <th style="min-width: 240px;">Tanggal / Periode</th>
            <th>Keterangan</th>
            <th style="width: 220px;" class="text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($groups)):
            $no = 1 + ($page - 1) * $perPage;
            foreach ($groups as $gIdx => $g):
              $isGroup    = $g['count'] > 1;
              $idsCsv     = implode(',', array_map('intval', $g['ids']));
              $collapseId = 'holidayGroupDetail' . $gIdx;
              $dateLabel  = $isGroup
                  ? date('d-m-Y', strtotime($g['start_date'])) . ' s/d ' . date('d-m-Y', strtotime($g['end_date']))
                  : $formatShortDate($g['start_date']);
          ?>
            <tr>
              <td class="text-center">
                <input
                  type="checkbox"
                  class="form-check-input holiday-check"
                  data-ids="<?= esc($idsCsv) ?>"
                  data-count="<?= (int) $g['count'] ?>"
                  aria-label="Pilih <?= esc($g['description']) ?>"
                >
              </td>
              <td><?= $no++ ?></td>
              <td>
                <div class="fw-semibold"><?= esc($dateLabel) ?></div>
                <?php if ($isGroup): ?>
                  <span class="badge text-bg-info text-dark mt-1"><?= (int) $g['count'] ?> hari</span>
                <?php endif; ?>
              </td>
              <td><?= esc($g['description']) ?></td>
              <td class="text-center">
                <?php if ($isGroup): ?>
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-primary"
                    data-bs-toggle="collapse"
                    data-bs-target="#<?= esc($collapseId) ?>"
                    aria-expanded="false"
                    aria-controls="<?= esc($collapseId) ?>"
                  >
                    <i class="bi bi-chevron-down me-1"></i>Rincian
                  </button>
                  <button
                    type="button"
                    class="btn btn-sm btn-danger btn-delete-group ms-1"
                    data-ids="<?= esc($idsCsv) ?>"
                    data-label="<?= esc($g['description']) . ' (' . $g['count'] . ' hari)' ?>"
                    title="Hapus seluruh periode ini"
                  >
                    <i class="bi bi-trash"></i> Hapus Grup
                  </button>
                <?php else: ?>
                  <a href="<?= base_url('admin/holidays/edit/' . (int) $g['ids'][0]) ?>" class="btn btn-sm btn-warning">
                    <i class="bi bi-pencil"></i> Edit
                  </a>
                  <button
                    type="button"
                    class="btn btn-sm btn-danger btn-delete-single ms-1"
                    data-id="<?= (int) $g['ids'][0] ?>"
                    data-label="<?= esc(date('d-m-Y', strtotime($g['start_date'])) . ' - ' . $g['description']) ?>"
                  >
                    <i class="bi bi-trash"></i> Hapus
                  </button>
                <?php endif; ?>
              </td>
            </tr>
            <?php if ($isGroup): ?>
              <tr class="collapse bg-light-subtle" id="<?= esc($collapseId) ?>">
                <td colspan="5" class="p-3">
                  <div class="small fw-semibold text-muted mb-2">
                    Rincian <?= (int) $g['count'] ?> tanggal untuk "<?= esc($g['description']) ?>":
                  </div>
                  <div class="row g-2">
                    <?php foreach ($g['items'] as $item): ?>
                      <div class="col-12 col-sm-6 col-lg-4">
                        <div class="border rounded bg-white px-2 py-1 d-flex justify-content-between align-items-center gap-2">
                          <span class="small"><?= esc($formatShortDate($item['date'])) ?></span>
                          <span class="text-nowrap">
                            <a href="<?= base_url('admin/holidays/edit/' . (int) $item['id']) ?>" class="btn btn-sm btn-outline-warning py-0 px-1" title="Edit tanggal ini">
                              <i class="bi bi-pencil"></i>
                            </a>
                            <button
                              type="button"
                              class="btn btn-sm btn-outline-danger py-0 px-1 btn-delete-single"
                              data-id="<?= (int) $item['id'] ?>"
                              data-label="<?= esc(date('d-m-Y', strtotime($item['date'])) . ' - ' . $item['description']) ?>"
                              title="Hapus tanggal ini"
                            >
                              <i class="bi bi-trash"></i>
                            </button>
                          </span>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </td>
              </tr>
            <?php endif; ?>
          <?php endforeach; else: ?>
            <tr>
              <td colspan="5" class="text-center text-muted py-4">
                <i class="bi bi-calendar-x fs-4 d-block mb-1"></i>
                <?= $hasActiveFilter ? 'Tidak ada hari libur yang cocok dengan filter.' : 'Belum ada data hari libur.' ?>
              </td>
            </tr>
          <?php endif ?>
        </tbody>
      </table>
    <?php else: ?>
      <table class="table table-hover table-bordered align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th style="width: 40px;" class="text-center">
              <input type="checkbox" class="form-check-input" id="checkAllHolidays" aria-label="Pilih semua">
            </th>
            <th style="width: 50px;">#</th>
            <th style="width: 180px;">Tanggal</th>
            <th>Keterangan</th>
            <th style="width: 160px;" class="text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($holidays)):
            $no = 1 + ($page - 1) * $perPage;
            foreach ($holidays as $h): ?>
            <tr>
              <td class="text-center">
                <input
                  type="checkbox"
                  class="form-check-input holiday-check"
                  data-ids="<?= (int) $h['id'] ?>"
                  data-count="1"
                  aria-label="Pilih <?= esc($h['description']) ?>"
                >
              </td>
              <td><?= $no++ ?></td>
              <td><?= esc($formatShortDate($h['date'])) ?></td>
              <td><?= esc($h['description']) ?></td>
              <td class="text-center">
                <a href="<?= base_url('admin/holidays/edit/' . (int) $h['id']) ?>" class="btn btn-sm btn-warning">
                  <i class="bi bi-pencil"></i> Edit
                </a>
                <button
                  type="button"
                  class="btn btn-sm btn-danger btn-delete-single ms-1"
                  data-id="<?= (int) $h['id'] ?>"
                  data-label="<?= esc(date('d-m-Y', strtotime($h['date'])) . ' - ' . $h['description']) ?>"
                >
                  <i class="bi bi-trash"></i> Hapus
                </button>
              </td>
            </tr>
          <?php endforeach; else: ?>
            <tr>
              <td colspan="5" class="text-center text-muted py-4">
                <i class="bi bi-calendar-x fs-4 d-block mb-1"></i>
                <?= $hasActiveFilter ? 'Tidak ada hari libur yang cocok dengan filter.' : 'Belum ada data hari libur.' ?>
              </td>
            </tr>
          <?php endif ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<div class="mt-3">
  <?= $pager->links('default', 'bootstrap') ?>
</div>

<!-- Form tersembunyi untuk hapus satuan & hapus massal (menghindari nested form) -->
<form id="formSingleDelete" method="post" class="d-none">
  <?= csrf_field() ?>
  <input type="hidden" name="filter_year" value="<?= esc($filters['year']) ?>">
  <input type="hidden" name="filter_month" value="<?= esc($filters['month']) ?>">
  <input type="hidden" name="filter_q" value="<?= esc($filters['q']) ?>">
  <input type="hidden" name="filter_view" value="<?= esc($viewMode) ?>">
</form>

<form id="formBulkDelete" method="post" action="<?= base_url('admin/holidays/bulk-delete') ?>" class="d-none">
  <?= csrf_field() ?>
  <input type="hidden" name="filter_year" value="<?= esc($filters['year']) ?>">
  <input type="hidden" name="filter_month" value="<?= esc($filters['month']) ?>">
  <input type="hidden" name="filter_q" value="<?= esc($filters['q']) ?>">
  <input type="hidden" name="filter_view" value="<?= esc($viewMode) ?>">
  <div id="bulkIdsContainer"></div>
</form>

<!-- Modal Sync Hari Libur -->
<div class="modal fade" id="modalSyncHoliday" tabindex="-1" aria-labelledby="modalSyncHolidayLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="<?= base_url('admin/holidays/sync') ?>" method="post">
        <?= csrf_field() ?>
        <div class="modal-header">
          <h5 class="modal-title" id="modalSyncHolidayLabel">
            <i class="bi bi-arrow-repeat text-success me-1"></i>Sync Hari Libur Nasional
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <p class="text-muted small">
            Fitur ini akan mengimpor data Hari Libur Nasional &amp; Cuti Bersama secara otomatis dari
            <strong>APIHariLibur_V2</strong> (Google Calendar / Pemerintah).
          </p>
          <div class="mb-3">
            <label for="sync_year" class="form-label fw-semibold">Pilih Tahun</label>
            <select name="year" id="sync_year" class="form-select" required>
              <?php
                $currentY = (int) date('Y');
                for ($y = $currentY - 1; $y <= $currentY + 2; $y++):
              ?>
                <option value="<?= $y ?>" <?= $y === $currentY ? 'selected' : '' ?>><?= $y ?></option>
              <?php endfor; ?>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-success">Mulai Sync</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
(function () {
  const deleteBaseUrl     = <?= json_encode(base_url('admin/holidays/delete/')) ?>;
  const checkAllEl        = document.getElementById('checkAllHolidays');
  const bulkBar           = document.getElementById('bulkBar');
  const bulkCountEl       = document.getElementById('bulkSelectedCount');
  const btnBulkDelete     = document.getElementById('btnBulkDelete');
  const btnClearSelection = document.getElementById('btnClearSelection');
  const formSingleDelete  = document.getElementById('formSingleDelete');
  const formBulkDelete    = document.getElementById('formBulkDelete');
  const bulkIdsContainer  = document.getElementById('bulkIdsContainer');

  function getRowCheckboxes() {
    return Array.from(document.querySelectorAll('.holiday-check'));
  }

  function getSelectedIds() {
    const idSet = new Set();
    getRowCheckboxes().forEach(cb => {
      if (cb.checked && cb.dataset.ids) {
        cb.dataset.ids.split(',').forEach(raw => {
          const id = raw.trim();
          if (/^\d+$/.test(id)) idSet.add(id);
        });
      }
    });
    return Array.from(idSet);
  }

  function syncBulkUi() {
    const boxes = getRowCheckboxes();
    const checkedBoxes = boxes.filter(cb => cb.checked);
    const ids = getSelectedIds();

    if (bulkCountEl) bulkCountEl.textContent = String(ids.length);
    if (bulkBar) {
      if (ids.length > 0) {
        bulkBar.classList.remove('d-none');
        bulkBar.classList.add('d-flex');
      } else {
        bulkBar.classList.add('d-none');
        bulkBar.classList.remove('d-flex');
      }
    }
    if (checkAllEl) {
      checkAllEl.checked = boxes.length > 0 && checkedBoxes.length === boxes.length;
      checkAllEl.indeterminate = checkedBoxes.length > 0 && checkedBoxes.length < boxes.length;
    }
  }

  function submitBulkIds(ids) {
    bulkIdsContainer.innerHTML = '';
    ids.forEach(id => {
      const input = document.createElement('input');
      input.type = 'hidden';
      input.name = 'ids[]';
      input.value = id;
      bulkIdsContainer.appendChild(input);
    });
    formBulkDelete.submit();
  }

  if (checkAllEl) {
    checkAllEl.addEventListener('change', function () {
      getRowCheckboxes().forEach(cb => { cb.checked = checkAllEl.checked; });
      syncBulkUi();
    });
  }

  document.addEventListener('change', function (e) {
    if (e.target && e.target.classList.contains('holiday-check')) {
      syncBulkUi();
    }
  });

  if (btnClearSelection) {
    btnClearSelection.addEventListener('click', function () {
      getRowCheckboxes().forEach(cb => { cb.checked = false; });
      syncBulkUi();
    });
  }

  if (btnBulkDelete) {
    btnBulkDelete.addEventListener('click', function () {
      const ids = getSelectedIds();
      if (ids.length === 0) return;
      if (confirm(`Yakin ingin menghapus ${ids.length} hari libur yang dipilih?`)) {
        submitBulkIds(ids);
      }
    });
  }

  document.addEventListener('click', function (e) {
    const singleBtn = e.target.closest('.btn-delete-single');
    if (singleBtn) {
      const id = singleBtn.dataset.id;
      const label = singleBtn.dataset.label || 'hari libur ini';
      if (id && confirm(`Yakin ingin menghapus ${label}?`)) {
        formSingleDelete.action = deleteBaseUrl + id;
        formSingleDelete.submit();
      }
      return;
    }

    const groupBtn = e.target.closest('.btn-delete-group');
    if (groupBtn) {
      const rawIds = (groupBtn.dataset.ids || '').split(',').map(s => s.trim()).filter(s => /^\d+$/.test(s));
      const label  = groupBtn.dataset.label || `${rawIds.length} hari libur`;
      if (rawIds.length > 0 && confirm(`Yakin ingin menghapus seluruh grup "${label}"?`)) {
        submitBulkIds(rawIds);
      }
    }
  });
})();
</script>

<?= $this->endSection() ?>
