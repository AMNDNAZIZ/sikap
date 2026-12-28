<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<?php
  $schoolDaysVal   = (int) ($schoolDays ?? 5);
  $weekendLabel    = $schoolDaysVal === 6 ? 'Minggu' : 'Sabtu & Minggu';
  $maxRange        = (int) ($maxRangeDays ?? 120);
  $oldSkipWeekend  = old('skip_weekends');
  $skipChecked     = $oldSkipWeekend === null ? true : ($oldSkipWeekend === '1');
  $dupAction       = old('duplicate_action', 'skip') === 'overwrite' ? 'overwrite' : 'skip';
  $existingDateArr = array_values($existingDates ?? []);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h4 class="mb-0"><i class="bi bi-calendar-plus text-primary me-2"></i>Tambah Hari Libur</h4>
    <small class="text-muted">Isi satu tanggal atau rentang tanggal sekaligus (misal: libur semester, cuti bersama, Idul Fitri).</small>
  </div>
  <a href="<?= base_url('admin/holidays') ?>" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-arrow-left me-1"></i>Kembali
  </a>
</div>

<?php if (session()->getFlashdata('error')): ?>
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc(session()->getFlashdata('error')) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endif ?>

<div class="card shadow-sm border-0">
  <div class="card-body">
    <form method="post" action="<?= base_url('admin/holidays/store') ?>" id="formHolidayCreate">
      <?= csrf_field() ?>

      <div class="row g-3 mb-3">
        <div class="col-12 col-md-6">
          <label for="dateStart" class="form-label fw-semibold">Tanggal Mulai <span class="text-danger">*</span></label>
          <input
            type="date"
            name="date"
            id="dateStart"
            class="form-control"
            value="<?= esc(old('date', date('Y-m-d'))) ?>"
            required
          >
        </div>
        <div class="col-12 col-md-6">
          <label for="dateEnd" class="form-label fw-semibold">
            Tanggal Selesai <span class="text-muted fw-normal small">(opsional)</span>
          </label>
          <input
            type="date"
            name="end_date"
            id="dateEnd"
            class="form-control"
            value="<?= esc(old('end_date', '')) ?>"
          >
          <div class="form-text">Kosongkan jika hanya libur 1 hari. Maksimal <?= $maxRange ?> hari per sekali simpan.</div>
        </div>
      </div>

      <div class="mb-3">
        <label for="holidayDescription" class="form-label fw-semibold">Keterangan <span class="text-danger">*</span></label>
        <input
          type="text"
          name="description"
          id="holidayDescription"
          class="form-control"
          maxlength="255"
          placeholder="Contoh: Libur Semester Ganjil, Cuti Bersama Idul Fitri"
          value="<?= esc(old('description', '')) ?>"
          required
        >
      </div>

      <div class="row g-3 mb-3">
        <div class="col-12 col-md-6">
          <div class="border rounded p-3 h-100 bg-light-subtle">
            <div class="form-check form-switch mb-1">
              <input
                class="form-check-input"
                type="checkbox"
                role="switch"
                id="skipWeekends"
                name="skip_weekends"
                value="1"
                <?= $skipChecked ? 'checked' : '' ?>
              >
              <label class="form-check-label fw-semibold" for="skipWeekends">
                Lewati akhir pekan otomatis
              </label>
            </div>
            <div class="small text-muted">
              Mengikuti pengaturan Tahun Pelajaran aktif (<strong><?= $schoolDaysVal ?> hari sekolah</strong>):
              <strong><?= esc($weekendLabel) ?></strong> tidak perlu disimpan sebagai baris hari libur.
            </div>
          </div>
        </div>

        <div class="col-12 col-md-6">
          <div class="border rounded p-3 h-100 bg-light-subtle">
            <div class="fw-semibold mb-2">Jika tanggal sudah terdaftar:</div>
            <div class="form-check">
              <input
                class="form-check-input"
                type="radio"
                name="duplicate_action"
                id="dupSkip"
                value="skip"
                <?= $dupAction === 'skip' ? 'checked' : '' ?>
              >
              <label class="form-check-label small" for="dupSkip">
                Lewati tanggal yang sudah ada <span class="text-muted">(disarankan)</span>
              </label>
            </div>
            <div class="form-check mt-1">
              <input
                class="form-check-input"
                type="radio"
                name="duplicate_action"
                id="dupOverwrite"
                value="overwrite"
                <?= $dupAction === 'overwrite' ? 'checked' : '' ?>
              >
              <label class="form-check-label small" for="dupOverwrite">
                Perbarui keterangannya dengan input baru
              </label>
            </div>
          </div>
        </div>
      </div>

      <!-- Pratinjau Real-time -->
      <div id="previewBox" class="alert alert-info d-flex align-items-start gap-2 mb-3" role="status">
        <i class="bi bi-info-circle-fill mt-1"></i>
        <div id="previewText" class="small mb-0">Pilih tanggal mulai (dan selesai bila lebih dari 1 hari) untuk melihat ringkasan.</div>
      </div>

      <div class="d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-primary" id="btnSubmitHoliday">
          <i class="bi bi-save me-1"></i>Simpan Hari Libur
        </button>
        <a href="<?= base_url('admin/holidays') ?>" class="btn btn-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>

<script>
(function () {
  const SCHOOL_DAYS = <?= (int) $schoolDaysVal ?>;
  const MAX_RANGE   = <?= (int) $maxRange ?>;
  const EXISTING    = new Set(<?= json_encode($existingDateArr, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>);

  const dateStartEl    = document.getElementById('dateStart');
  const dateEndEl      = document.getElementById('dateEnd');
  const skipWeekendsEl = document.getElementById('skipWeekends');
  const dupSkipEl      = document.getElementById('dupSkip');
  const dupOverwriteEl = document.getElementById('dupOverwrite');
  const previewBox     = document.getElementById('previewBox');
  const previewText    = document.getElementById('previewText');
  const submitBtn      = document.getElementById('btnSubmitHoliday');

  function parseYmd(str) {
    if (!str || !/^\d{4}-\d{2}-\d{2}$/.test(str)) return null;
    const [y, m, d] = str.split('-').map(Number);
    const dt = new Date(Date.UTC(y, m - 1, d));
    if (dt.getUTCFullYear() !== y || dt.getUTCMonth() !== m - 1 || dt.getUTCDate() !== d) return null;
    return dt;
  }

  function formatYmd(dt) {
    const y = dt.getUTCFullYear();
    const m = String(dt.getUTCMonth() + 1).padStart(2, '0');
    const d = String(dt.getUTCDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
  }

  function formatIndo(dt) {
    const d = String(dt.getUTCDate()).padStart(2, '0');
    const m = String(dt.getUTCMonth() + 1).padStart(2, '0');
    return `${d}-${m}-${dt.getUTCFullYear()}`;
  }

  function isWeekend(dt) {
    const day = dt.getUTCDay(); // 0=Sun, 6=Sat
    if (SCHOOL_DAYS === 6) return day === 0;
    return day === 0 || day === 6;
  }

  function setAlert(type, html, disableSubmit) {
    previewBox.className = `alert alert-${type} d-flex align-items-start gap-2 mb-3`;
    const icon = previewBox.querySelector('i');
    if (icon) {
      icon.className = type === 'danger'
        ? 'bi bi-exclamation-triangle-fill mt-1'
        : type === 'warning'
          ? 'bi bi-exclamation-circle-fill mt-1'
          : type === 'success'
            ? 'bi bi-check-circle-fill mt-1'
            : 'bi bi-info-circle-fill mt-1';
    }
    previewText.innerHTML = html;
    submitBtn.disabled = !!disableSubmit;
  }

  function updatePreview() {
    const startDt = parseYmd(dateStartEl.value);
    if (!startDt) {
      setAlert('info', 'Pilih tanggal mulai untuk melihat ringkasan.', false);
      return;
    }

    const endRaw = dateEndEl.value.trim();
    const endDt  = endRaw === '' ? new Date(startDt.getTime()) : parseYmd(endRaw);

    if (!endDt) {
      setAlert('danger', 'Format tanggal selesai tidak valid.', true);
      return;
    }

    if (endDt < startDt) {
      setAlert('danger', '<strong>Tanggal selesai tidak boleh lebih awal</strong> dari tanggal mulai.', true);
      return;
    }

    const totalDays = Math.round((endDt - startDt) / 86400000) + 1;
    if (totalDays > MAX_RANGE) {
      setAlert('danger', `Rentang tanggal terlalu panjang (<strong>${totalDays} hari</strong>). Maksimal <strong>${MAX_RANGE} hari</strong> per sekali simpan.`, true);
      return;
    }

    const skipWk    = skipWeekendsEl.checked;
    const overwrite = dupOverwriteEl.checked;

    let weekendSkipped = 0;
    let existingCount  = 0;
    let newCount       = 0;

    const cursor = new Date(startDt.getTime());
    while (cursor <= endDt) {
      if (skipWk && isWeekend(cursor)) {
        weekendSkipped++;
      } else {
        if (EXISTING.has(formatYmd(cursor))) {
          existingCount++;
        } else {
          newCount++;
        }
      }
      cursor.setUTCDate(cursor.getUTCDate() + 1);
    }

    const effectiveTotal = newCount + (overwrite ? existingCount : 0);
    const rangeLabel = totalDays === 1
      ? `<strong>${formatIndo(startDt)}</strong> (1 hari)`
      : `<strong>${formatIndo(startDt)} s/d ${formatIndo(endDt)}</strong> (${totalDays} hari kalender)`;

    if (newCount === 0 && existingCount === 0) {
      setAlert('warning', `${rangeLabel}: seluruh tanggal jatuh pada akhir pekan. Hapus centang <em>Lewati akhir pekan</em> bila tetap ingin menyimpannya.`, true);
      return;
    }

    const parts = [];
    if (weekendSkipped > 0) parts.push(`${weekendSkipped} akhir pekan dilewati`);
    if (existingCount > 0) {
      parts.push(overwrite
        ? `${existingCount} tanggal sudah ada akan diperbarui`
        : `${existingCount} tanggal sudah ada akan dilewati`);
    }

    const summary = effectiveTotal === 0
      ? `Semua tanggal pada rentang tersebut sudah terdaftar (tidak ada perubahan yang akan dilakukan).`
      : `<strong>${newCount}</strong> hari baru akan ditambahkan`
        + (overwrite && existingCount > 0 ? ` dan <strong>${existingCount}</strong> hari diperbarui` : '')
        + `.`;

    const details = parts.length > 0 ? `<br><span class="text-muted">${parts.join(' &bull; ')}</span>` : '';
    const alertType = effectiveTotal === 0 ? 'warning' : 'success';

    setAlert(alertType, `Periode ${rangeLabel}: ${summary}${details}`, false);
  }

  dateStartEl.addEventListener('change', function () {
    if (dateEndEl.value && dateEndEl.value < dateStartEl.value) {
      dateEndEl.value = dateStartEl.value;
    }
    dateEndEl.min = dateStartEl.value || '';
    updatePreview();
  });
  dateEndEl.addEventListener('change', updatePreview);
  skipWeekendsEl.addEventListener('change', updatePreview);
  dupSkipEl.addEventListener('change', updatePreview);
  dupOverwriteEl.addEventListener('change', updatePreview);

  if (dateStartEl.value) {
    dateEndEl.min = dateStartEl.value;
  }
  updatePreview();
})();
</script>

<?= $this->endSection() ?>
