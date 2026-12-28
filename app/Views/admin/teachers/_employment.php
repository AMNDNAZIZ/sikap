<?php
// Standar skill minimalist-ui.
$status = $teacher['employment_status'] ?? '';
$options = ['PNS', 'PPPK', 'KKI', 'GTY/PTY', 'Honorer Sekolah'];
if ($status !== '' && !in_array($status, $options, true)) {
    $options[] = $status;
}
?>
<div class="col-md-6">
  <label class="form-label" for="employment_status">Status Kepegawaian</label>
  <select id="employment_status" name="employment_status" class="form-select">
    <option value="">- Pilih Status -</option>
    <?php foreach ($options as $option): ?>
      <option value="<?= esc($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= esc($option) ?></option>
    <?php endforeach; ?>
  </select>
</div>
<div class="col-md-6">
  <label class="form-label" for="nip">NIP (Jika Ada)</label>
  <input type="text" id="nip" name="nip" value="<?= esc($teacher['nip'] ?? '') ?>" class="form-control">
</div>
<div class="col-md-6" id="nikki-group" <?= $status === 'KKI' ? '' : 'hidden' ?>>
  <label class="form-label" for="nikki">NIKKI (Jika Ada)</label>
  <input type="text" id="nikki" name="nikki" maxlength="50" class="form-control"
         value="<?= esc($teacher['nikki'] ?? '') ?>" <?= $status === 'KKI' ? '' : 'disabled' ?>>
</div>
<script>
(() => {
  const status = document.getElementById('employment_status');
  function syncNikki() {
    const hidden = status.value !== 'KKI';
    document.getElementById('nikki-group').hidden = hidden;
    document.getElementById('nikki').disabled = hidden;
  }
  status.addEventListener('change', syncNikki);
  syncNikki();
})();
</script>
