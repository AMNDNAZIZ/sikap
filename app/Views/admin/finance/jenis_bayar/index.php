<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid px-4 pb-5">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
      <h1 class="mt-4 fw-bold"><i class="bi bi-receipt-cutoff text-primary me-2"></i><?= esc($title) ?></h1>
      <p class="text-muted mb-0">Atur item tagihan per Tahun Ajaran (Bulanan 12 bulan atau Bebas/Cicilan), lalu lanjutkan ke Setting Tarif per Kelas.</p>
    </div>
    <button type="button" class="btn btn-primary rounded-pill px-4" onclick="openJenisModal()">
      <i class="bi bi-plus-circle me-1"></i> Tambah Jenis Bayar
    </button>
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
          <label class="form-label fw-semibold small text-muted">Filter Tahun Ajaran</label>
          <select name="tahun_ajaran_id" class="form-select" onchange="this.form.submit()">
            <?php foreach ($tahunList as $ta): ?>
              <option value="<?= (int) $ta['id'] ?>" <?= (int) $ta['id'] === (int) $selectedYearId ? 'selected' : '' ?>>
                <?= esc($ta['year']) ?> <?= (int) $ta['is_active'] === 1 ? '(Aktif)' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </form>
    </div>
  </div>

  <div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead class="table-light">
            <tr>
              <th width="50">#</th>
              <th>Pos Bayar</th>
              <th>Nama Jenis Bayar</th>
              <th>Tipe</th>
              <th>Tarif Default</th>
              <th>Tahun Ajaran</th>
              <th width="250" class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($list)): ?>
              <tr><td colspan="7" class="text-center text-muted py-4">Belum ada Jenis Bayar untuk tahun ajaran terpilih.</td></tr>
            <?php else: ?>
              <?php foreach ($list as $i => $row): ?>
                <tr>
                  <td><?= $i + 1 ?></td>
                  <td><span class="badge bg-light text-dark border"><?= esc($row['nama_pos'] ?? '-') ?></span></td>
                  <td class="fw-semibold">
                    <?= esc($row['nama_jenis_bayar']) ?>
                    <?php if ((int) $row['wajib'] === 1): ?>
                      <span class="badge bg-info-subtle text-info ms-1">Wajib</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($row['tipe'] === 'bulanan'): ?>
                      <span class="badge bg-success-subtle text-success">Bulanan</span>
                    <?php else: ?>
                      <span class="badge bg-primary-subtle text-primary">Bebas / Cicilan</span>
                    <?php endif; ?>
                  </td>
                  <td class="fw-semibold"><?= esc(format_rupiah($row['tarif_default'])) ?></td>
                  <td><?= esc($row['tahun_ajaran'] ?? '-') ?></td>
                  <td class="text-end">
                    <a href="<?= base_url('admin/finance/tagihan/seting/' . (int) $row['id']) ?>" class="btn btn-sm btn-success me-1">
                      <i class="bi bi-sliders"></i> Setting Tarif
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-primary me-1"
                      onclick='editJenisModal(<?= json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                      <i class="bi bi-pencil"></i>
                    </button>
                    <form action="<?= base_url('admin/finance/jenis-bayar/delete/' . (int) $row['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus jenis bayar ini?')">
                      <?= csrf_field() ?>
                      <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal Tambah / Edit Jenis Bayar -->
<div class="modal fade" id="modalJenisBayar" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow rounded-4">
      <form action="<?= base_url('admin/finance/jenis-bayar/save') ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="jb_id">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold" id="modalJenisTitle">Tambah Jenis Bayar</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold">Tahun Ajaran <span class="text-danger">*</span></label>
            <select name="academic_year_id" id="jb_year" class="form-select" required>
              <?php foreach ($tahunList as $ta): ?>
                <option value="<?= (int) $ta['id'] ?>" <?= (int) $ta['id'] === (int) $selectedYearId ? 'selected' : '' ?>>
                  <?= esc($ta['year']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Pos Bayar <span class="text-danger">*</span></label>
            <select name="pos_bayar_id" id="jb_pos" class="form-select" required>
              <option value="">-- Pilih Pos Bayar --</option>
              <?php foreach ($posList as $pos): ?>
                <option value="<?= (int) $pos['id'] ?>"><?= esc($pos['nama_pos']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Nama Jenis Bayar <span class="text-danger">*</span></label>
            <input type="text" name="nama_jenis_bayar" id="jb_nama" class="form-control" required placeholder="Contoh: SPP Kelas VII / Uang Gedung">
          </div>
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold">Tipe Pembayaran <span class="text-danger">*</span></label>
              <select name="tipe" id="jb_tipe" class="form-select" required>
                <option value="bulanan">Bulanan (12 Bulan)</option>
                <option value="bebas">Bebas / Angsuran</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Tarif Default (Rp)</label>
              <input type="text" name="tarif_default" id="jb_tarif" class="form-control" value="0" placeholder="350000">
            </div>
          </div>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="wajib" id="jb_wajib" value="1" checked>
            <label class="form-check-label fw-semibold" for="jb_wajib">Tagihan Wajib</label>
          </div>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="bi bi-save me-1"></i> Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openJenisModal() {
  document.getElementById('modalJenisTitle').textContent = 'Tambah Jenis Bayar';
  document.getElementById('jb_id').value = '';
  document.getElementById('jb_year').value = '<?= (int) $selectedYearId ?>';
  document.getElementById('jb_pos').value = '';
  document.getElementById('jb_nama').value = '';
  document.getElementById('jb_tipe').value = 'bulanan';
  document.getElementById('jb_tarif').value = '0';
  document.getElementById('jb_wajib').checked = true;
  new bootstrap.Modal(document.getElementById('modalJenisBayar')).show();
}
function editJenisModal(row) {
  document.getElementById('modalJenisTitle').textContent = 'Edit Jenis Bayar';
  document.getElementById('jb_id').value = row.id || '';
  document.getElementById('jb_year').value = row.academic_year_id || '<?= (int) $selectedYearId ?>';
  document.getElementById('jb_pos').value = row.pos_bayar_id || '';
  document.getElementById('jb_nama').value = row.nama_jenis_bayar || '';
  document.getElementById('jb_tipe').value = row.tipe || 'bulanan';
  document.getElementById('jb_tarif').value = parseInt(row.tarif_default || 0, 10);
  document.getElementById('jb_wajib').checked = Number(row.wajib) === 1;
  new bootstrap.Modal(document.getElementById('modalJenisBayar')).show();
}
</script>

<?= $this->endSection() ?>
