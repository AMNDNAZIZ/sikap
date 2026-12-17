<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid">
  <!-- Header -->
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
      <h4 class="fw-bold mb-1">📋 Kelola Rapor Kelas: <?= esc($class['name']) ?></h4>
      <p class="text-muted mb-0">
        Wali Kelas: <strong><?= esc($class['wali_name'] ?? '-') ?></strong> |
        Tahun Ajaran: <strong><?= esc($activeYear['year'] ?? '-') ?></strong> |
        Semester: <strong><?= $semester == '1' ? '1 (Ganjil)' : '2 (Genap)' ?></strong>
      </p>
    </div>
    <div class="d-flex gap-2">
      <!-- Semester switcher -->
      <div class="btn-group" role="group">
        <a href="<?= site_url("admin/rapor-semester/kelas/{$class['id']}?semester=1") ?>"
           class="btn btn-sm <?= $semester === '1' ? 'btn-primary' : 'btn-outline-primary' ?>">
          Semester 1
        </a>
        <a href="<?= site_url("admin/rapor-semester/kelas/{$class['id']}?semester=2") ?>"
           class="btn btn-sm <?= $semester === '2' ? 'btn-primary' : 'btn-outline-primary' ?>">
          Semester 2
        </a>
      </div>

      <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalConfig">
        ⚙️ Titimangsa
      </button>

      <div class="btn-group">
        <button type="button" class="btn btn-sm btn-success dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" data-bs-popper-config='{"strategy":"fixed"}'>
          🖨️ Cetak Seluruh Kelas
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow border-0 py-2" style="min-width: 280px; z-index: 1060;">
          <li>
            <a class="dropdown-item py-2" href="<?= site_url("admin/rapor-semester/print/{$class['id']}/{$semester}") ?>" target="_blank">
              <i class="bi bi-file-earmark-text text-success me-2"></i><strong>Cetak Nilai Semester</strong><br>
              <small class="text-muted ps-4">Lembar 1 (Nilai) & Lembar 2 (Kokurikuler, Ekskul, Catatan)</small>
            </a>
          </li>
          <li><hr class="dropdown-divider"></li>
          <li>
            <a class="dropdown-item py-2 btn-cetak-kelengkapan"
               href="<?= site_url("admin/rapor-semester/print-awal/{$class['id']}") ?>" target="_blank"
               data-kelengkapan-label="Seluruh Siswa Kelas <?= esc($class['name'] ?? '') ?>">
              <i class="bi bi-journal-album text-primary me-2"></i><strong>Cetak Kelengkapan Rapor</strong><br>
              <small class="text-muted ps-4">Cover Depan, Petunjuk, Profil, Biodata & Lembar Mutasi Seluruh Siswa</small>
            </a>
          </li>
        </ul>
      </div>

      <a href="<?= site_url('admin/rapor-semester') ?>" class="btn btn-sm btn-secondary">
        ⬅ Kembali
      </a>
    </div>
  </div>

  <!-- Status Penerbitan eRapor ke Siswa -->
  <?php $isPublished = !empty($publication['is_published']); ?>
  <div class="card shadow-sm border-0 mb-3 <?= $isPublished ? 'border-start border-4 border-success bg-success-subtle' : 'border-start border-4 border-warning bg-warning-subtle' ?>">
    <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <div class="fw-bold <?= $isPublished ? 'text-success-emphasis' : 'text-dark' ?>">
          <i class="bi <?= $isPublished ? 'bi-broadcast me-1 text-success' : 'bi-lock-fill me-1 text-warning' ?>"></i>
          Status eRapor Semester <?= esc($semester) ?>:
          <span class="badge <?= $isPublished ? 'bg-success' : 'bg-secondary' ?> ms-1">
            <?= $isPublished ? 'Sudah Diterbitkan ke Siswa' : 'Belum Diterbitkan (Draft)' ?>
          </span>
        </div>
        <div class="small text-muted mt-1">
          <?php if ($isPublished): ?>
            Siswa dan orang tua kelas <?= esc($class['name']) ?> kini dapat melihat dan mengunduh PDF eRapor resmi Semester <?= esc($semester) ?> melalui menu Nilai Saya.
            <?= !empty($publication['published_at']) ? ' (Diterbitkan: ' . esc(date('d/m/Y H:i', strtotime($publication['published_at']))) . ')' : '' ?>
          <?php else: ?>
            Apabila seluruh nilai eRapor mapel, kokurikuler, ekskul, absensi, dan catatan wali kelas sudah selesai, terbitkan eRapor agar siswa dapat melihat dan mengunduhnya.
          <?php endif; ?>
        </div>
      </div>
      <?php if (empty($isReadOnly)): ?>
        <button type="button"
                id="btn-toggle-publish-detail"
                class="btn btn-sm <?= $isPublished ? 'btn-outline-danger bg-white' : 'btn-success fw-semibold shadow-sm' ?>"
                data-next-publish="<?= $isPublished ? '0' : '1' ?>">
          <i class="bi <?= $isPublished ? 'bi-arrow-counterclockwise me-1' : 'bi-send-check-fill me-1' ?>"></i>
          <?= $isPublished ? 'Tarik Publikasi eRapor' : 'Terbitkan eRapor ke Siswa' ?>
        </button>
      <?php endif; ?>
    </div>
  </div>

  <!-- Info Kokurikuler Kelas -->
  <div class="card shadow-sm border-0 mb-4 bg-light">
    <div class="card-body py-2">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <span class="badge bg-primary me-2"><i class="bi bi-stars"></i> Kokurikuler Semester Ini</span>
          <?php if (!empty($kokuDocs)): ?>
            <?php foreach ($kokuDocs as $kd): ?>
              <span class="fw-bold text-dark me-2">Tema: <?= esc($kd['tema']) ?> (<?= esc($kd['bentuk_kegiatan_konkret'] ?: '-') ?>)</span>
            <?php endforeach; ?>
          <?php else: ?>
            <span class="text-muted small">Belum ada dokumen rencana kokurikuler untuk kelas/level ini pada semester <?= $semester ?>.</span>
          <?php endif; ?>
        </div>
        <div>
          <a href="<?= site_url('admin/kokurikuler') ?>" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:0.8rem;">
            Buka Modul Kokurikuler ➜
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- Tabel Siswa -->
  <div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-people-fill me-2 text-primary"></i>Daftar Siswa (<?= count($students) ?> Siswa)</h6>
        <span class="small text-muted" id="mode-helper-text">Klik tombol "Catatan" per siswa atau aktifkan "Mode Isi Masal" untuk mengisi serentak.</span>
      </div>
      <?php if (!empty($students) && empty($isReadOnly)): ?>
        <div class="d-flex flex-wrap gap-2">
          <button type="button" class="btn btn-sm btn-outline-warning text-dark fw-semibold" id="btn-open-bulk-ekskul">
            🏆 Input Ekskul Kelas
          </button>
          <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" id="btn-toggle-bulk-mode">
            ⚡ Mode Isi Masal
          </button>
          <button type="button" class="btn btn-sm btn-success fw-semibold d-none btn-save-bulk" id="btn-save-bulk-top">
            💾 Simpan Semua Catatan
          </button>
        </div>
      <?php endif; ?>
    </div>

    <!-- Alert Feedback Simpan Masal -->
    <div id="bulk-save-alert" class="alert d-none mx-3 mt-3 mb-0 py-2 small" role="alert"></div>

    <!-- Toolbar Alat Bantu Isi Masal -->
    <?php if (!empty($students)): ?>
      <div id="bulk-toolbar" class="bg-light border-bottom p-3 d-none">
        <div class="row g-3 align-items-end">
          <div class="col-lg-7">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
              <label class="form-label fw-bold small mb-0">✨ Terapkan Template Catatan Masal</label>
              <select id="bulk-template-select" class="form-select form-select-sm w-auto">
                <option value="">-- Pilih Kalimat Cepat --</option>
                <option value="Ananda {nama} menunjukkan perkembangan karakter, kedisiplinan, dan motivasi belajar yang sangat baik. Pertahankan dan terus tingkatkan prestasimu!">🌟 Sangat Baik & Motivasi Tinggi</option>
                <option value="Ananda {nama} memiliki keaktifan belajar yang baik. Terus kembangkan rasa percaya diri dan ketekunan dalam menyelesaikan setiap tantangan belajar.">👍 Baik & Keaktifan Bagus</option>
                <option value="Ananda {nama} diharapkan terus meningkatkan konsentrasi, kedisiplinan, dan keaktifan dalam proses belajar agar potensi yang dimiliki berkembang lebih optimal.">💪 Butuh Peningkatan Disiplin</option>
                <option value="Tetap semangat untuk ananda {nama} dan rajin mengulang pelajaran di rumah. Jangan ragu berdiskusi dengan guru saat menemukan kesulitan.">🤝 Pendampingan & Belajar Giat</option>
              </select>
            </div>
            <textarea id="bulk-template-text" class="form-control form-control-sm" rows="2"
                      placeholder="Pilih kalimat cepat di atas atau ketik template sendiri. Gunakan {nama} agar nama tiap siswa masuk otomatis..."></textarea>
            <div class="form-text mt-1">
              Tips: gunakan <code>{nama}</code> untuk menyisipkan nama tiap siswa secara otomatis, lalu edit manual baris siswa yang ingin dibedakan.
            </div>
          </div>

          <div class="col-lg-5">
            <label class="form-label fw-bold small mb-1">Target Penerapan Catatan</label>
            <div class="input-group input-group-sm mb-2">
              <select id="bulk-apply-target" class="form-select">
                <option value="empty" selected>Hanya yang masih kosong (Aman)</option>
                <option value="checked">Siswa yang dicentang saja</option>
                <option value="all">Semua siswa (Timpa semua)</option>
              </select>
              <button type="button" class="btn btn-primary fw-semibold" id="btn-apply-template">
                ✨ Terapkan ke Tabel
              </button>
            </div>

            <?php if ($semester === '2'): ?>
              <div class="border rounded bg-white p-2">
                <label class="form-label fw-bold small mb-1 d-block">🎓 Setel Status Kenaikan Masal (Semester 2)</label>
                <div class="row g-1 align-items-center">
                  <div class="col-sm-5">
                    <select id="bulk-prom-status" class="form-select form-select-sm">
                      <option value="naik">Naik Kelas</option>
                      <option value="tinggal">Tinggal di Kelas Ini</option>
                      <option value="lulus">Lulus</option>
                    </select>
                  </div>
                  <div class="col-sm-4">
                    <input type="text" id="bulk-prom-class" class="form-control form-control-sm" placeholder="Kelas tujuan">
                  </div>
                  <div class="col-sm-3 d-grid">
                    <button type="button" class="btn btn-outline-primary btn-sm" id="btn-apply-promotion" title="Terapkan ke siswa dicentang (atau semua jika belum ada yang dicentang)">
                      Terapkan
                    </button>
                  </div>
                </div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width:36px;" class="text-center bulk-col d-none">
                <input type="checkbox" id="bulk-check-all" class="form-check-input" title="Pilih Semua Siswa">
              </th>
              <th style="width:40px;" class="text-center">#</th>
              <th style="width:130px;">NIS / NISN</th>
              <th style="min-width:180px;">Nama Siswa</th>
              <th style="min-width:190px;">Ekstrakurikuler</th>
              <th>Catatan Wali Kelas</th>
              <?php if ($semester === '2'): ?>
                <th style="width:210px;">Status Kenaikan</th>
              <?php endif; ?>
              <th style="min-width:250px;" class="text-center">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($students)): ?>
              <tr>
                <td colspan="<?= $semester === '2' ? '8' : '7' ?>" class="text-center py-4 text-muted">
                  Belum ada siswa aktif terdaftar di kelas ini pada tahun ajaran aktif.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($students as $i => $stu):
                $sid         = (int) $stu['id'];
                $noteItem    = $notesMap[$sid] ?? null;
                $tNote       = $noteItem['teacher_note'] ?? '';
                $pStatus     = $noteItem['promotion_status'] ?? 'naik';
                $pClass      = $noteItem['promotion_class_name'] ?? '';
                $stuEkskuls  = $ekskulScoresByStudent[$sid] ?? [];
              ?>
                <tr data-student-row="<?= $sid ?>">
                  <td class="text-center bulk-col d-none">
                    <input type="checkbox" class="form-check-input bulk-row-check" value="<?= $sid ?>">
                  </td>
                  <td class="text-center"><?= $i + 1 ?></td>
                  <td class="small text-muted"><?= esc($stu['nis'] ?: '-') ?> / <?= esc($stu['nisn'] ?: '-') ?></td>
                  <td>
                    <strong><?= esc($stu['name']) ?></strong>
                  </td>
                  <td>
                    <div id="display-ekskul-<?= $sid ?>" class="d-flex flex-wrap gap-1">
                      <?php if (!empty($stuEkskuls)): ?>
                        <?php foreach ($stuEkskuls as $se): ?>
                          <span class="badge bg-info-subtle text-dark border border-info-subtle" title="<?= esc($se['description'] ?: $se['predicate']) ?>">
                            <?= esc($se['ekskul_name']) ?>: <strong><?= esc($se['predicate']) ?></strong>
                          </span>
                        <?php endforeach; ?>
                      <?php else: ?>
                        <span class="badge bg-light text-muted border small">Belum Ada</span>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td>
                    <div class="view-mode-cell">
                      <?php if (!empty($tNote)): ?>
                        <span class="small text-dark" id="display-note-<?= $sid ?>">
                          <?= esc(mb_substr($tNote, 0, 95)) ?><?= mb_strlen($tNote) > 95 ? '...' : '' ?>
                        </span>
                      <?php else: ?>
                        <span class="badge bg-warning-subtle text-warning small" id="display-note-<?= $sid ?>">
                          Belum Diisi
                        </span>
                      <?php endif; ?>
                    </div>
                    <div class="bulk-mode-cell d-none">
                      <textarea class="form-control form-control-sm bulk-note-input"
                                rows="2"
                                data-student-id="<?= $sid ?>"
                                data-student-name="<?= esc($stu['name']) ?>"
                                placeholder="Tulis catatan untuk <?= esc($stu['name']) ?>..."><?= esc($tNote) ?></textarea>
                    </div>
                  </td>
                  <?php if ($semester === '2'): ?>
                    <td>
                      <div class="view-mode-cell">
                        <?php if ($pStatus === 'naik'): ?>
                          <span class="badge bg-success-subtle text-success" id="display-prom-<?= $sid ?>">
                            <i class="bi bi-arrow-up-circle me-1"></i>Naik ke <?= esc($pClass ?: 'Kelas Berikutnya') ?>
                          </span>
                        <?php elseif ($pStatus === 'tinggal'): ?>
                          <span class="badge bg-danger-subtle text-danger" id="display-prom-<?= $sid ?>">
                            <i class="bi bi-x-circle me-1"></i>Tinggal di Kelas Ini
                          </span>
                        <?php elseif ($pStatus === 'lulus'): ?>
                          <span class="badge bg-primary-subtle text-primary" id="display-prom-<?= $sid ?>">
                            <i class="bi bi-mortarboard me-1"></i>Lulus Satuan Pendidikan
                          </span>
                        <?php else: ?>
                          <span class="text-muted small" id="display-prom-<?= $sid ?>">-</span>
                        <?php endif; ?>
                      </div>
                      <div class="bulk-mode-cell d-none">
                        <select class="form-select form-select-sm mb-1 bulk-prom-status" data-student-id="<?= $sid ?>">
                          <option value="naik" <?= $pStatus === 'naik' ? 'selected' : '' ?>>Naik Kelas</option>
                          <option value="tinggal" <?= $pStatus === 'tinggal' ? 'selected' : '' ?>>Tinggal Kelas</option>
                          <option value="lulus" <?= $pStatus === 'lulus' ? 'selected' : '' ?>>Lulus</option>
                        </select>
                        <input type="text"
                               class="form-control form-control-sm bulk-prom-class <?= $pStatus === 'naik' ? '' : 'd-none' ?>"
                               data-student-id="<?= $sid ?>"
                               value="<?= esc($pClass) ?>"
                               placeholder="Kelas tujuan (mis: VIII-A)">
                      </div>
                    </td>
                  <?php endif; ?>
                  <td class="text-center">
                    <div class="d-flex justify-content-center gap-1 flex-wrap">
                      <?php if (empty($isReadOnly)): ?>
                        <button type="button"
                                class="btn btn-sm btn-outline-warning text-dark btn-manage-ekskul"
                                data-student-id="<?= $sid ?>"
                                data-student-name="<?= esc($stu['name']) ?>"
                                title="Input / Kelola Nilai Ekstrakurikuler">
                          🏆 Ekskul
                        </button>
                        <button type="button"
                                class="btn btn-sm btn-outline-primary btn-edit-note"
                                data-student-id="<?= $sid ?>"
                                data-student-name="<?= esc($stu['name']) ?>"
                                data-teacher-note="<?= esc($tNote) ?>"
                                data-promotion-status="<?= esc($pStatus) ?>"
                                data-promotion-class="<?= esc($pClass) ?>"
                                title="Edit Catatan & Kenaikan">
                          ✏️ Catatan
                        </button>
                      <?php endif; ?>
                      <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-outline-success dropdown-toggle"
                                data-bs-toggle="dropdown" aria-expanded="false"
                                data-bs-popper-config='{"strategy":"fixed"}'
                                title="Pilih Format Cetak">
                          🖨️ Cetak
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 py-2" style="z-index: 1060;">
                          <li>
                            <a class="dropdown-item py-1" href="<?= site_url("admin/rapor-semester/print-student/{$class['id']}/{$semester}/{$sid}") ?>" target="_blank">
                              <i class="bi bi-file-earmark-text text-success me-2"></i>Cetak Nilai Semester
                            </a>
                          </li>
                          <li>
                            <a class="dropdown-item py-1 btn-cetak-kelengkapan"
                               href="<?= site_url("admin/rapor-semester/print-awal-student/{$class['id']}/{$sid}") ?>" target="_blank"
                               data-kelengkapan-label="Siswa <?= esc($stu['name'] ?? '') ?>">
                              <i class="bi bi-journal-album text-primary me-2"></i>Cetak Kelengkapan Rapor
                            </a>
                          </li>
                        </ul>
                      </div>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <?php if (!empty($students)): ?>
      <div id="bulk-footer" class="card-footer bg-white py-3 d-none">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
          <small class="text-muted">Perubahan belum tersimpan ke database sampai Anda menekan tombol Simpan Semua Catatan.</small>
          <button type="button" class="btn btn-success fw-semibold btn-save-bulk" id="btn-save-bulk-bottom">
            💾 Simpan Semua Catatan (<?= count($students) ?> Siswa)
          </button>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Modal Edit Catatan Wali Kelas & Kenaikan Kelas -->
<div class="modal fade" id="modalEditNote" tabindex="-1" aria-labelledby="modalEditNoteLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalEditNoteLabel">✏️ Catatan Wali Kelas & Keputusan Kenaikan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="form-note">
        <div class="modal-body">
          <input type="hidden" name="student_id" id="note_student_id">
          <input type="hidden" name="class_id" value="<?= $class['id'] ?>">
          <input type="hidden" name="year_id" value="<?= $activeYear['id'] ?? '' ?>">
          <input type="hidden" name="semester" value="<?= $semester ?>">
          <?= csrf_field() ?>

          <div class="alert alert-info py-2 small mb-3">
            Siswa: <strong id="modal_student_name" class="fs-6">-</strong>
          </div>

          <!-- Catatan Wali Kelas -->
          <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label class="form-label fw-bold mb-0">Catatan Wali Kelas</label>
              <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle py-0 px-2" type="button" data-bs-toggle="dropdown" style="font-size:0.8rem;">
                  ✨ Pilihan Kalimat Cepat
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow">
                  <li><a class="dropdown-item small preset-note" href="javascript:void(0)" data-text="Ananda menunjukkan perkembangan karakter, kedisiplinan, dan motivasi belajar yang sangat baik. Pertahankan dan terus tingkatkan prestasimu!">🌟 Sangat Baik & Motivasi Tinggi</a></li>
                  <li><a class="dropdown-item small preset-note" href="javascript:void(0)" data-text="Ananda memiliki keaktifan belajar yang baik. Terus kembangkan rasa percaya diri dan ketekunan dalam menyelesaikan setiap tantangan belajar.">👍 Baik & Keaktifan Bagus</a></li>
                  <li><a class="dropdown-item small preset-note" href="javascript:void(0)" data-text="Tingkatkan terus konsentrasi, kedisiplinan, dan keaktifan dalam proses belajar agar potensi yang dimiliki dapat berkembang lebih optimal.">💪 Butuh Peningkatan Disiplin</a></li>
                  <li><a class="dropdown-item small preset-note" href="javascript:void(0)" data-text="Tetap semangat dan rajin mengulang pelajaran di rumah. Jangan ragu untuk berdiskusi dengan guru dan teman saat menemukan kesulitan.">🤝 Pendampingan & Belajar Giat</a></li>
                </ul>
              </div>
            </div>
            <textarea name="teacher_note" id="note_teacher_note" class="form-control" rows="3"
                      placeholder="Tuliskan catatan reflektif, apresiasi proses, dan pesan motivasi untuk ananda..."></textarea>
            <small class="text-muted">Catatan ini akan dicetak pada bagian Catatan Wali Kelas di rapor akhir siswa.</small>
          </div>

          <?php if ($semester === '2'): ?>
            <!-- Keputusan Kenaikan Kelas (Hanya Semester 2) -->
            <div class="border rounded p-3 bg-light">
              <h6 class="fw-bold mb-2 text-dark"><i class="bi bi-award me-1"></i> Keputusan Kenaikan / Kelulusan (Semester Genap)</h6>
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label fw-bold small">Status Keputusan</label>
                  <select name="promotion_status" id="note_promotion_status" class="form-select">
                    <option value="naik">Naik Kelas</option>
                    <option value="tinggal">Tinggal di Kelas Ini</option>
                    <option value="lulus">Lulus Satuan Pendidikan</option>
                  </select>
                </div>
                <div class="col-md-6" id="wrapper_promotion_class">
                  <label class="form-label fw-bold small">Nama Kelas Tujuan (Jika Naik)</label>
                  <input type="text" name="promotion_class_name" id="note_promotion_class_name"
                         class="form-control" placeholder="Contoh: VIII-A / IX-B">
                </div>
              </div>
            </div>
          <?php endif; ?>

        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary" id="btn-save-note">💾 Simpan Catatan Siswa</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Kelola Ekstrakurikuler Per Siswa -->
<div class="modal fade" id="modalStudentEkskul" tabindex="-1" aria-labelledby="modalStudentEkskulLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalStudentEkskulLabel">🏆 Nilai Ekstrakurikuler Siswa</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-info py-2 small mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
          <div>Siswa: <strong id="ekskul_modal_student_name" class="fs-6">-</strong></div>
          <div id="student-ekskul-members" class="small"></div>
        </div>

        <div id="student-ekskul-alert" class="alert d-none py-2 small" role="alert"></div>

        <!-- Daftar Nilai Ekskul Tersimpan -->
        <h6 class="fw-bold small text-uppercase text-muted mb-2">Nilai Ekskul Semester <?= $semester == '1' ? '1 (Ganjil)' : '2 (Genap)' ?></h6>
        <div class="table-responsive mb-3">
          <table class="table table-sm table-bordered align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Ekstrakurikuler</th>
                <th style="width:130px;">Predikat</th>
                <th>Keterangan</th>
                <th style="width:120px;" class="text-center">Aksi</th>
              </tr>
            </thead>
            <tbody id="student-ekskul-list">
              <tr><td colspan="4" class="text-center text-muted small py-3">Belum ada nilai ekstrakurikuler.</td></tr>
            </tbody>
          </table>
        </div>

        <!-- Form Tambah / Edit Nilai Ekskul -->
        <div class="border rounded p-3 bg-light">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="fw-bold mb-0 text-dark" id="ekskul-form-title">➕ Tambah / Perbarui Nilai Ekskul</h6>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="btn-reset-ekskul-form">Reset</button>
          </div>
          <form id="form-student-ekskul">
            <input type="hidden" name="student_id" id="ekskul_student_id">
            <input type="hidden" name="class_id" value="<?= (int) $class['id'] ?>">
            <input type="hidden" name="year_id" value="<?= (int) ($activeYear['id'] ?? 0) ?>">
            <input type="hidden" name="semester" value="<?= esc($semester) ?>">
            <?= csrf_field() ?>

            <div class="row g-2 mb-2">
              <div class="col-md-7">
                <label class="form-label fw-bold small mb-1">Ekstrakurikuler</label>
                <select name="ekskul_id" id="ekskul_select" class="form-select form-select-sm" required>
                  <option value="">-- Pilih Ekstrakurikuler --</option>
                  <?php foreach ($ekskuls ?? [] as $ek): ?>
                    <option value="<?= (int) $ek['id'] ?>" data-name="<?= esc($ek['name']) ?>">
                      <?= esc($ek['name']) ?> (<?= $ek['category'] === 'wajib' ? 'Wajib' : 'Pilihan' ?>)
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-5">
                <label class="form-label fw-bold small mb-1">Predikat</label>
                <select name="predicate" id="ekskul_predicate" class="form-select form-select-sm" required>
                  <option value="">-- Pilih Predikat --</option>
                  <option value="Sangat Baik">Sangat Baik</option>
                  <option value="Baik">Baik</option>
                  <option value="Cukup">Cukup</option>
                  <option value="Kurang">Kurang</option>
                </select>
              </div>
            </div>

            <div class="mb-2">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="form-label fw-bold small mb-0">Keterangan / Deskripsi Capaian</label>
                <div class="dropdown">
                  <button class="btn btn-sm btn-outline-secondary dropdown-toggle py-0 px-2" type="button" data-bs-toggle="dropdown" style="font-size:0.78rem;">
                    ✨ Kalimat Cepat
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end shadow">
                    <li><a class="dropdown-item small preset-ekskul-desc" href="javascript:void(0)" data-text="Sangat aktif, disiplin, dan berprestasi dalam mengikuti kegiatan ekstrakurikuler {ekskul}.">🌟 Sangat Baik & Aktif</a></li>
                    <li><a class="dropdown-item small preset-ekskul-desc" href="javascript:void(0)" data-text="Aktif mengikuti kegiatan ekstrakurikuler {ekskul} dengan baik dan tertib.">👍 Baik & Tertib</a></li>
                    <li><a class="dropdown-item small preset-ekskul-desc" href="javascript:void(0)" data-text="Cukup aktif mengikuti kegiatan ekstrakurikuler {ekskul}, perlu ditingkatkan kehadirannya.">💪 Cukup Aktif</a></li>
                  </ul>
                </div>
              </div>
              <textarea name="description" id="ekskul_description" class="form-control form-control-sm" rows="2"
                        placeholder="Contoh: Aktif dan disiplin mengikuti kegiatan latihan..."></textarea>
            </div>

            <div class="text-end">
              <button type="submit" class="btn btn-primary btn-sm fw-semibold" id="btn-save-student-ekskul">
                💾 Simpan Nilai Ekskul
              </button>
            </div>
          </form>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Input Nilai Ekskul Masal Satu Kelas -->
<div class="modal fade" id="modalBulkEkskul" tabindex="-1" aria-labelledby="modalBulkEkskulLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalBulkEkskulLabel">🏆 Input Nilai Ekstrakurikuler Kelas <?= esc($class['name']) ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <?php if (empty($ekskuls)): ?>
          <div class="alert alert-warning mb-0">
            Belum ada data ekstrakurikuler aktif pada Master Ekskul. Hubungi Admin untuk menambahkan master ekstrakurikuler.
          </div>
        <?php else: ?>
          <div id="bulk-ekskul-alert" class="alert d-none py-2 small" role="alert"></div>

          <div class="row g-3 align-items-end mb-3 p-3 bg-light border rounded">
            <div class="col-md-4">
              <label class="form-label fw-bold small mb-1">1. Pilih Ekstrakurikuler</label>
              <select id="bulk_ekskul_id" class="form-select form-select-sm">
                <option value="">-- Pilih Ekskul --</option>
                <?php foreach ($ekskuls as $ek): ?>
                  <option value="<?= (int) $ek['id'] ?>" data-name="<?= esc($ek['name']) ?>">
                    <?= esc($ek['name']) ?> (<?= $ek['category'] === 'wajib' ? 'Wajib' : 'Pilihan' ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label fw-bold small mb-1">2. Terapkan Predikat Cepat</label>
              <select id="bulk_ekskul_quick_pred" class="form-select form-select-sm">
                <option value="">-- Pilih Predikat --</option>
                <option value="Sangat Baik">Sangat Baik</option>
                <option value="Baik">Baik</option>
                <option value="Cukup">Cukup</option>
                <option value="Kurang">Kurang</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label fw-bold small mb-1">Keterangan Cepat (Opsional)</label>
              <input type="text" id="bulk_ekskul_quick_desc" class="form-control form-control-sm"
                     placeholder="Gunakan {nama} / {ekskul}">
            </div>
            <div class="col-md-2 d-grid">
              <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" id="btn-apply-bulk-ekskul-template">
                ✨ Isi Yang Kosong
              </button>
            </div>
          </div>

          <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width:40px;" class="text-center">#</th>
                  <th style="min-width:190px;">Nama Siswa</th>
                  <th style="width:120px;" class="text-center">Keanggotaan</th>
                  <th style="width:180px;">Predikat</th>
                  <th>Keterangan</th>
                </tr>
              </thead>
              <tbody id="bulk-ekskul-tbody">
                <?php foreach ($students as $idx => $stu):
                  $sid = (int) $stu['id'];
                ?>
                  <tr data-bulk-ekskul-sid="<?= $sid ?>">
                    <td class="text-center"><?= $idx + 1 ?></td>
                    <td>
                      <strong><?= esc($stu['name']) ?></strong>
                      <div class="small text-muted">NIS: <?= esc($stu['nis'] ?: '-') ?></div>
                    </td>
                    <td class="text-center bulk-ekskul-member-cell">
                      <span class="badge bg-light text-muted border">-</span>
                    </td>
                    <td>
                      <select class="form-select form-select-sm bulk-ekskul-pred" data-student-id="<?= $sid ?>" disabled>
                        <option value="">-- Lewati --</option>
                        <option value="Sangat Baik">Sangat Baik</option>
                        <option value="Baik">Baik</option>
                        <option value="Cukup">Cukup</option>
                        <option value="Kurang">Kurang</option>
                      </select>
                    </td>
                    <td>
                      <input type="text" class="form-control form-control-sm bulk-ekskul-desc"
                             data-student-id="<?= $sid ?>"
                             data-student-name="<?= esc($stu['name']) ?>"
                             placeholder="Keterangan capaian..." disabled>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <small class="text-muted d-block mt-2">
            Siswa dengan predikat <code>-- Lewati --</code> tidak akan disimpan. Jika siswa belum terdaftar di ekskul terpilih, sistem otomatis mendaftarkannya sebagai anggota aktif.
          </small>
        <?php endif; ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
        <?php if (!empty($ekskuls) && !empty($students)): ?>
          <button type="button" class="btn btn-primary fw-semibold" id="btn-save-bulk-ekskul" disabled>
            💾 Simpan Nilai Ekskul Kelas
          </button>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Modal Pengaturan Titimangsa & Tampilan Cetak -->
<div class="modal fade" id="modalConfig" tabindex="-1" aria-labelledby="modalConfigLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalConfigLabel">⚙️ Pengaturan Penerbitan & Cetak Rapor</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="form-config">
        <div class="modal-body">
          <input type="hidden" name="year_id" value="<?= $activeYear['id'] ?? '' ?>">
          <input type="hidden" name="semester" value="<?= $semester ?>">
          <?= csrf_field() ?>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label fw-bold">Tempat / Kota Penerbitan</label>
              <input type="text" name="place_city" id="place_city" class="form-control"
                     value="<?= esc($config['place_city'] ?? '') ?>" placeholder="Contoh: Jakarta / Bandung / Surabaya">
              <small class="text-muted">Nama kota/kabupaten di atas tanda tangan rapor.</small>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">Tanggal Pembagian Rapor</label>
              <input type="date" name="report_date" id="report_date" class="form-control"
                     value="<?= esc($config['report_date'] ?? date('Y-m-d')) ?>">
              <small class="text-muted">Tanggal resmi penyerahan buku rapor hasil belajar.</small>
            </div>
          </div>

          <hr class="my-3">

          <!-- Alternatif Tata Letak Tanda Tangan -->
          <div class="mb-3">
            <label class="form-label fw-bold d-block"><i class="bi bi-pen me-1"></i> Alternatif Tata Letak Tanda Tangan</label>
            <div class="row g-2">
              <div class="col-md-6">
                <div class="form-check p-3 border rounded h-100 bg-light">
                  <input class="form-check-input" type="radio" name="ttd_layout" id="ttd_1_baris" value="1_baris"
                         <?= ($config['ttd_layout'] ?? '1_baris') === '1_baris' ? 'checked' : '' ?>>
                  <label class="form-check-label fw-bold" for="ttd_1_baris">
                    1 Baris (3 Kolom Sejajar)
                  </label>
                  <div class="small text-muted mt-1">
                    Orang Tua/Wali (Kiri), Kepala Sekolah (Tengah), dan Wali Kelas (Kanan) sejajar dalam satu baris.
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-check p-3 border rounded h-100 bg-light">
                  <input class="form-check-input" type="radio" name="ttd_layout" id="ttd_2_baris" value="2_baris"
                         <?= ($config['ttd_layout'] ?? '') === '2_baris' ? 'checked' : '' ?>>
                  <label class="form-check-label fw-bold" for="ttd_2_baris">
                    2 Baris (Segitiga / Tengah Bawah)
                  </label>
                  <div class="small text-muted mt-1">
                    Orang Tua/Wali (Kiri) sejajar Wali Kelas (Kanan), kemudian Kepala Sekolah di bagian tengah bawah.
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Opsi Cetak Tambahan -->
          <div class="mb-3">
            <label class="form-label fw-bold d-block"><i class="bi bi-sliders me-1"></i> Opsi Tampilan Lembar Cetak</label>
            <div class="form-check form-switch mb-2">
              <input class="form-check-input" type="checkbox" role="switch" name="show_signature" id="show_signature" value="1"
                     <?= ($config === null || !empty($config['show_signature'])) ? 'checked' : '' ?>>
              <label class="form-check-label fw-semibold" for="show_signature">
                Tampilkan Foto / Gambar Tanda Tangan Digital (Guru Wali Kelas & Kepala Sekolah)
              </label>
              <div class="small text-muted">Bila dicentang, gambar tanda tangan yang telah diunggah akan otomatis tercetak di atas nama.</div>
            </div>

            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" role="switch" name="show_watermark" id="show_watermark" value="1"
                     <?= !empty($config['show_watermark']) ? 'checked' : '' ?>>
              <label class="form-check-label fw-semibold" for="show_watermark">
                Tampilkan Watermark Logo Sekolah di Tiap Lembar Cetak Rapor
              </label>
              <div class="small text-muted">Mencetak logo sekolah transparan elegan di latar tengah lembar cetak rapor.</div>
            </div>
          </div>

          <hr class="my-3">

          <!-- Upload TTD Wali Kelas -->
          <div class="border rounded p-3 bg-light mb-3">
            <h6 class="fw-bold mb-2"><i class="bi bi-pen-fill me-1 text-primary"></i> Unggah Tanda Tangan Digital Wali Kelas (<?= esc($class['wali_name'] ?? 'Wali Kelas') ?>)</h6>
            <div class="d-flex align-items-center gap-3">
              <div class="flex-grow-1">
                <input type="file" id="teacher_signature_file" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                <div class="small text-muted mt-1">Format PNG transparan / JPG, maks. 2MB.</div>
              </div>
              <button type="button" class="btn btn-sm btn-outline-primary" id="btn-upload-teacher-sig" data-teacher-id="<?= (int) ($class['teacher_id'] ?? 0) ?>">
                ⬆ Upload TTD Wali Kelas
              </button>
            </div>
            <div id="teacher_sig_preview" class="mt-2 <?= empty($class['wali_signature']) ? 'd-none' : '' ?>">
              <span class="small text-success"><i class="bi bi-check-circle me-1"></i>TTD Wali Kelas tersimpan:</span>
              <img src="<?= base_url($class['wali_signature'] ?? '') ?>" alt="TTD Wali Kelas" style="max-height:45px;" class="border p-1 bg-white rounded ms-2">
            </div>
          </div>

        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
          <button type="submit" class="btn btn-primary" id="btn-save-config">💾 Simpan Pengaturan Cetak</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function() {
  // Buka modal edit catatan
  $('.btn-edit-note').on('click', function() {
    var sid     = $(this).data('student-id');
    var sname   = $(this).data('student-name');
    var note    = $(this).data('teacher-note');
    var pStatus = $(this).data('promotion-status') || 'naik';
    var pClass  = $(this).data('promotion-class') || '';

    $('#note_student_id').val(sid);
    $('#modal_student_name').text(sname);
    $('#note_teacher_note').val(note);
    $('#note_promotion_status').val(pStatus);
    $('#note_promotion_class_name').val(pClass);

    $('#modalEditNote').modal('show');
  });

  // Preset catatan cepat
  $('.preset-note').on('click', function() {
    var text = $(this).data('text');
    $('#note_teacher_note').val(text);
  });

  // Handle status kenaikan toggle
  $('#note_promotion_status').on('change', function() {
    if ($(this).val() === 'naik') {
      $('#wrapper_promotion_class').show();
    } else {
      $('#wrapper_promotion_class').hide();
    }
  });

  // Simpan catatan via AJAX
  $('#form-note').on('submit', function(e) {
    e.preventDefault();
    var btn = $('#btn-save-note').prop('disabled', true).text('Menyimpan...');

    $.ajax({
      url: "<?= site_url('admin/rapor-semester/save-note') ?>",
      type: 'POST',
      data: $(this).serialize(),
      dataType: 'json',
      success: function(res) {
        if (res.status === 'success') {
          var sid   = $('#note_student_id').val();
          var note  = $('#note_teacher_note').val();
          var pStat = $('#note_promotion_status').val();
          var pCls  = $('#note_promotion_class_name').val();

          // Update data attributes pada tombol
          var rowBtn = $('button[data-student-id="' + sid + '"]');
          rowBtn.data('teacher-note', note);
          rowBtn.data('promotion-status', pStat);
          rowBtn.data('promotion-class', pCls);

          // Sinkronkan input mode masal
          $('.bulk-note-input[data-student-id="' + sid + '"]').val(note);
          $('.bulk-prom-status[data-student-id="' + sid + '"]').val(pStat).trigger('change');
          $('.bulk-prom-class[data-student-id="' + sid + '"]').val(pCls);

          // Update tampilan inline
          updateViewNoteBadge(sid, note);
          updateViewPromBadge(sid, pStat, pCls);

          $('#modalEditNote').modal('hide');
        } else {
          alert(res.message || 'Gagal menyimpan.');
        }
      },
      error: function() {
        alert('Terjadi kesalahan koneksi.');
      },
      complete: function() {
        btn.prop('disabled', false).text('💾 Simpan Catatan Siswa');
      }
    });
  });

  // Helper pembaruan tampilan ringkas baris siswa (aman terhadap XSS)
  function escapeHtml(str) {
    return $('<div>').text(str || '').html();
  }

  function updateViewNoteBadge(sid, note) {
    var el = $('#display-note-' + sid);
    var trimmed = $.trim(note || '');
    if (trimmed.length > 0) {
      var preview = trimmed.length > 95 ? trimmed.substring(0, 95) + '...' : trimmed;
      el.removeClass('badge bg-warning-subtle text-warning').addClass('small text-dark').text(preview);
    } else {
      el.removeClass('small text-dark').addClass('badge bg-warning-subtle text-warning small').text('Belum Diisi');
    }
  }

  function updateViewPromBadge(sid, pStat, pCls) {
    var el = $('#display-prom-' + sid);
    if (!el.length) return;
    el.removeClass('bg-success-subtle text-success bg-danger-subtle text-danger bg-primary-subtle text-primary text-muted small');
    if (pStat === 'naik') {
      el.addClass('badge bg-success-subtle text-success')
        .html('<i class="bi bi-arrow-up-circle me-1"></i>Naik ke ' + escapeHtml(pCls || 'Kelas Berikutnya'));
    } else if (pStat === 'tinggal') {
      el.addClass('badge bg-danger-subtle text-danger')
        .html('<i class="bi bi-x-circle me-1"></i>Tinggal di Kelas Ini');
    } else if (pStat === 'lulus') {
      el.addClass('badge bg-primary-subtle text-primary')
        .html('<i class="bi bi-mortarboard me-1"></i>Lulus Satuan Pendidikan');
    } else {
      el.addClass('text-muted small').text('-');
    }
  }

  // =========================================================
  // MODE ISI MASAL CATATAN SISWA
  // =========================================================
  var bulkModeActive = false;
  var csrfName = '<?= csrf_token() ?>';
  var csrfHash = '<?= csrf_hash() ?>';

  function syncCsrf(newHash) {
    if (newHash) {
      csrfHash = newHash;
      $('input[name="' + csrfName + '"]').val(newHash);
    }
  }

  // =========================================================
  // KELOLA NILAI EKSTRAKURIKULER (PER SISWA & MASAL KELAS)
  // =========================================================
  var ekskulScoresByStudent  = <?= json_encode($ekskulScoresByStudent ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var ekskulMembersByStudent = <?= json_encode($ekskulMembersByStudent ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var ekskulCatalog = {};
  <?php foreach ($ekskuls ?? [] as $ek): ?>
    ekskulCatalog[<?= (int) $ek['id'] ?>] = <?= json_encode($ek['name'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  <?php endforeach; ?>

  function renderStudentEkskulCell(sid) {
    var container = $('#display-ekskul-' + sid);
    if (!container.length) return;
    var list = ekskulScoresByStudent[sid] || [];
    if (!list.length) {
      container.html('<span class="badge bg-light text-muted border small">Belum Ada</span>');
      return;
    }
    var html = list.map(function(item) {
      return '<span class="badge bg-info-subtle text-dark border border-info-subtle" title="' + escapeHtml(item.description || item.predicate) + '">' +
        escapeHtml(item.ekskul_name) + ': <strong>' + escapeHtml(item.predicate) + '</strong></span>';
    }).join(' ');
    container.html(html);
  }

  function renderStudentEkskulModal(sid) {
    var list = ekskulScoresByStudent[sid] || [];
    var tbody = $('#student-ekskul-list');
    if (!list.length) {
      tbody.html('<tr><td colspan="4" class="text-center text-muted small py-3">Belum ada nilai ekstrakurikuler pada semester ini.</td></tr>');
    } else {
      var rowsHtml = list.map(function(item) {
        return '<tr>' +
          '<td class="fw-semibold">' + escapeHtml(item.ekskul_name) + '</td>' +
          '<td><span class="badge bg-primary-subtle text-primary">' + escapeHtml(item.predicate) + '</span></td>' +
          '<td class="small">' + escapeHtml(item.description || '-') + '</td>' +
          '<td class="text-center">' +
            '<div class="d-flex justify-content-center gap-1">' +
              '<button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 btn-edit-student-ekskul" ' +
                'data-ekskul-id="' + item.ekskul_id + '" ' +
                'data-predicate="' + escapeHtml(item.predicate) + '" ' +
                'data-description="' + escapeHtml(item.description || '') + '">Edit</button>' +
              '<button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 btn-delete-student-ekskul" ' +
                'data-student-id="' + sid + '" data-score-id="' + item.id + '">Hapus</button>' +
            '</div>' +
          '</td>' +
        '</tr>';
      }).join('');
      tbody.html(rowsHtml);
    }

    // Tampilkan ekskul yang sudah diikuti siswa tapi belum dinilai sebagai pintasan klik
    var scoredIds = list.map(function(item) { return parseInt(item.ekskul_id, 10); });
    var memberIds = ekskulMembersByStudent[sid] || [];
    var unscoredMembers = memberIds.filter(function(eid) {
      return scoredIds.indexOf(parseInt(eid, 10)) === -1 && ekskulCatalog[eid];
    });
    var memberBox = $('#student-ekskul-members');
    if (unscoredMembers.length) {
      var chips = unscoredMembers.map(function(eid) {
        return '<button type="button" class="badge bg-warning text-dark border-0 ms-1 btn-pick-member-ekskul" data-ekskul-id="' + eid + '">' +
          '+ ' + escapeHtml(ekskulCatalog[eid]) + '</button>';
      }).join('');
      memberBox.html('<span>Terdaftar belum dinilai:</span>' + chips);
    } else {
      memberBox.html('');
    }
  }

  function resetStudentEkskulForm() {
    $('#ekskul_select').val('');
    $('#ekskul_predicate').val('');
    $('#ekskul_description').val('');
    $('#ekskul-form-title').text('➕ Tambah / Perbarui Nilai Ekskul');
  }

  $(document).on('click', '.btn-manage-ekskul', function() {
    var sid = parseInt($(this).data('student-id'), 10);
    var sname = $(this).data('student-name');
    $('#ekskul_student_id').val(sid);
    $('#ekskul_modal_student_name').text(sname);
    $('#student-ekskul-alert').addClass('d-none');
    resetStudentEkskulForm();
    renderStudentEkskulModal(sid);
    $('#modalStudentEkskul').modal('show');
  });

  $('#btn-reset-ekskul-form').on('click', resetStudentEkskulForm);

  $(document).on('click', '.btn-pick-member-ekskul', function() {
    var eid = $(this).data('ekskul-id');
    $('#ekskul_select').val(eid).focus();
  });

  $(document).on('click', '.btn-edit-student-ekskul', function() {
    $('#ekskul_select').val($(this).data('ekskul-id'));
    $('#ekskul_predicate').val($(this).data('predicate'));
    $('#ekskul_description').val($(this).data('description'));
    $('#ekskul-form-title').text('✏️ Edit Nilai Ekskul');
  });

  $('.preset-ekskul-desc').on('click', function() {
    var tpl = $(this).data('text') || '';
    var ekskulName = $('#ekskul_select option:selected').data('name') || 'ini';
    $('#ekskul_description').val(tpl.replace(/\{ekskul\}/gi, ekskulName));
  });

  $('#form-student-ekskul').on('submit', function(e) {
    e.preventDefault();
    var btn = $('#btn-save-student-ekskul').prop('disabled', true).text('Menyimpan...');
    var alertBox = $('#student-ekskul-alert');

    $.ajax({
      url: "<?= site_url('admin/rapor-semester/save-ekskul') ?>",
      type: 'POST',
      data: $(this).serialize(),
      dataType: 'json',
      success: function(res) {
        syncCsrf(res.csrf_hash);
        if (res.status === 'success') {
          var sid = parseInt(res.student_id, 10);
          ekskulScoresByStudent[sid]  = res.scores || [];
          ekskulMembersByStudent[sid] = res.member_ids || [];
          renderStudentEkskulCell(sid);
          renderStudentEkskulModal(sid);
          resetStudentEkskulForm();
          alertBox.removeClass('d-none alert-danger').addClass('alert-success').text('✅ ' + res.message);
        } else {
          alertBox.removeClass('d-none alert-success').addClass('alert-danger').text(res.message || 'Gagal menyimpan nilai ekskul.');
        }
      },
      error: function(xhr) {
        var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Terjadi kesalahan koneksi.';
        alertBox.removeClass('d-none alert-success').addClass('alert-danger').text(msg);
      },
      complete: function() {
        btn.prop('disabled', false).text('💾 Simpan Nilai Ekskul');
      }
    });
  });

  $(document).on('click', '.btn-delete-student-ekskul', function() {
    if (!confirm('Hapus nilai ekstrakurikuler ini dari rapor semester siswa?')) return;
    var sid = parseInt($(this).data('student-id'), 10);
    var scoreId = parseInt($(this).data('score-id'), 10);
    var alertBox = $('#student-ekskul-alert');

    var postData = {
      class_id: <?= (int) $class['id'] ?>,
      year_id: <?= (int) ($activeYear['id'] ?? 0) ?>,
      semester: '<?= esc($semester) ?>',
      student_id: sid,
      score_id: scoreId
    };
    postData[csrfName] = csrfHash;

    $.ajax({
      url: "<?= site_url('admin/rapor-semester/delete-ekskul') ?>",
      type: 'POST',
      data: postData,
      dataType: 'json',
      success: function(res) {
        syncCsrf(res.csrf_hash);
        if (res.status === 'success') {
          ekskulScoresByStudent[sid] = res.scores || [];
          renderStudentEkskulCell(sid);
          renderStudentEkskulModal(sid);
          alertBox.removeClass('d-none alert-danger').addClass('alert-success').text('✅ ' + res.message);
        } else {
          alertBox.removeClass('d-none alert-success').addClass('alert-danger').text(res.message || 'Gagal menghapus nilai ekskul.');
        }
      },
      error: function(xhr) {
        var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Terjadi kesalahan koneksi.';
        alertBox.removeClass('d-none alert-success').addClass('alert-danger').text(msg);
      }
    });
  });

  // Modal Input Nilai Ekskul Masal Satu Kelas
  function populateBulkEkskulTable(ekskulId) {
    var eid = parseInt(ekskulId, 10) || 0;
    $('#bulk-ekskul-tbody tr[data-bulk-ekskul-sid]').each(function() {
      var sid = parseInt($(this).data('bulk-ekskul-sid'), 10);
      var predEl = $(this).find('.bulk-ekskul-pred');
      var descEl = $(this).find('.bulk-ekskul-desc');
      var memCell = $(this).find('.bulk-ekskul-member-cell');

      if (!eid) {
        predEl.val('').prop('disabled', true);
        descEl.val('').prop('disabled', true);
        memCell.html('<span class="badge bg-light text-muted border">-</span>');
        return;
      }

      var memberIds = ekskulMembersByStudent[sid] || [];
      var isMember = memberIds.indexOf(eid) !== -1;
      memCell.html(isMember
        ? '<span class="badge bg-success-subtle text-success">Anggota Aktif</span>'
        : '<span class="badge bg-secondary-subtle text-secondary">Otomatis Daftar</span>');

      var existing = (ekskulScoresByStudent[sid] || []).find(function(item) {
        return parseInt(item.ekskul_id, 10) === eid;
      });

      predEl.val(existing ? existing.predicate : '').prop('disabled', false);
      descEl.val(existing ? (existing.description || '') : '').prop('disabled', false);
    });

    $('#btn-save-bulk-ekskul').prop('disabled', !eid);
  }

  $('#btn-open-bulk-ekskul').on('click', function() {
    $('#bulk-ekskul-alert').addClass('d-none');
    populateBulkEkskulTable($('#bulk_ekskul_id').val());
    $('#modalBulkEkskul').modal('show');
  });

  $('#bulk_ekskul_id').on('change', function() {
    $('#bulk-ekskul-alert').addClass('d-none');
    populateBulkEkskulTable($(this).val());
  });

  $('#btn-apply-bulk-ekskul-template').on('click', function() {
    var eid = parseInt($('#bulk_ekskul_id').val(), 10) || 0;
    if (!eid) {
      alert('Pilih ekstrakurikuler terlebih dahulu.');
      return;
    }
    var pred = $('#bulk_ekskul_quick_pred').val();
    var descTpl = $.trim($('#bulk_ekskul_quick_desc').val());
    var ekskulName = $('#bulk_ekskul_id option:selected').data('name') || '';
    if (!pred && !descTpl) {
      alert('Pilih predikat atau isi keterangan cepat terlebih dahulu.');
      return;
    }

    var count = 0;
    $('#bulk-ekskul-tbody tr[data-bulk-ekskul-sid]').each(function() {
      var predEl = $(this).find('.bulk-ekskul-pred');
      var descEl = $(this).find('.bulk-ekskul-desc');
      var stuName = String(descEl.data('student-name') || '').trim();

      if (pred && !predEl.val()) {
        predEl.val(pred);
        count++;
      }
      if (descTpl && !$.trim(descEl.val())) {
        var resolvedDesc = descTpl
          .replace(/\{nama\}/gi, stuName)
          .replace(/\{ekskul\}/gi, ekskulName);
        descEl.val(resolvedDesc);
      }
    });

    $('#bulk-ekskul-alert').removeClass('d-none alert-danger alert-success').addClass('alert-info')
      .text('Template diterapkan ke baris yang masih kosong (' + count + ' predikat diisi). Klik Simpan Nilai Ekskul Kelas untuk menyimpan.');
  });

  $('#btn-save-bulk-ekskul').on('click', function() {
    var eid = parseInt($('#bulk_ekskul_id').val(), 10) || 0;
    if (!eid) {
      alert('Pilih ekstrakurikuler terlebih dahulu.');
      return;
    }

    var scoresPayload = {};
    $('#bulk-ekskul-tbody tr[data-bulk-ekskul-sid]').each(function() {
      var sid = parseInt($(this).data('bulk-ekskul-sid'), 10);
      var pred = $(this).find('.bulk-ekskul-pred').val();
      var desc = $(this).find('.bulk-ekskul-desc').val();
      if (pred) {
        scoresPayload[sid] = { predicate: pred, description: desc };
      }
    });

    if ($.isEmptyObject(scoresPayload)) {
      alert('Pilih predikat minimal untuk satu siswa sebelum menyimpan.');
      return;
    }

    var btn = $(this).prop('disabled', true).text('Menyimpan...');
    var alertBox = $('#bulk-ekskul-alert');

    var postData = {
      class_id: <?= (int) $class['id'] ?>,
      year_id: <?= (int) ($activeYear['id'] ?? 0) ?>,
      semester: '<?= esc($semester) ?>',
      ekskul_id: eid,
      scores: scoresPayload
    };
    postData[csrfName] = csrfHash;

    $.ajax({
      url: "<?= site_url('admin/rapor-semester/save-ekskul-bulk') ?>",
      type: 'POST',
      data: postData,
      dataType: 'json',
      success: function(res) {
        syncCsrf(res.csrf_hash);
        if (res.status === 'success') {
          if (res.scores_by_student) {
            ekskulScoresByStudent = res.scores_by_student;
          }
          if (res.members_by_student) {
            ekskulMembersByStudent = res.members_by_student;
          }
          $('#bulk-ekskul-tbody tr[data-bulk-ekskul-sid]').each(function() {
            var sid = parseInt($(this).data('bulk-ekskul-sid'), 10);
            renderStudentEkskulCell(sid);
          });
          populateBulkEkskulTable(eid);
          alertBox.removeClass('d-none alert-danger alert-info').addClass('alert-success')
            .text('✅ ' + res.message);
        } else {
          alertBox.removeClass('d-none alert-success alert-info').addClass('alert-danger')
            .text(res.message || 'Gagal menyimpan nilai ekskul kelas.');
        }
      },
      error: function(xhr) {
        var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Terjadi kesalahan koneksi.';
        alertBox.removeClass('d-none alert-success alert-info').addClass('alert-danger').text(msg);
      },
      complete: function() {
        btn.prop('disabled', false).text('💾 Simpan Nilai Ekskul Kelas');
      }
    });
  });

  function setBulkMode(active) {
    bulkModeActive = active;
    if (active) {
      $('#bulk-toolbar, #bulk-footer, .bulk-col, .bulk-mode-cell, #btn-save-bulk-top').removeClass('d-none');
      $('.view-mode-cell').addClass('d-none');
      $('#btn-toggle-bulk-mode')
        .removeClass('btn-outline-primary')
        .addClass('btn-outline-secondary')
        .text('✖ Tutup Mode Masal');
      $('#mode-helper-text').text('Ketik langsung catatan per siswa atau gunakan template cepat di bawah, lalu klik Simpan Semua Catatan.');
    } else {
      $('#bulk-toolbar, #bulk-footer, .bulk-col, .bulk-mode-cell, #btn-save-bulk-top').addClass('d-none');
      $('.view-mode-cell').removeClass('d-none');
      $('#btn-toggle-bulk-mode')
        .removeClass('btn-outline-secondary')
        .addClass('btn-outline-primary')
        .text('⚡ Mode Isi Masal');
      $('#mode-helper-text').text('Klik tombol "Catatan" per siswa atau aktifkan "Mode Isi Masal" untuk mengisi serentak.');
    }
  }

  $('#btn-toggle-bulk-mode').on('click', function() {
    setBulkMode(!bulkModeActive);
  });

  $('#bulk-check-all').on('change', function() {
    $('.bulk-row-check').prop('checked', $(this).is(':checked'));
  });

  $(document).on('change', '.bulk-row-check', function() {
    var total = $('.bulk-row-check').length;
    var checked = $('.bulk-row-check:checked').length;
    $('#bulk-check-all').prop('checked', total > 0 && checked === total);
  });

  $('#bulk-template-select').on('change', function() {
    var val = $(this).val();
    if (val) {
      $('#bulk-template-text').val(val);
    }
  });

  // Terapkan template catatan masal dengan dukungan placeholder {nama}
  $('#btn-apply-template').on('click', function() {
    var template = $.trim($('#bulk-template-text').val());
    if (!template) {
      alert('Pilih kalimat cepat atau ketik template catatan terlebih dahulu.');
      return;
    }

    var target = $('#bulk-apply-target').val();
    if (target === 'checked' && $('.bulk-row-check:checked').length === 0) {
      alert('Centang minimal satu siswa terlebih dahulu.');
      return;
    }

    if (target === 'all') {
      var hasFilled = $('.bulk-note-input').toArray().some(function(el) {
        return $.trim($(el).val()).length > 0;
      });
      if (hasFilled && !confirm('Sebagian siswa sudah memiliki catatan. Yakin ingin menimpa seluruh catatan dengan template ini?')) {
        return;
      }
    }

    var appliedCount = 0;
    $('.bulk-note-input').each(function() {
      var sid = $(this).data('student-id');
      var stuName = String($(this).data('student-name') || '').trim();
      var currentVal = $.trim($(this).val());

      if (target === 'empty' && currentVal !== '') {
        return;
      }
      if (target === 'checked' && !$('.bulk-row-check[value="' + sid + '"]').is(':checked')) {
        return;
      }

      var personalized = template.replace(/\{nama\}/gi, stuName);
      $(this).val(personalized);
      appliedCount++;
    });

    var alertBox = $('#bulk-save-alert');
    alertBox.removeClass('d-none alert-danger alert-success').addClass('alert-info')
      .text('Template diterapkan ke ' + appliedCount + ' siswa. Anda masih dapat mengedit manual tiap baris sebelum menekan Simpan Semua Catatan.');
  });

  // Toggle input kelas tujuan per siswa di mode masal (Semester 2)
  $(document).on('change', '.bulk-prom-status', function() {
    var sid = $(this).data('student-id');
    var clsInput = $('.bulk-prom-class[data-student-id="' + sid + '"]');
    if ($(this).val() === 'naik') {
      clsInput.removeClass('d-none');
    } else {
      clsInput.addClass('d-none');
    }
  });

  $('#bulk-prom-status').on('change', function() {
    if ($(this).val() === 'naik') {
      $('#bulk-prom-class').removeClass('d-none');
    } else {
      $('#bulk-prom-class').addClass('d-none');
    }
  });

  // Terapkan status kenaikan masal (Semester 2)
  $('#btn-apply-promotion').on('click', function() {
    var status = $('#bulk-prom-status').val();
    var targetCls = $.trim($('#bulk-prom-class').val());
    var checkedRows = $('.bulk-row-check:checked');
    var useCheckedOnly = checkedRows.length > 0;

    $('.bulk-prom-status').each(function() {
      var sid = $(this).data('student-id');
      if (useCheckedOnly && !$('.bulk-row-check[value="' + sid + '"]').is(':checked')) {
        return;
      }
      $(this).val(status).trigger('change');
      if (status === 'naik') {
        $('.bulk-prom-class[data-student-id="' + sid + '"]').val(targetCls);
      }
    });
  });

  // Simpan seluruh catatan masal via 1 request AJAX
  $('.btn-save-bulk').on('click', function() {
    var notesPayload = {};
    $('.bulk-note-input').each(function() {
      var sid = $(this).data('student-id');
      var item = {
        teacher_note: $(this).val()
      };
      var promStatusEl = $('.bulk-prom-status[data-student-id="' + sid + '"]');
      if (promStatusEl.length) {
        item.promotion_status = promStatusEl.val();
        item.promotion_class_name = $('.bulk-prom-class[data-student-id="' + sid + '"]').val();
      }
      notesPayload[sid] = item;
    });

    var btns = $('.btn-save-bulk').prop('disabled', true).text('Menyimpan...');
    var alertBox = $('#bulk-save-alert');

    var postData = {
      class_id: <?= (int) $class['id'] ?>,
      year_id: <?= (int) ($activeYear['id'] ?? 0) ?>,
      semester: '<?= esc($semester) ?>',
      notes: notesPayload
    };
    postData[csrfName] = csrfHash;

    $.ajax({
      url: "<?= site_url('admin/rapor-semester/save-notes-bulk') ?>",
      type: 'POST',
      data: postData,
      dataType: 'json',
      success: function(res) {
        if (res.csrf_hash) {
          csrfHash = res.csrf_hash;
          $('input[name="' + csrfName + '"]').val(res.csrf_hash);
        }
        if (res.status === 'success') {
          // Sinkronkan tampilan ringkas & tombol modal tiap siswa
          $.each(notesPayload, function(sid, entry) {
            var rowBtn = $('button.btn-edit-note[data-student-id="' + sid + '"]');
            rowBtn.data('teacher-note', entry.teacher_note);
            updateViewNoteBadge(sid, entry.teacher_note);
            if (entry.promotion_status) {
              rowBtn.data('promotion-status', entry.promotion_status);
              rowBtn.data('promotion-class', entry.promotion_class_name || '');
              updateViewPromBadge(sid, entry.promotion_status, entry.promotion_class_name || '');
            }
          });

          alertBox.removeClass('d-none alert-danger alert-info').addClass('alert-success')
            .text('✅ ' + (res.message || 'Semua catatan siswa berhasil disimpan.'));
        } else {
          alertBox.removeClass('d-none alert-success alert-info').addClass('alert-danger')
            .text(res.message || 'Gagal menyimpan catatan.');
        }
      },
      error: function() {
        alertBox.removeClass('d-none alert-success alert-info').addClass('alert-danger')
          .text('Terjadi kesalahan koneksi saat menyimpan catatan masal.');
      },
      complete: function() {
        btns.prop('disabled', false);
        $('#btn-save-bulk-top').text('💾 Simpan Semua Catatan');
        $('#btn-save-bulk-bottom').text('💾 Simpan Semua Catatan (<?= count($students) ?> Siswa)');
      }
    });
  });

  // Simpan titimangsa
  $('#form-config').on('submit', function(e) {
    e.preventDefault();
    var btn = $('#btn-save-config').prop('disabled', true).text('Menyimpan...');

    $.ajax({
      url: "<?= site_url('admin/rapor-semester/save-config') ?>",
      type: 'POST',
      data: $(this).serialize(),
      dataType: 'json',
      success: function(res) {
        if (res.status === 'success') {
          alert('Pengaturan cetak & titimangsa berhasil disimpan.');
          location.reload();
        } else {
          alert(res.message || 'Gagal menyimpan pengaturan.');
        }
      },
      error: function() {
        alert('Terjadi kesalahan koneksi.');
      },
      complete: function() {
        btn.prop('disabled', false).text('💾 Simpan Pengaturan Cetak');
      }
    });
  });

  // Upload TTD Wali Kelas
  $('#btn-upload-teacher-sig').on('click', function() {
    var teacherId = $(this).data('teacher-id');
    var fileInput = $('#teacher_signature_file')[0];
    if (!fileInput.files.length) {
      alert('Silakan pilih file gambar tanda tangan wali kelas terlebih dahulu.');
      return;
    }

    var formData = new FormData();
    formData.append('type', 'teacher');
    formData.append('teacher_id', teacherId);
    formData.append('signature_file', fileInput.files[0]);
    formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

    var btn = $(this).prop('disabled', true).text('Mengunggah...');

    $.ajax({
      url: "<?= site_url('admin/rapor-semester/upload-signature') ?>",
      type: 'POST',
      data: formData,
      processData: false,
      contentType: false,
      dataType: 'json',
      success: function(res) {
        if (res.status === 'success') {
          alert('Tanda tangan wali kelas berhasil diperbarui!');
          $('#teacher_sig_preview').removeClass('d-none').find('img').attr('src', res.filepath);
        } else {
          alert(res.message || 'Gagal mengunggah tanda tangan.');
        }
      },
      error: function() {
        alert('Terjadi kesalahan saat mengunggah.');
      },
      complete: function() {
        btn.prop('disabled', false).text('⬆ Upload TTD Wali Kelas');
      }
    });
  });

  // Terbitkan / Tarik Publikasi eRapor ke Siswa
  $('#btn-toggle-publish-detail').on('click', function() {
    var btn = $(this);
    var nextPublish = btn.data('next-publish');
    var msg = nextPublish == 1
      ? 'Terbitkan eRapor Semester <?= esc($semester) ?> kelas <?= esc($class['name']) ?> ke siswa dan orang tua?\n\nPastikan seluruh nilai eRapor, deskripsi, kokurikuler, ekskul, dan catatan wali kelas sudah lengkap.'
      : 'Tarik kembali publikasi eRapor Semester <?= esc($semester) ?>?\n\nSiswa dan orang tua tidak akan bisa melihat/mengunduh eRapor resmi selama statusnya masih Draft.';
    if (!confirm(msg)) return;

    var oldHtml = btn.html();
    btn.prop('disabled', true).text('Memproses...');

    $.ajax({
      url: "<?= site_url('admin/rapor-semester/toggle-publish') ?>",
      type: 'POST',
      dataType: 'json',
      data: {
        class_id: <?= (int) $class['id'] ?>,
        semester: '<?= esc($semester) ?>',
        publish: nextPublish,
        '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
      },
      success: function(res) {
        if (res.status === 'success') {
          alert(res.message);
          location.reload();
        } else {
          alert(res.message || 'Gagal memperbarui status penerbitan.');
          btn.prop('disabled', false).html(oldHtml);
        }
      },
      error: function() {
        alert('Terjadi kesalahan koneksi.');
        btn.prop('disabled', false).html(oldHtml);
      }
    });
  });
});
</script>
<?= $this->include('admin/rapor_semester/_modal_kelengkapan') ?>
<?= $this->endSection() ?>
