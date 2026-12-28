<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
$number = $letter['letter_number'];
$pending = $letter['status'] === 'registered';
$active = $letter['status'] === 'active';
$sk = $letter['letter_type'] === 'register_sk';
$action = base_url('admin/surat-keluar/registrasi/' . $letter['id']) . '/';
?>
<div class="mx-auto" style="max-width:990px">
  <a class="small text-decoration-none" href="<?= base_url('admin/surat-keluar') ?>"><i class="bi bi-arrow-left"></i> Surat Keluar</a>
  <h1 class="h4 my-3"><?= esc($title) ?> <span class="badge fs-6 bg-<?= $active ? 'success' : ($pending ? 'warning text-dark' : 'secondary') ?>"><?= \App\Models\OutgoingLetterModel::REGISTER_STATUS[$letter['status']] ?? 'Tidak aktif' ?></span></h1>
  <?php foreach (['success' => 'success', 'error' => 'danger'] as $key => $color): ?>
    <?php if (session($key)): ?><div class="alert alert-<?= $color ?>"><?= esc(session($key)) ?></div><?php endif ?>
  <?php endforeach ?>
  <div class="row g-3">
    <div class="col-lg-7">
      <div class="card border-0 shadow-sm p-4 mb-3">
        <h2 class="h4 fw-bold text-primary text-break"><?= esc($number) ?></h2>
        <div class="d-flex flex-wrap gap-2 mb-3">
          <button class="btn btn-sm btn-outline-primary" data-copy="<?= esc($number, 'attr') ?>">Salin nomor</button>
          <button class="btn btn-sm btn-outline-primary" data-copy="<?= esc('NOMOR ' . ($sk ? strtoupper($number) : $number), 'attr') ?>">Salin nomor lengkap</button>
        </div>
        <dl class="row mb-0 text-break">
          <dt class="col-sm-4">Tanggal</dt><dd class="col-sm-8"><?= date('d/m/Y', strtotime($letter['issued_at'])) ?></dd>
          <dt class="col-sm-4"><?= $sk ? 'Tentang' : 'Perihal' ?></dt><dd class="col-sm-8"><?= esc($letter['subject']) ?></dd>
          <?php if (!$sk): ?><dt class="col-sm-4">Tujuan</dt><dd class="col-sm-8"><?= esc($letter['recipient_name']) ?></dd><?php endif ?>
          <dt class="col-sm-4">Penandatangan</dt><dd class="col-sm-8"><?= esc($letter['principal_name_snapshot']) ?></dd>
          <?php if ($letter['external_notes']): ?><dt class="col-sm-4">Catatan</dt><dd class="col-sm-8"><?= esc($letter['external_notes']) ?></dd><?php endif ?>
          <?php if ($letter['revoked_at']): ?><dt class="col-sm-4">Alasan</dt><dd class="col-sm-8"><?= esc($letter['revoke_reason']) ?> · <?= esc($letter['revoked_at']) ?></dd><?php endif ?>
        </dl>
      </div>
      <?php if ($letter['pdf_path']): ?>
        <a class="btn btn-outline-primary" href="<?= base_url('admin/surat-keluar/download/' . $letter['id']) ?>">Unduh PDF final</a>
      <?php elseif ($pending || $active): ?>
        <form class="card border-0 shadow-sm p-4" method="post" enctype="multipart/form-data" action="<?= $action . ($pending ? 'terbit' : 'arsip') ?>">
          <?= csrf_field() ?>
          <label class="fw-bold" for="pdf">PDF final <?= $pending && !$required ? '(opsional)' : '(wajib)' ?></label>
          <small class="text-muted">Maksimal 5 MB. ESPATA menyimpan berkas tanpa menambahkan QR lagi.</small>
          <input type="file" class="form-control my-3" name="pdf_file" id="pdf" accept="application/pdf" <?= $required || $active ? 'required' : '' ?>>
          <?php if ($pending): ?><label class="mb-3"><input type="checkbox" required> Saya sudah memeriksa dokumen dan siap menerbitkannya.</label><?php endif ?>
          <button class="btn btn-primary"><?= $pending ? 'Terbitkan ' . ($sk ? 'SK' : 'surat') : 'Simpan arsip' ?></button>
        </form>
      <?php endif ?>
      <?php if ($pending || $active): ?>
        <details class="my-3">
          <summary class="text-danger"><?= $pending ? 'Batalkan registrasi' : 'Cabut penerbitan' ?></summary>
          <form method="post" action="<?= $action . ($pending ? 'batal' : 'cabut') ?>">
            <?= csrf_field() ?>
            <label class="mt-2" for="reason">Alasan (minimal 10 karakter). Nomor tidak dapat digunakan ulang.</label>
            <textarea class="form-control my-2" id="reason" name="reason" minlength="10" maxlength="500" required></textarea>
            <button class="btn btn-outline-danger btn-sm">Konfirmasi <?= $pending ? 'pembatalan' : 'pencabutan' ?></button>
          </form>
        </details>
      <?php endif ?>
    </div>
    <div class="col-lg-5">
      <div class="card shadow-sm border-0 p-4 text-center">
        <h2 class="h6 fw-bold">QR verifikasi ESPATA</h2>
        <img class="img-fluid mx-auto" width="226" id="qr-image" alt="QR verifikasi surat" src="<?= $images['putih'] ?>">
        <?php if ($pending): ?><p class="small text-muted">Hasil pindai akan menunjukkan “Belum terbit” sampai penerbitan dikonfirmasi.</p><?php endif ?>
        <button class="btn btn-primary mb-2" id="copy-qr">Salin QR untuk Word</button>
        <?php foreach ($images as $label => $image): ?>
          <a class="btn btn-outline-secondary mb-2" download="QR-<?= $letter['id'] ?>-<?= $label ?>.png" href="<?= $image ?>">Unduh PNG <?= $label ?></a>
        <?php endforeach ?>
        <button class="btn btn-link btn-sm" data-copy="<?= esc($url, 'attr') ?>">Salin tautan verifikasi</button>
        <a href="<?= esc($url, 'attr') ?>" target="_blank" rel="noopener">Lihat halaman verifikasi</a>
      </div>
    </div>
  </div>
  <div id="copy-result" role="status" class="position-fixed bottom-0 start-50 translate-middle-x bg-dark text-white rounded px-3 py-2 mb-4" hidden></div>
</div>
<script>
(() => {
  const result = document.getElementById('copy-result');
  let timer;
  document.querySelectorAll('[data-copy], #copy-qr').forEach(button => button.addEventListener('click', async () => {
    try {
      if (button.dataset.copy) {
        await navigator.clipboard.writeText(button.dataset.copy);
      } else {
        const blob = await fetch(document.getElementById('qr-image').src).then(r => r.blob());
        await navigator.clipboard.write([new ClipboardItem({'image/png': blob})]);
      }
      result.textContent = 'Tersalin. Tempel di Word dengan Ctrl + V.';
    } catch {
      if (button.dataset.copy) window.prompt('Salin teks ini', button.dataset.copy);
      result.textContent = button.dataset.copy ? 'Gunakan salin manual.' : 'Gunakan Unduh PNG lalu sisipkan gambar di Word.';
    }
    result.hidden = false;
    clearTimeout(timer);
    timer = setTimeout(() => result.hidden = true, 4000);
  }));
})();
</script>
<?= $this->endSection() ?>
