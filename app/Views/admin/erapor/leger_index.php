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
              <td class="fw-semibold">
                <?= esc($cls['name']) ?>
                <?php if ((int)($cls['is_active'] ?? 1) === 0): ?>
                  <span class="badge bg-secondary ms-1">Arsip</span>
                <?php endif; ?>
              </td>
              <td>
                <?= !empty($cls['wali_name']) ? esc($cls['wali_name']) : '<span class="text-muted">-</span>' ?>
                <?php if (!empty($cls['is_archive_signer'])): ?>
                  <span class="badge bg-info text-dark ms-1" title="Diambil dari arsip tahun ajaran ini">Arsip</span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <div class="d-inline-flex gap-1 flex-wrap justify-content-end">
                  <?php if ($roleId === 1): ?>
                    <button type="button"
                            class="btn btn-sm btn-outline-secondary btn-edit-archive"
                            data-class-id="<?= $cls['id'] ?>"
                            data-class-name="<?= esc($cls['name'], 'attr') ?>"
                            data-wali-id="<?= esc($cls['archive_ganjil']['wali_teacher_id'] ?? $cls['teacher_id'] ?? 0) ?>"
                            data-wali-name="<?= esc($cls['archive_ganjil']['wali_name'] ?? $cls['wali_name'] ?? '', 'attr') ?>"
                            data-wali-nip="<?= esc($cls['archive_ganjil']['wali_nip'] ?? '', 'attr') ?>"
                            data-kepsek-name="<?= esc($cls['archive_ganjil']['principal_name'] ?? $defaultPrincipalName ?? '', 'attr') ?>"
                            data-kepsek-nip="<?= esc($cls['archive_ganjil']['principal_nip'] ?? $defaultPrincipalNip ?? '', 'attr') ?>"
                            data-bs-toggle="modal"
                            data-bs-target="#modalArchiveSigner">
                      <i class="bi bi-pencil-square me-1"></i> Wali/Kepsek
                    </button>
                  <?php endif; ?>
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

<?php if ($roleId === 1): ?>
  <!-- Modal Edit Penanda Tangan Leger Historis -->
  <div class="modal fade" id="modalArchiveSigner" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <form action="<?= site_url('admin/erapor/save-leger-archive') ?>" method="post" class="modal-content">
        <?= csrf_field() ?>
        <input type="hidden" name="academic_year_id" value="<?= esc($yearId) ?>">
        <input type="hidden" name="class_id" id="arch_class_id">

        <div class="modal-header">
          <h5 class="modal-title">✍️ Atur Wali Kelas &amp; Kepala Sekolah — <span id="arch_class_label"></span></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold">Semester</label>
            <select name="semester" class="form-select form-select-sm">
              <option value="ganjil">Semester 1 (Ganjil)</option>
              <option value="genap">Semester 2 (Genap)</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Wali Kelas pada Tahun Ajaran Ini</label>
            <select name="wali_teacher_id" id="arch_wali_teacher_id" class="form-select form-select-sm mb-2">
              <option value="0">-- Pilih Guru dari Sistem --</option>
              <?php foreach (($teachers ?? []) as $t): ?>
                <option value="<?= $t['id'] ?>"><?= esc($t['name']) ?><?= !empty($t['nip']) ? ' (NIP: ' . esc($t['nip']) . ')' : '' ?></option>
              <?php endforeach; ?>
            </select>
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" name="wali_manual" value="1" id="arch_wali_manual">
              <label class="form-check-label small" for="arch_wali_manual">Input Manual (Guru sudah pensiun / mutasi)</label>
            </div>
            <div id="arch_wali_manual_box" class="row g-2" style="display:none;">
              <div class="col-7">
                <input type="text" name="wali_name" id="arch_wali_name" class="form-control form-control-sm" placeholder="Nama Wali Kelas">
              </div>
              <div class="col-5">
                <input type="text" name="wali_nip" id="arch_wali_nip" class="form-control form-control-sm" placeholder="NIP">
              </div>
            </div>
          </div>
          <div class="mb-2">
            <label class="form-label fw-semibold">Kepala Sekolah pada Tahun Ajaran Ini</label>
            <div class="row g-2">
              <div class="col-7">
                <input type="text" name="principal_name" id="arch_kepsek_name" class="form-control form-control-sm" placeholder="Nama Kepala Sekolah">
              </div>
              <div class="col-5">
                <input type="text" name="principal_nip" id="arch_kepsek_nip" class="form-control form-control-sm" placeholder="NIP">
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary btn-sm">💾 Simpan Penanda Tangan</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    (function() {
      var chk = document.getElementById('arch_wali_manual');
      var box = document.getElementById('arch_wali_manual_box');
      var sel = document.getElementById('arch_wali_teacher_id');
      if (chk && box && sel) {
        chk.addEventListener('change', function() {
          box.style.display = this.checked ? '' : 'none';
          sel.disabled = this.checked;
        });
      }
      document.querySelectorAll('.btn-edit-archive').forEach(function(btn) {
        btn.addEventListener('click', function() {
          document.getElementById('arch_class_id').value = this.getAttribute('data-class-id') || '';
          document.getElementById('arch_class_label').textContent = this.getAttribute('data-class-name') || '';
          var wid = parseInt(this.getAttribute('data-wali-id') || '0', 10);
          var wname = this.getAttribute('data-wali-name') || '';
          var wnip = this.getAttribute('data-wali-nip') || '';
          document.getElementById('arch_wali_name').value = wname;
          document.getElementById('arch_wali_nip').value = wnip;
          document.getElementById('arch_kepsek_name').value = this.getAttribute('data-kepsek-name') || '';
          document.getElementById('arch_kepsek_nip').value = this.getAttribute('data-kepsek-nip') || '';
          if (wid > 0) {
            sel.value = wid;
            chk.checked = false;
            box.style.display = 'none';
            sel.disabled = false;
          } else if (wname !== '') {
            sel.value = 0;
            chk.checked = true;
            box.style.display = '';
            sel.disabled = true;
          } else {
            sel.value = 0;
            chk.checked = false;
            box.style.display = 'none';
            sel.disabled = false;
          }
        });
      });
    })();
  </script>
<?php endif; ?>

<?= $this->endSection() ?>
