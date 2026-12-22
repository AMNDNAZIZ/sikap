<fieldset id="kki-fields" class="card border-0 shadow-sm mb-4" <?= isset($letter) ? '' : 'disabled' ?>>
  <div class="card-body">
    <h6 class="fw-bold">Serah Terima Pekerjaan Selama Cuti</h6>
    <p class="small text-muted">Tanggal surat digunakan sebagai tanggal serah terima.</p>
    <?php
    $unit = $school['name'] ?? '';
    $groups = [
        'Waktu dan tempat' => [
            'mulai' => ['Mulai cuti', ''], 'selesai' => ['Selesai cuti', ''],
            'tempat' => ['Tempat serah terima', $unit], 'kota' => ['Kota penandatanganan', $school['city'] ?? 'Jakarta'],
        ],
    ];
    foreach ([1 => 'Pihak pertama (yang menyerahkan)', 2 => 'Pihak kedua (yang menerima)'] as $i => $label) {
        $groups[$label] = [
            "nama$i" => ['Nama', ''], "nip$i" => ['NIP/NIKKI', ''],
            "jabatan$i" => ['Jabatan', ''], "unit$i" => ['Unit kerja', $unit],
        ];
    }
    foreach ($groups as $heading => $fields): ?>
      <h6 class="mt-3 fw-semibold"><?= esc($heading) ?></h6>
      <div class="row g-2">
        <?php foreach ($fields as $key => [$caption, $default]):
            $field = 'kki_' . $key;
            $isDate = in_array($key, ['mulai', 'selesai'], true);
        ?>
          <div class="col-md-6">
            <label class="form-label small mb-1" for="<?= $field ?>"><?= esc($caption) ?></label>
            <input class="form-control" type="<?= $isDate ? 'date' : 'text' ?>" required
                   id="<?= $field ?>" name="<?= $field ?>" value="<?= esc(old($field, $kki[$field] ?? $default, false)) ?>">
          </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </div>
</fieldset>
<script>
(() => {
  const start = document.getElementById('kki_mulai');
  const setMinimum = () => document.getElementById('kki_selesai').min = start.value;
  start.addEventListener('input', setMinimum);
  setMinimum();
})();
</script>
