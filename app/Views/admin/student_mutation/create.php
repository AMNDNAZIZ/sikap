<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="mb-3">
  <a href="<?= base_url('admin/student-mutation') ?>" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-arrow-left"></i> Kembali
  </a>
</div>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <div>
    <h4 class="mb-0">📋 Tambah Mutasi Siswa</h4>
    <?php if (!empty($isSdSchool)): ?>
      <small class="text-muted">Mode SD aktif: Mutasi Keluar langsung menghasilkan Paket 4 Surat F4 (bernomor otomatis &amp; QR validasi) tanpa approval.</small>
    <?php endif ?>
  </div>
</div>

<?php if (session()->getFlashdata('error')): ?>
  <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
<?php endif ?>

<form method="post" action="<?= base_url('admin/student-mutation/store') ?>" enctype="multipart/form-data" id="mutationForm">
  <?= csrf_field() ?>

  <div class="card mb-3">
    <div class="card-header fw-bold">Jenis &amp; Tanggal Mutasi</div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label fw-bold">Tipe Mutasi <span class="text-danger">*</span></label>
          <select name="type" id="mutationType" class="form-select" required onchange="toggleFields()">
            <option value="">-- Pilih Jenis --</option>
            <option value="masuk" <?= old('type') == 'masuk' ? 'selected' : '' ?>>Mutasi Masuk</option>
            <option value="keluar" <?= old('type', $defaultType ?? '') == 'keluar' ? 'selected' : '' ?>>Mutasi Keluar</option>
            <option value="pindah_kelas" <?= old('type') == 'pindah_kelas' ? 'selected' : '' ?>>Pindah Kelas</option>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label fw-bold">Tanggal Mutasi / Surat <span class="text-danger">*</span></label>
          <input type="date" name="mutation_date" id="mutationDate" class="form-control" value="<?= old('mutation_date', date('Y-m-d')) ?>" required>
        </div>
      </div>

      <?php if (!empty($isSdSchool)): ?>
        <div id="sdKeluarNotice" class="alert alert-info mt-3 mb-0 py-2 small" style="display:none">
          <i class="bi bi-info-circle-fill me-1"></i>
          <strong>Mutasi Keluar SD langsung berlaku saat disimpan:</strong> status siswa otomatis berubah menjadi <strong>Mutasi Keluar</strong>, keluar dari daftar siswa aktif, akun siswa dinonaktifkan, dan surat pengantar langsung mendapat nomor surat serta QR validasi.
        </div>
      <?php endif ?>
    </div>
  </div>

  <!-- Section: Siswa (untuk keluar & pindah_kelas) -->
  <div class="card mb-3" id="sectionStudent">
    <div class="card-header fw-bold">Data Siswa</div>
    <div class="card-body">
      <!-- Pilih siswa existing (keluar & pindah kelas) -->
      <div class="mb-3" id="fieldStudentSelect">
        <label class="form-label fw-bold">Pilih Siswa <span class="text-danger">*</span></label>
        <select name="student_id" class="form-select select2" id="studentSelect" data-placeholder="-- Cari Nama / NISN Siswa --">
          <option value="">-- Cari Nama / NISN Siswa --</option>
          <?php foreach ($students as $s): ?>
            <option value="<?= $s['id'] ?>" <?= old('student_id') == $s['id'] ? 'selected' : '' ?>>
              <?= esc($s['name']) ?> (<?= !empty($s['nisn']) ? 'NISN: ' . esc($s['nisn']) : 'Tanpa NISN' ?><?= !empty($s['class_name']) ? ' - ' . esc($s['class_name']) : '' ?>)
            </option>
          <?php endforeach ?>
        </select>
        <div id="autofillLoading" class="form-text text-primary" style="display:none">
          <span class="spinner-border spinner-border-sm me-1"></span>Mengambil data siswa &amp; orang tua...
        </div>
      </div>

      <!-- Peringatan data kurang (auto-isi mutasi keluar SD) -->
      <div id="missingFieldsAlert" class="alert alert-warning py-2 small" style="display:none"></div>

      <!-- Peringatan Kasus BK Aktif + Konfirmasi Wajib -->
      <div id="bkWarningBox" class="alert alert-danger border-danger" style="display:none">
        <div class="fw-bold mb-1">
          <i class="bi bi-exclamation-octagon-fill me-1"></i>Peringatan Bimbingan Konseling (BK)
        </div>
        <div id="bkWarningDetail" class="small mb-2"></div>
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="bk_confirmed" id="bkConfirmedCheckbox" value="1" <?= old('bk_confirmed') ? 'checked' : '' ?>>
          <label class="form-check-label fw-semibold small" for="bkConfirmedCheckbox">
            Saya telah memeriksa dan memastikan peserta didik tersebut <strong>tidak sedang menjalani sanksi</strong> pelanggaran tata tertib sekolah, sehingga Surat Keterangan Berkelakuan Baik layak diterbitkan.
          </label>
        </div>
      </div>

      <!-- Ringkasan Auto-Isi Siswa & Orang Tua (khusus Mutasi Keluar SD) -->
      <?php if (!empty($isSdSchool)): ?>
      <div id="sdStudentAutofillBox" style="display:none" class="border rounded p-3 bg-light mt-2">
        <div class="fw-bold text-primary mb-2 small text-uppercase">
          <i class="bi bi-person-vcard me-1"></i>Data Peserta Didik &amp; Orang Tua/Wali (Otomatis Terisi — Dapat Diedit)
        </div>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Nama Peserta Didik</label>
            <input type="text" name="student_name_snapshot" id="afStudentName" class="form-control form-control-sm" value="<?= old('student_name_snapshot') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">NIK</label>
            <input type="text" name="student_nik_snapshot" id="afStudentNik" class="form-control form-control-sm" value="<?= old('student_nik_snapshot') ?>" placeholder="16 digit NIK">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">NISN</label>
            <input type="text" name="student_nisn_snapshot" id="afStudentNisn" class="form-control form-control-sm" value="<?= old('student_nisn_snapshot') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold">Tempat Lahir</label>
            <input type="text" name="student_birth_place_snapshot" id="afBirthPlace" class="form-control form-control-sm" value="<?= old('student_birth_place_snapshot') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold">Tanggal Lahir</label>
            <input type="date" name="student_birth_date_snapshot" id="afBirthDate" class="form-control form-control-sm" value="<?= old('student_birth_date_snapshot') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold">Kelas</label>
            <input type="text" name="class_name_snapshot" id="afClassName" class="form-control form-control-sm" value="<?= old('class_name_snapshot') ?>" placeholder="Contoh: 2">
            <input type="hidden" name="from_class_id" id="afFromClassId" value="<?= old('from_class_id') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold">Semester</label>
            <select name="semester" id="afSemester" class="form-select form-select-sm">
              <option value="1" <?= old('semester', $defaultSemester ?? '1') == '1' ? 'selected' : '' ?>>1 (Ganjil)</option>
              <option value="2" <?= old('semester', $defaultSemester ?? '1') == '2' ? 'selected' : '' ?>>2 (Genap)</option>
            </select>
          </div>

          <div class="col-12"><hr class="my-1"></div>

          <div class="col-md-6">
            <label class="form-label small fw-semibold">
              Nama Orang Tua / Wali <span id="parentSourceBadge" class="badge bg-secondary ms-1" style="display:none"></span>
            </label>
            <input type="text" name="parent_name_used" id="afParentName" class="form-control form-control-sm" value="<?= old('parent_name_used') ?>" placeholder="Prioritas otomatis: Ibu → Ayah → Wali">
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Pekerjaan Orang Tua / Wali</label>
            <input type="text" name="parent_job_used" id="afParentJob" class="form-control form-control-sm" value="<?= old('parent_job_used') ?>" placeholder="Contoh: Karyawan Swasta">
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Alamat Orang Tua / Wali</label>
            <textarea name="parent_address_used" id="afParentAddress" class="form-control form-control-sm" rows="2" placeholder="Contoh: Jl. Kp Muka RT 05 RW 04 Kec. Pademangan Jakarta Utara"><?= old('parent_address_used') ?></textarea>
          </div>
        </div>
      </div>
      <?php endif ?>

      <!-- Data siswa baru (untuk mutasi masuk) -->
      <div id="sectionNewStudent" style="display:none">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">NISN</label>
            <input type="text" name="nisn" class="form-control" value="<?= old('nisn') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">NIS</label>
            <input type="text" name="nis" class="form-control" value="<?= old('nis') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Nama Lengkap</label>
            <input type="text" name="student_name" class="form-control" value="<?= old('student_name') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Jenis Kelamin</label>
            <select name="gender" class="form-select">
              <option value="L">Laki-laki</option>
              <option value="P">Perempuan</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Tempat Lahir</label>
            <input type="text" name="birth_place" class="form-control" value="<?= old('birth_place') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Tanggal Lahir</label>
            <input type="date" name="birth_date" class="form-control" value="<?= old('birth_date') ?>">
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Section: Sekolah Asal / Tujuan -->
  <div class="card mb-3" id="sectionSchool">
    <div class="card-header fw-bold">Informasi Sekolah &amp; Kelas</div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6" id="fieldFromSchool" style="display:none">
          <label class="form-label">Sekolah Asal <span class="text-danger">*</span></label>
          <input type="text" name="from_school" class="form-control" value="<?= old('from_school') ?>">
        </div>
        <div class="col-md-6" id="fieldToSchool" style="display:none">
          <label class="form-label fw-semibold">Sekolah Tujuan <span class="text-danger">*</span></label>
          <input type="text" name="to_school" class="form-control" value="<?= old('to_school') ?>" placeholder="Contoh: SD Negeri Ancol 01 Pagi">
        </div>
        <?php if (!empty($isSdSchool)): ?>
        <div class="col-md-6" id="fieldToSchoolAddress" style="display:none">
          <label class="form-label fw-semibold">Alamat Sekolah Tujuan</label>
          <textarea name="to_school_address" class="form-control" rows="2" placeholder="Contoh: Jl. Parang Tritis VI No. 2 Kec. Pademangan Jakarta Utara"><?= old('to_school_address') ?></textarea>
        </div>
        <?php endif ?>
        <div class="col-md-6" id="fieldFromClass" style="display:none">
          <label class="form-label">Kelas Asal</label>
          <select name="from_class_id" id="fromClassSelect" class="form-select">
            <option value="">-- Pilih --</option>
            <?php foreach ($classes as $c): ?>
              <option value="<?= $c['id'] ?>" <?= old('from_class_id') == $c['id'] ? 'selected' : '' ?>>
                <?= esc($c['name']) ?>
              </option>
            <?php endforeach ?>
          </select>
        </div>
        <div class="col-md-6" id="fieldToClass" style="display:none">
          <label class="form-label">Kelas Tujuan <span id="labelActiveOnly" style="display:none" class="badge bg-success ms-1">Kelas Aktif</span></label>
          <select name="to_class_id" class="form-select" id="toClassSelect">
            <option value="">-- Pilih --</option>
            <?php foreach ($classes as $c): ?>
              <option value="<?= $c['id'] ?>" <?= old('to_class_id') == $c['id'] ? 'selected' : '' ?>
                data-active="<?= $c['is_active'] ?>">
                <?= esc($c['name']) ?>
              </option>
            <?php endforeach ?>
          </select>
          <select id="toClassActiveSelect" style="display:none" class="form-select">
            <option value="">-- Pilih --</option>
            <?php foreach ($activeClasses as $c): ?>
              <option value="<?= $c['id'] ?>" <?= old('to_class_id') == $c['id'] ? 'selected' : '' ?>>
                <?= esc($c['name']) ?>
              </option>
            <?php endforeach ?>
          </select>
        </div>
      </div>
    </div>
  </div>

  <!-- Section: Pengaturan Surat & Lampiran (khusus Mutasi Keluar SD) -->
  <?php if (!empty($isSdSchool)): ?>
  <div class="card mb-3" id="sectionSdLetter" style="display:none">
    <div class="card-header fw-bold">Pengaturan Surat Pengantar &amp; Lampiran (F4)</div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label fw-semibold">Mode Nomor Surat</label>
          <div class="d-flex gap-3 mb-2">
            <div class="form-check">
              <input class="form-check-input" type="radio" name="number_mode" id="numModeAuto" value="auto" <?= old('number_mode', 'auto') === 'auto' ? 'checked' : '' ?> onchange="toggleNumberMode()">
              <label class="form-check-label" for="numModeAuto">Otomatis (Ikuti nomor terakhir)</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="radio" name="number_mode" id="numModeManual" value="manual" <?= old('number_mode') === 'manual' ? 'checked' : '' ?> onchange="toggleNumberMode()">
              <label class="form-check-label" for="numModeManual">Input Manual</label>
            </div>
          </div>
          <div id="autoNumberPreview" class="alert alert-secondary py-2 px-3 small mb-0">
            Estimasi Nomor Surat: <strong class="font-monospace"><?= esc($nextLetterNumber ?? '001/PK.01.01/' . date('Y')) ?></strong>
          </div>
          <input type="text" name="letter_number" id="sdLetterNumberManual" class="form-control font-monospace" style="display:none" value="<?= old('letter_number') ?>" placeholder="Contoh: 04/PK.01.01/2026">
        </div>

        <div class="col-md-3">
          <label class="form-label fw-semibold">Sifat Surat</label>
          <select name="letter_priority" class="form-select">
            <?php foreach (['Penting', 'Biasa', 'Segera', 'Rahasia'] as $sf): ?>
              <option value="<?= $sf ?>" <?= old('letter_priority', 'Penting') === $sf ? 'selected' : '' ?>><?= $sf ?></option>
            <?php endforeach ?>
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label fw-semibold">Lampiran</label>
          <input type="text" name="attachment_count_text" class="form-control" value="<?= old('attachment_count_text', '1 (satu) berkas') ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label fw-semibold">Alasan Pindah</label>
          <div class="input-group">
            <select id="reasonPreset" class="form-select" style="max-width:45%" onchange="applyReasonPreset()">
              <option value="">-- Pilih Cepat --</option>
              <option value="Permintaan Orang Tua">Permintaan Orang Tua</option>
              <option value="Mengikuti Tugas Orang Tua">Mengikuti Tugas Orang Tua</option>
              <option value="Pindah Domisili">Pindah Domisili</option>
            </select>
            <input type="text" name="reason" id="sdReasonInput" class="form-control" value="<?= old('reason', 'Permintaan Orang Tua') ?>" placeholder="Tulis alasan pindah">
          </div>
        </div>

        <div class="col-md-6">
          <label class="form-label fw-semibold">Dokumen Pendukung Awal (Opsional)</label>
          <input type="file" name="attachment" id="sdAttachmentInput" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
          <small class="text-muted">Unggah PDF final bertanda tangan dilakukan di halaman Detail setelah surat dicetak.</small>
        </div>

        <div class="col-12">
          <label class="form-label fw-semibold">Daftar Terlampir pada Surat Pengantar (Butir 11)</label>
          <div class="border rounded p-2 bg-light">
            <?php
              $defaultEnc = $defaultEnclosures ?? \App\Services\MutationLetterService::DEFAULT_ENCLOSURES;
              $oldEnc = old('enclosures', array_keys($defaultEnc));
              if (!is_array($oldEnc)) {
                  $oldEnc = array_keys($defaultEnc);
              }
            ?>
            <?php foreach ($defaultEnc as $key => $label): ?>
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="enclosures[]" id="enc_<?= $key ?>" value="<?= $key ?>" <?= in_array($key, $oldEnc, true) ? 'checked' : '' ?>>
                <label class="form-check-label small" for="enc_<?= $key ?>">
                  <strong><?= $key ?>.</strong> <?= esc($label) ?>
                </label>
              </div>
            <?php endforeach ?>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endif ?>

  <!-- Section: Keterangan Umum (untuk Masuk, Pindah Kelas, atau Non-SD) -->
  <div class="card mb-3" id="sectionGeneralNotes">
    <div class="card-header fw-bold">Keterangan</div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Nomor Surat</label>
          <input type="text" name="letter_number" id="genLetterNumber" class="form-control" value="<?= old('letter_number') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Alasan Mutasi</label>
          <textarea name="reason" id="genReasonInput" class="form-control" rows="2"><?= old('reason') ?></textarea>
        </div>
        <div class="col-md-6">
          <label class="form-label">Dokumen Pendukung (PDF/Gambar)</label>
          <input type="file" name="attachment" id="genAttachmentInput" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
        </div>
      </div>
    </div>
  </div>

  <div class="mb-3">
    <button type="submit" class="btn btn-success btn-lg" id="btnSubmitMutation">
      <i class="bi bi-check2-circle me-1"></i>Simpan Mutasi
    </button>
    <a href="<?= base_url('admin/student-mutation') ?>" class="btn btn-outline-secondary btn-lg">Batal</a>
  </div>
</form>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const IS_SD_SCHOOL = <?= !empty($isSdSchool) ? 'true' : 'false' ?>;
const STUDENT_INFO_URL = "<?= base_url('admin/student-mutation/student-info') ?>";

function applyReasonPreset() {
  const preset = document.getElementById('reasonPreset');
  const input = document.getElementById('sdReasonInput');
  if (preset && input && preset.value) {
    input.value = preset.value;
  }
}

function toggleNumberMode() {
  const manualRadio = document.getElementById('numModeManual');
  const preview = document.getElementById('autoNumberPreview');
  const manualInput = document.getElementById('sdLetterNumberManual');
  if (!manualRadio || !preview || !manualInput) return;

  if (manualRadio.checked) {
    preview.style.display = 'none';
    manualInput.style.display = 'block';
    manualInput.disabled = false;
  } else {
    preview.style.display = 'block';
    manualInput.style.display = 'none';
    manualInput.disabled = true;
  }
}

function toggleFields() {
  const type = document.getElementById('mutationType').value;
  const isSdKeluar = IS_SD_SCHOOL && type === 'keluar';

  const toClassSelect       = document.getElementById('toClassSelect');
  const toClassActiveSelect = document.getElementById('toClassActiveSelect');
  const labelActiveOnly     = document.getElementById('labelActiveOnly');
  const fromClassSelect     = document.getElementById('fromClassSelect');
  const afFromClassId       = document.getElementById('afFromClassId');

  // Sembunyikan semua section dinamis
  document.getElementById('sectionNewStudent').style.display = 'none';
  document.getElementById('fieldStudentSelect').style.display = 'none';
  document.getElementById('fieldFromSchool').style.display = 'none';
  document.getElementById('fieldToSchool').style.display = 'none';
  document.getElementById('fieldFromClass').style.display = 'none';
  document.getElementById('fieldToClass').style.display = 'none';

  const sdNotice     = document.getElementById('sdKeluarNotice');
  const sdAutofill   = document.getElementById('sdStudentAutofillBox');
  const sdToAddr     = document.getElementById('fieldToSchoolAddress');
  const sdLetterSec  = document.getElementById('sectionSdLetter');
  const genNotesSec  = document.getElementById('sectionGeneralNotes');

  if (sdNotice) sdNotice.style.display = 'none';
  if (sdAutofill) sdAutofill.style.display = 'none';
  if (sdToAddr) sdToAddr.style.display = 'none';
  if (sdLetterSec) sdLetterSec.style.display = 'none';
  if (genNotesSec) genNotesSec.style.display = 'block';

  // Reset nama field ganda agar tidak bentrok saat submit
  toClassSelect.name       = '';
  toClassActiveSelect.name = '';
  labelActiveOnly.style.display = 'none';

  const sdReason  = document.getElementById('sdReasonInput');
  const genReason = document.getElementById('genReasonInput');
  const sdNum     = document.getElementById('sdLetterNumberManual');
  const genNum    = document.getElementById('genLetterNumber');
  const sdAtt     = document.getElementById('sdAttachmentInput');
  const genAtt    = document.getElementById('genAttachmentInput');

  if (isSdKeluar) {
    if (sdReason)  sdReason.disabled = false;
    if (genReason) genReason.disabled = true;
    if (genNum)    genNum.disabled = true;
    if (sdAtt)     sdAtt.disabled = false;
    if (genAtt)    genAtt.disabled = true;
    if (fromClassSelect) fromClassSelect.disabled = true;
    if (afFromClassId)   afFromClassId.disabled = false;
    toggleNumberMode();
  } else {
    if (sdReason)  sdReason.disabled = true;
    if (genReason) genReason.disabled = false;
    if (sdNum)     sdNum.disabled = true;
    if (genNum)    genNum.disabled = false;
    if (sdAtt)     sdAtt.disabled = true;
    if (genAtt)    genAtt.disabled = false;
    if (fromClassSelect) fromClassSelect.disabled = false;
    if (afFromClassId)   afFromClassId.disabled = true;
    document.getElementById('bkWarningBox').style.display = 'none';
    document.getElementById('missingFieldsAlert').style.display = 'none';
  }

  if (type === 'masuk') {
    document.getElementById('sectionNewStudent').style.display = 'block';
    document.getElementById('fieldFromSchool').style.display = 'block';
    document.getElementById('fieldToClass').style.display = 'block';

    toClassSelect.style.display       = 'none';
    toClassActiveSelect.style.display = 'block';
    toClassActiveSelect.name          = 'to_class_id';
    labelActiveOnly.style.display     = 'inline-block';

  } else if (type === 'keluar') {
    document.getElementById('fieldStudentSelect').style.display = 'block';
    document.getElementById('fieldToSchool').style.display = 'block';

    if (isSdKeluar) {
      if (sdNotice) sdNotice.style.display = 'block';
      if (sdAutofill) sdAutofill.style.display = 'block';
      if (sdToAddr) sdToAddr.style.display = 'block';
      if (sdLetterSec) sdLetterSec.style.display = 'block';
      if (genNotesSec) genNotesSec.style.display = 'none';
    }

  } else if (type === 'pindah_kelas') {
    document.getElementById('fieldStudentSelect').style.display = 'block';
    document.getElementById('fieldFromClass').style.display = 'block';
    document.getElementById('fieldToClass').style.display = 'block';

    toClassSelect.style.display       = 'block';
    toClassActiveSelect.style.display = 'none';
    toClassSelect.name                = 'to_class_id';
  }

  if (window.jQuery && $.fn.select2) {
    $('#studentSelect').select2({
      placeholder: "-- Cari Nama / NISN Siswa --",
      allowClear: true,
      width: '100%'
    });
  }
}

async function loadStudentAutofill(studentId) {
  const type = document.getElementById('mutationType').value;
  if (!IS_SD_SCHOOL || type !== 'keluar' || !studentId) {
    document.getElementById('bkWarningBox').style.display = 'none';
    document.getElementById('missingFieldsAlert').style.display = 'none';
    return;
  }

  const loading = document.getElementById('autofillLoading');
  if (loading) loading.style.display = 'block';

  try {
    const resp = await fetch(`${STUDENT_INFO_URL}/${encodeURIComponent(studentId)}`, {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    });
    if (!resp.ok) throw new Error('HTTP ' + resp.status);
    const data = await resp.json();
    if (!data || !data.ok) return;

    const st = data.student || {};
    const pr = data.parent || {};

    const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v || ''; };
    setVal('afStudentName', st.name);
    setVal('afStudentNik', st.nik);
    setVal('afStudentNisn', st.nisn);
    setVal('afBirthPlace', st.birth_place);
    setVal('afBirthDate', st.birth_date);
    setVal('afClassName', data.class_name);
    setVal('afFromClassId', data.class_id);
    if (data.semester) setVal('afSemester', data.semester);
    setVal('afParentName', pr.name);
    setVal('afParentJob', pr.job);
    setVal('afParentAddress', pr.address);

    const srcBadge = document.getElementById('parentSourceBadge');
    if (srcBadge) {
      if (pr.source) {
        srcBadge.textContent = 'Diambil dari: ' + pr.source;
        srcBadge.style.display = 'inline-block';
      } else {
        srcBadge.style.display = 'none';
      }
    }

    // Tampilkan peringatan jika ada data surat kosong
    const missBox = document.getElementById('missingFieldsAlert');
    if (missBox) {
      if (Array.isArray(data.missing_fields) && data.missing_fields.length > 0) {
        missBox.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i><strong>Data belum lengkap di master siswa:</strong> '
          + data.missing_fields.join(', ')
          + '. Anda dapat melengkapinya langsung pada kolom di bawah ini, atau jika dikosongkan akan tercetak titik-titik.';
        missBox.style.display = 'block';
      } else {
        missBox.style.display = 'none';
      }
    }

    // Peringatan kasus BK aktif
    const bkBox = document.getElementById('bkWarningBox');
    const bkDetail = document.getElementById('bkWarningDetail');
    const bkChk = document.getElementById('bkConfirmedCheckbox');
    if (bkBox && bkDetail && bkChk) {
      if (data.active_bk_count > 0) {
        const listHtml = (data.active_bk_cases || []).map(c =>
          `<li><code>${c.case_code || '-'}</code> — ${c.category || 'Kasus BK'} (${c.severity || '-'}, Status: ${c.status || '-'})</li>`
        ).join('');
        bkDetail.innerHTML = `Siswa ini masih memiliki <strong>${data.active_bk_count} kasus BK belum selesai</strong>:<ul class="mb-1 mt-1">${listHtml}</ul>`;
        bkBox.style.display = 'block';
        bkChk.required = true;
      } else {
        bkBox.style.display = 'none';
        bkChk.required = false;
        bkChk.checked = false;
      }
    }
  } catch (err) {
    console.warn('Auto-isi siswa gagal:', err);
  } finally {
    if (loading) loading.style.display = 'none';
  }
}

document.addEventListener('DOMContentLoaded', function() {
  toggleFields();

  const studentSelect = document.getElementById('studentSelect');
  if (studentSelect) {
    studentSelect.addEventListener('change', function() {
      loadStudentAutofill(this.value);
    });
    if (window.jQuery) {
      $('#studentSelect').on('select2:select select2:clear', function() {
        loadStudentAutofill($(this).val());
      });
    }
    if (studentSelect.value) {
      loadStudentAutofill(studentSelect.value);
    }
  }
});
</script>
<?= $this->endSection() ?>
