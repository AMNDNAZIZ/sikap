<?php /* 🎯 Standar Skill Diterapkan: high-end-visual-design (UI Bootstrap 5 terpadu) */ ?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<style>
.tp-table-box {
  min-width: 280px;
  max-width: 380px;
  font-size: 0.8rem;
  line-height: 1.25;
}
.tp-inner-table {
  border-collapse: collapse;
  width: 100%;
}
.tp-inner-table th {
  font-size: 0.72rem;
  padding: 3px 2px;
  background-color: #f8fafc;
}
.tp-inner-table td {
  padding: 4px 2px;
  vertical-align: middle;
}
.tp-check {
  cursor: pointer;
  width: 16px;
  height: 16px;
  margin: 0 auto;
}
.tp-desc-truncate {
  display: inline-block;
  max-width: 320px;
  line-height: 1.35;
  vertical-align: middle;
}
.desc-td {
  height: 100%;
  vertical-align: top;
}
.desc-container {
  display: flex;
  flex-direction: column;
  height: 100%;
  min-height: 140px;
}
.desc-input {
  width: 100%;
  min-height: 140px;
  resize: vertical;
  line-height: 1.45;
  font-size: 0.83rem;
  box-sizing: border-box;
}
.desc-input.desc-over-limit {
  border-color: #dc3545 !important;
  background-color: #fff8f8;
}
.desc-limit-warning {
  font-size: 0.74rem;
  color: #b02a37;
  background-color: #fff3cd;
  border: 1px solid #ffecb5;
  border-radius: 4px;
  padding: 4px 7px;
  margin-top: 4px;
  line-height: 1.3;
}
</style>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="mb-0">✏️ Input Nilai Erapor</h4>
  <a href="javascript:history.back()" class="btn btn-sm btn-secondary">⬅ Kembali</a>
</div>

<!-- Info -->
<table class="mb-3" style="font-size:.9rem;">
  <tr><td style="width:130px;" class="text-muted">Tahun Ajaran</td><td>: <strong><?= esc($year['year']) ?></strong></td></tr>
  <tr><td class="text-muted">Kelas</td><td>: <strong><?= esc($class['name']) ?></strong> <span class="badge bg-secondary-subtle text-secondary ms-1">Level <?= esc($classLevel) ?></span></td></tr>
  <tr><td class="text-muted">Mata Pelajaran</td><td>: <strong><?= esc($subject['name']) ?></strong>
    <?php if (!empty($targetReligion)): ?>
      <span class="badge bg-info-subtle text-info-emphasis ms-1">Khusus Agama <?= esc(ucfirst($targetReligion)) ?></span>
    <?php endif; ?>
  </td></tr>
  <tr><td class="text-muted">Semester</td><td>: <strong><?= $semester == 1 ? 'Ganjil (1)' : 'Genap (2)' ?></strong></td></tr>
  <tr><td class="text-muted">Bobot Acuan</td><td>: <span class="badge bg-success"><?= $fWeight ?>% Formatif</span> + <span class="badge bg-warning text-dark"><?= $sWeight ?>% Sumatif</span></td></tr>
</table>

<!-- Tabs semester -->
<ul class="nav nav-tabs mb-3">
  <li class="nav-item">
    <a class="nav-link <?= $semester == 1 ? 'active' : '' ?>"
       href="<?= site_url("admin/erapor/input/{$class['id']}/{$subject['id']}/1?year_id={$year['id']}") ?>">
      Semester 1
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link <?= $semester == 2 ? 'active' : '' ?>"
       href="<?= site_url("admin/erapor/input/{$class['id']}/{$subject['id']}/2?year_id={$year['id']}") ?>">
      Semester 2
    </a>
  </li>
</ul>

<?php if (empty($activeSelectedTps)): ?>
  <div class="alert alert-warning py-2 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2 shadow-sm">
    <div>
      <i class="bi bi-exclamation-triangle-fill me-2 text-warning"></i>
      <strong>TP Acuan Rapor Belum Dipilih:</strong> Belum ada Tujuan Pembelajaran yang dipilih untuk acuan deskripsi tingkat <strong>Kelas <?= esc($classLevel) ?></strong> semester ini.
    </div>
    <button type="button" class="btn btn-warning btn-sm fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTpSettings">
      🎯 Pilih TP Acuan Sekarang
    </button>
  </div>
<?php endif; ?>

<div class="alert alert-info py-2 small mb-3">
  <i class="fas fa-info-circle me-1"></i>
  <strong>Panduan Pengisian:</strong> 
  Pilih TP acuan pada tombol <em>Atur TP Acuan</em> (berlaku se-level kelas). Tentukan capaian <strong>Maks</strong> (tertinggi) dan <strong>Min</strong> (perlu bimbingan) per siswa dengan ceklis on/off (otomatis saling meniadakan). Deskripsi capaian kompetensi disarankan maksimal <strong>300 karakter</strong> agar hasil cetak rapor tetap rapi.
</div>

<!-- Peringatan live batas 300 karakter -->
<div id="desc-limit-banner" class="alert alert-warning border-warning py-2 small mb-3 d-none shadow-sm"></div>

<!-- Alert hasil simpan -->
<div id="save-alert" class="d-none"></div>

<form id="erapor-form">
  <input type="hidden" name="class_id"   value="<?= $class['id'] ?>">
  <input type="hidden" name="subject_id" value="<?= $subject['id'] ?>">
  <input type="hidden" name="year_id"    value="<?= $year['id'] ?>">
  <input type="hidden" name="semester"   value="<?= $semester ?>">
  <?= csrf_field() ?>

  <div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center py-2 gap-2">
      <span class="fw-bold text-dark"><i class="bi bi-list-check me-1 text-primary"></i> Daftar Nilai & Deskripsi Capaian Siswa</span>
      <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTpSettings">
          🎯 Atur TP Acuan (Level <?= esc($classLevel) ?>)
          <span class="badge bg-primary ms-1" id="badge-tp-count"><?= count($activeSelectedTps) ?> TP Dipilih</span>
        </button>
        <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-generate-desc" title="Generate otomatis deskripsi capaian seluruh siswa dengan formula standar (Cepat & Tanpa AI)">
          ⚡ Generate Standar
        </button>
        <button type="button" class="btn btn-primary btn-sm fw-semibold shadow-sm" id="btn-generate-ai" title="Koreksi typo, ejaan PUEBI, dan susun deskripsi seluruh siswa menggunakan AI (Sangat Hemat Token)">
          <i class="bi bi-stars text-warning me-1"></i> Generate Cerdas (AI)
        </button>
      </div>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0" id="erapor-table">
          <thead class="table-light text-center">
            <tr>
              <th style="width:35px;">#</th>
              <th class="text-start" style="min-width:170px;">Nama Siswa</th>
              <?php if (!empty($prevContext['show'])): ?>
                <th style="width:110px;" class="bg-secondary-subtle text-dark">
                  Nilai Kelas <?= esc($prevContext['prev_level']) ?><br>
                  <small class="fw-normal text-muted"><?= esc($prevContext['year_label']) ?> Sem <?= (int) $prevContext['semester'] ?></small>
                </th>
              <?php endif; ?>
              <th style="width:85px;" class="bg-success-subtle">
                Rerata<br><small class="fw-normal">Formatif</small>
              </th>
              <th style="width:85px;" class="bg-warning-subtle">
                Rerata<br><small class="fw-normal">Sumatif</small>
              </th>
              <th style="width:85px;" class="bg-info-subtle">
                Acuan<br><small class="fw-normal">(Sistem)</small>
              </th>
              <th style="width:105px;" class="bg-primary text-white">
                Nilai Erapor<br><small class="fw-normal">(Input)</small>
              </th>
              <th style="min-width:280px;" class="bg-primary-subtle text-center">
                Capaian TP Rapor<br>
                <small class="fw-normal text-muted">
                  <span class="badge bg-success-subtle text-success me-1">Maks: Tertinggi</span>
                  <span class="badge bg-warning-subtle text-warning-emphasis">Min: Perlu Bimbingan</span>
                </small>
              </th>
              <th style="min-width:320px;" class="bg-light text-start">
                Deskripsi Capaian Kompetensi<br><small class="text-muted fw-normal">(Kurikulum Merdeka — Tertinggi & Perlu Bimbingan)</small>
              </th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($students)): ?>
              <tr>
                <td colspan="<?= !empty($prevContext['show']) ? 9 : 8 ?>" class="text-center text-muted py-4">
                  <?php if (!empty($targetReligion)): ?>
                    Tidak ada siswa beragama <strong><?= esc(ucfirst($targetReligion)) ?></strong> di kelas ini.
                  <?php else: ?>
                    Belum ada data siswa di kelas ini.
                  <?php endif; ?>
                </td>
              </tr>
            <?php endif; ?>
            <?php foreach ($students as $i => $stu): ?>
              <tr>
                <td class="text-center"><?= $i + 1 ?></td>
                <td>
                  <strong><?= esc($stu['name']) ?></strong>
                  <?php if (!empty($stu['religion'])): ?>
                    <span class="badge bg-secondary-subtle text-secondary small ms-1"><?= esc($stu['religion']) ?></span>
                  <?php endif; ?>
                </td>

                <?php if (!empty($prevContext['show'])): ?>
                  <?php
                    $prevScore   = $stu['prev_score'] ?? null;
                    $prevSource  = $stu['prev_score_source'] ?? null;
                    $prevClass   = $stu['prev_class_name'] ?? null;
                    $isRepeating = !empty($stu['is_repeating']);
                    $sourceTitle = $prevSource === 'erapor'
                      ? 'Sumber: Nilai Erapor Tahun Sebelumnya'
                      : ($prevSource === 'report_score' ? 'Sumber: Nilai Acuan Sistem Tahun Sebelumnya' : 'Belum ada nilai kelas sebelumnya');
                  ?>
                  <td class="text-center bg-light">
                    <?php if ($prevScore !== null): ?>
                      <span class="fw-semibold text-dark" title="<?= esc($sourceTitle) ?>">
                        <?= number_format((float) $prevScore, 2) ?>
                      </span>
                      <?php if ($prevSource === 'report_score'): ?>
                        <span class="text-muted" style="font-size:0.7rem;" title="<?= esc($sourceTitle) ?>">*</span>
                      <?php endif; ?>
                    <?php else: ?>
                      <span class="text-muted small" title="<?= esc($sourceTitle) ?>">—</span>
                    <?php endif; ?>

                    <?php if (!empty($prevClass) || $isRepeating): ?>
                      <div class="mt-1 lh-sm">
                        <?php if ($isRepeating): ?>
                          <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size:0.68rem;" title="Siswa mengulang tingkat kelas yang sama pada tahun ajaran sebelumnya">
                            Mengulang<?= !empty($prevClass) ? ' (' . esc($prevClass) . ')' : '' ?>
                          </span>
                        <?php elseif (!empty($prevClass)): ?>
                          <small class="text-muted d-block" style="font-size:0.72rem;"><?= esc($prevClass) ?></small>
                        <?php endif; ?>
                      </div>
                    <?php endif; ?>
                  </td>
                <?php endif; ?>

                <!-- Rerata Formatif -->
                <td class="text-center bg-success-subtle">
                  <?php if ($stu['formatif_avg'] !== null): ?>
                    <span class="fw-semibold"><?= number_format($stu['formatif_avg'], 2) ?></span>
                  <?php else: ?>
                    <span class="text-muted small">—</span>
                  <?php endif; ?>
                </td>

                <!-- Rerata Sumatif -->
                <td class="text-center bg-warning-subtle">
                  <?php if ($stu['sumatif_avg'] !== null): ?>
                    <span class="fw-semibold"><?= number_format($stu['sumatif_avg'], 2) ?></span>
                  <?php else: ?>
                    <span class="text-muted small">—</span>
                  <?php endif; ?>
                </td>

                <!-- Nilai Acuan Sistem -->
                <td class="text-center bg-info-subtle">
                  <?php if ($stu['acuan'] !== null): ?>
                    <span class="fw-bold text-primary"><?= number_format($stu['acuan'], 2) ?></span>
                    <?php if (!empty($prevContext['show']) && isset($stu['acuan_delta']) && $stu['acuan_delta'] !== null): ?>
                      <?php $delta = (float) $stu['acuan_delta']; ?>
                      <div class="mt-1 lh-1">
                        <?php if ($delta > 0): ?>
                          <small class="text-success fw-semibold" style="font-size:0.73rem;" title="Naik dibanding nilai kelas sebelumnya">
                            ▲ +<?= number_format($delta, 2) ?>
                          </small>
                        <?php elseif ($delta < 0): ?>
                          <small class="text-danger fw-semibold" style="font-size:0.73rem;" title="Turun dibanding nilai kelas sebelumnya">
                            ▼ <?= number_format($delta, 2) ?>
                          </small>
                        <?php else: ?>
                          <small class="text-muted fw-semibold" style="font-size:0.73rem;" title="Sama dengan nilai kelas sebelumnya">
                            ● 0.00
                          </small>
                        <?php endif; ?>
                      </div>
                    <?php endif; ?>
                  <?php else: ?>
                    <span class="text-muted small">—</span>
                  <?php endif; ?>
                </td>

                <!-- Input Nilai Erapor -->
                <td class="text-center p-1">
                  <input type="number"
                         name="scores[<?= $stu['id'] ?>]"
                         class="form-control form-control-sm text-center erapor-input"
                         min="0" max="100" step="0.01"
                         placeholder="0–100"
                         value="<?= $stu['erapor'] !== null ? number_format((float)$stu['erapor'], 2, '.', '') : '' ?>"
                         data-acuan="<?= $stu['acuan'] ?? '' ?>"
                         style="max-width:90px; margin:auto;">
                </td>

                <!-- Pemilihan TP Maksimal & Minimal (Langkah 2) -->
                <td class="p-1">
                  <?php if (empty($activeSelectedTps)): ?>
                    <div class="text-center text-muted small py-2 fst-italic">
                      <i class="bi bi-info-circle me-1"></i>Belum ada TP dipilih.<br>
                      <a href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#modalTpSettings" class="text-primary fw-semibold">Pilih TP Acuan</a>
                    </div>
                  <?php else: ?>
                    <div class="tp-table-box mx-auto">
                      <table class="tp-inner-table">
                        <thead>
                          <tr class="text-muted border-bottom text-center">
                            <th class="text-start">Tujuan Pembelajaran (TP)</th>
                            <th class="text-success fw-bold" style="width:38px;" title="Capaian Tertinggi / Maksimal">Maks</th>
                            <th class="text-warning-emphasis fw-bold" style="width:38px;" title="Perlu Bimbingan / Minimal">Min</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($activeSelectedTps as $tp): 
                            $curType = $studentTpMap[$stu['id']][$tp['id']] ?? '';
                          ?>
                            <tr class="border-bottom border-light">
                              <td class="text-start py-1" title="<?= esc($tp['deskripsi']) ?>">
                                <span class="badge bg-light text-dark border me-1" style="font-size:0.7rem;"><?= esc($tp['kode_tp'] ?: 'TP') ?></span>
                                <span class="tp-desc-truncate"><?= esc($tp['deskripsi']) ?></span>
                              </td>
                              <td class="text-center py-1">
                                <input type="checkbox"
                                       class="form-check-input tp-check tp-check-maks"
                                       name="student_tp[<?= $stu['id'] ?>][<?= $tp['id'] ?>]"
                                       value="maksimal"
                                       data-student="<?= $stu['id'] ?>"
                                       data-tp="<?= $tp['id'] ?>"
                                       data-desc="<?= esc($tp['deskripsi']) ?>"
                                       title="Tandai sebagai capaian tertinggi / maksimal"
                                       <?= $curType === 'maksimal' ? 'checked' : '' ?>>
                              </td>
                              <td class="text-center py-1">
                                <input type="checkbox"
                                       class="form-check-input tp-check tp-check-min"
                                       name="student_tp[<?= $stu['id'] ?>][<?= $tp['id'] ?>]"
                                       value="minimal"
                                       data-student="<?= $stu['id'] ?>"
                                       data-tp="<?= $tp['id'] ?>"
                                       data-desc="<?= esc($tp['deskripsi']) ?>"
                                       title="Tandai sebagai capaian perlu bimbingan / minimal"
                                       <?= $curType === 'minimal' ? 'checked' : '' ?>>
                              </td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  <?php endif; ?>
                </td>

                <!-- Input Deskripsi Capaian Kompetensi -->
                <td class="p-1 desc-td">
                  <?php
                    $initDescText = (string) ($stu['desc'] ?? '');
                    $initDescLen  = mb_strlen($initDescText, 'UTF-8');
                    $initOver     = $initDescLen > 300;
                  ?>
                  <div class="desc-container">
                    <textarea name="descriptions[<?= $stu['id'] ?>]"
                              id="desc_<?= $stu['id'] ?>"
                              data-student="<?= $stu['id'] ?>"
                              data-student-name="<?= esc($stu['name']) ?>"
                              class="form-control form-control-sm desc-input <?= $initOver ? 'desc-over-limit' : '' ?>"
                              rows="4"
                              placeholder="Deskripsi capaian kompetensi..."><?= esc($initDescText) ?></textarea>
                    <div class="d-flex justify-content-between align-items-center mt-1 flex-shrink-0 gap-1">
                      <small class="text-muted fst-italic" style="font-size:0.72rem;">
                        * Otomatis &bull;
                        <span id="desc_counter_<?= $stu['id'] ?>" class="fw-semibold <?= $initOver ? 'text-danger' : 'text-secondary' ?>"><?= $initDescLen ?> / 300 karakter</span>
                      </small>
                      <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none btn-generate-single" data-student="<?= $stu['id'] ?>" title="Generate ulang deskripsi siswa ini">
                          <i class="bi bi-magic me-1"></i>Regenerate
                        </button>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-primary btn-polish-single fw-semibold" data-student="<?= $stu['id'] ?>" title="Poles & sempurnakan tata bahasa kalimat siswa ini dengan AI">
                          <i class="bi bi-stars text-warning me-0.5"></i>Poles AI
                        </button>
                      </div>
                    </div>
                    <div id="desc_warn_<?= $stu['id'] ?>" class="desc-limit-warning <?= $initOver ? '' : 'd-none' ?>">
                      <i class="bi bi-exclamation-triangle-fill text-danger me-1"></i>
                      Panjang deskripsi melebihi <strong>300 karakter</strong> (<span class="warn-char-count"><?= $initDescLen ?></span> karakter). Batasi pilihan TP atau ringkas kalimat agar cetak rapor rapi.
                    </div>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-fill-acuan">
          📋 Salin Semua Nilai Acuan
        </button>
        <button type="button" class="btn btn-outline-danger btn-sm" id="btn-clear-all">
          🗑️ Kosongkan Nilai
        </button>
      </div>
      <button type="submit" class="btn btn-primary" id="btn-save">
        💾 Simpan Nilai & Deskripsi Erapor
      </button>
    </div>
  </div>
</form>

<!-- Modal Pengaturan TP Acuan Rapor (Langkah 1: Level Kelas) -->
<div class="modal fade" id="modalTpSettings" tabindex="-1" aria-labelledby="modalTpSettingsLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="modalTpSettingsLabel">
          <i class="bi bi-bullseye me-2"></i>Atur TP Acuan Rapor — <?= esc($subject['name']) ?> (Level Kelas <?= esc($classLevel) ?>)
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-info py-2 small mb-3">
          <i class="bi bi-info-circle-fill me-1"></i>
          <strong>Ketentuan Kurikulum Merdeka:</strong> Pilih beberapa Tujuan Pembelajaran (TP) yang diajarkan dan diujikan pada semester <?= $semester ?> untuk dijadikan kandidat deskripsi capaian.
          Pilihan ini <strong>berlaku untuk semua kelas pada Tingkat/Level <?= esc($classLevel) ?></strong>.
        </div>

        <?php if (!empty($tpSettingsMeta['set_by_other'])): ?>
          <div class="alert alert-warning py-2 small mb-3 border-warning">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            <strong>Perhatian:</strong> TP Acuan untuk Level <?= esc($classLevel) ?> ini sebelumnya telah diatur oleh
            <strong><?= esc($tpSettingsMeta['owner_name'] ?? 'guru lain') ?></strong><?= !empty($tpSettingsMeta['updated_at']) ? ' (' . esc(date('d/m/Y H:i', strtotime($tpSettingsMeta['updated_at']))) . ')' : '' ?>.
            Jika Anda mengubah dan menyimpan pilihan di sini, daftar TP Acuan untuk seluruh kelas pada Level <?= esc($classLevel) ?> akan ikut diperbarui.
          </div>
        <?php endif; ?>

        <?php if (empty($allTps)): ?>
          <div class="alert alert-warning py-3 text-center">
            <i class="bi bi-exclamation-triangle fa-2x mb-2 d-block"></i>
            Belum ada data Tujuan Pembelajaran (TP) untuk mata pelajaran ini pada Tingkat Kelas <?= esc($classLevel) ?>.<br>
            Silakan tambahkan data TP terlebih dahulu di menu <strong>Administrasi Guru &gt; Alur Tujuan Pembelajaran (ATP)</strong>.
          </div>
        <?php else: ?>
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="text-muted small">Total TP tersedia: <strong><?= count($allTps) ?> TP</strong></span>
            <div class="btn-group btn-group-sm">
              <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-tp-select-all">Centang Semua</button>
              <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-tp-unselect-all">Hapus Semua</button>
            </div>
          </div>
          <form id="form-tp-settings">
            <input type="hidden" name="year_id" value="<?= $year['id'] ?>">
            <input type="hidden" name="class_level" value="<?= esc($classLevel) ?>">
            <input type="hidden" name="subject_id" value="<?= $subject['id'] ?>">
            <input type="hidden" name="semester" value="<?= $semester ?>">
            <?= csrf_field() ?>

            <div class="table-responsive" style="max-height: 380px; overflow-y: auto;">
              <table class="table table-sm table-bordered table-hover align-middle mb-0">
                <thead class="table-light sticky-top">
                  <tr>
                    <th style="width: 35px;" class="text-center">#</th>
                    <th style="width: 45px;" class="text-center">Pilih</th>
                    <th style="width: 75px;" class="text-center">Kode</th>
                    <th>Deskripsi Tujuan Pembelajaran (TP)</th>
                    <th style="width: 130px;">Lingkup Materi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($allTps as $idx => $tp): 
                    $isSelected = in_array((int)$tp['id'], $selectedTpIds, true);
                  ?>
                    <tr class="<?= $isSelected ? 'table-primary-subtle' : '' ?>">
                      <td class="text-center text-muted"><?= $idx + 1 ?></td>
                      <td class="text-center">
                        <input type="checkbox"
                               class="form-check-input modal-tp-checkbox"
                               name="tp_ids[]"
                               value="<?= $tp['id'] ?>"
                               <?= $isSelected ? 'checked' : '' ?>>
                      </td>
                      <td class="text-center fw-semibold"><?= esc($tp['kode_tp'] ?: '-') ?></td>
                      <td><?= esc($tp['deskripsi']) ?></td>
                      <td class="small text-muted"><?= esc($tp['lingkup_materi'] ?: ($tp['elemen'] ?: '-')) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </form>
        <?php endif; ?>
      </div>
      <div class="modal-footer d-flex justify-content-between">
        <span class="text-muted small">
          <span class="fw-bold text-primary" id="count-checked-tp"><?= count($selectedTpIds) ?></span> TP dipilih
        </span>
        <div>
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
          <button type="button" class="btn btn-primary btn-sm" id="btn-save-tp-settings" <?= empty($allTps) ? 'disabled' : '' ?>>
            💾 Simpan TP Acuan
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function() {
  // ── Salin semua input dari nilai acuan ──────────────────────────────
  $('#btn-fill-acuan').on('click', function() {
    $('.erapor-input').each(function() {
      var acuan = $(this).data('acuan');
      if (acuan !== '' && acuan !== undefined) {
        $(this).val(parseFloat(acuan).toFixed(2));
      }
    });
  });

  // ── Kosongkan semua nilai ──────────────────────────────────────────
  $('#btn-clear-all').on('click', function() {
    if (confirm('Kosongkan semua nilai erapor?')) {
      $('.erapor-input').val('');
    }
  });

  // ── Highlight jika nilai berbeda dari acuan ────────────────────────
  $(document).on('input', '.erapor-input', function() {
    var val   = parseFloat($(this).val());
    var acuan = parseFloat($(this).data('acuan'));
    if (!isNaN(val) && !isNaN(acuan) && Math.abs(val - acuan) > 0.01) {
      $(this).addClass('border-warning').removeClass('border-success');
    } else {
      $(this).removeClass('border-warning').addClass('border-success');
    }
  });

  // ── Helpers Pembersihan & Pembentukan Kalimat Deskripsi ─────────────
  function cleanTp(text) {
    text = $.trim(text);
    text = text.replace(/^(mampu|siswa dapat|peserta didik dapat|dapat)\s+/i, '');
    text = text.replace(/[\.\s]+$/, '');
    return text ? (text.charAt(0).toLowerCase() + text.slice(1)) : '';
  }

  // ── Pantau Batas Maksimal Karakter Deskripsi (300 Karakter) ────────
  var DESC_MAX_CHARS = 300;

  function escapeHtmlText(str) {
    return $('<div>').text(str || '').html();
  }

  function collectOverLimitStudents() {
    var list = [];
    $('.desc-input').each(function() {
      var val = $(this).val() || '';
      var len = val.length;
      if (len > DESC_MAX_CHARS) {
        list.push({
          id: $(this).data('student'),
          name: $(this).data('student-name') || ('Siswa #' + $(this).data('student')),
          chars: len
        });
      }
    });
    return list;
  }

  function updateDescLimitBanner() {
    var overList = collectOverLimitStudents();
    var banner = $('#desc-limit-banner');
    if (!overList.length) {
      banner.addClass('d-none').empty();
      return;
    }
    var previewNames = overList.slice(0, 5).map(function(item) {
      return '<strong>' + escapeHtmlText(item.name) + '</strong> (' + item.chars + ' karakter)';
    }).join(', ');
    if (overList.length > 5) {
      previewNames += ', dan ' + (overList.length - 5) + ' siswa lainnya';
    }
    banner
      .removeClass('d-none')
      .html(
        '<i class="bi bi-exclamation-triangle-fill text-danger me-1"></i>' +
        '<strong>Peringatan Batas Deskripsi (&gt; ' + DESC_MAX_CHARS + ' Karakter):</strong> ' +
        'Terdapat <strong>' + overList.length + ' siswa</strong> dengan deskripsi melebihi ' + DESC_MAX_CHARS + ' karakter: ' +
        previewNames + '. ' +
        'Silakan batasi/kurangi pilihan TP (Maks/Min) atau ringkas kalimatnya agar hasil cetak rapor tidak meluber.'
      );
  }

  function updateStudentDescLimit(stuId, skipBanner) {
    var textarea = $('#desc_' + stuId);
    if (!textarea.length) return 0;
    var len = (textarea.val() || '').length;
    var isOver = len > DESC_MAX_CHARS;

    textarea.toggleClass('desc-over-limit', isOver);

    var counter = $('#desc_counter_' + stuId);
    if (counter.length) {
      counter
        .text(len + ' / ' + DESC_MAX_CHARS + ' karakter')
        .toggleClass('text-danger', isOver)
        .toggleClass('text-secondary', !isOver);
    }

    var warnBox = $('#desc_warn_' + stuId);
    if (warnBox.length) {
      warnBox.find('.warn-char-count').text(len);
      warnBox.toggleClass('d-none', !isOver);
    }

    if (!skipBanner) {
      updateDescLimitBanner();
    }
    return len;
  }

  function refreshAllDescLimits() {
    $('.desc-input').each(function() {
      var sid = $(this).data('student');
      if (sid) {
        updateStudentDescLimit(sid, true);
      }
    });
    updateDescLimitBanner();
  }

  function updateStudentDesc(stuId) {
    var maksItems = [];
    var minItems  = [];

    $('.tp-check-maks[data-student="' + stuId + '"]:checked').each(function() {
      var d = cleanTp($(this).data('desc'));
      if (d) maksItems.push(d);
    });

    $('.tp-check-min[data-student="' + stuId + '"]:checked').each(function() {
      var d = cleanTp($(this).data('desc'));
      if (d) minItems.push(d);
    });

    if (maksItems.length > 0 || minItems.length > 0) {
      var parts = [];
      if (maksItems.length > 0) {
        parts.push("Menunjukkan penguasaan yang sangat baik dalam " + maksItems.join(' dan ') + ".");
      }
      if (minItems.length > 0) {
        parts.push("Perlu bimbingan dan peningkatan dalam " + minItems.join(' serta ') + ".");
      }
      var target = $('#desc_' + stuId);
      target.val(parts.join(' ')).addClass('border-primary');
      setTimeout(function() { target.removeClass('border-primary'); }, 1200);
      updateStudentDescLimit(stuId);
      adjustRowDescHeight(target.closest('tr'));
    } else {
      updateStudentDescLimit(stuId);
    }
  }

  // ── Penyesuaian Tinggi Textarea Mengikuti Baris Tabel ───────────────
  function adjustRowDescHeight(tr) {
    var row = $(tr);
    var tpBox = row.find('.tp-table-box');
    var descInput = row.find('.desc-input');
    if (!descInput.length) return;

    var h = tpBox.length ? tpBox.outerHeight() : 0;
    var footer = row.find('.desc-container > div:last-child');
    var footerH = footer.length ? footer.outerHeight(true) : 26;
    var targetH = Math.max(140, h - footerH - 6);

    descInput.css('height', targetH + 'px');
    if (descInput[0] && descInput[0].scrollHeight > targetH) {
      descInput.css('height', (descInput[0].scrollHeight + 4) + 'px');
    }
  }

  function adjustAllDescHeights() {
    $('#erapor-form tbody tr').each(function() {
      adjustRowDescHeight(this);
    });
  }

  // Jalankan penyesuaian tinggi & hitung karakter saat pertama kali dimuat & saat resize
  refreshAllDescLimits();
  adjustAllDescHeights();
  setTimeout(adjustAllDescHeights, 150);
  setTimeout(adjustAllDescHeights, 600);
  $(window).on('resize', adjustAllDescHeights);
  $(window).on('load', adjustAllDescHeights);

  $(document).on('input', '.desc-input', function() {
    var stuId = $(this).data('student');
    if (stuId) {
      updateStudentDescLimit(stuId);
    }
    adjustRowDescHeight($(this).closest('tr'));
  });

  // ── Sifat On/Off & Saling Eksklusif (Maksimal vs Minimal) ───────────
  $(document).on('change', '.tp-check-maks', function() {
    var stuId = $(this).data('student');
    var tpId  = $(this).data('tp');
    if ($(this).is(':checked')) {
      $('.tp-check-min[data-student="' + stuId + '"][data-tp="' + tpId + '"]').prop('checked', false);
    }
    updateStudentDesc(stuId);
  });

  $(document).on('change', '.tp-check-min', function() {
    var stuId = $(this).data('student');
    var tpId  = $(this).data('tp');
    if ($(this).is(':checked')) {
      $('.tp-check-maks[data-student="' + stuId + '"][data-tp="' + tpId + '"]').prop('checked', false);
    }
    updateStudentDesc(stuId);
  });

  // Tombol regenerate per baris siswa
  $(document).on('click', '.btn-generate-single', function(e) {
    e.preventDefault();
    var stuId = $(this).data('student');
    updateStudentDesc(stuId);
  });

  // ── Modal TP Settings: Check All / Uncheck All ──────────────────────
  function updateModalCount() {
    var checked = $('.modal-tp-checkbox:checked').length;
    $('#count-checked-tp').text(checked);
  }

  $('.modal-tp-checkbox').on('change', function() {
    $(this).closest('tr').toggleClass('table-primary-subtle', $(this).is(':checked'));
    updateModalCount();
  });

  $('#btn-tp-select-all').on('click', function() {
    $('.modal-tp-checkbox').prop('checked', true).closest('tr').addClass('table-primary-subtle');
    updateModalCount();
  });

  $('#btn-tp-unselect-all').on('click', function() {
    $('.modal-tp-checkbox').prop('checked', false).closest('tr').removeClass('table-primary-subtle');
    updateModalCount();
  });

  // ── Simpan Pengaturan TP Acuan (AJAX) ───────────────────────────────
  var tpSetByOther = <?= !empty($tpSettingsMeta['set_by_other']) ? 'true' : 'false' ?>;
  var tpOwnerName  = <?= json_encode((string) ($tpSettingsMeta['owner_name'] ?? 'guru lain')) ?>;
  var tpClassLevel = <?= json_encode((string) ($classLevel ?? '')) ?>;

  $('#btn-save-tp-settings').on('click', function() {
    if (tpSetByOther) {
      var confirmMsg = 'TP Acuan untuk Level ' + tpClassLevel + ' sebelumnya telah diatur oleh ' + tpOwnerName + '.\n\n'
        + 'Menyimpan perubahan ini akan memperbarui TP Acuan untuk seluruh kelas pada Level ' + tpClassLevel + '.\n\n'
        + 'Apakah Anda yakin ingin tetap menyimpan perubahan?';
      if (!confirm(confirmMsg)) {
        return;
      }
    }

    var btn = $(this).prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

    $.ajax({
      url: "<?= site_url('admin/erapor/save-tp-settings') ?>",
      type: 'POST',
      data: $('#form-tp-settings').serialize(),
      dataType: 'json',
      success: function(res) {
        if (res.status === 'success') {
          $('#modalTpSettings').modal('hide');
          $('#save-alert')
            .removeClass('d-none alert-danger')
            .addClass('alert-success')
            .html('<i class="fas fa-check-circle me-1"></i> ' + res.message + ' Memuat ulang tampilan kolom...');
          setTimeout(function() {
            window.location.reload();
          }, 800);
        } else {
          alert(res.message || 'Gagal menyimpan TP acuan.');
          btn.prop('disabled', false).html('💾 Simpan TP Acuan');
        }
      },
      error: function() {
        alert('Terjadi kesalahan saat menyimpan pengaturan TP acuan.');
        btn.prop('disabled', false).html('💾 Simpan TP Acuan');
      }
    });
  });

  // ── Generate Deskripsi Otomatis (Standar vs AI) ────────────────────
  function runGenerateDesc(useAi, btnElement) {
    var btn = $(btnElement);
    var oldText = btn.html();
    var loadingText = useAi
      ? '<span class="spinner-border spinner-border-sm me-1 text-warning"></span> AI Memeriksa Bahasa & TP...'
      : '<span class="spinner-border spinner-border-sm me-1"></span> Mengolah Deskripsi...';
    btn.prop('disabled', true).html(loadingText);

    var postData = $('#erapor-form').serializeArray();
    if (useAi) {
      postData.push({ name: 'use_ai', value: '1' });
    }

    $.ajax({
      url: "<?= site_url('admin/erapor/generate-desc') ?>",
      type: 'POST',
      data: postData,
      dataType: 'json',
      success: function(res) {
        if (res.status === 'success' && res.descriptions) {
          var count = 0;
          $.each(res.descriptions, function(studentId, descText) {
            var target = $('#desc_' + studentId);
            if (target.length) {
              target.val(descText).addClass(useAi ? 'border-primary border-2' : 'border-primary');
              setTimeout(function() { target.removeClass('border-primary border-2'); }, 2500);
              count++;
            }
          });
          var aiNote = res.ai_message || '';
          var icon = useAi ? '<i class="bi bi-stars text-warning me-1 fs-5"></i>' : '<i class="fas fa-magic me-1"></i>';
          refreshAllDescLimits();

          var overList = collectOverLimitStudents();
          if (overList.length > 0) {
            var overNote = '<div class="mt-2 pt-2 border-top border-warning text-dark small">' +
              '<i class="bi bi-exclamation-triangle-fill text-danger me-1"></i>' +
              '<strong>Peringatan:</strong> Meskipun kalimat sudah diolah' + (useAi ? ' oleh AI' : '') + ', masih terdapat <strong>' + overList.length + ' siswa</strong> dengan deskripsi melebihi <strong>' + DESC_MAX_CHARS + ' karakter</strong>. ' +
              'Silakan batasi/kurangi ceklis pilihan TP pada siswa yang ditandai merah di bawah sebelum mencetak rapor.</div>';
            $('#save-alert')
              .removeClass('d-none alert-danger alert-success')
              .addClass('alert-warning')
              .html(icon + ' Berhasil menghasilkan deskripsi capaian untuk <strong>' + count + ' siswa</strong>!' + aiNote + overNote);
          } else {
            $('#save-alert')
              .removeClass('d-none alert-danger alert-warning')
              .addClass('alert-success')
              .html(icon + ' Berhasil menghasilkan deskripsi capaian untuk <strong>' + count + ' siswa</strong>!' + aiNote + ' Seluruh deskripsi sudah berada dalam batas aman (&le; ' + DESC_MAX_CHARS + ' karakter). Silakan review dan klik <strong>Simpan Nilai & Deskripsi</strong>.');
          }
          setTimeout(adjustAllDescHeights, 50);
          window.scrollTo({top: 0, behavior: 'smooth'});
        } else {
          alert(res.message || 'Gagal menghasilkan deskripsi.');
        }
      },
      error: function(xhr) {
        var msg = 'Terjadi kesalahan saat memproses deskripsi otomatis.';
        if (xhr.responseJSON && xhr.responseJSON.message) {
          msg = xhr.responseJSON.message;
        } else if (xhr.responseText && xhr.responseText.length < 200) {
          msg += ' (' + xhr.responseText + ')';
        }
        alert(msg);
      },
      complete: function() {
        btn.prop('disabled', false).html(oldText);
      }
    });
  }

  $('#btn-generate-desc').on('click', function() {
    runGenerateDesc(false, this);
  });

  $('#btn-generate-ai').on('click', function() {
    runGenerateDesc(true, this);
  });

  // ── Poles Deskripsi Per Siswa dengan AI (On-Demand) ─────────────────
  $(document).on('click', '.btn-polish-single', function() {
    var btn = $(this);
    var studentId = btn.data('student');
    var targetTextarea = $('#desc_' + studentId);
    var currentText = targetTextarea.val().trim();

    if (!currentText) {
      alert('Teks deskripsi siswa ini masih kosong. Silakan tentukan TP atau klik Regenerate terlebih dahulu.');
      return;
    }

    var oldHtml = btn.html();
    btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm text-primary"></span>');

    $.ajax({
      url: "<?= site_url('admin/erapor/polish-desc') ?>",
      type: 'POST',
      dataType: 'json',
      data: {
        student_id: studentId,
        description: currentText,
        '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
      },
      success: function(res) {
        if (res.status === 'success' && res.polished) {
          targetTextarea.val(res.polished);
          var newLen = updateStudentDescLimit(studentId);
          var stuName = targetTextarea.data('student-name') || ('Siswa #' + studentId);
          if (newLen > DESC_MAX_CHARS) {
            $('#save-alert')
              .removeClass('d-none alert-success alert-danger')
              .addClass('alert-warning')
              .html(
                '<i class="bi bi-exclamation-triangle-fill text-danger me-1"></i>' +
                'Kalimat deskripsi untuk <strong>' + escapeHtmlText(stuName) + '</strong> sudah diperbaiki AI, namun masih berjumlah <strong>' + newLen + ' karakter</strong> (melebihi batas ' + DESC_MAX_CHARS + ' karakter). ' +
                'Silakan kurangi ceklis pilihan TP siswa tersebut atau ringkas kalimatnya.'
              );
          } else {
            targetTextarea.addClass('border-success border-2');
            setTimeout(function() {
              targetTextarea.removeClass('border-success border-2');
            }, 3000);
          }
          adjustRowDescHeight(targetTextarea.closest('tr'));
        } else {
          alert(res.message || 'Gagal memoles deskripsi dengan AI.');
        }
      },
      error: function(xhr) {
        var msg = 'Gagal menghubungi server untuk memoles deskripsi AI.';
        if (xhr.responseJSON && xhr.responseJSON.message) {
          msg = xhr.responseJSON.message;
        }
        alert(msg);
      },
      complete: function() {
        btn.prop('disabled', false).html(oldHtml);
      }
    });
  });

  // ── Submit Simpan Nilai, TP, & Deskripsi via AJAX ───────────────────
  $('#erapor-form').on('submit', function(e) {
    e.preventDefault();

    var overList = collectOverLimitStudents();
    if (overList.length > 0) {
      var confirmText = 'PERINGATAN BATAS DESKRIPSI (' + DESC_MAX_CHARS + ' KARAKTER)\n\n' +
        'Terdapat ' + overList.length + ' siswa dengan deskripsi melebihi ' + DESC_MAX_CHARS + ' karakter:\n- ' +
        overList.slice(0, 6).map(function(item) { return item.name + ' (' + item.chars + ' karakter)'; }).join('\n- ') +
        (overList.length > 6 ? '\n- ...dan ' + (overList.length - 6) + ' siswa lainnya' : '') +
        '\n\nDeskripsi yang terlalu panjang berisiko merusak tata letak hasil cetak rapor.\n' +
        'Klik "Batal" untuk membatasi pilihan TP terlebih dahulu, atau "OK" jika tetap ingin menyimpan.';
      if (!confirm(confirmText)) {
        return;
      }
    }

    var btn = $('#btn-save').prop('disabled', true).text('Menyimpan...');

    $.ajax({
      url: "<?= site_url('admin/erapor/save') ?>",
      type: 'POST',
      data: $(this).serialize(),
      dataType: 'json',
      success: function(res) {
        var alertClass = res.status === 'success' ? 'alert-success' : 'alert-danger';
        $('#save-alert')
          .removeClass('d-none alert-success alert-danger')
          .addClass(alertClass)
          .html('<i class="fas fa-check-circle me-1"></i> ' + res.message);
        window.scrollTo({top: 0, behavior: 'smooth'});
      },
      error: function() {
        $('#save-alert')
          .removeClass('d-none')
          .addClass('alert-danger')
          .html('Gagal menyimpan. Coba lagi.');
      },
      complete: function() {
        btn.prop('disabled', false).text('💾 Simpan Nilai & Deskripsi Erapor');
        setTimeout(function() { $('#save-alert').addClass('d-none'); }, 5000);
      }
    });
  });
});
</script>
<?= $this->endSection() ?>
