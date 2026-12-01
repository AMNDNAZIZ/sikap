<?php
/**
 * Partial Modal Ekspor Data Siswa ke Excel (.xlsx)
 *
 * Variabel yang diharapkan:
 * - $exportMode: 'admin' | 'wali_kelas'
 * - $exportActionUrl: string (URL POST tujuan)
 * - $exportCatalog: array (dari StudentExportService::getColumnCatalog())
 * - $exportPresets: array (dari StudentExportService::getPresets())
 *
 * Opsional (khusus $exportMode === 'admin'):
 * - $exportPreviewUrl: string
 * - $academicYears: array
 * - $classes: array
 * - $selectedYear: mixed
 * - $selectedClass: mixed
 *
 * Opsional (khusus $exportMode === 'wali_kelas'):
 * - $waliClass: array
 * - $stats: array
 */
$exportMode = $exportMode ?? 'admin';
$isAdminExport = ($exportMode === 'admin');
$defaultColumns = $exportPresets['ringkas']['columns'] ?? ['nisn', 'nis', 'name', 'gender', 'class_name', 'status'];
?>

<!-- Modal Ekspor Data Siswa -->
<div class="modal fade" id="exportStudentModal" tabindex="-1" aria-labelledby="exportStudentModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="exportStudentModalLabel">
          <i class="bi bi-file-earmark-excel me-2"></i>Ekspor Data Siswa ke Excel (.xlsx)
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>

      <form action="<?= esc($exportActionUrl) ?>" method="post" id="exportStudentForm">
        <?= csrf_field() ?>

        <div class="modal-body">
          <?php if ($isAdminExport): ?>
            <!-- Bagian 1: Cakupan Data & Struktur Sheet (Admin / TU / Kepsek) -->
            <div class="card border-primary border-opacity-25 bg-light mb-3">
              <div class="card-body py-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                  <h6 class="fw-bold mb-0 text-primary">
                    <i class="bi bi-funnel me-1"></i>1. Cakupan Data &amp; Struktur Sheet
                  </h6>
                  <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2" id="exportPreviewBadge">
                    <i class="bi bi-people me-1"></i>
                    <span id="exportPreviewCountText">Menghitung estimasi data...</span>
                  </span>
                </div>

                <div class="row g-3">
                  <!-- Pilihan Cakupan Siswa -->
                  <div class="col-12 col-lg-6">
                    <label class="form-label fw-semibold small text-uppercase text-muted mb-2">Cakupan Siswa</label>
                    <div class="d-flex flex-column gap-2">
                      <label class="border rounded p-2 bg-white d-flex align-items-start gap-2 mb-0" style="cursor:pointer;">
                        <input class="form-check-input mt-1 export-scope-radio" type="radio" name="scope" value="active" checked>
                        <span>
                          <strong class="d-block">Siswa Aktif Saja</strong>
                          <small class="text-muted">Mengekspor siswa berstatus aktif pada tahun ajaran / kelas terpilih.</small>
                        </span>
                      </label>
                      <label class="border rounded p-2 bg-white d-flex align-items-start gap-2 mb-0" style="cursor:pointer;">
                        <input class="form-check-input mt-1 export-scope-radio" type="radio" name="scope" value="all">
                        <span>
                          <strong class="d-block">Semua Siswa (termasuk Mutasi &amp; Alumni)</strong>
                          <small class="text-muted">Seluruh data siswa unik (1 siswa = 1 baris dari riwayat terakhir, anti duplikat).</small>
                        </span>
                      </label>
                    </div>
                  </div>

                  <!-- Pilihan Struktur Sheet -->
                  <div class="col-12 col-lg-6">
                    <label class="form-label fw-semibold small text-uppercase text-muted mb-2">Struktur Sheet Excel</label>
                    <div class="d-flex flex-column gap-2" id="sheetModeContainer">
                      <label class="border rounded p-2 bg-white d-flex align-items-start gap-2 mb-0" style="cursor:pointer;">
                        <input class="form-check-input mt-1" type="radio" name="sheet_mode" value="combined" id="sheetModeCombined" checked>
                        <span>
                          <strong class="d-block">1 Sheet Gabungan</strong>
                          <small class="text-muted">Seluruh siswa ditampilkan dalam satu lembar kerja, urut per kelas &amp; nama.</small>
                        </span>
                      </label>
                      <label class="border rounded p-2 bg-white d-flex align-items-start gap-2 mb-0" style="cursor:pointer;">
                        <input class="form-check-input mt-1" type="radio" name="sheet_mode" value="per_class" id="sheetModePerClass">
                        <span>
                          <strong class="d-block">Pisah Sheet per Kelas Aktif</strong>
                          <small class="text-muted">Setiap kelas aktif menjadi 1 tab tersendiri. Siswa non-aktif/alumni (bila dipilih) masuk tab terpisah.</small>
                        </span>
                      </label>
                    </div>
                  </div>

                  <!-- Filter Opsional Khusus Mode Siswa Aktif -->
                  <div class="col-12" id="activeFiltersRow">
                    <div class="row g-2 pt-2 border-top">
                      <div class="col-12 col-md-6">
                        <label for="exportAcademicYear" class="form-label small fw-semibold mb-1">Tahun Ajaran</label>
                        <select name="academic_year_id" id="exportAcademicYear" class="form-select form-select-sm">
                          <option value="all" <?= ($selectedYear ?? '') === 'all' ? 'selected' : '' ?>>Semua Tahun Ajaran</option>
                          <?php foreach (($academicYears ?? []) as $year): ?>
                            <option value="<?= (int) $year['id'] ?>" <?= (string) ($selectedYear ?? '') === (string) $year['id'] ? 'selected' : '' ?>>
                              <?= esc($year['year']) ?> <?= !empty($year['is_active']) ? '(Aktif)' : '' ?>
                            </option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                      <div class="col-12 col-md-6">
                        <label for="exportClassId" class="form-label small fw-semibold mb-1">Filter Kelas (Opsional)</label>
                        <select name="class_id" id="exportClassId" class="form-select form-select-sm">
                          <option value="">Semua Kelas Aktif</option>
                          <?php foreach (($classes ?? []) as $class): ?>
                            <option value="<?= (int) $class['id'] ?>" <?= (string) ($selectedClass ?? '') === (string) $class['id'] ? 'selected' : '' ?>>
                              <?= esc($class['name']) ?>
                            </option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          <?php else: ?>
            <!-- Info Cakupan Terkunci untuk Guru / Wali Kelas -->
            <div class="alert alert-info d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 mb-3">
              <div>
                <i class="bi bi-shield-check me-2"></i>
                <strong>Cakupan Ekspor:</strong> Siswa aktif kelas binaan Anda —
                <span class="badge bg-primary"><?= esc($waliClass['name'] ?? '-') ?></span>
              </div>
              <span class="badge bg-white text-primary border">
                Total: <?= (int) ($stats['total'] ?? 0) ?> siswa
              </span>
            </div>
          <?php endif; ?>

          <!-- Bagian 2: Pilihan Kolom Data -->
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <h6 class="fw-bold mb-0 text-primary">
              <i class="bi bi-list-check me-1"></i><?= $isAdminExport ? '2. ' : '' ?>Pilih Data / Kolom yang Akan Diambil
            </h6>
            <span class="badge bg-secondary" id="selectedColumnsBadge">Terpilih: 0 kolom</span>
          </div>

          <!-- Tombol Preset Cepat -->
          <div class="d-flex flex-wrap gap-2 mb-3">
            <?php foreach ($exportPresets as $presetKey => $preset): ?>
              <button type="button"
                      class="btn btn-outline-primary btn-sm export-preset-btn"
                      data-columns="<?= esc(json_encode($preset['columns']), 'attr') ?>">
                <?php if ($presetKey === 'semua'): ?>
                  <i class="bi bi-check-all me-1"></i>
                <?php elseif ($presetKey === 'biodata_ortu'): ?>
                  <i class="bi bi-people me-1"></i>
                <?php else: ?>
                  <i class="bi bi-card-list me-1"></i>
                <?php endif; ?>
                <?= esc($preset['label']) ?>
              </button>
            <?php endforeach; ?>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="exportClearAllBtn">
              <i class="bi bi-x-circle me-1"></i>Kosongkan Pilihan
            </button>
          </div>

          <!-- Grid Kategori Kolom -->
          <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
            <?php foreach ($exportCatalog as $groupKey => $group): ?>
              <div class="col">
                <div class="card h-100 border shadow-sm">
                  <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                    <span class="fw-semibold small">
                      <i class="bi <?= esc($group['icon']) ?> me-1 text-primary"></i><?= esc($group['label']) ?>
                    </span>
                    <div class="form-check form-check-inline mb-0 me-0">
                      <input class="form-check-input export-group-toggle"
                             type="checkbox"
                             id="groupToggle_<?= esc($groupKey) ?>"
                             data-group="<?= esc($groupKey) ?>"
                             title="Pilih semua kolom di kategori ini">
                      <label class="form-check-label small text-muted" for="groupToggle_<?= esc($groupKey) ?>">Semua</label>
                    </div>
                  </div>
                  <div class="card-body py-2 px-3">
                    <?php foreach ($group['columns'] as $colKey => $colMeta): ?>
                      <?php $isChecked = in_array($colKey, $defaultColumns, true); ?>
                      <div class="form-check mb-1">
                        <input class="form-check-input export-col-checkbox"
                               type="checkbox"
                               name="columns[]"
                               value="<?= esc($colKey) ?>"
                               id="exportCol_<?= esc($colKey) ?>"
                               data-group="<?= esc($groupKey) ?>"
                               <?= $isChecked ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="exportCol_<?= esc($colKey) ?>">
                          <?= esc($colMeta['label']) ?>
                        </label>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="alert alert-warning py-2 px-3 small mt-3 mb-0">
            <i class="bi bi-info-circle me-1"></i>
            Kolom <strong>NISN, NIK, dan Nomor HP</strong> otomatis diformat sebagai teks agar angka tidak terpotong di Excel.
            Data kredensial login siswa dikecualikan demi keamanan.
          </div>
        </div>

        <div class="modal-footer justify-content-between">
          <small class="text-muted">File akan diunduh dalam format Microsoft Excel (<code>.xlsx</code>).</small>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-success fw-semibold" id="exportSubmitBtn">
              <i class="bi bi-download me-1"></i>Unduh Excel (.xlsx)
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const modalEl = document.getElementById('exportStudentModal');
  if (!modalEl) return;

  const formEl = document.getElementById('exportStudentForm');
  const colCheckboxes = Array.from(modalEl.querySelectorAll('.export-col-checkbox'));
  const groupToggles = Array.from(modalEl.querySelectorAll('.export-group-toggle'));
  const presetBtns = Array.from(modalEl.querySelectorAll('.export-preset-btn'));
  const clearAllBtn = document.getElementById('exportClearAllBtn');
  const selectedBadge = document.getElementById('selectedColumnsBadge');

  function syncSelectionState() {
    const checkedCount = colCheckboxes.filter(cb => cb.checked).length;
    if (selectedBadge) {
      selectedBadge.textContent = 'Terpilih: ' + checkedCount + ' kolom';
      selectedBadge.className = checkedCount > 0 ? 'badge bg-primary' : 'badge bg-danger';
    }

    groupToggles.forEach(toggle => {
      const grp = toggle.dataset.group;
      const grpBoxes = colCheckboxes.filter(cb => cb.dataset.group === grp);
      const grpChecked = grpBoxes.filter(cb => cb.checked).length;
      toggle.checked = grpBoxes.length > 0 && grpChecked === grpBoxes.length;
      toggle.indeterminate = grpChecked > 0 && grpChecked < grpBoxes.length;
    });
  }

  colCheckboxes.forEach(cb => cb.addEventListener('change', syncSelectionState));

  groupToggles.forEach(toggle => {
    toggle.addEventListener('change', function () {
      const grp = this.dataset.group;
      const checked = this.checked;
      colCheckboxes
        .filter(cb => cb.dataset.group === grp)
        .forEach(cb => { cb.checked = checked; });
      syncSelectionState();
    });
  });

  presetBtns.forEach(btn => {
    btn.addEventListener('click', function () {
      try {
        const cols = JSON.parse(this.dataset.columns || '[]');
        const colSet = new Set(cols);
        colCheckboxes.forEach(cb => { cb.checked = colSet.has(cb.value); });
        syncSelectionState();
      } catch (e) {
        // ignore parse error
      }
    });
  });

  if (clearAllBtn) {
    clearAllBtn.addEventListener('click', function () {
      colCheckboxes.forEach(cb => { cb.checked = false; });
      syncSelectionState();
    });
  }

  if (formEl) {
    formEl.addEventListener('submit', function (e) {
      const checkedCount = colCheckboxes.filter(cb => cb.checked).length;
      if (checkedCount === 0) {
        e.preventDefault();
        alert('Pilih minimal 1 kolom data sebelum mengekspor ke Excel.');
      }
    });
  }

  <?php if ($isAdminExport): ?>
  const scopeRadios = Array.from(modalEl.querySelectorAll('.export-scope-radio'));
  const activeFiltersRow = document.getElementById('activeFiltersRow');
  const yearSelect = document.getElementById('exportAcademicYear');
  const classSelect = document.getElementById('exportClassId');
  const sheetModeCombined = document.getElementById('sheetModeCombined');
  const sheetModePerClass = document.getElementById('sheetModePerClass');
  const previewCountText = document.getElementById('exportPreviewCountText');
  const previewUrl = <?= json_encode($exportPreviewUrl ?? base_url('admin/students/export-preview-count')) ?>;

  function updateAdminFilterVisibility() {
    const selectedScope = (scopeRadios.find(r => r.checked) || {}).value || 'active';
    if (activeFiltersRow) {
      activeFiltersRow.style.display = selectedScope === 'active' ? '' : 'none';
    }

    // Jika filter 1 kelas spesifik dipilih pada mode aktif, otomatis arahkan ke 1 sheet gabungan
    const singleClassSelected = selectedScope === 'active' && classSelect && classSelect.value !== '';
    if (sheetModePerClass) {
      sheetModePerClass.disabled = singleClassSelected;
      if (singleClassSelected && sheetModeCombined) {
        sheetModeCombined.checked = true;
      }
    }
  }

  let previewTimer = null;
  function fetchPreviewCount() {
    if (!previewCountText) return;
    const selectedScope = (scopeRadios.find(r => r.checked) || {}).value || 'active';
    const params = new URLSearchParams();
    params.set('scope', selectedScope);
    if (selectedScope === 'active') {
      if (yearSelect && yearSelect.value) params.set('academic_year_id', yearSelect.value);
      if (classSelect && classSelect.value) params.set('class_id', classSelect.value);
    }

    previewCountText.textContent = 'Menghitung...';
    fetch(previewUrl + '?' + params.toString(), {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
      .then(res => res.json())
      .then(data => {
        const total = typeof data.count === 'number' ? data.count : 0;
        previewCountText.textContent = 'Estimasi: ' + total.toLocaleString('id-ID') + ' siswa';
      })
      .catch(() => {
        previewCountText.textContent = 'Siap diekspor';
      });
  }

  function schedulePreviewRefresh() {
    updateAdminFilterVisibility();
    clearTimeout(previewTimer);
    previewTimer = setTimeout(fetchPreviewCount, 180);
  }

  scopeRadios.forEach(r => r.addEventListener('change', schedulePreviewRefresh));
  if (yearSelect) yearSelect.addEventListener('change', schedulePreviewRefresh);
  if (classSelect) classSelect.addEventListener('change', schedulePreviewRefresh);

  modalEl.addEventListener('shown.bs.modal', function () {
    syncSelectionState();
    schedulePreviewRefresh();
  });
  <?php else: ?>
  modalEl.addEventListener('shown.bs.modal', syncSelectionState);
  <?php endif; ?>

  syncSelectionState();
});
</script>
