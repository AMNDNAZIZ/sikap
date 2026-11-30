<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid px-4 pb-5">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
      <h1 class="mt-4 fw-bold"><i class="bi bi-currency-exchange text-primary me-2"></i><?= esc($title) ?></h1>
      <p class="text-muted mb-0">Kelola arus kas masuk/keluar operasional per Pos Bayar dan sinkronkan hasil penerimaan loket kasir.</p>
    </div>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm"><i class="bi bi-check-circle-fill me-2"></i><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
  <?php endif; ?>

  <div class="row g-4">
    <?php if (empty($posList)): ?>
      <div class="col-12"><div class="card border-0 shadow-sm rounded-4 p-4 text-center text-muted">Belum ada Pos Bayar aktif. Tambahkan Pos Bayar terlebih dahulu di menu Setting Pos Bayar.</div></div>
    <?php else: ?>
      <?php foreach ($posList as $item): ?>
        <?php
          $pos = $item['pos'];
          $saldo = $item['saldo'];
          $unsynced = $item['unsynced'];
          $canManage = !empty($item['canManage']);
        ?>
        <div class="col-md-6 col-xl-4">
          <div class="card border-0 shadow-sm rounded-4 h-100 p-4 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start mb-3">
              <div>
                <span class="badge bg-primary-subtle text-primary mb-1">POS BAYAR</span>
                <h4 class="fw-bold mb-0 text-dark"><?= esc($pos['nama_pos']) ?></h4>
                <small class="text-muted"><?= esc($pos['keterangan'] ?: 'Tidak ada keterangan') ?></small>
              </div>
              <div class="rounded-3 bg-light p-2.5 text-primary fs-4"><i class="bi bi-safe"></i></div>
            </div>

            <div class="bg-light rounded-3 p-3 mb-3">
              <div class="d-flex justify-content-between small text-muted mb-1">
                <span>Pemasukan Total</span>
                <span class="text-success fw-bold"><?= esc(format_rupiah($item['masuk'])) ?></span>
              </div>
              <div class="d-flex justify-content-between small text-muted mb-2">
                <span>Pengeluaran Total</span>
                <span class="text-danger fw-bold"><?= esc(format_rupiah($item['keluar'])) ?></span>
              </div>
              <hr class="my-1">
              <div class="d-flex justify-content-between align-items-center pt-1">
                <span class="fw-bold">Saldo Akhir</span>
                <h5 class="fw-bold mb-0 text-primary"><?= esc(format_rupiah($saldo)) ?></h5>
              </div>
            </div>

            <!-- Bagian Sinkronisasi Otomatis dari Loket Kasir -->
            <div class="border rounded-3 p-2.5 mb-3 d-flex justify-content-between align-items-center">
              <div>
                <small class="text-muted d-block" style="font-size:0.75rem;">Pembayaran Belum Dibukukan</small>
                <strong class="<?= $unsynced > 0 ? 'text-warning' : 'text-muted' ?>"><?= esc(format_rupiah($unsynced)) ?></strong>
              </div>
              <?php if ($unsynced > 0): ?>
                <?php if ($canManage): ?>
                  <form action="<?= base_url('admin/finance/transaksi-pos/sinkron/' . (int) $pos['id']) ?>" method="post" onsubmit="return confirm('Bukukan dan sinkronkan penerimaan kas sebesar <?= esc(format_rupiah($unsynced)) ?> ke Pos ini?')">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-warning rounded-pill px-3 fw-bold">
                      <i class="bi bi-arrow-repeat me-1"></i> Sinkron
                    </button>
                  </form>
                <?php else: ?>
                  <span class="badge bg-warning-subtle text-warning">Belum Sinkron</span>
                <?php endif; ?>
              <?php else: ?>
                <span class="badge bg-success-subtle text-success"><i class="bi bi-check-circle me-1"></i> Sinkron</span>
              <?php endif; ?>
            </div>

            <div class="mt-auto d-flex gap-2">
              <a href="<?= base_url('admin/finance/transaksi-pos/detail/' . (int) $pos['id']) ?>" class="btn btn-outline-primary rounded-pill w-100">
                <i class="bi bi-journal-text me-1"></i> Buku Kas
              </a>
              <?php if ($canManage): ?>
                <button type="button" class="btn btn-danger rounded-pill px-3" onclick="openKeluarModal(<?= (int) $pos['id'] ?>, <?= json_encode($pos['nama_pos']) ?>)" title="Catat Pengeluaran Operasional">
                  <i class="bi bi-dash-circle me-1"></i> Keluar
                </button>
                <button type="button" class="btn btn-success rounded-pill px-3" onclick="openMasukModal(<?= (int) $pos['id'] ?>, <?= json_encode($pos['nama_pos']) ?>)" title="Pemasukan Kas Manual">
                  <i class="bi bi-plus-circle me-1"></i> Masuk
                </button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<!-- Modal Catat Pengeluaran -->
<div class="modal fade" id="modalKeluar" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow rounded-4">
      <form action="<?= base_url('admin/finance/transaksi-pos/keluar') ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="pos_bayar_id" id="mk_pos_id">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold text-danger"><i class="bi bi-dash-circle me-1"></i> Catat Pengeluaran: <span id="mk_pos_nama"></span></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold">Tanggal Pengeluaran <span class="text-danger">*</span></label>
            <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Nominal Pengeluaran (Rp) <span class="text-danger">*</span></label>
            <input type="number" name="jumlah" class="form-control form-control-lg fw-bold text-danger" required min="1000" placeholder="100000">
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Keperluan / Keterangan <span class="text-danger">*</span></label>
            <textarea name="keterangan" class="form-control" rows="3" required placeholder="Contoh: Pembelian ATK ujian semester / honor narasumber"></textarea>
          </div>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-danger rounded-pill px-4"><i class="bi bi-save me-1"></i> Simpan Pengeluaran</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Catat Pemasukan Manual -->
<div class="modal fade" id="modalMasuk" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow rounded-4">
      <form action="<?= base_url('admin/finance/transaksi-pos/masuk') ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="pos_bayar_id" id="mm_pos_id">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold text-success"><i class="bi bi-plus-circle me-1"></i> Pemasukan Manual: <span id="mm_pos_nama"></span></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold">Tanggal Pemasukan <span class="text-danger">*</span></label>
            <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Nominal Pemasukan (Rp) <span class="text-danger">*</span></label>
            <input type="number" name="jumlah" class="form-control form-control-lg fw-bold text-success" required min="1000" placeholder="500000">
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Keterangan Sumber Dana <span class="text-danger">*</span></label>
            <textarea name="keterangan" class="form-control" rows="3" required placeholder="Contoh: Bantuan dana yayasan / donasi alumni"></textarea>
          </div>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-success rounded-pill px-4"><i class="bi bi-save me-1"></i> Simpan Pemasukan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openKeluarModal(posId, posName) {
  document.getElementById('mk_pos_id').value = posId;
  document.getElementById('mk_pos_nama').textContent = posName;
  new bootstrap.Modal(document.getElementById('modalKeluar')).show();
}
function openMasukModal(posId, posName) {
  document.getElementById('mm_pos_id').value = posId;
  document.getElementById('mm_pos_nama').textContent = posName;
  new bootstrap.Modal(document.getElementById('modalMasuk')).show();
}
</script>

<?= $this->endSection() ?>
