<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="mb-3">
  <a href="<?= base_url('admin/student-mutation') ?>" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-arrow-left"></i> Kembali
  </a>
</div>

<?php if (session()->getFlashdata('success')): ?>
  <div class="alert alert-success alert-dismissible fade show">
    <?= session()->getFlashdata('success') ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif ?>
<?php if (session()->getFlashdata('error')): ?>
  <div class="alert alert-danger alert-dismissible fade show">
    <?= session()->getFlashdata('error') ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif ?>

<?php
  $typeLabel   = ['masuk' => 'Mutasi Masuk', 'keluar' => 'Mutasi Keluar', 'pindah_kelas' => 'Pindah Kelas'];
  $typeBadge   = ['masuk' => 'success', 'keluar' => 'warning text-dark', 'pindah_kelas' => 'info'];
  $statusBadge = ['pending' => 'warning text-dark', 'approved' => 'success', 'rejected' => 'danger', 'dibatalkan' => 'secondary'];
  $statusLabel = ['pending' => 'Pending', 'approved' => 'Berlaku / Disetujui', 'rejected' => 'Ditolak', 'dibatalkan' => 'Dibatalkan'];
  $hasSigned   = ! empty($mutation['signed_file']);
  $isCancelled = ($mutation['status'] === 'dibatalkan');
  $isApproved  = ($mutation['status'] === 'approved');
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <h4 class="mb-0">📋 Detail Mutasi Siswa</h4>
  <div class="d-flex gap-2 align-items-center">
    <span class="badge bg-<?= $statusBadge[$mutation['status']] ?? 'secondary' ?> fs-6">
      <?= esc($statusLabel[$mutation['status']] ?? ucfirst($mutation['status'])) ?>
    </span>
    <?php if ($mutation['type'] === 'keluar' && $isApproved): ?>
      <?php if ($hasSigned): ?>
        <span class="badge bg-primary fs-6"><i class="bi bi-patch-check-fill me-1"></i>Sudah Ditandatangani</span>
      <?php else: ?>
        <span class="badge bg-outline-secondary border text-secondary fs-6">Menunggu PDF Bertanda Tangan</span>
      <?php endif ?>
    <?php endif ?>
  </div>
</div>

<?php if ($isCancelled): ?>
  <div class="alert alert-secondary border-secondary d-flex align-items-start gap-2">
    <i class="bi bi-x-octagon-fill fs-5 text-danger"></i>
    <div>
      <strong>Mutasi ini telah dibatalkan.</strong><br>
      <span class="small">Alasan: <?= esc($mutation['cancel_reason'] ?? '-') ?></span><br>
      <span class="small text-muted">
        Dibatalkan oleh: <?= esc($mutation['cancelled_by_fullname'] ?: ($mutation['cancelled_by_name'] ?? '-')) ?>
        pada <?= ! empty($mutation['cancelled_at']) ? date('d/m/Y H:i', strtotime($mutation['cancelled_at'])) : '-' ?>.
        Status siswa telah dikembalikan ke aktif dan surat pengantar dicabut.
      </span>
    </div>
  </div>
<?php endif ?>

<div class="row">
  <div class="col-md-8">
    <!-- Informasi Mutasi -->
    <div class="card mb-3">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-bold">Informasi Mutasi</span>
        <?php if (! empty($mutation['qr_code_id'])): ?>
          <a href="<?= base_url('verify/' . $mutation['qr_code_id']) ?>" target="_blank" class="btn btn-outline-primary btn-sm py-0 px-2">
            <i class="bi bi-qr-code me-1"></i>Halaman Verifikasi QR
          </a>
        <?php endif ?>
      </div>
      <div class="card-body">
        <table class="table table-borderless table-sm mb-0">
          <tr>
            <th width="32%">Jenis Mutasi</th>
            <td><span class="badge bg-<?= $typeBadge[$mutation['type']] ?? 'secondary' ?>"><?= esc($typeLabel[$mutation['type']] ?? $mutation['type']) ?></span></td>
          </tr>
          <tr>
            <th>Tanggal Mutasi / Surat</th>
            <td><?= date('d/m/Y', strtotime($mutation['mutation_date'])) ?></td>
          </tr>
          <?php if (! empty($mutation['letter_number'])): ?>
          <tr>
            <th>Nomor Surat</th>
            <td class="font-monospace fw-bold text-primary"><?= esc($mutation['letter_number']) ?></td>
          </tr>
          <?php endif ?>
          <?php if (! empty($mutation['from_school'])): ?>
          <tr>
            <th>Sekolah Asal</th>
            <td><?= esc($mutation['from_school']) ?></td>
          </tr>
          <?php endif ?>
          <?php if (! empty($mutation['to_school'])): ?>
          <tr>
            <th>Sekolah Tujuan</th>
            <td class="fw-semibold"><?= esc($mutation['to_school']) ?></td>
          </tr>
          <?php endif ?>
          <?php if (! empty($mutation['to_school_address'])): ?>
          <tr>
            <th>Alamat Sekolah Tujuan</th>
            <td><?= nl2br(esc($mutation['to_school_address'])) ?></td>
          </tr>
          <?php endif ?>
          <?php if (! empty($mutation['from_class_name'])): ?>
          <tr>
            <th>Kelas Asal / Semester</th>
            <td>
              <?= esc($mutation['from_class_name']) ?>
              <?php if (! empty($mutation['semester'])): ?>
                &bull; Semester <?= esc($mutation['semester']) ?>
              <?php endif ?>
            </td>
          </tr>
          <?php endif ?>
          <?php if (! empty($mutation['to_class_name'])): ?>
          <tr>
            <th>Kelas Tujuan</th>
            <td><?= esc($mutation['to_class_name']) ?></td>
          </tr>
          <?php endif ?>
          <?php if (! empty($mutation['reason'])): ?>
          <tr>
            <th>Alasan</th>
            <td><?= nl2br(esc($mutation['reason'])) ?></td>
          </tr>
          <?php endif ?>
          <?php if (! empty($mutation['note']) && $mutation['status'] === 'rejected'): ?>
          <tr>
            <th>Catatan Penolakan</th>
            <td class="text-danger"><?= nl2br(esc($mutation['note'])) ?></td>
          </tr>
          <?php endif ?>
          <?php if (! empty($mutation['approved_by_name'])): ?>
          <tr>
            <th>Diproses Oleh</th>
            <td>
              <?= esc($mutation['approved_by_name']) ?>
              <small class="text-muted">(<?= $mutation['approved_at'] ? date('d/m/Y H:i', strtotime($mutation['approved_at'])) : '-' ?>)</small>
            </td>
          </tr>
          <?php endif ?>
        </table>
      </div>
    </div>

    <!-- Data Siswa & Orang Tua (gunakan snapshot jika paket SD agar konsisten dengan surat) -->
    <?php
      $stSnap = $snapshot['student'] ?? null;
      $prSnap = $snapshot['parent'] ?? null;
    ?>
    <?php if ($mutation['student_id'] && ($mutation['student_name'] || $stSnap)): ?>
    <div class="card mb-3">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-bold">Data Siswa &amp; Orang Tua/Wali</span>
        <?php if (! empty($isPaketSd)): ?>
          <span class="badge bg-info-subtle text-info border border-info-subtle">Snapshot Terkunci</span>
        <?php endif ?>
      </div>
      <div class="card-body">
        <table class="table table-borderless table-sm mb-0">
          <tr>
            <th width="32%">Nama Peserta Didik</th>
            <td class="fw-semibold"><?= esc($stSnap['name'] ?? $mutation['student_name']) ?></td>
          </tr>
          <tr>
            <th>NIK</th>
            <td><?= esc(($stSnap['nik'] ?? $mutation['nik'] ?? '') ?: '-') ?></td>
          </tr>
          <tr>
            <th>NISN</th>
            <td><?= esc(($stSnap['nisn'] ?? $mutation['nisn'] ?? '') ?: '-') ?></td>
          </tr>
          <tr>
            <th>NIS</th>
            <td><?= esc(($stSnap['nis'] ?? $mutation['nis'] ?? '') ?: '-') ?></td>
          </tr>
          <?php
            $bp = $stSnap['birth_place'] ?? $mutation['birth_place'] ?? '';
            $bd = $stSnap['birth_date'] ?? $mutation['birth_date'] ?? '';
          ?>
          <?php if ($bp !== '' || $bd !== ''): ?>
          <tr>
            <th>Tempat / Tanggal Lahir</th>
            <td><?= esc($bp) ?><?= $bd ? ', ' . date('d/m/Y', strtotime($bd)) : '' ?></td>
          </tr>
          <?php endif ?>
          <?php if ($prSnap || ! empty($mutation['parent_name_used'])): ?>
          <tr><td colspan="2"><hr class="my-1"></td></tr>
          <tr>
            <th>Nama Orang Tua / Wali</th>
            <td><?= esc(($prSnap['name'] ?? $mutation['parent_name_used'] ?? '') ?: '-') ?></td>
          </tr>
          <tr>
            <th>Pekerjaan</th>
            <td><?= esc(($prSnap['job'] ?? $mutation['parent_job_used'] ?? '') ?: '-') ?></td>
          </tr>
          <tr>
            <th>Alamat Orang Tua / Wali</th>
            <td><?= nl2br(esc(($prSnap['address'] ?? $mutation['parent_address_used'] ?? '') ?: '-')) ?></td>
          </tr>
          <?php endif ?>
        </table>
      </div>
    </div>
    <?php endif ?>

    <!-- Catatan Aktivitas -->
    <?php if (! empty($activityLogs)): ?>
    <div class="card mb-3">
      <div class="card-header fw-bold">
        <i class="bi bi-clock-history me-1"></i>Riwayat Aktivitas Mutasi
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-sm table-hover mb-0 small">
            <thead class="table-light">
              <tr>
                <th class="ps-3">Waktu</th>
                <th>Pengguna</th>
                <th>Aktivitas</th>
              </tr>
            </thead>
            <tbody>
              <?php
                $actMap = [
                    'create_mutasi_keluar'          => 'Membuat mutasi keluar & menerbitkan nomor surat',
                    'print_mutasi_keluar'           => 'Mencetak dokumen surat mutasi (F4)',
                    'upload_signed_mutasi_keluar'   => 'Mengunggah PDF final bertanda tangan',
                    'reupload_signed_mutasi_keluar' => 'Mengunggah ulang PDF final (versi lama diarsipkan)',
                    'cancel_mutasi_keluar'          => 'Membatalkan mutasi keluar & mencabut surat',
                ];
              ?>
              <?php foreach ($activityLogs as $log): ?>
                <tr>
                  <td class="ps-3 text-muted text-nowrap"><?= date('d/m/Y H:i', strtotime($log['created_at'])) ?></td>
                  <td><?= esc($log['fullname'] ?: ($log['username'] ?? '-')) ?></td>
                  <td><?= esc($actMap[$log['action']] ?? $log['action']) ?></td>
                </tr>
              <?php endforeach ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <?php endif ?>
  </div>

  <div class="col-md-4">
    <!-- Cetak & Aksi Utama -->
    <div class="card mb-3">
      <div class="card-header fw-bold">Aksi &amp; Cetak Surat</div>
      <div class="card-body d-grid gap-2">
        <?php if ($mutation['status'] === 'pending'): ?>
          <form method="post" action="<?= base_url('admin/student-mutation/approve/' . $mutation['id']) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-success w-100 mb-2"
                    onclick="return confirm('Setujui mutasi ini? Data siswa akan diperbarui.')">
              <i class="bi bi-check-circle"></i> Setujui
            </button>
          </form>

          <button type="button" class="btn btn-danger w-100" data-bs-toggle="modal" data-bs-target="#rejectModal">
            <i class="bi bi-x-circle"></i> Tolak
          </button>
        <?php endif ?>

        <?php if ($isApproved): ?>
          <?php if (! empty($isPaketSd)): ?>
            <a href="<?= base_url('admin/student-mutation/print/' . $mutation['id'] . '?doc=paket') ?>"
               class="btn btn-danger w-100 fw-semibold" target="_blank">
              <i class="bi bi-file-earmark-pdf-fill me-1"></i> Cetak Paket Lengkap (4 Hal. F4)
            </a>
            <div class="border rounded p-2 bg-light">
              <div class="small fw-semibold text-muted mb-1">Cetak Per Surat (F4):</div>
              <div class="d-grid gap-1">
                <a href="<?= base_url('admin/student-mutation/print/' . $mutation['id'] . '?doc=1') ?>" target="_blank" class="btn btn-outline-dark btn-sm text-start">
                  <i class="bi bi-1-circle me-1"></i> Surat Pengantar (Nomor + QR)
                </a>
                <a href="<?= base_url('admin/student-mutation/print/' . $mutation['id'] . '?doc=2') ?>" target="_blank" class="btn btn-outline-dark btn-sm text-start">
                  <i class="bi bi-2-circle me-1"></i> SK Dikeluarkan Dapodik
                </a>
                <a href="<?= base_url('admin/student-mutation/print/' . $mutation['id'] . '?doc=3') ?>" target="_blank" class="btn btn-outline-dark btn-sm text-start">
                  <i class="bi bi-3-circle me-1"></i> SK Berkelakuan Baik
                </a>
                <a href="<?= base_url('admin/student-mutation/print/' . $mutation['id'] . '?doc=4') ?>" target="_blank" class="btn btn-outline-dark btn-sm text-start">
                  <i class="bi bi-4-circle me-1"></i> Surat Permohonan Orang Tua
                </a>
              </div>
            </div>
          <?php else: ?>
            <a href="<?= base_url('admin/student-mutation/print/' . $mutation['id']) ?>"
               class="btn btn-danger w-100" target="_blank">
              <i class="bi bi-printer"></i> Cetak Surat
            </a>
          <?php endif ?>
        <?php endif ?>

        <!-- Batalkan Mutasi Keluar (hanya sebelum ada PDF bertanda tangan) -->
        <?php if ($mutation['type'] === 'keluar' && $isApproved && ! $hasSigned): ?>
          <hr class="my-1">
          <button type="button" class="btn btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#cancelModal">
            <i class="bi bi-arrow-counterclockwise me-1"></i> Batalkan Mutasi
          </button>
        <?php elseif ($mutation['type'] === 'keluar' && $isApproved && $hasSigned): ?>
          <div class="small text-muted text-center mt-1">
            <i class="bi bi-lock-fill me-1"></i>Pembatalan dikunci karena PDF bertanda tangan sudah diunggah.
          </div>
        <?php endif ?>

        <?php if (! in_array($mutation['status'], ['approved', 'dibatalkan'], true)): ?>
          <form method="post" action="<?= base_url('admin/student-mutation/delete/' . $mutation['id']) ?>"
                onsubmit="return confirm('Yakin hapus mutasi ini?')">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-danger w-100 mt-2">
              <i class="bi bi-trash"></i> Hapus
            </button>
          </form>
        <?php endif ?>
      </div>
    </div>

    <!-- Dokumen Final PDF Bertanda Tangan & Stempel Basah -->
    <?php if ($mutation['type'] === 'keluar' && ($isApproved || $hasSigned)): ?>
    <div class="card mb-3 border-primary">
      <div class="card-header bg-primary text-white fw-bold">
        <i class="bi bi-file-earmark-check-fill me-1"></i>Dokumen Final (TTD &amp; Stempel Basah)
      </div>
      <div class="card-body">
        <?php if ($hasSigned): ?>
          <div class="alert alert-success py-2 small mb-2">
            <div class="fw-bold"><i class="bi bi-check-circle-fill me-1"></i>Sudah Ditandatangani</div>
            <div>Diunggah: <?= ! empty($mutation['signed_at']) ? date('d/m/Y H:i', strtotime($mutation['signed_at'])) : '-' ?></div>
            <div>Oleh: <?= esc($mutation['signed_by_fullname'] ?: ($mutation['signed_by_name'] ?? '-')) ?></div>
          </div>
          <div class="d-grid gap-2 mb-3">
            <a href="<?= base_url('admin/student-mutation/signed/download/' . $mutation['id']) ?>" target="_blank" class="btn btn-primary btn-sm">
              <i class="bi bi-eye me-1"></i>Lihat PDF Final
            </a>
            <a href="<?= base_url('admin/student-mutation/signed/download/' . $mutation['id'] . '?mode=download') ?>" class="btn btn-outline-primary btn-sm">
              <i class="bi bi-download me-1"></i>Unduh PDF Final
            </a>
          </div>
          <?php if (! empty($signedHistory)): ?>
            <div class="small text-muted mb-2">
              <i class="bi bi-archive me-1"></i><?= count($signedHistory) ?> versi dokumen sebelumnya tersimpan di arsip.
            </div>
          <?php endif ?>
        <?php else: ?>
          <p class="small text-muted mb-2">
            Setelah paket surat dicetak, ditandatangani, dan distempel basah, unggah hasil scan dalam format <strong>PDF (maks. 5 MB)</strong> di sini.
          </p>
        <?php endif ?>

        <?php if ($isApproved): ?>
          <form method="post" action="<?= base_url('admin/student-mutation/signed/upload/' . $mutation['id']) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="mb-2">
              <label class="form-label small fw-semibold"><?= $hasSigned ? 'Unggah Ulang / Ganti PDF Final' : 'Pilih Berkas PDF Final' ?></label>
              <input type="file" name="signed_pdf" class="form-control form-control-sm" accept="application/pdf,.pdf" required>
              <small class="text-muted">Khusus PDF asli, maks. 5 MB.</small>
            </div>
            <button type="submit" class="btn btn-success btn-sm w-100">
              <i class="bi bi-cloud-upload me-1"></i><?= $hasSigned ? 'Simpan Versi Baru' : 'Unggah PDF Final' ?>
            </button>
          </form>
        <?php endif ?>
      </div>
    </div>
    <?php endif ?>

    <?php if (! empty($mutation['attachment'])): ?>
    <div class="card mb-3">
      <div class="card-header fw-bold">Dokumen Pendukung</div>
      <div class="card-body">
        <?php
          $ext     = pathinfo($mutation['attachment'], PATHINFO_EXTENSION);
          $isImage = in_array(strtolower($ext), ['jpg', 'jpeg', 'png'], true);
        ?>
        <?php if ($isImage): ?>
          <img src="<?= base_url($mutation['attachment']) ?>" class="img-fluid rounded" alt="Dokumen">
        <?php else: ?>
          <a href="<?= base_url($mutation['attachment']) ?>" target="_blank" class="btn btn-outline-primary w-100">
            <i class="bi bi-file-pdf"></i> Lihat Dokumen
          </a>
        <?php endif ?>
      </div>
    </div>
    <?php endif ?>
  </div>
</div>

<!-- Modal Reject (untuk mutasi pending) -->
<?php if ($mutation['status'] === 'pending'): ?>
<div class="modal fade" id="rejectModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" action="<?= base_url('admin/student-mutation/reject/' . $mutation['id']) ?>">
      <?= csrf_field() ?>
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Tolak Mutasi</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <label class="form-label">Catatan Penolakan</label>
          <textarea name="note" class="form-control" rows="3" placeholder="Alasan penolakan..."></textarea>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-danger">Tolak Mutasi</button>
        </div>
      </div>
    </form>
  </div>
</div>
<?php endif ?>

<!-- Modal Batalkan Mutasi Keluar -->
<?php if ($mutation['type'] === 'keluar' && $isApproved && ! $hasSigned): ?>
<div class="modal fade" id="cancelModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" action="<?= base_url('admin/student-mutation/cancel/' . $mutation['id']) ?>">
      <?= csrf_field() ?>
      <div class="modal-content">
        <div class="modal-header bg-danger text-white">
          <h5 class="modal-title"><i class="bi bi-exclamation-triangle me-1"></i>Batalkan Mutasi Keluar</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="alert alert-warning small">
            Pembatalan ini akan:
            <ul class="mb-0 mt-1">
              <li>Mengembalikan status siswa menjadi <strong>Aktif</strong> di kelas semula.</li>
              <li>Mengaktifkan kembali akun siswa (jika sebelumnya aktif).</li>
              <li>Mencabut nomor surat pengantar sehingga QR validasi menampilkan <strong>Dicabut</strong>.</li>
            </ul>
          </div>
          <label class="form-label fw-semibold">Alasan Pembatalan <span class="text-danger">*</span></label>
          <textarea name="cancel_reason" class="form-control" rows="3" required minlength="5" placeholder="Contoh: Salah pilih nama siswa / orang tua membatalkan kepindahan..."></textarea>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
          <button type="submit" class="btn btn-danger">Ya, Batalkan Mutasi</button>
        </div>
      </div>
    </form>
  </div>
</div>
<?php endif ?>

<?= $this->endSection() ?>
