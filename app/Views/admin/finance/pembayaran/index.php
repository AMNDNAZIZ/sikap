<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid px-4 pb-5">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
      <h1 class="mt-4 fw-bold"><i class="bi bi-wallet2 text-primary me-2"></i><?= esc($title) ?></h1>
      <p class="text-muted mb-0">Loket kasir pembayaran SPP & iuran siswa. Cari siswa via NIS atau Nama untuk melihat rincian tagihan.</p>
    </div>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm"><i class="bi bi-check-circle-fill me-2"></i><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
  <?php endif; ?>

  <?php if (!empty($isReadOnly)): ?>
    <div class="alert alert-secondary border-0 shadow-sm rounded-4 d-flex align-items-center gap-3 p-3 mb-4">
      <div class="rounded-circle bg-secondary bg-opacity-10 text-secondary p-2"><i class="bi bi-eye-fill fs-4"></i></div>
      <div>
        <h6 class="fw-bold mb-0">Mode Pantau Eksekutif (Read-Only)</h6>
        <div class="small text-muted">Akun Anda (Kepala Sekolah / Staf Yayasan) berstatus <em>Read-Only</em>. Anda dapat memantau rincian tagihan, rekapitulasi, dan mencetak bukti pembayaran siswa. Tombol mutasi transaksi dinonaktifkan.</div>
      </div>
    </div>
  <?php elseif (function_exists('finance_user_role') && finance_user_role() === 'bulanan'): ?>
    <div class="alert alert-primary border-0 shadow-sm rounded-4 d-flex align-items-center gap-3 p-3 mb-4">
      <div class="rounded-circle bg-primary bg-opacity-10 text-primary p-2"><i class="bi bi-calendar3 fs-4"></i></div>
      <div>
        <h6 class="fw-bold mb-0">Kewenangan Kasir Bulanan (SPP)</h6>
        <div class="small text-muted">Anda berwenang memproses pembayaran tagihan Bulanan. Tagihan Bebas tampil sebagai referensi informasi bagi wali murid (Read-Only).</div>
      </div>
    </div>
  <?php elseif (function_exists('finance_user_role') && finance_user_role() === 'bebas'): ?>
    <div class="alert alert-info border-0 shadow-sm rounded-4 d-flex align-items-center gap-3 p-3 mb-4">
      <div class="rounded-circle bg-info bg-opacity-10 text-info p-2"><i class="bi bi-cash-stack fs-4"></i></div>
      <div>
        <h6 class="fw-bold mb-0">Kewenangan Kasir Pembayaran Bebas</h6>
        <div class="small text-muted">Anda berwenang memproses pembayaran tagihan Bebas / Cicilan (DSP, Gedung, Seragam). Tagihan Bulanan tampil sebagai referensi (Read-Only).</div>
      </div>
    </div>
  <?php endif; ?>

  <!-- 🔍 Form Pencarian Siswa -->
  <div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
      <form method="get" action="<?= base_url('admin/finance/pembayaran') ?>" class="row g-3 align-items-end">
        <div class="col-md-8 col-lg-6">
          <label class="form-label fw-semibold">Cari Siswa (Ketik Nama / NIS)</label>
          <select name="student_id" id="select_student_id" class="form-select select2-ajax" required>
            <?php if (!empty($student)): ?>
              <option value="<?= (int) $student['id'] ?>" selected>
                <?= esc(($student['nis'] ? $student['nis'] . ' - ' : '') . $student['name'] . ($student['nama_kelas'] ? ' (' . $student['nama_kelas'] . ')' : '')) ?>
              </option>
            <?php else: ?>
              <option value="">-- Ketik Nama atau NIS Siswa --</option>
            <?php endif; ?>
          </select>
        </div>
        <div class="col-md-4 col-lg-2">
          <button type="submit" class="btn btn-primary rounded-pill w-100 px-4">
            <i class="bi bi-search me-1"></i> Tampilkan
          </button>
        </div>
      </form>
    </div>
  </div>

  <?php if (!empty($notFound)): ?>
    <div class="alert alert-warning border-0 shadow-sm rounded-4"><i class="bi bi-info-circle me-2"></i>Data siswa tidak ditemukan. Periksa kembali NIS atau nama siswa.</div>
  <?php endif; ?>

  <?php if (!empty($student) && !empty($billing)): ?>
    <?php
      $summary = $billing['summary'];
      $bulanan = $billing['bulanan'];
      $bebas   = $billing['bebas'];
      $noWa    = trim($student['no_wa'] ?? '');
      $waUrl   = $noWa ? ('https://wa.me/' . finance_format_wa_phone($noWa)) : '';
    ?>

    <!-- Profil Siswa & Ringkasan Keuangan -->
    <div class="row g-3 mb-4">
      <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100 p-4">
          <div class="d-flex align-items-center gap-3">
            <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold fs-3" style="width: 58px; height: 58px;">
              <?= strtoupper(substr($student['name'], 0, 1)) ?>
            </div>
            <div class="flex-grow-1">
              <h4 class="fw-bold mb-1"><?= esc($student['name']) ?></h4>
              <div class="d-flex flex-wrap gap-2 align-items-center">
                <span class="badge bg-light text-dark border">NIS: <?= esc($student['nis'] ?: '-') ?></span>
                <span class="badge bg-primary-subtle text-primary">Kelas: <?= esc($student['nama_kelas'] ?: '-') ?></span>
                <?php if ($noWa !== ''): ?>
                  <a href="<?= esc($waUrl) ?>" target="_blank" class="badge bg-success-subtle text-success border border-success-subtle text-decoration-none d-inline-flex align-items-center gap-1">
                    <i class="bi bi-whatsapp"></i> <?= esc($noWa) ?>
                  </a>
                <?php else: ?>
                  <span class="badge bg-secondary-subtle text-secondary border">WA: Belum Diisi</span>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100 p-4">
          <div class="row g-2 text-center align-items-center h-100">
            <div class="col-4">
              <span class="text-muted d-block small text-uppercase fw-semibold">Total Tagihan</span>
              <h4 class="fw-bold text-dark mt-1 mb-0"><?= esc(format_rupiah($summary['total'])) ?></h4>
            </div>
            <div class="col-4 border-start border-end">
              <span class="text-muted d-block small text-uppercase fw-semibold">Sudah Dibayar</span>
              <h4 class="fw-bold text-success mt-1 mb-0"><?= esc(format_rupiah($summary['dibayar'])) ?></h4>
            </div>
            <div class="col-4">
              <span class="text-muted d-block small text-uppercase fw-semibold">Sisa Tunggakan</span>
              <h4 class="fw-bold text-danger mt-1 mb-0"><?= esc(format_rupiah($summary['sisa'])) ?></h4>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Tombol Cetak & Kirim WA Bukti Bayar Harian / Tanggal -->
    <div class="d-flex justify-content-end mb-3 gap-2 flex-wrap align-items-center">
      <form action="<?= base_url('admin/finance/pembayaran/cetak-bukti') ?>" method="get" target="_blank" class="d-inline-flex gap-2 align-items-center">
        <input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>">
        <input type="date" name="tanggal" id="tglCetakBukti" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
        <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
          <i class="bi bi-printer me-1"></i> Cetak Bukti Bayar
        </button>
      </form>
      <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold" onclick="openWaBuktiModal()">
        <i class="bi bi-whatsapp me-1"></i> Kirim WA Bukti Bayar
      </button>
    </div>

    <!-- 1. Tagihan Bulanan (SPP dll) -->
    <?php if (!empty($bulanan)): ?>
      <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-0 pt-4 px-4">
          <h5 class="fw-bold mb-0 text-success"><i class="bi bi-calendar3 me-2"></i>Tagihan Bulanan (12 Bulan Ajaran)</h5>
        </div>
        <div class="card-body p-4">
          <?php foreach ($bulanan as $byr): ?>
            <div class="mb-4">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-bold mb-0"><?= esc($byr['nama']) ?> <span class="badge bg-light text-muted border ms-1"><?= esc($byr['tahun_ajaran']) ?></span></h6>
                <div class="small">
                  Total: <strong><?= esc(format_rupiah($byr['total'])) ?></strong> |
                  Dibayar: <strong class="text-success"><?= esc(format_rupiah($byr['dibayar'])) ?></strong> |
                  Sisa: <strong class="text-danger"><?= esc(format_rupiah($byr['sisa'])) ?></strong>
                </div>
              </div>

              <div class="row g-2">
                <?php foreach ($byr['items'] as $item): ?>
                  <?php $isLunas = $item['status'] === 'lunas'; ?>
                  <div class="col-6 col-md-3 col-xl-2">
                    <div class="card h-100 p-2.5 rounded-3 border <?= $isLunas ? 'border-success-subtle bg-success-subtle bg-opacity-25' : 'border-danger-subtle bg-light' ?>">
                      <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small fw-bold"><?= esc(finance_month_name((int) $item['bulan'])) ?></span>
                        <?php if ($isLunas): ?>
                          <span class="badge bg-success py-1 px-1.5" style="font-size:0.65rem;"><i class="bi bi-check-lg"></i> Lunas</span>
                        <?php else: ?>
                          <span class="badge bg-danger py-1 px-1.5" style="font-size:0.65rem;">Belum</span>
                        <?php endif; ?>
                      </div>
                      <div class="fw-bold small mb-2"><?= esc(format_rupiah($item['jumlah'])) ?></div>

                      <?php if ($isLunas): ?>
                        <div class="small text-muted" style="font-size: 0.72rem;">
                          <?= date('d/m/y', strtotime($item['tanggal_pembayaran'])) ?> • <?= esc($item['cara_bayar_detail'] ?: 'Tunai') ?>
                        </div>
                        <div class="d-flex gap-1 mt-2">
                          <a href="<?= base_url('admin/finance/pembayaran/cetak/' . (int) $item['pembayaran_id']) ?>" target="_blank" class="btn btn-xs btn-outline-secondary w-100 py-0" title="Cetak Kuitansi">
                            <i class="bi bi-printer"></i>
                          </a>
                          <?php if (!empty($canVoid)): ?>
                            <form action="<?= base_url('admin/finance/pembayaran/void/' . (int) $item['pembayaran_id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Batalkan transaksi pembayaran ini?')">
                              <?= csrf_field() ?>
                              <button type="submit" class="btn btn-xs btn-outline-danger py-0" title="Batalkan"><i class="bi bi-x-lg"></i></button>
                            </form>
                          <?php endif; ?>
                        </div>
                      <?php else: ?>
                        <?php if (!empty($canPayBulanan)): ?>
                          <button type="button" class="btn btn-sm btn-primary w-100 py-1 rounded-pill mt-auto"
                            onclick='openBayarBulananModal(<?= (int) $item['id'] ?>, <?= json_encode(finance_month_name((int) $item['bulan'])) ?>, <?= (float) $item['jumlah'] ?>)'>
                            Bayar
                          </button>
                        <?php else: ?>
                          <span class="badge bg-light text-muted border w-100 py-1.5 mt-auto small">Belum Bayar</span>
                        <?php endif; ?>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <!-- 2. Tagihan Bebas / Cicilan (Pembangunan, Seragam, dll) -->
    <?php if (!empty($bebas)): ?>
      <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-0 pt-4 px-4">
          <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-cash-stack me-2"></i>Tagihan Bebas / Cicilan</h5>
        </div>
        <div class="card-body p-4">
          <div class="table-responsive">
            <table class="table table-hover align-middle">
              <thead class="table-light">
                <tr>
                  <th>Jenis Tagihan</th>
                  <th>Total Tagihan</th>
                  <th>Terbayar</th>
                  <th>Sisa</th>
                  <th>Status</th>
                  <th width="200" class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($bebas as $byr): ?>
                  <?php $firstItem = $byr['items'][0] ?? null; ?>
                  <tr>
                    <td class="fw-semibold">
                      <?= esc($byr['nama']) ?>
                      <div class="small text-muted"><?= esc($byr['tahun_ajaran']) ?></div>
                    </td>
                    <td class="fw-bold"><?= esc(format_rupiah($byr['total'])) ?></td>
                    <td class="text-success fw-bold"><?= esc(format_rupiah($byr['dibayar'])) ?></td>
                    <td class="text-danger fw-bold"><?= esc(format_rupiah($byr['sisa'])) ?></td>
                    <td>
                      <?php if ($byr['sisa'] <= 0): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">Lunas</span>
                      <?php else: ?>
                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Belum Lunas</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-end">
                      <?php if ($byr['sisa'] > 0 && $firstItem): ?>
                        <?php if (!empty($canPayBebas)): ?>
                          <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 me-1"
                            onclick='openBayarBebasModal(<?= (int) $firstItem['id'] ?>, <?= json_encode($byr['nama']) ?>, <?= (float) $byr['sisa'] ?>)'>
                            <i class="bi bi-cash me-1"></i> Angsur
                          </button>
                        <?php else: ?>
                          <span class="badge bg-light text-muted border px-2.5 py-1.5 small">Belum Lunas</span>
                        <?php endif; ?>
                      <?php endif; ?>
                    </td>
                  </tr>

                  <!-- Riwayat Angsuran Bebas -->
                  <?php if (!empty($byr['pembayaran'])): ?>
                    <tr class="bg-light bg-opacity-50">
                      <td colspan="6" class="p-3">
                        <div class="small fw-bold text-muted mb-2">Riwayat Pembayaran <?= esc($byr['nama']) ?>:</div>
                        <div class="d-flex flex-wrap gap-2">
                          <?php foreach ($byr['pembayaran'] as $p): ?>
                            <div class="border rounded-3 p-2 bg-white small d-inline-flex align-items-center gap-2">
                              <span><strong><?= date('d/m/Y', strtotime($p['tanggal'])) ?></strong>: <?= esc(format_rupiah($p['jumlah_bayar'])) ?> (<?= esc($p['cara_bayar']) ?>)</span>
                              <a href="<?= base_url('admin/finance/pembayaran/cetak/' . (int) $p['id']) ?>" target="_blank" class="btn btn-xs btn-outline-secondary py-0" title="Cetak Kuitansi"><i class="bi bi-printer"></i></a>
                              <?php if (!empty($canVoid)): ?>
                                <form action="<?= base_url('admin/finance/pembayaran/void/' . (int) $p['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Batalkan angsuran ini?')">
                                  <?= csrf_field() ?>
                                  <button type="submit" class="btn btn-xs btn-outline-danger py-0" title="Batalkan"><i class="bi bi-x-lg"></i></button>
                                </form>
                              <?php endif; ?>
                            </div>
                          <?php endforeach; ?>
                        </div>
                      </td>
                    </tr>
                  <?php endif; ?>

                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    <?php endif; ?>

  <?php endif; ?>
</div>

<!-- Modal Bayar Bulanan -->
<div class="modal fade" id="modalBayarBulanan" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow rounded-4">
      <form action="<?= base_url('admin/finance/pembayaran/bayar') ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="tagihan_id" id="bb_tagihan_id">
        <input type="hidden" name="student_id" value="<?= !empty($student) ? (int) $student['id'] : '' ?>">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold">Bayar SPP: <span id="bb_bulan" class="text-primary"></span></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold">Tanggal Pembayaran</label>
            <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Jumlah Tagihan</label>
            <input type="text" id="bb_jumlah_show" class="form-control fw-bold fs-5 text-success" readonly>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Metode Pembayaran</label>
            <select name="cara_bayar" class="form-select" required>
              <?php foreach (finance_payment_methods() as $m): ?>
                <option value="<?= esc($m) ?>"><?= esc($m) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Keterangan (Opsional)</label>
            <input type="text" name="keterangan" class="form-control" placeholder="Catatan pembayaran">
          </div>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="bi bi-check2-circle me-1"></i> Simpan Pembayaran</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Bayar Bebas (Angsuran) -->
<div class="modal fade" id="modalBayarBebas" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow rounded-4">
      <form action="<?= base_url('admin/finance/pembayaran/bayar') ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="tagihan_id" id="bs_tagihan_id">
        <input type="hidden" name="student_id" value="<?= !empty($student) ? (int) $student['id'] : '' ?>">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold">Angsuran: <span id="bs_nama" class="text-primary"></span></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold">Tanggal Pembayaran</label>
            <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Sisa Tagihan Saat Ini</label>
            <input type="text" id="bs_sisa_show" class="form-control text-muted" readonly>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Nominal Pembayaran (Rp) <span class="text-danger">*</span></label>
            <input type="number" name="jumlah_bayar" id="bs_jumlah_bayar" class="form-control fw-bold fs-5 text-primary" required min="1000">
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Metode Pembayaran</label>
            <select name="cara_bayar" class="form-select" required>
              <?php foreach (finance_payment_methods() as $m): ?>
                <option value="<?= esc($m) ?>"><?= esc($m) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Keterangan</label>
            <input type="text" name="keterangan" class="form-control" placeholder="Contoh: Angsuran 1">
          </div>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="bi bi-check2-circle me-1"></i> Simpan Pembayaran</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  if (typeof $ !== 'undefined' && $.fn.select2) {
    $('#select_student_id').select2({
      theme: 'bootstrap-5',
      placeholder: '-- Ketik Nama atau NIS Siswa --',
      allowClear: true,
      ajax: {
        url: '<?= base_url('admin/finance/pembayaran/search-siswa') ?>',
        dataType: 'json',
        delay: 250,
        data: function (params) {
          return { q: params.term };
        },
        processResults: function (data) {
          return { results: data };
        },
        cache: true
      }
    });
  }
});

function openBayarBulananModal(tagihanId, bulanName, jumlah) {
  document.getElementById('bb_tagihan_id').value = tagihanId;
  document.getElementById('bb_bulan').textContent = bulanName;
  document.getElementById('bb_jumlah_show').value = 'Rp ' + Number(jumlah).toLocaleString('id-ID');
  new bootstrap.Modal(document.getElementById('modalBayarBulanan')).show();
}

function openBayarBebasModal(tagihanId, jenisName, sisa) {
  document.getElementById('bs_tagihan_id').value = tagihanId;
  document.getElementById('bs_nama').textContent = jenisName;
  document.getElementById('bs_sisa_show').value = 'Rp ' + Number(sisa).toLocaleString('id-ID');
  document.getElementById('bs_jumlah_bayar').value = sisa;
  document.getElementById('bs_jumlah_bayar').max = sisa;
  new bootstrap.Modal(document.getElementById('modalBayarBebas')).show();
}

<?php if (!empty($student)): ?>
function openWaBuktiModal() {
  const tglInput = document.getElementById('tglCetakBukti');
  const tanggal = tglInput ? tglInput.value : '<?= date('Y-m-d') ?>';
  document.getElementById('wa_tanggal_bukti').value = tanggal;
  
  loadWaBuktiPreview();
  new bootstrap.Modal(document.getElementById('modalWaBukti')).show();
}

function loadWaBuktiPreview() {
  const studentId = <?= (int) ($student['id'] ?? 0) ?>;
  const tanggal = document.getElementById('wa_tanggal_bukti').value;
  const phone = document.getElementById('wa_target_phone').value;
  const box = document.getElementById('waBuktiPreviewBox');
  const alertBox = document.getElementById('waBuktiAlert');
  const btnDirect = document.getElementById('btnWaDirect');

  box.textContent = 'Memuat format bukti pembayaran...';
  alertBox.classList.add('d-none');
  btnDirect.classList.add('d-none');

  const formData = new FormData();
  formData.append('student_id', studentId);
  formData.append('tanggal', tanggal);
  formData.append('target_phone', phone);
  formData.append('preview_only', '1');
  formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

  fetch('<?= base_url('admin/finance/pembayaran/kirim-wa-bukti') ?>', {
    method: 'POST',
    headers: { 'X-Requested-With': 'XMLHttpRequest' },
    body: formData
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      box.textContent = data.pesan;
      if (data.direct_url) {
        btnDirect.href = data.direct_url;
        btnDirect.classList.remove('d-none');
      }
    } else {
      box.textContent = '(Tidak ada transaksi pembayaran pada tanggal tersebut)';
      alertBox.className = 'alert alert-warning small mb-3';
      alertBox.innerHTML = '<i class="bi bi-info-circle me-1"></i> ' + data.message;
      alertBox.classList.remove('d-none');
    }
  })
  .catch(err => {
    box.textContent = 'Gagal memuat pratinjau pesan.';
  });
}

function sendWaBuktiAuto() {
  const studentId = <?= (int) ($student['id'] ?? 0) ?>;
  const tanggal = document.getElementById('wa_tanggal_bukti').value;
  const phone = document.getElementById('wa_target_phone').value.trim();
  const alertBox = document.getElementById('waBuktiAlert');
  const spinner = document.getElementById('waSendSpinner');
  const icon = document.getElementById('waSendIcon');
  const btn = document.getElementById('btnSendWaAuto');

  if (!phone) {
    alertBox.className = 'alert alert-danger small mb-3';
    alertBox.innerHTML = '<i class="bi bi-x-circle me-1"></i> Harap masukkan nomor WhatsApp tujuan.';
    alertBox.classList.remove('d-none');
    return;
  }

  spinner.classList.remove('d-none');
  icon.classList.add('d-none');
  btn.disabled = true;
  alertBox.classList.add('d-none');

  const formData = new FormData();
  formData.append('student_id', studentId);
  formData.append('tanggal', tanggal);
  formData.append('target_phone', phone);
  formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

  fetch('<?= base_url('admin/finance/pembayaran/kirim-wa-bukti') ?>', {
    method: 'POST',
    headers: { 'X-Requested-With': 'XMLHttpRequest' },
    body: formData
  })
  .then(r => r.json())
  .then(data => {
    spinner.classList.add('d-none');
    icon.classList.remove('d-none');
    btn.disabled = false;
    alertBox.classList.remove('d-none');

    if (data.success) {
      alertBox.className = 'alert alert-success small mb-3';
      alertBox.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> ' + data.message;
    } else {
      alertBox.className = 'alert alert-danger small mb-3';
      alertBox.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i> ' + data.message;
      if (data.direct_url) {
        document.getElementById('btnWaDirect').href = data.direct_url;
        document.getElementById('btnWaDirect').classList.remove('d-none');
      }
    }
  })
  .catch(err => {
    spinner.classList.add('d-none');
    icon.classList.remove('d-none');
    btn.disabled = false;
    alertBox.classList.remove('d-none');
    alertBox.className = 'alert alert-danger small mb-3';
    alertBox.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i> Terjadi kesalahan jaringan.';
  });
}
<?php endif; ?>
</script>

<?php if (!empty($student)): ?>
<!-- Modal Kirim Bukti Pembayaran via WhatsApp -->
<div class="modal fade" id="modalWaBukti" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content rounded-4 border-0 shadow">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold text-success">
          <i class="bi bi-whatsapp me-2"></i>Kirim Bukti Pembayaran Digital (WhatsApp)
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div id="waBuktiAlert" class="alert d-none" role="alert"></div>

        <div class="row g-3 mb-3">
          <div class="col-md-7">
            <label class="form-label small fw-bold">Nomor WhatsApp Tujuan</label>
            <div class="input-group">
              <span class="input-group-text bg-light"><i class="bi bi-phone"></i></span>
              <input type="text" id="wa_target_phone" class="form-control" value="<?= esc($student['no_wa'] ?? '') ?>" placeholder="Contoh: 08123456789 atau 628123456789" onchange="loadWaBuktiPreview()">
            </div>
            <small class="text-muted extra-small">Diambil otomatis dari nomor wali murid/siswa. Dapat diubah jika wali membawa nomor lain.</small>
          </div>
          <div class="col-md-5">
            <label class="form-label small fw-bold">Tanggal Pembayaran</label>
            <input type="date" id="wa_tanggal_bukti" class="form-control" value="<?= date('Y-m-d') ?>" onchange="loadWaBuktiPreview()">
            <small class="text-muted extra-small">Mengambil seluruh transaksi pada tanggal ini.</small>
          </div>
        </div>

        <div class="mb-2">
          <label class="form-label small fw-bold text-muted d-flex align-items-center">
            <i class="bi bi-chat-text me-1 text-primary"></i> Pratinjau Pesan yang Akan Dikirim:
          </label>
          <div id="waBuktiPreviewBox" class="p-3 border rounded-3 font-monospace small" style="white-space: pre-wrap; max-height: 220px; overflow-y: auto; background-color: #efeae2 !important; border-color: #d1d7db !important;"></div>
        </div>
      </div>
      <div class="modal-footer border-0 pt-0 d-flex justify-content-between flex-wrap gap-2">
        <div>
          <a href="#" id="btnWaDirect" target="_blank" class="btn btn-outline-success rounded-pill btn-sm d-none fw-semibold">
            <i class="bi bi-box-arrow-up-right me-1"></i> Buka WhatsApp Web / Direct Chat
          </a>
        </div>
        <div class="d-flex gap-2">
          <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-success rounded-pill px-4 fw-bold" id="btnSendWaAuto" onclick="sendWaBuktiAuto()">
            <span id="waSendSpinner" class="spinner-border spinner-border-sm me-1 d-none"></span>
            <i id="waSendIcon" class="bi bi-send-fill me-1"></i> Kirim Otomatis via Gateway
          </button>
        </div>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
</script>

<?= $this->endSection() ?>
