<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h4 class="mb-0">📋 Pratinjau &amp; Konfirmasi Impor Data Siswa</h4>
    <small class="text-muted">Tipe Impor: <strong><?= $import_type === 'dapodik' ? '🏫 Tarikan Dapodik (.xlsx)' : '📄 Template ESPATA (Manual)' ?></strong></small>
  </div>
  <a href="<?= base_url('admin/students') ?>" class="btn btn-secondary btn-sm">❌ Batal / Kembali</a>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-3">
  <div class="col-md-3">
    <div class="card border-primary bg-primary bg-opacity-10 h-100">
      <div class="card-body py-2 text-center">
        <span class="text-muted small d-block">Total Data Dibaca</span>
        <h3 class="mb-0 text-primary fw-bold"><?= count($students) ?></h3>
        <small class="text-muted" style="font-size:11px;">Baris Excel valid</small>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-success bg-success bg-opacity-10 h-100">
      <div class="card-body py-2 text-center">
        <span class="text-muted small d-block">Status Data Siswa</span>
        <h4 class="mb-0 text-success fw-bold"><?= $new_count ?> <span class="fs-6 fw-normal text-muted">Baru</span> / <?= $update_count ?> <span class="fs-6 fw-normal text-muted">Ada</span></h4>
        <small class="text-muted" style="font-size:11px;">Pencocokan NIK/NISN/NIS</small>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-warning bg-warning bg-opacity-10 h-100">
      <div class="card-body py-2 text-center">
        <span class="text-muted small d-block">Akun Login Siswa</span>
        <h4 class="mb-0 text-dark fw-bold"><?= $new_student_users_count ?? 0 ?> <span class="fs-6 fw-normal text-muted">Akan Dibuat</span></h4>
        <small class="text-muted" style="font-size:11px;"><?= (count($students) - ($new_student_users_count ?? 0)) ?> sudah memiliki akun</small>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-info bg-info bg-opacity-10 h-100">
      <div class="card-body py-2 text-center">
        <span class="text-muted small d-block">Akun Login Orang Tua</span>
        <h4 class="mb-0 text-dark fw-bold"><?= $new_parent_users_count ?? 0 ?> <span class="fs-6 fw-normal text-muted">Akan Dibuat</span></h4>
        <small class="text-muted" style="font-size:11px;"><?= (count($students) - ($new_parent_users_count ?? 0)) ?> sudah memiliki akun</small>
      </div>
    </div>
  </div>
</div>

<form action="<?= base_url('admin/students/confirm-import') ?>" method="post" id="confirm-import-form">
  <?= csrf_field() ?>
  <input type="hidden" name="import_type" value="<?= esc($import_type) ?>">
  <?php
  // Encode data siswa sebagai JSON string agar tidak melebihi max_input_vars PHP
  $studentsJson = json_encode($students, JSON_UNESCAPED_UNICODE);
  ?>
  <input type="hidden" name="students_json" value="<?= esc($studentsJson, 'attr') ?>">

  <?php if (!empty($duplicate_in_file_count)): ?>
    <div class="alert alert-info py-2 small mb-3 shadow-sm">
      <i class="fas fa-filter me-1"></i>
      <strong>Deduplikasi File Excel:</strong> Ditemukan <strong><?= (int)$duplicate_in_file_count ?> baris kembar</strong> di dalam file Excel yang sama dan telah digabungkan otomatis oleh sistem.
    </div>
  <?php endif; ?>

  <?php if (!empty($possible_dup_count)): ?>
    <div class="alert alert-warning border-warning py-2 small mb-3 shadow-sm">
      <i class="fas fa-exclamation-triangle text-danger me-1"></i>
      <strong>Peringatan Kemungkinan Data Kembar:</strong> Terdapat <strong><?= (int)$possible_dup_count ?> siswa berstatus BARU</strong> yang memiliki nama sama dengan siswa terdaftar di ESPATA (identitas NIK/NISN/NIS/Tanggal Lahir belum cocok).
      Baris tersebut <strong>tidak dicentang otomatis</strong> untuk mencegah data ganda. Centang hanya jika itu memang siswa yang berbeda.
    </div>
  <?php endif; ?>

  <!-- Control & Settings Card -->
  <div class="card mb-3 shadow-sm">
    <div class="card-header bg-light">
      <h6 class="mb-0 fw-bold"><i class="fas fa-sliders-h me-1"></i> Pengaturan Sinkronisasi, Tahun Ajaran &amp; Kelas</h6>
    </div>
    <div class="card-body">
      <div class="row g-3 align-items-start mb-3">
        <div class="col-md-6">
          <label class="form-label fw-bold">Tahun Ajaran Target:</label>
          <select name="target_year_id" id="target_year_id" class="form-select" required>
            <?php foreach (($years ?? []) as $y): ?>
              <?php $isAct = (int)($y['is_active'] ?? 0) === 1; ?>
              <option value="<?= $y['id'] ?>" data-active="<?= $isAct ? '1' : '0' ?>" <?= (int)$y['id'] === (int)($target_year_id ?? $active_year_id ?? 0) ? 'selected' : '' ?>>
                <?= esc($y['year']) ?> <?= $isAct ? '(Aktif Sekarang)' : '(Arsip / Tahun Lama)' ?>
              </option>
            <?php endforeach; ?>
          </select>
          <small class="text-muted">Pilih <strong>Tahun Lama</strong> jika sedang mengimpor data Dapodik sebelum sistem digunakan.</small>
        </div>
        <div class="col-md-6" id="archive-status-wrap" style="display:none;">
          <label class="form-label fw-bold">Status Siswa Baru (Alumni) pada Tahun Arsip:</label>
          <select name="archive_default_status" class="form-select">
            <option value="lulus" selected>🎓 Lulus / Alumni (Untuk siswa kelas akhir / sudah tamat)</option>
            <option value="arsip">📁 Arsip Historis (Riwayat kelas sebelumnya)</option>
          </select>
          <small class="text-muted">Siswa yang sudah ada di tahun aktif <strong>tidak akan berubah</strong> kelas aktifnya.</small>
        </div>
      </div>

      <div id="archive-mode-alert" class="alert alert-warning py-2 small mb-3" style="display:none;">
        <i class="fas fa-shield-alt me-1"></i>
        <strong>Mode Arsip Tahun Lama Aktif:</strong> Data siswa dan kelas di tahun berjalan saat ini <strong>aman &amp; tidak akan tertimpa</strong>. Akun login siswa/orang tua baru juga tidak akan dibuat untuk siswa alumni.
      </div>

      <div class="row g-3 align-items-center">
        <div class="col-md-6">
          <label class="form-label fw-bold">Jika Data Siswa Sudah Ada di ESPATA:</label>
          <select name="sync_mode" class="form-select" required>
            <option value="merge" selected>🔀 Merge - Hanya isi field yang masih kosong (Direkomendasikan)</option>
            <option value="update">✏️ Update - Timpa data lama dengan Excel (identitas utama kosong di Excel tetap dijaga)</option>
            <option value="skip">⏭️ Skip - Lewati biodata siswa terdaftar (hanya tambah siswa baru)</option>
          </select>
          <small class="text-muted">Pencocokan ternormalisasi (bebas angka 0 depan &amp; format tanggal Excel): <code>NIK</code> &rarr; <code>NISN</code> &rarr; <code>NIS</code> &rarr; <code>Nama+Tgl Lahir</code></small>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-bold">Kelas Cadangan (Fallback Class):</label>
          <select name="class_id" class="form-select">
            <option value="">-- Otomatis Sesuai Rombel Dapodik --</option>
            <?php foreach (($all_classes ?? $classes) as $c): ?>
              <option value="<?= $c['id'] ?>">
                <?= esc($c['name']) ?><?= (int)($c['is_active'] ?? 1) === 0 ? ' (Arsip)' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
          <small class="text-muted">Digunakan jika kolom Rombel di Excel kosong atau tidak dipetakan</small>
        </div>
      </div>

      <?php if (!empty($unmatched_rombels)): ?>
        <hr class="my-3">
        <div class="alert alert-info py-2 small mb-2">
          <i class="fas fa-sitemap me-1"></i>
          <strong>Pemetaan Rombel Belum Terdaftar:</strong> Ditemukan <?= count($unmatched_rombels) ?> nama rombel di Excel yang belum ada di daftar kelas ESPATA. Anda dapat membuatnya otomatis sebagai <strong>Kelas Arsip (Non-Aktif)</strong> agar tidak mengganggu kelas aktif sekarang.
        </div>
        <div class="row g-2">
          <?php foreach ($unmatched_rombels as $ur): ?>
            <div class="col-md-4">
              <div class="input-group input-group-sm">
                <span class="input-group-text bg-light fw-semibold"><?= esc($ur) ?></span>
                <select name="rombel_mapping[<?= esc($ur, 'attr') ?>]" class="form-select">
                  <option value="auto_archive" selected>➕ Buat Otomatis sebagai Kelas Arsip</option>
                  <option value="">-- Gunakan Kelas Cadangan / Kosongkan --</option>
                  <?php foreach (($all_classes ?? $classes) as $c): ?>
                    <option value="<?= $c['id'] ?>">Petakan ke: <?= esc($c['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <script>
    (function() {
      var yearSel = document.getElementById('target_year_id');
      var archiveWrap = document.getElementById('archive-status-wrap');
      var archiveAlert = document.getElementById('archive-mode-alert');
      function syncArchiveUi() {
        if (!yearSel) return;
        var opt = yearSel.options[yearSel.selectedIndex];
        var isArchive = opt && opt.getAttribute('data-active') === '0';
        if (archiveWrap) archiveWrap.style.display = isArchive ? '' : 'none';
        if (archiveAlert) archiveAlert.style.display = isArchive ? '' : 'none';
      }
      if (yearSel) {
        yearSel.addEventListener('change', syncArchiveUi);
        syncArchiveUi();
      }
    })();
  </script>

  <!-- Table Card -->
  <div class="card shadow-sm mb-3">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
      <span class="fw-bold">Daftar Siswa Hasil Deteksi Excel</span>
      <div>
        <button type="submit" class="btn btn-success fw-bold btn-sm px-3" id="btn-submit-confirm">
          🚀 Ya, Konfirmasi &amp; Impor Data Terpilih
        </button>
      </div>
    </div>
    <div class="card-body p-0 table-responsive">
      <table class="table table-striped table-hover align-middle mb-0 small">
        <thead class="table-dark">
          <tr>
            <th width="40" class="text-center"><input type="checkbox" id="check-all" class="form-check-input" checked></th>
            <th width="95">Status Data</th>
            <th>NIK</th>
            <th>NISN</th>
            <th>NIS</th>
            <th>Nama Lengkap</th>
            <th>L/P</th>
            <th>Tempat, Tgl Lahir</th>
            <th>Rombel</th>
            <th>Akun Siswa</th>
            <th>Akun Orang Tua</th>
            <th>Data Orang Tua</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($students)): ?>
            <?php foreach ($students as $index => $s): ?>
              <tr class="<?= !empty($s['possible_duplicate']) ? 'table-warning' : '' ?>">
                <td class="text-center">
                  <input type="checkbox" name="selected_students[]" value="<?= $index ?>" class="form-check-input student-check" <?= empty($s['possible_duplicate']) ? 'checked' : '' ?>>
                </td>
                <td>
                  <?php if (!empty($s['is_existing'])): ?>
                    <span class="badge bg-info text-dark">✏️ ADA (#<?= (int)$s['existing_id'] ?>)</span>
                    <?php if (!empty($s['match_reason'])): ?>
                      <small class="d-block text-muted" style="font-size:10px;">Cocok: <?= esc($s['match_reason']) ?></small>
                    <?php endif; ?>
                  <?php elseif (!empty($s['possible_duplicate'])): ?>
                    <span class="badge bg-warning text-dark">⚠️ MIRIP (#<?= (int)$s['possible_duplicate_id'] ?>)</span>
                    <small class="d-block text-danger" style="font-size:10px;" title="<?= esc($s['possible_duplicate_info']) ?>">Cek duplikat nama</small>
                  <?php else: ?>
                    <span class="badge bg-success">🟢 BARU</span>
                  <?php endif; ?>
                </td>
                <td><code><?= esc($s['nik'] ?: '-') ?></code></td>
                <td><code><?= esc($s['nisn'] ?: '-') ?></code></td>
                <td><code><?= esc($s['nis'] ?: '-') ?></code></td>
                <td class="fw-bold"><?= esc($s['name']) ?></td>
                <td><?= esc($s['gender']) ?></td>
                <td>
                  <?= esc($s['birth_place'] ?: '-') ?>,<br>
                  <small class="text-muted"><?= esc($s['birth_date'] ?: '-') ?></small>
                </td>
                <td>
                  <?php if (!empty($s['rombel'])): ?>
                    <span class="badge bg-info text-dark"><?= esc($s['rombel']) ?></span>
                  <?php else: ?>
                    <span class="badge bg-secondary">-</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!empty($s['has_student_account'])): ?>
                    <span class="badge bg-success" title="Akun login siswa sudah aktif">
                      <i class="fas fa-check-circle me-1"></i>Ada: <code><?= esc($s['student_username']) ?></code>
                    </span>
                  <?php else: ?>
                    <span class="badge bg-warning text-dark" title="Akun login siswa akan dibuat otomatis">
                      <i class="fas fa-plus-circle me-1"></i>Akan Dibuat
                    </span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!empty($s['has_parent_account'])): ?>
                    <span class="badge bg-success" title="Akun login orang tua sudah aktif">
                      <i class="fas fa-check-circle me-1"></i>Ada: <code><?= esc($s['parent_username']) ?></code>
                    </span>
                  <?php else: ?>
                    <span class="badge bg-info text-dark" title="Akun login orang tua akan dibuat otomatis">
                      <i class="fas fa-plus-circle me-1"></i>Akan Dibuat
                    </span>
                  <?php endif; ?>
                </td>
                <td>
                  <small class="d-block"><strong>Ayah:</strong> <?= esc($s['father_name'] ?: '-') ?></small>
                  <small class="d-block text-muted"><strong>Ibu:</strong> <?= esc($s['mother_name'] ?: '-') ?></small>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="12" class="text-center py-4 text-muted">
                Tidak ada data siswa ditemukan dari file Excel.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="card-footer bg-light d-flex justify-content-between align-items-center">
      <span class="small text-muted">Pastikan data terpilih sudah benar sebelum melanjutkan.</span>
      <button type="submit" class="btn btn-success fw-bold" id="btn-submit-confirm-bottom">
        🚀 Ya, Konfirmasi &amp; Impor Data Terpilih
      </button>
    </div>
  </div>
</form>

<script>
  document.getElementById('check-all').addEventListener('change', function () {
    const checks = document.querySelectorAll('.student-check');
    checks.forEach(c => c.checked = this.checked);
  });

  document.getElementById('confirm-import-form').addEventListener('submit', function (e) {
    const checked = document.querySelectorAll('.student-check:checked');
    if (checked.length === 0) {
      e.preventDefault();
      alert('Pilih minimal 1 siswa yang akan diimpor!');
      return false;
    }

    const btn1 = document.getElementById('btn-submit-confirm');
    const btn2 = document.getElementById('btn-submit-confirm-bottom');
    if (btn1) { btn1.disabled = true; btn1.innerHTML = '⏳ Memproses Impor...'; }
    if (btn2) { btn2.disabled = true; btn2.innerHTML = '⏳ Memproses Impor...'; }
  });
</script>

<?= $this->endSection() ?>
