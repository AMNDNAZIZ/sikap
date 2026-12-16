<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <div>
    <h4 class="mb-0">📊 Leger Rapor</h4>
    <small class="text-muted">Pilih kelas dan semester untuk melihat atau mencetak leger nilai &amp; rekap absensi.</small>
  </div>
</div>

<?php if (session()->getFlashdata('error')): ?>
  <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
<?php endif; ?>

<!-- Filter Tahun Ajaran -->
<div class="card mb-3 shadow-sm">
  <div class="card-body py-2">
    <form method="get" class="row g-2 align-items-center">
      <div class="col-auto">
        <label class="col-form-label fw-semibold">Tahun Ajaran:</label>
      </div>
      <div class="col-auto">
        <select name="year_id" class="form-select form-select-sm" onchange="this.form.submit()">
          <?php foreach ($years as $y): ?>
            <option value="<?= $y['id'] ?>" <?= $y['id'] == $yearId ? 'selected' : '' ?>>
              <?= esc($y['year']) ?> <?= $y['is_active'] ? '(Aktif)' : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </form>
  </div>
</div>

<?php if (empty($classes)): ?>
  <div class="alert alert-warning">
    <?= $roleId === 3
        ? 'Anda belum terdaftar sebagai Wali Kelas pada kelas aktif mana pun.'
        : 'Belum ada data kelas aktif.' ?>
  </div>
<?php else: ?>
  <div class="card shadow-sm">
    <div class="card-header bg-white fw-bold py-2">
      Daftar Kelas
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th style="width: 56px;">No</th>
            <th>Kelas</th>
            <th>Wali Kelas</th>
            <th class="text-end">Leger Nilai &amp; Absensi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($classes as $idx => $cls): ?>
            <tr>
              <td><?= $idx + 1 ?></td>
              <td class="fw-semibold"><?= esc($cls['name']) ?></td>
              <td><?= !empty($cls['wali_name']) ? esc($cls['wali_name']) : '<span class="text-muted">-</span>' ?></td>
              <td class="text-end">
                <div class="d-inline-flex gap-1 flex-wrap justify-content-end">
                  <a href="<?= site_url("admin/erapor/leger/{$cls['id']}/1?year_id={$yearId}") ?>"
                     class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-table me-1"></i> Semester 1
                  </a>
                  <a href="<?= site_url("admin/erapor/leger/{$cls['id']}/2?year_id={$yearId}") ?>"
                     class="btn btn-sm btn-outline-info">
                    <i class="bi bi-table me-1"></i> Semester 2
                  </a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?= $this->endSection() ?>
