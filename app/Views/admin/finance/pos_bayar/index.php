<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid px-4 pb-5">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
      <h1 class="mt-4 fw-bold"><i class="bi bi-collection text-primary me-2"></i><?= esc($title) ?></h1>
      <p class="text-muted mb-0">Kelola kantong/kategori pos penerimaan dan kas keuangan sekolah (misalnya SPP, Gedung, Kegiatan, Ujian).</p>
    </div>
    <button type="button" class="btn btn-primary rounded-pill px-4" onclick="openPosModal()">
      <i class="bi bi-plus-circle me-1"></i> Tambah Pos Bayar
    </button>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm"><i class="bi bi-check-circle-fill me-2"></i><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
  <?php endif; ?>

  <div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
      <div class="table-responsive">
        <table class="table table-hover align-middle" id="tablePosBayar">
          <thead class="table-light">
            <tr>
              <th width="50">#</th>
              <th>Nama Pos Bayar</th>
              <th>Keterangan</th>
              <th width="110">Status</th>
              <th width="160" class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($list)): ?>
              <tr><td colspan="5" class="text-center text-muted py-4">Belum ada Pos Bayar. Klik <strong>Tambah Pos Bayar</strong> untuk memulai.</td></tr>
            <?php else: ?>
              <?php foreach ($list as $i => $row): ?>
                <tr>
                  <td><?= $i + 1 ?></td>
                  <td class="fw-semibold"><?= esc($row['nama_pos']) ?></td>
                  <td class="text-muted"><?= esc($row['keterangan'] ?: '-') ?></td>
                  <td>
                    <?php if ((int) $row['aktif'] === 1): ?>
                      <span class="badge bg-success-subtle text-success border border-success-subtle">Aktif</span>
                    <?php else: ?>
                      <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Nonaktif</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-primary me-1"
                      onclick='editPosModal(<?= json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                      <i class="bi bi-pencil"></i> Edit
                    </button>
                    <form action="<?= base_url('admin/finance/pos-bayar/delete/' . (int) $row['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus Pos Bayar ini?')">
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

<!-- Modal Tambah / Edit Pos Bayar -->
<div class="modal fade" id="modalPosBayar" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow rounded-4">
      <form action="<?= base_url('admin/finance/pos-bayar/save') ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="pos_id">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold" id="modalPosTitle">Tambah Pos Bayar</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold">Nama Pos Bayar <span class="text-danger">*</span></label>
            <input type="text" name="nama_pos" id="pos_nama" class="form-control" required placeholder="Contoh: SPP / Uang Gedung / Kegiatan">
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Keterangan</label>
            <textarea name="keterangan" id="pos_ket" class="form-control" rows="2" placeholder="Opsional"></textarea>
          </div>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="aktif" id="pos_aktif" value="1" checked>
            <label class="form-check-label fw-semibold" for="pos_aktif">Aktif</label>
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
function openPosModal() {
  document.getElementById('modalPosTitle').textContent = 'Tambah Pos Bayar';
  document.getElementById('pos_id').value = '';
  document.getElementById('pos_nama').value = '';
  document.getElementById('pos_ket').value = '';
  document.getElementById('pos_aktif').checked = true;
  new bootstrap.Modal(document.getElementById('modalPosBayar')).show();
}
function editPosModal(row) {
  document.getElementById('modalPosTitle').textContent = 'Edit Pos Bayar';
  document.getElementById('pos_id').value = row.id || '';
  document.getElementById('pos_nama').value = row.nama_pos || '';
  document.getElementById('pos_ket').value = row.keterangan || '';
  document.getElementById('pos_aktif').checked = Number(row.aktif) === 1;
  new bootstrap.Modal(document.getElementById('modalPosBayar')).show();
}
</script>

<?= $this->endSection() ?>
