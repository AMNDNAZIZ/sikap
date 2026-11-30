<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid px-4 pb-5">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
      <h1 class="mt-4 fw-bold"><i class="bi bi-sliders text-primary me-2"></i>Setting Tarif &amp; Generate Tagihan</h1>
      <p class="text-muted mb-0">
        <strong><?= esc($jenis['nama_jenis_bayar']) ?></strong>
        <span class="badge bg-light text-dark border ms-1"><?= esc(ucfirst($jenis['tipe'])) ?></span>
        <span class="badge bg-primary-subtle text-primary ms-1">TA <?= esc($tahun['year'] ?? '-') ?></span>
      </p>
    </div>
    <a href="<?= base_url('admin/finance/jenis-bayar?tahun_ajaran_id=' . (int) $jenis['academic_year_id']) ?>" class="btn btn-outline-secondary rounded-pill px-4">
      <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm"><i class="bi bi-check-circle-fill me-2"></i><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
  <?php endif; ?>

  <div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3">
      <form method="get" class="row g-2 align-items-end">
        <div class="col-md-4">
          <label class="form-label fw-semibold small text-muted">Pilih Kelas Aktif</label>
          <select name="kelas_id" class="form-select" onchange="this.form.submit()">
            <option value="">-- Pilih Kelas --</option>
            <?php foreach ($kelasList as $k): ?>
              <option value="<?= (int) $k['id'] ?>" <?= (int) $k['id'] === (int) $kelasFilter ? 'selected' : '' ?>>
                <?= esc($k['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </form>
    </div>
  </div>

  <?php if ($kelasFilter > 0): ?>
    <?php
      $missingCount = 0;
      foreach ($siswaList as $s) {
          if (empty($hasTagihan[(int) $s['student_id']])) {
              $missingCount++;
          }
      }
    ?>

    <?php if ($missingCount > 0): ?>
      <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-0 pt-4 px-4">
          <h5 class="fw-bold mb-0"><i class="bi bi-magic text-success me-2"></i>Generate Tagihan Massal (<?= $missingCount ?> siswa belum punya tagihan)</h5>
        </div>
        <div class="card-body p-4">
          <form action="<?= base_url('admin/finance/tagihan/generate/' . (int) $jenis['id']) ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="kelas_id" value="<?= (int) $kelasFilter ?>">
            <div class="row g-3 align-items-end mb-4">
              <div class="col-md-4">
                <label class="form-label fw-semibold">Tarif Default Kelas (Rp)</label>
                <input type="number" name="tarif" class="form-control form-control-lg fw-bold" required min="1"
                  value="<?= (int) ($jenis['tarif_default'] ?? 0) ?>">
                <small class="text-muted">Berlaku untuk seluruh siswa yang tarif khususnya dikosongkan.</small>
              </div>
              <div class="col-md-4">
                <button type="submit" class="btn btn-success btn-lg rounded-pill px-4">
                  <i class="bi bi-lightning-charge me-1"></i> Generate Tagihan Kelas
                </button>
              </div>
            </div>

            <div class="table-responsive">
              <table class="table table-sm table-bordered align-middle">
                <thead class="table-light">
                  <tr>
                    <th width="50">#</th>
                    <th width="120">NIS</th>
                    <th>Nama Siswa</th>
                    <th width="250">Tarif Khusus / Beasiswa (Opsional)</th>
                  </tr>
                </thead>
                <tbody>
                  <?php $no = 1; foreach ($siswaList as $s): ?>
                    <?php if (!empty($hasTagihan[(int) $s['student_id']])) continue; ?>
                    <tr>
                      <td><?= $no++ ?></td>
                      <td><?= esc($s['nis']) ?></td>
                      <td class="fw-semibold"><?= esc($s['name']) ?></td>
                      <td>
                        <input type="number" name="custom[<?= (int) $s['student_id'] ?>]" class="form-control form-control-sm"
                          placeholder="Ikuti tarif default" min="0">
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm rounded-4">
      <div class="card-header bg-white border-0 pt-4 px-4">
        <h5 class="fw-bold mb-0"><i class="bi bi-people me-2 text-primary"></i>Daftar Siswa &amp; Status Tagihan Kelas</h5>
      </div>
      <div class="card-body p-4">
        <?php if (empty($siswaList)): ?>
          <div class="text-center text-muted py-4">Tidak ada siswa aktif di kelas ini pada tahun ajaran <?= esc($tahun['year'] ?? '-') ?>.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle">
              <thead class="table-light">
                <tr>
                  <th width="50">#</th>
                  <th width="110">NIS</th>
                  <th>Nama Siswa</th>
                  <th>Total Tagihan</th>
                  <th>Terbayar</th>
                  <th>Status</th>
                  <th width="220" class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($siswaList as $idx => $s): ?>
                  <?php
                    $sid = (int) $s['student_id'];
                    $items = $tagihanMap[$sid] ?? [];
                    $sumTotal = array_sum(array_column($items, 'jumlah'));
                    $sumPaid  = array_sum(array_column($items, 'terbayar'));
                  ?>
                  <tr>
                    <td><?= $idx + 1 ?></td>
                    <td><?= esc($s['nis']) ?></td>
                    <td class="fw-semibold"><?= esc($s['name']) ?></td>
                    <td><?= !empty($items) ? esc(format_rupiah($sumTotal)) : '<span class="text-muted">-</span>' ?></td>
                    <td class="text-success fw-semibold"><?= !empty($items) ? esc(format_rupiah($sumPaid)) : '-' ?></td>
                    <td>
                      <?php if (empty($items)): ?>
                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Belum Digenerate</span>
                      <?php elseif ($sumPaid >= $sumTotal): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">Lunas</span>
                      <?php else: ?>
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Belum Lunas</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-end">
                      <?php if (!empty($items)): ?>
                        <button type="button" class="btn btn-sm btn-outline-primary me-1"
                          onclick='openEditTarifModal(<?= $sid ?>, <?= json_encode($s['name']) ?>, <?= json_encode($items, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                          <i class="bi bi-pencil-square"></i> Edit Tarif
                        </button>
                        <?php if ($sumPaid <= 0): ?>
                          <form action="<?= base_url('admin/finance/tagihan/delete-siswa/' . (int) $jenis['id'] . '/' . $sid) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus semua item tagihan siswa ini?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="kelas_id" value="<?= (int) $kelasFilter ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                          </form>
                        <?php endif; ?>
                      <?php else: ?>
                        <form action="<?= base_url('admin/finance/tagihan/generate-siswa/' . (int) $jenis['id'] . '/' . $sid) ?>" method="post" class="d-inline-flex gap-1">
                          <?= csrf_field() ?>
                          <input type="hidden" name="kelas_id" value="<?= (int) $kelasFilter ?>">
                          <input type="number" name="jumlah" class="form-control form-control-sm" style="width: 115px;" value="<?= (int) ($jenis['tarif_default'] ?? 0) ?>" min="1" required>
                          <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-plus-lg"></i> Buat</button>
                        </form>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

<!-- Modal Edit Tarif Individu -->
<div class="modal fade" id="modalEditTarif" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow rounded-4">
      <form action="<?= base_url('admin/finance/tagihan/update-tarif') ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="student_id" id="et_student_id">
        <input type="hidden" name="jenis_bayar_id" value="<?= (int) $jenis['id'] ?>">
        <input type="hidden" name="kelas_id" value="<?= (int) $kelasFilter ?>">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold">Edit Tarif: <span id="et_student_name" class="text-primary"></span></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body" id="et_items_container"></div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="bi bi-save me-1"></i> Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
const monthLabels = {1:'Januari',2:'Februari',3:'Maret',4:'April',5:'Mei',6:'Juni',7:'Juli',8:'Agustus',9:'September',10:'Oktober',11:'November',12:'Desember'};
function openEditTarifModal(studentId, studentName, items) {
  document.getElementById('et_student_id').value = studentId;
  document.getElementById('et_student_name').textContent = studentName;
  const container = document.getElementById('et_items_container');
  let html = '<div class="row g-2">';
  items.forEach(item => {
    const label = item.tipe === 'bulanan' ? (monthLabels[item.bulan] || ('Bulan ' + item.bulan)) : 'Tagihan Bebas / Total';
    const paid = parseFloat(item.terbayar || 0);
    const val  = parseInt(item.jumlah || 0, 10);
    const disabled = (item.tipe === 'bulanan' && paid > 0);
    html += `<div class="col-md-4">
      <label class="form-label small fw-semibold mb-1">${label} ${paid > 0 ? '<span class="text-success">(Terbayar ' + paid.toLocaleString('id-ID') + ')</span>' : ''}</label>
      <input type="number" name="nominal[${item.id}]" class="form-control form-control-sm" value="${val}" min="${Math.ceil(paid)}" ${disabled ? 'readonly' : ''}>
    </div>`;
  });
  html += '</div>';
  container.innerHTML = html;
  new bootstrap.Modal(document.getElementById('modalEditTarif')).show();
}
</script>

<?= $this->endSection() ?>
