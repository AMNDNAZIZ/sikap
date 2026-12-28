<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<div class="mx-auto" style="max-width:780px">
  <a href="<?= base_url('admin/surat-keluar') ?>" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Surat Keluar</a>
  <h1 class="h4 mt-3"><?= esc($title) ?></h1>
  <p class="text-muted">Daftarkan nomor untuk dokumen Word. Setelah tersimpan, Anda bisa menyalin nomor dan mengunduh QR.</p>
  <?php if (session('error')): ?><div class="alert alert-danger"><?= esc(session('error')) ?></div><?php endif ?>
  <form method="post" class="card border-0 shadow-sm p-4" id="register-form">
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label for="issued" class="form-label"><?= $sk ? 'Tanggal penetapan' : 'Tanggal surat' ?></label>
        <input class="form-control" type="date" id="issued" name="issued_at" required value="<?= old('issued_at', date('Y-m-d')) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label" for="mode">Penomoran</label>
        <select class="form-select" name="mode" id="mode">
          <option value="auto">Otomatis</option>
          <option value="manual" <?= old('mode') === 'manual' ? 'selected' : '' ?>>Manual / nomor lama</option>
        </select>
      </div>
      <?php if (!$sk): ?>
        <div class="col-md-6">
          <label class="form-label" for="code">Kode klasifikasi</label>
          <input class="form-control" name="classification_code" id="code" maxlength="50" required value="<?= old('classification_code', esc($code)) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label" for="recipient">Tujuan surat</label>
          <input class="form-control" name="recipient_name" id="recipient" maxlength="255" required value="<?= old('recipient_name') ?>">
        </div>
      <?php endif ?>
      <div class="col-12" id="manual-row">
        <label class="form-label" for="manual"><?= $sk ? 'Nomor urut SK (angka saja)' : 'Nomor surat lengkap' ?></label>
        <input class="form-control" id="manual" name="manual" <?= $sk ? 'inputmode="numeric" pattern="[0-9]{1,9}" maxlength="9"' : 'maxlength="100"' ?> value="<?= old('manual') ?>">
      </div>
      <div class="col-12">
        <div class="rounded bg-primary-subtle p-3">
          <small>Pratinjau nomor <?= $sk ? 'SK' : 'surat' ?></small>
          <output id="preview" class="d-block fs-5 fw-bold text-break"></output>
          <small><?= $sk ? 'Urutan SK terpisah dan dimulai ulang setiap tahun. ' : '' ?>Nomor dipastikan saat disimpan.</small>
        </div>
      </div>
      <div class="col-12">
        <label class="form-label" for="subject"><?= $sk ? 'Tentang' : 'Perihal' ?> <small class="text-muted">(terlihat saat verifikasi publik)</small></label>
        <textarea class="form-control" id="subject" name="subject" required maxlength="500"><?= old('subject') ?></textarea>
      </div>
      <div class="col-12">
        <label class="form-label" for="signer">Nama penandatangan</label>
        <input class="form-control" id="signer" name="signer" required maxlength="255" value="<?= old('signer', $principal === '-' ? '' : esc($principal)) ?>">
      </div>
      <div class="col-12">
        <label class="form-label" for="notes">Catatan internal (opsional)</label>
        <textarea class="form-control" id="notes" name="notes" maxlength="1000"><?= old('notes') ?></textarea>
      </div>
      <div class="col-12 text-end"><button class="btn btn-primary"><?= esc($title) ?></button></div>
    </div>
  </form>
</div>
<script>
(() => {
  const form = document.querySelector('#register-form');
  const sk = <?= json_encode($sk) ?>;
  const manual = form.elements.manual;
  function preview() {
    const year = form.elements.issued_at.value.slice(0,4);
    const auto = form.elements.mode.value === 'auto';
    document.querySelector('#manual-row').hidden = auto;
    manual.disabled = auto;
    manual.required = !auto;
    const seq = auto ? '<?= (int) $next ?>' : manual.value.trim();
    let value = sk ? String(Number(seq)).padStart(2,'0') + ' Tahun ' + year
      : auto ? seq.padStart(<?= (int) $padding ?>,'0') + '/' + form.elements.classification_code.value + '/' + year : seq;
    if (auto && year !== '<?= date('Y') ?>') value = 'Ditentukan saat registrasi untuk tahun ' + year;
    document.querySelector('#preview').textContent = !seq || !year ? '—' : value;
  }
  preview();
  form.addEventListener('input', preview);
  form.addEventListener('submit', () => form.querySelector('button').disabled = true);
})();
</script>
<?= $this->endSection() ?>
