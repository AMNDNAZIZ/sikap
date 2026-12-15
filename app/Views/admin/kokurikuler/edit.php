<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<?php
$selectedLevels = array_values(array_filter(array_map('trim', explode(',', (string)($document['level_kelas'] ?? '')))));
$selectedDimensi = json_decode($document['dimensi_profil'] ?? '[]', true) ?: [];
$selectedKemitraan = json_decode($document['kemitraan'] ?? '[]', true) ?: [];
$selectedTeknologi = json_decode($document['teknologi_digital'] ?? '[]', true) ?: [];
$aiKegiatan = json_decode($document['kegiatan_kokurikuler'] ?? '[]', true) ?: [];
$hasAiSection = ($document['status'] === 'completed')
    || !empty($document['tujuan_pembelajaran'])
    || !empty($document['praktik_pedagogis'])
    || !empty($document['lingkungan_belajar'])
    || !empty($aiKegiatan);

$kemitraanOptions = [
    'Kepala Sekolah',
    'Pendidik',
    'Tenaga Kependidikan',
    'Warga Sekolah Lain',
    'Orang Tua',
    'Komunitas',
    'Dunia Industri',
    'Tokoh Masyarakat',
    'Instansi Lain',
    'Media',
];
foreach ($selectedKemitraan as $item) {
    if ($item !== '' && !in_array($item, $kemitraanOptions, true)) {
        $kemitraanOptions[] = $item;
    }
}

$teknologiOptions = [
    'Media Sosial',
    'Tayangan Video',
    'Internet',
];
foreach ($selectedTeknologi as $item) {
    if ($item !== '' && !in_array($item, $teknologiOptions, true)) {
        $teknologiOptions[] = $item;
    }
}

$kaihItems = ($jenisKokurikuler === '7kaih') ? ($kegiatanDetail['items'] ?? []) : [];
$lainnyaText = ($jenisKokurikuler === 'lainnya') ? (string)($kegiatanDetail['text'] ?? ($document['kegiatan_detail'] ?? '')) : '';
// Jika kegiatan_detail sebelumnya JSON valid dengan key text kosong, jangan tampilkan JSON mentah
if ($jenisKokurikuler === 'lainnya' && is_array($kegiatanDetail) && array_key_exists('text', $kegiatanDetail)) {
    $lainnyaText = (string)$kegiatanDetail['text'];
}
$lainnyaItems = ($jenisKokurikuler === 'lainnya' && !empty($kegiatanDetail['items']) && is_array($kegiatanDetail['items']))
    ? $kegiatanDetail['items']
    : [];
?>

<!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />

<style>
    .select2-container {
        width: 100% !important;
    }
    .select2-container .select2-selection--multiple {
        min-height: 38px;
    }
    .select2-dropdown,
    .select2-container--open {
        z-index: 10000 !important;
    }
    .form-group-select2 {
        position: relative;
        margin-bottom: 1.5rem;
    }
    .mb-3 {
        margin-bottom: 1.5rem !important;
    }
    #kaih_section, #lintas_disiplin_section, #lainnya_section {
        margin-top: 1rem;
        margin-bottom: 2rem;
    }
</style>

<div class="container-fluid">
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-4">
        <div>
            <h4 class="mb-0"><?= esc($title) ?></h4>
            <small class="text-muted">Perbarui informasi perencanaan<?= $hasAiSection ? ' maupun konten rancangan pembelajaran' : '' ?> dokumen kokurikuler</small>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= base_url('admin/kokurikuler/view/' . $document['id']) ?>" class="btn btn-outline-info">
                <i class="bi bi-eye"></i> Lihat Detail
            </a>
            <a href="<?= base_url('admin/kokurikuler') ?>" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>
    </div>

    <?php if (!empty($isMultiLevelLegacy)): ?>
        <div class="alert alert-danger border-danger shadow-sm">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div>
                    <h6 class="alert-heading fw-bold mb-1">
                        <i class="bi bi-diagram-2-fill me-1"></i> Dokumen Perencanaan Masih Lintas Level (Level <?= esc(implode(', ', $selectedLevels)) ?>)
                    </h6>
                    <p class="mb-2 small">
                        Berdasarkan ketentuan terbaru, setiap dokumen perencanaan kokurikuler hanya mencakup <strong>1 level kelas</strong>.
                        Jika ada level yang sudah terlanjur memiliki penilaian siswa atau pelaksanaan, <strong>jangan melepas/menghapusnya secara manual</strong> — gunakan tombol pemisahan agar seluruh nilai siswa tetap utuh 100%.
                    </p>
                    <?php if (!empty($levelUsageSummary)): ?>
                        <div class="d-flex flex-wrap gap-2 small">
                            <?php foreach ($levelUsageSummary as $lvlKey => $lvlInfo): ?>
                                <span class="badge <?= !empty($lvlInfo['has_usage']) ? 'bg-dark' : 'bg-secondary' ?>">
                                    Level <?= esc($lvlKey) ?>:
                                    <?= (int)($lvlInfo['penilaian_count'] ?? 0) ?> penilaian,
                                    <?= (int)($lvlInfo['pelaksanaan_count'] ?? 0) ?> pelaksanaan
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <button type="button" class="btn btn-warning fw-bold flex-shrink-0 shadow-sm" id="btn_split_levels">
                    <i class="bi bi-diagram-2 me-1"></i> Pisahkan per Level Sekarang
                </button>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($penilaianCount > 0): ?>
        <div class="alert alert-warning shadow-sm">
            <i class="bi bi-shield-exclamation me-1"></i>
            <strong>Perhatian Penilaian Aktif:</strong> Dokumen ini sudah memiliki <strong><?= (int)$penilaianCount ?> data penilaian siswa</strong>.
            Anda tetap bebas mengedit Tema, Bentuk Kegiatan, Pertemuan, Kemitraan, Teknologi Digital, dan narasi Konten Pembelajaran, namun
            <strong>Jenis Kokurikuler</strong> serta pasangan <strong>Dimensi &amp; Sub Dimensi</strong> tidak boleh diubah agar nilai siswa yang sudah masuk tetap utuh.
        </div>
    <?php endif; ?>

    <?php if ($maxFilledPertemuan > 0): ?>
        <div class="alert alert-info shadow-sm">
            <i class="bi bi-info-circle me-1"></i>
            <strong>Pelaksanaan Sudah Berjalan:</strong> Data pelaksanaan sudah terisi hingga <strong>Pertemuan ke-<?= (int)$maxFilledPertemuan ?></strong>. Jumlah pertemuan tidak dapat dikurangi di bawah <?= (int)$maxFilledPertemuan ?>.
        </div>
    <?php endif; ?>

    <form id="formEditKokurikuler">
        <?= csrf_field() ?>
        <?php if ($hasAiSection): ?>
            <input type="hidden" name="has_ai_section" value="1">
        <?php endif; ?>

        <!-- Step 1: Informasi Dasar -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-1-circle"></i> Informasi Dasar</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <!-- Tahun Ajaran -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Tahun Ajaran <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" value="<?= esc($document['year_name'] ?? '-') ?>" readonly>
                        <small class="text-muted">Mengikuti tahun ajaran dokumen</small>
                    </div>

                    <!-- Semester -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Semester <span class="text-danger">*</span></label>
                        <select name="semester" id="semester" class="form-select" required>
                            <option value="">-- Pilih Semester --</option>
                            <option value="1" <?= (string)$document['semester'] === '1' ? 'selected' : '' ?>>Semester 1 (Ganjil)</option>
                            <option value="2" <?= (string)$document['semester'] === '2' ? 'selected' : '' ?>>Semester 2 (Genap)</option>
                        </select>
                    </div>

                    <!-- Fase -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Fase <span class="text-danger">*</span></label>
                        <?php if (!empty($waliRestriction)): ?>
                            <select name="fase" id="fase" class="form-select" style="pointer-events: none; background-color: #e9ecef;" tabindex="-1" required>
                                <option value="<?= esc($waliRestriction['fase']) ?>" selected>Fase <?= esc($waliRestriction['fase']) ?> (Kelas <?= esc($waliRestriction['level']) ?>)</option>
                            </select>
                            <small class="text-muted">Terkunci sesuai kelas yang Anda walikan (<?= esc($waliRestriction['class_name']) ?>)</small>
                        <?php else: ?>
                            <select name="fase" id="fase" class="form-select" required>
                                <option value="">-- Pilih Fase --</option>
                                <?php if ($schoolLevel == 1): ?>
                                    <option value="A" <?= $document['fase'] === 'A' ? 'selected' : '' ?>>Fase A (Kelas 1-2)</option>
                                    <option value="B" <?= $document['fase'] === 'B' ? 'selected' : '' ?>>Fase B (Kelas 3-4)</option>
                                    <option value="C" <?= $document['fase'] === 'C' ? 'selected' : '' ?>>Fase C (Kelas 5-6)</option>
                                <?php elseif ($schoolLevel == 2): ?>
                                    <option value="D" <?= $document['fase'] === 'D' ? 'selected' : '' ?>>Fase D (Kelas 7-9)</option>
                                <?php elseif ($schoolLevel == 3): ?>
                                    <option value="E" <?= $document['fase'] === 'E' ? 'selected' : '' ?>>Fase E (Kelas 10)</option>
                                    <option value="F" <?= $document['fase'] === 'F' ? 'selected' : '' ?>>Fase F (Kelas 11-12)</option>
                                <?php else: ?>
                                    <?php foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $f): ?>
                                        <option value="<?= $f ?>" <?= $document['fase'] === $f ? 'selected' : '' ?>>Fase <?= $f ?></option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        <?php endif; ?>
                    </div>

                    <!-- Level Kelas -->
                    <div class="col-md-6 mb-3 form-group-select2">
                        <label class="form-label">Level Kelas <span class="text-danger">*</span></label>
                        <select name="<?= !empty($isMultiLevelLegacy) ? 'level_kelas[]' : 'level_kelas' ?>" id="level_kelas" class="form-select" <?= !empty($isMultiLevelLegacy) ? 'multiple' : '' ?> required>
                            <option value="">-- Pilih Fase terlebih dahulu --</option>
                        </select>
                        <?php if (!empty($waliRestriction)): ?>
                            <small class="text-muted">Terkunci khusus untuk level kelas Anda (Kelas <?= esc($waliRestriction['level']) ?>)</small>
                        <?php elseif (!empty($isMultiLevelLegacy)): ?>
                            <small class="text-muted">Dokumen lama lintas level. Anda hanya dapat melepas level yang belum dinilai, atau klik <strong>Pisahkan per Level Sekarang</strong> di atas.</small>
                        <?php else: ?>
                            <small class="text-muted">Pilih 1 level kelas sesuai fase (1 perencanaan berlaku untuk 1 level kelas)</small>
                        <?php endif; ?>
                    </div>

                    <!-- Jumlah Pertemuan -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Jumlah Pertemuan <span class="text-danger">*</span></label>
                        <input type="number" name="jumlah_pertemuan" id="jumlah_pertemuan" class="form-control"
                               min="<?= max(1, (int)$maxFilledPertemuan) ?>"
                               value="<?= esc($document['jumlah_pertemuan']) ?>" required>
                        <small class="text-muted">Masukkan jumlah pertemuan yang direncanakan</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Step 2: Dimensi Profil Lulusan -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-2-circle"></i> Dimensi Profil Lulusan (DPL)</h5>
            </div>
            <div class="card-body">
                <div class="mb-3 form-group-select2">
                    <label class="form-label">Pilih Dimensi Profil Lulusan <span class="text-danger">*</span></label>
                    <select name="dimensi_profil[]" id="dimensi_profil" class="form-select" multiple required>
                        <?php
                        $allDimensiOptions = [
                            'Keimanan dan Ketakwaan Terhadap Tuhan YME' => '1. Keimanan dan Ketakwaan Terhadap Tuhan YME',
                            'Kewargaan' => '2. Kewargaan',
                            'Penalaran Kritis' => '3. Penalaran Kritis',
                            'Kreativitas' => '4. Kreativitas',
                            'Kemandirian' => '5. Kemandirian',
                            'Kolaborasi' => '6. Kolaborasi',
                            'Kesehatan' => '7. Kesehatan',
                            'Komunikasi' => '8. Komunikasi',
                        ];
                        foreach ($allDimensiOptions as $val => $label):
                        ?>
                            <option value="<?= esc($val) ?>" <?= in_array($val, $selectedDimensi, true) ? 'selected' : '' ?>>
                                <?= esc($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted">Pilih minimal 1 dan maksimal 3 dimensi</small>
                </div>
            </div>
        </div>

        <!-- Step 3: Tema dan Bentuk Kegiatan -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="bi bi-3-circle"></i> Tema dan Bentuk Kegiatan</h5>
            </div>
            <div class="card-body">
                <!-- Tema -->
                <div class="mb-3">
                    <label class="form-label">Tema Kegiatan <span class="text-danger">*</span></label>
                    <input type="text" name="tema" id="tema" class="form-control" value="<?= esc($document['tema']) ?>" required>
                </div>

                <!-- Jenis Kokurikuler -->
                <div class="mb-3">
                    <label class="form-label">Jenis Kokurikuler <span class="text-danger">*</span></label>
                    <select name="jenis_kokurikuler" id="jenis_kokurikuler" class="form-select" required>
                        <option value="">-- Pilih Jenis Kokurikuler --</option>
                        <option value="lintas_disiplin" <?= $jenisKokurikuler === 'lintas_disiplin' ? 'selected' : '' ?>>Kolaboratif Lintas Disiplin Ilmu</option>
                        <option value="7kaih" <?= $jenisKokurikuler === '7kaih' ? 'selected' : '' ?>>Melalui 7 KAIH (Kegiatan Anak Indonesia Hebat)</option>
                        <option value="lainnya" <?= $jenisKokurikuler === 'lainnya' ? 'selected' : '' ?>>Kegiatan Lainnya</option>
                    </select>
                </div>

                <!-- Bentuk Kegiatan Konkret -->
                <div class="mb-3">
                    <label class="form-label">Bentuk Kegiatan Konkret <span class="text-danger">*</span></label>
                    <input type="text" name="bentuk_kegiatan_konkret" id="bentuk_kegiatan_konkret" class="form-control"
                           value="<?= esc($document['bentuk_kegiatan_konkret'] ?? '') ?>" required>
                    <small class="text-muted">Jelaskan kegiatan nyata yang akan dilakukan siswa (akan muncul di rapor)</small>
                </div>

                <!-- A. Lintas Disiplin Ilmu -->
                <div id="lintas_disiplin_section" class="d-none">
                    <div class="alert alert-primary">
                        <strong>Kolaboratif Lintas Disiplin Ilmu</strong><br>
                        Pilih minimal 2 mata pelajaran dan tujuan pembelajaran untuk setiap mata pelajaran.
                    </div>
                    <div id="lintas_subjects_container"></div>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="btn_add_subject">
                        <i class="bi bi-plus-circle"></i> Tambah Mata Pelajaran
                    </button>
                </div>

                <!-- B. 7 KAIH -->
                <div id="kaih_section" class="d-none">
                    <div class="alert alert-primary">
                        <strong>7 KAIH (Kegiatan Anak Indonesia Hebat)</strong><br>
                        Pilih minimal 1 kegiatan dari 7 kebiasaan positif dan tentukan dimensi profil untuk setiap kebiasaan.
                    </div>
                    <div id="kaih_items_container"></div>
                    <button type="button" class="btn btn-sm btn-primary" id="btn_add_kaih">
                        <i class="bi bi-plus-circle"></i> Tambah Kebiasaan
                    </button>
                </div>

                <!-- C. Lainnya -->
                <div id="lainnya_section" class="d-none">
                    <div class="alert alert-primary">
                        <strong>Kegiatan Lainnya</strong><br>
                        Jelaskan nilai-nilai, kekhasan sekolah, keunggulan yang dimiliki, atau kebijakan daerah setempat.
                    </div>
                    <textarea name="lainnya_text" id="lainnya_text" class="form-control mb-3" rows="5"
                              placeholder="Jelaskan kegiatan lainnya yang akan dilakukan..."><?= esc($lainnyaText) ?></textarea>

                    <div class="card border-secondary mb-2">
                        <div class="card-header bg-light py-2">
                            <h6 class="mb-0"><i class="bi bi-list-check me-1"></i> Sub Dimensi untuk Penilaian</h6>
                            <small class="text-muted">Tentukan sub dimensi yang menjadi aspek penilaian kegiatan ini.</small>
                        </div>
                        <div class="card-body pb-2">
                            <div id="lainnya_subdimensi_container"></div>
                            <button type="button" class="btn btn-sm btn-outline-secondary mt-1" id="btn_add_lainnya_subdimensi">
                                <i class="bi bi-plus-circle"></i> Tambah Sub Dimensi
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Step 4: Kemitraan dan Teknologi -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="bi bi-4-circle"></i> Kemitraan dan Teknologi Digital</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3 form-group-select2">
                        <label class="form-label">Kemitraan Pembelajaran</label>
                        <select name="kemitraan[]" id="kemitraan" class="form-select" multiple>
                            <?php foreach ($kemitraanOptions as $opt): ?>
                                <option value="<?= esc($opt) ?>" <?= in_array($opt, $selectedKemitraan, true) ? 'selected' : '' ?>>
                                    <?= esc($opt) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3 form-group-select2">
                        <label class="form-label">Pemanfaatan Teknologi Digital</label>
                        <select name="teknologi_digital[]" id="teknologi_digital" class="form-select" multiple>
                            <?php foreach ($teknologiOptions as $opt): ?>
                                <option value="<?= esc($opt) ?>" <?= in_array($opt, $selectedTeknologi, true) ? 'selected' : '' ?>>
                                    <?= esc($opt) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Step 5: Konten Hasil AI (jika sudah ada / completed) -->
        <?php if ($hasAiSection): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="bi bi-5-circle"></i> Konten Rancangan Pembelajaran (Hasil AI / Manual)</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tujuan Pembelajaran</label>
                        <textarea name="tujuan_pembelajaran" id="tujuan_pembelajaran" class="form-control" rows="4"><?= esc($document['tujuan_pembelajaran'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Praktik Pedagogis</label>
                        <textarea name="praktik_pedagogis" id="praktik_pedagogis" class="form-control" rows="4"><?= esc($document['praktik_pedagogis'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Lingkungan Belajar</label>
                        <textarea name="lingkungan_belajar" id="lingkungan_belajar" class="form-control" rows="4"><?= esc($document['lingkungan_belajar'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-2">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label fw-semibold mb-0">Rincian Kegiatan Kokurikuler per Pertemuan</label>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="btn_add_kegiatan_row">
                                <i class="bi bi-plus-circle"></i> Tambah Pertemuan
                            </button>
                        </div>
                        <div id="kegiatan_rows_container">
                            <?php if (!empty($aiKegiatan)): ?>
                                <?php foreach ($aiKegiatan as $k): ?>
                                    <div class="card border mb-2 kegiatan-row-item">
                                        <div class="card-body py-2 px-3">
                                            <div class="row g-2 align-items-start">
                                                <div class="col-md-2">
                                                    <label class="form-label small mb-1">Pertemuan</label>
                                                    <input type="number" name="kegiatan_pertemuan[]" class="form-control form-control-sm" min="1" value="<?= (int)($k['pertemuan'] ?? 1) ?>" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label small mb-1">Nama Kegiatan</label>
                                                    <input type="text" name="kegiatan_nama[]" class="form-control form-control-sm" value="<?= esc($k['kegiatan'] ?? '') ?>" required>
                                                </div>
                                                <div class="col-md-5">
                                                    <label class="form-label small mb-1">Deskripsi</label>
                                                    <textarea name="kegiatan_deskripsi[]" class="form-control form-control-sm" rows="2"><?= esc($k['deskripsi'] ?? '') ?></textarea>
                                                </div>
                                                <div class="col-md-1 text-end pt-md-4">
                                                    <button type="button" class="btn btn-sm btn-outline-danger btn-remove-kegiatan-row" title="Hapus baris">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Submit Buttons -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <a href="<?= base_url('admin/kokurikuler/view/' . $document['id']) ?>" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i> Batal
                    </a>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-outline-primary" id="btn_save_and_ai">
                            <i class="bi bi-magic"></i> <?= $document['status'] === 'completed' ? 'Simpan &amp; Generate Ulang AI' : 'Simpan &amp; Generate AI' ?>
                        </button>
                        <button type="submit" class="btn btn-primary" id="btn_submit">
                            <i class="bi bi-save"></i> Simpan Perubahan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<!-- Template for Lintas Disiplin Subject Item -->
<script type="text/template" id="subject_item_template">
    <div class="card mb-3 subject-item" data-subject-index="{{INDEX}}">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0">Mata Pelajaran <span class="subject-number"></span></h6>
                <button type="button" class="btn btn-sm btn-danger btn-remove-subject">
                    <i class="bi bi-trash"></i> Hapus
                </button>
            </div>
            <div class="mb-3">
                <label class="form-label">Pilih Mata Pelajaran</label>
                <select name="lintas_subjects[]" class="form-select subject-select" required>
                    <option value="">-- Pilih Mata Pelajaran --</option>
                    <?php foreach ($subjects as $subject): ?>
                        <option value="<?= $subject['id'] ?>"><?= esc($subject['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3 form-group-select2">
                <label class="form-label">Pilih Tujuan Pembelajaran</label>
                <select name="lintas_tujuan_{{INDEX}}[]" class="form-select atp-select" multiple required>
                    <option value="">-- Pilih mata pelajaran terlebih dahulu --</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Dimensi Profil untuk TP ini <span class="text-danger">*</span></label>
                <select name="lintas_dimensi_{{INDEX}}" class="form-select dimensi-select" required>
                    <option value="">-- Pilih Dimensi Profil --</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Sub Dimensi <span class="text-danger">*</span></label>
                <select name="lintas_subdimensi_{{INDEX}}" class="form-select subdimensi-select" required disabled>
                    <option value="">-- Pilih Dimensi Profil terlebih dahulu --</option>
                </select>
            </div>
        </div>
    </div>
</script>

<!-- Template for 7 KAIH Item -->
<script type="text/template" id="kaih_item_template">
    <div class="card mb-3 kaih-item" data-kaih-index="{{INDEX}}">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0">Kebiasaan <span class="kaih-number"></span></h6>
                <button type="button" class="btn btn-sm btn-danger btn-remove-kaih">
                    <i class="bi bi-trash"></i> Hapus
                </button>
            </div>
            <div class="mb-3">
                <label class="form-label">Pilih Kebiasaan 7 KAIH <span class="text-danger">*</span></label>
                <select name="kaih_items_{{INDEX}}" class="form-select kaih-select" required>
                    <option value="">-- Pilih Kebiasaan --</option>
                    <option value="Bangun Pagi">1. Bangun Pagi</option>
                    <option value="Beribadah">2. Beribadah</option>
                    <option value="Berolahraga">3. Berolahraga</option>
                    <option value="Makan Sehat">4. Makan Sehat</option>
                    <option value="Belajar">5. Belajar</option>
                    <option value="Bermasyarakat">6. Bermasyarakat</option>
                    <option value="Tidur Lebih Awal">7. Tidur Lebih Awal</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Dimensi Profil untuk Kebiasaan ini <span class="text-danger">*</span></label>
                <select name="kaih_dimensi_{{INDEX}}" class="form-select kaih-dimensi-select" required>
                    <option value="">-- Pilih Dimensi Profil --</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Sub Dimensi <span class="text-danger">*</span></label>
                <select name="kaih_subdimensi_{{INDEX}}" class="form-select kaih-subdimensi-select" required disabled>
                    <option value="">-- Pilih Dimensi Profil terlebih dahulu --</option>
                </select>
            </div>
        </div>
    </div>
</script>

<!-- Template for Lainnya Sub Dimensi Item -->
<script type="text/template" id="lainnya_subdimensi_template">
    <div class="d-flex gap-2 mb-2 lainnya-subdimensi-item" data-index="{{INDEX}}">
        <select name="lainnya_dimensi_{{INDEX}}" class="form-select form-select-sm lainnya-dimensi-select" required>
            <option value="">-- Dimensi --</option>
        </select>
        <select name="lainnya_subdimensi_{{INDEX}}" class="form-select form-select-sm lainnya-subdimensi-select" required disabled>
            <option value="">-- Sub Dimensi --</option>
        </select>
        <button type="button" class="btn btn-sm btn-outline-danger btn-remove-lainnya flex-shrink-0">
            <i class="bi bi-trash"></i>
        </button>
    </div>
</script>

<!-- Template for Kegiatan Kokurikuler Row -->
<script type="text/template" id="kegiatan_row_template">
    <div class="card border mb-2 kegiatan-row-item">
        <div class="card-body py-2 px-3">
            <div class="row g-2 align-items-start">
                <div class="col-md-2">
                    <label class="form-label small mb-1">Pertemuan</label>
                    <input type="number" name="kegiatan_pertemuan[]" class="form-control form-control-sm" min="1" value="{{PERTEMUAN}}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small mb-1">Nama Kegiatan</label>
                    <input type="text" name="kegiatan_nama[]" class="form-control form-control-sm" value="" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label small mb-1">Deskripsi</label>
                    <textarea name="kegiatan_deskripsi[]" class="form-control form-control-sm" rows="2"></textarea>
                </div>
                <div class="col-md-1 text-end pt-md-4">
                    <button type="button" class="btn btn-sm btn-outline-danger btn-remove-kegiatan-row" title="Hapus baris">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</script>

<script>
$(document).ready(function() {
    let subjectCount = 0;
    let kaihCount = 0;
    let lainnyaSubdimensiCount = 0;

    const subDimensiData = <?= json_encode($subDimensiData) ?>;
    const waliRestriction = <?= json_encode($waliRestriction ?? null) ?>;
    const initialLevels = <?= json_encode($selectedLevels) ?>;
    const initialJenis = <?= json_encode($jenisKokurikuler) ?>;
    const initialLintasEntries = <?= json_encode($lintasEntries) ?>;
    const initialKaihItems = <?= json_encode($kaihItems) ?>;
    const initialLainnyaItems = <?= json_encode($lainnyaItems) ?>;
    const isCompleted = <?= $document['status'] === 'completed' ? 'true' : 'false' ?>;

    function populateSubDimensiOptions($select, dimensi, selectedValue = null) {
        $select.empty().append('<option value="">-- Pilih Sub Dimensi --</option>');
        if (dimensi && subDimensiData[dimensi]) {
            subDimensiData[dimensi].forEach(function(sub) {
                $select.append(new Option(sub, sub));
            });
            $select.prop('disabled', false);
            if (selectedValue && subDimensiData[dimensi].includes(selectedValue)) {
                $select.val(selectedValue);
            }
        } else {
            $select.append('<option value="">-- Pilih Dimensi Profil terlebih dahulu --</option>');
            $select.prop('disabled', true);
        }
    }

    function populateDimensiOptions($select, selectedDimensi = null, preselectVal = null) {
        if (!selectedDimensi) {
            selectedDimensi = $('#dimensi_profil').val() || [];
        }
        const currentValue = preselectVal !== null ? preselectVal : $select.val();
        $select.empty().append('<option value="">-- Pilih Dimensi Profil --</option>');

        if (selectedDimensi && selectedDimensi.length > 0) {
            selectedDimensi.forEach(function(dimensi) {
                $select.append(new Option(dimensi, dimensi));
            });
            if (currentValue && selectedDimensi.includes(currentValue)) {
                $select.val(currentValue);
            }
        }
    }

    const isMultiLevelLegacy = <?= !empty($isMultiLevelLegacy) ? 'true' : 'false' ?>;

    function populateLevelOptions(fase, preselectLevels = null) {
        const $levelKelas = $('#level_kelas');
        $levelKelas.empty();

        if (waliRestriction && waliRestriction.level) {
            $levelKelas.prop('disabled', false);
            $levelKelas.append(new Option('Kelas ' + waliRestriction.level, waliRestriction.level, true, true));
            $levelKelas.val(isMultiLevelLegacy ? [waliRestriction.level] : waliRestriction.level).trigger('change');
            $levelKelas.next('.select2-container').css({ 'pointer-events': 'none', 'opacity': '0.92' });
            return;
        }

        if (!fase) {
            $levelKelas.prop('disabled', true);
            $levelKelas.append(new Option('-- Pilih Fase terlebih dahulu --', '', false, false));
            $levelKelas.trigger('change');
            return;
        }

        $levelKelas.prop('disabled', false);
        let options = [];
        switch (fase) {
            case 'A': options = [{value: '1', text: 'Kelas 1'}, {value: '2', text: 'Kelas 2'}]; break;
            case 'B': options = [{value: '3', text: 'Kelas 3'}, {value: '4', text: 'Kelas 4'}]; break;
            case 'C': options = [{value: '5', text: 'Kelas 5'}, {value: '6', text: 'Kelas 6'}]; break;
            case 'D': options = [{value: '7', text: 'Kelas 7'}, {value: '8', text: 'Kelas 8'}, {value: '9', text: 'Kelas 9'}]; break;
            case 'E': options = [{value: '10', text: 'Kelas 10'}]; break;
            case 'F': options = [{value: '11', text: 'Kelas 11'}, {value: '12', text: 'Kelas 12'}]; break;
        }
        if (!isMultiLevelLegacy) {
            $levelKelas.append(new Option('-- Pilih Level Kelas --', '', false, false));
        }
        options.forEach(function(opt) {
            $levelKelas.append(new Option(opt.text, opt.value, false, false));
        });
        if (Array.isArray(preselectLevels) && preselectLevels.length > 0) {
            $levelKelas.val(isMultiLevelLegacy ? preselectLevels : preselectLevels[0]);
        } else if (!isMultiLevelLegacy && options.length === 1) {
            $levelKelas.val(options[0].value);
        }
        $levelKelas.trigger('change');
    }

    $('#level_kelas').select2({
        theme: 'bootstrap-5',
        placeholder: 'Pilih level kelas',
        allowClear: !waliRestriction,
        dropdownParent: $('body'),
        width: '100%'
    });

    $('#dimensi_profil').select2({
        theme: 'bootstrap-5',
        placeholder: 'Pilih dimensi profil (min 1, max 3)',
        maximumSelectionLength: 3,
        allowClear: true,
        dropdownParent: $('body'),
        width: '100%'
    });

    $('#kemitraan').select2({
        theme: 'bootstrap-5',
        placeholder: 'Pilih kemitraan pembelajaran',
        allowClear: true,
        dropdownParent: $('body'),
        width: '100%'
    });

    $('#teknologi_digital').select2({
        theme: 'bootstrap-5',
        placeholder: 'Pilih teknologi digital',
        allowClear: true,
        dropdownParent: $('body'),
        width: '100%'
    });

    function loadSubjectATPs($item, subjectId, preselectTpIds = null) {
        const $atpSelect = $item.find('.atp-select');
        if (!subjectId) {
            $atpSelect.empty().append(new Option('-- Pilih mata pelajaran terlebih dahulu --', '')).trigger('change');
            return;
        }

        $.ajax({
            url: '<?= base_url('admin/kokurikuler/get-atp') ?>/' + subjectId,
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $atpSelect.empty();
                    if (response.data.length > 0) {
                        response.data.forEach(function(tp) {
                            const label = tp.kode_tp ? tp.kode_tp + ' - ' + tp.deskripsi : tp.deskripsi;
                            $atpSelect.append(new Option(label, String(tp.id)));
                        });
                        if (Array.isArray(preselectTpIds) && preselectTpIds.length > 0) {
                            $atpSelect.val(preselectTpIds.map(String));
                        }
                    } else {
                        $atpSelect.append(new Option('Tidak ada Tujuan Pembelajaran untuk mata pelajaran ini', ''));
                    }
                    $atpSelect.trigger('change');
                }
            },
            error: function() {
                alert('Gagal memuat tujuan pembelajaran');
            }
        });
    }

    function addSubjectItem(prefill = null) {
        subjectCount++;
        let template = $('#subject_item_template').html().replace(/\{\{INDEX\}\}/g, subjectCount);
        const $item = $(template);
        $item.find('.subject-number').text(subjectCount);
        $item.attr('data-subject-index', subjectCount);
        $('#lintas_subjects_container').append($item);

        $item.find('.atp-select').select2({
            theme: 'bootstrap-5',
            placeholder: 'Pilih tujuan pembelajaran',
            allowClear: true,
            dropdownParent: $('body'),
            width: '100%'
        });

        const preDimensi = prefill ? (prefill.dimensi_profil || '') : null;
        const preSubDimensi = prefill ? (prefill.sub_dimensi || '') : null;
        populateDimensiOptions($item.find('.dimensi-select'), null, preDimensi);

        if (preDimensi) {
            populateSubDimensiOptions($item.find('.subdimensi-select'), preDimensi, preSubDimensi);
        }

        if (prefill && prefill.subject_id) {
            $item.find('.subject-select').val(String(prefill.subject_id));
            loadSubjectATPs($item, prefill.subject_id, prefill.tp_ids || []);
        }

        updateSubjectNumbers();
    }

    function updateSubjectNumbers() {
        $('.subject-item').each(function(index) {
            $(this).find('.subject-number').text(index + 1);
        });
    }

    function addKaihItem(prefill = null) {
        const template = $('#kaih_item_template').html().replace(/\{\{INDEX\}\}/g, kaihCount);
        const $item = $(template);
        $('#kaih_items_container').append($item);

        const preKaih = prefill ? (prefill.kaih || '') : '';
        const preDim = prefill ? (prefill.dimensi_profil || '') : null;
        const preSub = prefill ? (prefill.sub_dimensi || '') : null;

        if (preKaih) {
            $item.find('.kaih-select').val(preKaih);
        }
        populateDimensiOptions($item.find('.kaih-dimensi-select'), null, preDim);
        if (preDim) {
            populateSubDimensiOptions($item.find('.kaih-subdimensi-select'), preDim, preSub);
        }

        kaihCount++;
        updateKaihNumbers();
    }

    function updateKaihNumbers() {
        $('.kaih-item').each(function(index) {
            $(this).find('.kaih-number').text(index + 1);
        });
    }

    function addLainnyaSubDimensiItem(prefill = null) {
        const template = $('#lainnya_subdimensi_template').html().replace(/\{\{INDEX\}\}/g, lainnyaSubdimensiCount);
        const $item = $(template);
        $('#lainnya_subdimensi_container').append($item);

        const preDim = prefill ? (prefill.dimensi_profil || '') : null;
        const preSub = prefill ? (prefill.sub_dimensi || '') : null;
        populateDimensiOptions($item.find('.lainnya-dimensi-select'), null, preDim);
        if (preDim) {
            populateSubDimensiOptions($item.find('.lainnya-subdimensi-select'), preDim, preSub);
        }

        lainnyaSubdimensiCount++;
    }

    // Event bindings
    $('#fase').on('change', function() {
        populateLevelOptions($(this).val());
    });

    $('#jenis_kokurikuler').on('change', function() {
        const value = $(this).val();
        $('#lintas_disiplin_section, #kaih_section, #lainnya_section').addClass('d-none');

        if (value === 'lintas_disiplin') {
            $('#lintas_disiplin_section').removeClass('d-none');
            if ($('.subject-item').length === 0) {
                addSubjectItem();
            }
        } else if (value === '7kaih') {
            $('#kaih_section').removeClass('d-none');
            if ($('.kaih-item').length === 0) {
                addKaihItem();
            }
        } else if (value === 'lainnya') {
            $('#lainnya_section').removeClass('d-none');
            if ($('.lainnya-subdimensi-item').length === 0) {
                addLainnyaSubDimensiItem();
            }
        }
    });

    $('#btn_add_subject').on('click', function() { addSubjectItem(); });
    $(document).on('click', '.btn-remove-subject', function() {
        if ($('.subject-item').length > 1) {
            $(this).closest('.subject-item').remove();
            updateSubjectNumbers();
        } else {
            alert('Minimal harus ada 1 mata pelajaran');
        }
    });

    $(document).on('change', '.subject-select', function() {
        loadSubjectATPs($(this).closest('.subject-item'), $(this).val());
    });

    $(document).on('change', '.dimensi-select', function() {
        const $sub = $(this).closest('.subject-item').find('.subdimensi-select');
        populateSubDimensiOptions($sub, $(this).val());
    });

    $('#btn_add_kaih').on('click', function() { addKaihItem(); });
    $(document).on('click', '.btn-remove-kaih', function() {
        if ($('.kaih-item').length > 1) {
            $(this).closest('.kaih-item').remove();
            updateKaihNumbers();
        } else {
            alert('Minimal harus ada 1 kebiasaan');
        }
    });

    $(document).on('change', '.kaih-dimensi-select', function() {
        const $sub = $(this).closest('.kaih-item').find('.kaih-subdimensi-select');
        populateSubDimensiOptions($sub, $(this).val());
    });

    $('#btn_add_lainnya_subdimensi').on('click', function() { addLainnyaSubDimensiItem(); });
    $(document).on('click', '.btn-remove-lainnya', function() {
        $(this).closest('.lainnya-subdimensi-item').remove();
    });

    $(document).on('change', '.lainnya-dimensi-select', function() {
        const $sub = $(this).closest('.lainnya-subdimensi-item').find('.lainnya-subdimensi-select');
        populateSubDimensiOptions($sub, $(this).val());
    });

    $('#dimensi_profil').on('change', function() {
        const selectedDimensi = $(this).val() || [];
        $('.dimensi-select, .kaih-dimensi-select, .lainnya-dimensi-select').each(function() {
            populateDimensiOptions($(this), selectedDimensi);
        });
    });

    // Kegiatan row add/remove (Step 5)
    $('#btn_add_kegiatan_row').on('click', function() {
        const nextNum = $('.kegiatan-row-item').length + 1;
        const html = $('#kegiatan_row_template').html().replace(/\{\{PERTEMUAN\}\}/g, nextNum);
        $('#kegiatan_rows_container').append(html);
    });

    $(document).on('click', '.btn-remove-kegiatan-row', function() {
        if ($('.kegiatan-row-item').length > 1) {
            $(this).closest('.kegiatan-row-item').remove();
        } else {
            alert('Minimal harus ada 1 rincian kegiatan.');
        }
    });

    // Initial Pre-population
    populateLevelOptions($('#fase').val(), initialLevels);

    if (initialJenis === 'lintas_disiplin') {
        $('#lintas_disiplin_section').removeClass('d-none');
        if (Array.isArray(initialLintasEntries) && initialLintasEntries.length > 0) {
            initialLintasEntries.forEach(function(entry) {
                addSubjectItem(entry);
            });
        } else {
            addSubjectItem();
        }
    } else if (initialJenis === '7kaih') {
        $('#kaih_section').removeClass('d-none');
        if (Array.isArray(initialKaihItems) && initialKaihItems.length > 0) {
            initialKaihItems.forEach(function(item) {
                addKaihItem(typeof item === 'object' ? item : { kaih: item });
            });
        } else {
            addKaihItem();
        }
    } else if (initialJenis === 'lainnya') {
        $('#lainnya_section').removeClass('d-none');
        if (Array.isArray(initialLainnyaItems) && initialLainnyaItems.length > 0) {
            initialLainnyaItems.forEach(function(item) {
                addLainnyaSubDimensiItem(item);
            });
        } else {
            addLainnyaSubDimensiItem();
        }
    }

    function submitEditForm(triggerRegenerateAI = false) {
        const jenisKokurikuler = $('#jenis_kokurikuler').val();

        if (jenisKokurikuler === 'lintas_disiplin') {
            if ($('.subject-item').length < 2) {
                alert('Minimal harus ada 2 mata pelajaran untuk lintas disiplin ilmu');
                return false;
            }
        } else if (jenisKokurikuler === '7kaih') {
            if ($('.kaih-item').length === 0) {
                alert('Minimal pilih 1 kegiatan 7 KAIH');
                return false;
            }
        } else if (jenisKokurikuler === 'lainnya') {
            if ($('#lainnya_text').val().trim() === '') {
                alert('Jelaskan kegiatan lainnya yang akan dilakukan');
                return false;
            }
            if ($('.lainnya-subdimensi-item').length === 0) {
                alert('Minimal harus ada 1 sub dimensi untuk penilaian');
                return false;
            }
        }

        const dimensi = $('#dimensi_profil').val() || [];
        if (dimensi.length === 0 || dimensi.length > 3) {
            alert('Pilih minimal 1 dan maksimal 3 dimensi profil lulusan');
            return false;
        }

        const rawLevelKelas = $('#level_kelas').val();
        const levelKelas = Array.isArray(rawLevelKelas) ? rawLevelKelas.filter(Boolean) : (rawLevelKelas ? [String(rawLevelKelas)] : []);
        if (levelKelas.length === 0) {
            alert('Pilih level kelas untuk dokumen rencana kokurikuler ini.');
            return false;
        }
        if (!isMultiLevelLegacy && levelKelas.length !== 1) {
            alert('Setiap dokumen perencanaan hanya diperbolehkan mencakup 1 level kelas.');
            return false;
        }

        const bentukKegiatanKonkret = $('#bentuk_kegiatan_konkret').val().trim();
        if (bentukKegiatanKonkret.length < 10) {
            alert('Bentuk kegiatan konkret minimal 10 karakter');
            return false;
        }

        const formEl = document.getElementById('formEditKokurikuler');
        const formData = new FormData(formEl);
        formData.delete('level_kelas[]');
        formData.delete('level_kelas');
        formData.append('level_kelas', levelKelas.join(','));

        const $btnSubmit = $('#btn_submit');
        const $btnAi = $('#btn_save_and_ai');
        $btnSubmit.prop('disabled', true);
        $btnAi.prop('disabled', true);
        if (triggerRegenerateAI) {
            $btnAi.html('<i class="bi bi-hourglass-split"></i> Menyimpan &amp; Generate AI...');
        } else {
            $btnSubmit.html('<i class="bi bi-hourglass-split"></i> Menyimpan...');
        }

        $.ajax({
            url: '<?= base_url('admin/kokurikuler/update/' . $document['id']) ?>',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                if (!response.success) {
                    alert('Error: ' + response.message);
                    resetButtons();
                    return;
                }

                if (!triggerRegenerateAI) {
                    alert(response.message);
                    window.location.href = '<?= base_url('admin/kokurikuler/view/' . $document['id']) ?>';
                    return;
                }

                $.ajax({
                    url: '<?= base_url('admin/kokurikuler/generate-ai/' . $document['id']) ?>',
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
                    },
                    success: function(aiRes) {
                        if (aiRes.success) {
                            alert('Perubahan disimpan dan konten AI berhasil di-generate!');
                        } else {
                            alert('Perubahan disimpan, namun generate AI gagal: ' + aiRes.message);
                        }
                        window.location.href = '<?= base_url('admin/kokurikuler/view/' . $document['id']) ?>';
                    },
                    error: function() {
                        alert('Perubahan disimpan, namun terjadi kesalahan saat memanggil AI. Anda dapat mencoba ulang di halaman detail.');
                        window.location.href = '<?= base_url('admin/kokurikuler/view/' . $document['id']) ?>';
                    }
                });
            },
            error: function(xhr) {
                alert('Terjadi kesalahan saat menyimpan perubahan. Silakan coba lagi.');
                console.error(xhr.responseText);
                resetButtons();
            }
        });
    }

    function resetButtons() {
        $('#btn_submit').prop('disabled', false).html('<i class="bi bi-save"></i> Simpan Perubahan');
        $('#btn_save_and_ai').prop('disabled', false).html('<i class="bi bi-magic"></i> ' + (isCompleted ? 'Simpan & Generate Ulang AI' : 'Simpan & Generate AI'));
    }

    $('#formEditKokurikuler').on('submit', function(e) {
        e.preventDefault();
        submitEditForm(false);
    });

    $('#btn_split_levels').on('click', function() {
        if (!confirm('Pisahkan dokumen lintas-level ini menjadi dokumen terpisah per 1 level sekarang? Seluruh nilai siswa, rubrik, pelaksanaan, dan pelaporan yang sudah terisi tetap aman dan utuh.')) {
            return;
        }
        const $btn = $(this).prop('disabled', true).html('<i class="bi bi-hourglass-split me-1"></i> Memisahkan...');
        $.ajax({
            url: '<?= base_url('admin/kokurikuler/split-levels/' . $document['id']) ?>',
            type: 'POST',
            dataType: 'json',
            data: {
                '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
            },
            success: function(res) {
                if (res && res.success) {
                    alert(res.message);
                    window.location.href = '<?= base_url('admin/kokurikuler') ?>';
                } else {
                    alert((res && res.message) ? res.message : 'Gagal memisahkan dokumen.');
                    $btn.prop('disabled', false).html('<i class="bi bi-diagram-2 me-1"></i> Pisahkan per Level Sekarang');
                }
            },
            error: function() {
                alert('Terjadi kesalahan saat memisahkan dokumen.');
                $btn.prop('disabled', false).html('<i class="bi bi-diagram-2 me-1"></i> Pisahkan per Level Sekarang');
            }
        });
    });

    $('#btn_save_and_ai').on('click', function() {
        const msg = isCompleted
            ? 'Simpan perubahan dan generate ulang konten pembelajaran dengan AI? Isi Tujuan Pembelajaran, Praktik Pedagogis, Lingkungan Belajar, dan Rincian Kegiatan saat ini akan diganti oleh hasil AI baru.'
            : 'Simpan perubahan dan generate konten pembelajaran dengan AI sekarang?';
        if (!confirm(msg)) {
            return;
        }
        submitEditForm(true);
    });
});
</script>

<?= $this->endSection() ?>
