<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid py-2">
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-3">
        <div>
            <h5 class="mb-0 fw-bold">Preview Konversi Nilai</h5>
            <p class="text-muted small mb-0">
                <?= esc($test['subject_name']) ?> &bull;
                <span class="font-monospace">[<?= esc($test['bank_code']) ?>]</span> &bull; Kelas:
                <strong><?= esc($class_name) ?></strong>
            </p>
        </div>
        <div>
            <a href="<?= site_url('admin/cbt/convertnilai') ?>" class="btn btn-outline-secondary btn-sm px-3 py-2">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-8">
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white">
                    <h6 class="mb-0 fw-bold">Daftar Hasil Konversi</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 50px;" class="text-center">No</th>
                                    <th>Nama Siswa</th>
                                    <th class="text-center">Nilai CBT (NX)</th>
                                    <th class="text-center bg-light">Nilai Konversi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($results as $i => $r): ?>
                                    <?php $ikut = $r['ikut_ujian'] ?? true; ?>
                                    <tr class="<?= $ikut ? '' : 'table-warning' ?>">
                                        <td class="text-center">
                                            <?= $i + 1 ?>
                                        </td>
                                        <td>
                                            <?= esc($r['student_name']) ?>
                                            <div class="text-muted extra-small">
                                                <?= esc($r['nis']) ?>
                                            </div>
                                            <?php if (!$ikut): ?>
                                                <span class="badge bg-warning text-dark" style="font-size:0.6rem;">
                                                    <i class="bi bi-exclamation-triangle"></i> Tidak ikut ujian
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?= $ikut ? $r['raw_score'] : '<span class="text-muted">-</span>' ?>
                                        </td>
                                        <td class="text-center fw-bold <?= $ikut ? 'text-primary' : 'text-muted' ?> bg-light">
                                            <?= $r['converted_score'] ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-primary">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0 fw-bold">3. Simpan Nilai ke Raport</h6>
                </div>
                <div class="card-body">
                    <div class="alert alert-info small py-2 mb-3">
                        <i class="bi bi-info-circle"></i> Nilai hanya akan diperbarui jika hasil konversi <strong>lebih
                            besar</strong> dari nilai yang sudah ada di raport.
                    </div>

                    <form action="<?= site_url('admin/cbt/convertnilai/save') ?>" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="subject_id" value="<?= $test['subject_id'] ?>">
                        <input type="hidden" name="year_id" value="<?= $activeYear['id'] ?? 0 ?>">

                        <!-- Hidden inputs for scores mapping -->
                        <?php foreach ($results as $r): ?>
                            <input type="hidden" name="student_scores[<?= $r['student_id'] ?>]"
                                value="<?= $r['converted_score'] ?>">
                        <?php endforeach; ?>

                        <div class="mb-3">
                            <label class="form-label">Tujuan Penyimpanan</label>
                            <select name="dest_type" id="dest_type" class="form-select" required>
                                <option value="">-- Pilih Tujuan --</option>
                                <option value="formatif" <?= (isset($target_dest_type) && $target_dest_type === 'formatif') ? 'selected' : '' ?>>Nilai Formatif (Materi)</option>
                                <option value="sumatif" <?= (isset($target_dest_type) && $target_dest_type === 'sumatif') ? 'selected' : '' ?>>Nilai Sumatif (Tulis / Penugasan)</option>
                                <option value="final" <?= (isset($target_dest_type) && $target_dest_type === 'final') ? 'selected' : '' ?>>Nilai Akhir (Semester)</option>
                                <option value="pts" <?= (isset($target_dest_type) && $target_dest_type === 'pts') ? 'selected' : '' ?>>Nilai PTS (Tengah Semester)</option>
                            </select>
                            <div class="form-text">Nilai PTS disimpan terpisah dan tidak masuk perhitungan rapor akhir.</div>
                        </div>

                        <div id="section_semester" class="mb-3 d-none">
                            <label class="form-label">Semester</label>
                            <select name="semester" class="form-select">
                                <option value="1" <?= ($activeYear['semester'] ?? '') == '1' ? 'selected' : '' ?>>Semester
                                    1 (Ganjil)</option>
                                <option value="2" <?= ($activeYear['semester'] ?? '') == '2' ? 'selected' : '' ?>>Semester
                                    2 (Genap)</option>
                            </select>
                        </div>

                        <!-- Formatif Only -->
                        <div id="section_formatif" class="<?= (isset($target_dest_type) && $target_dest_type === 'formatif') ? '' : 'd-none' ?>">
                            <div class="mb-3">
                                <label class="form-label">Pilih Lingkup Materi (ATP)</label>
                                <select name="material_id" class="form-select">
                                    <option value="">-- Pilih Lingkup Materi --</option>
                                    <?php foreach ($materials as $m): ?>
                                        <option value="<?= $m['id'] ?>" <?= (!empty($target_material_id) && $target_material_id == $m['id']) ? 'selected' : '' ?>>
                                            SM <?= $m['semester'] ?>: <?= esc($m['title']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Metode/Jenis</label>
                                <input type="text" name="material_method" class="form-control" value="Tulis"
                                    placeholder="Contoh: Tulis, Lisan, Praktek">
                            </div>
                        </div>

                        <!-- Sumatif Only -->
                        <div id="section_sumatif" class="mb-3 d-none">
                            <label class="form-label">Metode Sumatif</label>
                            <select name="sumatif_method" id="sumatif_method" class="form-select">
                                <option value="tulis" selected>Tulis (Ujian / Tes)</option>
                                <option value="penugasan">Penugasan</option>
                            </select>
                            <div class="form-text">Nilai dari ujian CBT secara default disimpan pada metode <strong>Tulis</strong>. Untuk nilai tengah semester, gunakan tujuan <em>Nilai PTS</em>.</div>
                        </div>

                        <hr>
                        <div class="text-muted small mb-3">
                            <strong>Parameter Konversi:</strong><br>
                            Range Target:
                            <?= $yb ?> -
                            <?= $ya ?><br>
                            Range Asli:
                            <?= $xb ?> -
                            <?= $xa ?>
                        </div>

                        <button type="submit" class="btn btn-success w-100 py-2 fw-bold"
                            onclick="return confirm('Apakah Anda yakin ingin menyimpan nilai konversi ini ke raport?')">
                            <i class="bi bi-save"></i> Simpan ke Raport
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function syncDestTypeSections() {
        const destSelect = document.getElementById('dest_type');
        const type = destSelect ? destSelect.value : '';
        const s_sem = document.getElementById('section_semester');
        const s_for = document.getElementById('section_formatif');
        const s_sum = document.getElementById('section_sumatif');
        const sumMethodSelect = document.getElementById('sumatif_method');

        s_sem.classList.add('d-none');
        s_for.classList.add('d-none');
        s_sum.classList.add('d-none');

        if (type === 'formatif') {
            s_for.classList.remove('d-none');
        } else if (type === 'sumatif') {
            s_sem.classList.remove('d-none');
            s_sum.classList.remove('d-none');
            if (sumMethodSelect && !sumMethodSelect.value) {
                sumMethodSelect.value = 'tulis';
            }
        } else if (type === 'final') {
            s_sem.classList.remove('d-none');
        } else if (type === 'pts') {
            // PTS butuh semester
            s_sem.classList.remove('d-none');
        }
    }

    document.getElementById('dest_type').addEventListener('change', syncDestTypeSections);
    document.addEventListener('DOMContentLoaded', syncDestTypeSections);
</script>

<?= $this->endSection() ?>