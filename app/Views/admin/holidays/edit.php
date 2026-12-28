<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h4 class="mb-0"><i class="bi bi-pencil-square text-warning me-2"></i>Edit Hari Libur</h4>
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
    <form method="post" action="<?= base_url('admin/holidays/update/' . (int) $holiday['id']) ?>">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label for="editDate" class="form-label fw-semibold">Tanggal <span class="text-danger">*</span></label>
        <input type="date" name="date" id="editDate" class="form-control" value="<?= esc(old('date', $holiday['date'])) ?>" required>
      </div>
      <div class="mb-3">
        <label for="editDescription" class="form-label fw-semibold">Keterangan <span class="text-danger">*</span></label>
        <input type="text" name="description" id="editDescription" class="form-control" maxlength="255" value="<?= esc(old('description', $holiday['description'])) ?>" required>
      </div>
      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-save me-1"></i>Update
        </button>
        <a href="<?= base_url('admin/holidays') ?>" class="btn btn-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>

<?= $this->endSection() ?>
