<fieldset id="kki-fields" class="card border-0 shadow-sm mb-4" <?= isset($letter) ? '' : 'disabled' ?>>
  <div class="card-body">
    <h6 class="fw-bold">Serah Terima Pekerjaan Selama Cuti</h6>
    <p class="small text-muted">Tanggal surat digunakan sebagai tanggal serah terima.</p>
    <?php
    $unit = $school['name'] ?? '';
    $staffOptions = [];
    foreach ($teachers ?? [] as $person) {
        $name = trim((string) ($person['name'] ?? ''));
        if ($name === '' || (int) ($person['is_active'] ?? 1) !== 1) {
            continue;
        }
        $number = trim((string) ($person['nip'] ?? ''));
        $staffOptions[] = [
            'name' => $name,
            'number' => $number === '-' ? '' : $number,
            'role' => trim((string) ($person['jenis_ptk'] ?? '')),
        ];
    }
    usort($staffOptions, static fn ($a, $b) => strcasecmp($a['name'], $b['name']));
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
            <?php if (str_starts_with($key, 'nama')):
                $party = substr($key, -1);
                $savedName = (string) old($field, $kki[$field] ?? '', false);
                $nipField = 'kki_nip' . $party;
                $savedNumber = (string) old($nipField, $kki[$nipField] ?? '', false);
                $matched = false;
            ?>
              <select class="form-select" id="<?= $field ?>" name="<?= $field ?>" data-nip-target="<?= $nipField ?>" required>
                <option value="">Pilih guru atau tendik</option>
                <?php foreach ($staffOptions as $person):
                    $selected = !$matched && $person['name'] === $savedName && $person['number'] === $savedNumber;
                    $matched = $matched || $selected;
                    $description = implode(' · ', array_filter([$person['name'], $person['role'], $person['number']], 'strlen'));
                ?>
                  <option value="<?= esc($person['name']) ?>" data-nip="<?= esc($person['number']) ?>" <?= $selected ? 'selected' : '' ?>><?= esc($description) ?></option>
                <?php endforeach; ?>
                <?php if (!$matched && $savedName !== ''): ?>
                  <option selected value="<?= esc($savedName) ?>" data-nip="<?= esc($savedNumber) ?>"><?= esc($savedName) ?> (data surat)</option>
                <?php endif; ?>
              </select>
            <?php else: ?>
            <input class="form-control" type="<?= $isDate ? 'date' : 'text' ?>" required
                   id="<?= $field ?>" name="<?= $field ?>" value="<?= esc(old($field, $kki[$field] ?? $default, false)) ?>">
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </div>
</fieldset>
<script>
(() => {
  document.querySelectorAll('#kki-fields select[data-nip-target]').forEach(select => {
    select.addEventListener('change', () => {
      const number = document.getElementById(select.dataset.nipTarget);
      number.value = select.selectedOptions[0]?.dataset.nip || '';
      number.placeholder = number.value ? '' : 'Masukkan NIP/NIKKI';
    });
  });
  const start = document.getElementById('kki_mulai');
  const setMinimum = () => document.getElementById('kki_selesai').min = start.value;
  start.addEventListener('input', setMinimum);
  setMinimum();
})();
</script>
