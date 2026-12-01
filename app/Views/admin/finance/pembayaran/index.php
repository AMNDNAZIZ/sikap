<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>
<?= esc($title ?? 'Pembayaran Siswa') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<style>
  /* Responsive Styles untuk Pembayaran di PC maupun HP (mengacu aplikasi bayaran) */
  .select2-container {
    width: 100% !important;
  }
  .select2-container--bootstrap-5 .select2-selection--single,
  .select2-container--default .select2-selection--single {
    min-height: 44px !important;
    border-radius: 10px !important;
    border: 1px solid #cbd5e1 !important;
    padding: 0.45rem 0.85rem !important;
    display: flex !important;
    align-items: center !important;
  }
  .card-modern {
    border: 0;
    border-radius: 14px;
    box-shadow: 0 2px 12px rgba(15, 23, 42, 0.06);
  }
  .user-avatar-circle-pay {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: linear-gradient(135deg, #0d6efd 0%, #0284c7 100%);
    color: #fff;
    font-weight: 700;
    font-size: 1.25rem;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .table-pembayaran th,
  .table-pembayaran td {
    vertical-align: middle;
  }
  @media (max-width: 767.98px) {
    .form-control-sm,
    .form-select-sm {
      font-size: 16px !important; /* Mencegah auto-zoom di iOS/Android */
      padding: 0.45rem 0.65rem;
      min-height: 40px;
    }
    .btn-sm {
      font-size: 0.84rem;
      padding: 0.42rem 0.72rem;
      min-height: 38px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }
    h4.page-pay-title {
      font-size: 1.2rem;
      margin-bottom: 0.65rem;
    }
    .card {
      border-radius: 14px;
    }
    .table-pembayaran th,
    .table-pembayaran td {
      white-space: nowrap;
      font-size: 0.84rem;
      padding: 0.58rem 0.65rem !important;
    }
    .table-pembayaran input[type="date"].form-control-sm {
      min-width: 140px;
    }
    .table-pembayaran select.form-select-sm {
      min-width: 105px;
    }
    .summary-metric-val {
      font-size: 0.86rem !important;
    }
  }
</style>

<div class="container-fluid px-2 px-md-4 pb-5 pt-2">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <h4 class="fw-bold mb-0 page-pay-title">
      <i class="bi bi-wallet2 text-primary me-2"></i><?= esc($title ?? 'Pembayaran Siswa') ?>
    </h4>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm"><i class="bi bi-check-circle-fill me-2"></i><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
  <?php endif; ?>

  <?php if (!empty($isReadOnly)): ?>
    <div class="alert alert-secondary border-0 shadow-sm rounded-3 d-flex align-items-center gap-2 p-2 px-3 mb-3 small">
      <i class="bi bi-eye-fill fs-5 text-secondary"></i>
      <div>
        <strong>Mode Pantau (Read-Only):</strong> Anda dapat memantau rincian tagihan &amp; mencetak bukti pembayaran. Tombol pembayaran dinonaktifkan.
      </div>
    </div>
  <?php elseif (function_exists('finance_user_role') && finance_user_role() === 'bulanan'): ?>
    <div class="alert alert-primary border-0 shadow-sm rounded-3 d-flex align-items-center gap-2 p-2 px-3 mb-3 small">
      <i class="bi bi-calendar3 fs-5 text-primary"></i>
      <div>
        <strong>Kasir Bulanan (SPP):</strong> Anda berwenang memproses pembayaran tagihan Bulanan. Tagihan Bebas tampil sebagai informasi.
      </div>
    </div>
  <?php elseif (function_exists('finance_user_role') && finance_user_role() === 'bebas'): ?>
    <div class="alert alert-info border-0 shadow-sm rounded-3 d-flex align-items-center gap-2 p-2 px-3 mb-3 small">
      <i class="bi bi-cash-stack fs-5 text-info"></i>
      <div>
        <strong>Kasir Tagihan Bebas:</strong> Anda berwenang memproses pembayaran tagihan Bebas/Cicilan. Tagihan Bulanan tampil sebagai informasi.
      </div>
    </div>
  <?php endif; ?>

  <!-- Pencarian Siswa -->
  <form method="get" action="<?= base_url('admin/finance/pembayaran') ?>" class="mb-4">
    <div class="row g-2 align-items-end">
      <div class="col-12 col-md-6">
        <label for="select_student_id" class="form-label fw-semibold small mb-1">Cari Siswa</label>
        <select name="student_id" id="select_student_id" class="form-select" required>
          <?php if (!empty($student)): ?>
            <option value="<?= (int) $student['id'] ?>" selected>
              <?= esc(($student['nis'] ? $student['nis'] . ' - ' : '') . $student['name']) ?>
            </option>
          <?php endif ?>
        </select>
      </div>
      <div class="col-12 col-md-2">
        <button type="submit" class="btn btn-primary w-100" style="min-height: 44px;">
          <i class="bi bi-search me-1"></i> Tampilkan
        </button>
      </div>
    </div>
  </form>

  <?php if (!empty($notFound)): ?>
    <div class="alert alert-warning border-0 shadow-sm">Siswa tidak ditemukan. Periksa kembali NIS atau nama siswa.</div>
  <?php endif; ?>

  <?php if (!empty($student) && !empty($billing)): ?>
    <?php
      $summary = $billing['summary'];
      $bulanan = $billing['bulanan'];
      $bebas   = $billing['bebas'];
      $noWa    = trim((string) ($student['no_wa'] ?? ''));
      $hasWa   = ($noWa !== '');
      $waUrl   = $hasWa ? ('https://wa.me/' . finance_format_wa_phone($noWa)) : '';
      $sisaTotal = max(0, (float) $summary['total'] - (float) $summary['dibayar']);
      $roleIdUser = (int) (session('user')['role_id'] ?? 0);
    ?>

    <!-- Profil Siswa & Ringkasan Keuangan -->
    <div class="row g-2 g-md-3 mb-3">
      <!-- Data Siswa (Kiri) -->
      <div class="col-12 col-md-6">
        <div class="card card-modern h-100 p-3">
          <div class="d-flex align-items-center gap-3">
            <div class="user-avatar-circle-pay">
              <?= strtoupper(substr($student['name'], 0, 1)) ?>
            </div>
            <div class="flex-grow-1 min-w-0">
              <h5 class="fw-bold mb-1 text-dark text-truncate"><?= esc($student['name']) ?></h5>
              <div class="d-flex flex-wrap gap-1 gap-md-2 align-items-center">
                <span class="badge bg-light text-dark border">NIS: <?= esc($student['nis'] ?: '-') ?></span>
                <span class="badge bg-primary-subtle text-primary">Kelas: <?= esc($student['nama_kelas'] ?: ucfirst((string) ($student['status_kelas'] ?? '-'))) ?></span>
                <?php if ($hasWa): ?>
                  <a href="<?= esc($waUrl) ?>" target="_blank" rel="noopener noreferrer" class="badge bg-success-subtle text-success border border-success-subtle text-decoration-none d-inline-flex align-items-center gap-1" title="Nomor WhatsApp aktif (Klik untuk kirim pesan/chat)">
                    <i class="bi bi-whatsapp"></i> <?= esc($noWa) ?>
                  </a>
                  <span class="badge bg-success text-white d-inline-flex align-items-center gap-1" title="Notifikasi WA otomatis aktif saat pembayaran. Tidak wajib cetak fisik kecuali diminta.">
                    <i class="bi bi-check2-circle"></i> Cukup Notif WA
                  </span>
                <?php else: ?>
                  <span class="badge bg-danger-subtle text-danger border border-danger-subtle d-inline-flex align-items-center gap-1" title="Nomor WhatsApp belum terdaftar">
                    <i class="bi bi-whatsapp"></i> WA: Belum Diisi
                  </span>
                  <span class="badge bg-danger text-white d-inline-flex align-items-center gap-1" title="Sistem tidak dapat mengirim notifikasi WA otomatis. Petugas harus mencetak/mengirimkan bukti bayar manual.">
                    <i class="bi bi-printer"></i> Harus Kirim Bukti
                  </span>
                  <?php if (in_array($roleIdUser, [1, 2, 7], true)): ?>
                    <a href="<?= base_url('admin/students/edit/' . (int) $student['id']) ?>" target="_blank" class="badge bg-light text-primary border text-decoration-none d-inline-flex align-items-center gap-1" title="Edit Siswa untuk melengkapi nomor WA">
                      <i class="bi bi-pencil-square"></i> Isi WA
                    </a>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Ringkasan Keuangan (Kanan) -->
      <div class="col-12 col-md-6" id="ringkasanKeuanganBox">
        <div class="card card-modern h-100 p-3">
          <div class="row g-2 text-center align-items-center h-100">
            <div class="col-4">
              <span class="text-muted d-block fw-semibold" style="font-size: 0.7rem;">TOTAL TAGIHAN</span>
              <span class="fw-bold text-dark d-block mt-1 summary-metric-val" style="font-size: 0.95rem;">
                <?= esc(format_rupiah($summary['total'])) ?>
              </span>
            </div>
            <div class="col-4 border-start border-end">
              <span class="text-muted d-block fw-semibold" style="font-size: 0.7rem;">DIBAYAR</span>
              <span class="fw-bold text-success d-block mt-1 summary-metric-val" style="font-size: 0.95rem;">
                <?= esc(format_rupiah($summary['dibayar'])) ?>
              </span>
            </div>
            <div class="col-4">
              <span class="text-muted d-block fw-semibold" style="font-size: 0.7rem;">SISA</span>
              <span class="fw-bold <?= $sisaTotal > 0 ? 'text-danger' : 'text-success' ?> d-block mt-1 summary-metric-val" style="font-size: 0.95rem;">
                <?= esc(format_rupiah($sisaTotal)) ?>
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Baris Cetak Bukti & Kirim WA Per Tanggal -->
    <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-4">
      <form method="get" action="<?= base_url('admin/finance/pembayaran/cetak-bukti') ?>" target="_blank"
        class="d-flex align-items-center gap-2 flex-wrap">
        <input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>">
        <div class="input-group input-group-sm" style="max-width: 190px;">
          <input type="date" name="tanggal" id="tglCetakBukti" value="<?= date('Y-m-d') ?>" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">
          <i class="bi bi-printer me-1"></i> Cetak Bukti Per Tanggal
        </button>
      </form>

      <button type="button" class="btn btn-success btn-sm fw-semibold" onclick="openWaBuktiModal()">
        <i class="bi bi-whatsapp me-1"></i> Kirim WA Bukti Bayar
      </button>
    </div>

    <!-- 1. Tagihan Bulanan -->
    <?php if (!empty($bulanan)): ?>
      <div class="card card-modern mb-4" id="cardTagihanBulanan">
        <div class="card-header bg-success text-white fw-semibold">
          <i class="bi bi-calendar3 me-1"></i> Tagihan Bulanan
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-bordered table-pembayaran m-0">
              <thead class="table-light">
                <tr>
                  <th>No</th>
                  <th>Jenis Bayaran</th>
                  <th>Kelas</th>
                  <th>Tagihan</th>
                  <th>Dibayar</th>
                  <th>Tunggakan</th>
                  <th>Status</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($bulanan as $i => $b): ?>
                  <?php $cls = ($b['total'] == $b['dibayar']) ? 'text-success' : 'text-danger'; ?>
                  <tr data-ringkasan="bulanan-<?= (int) $b['id'] ?>">
                    <td class="<?= $cls ?>"><?= $i + 1 ?></td>
                    <td class="<?= $cls ?> fw-semibold"><?= esc($b['nama']) ?></td>
                    <td class="<?= $cls ?>"><?= esc($b['kelas_tagihan'] ?? '-') ?></td>
                    <td class="<?= $cls ?>"><?= esc(format_rupiah($b['total'])) ?></td>
                    <td class="<?= $cls ?>"><?= esc(format_rupiah($b['dibayar'])) ?></td>
                    <td class="<?= $cls ?>"><?= esc(format_rupiah(max(0, $b['total'] - $b['dibayar']))) ?></td>
                    <td>
                      <?php if ($b['dibayar'] == 0 && $b['total'] > 0): ?>
                        <span class="badge bg-danger">Belum Bayar</span>
                      <?php elseif ($b['total'] > $b['dibayar']): ?>
                        <span class="badge bg-warning text-dark">Kurang Bayar</span>
                      <?php else: ?>
                        <span class="badge bg-success">Lunas</span>
                      <?php endif ?>
                    </td>
                    <td>
                      <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse"
                        data-bs-target="#detail_bulanan_<?= (int) $b['id'] ?>">
                        Rincian
                      </button>
                    </td>
                  </tr>

                  <tr class="collapse" id="detail_bulanan_<?= (int) $b['id'] ?>">
                    <td colspan="8" class="p-0">
                      <form class="form-cetak-bulanan border-bottom p-2 bg-light d-flex align-items-center gap-2" method="post"
                        action="<?= base_url('admin/finance/pembayaran/cetak-banyak') ?>" target="_blank">
                        <?= csrf_field() ?>
                        <input type="hidden" name="pembayaran_ids" class="input-pembayaran-ids">
                        <button type="submit" class="btn btn-sm btn-secondary btn-cetak-banyak">
                          🖨 Cetak Banyak
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary btn-pilih-semua-lunas">
                          Pilih Semua Lunas
                        </button>
                      </form>

                      <div class="table-responsive">
                        <table class="table table-sm table-bordered table-striped table-pembayaran mb-0">
                          <thead class="table-light">
                            <tr>
                              <th>Pilih</th>
                              <th colspan="2">Bulan</th>
                              <th>Jumlah</th>
                              <th>Status</th>
                              <th>Tanggal</th>
                              <th>Cara Bayar</th>
                              <th>Aksi</th>
                            </tr>
                          </thead>
                          <tbody>
                            <?php $no = 1; ?>
                            <?php foreach ($b['items'] as $item): ?>
                              <?php
                                $isZero  = ((float) $item['jumlah'] == 0);
                                $isLunas = ($item['status'] === 'lunas');
                                if ($isZero) {
                                    $c = '';
                                } elseif ($isLunas) {
                                    $c = 'text-success';
                                } else {
                                    $c = 'text-danger';
                                }
                              ?>
                              <tr data-id="<?= (int) $item['id'] ?>" data-student="<?= (int) $student['id'] ?>" data-jenis="<?= (int) $b['id'] ?>">
                                <td class="col-check <?= $c ?> text-center">
                                  <?php if ($isLunas && !empty($item['pembayaran_id'])): ?>
                                    <input type="checkbox" class="form-check-input check-cetak-bulanan" value="<?= (int) $item['pembayaran_id'] ?>">
                                  <?php endif ?>
                                </td>
                                <td class="<?= $c ?> text-end"><?= $no++ ?></td>
                                <td class="<?= $c ?> fw-semibold"><?= esc(finance_month_name((int) $item['bulan'])) ?></td>
                                <td class="<?= $c ?>"><?= esc(format_rupiah($item['jumlah'])) ?></td>
                                <td class="status">
                                  <?php if ($isZero): ?>
                                    <span class="badge bg-secondary">Tidak Berlaku</span>
                                  <?php elseif ($isLunas): ?>
                                    <span class="badge bg-success">Lunas</span>
                                  <?php else: ?>
                                    <span class="badge bg-danger">Belum</span>
                                  <?php endif ?>
                                </td>
                                <td class="tanggal <?= $c ?>">
                                  <?php if ($isLunas && !empty($item['tanggal_pembayaran'])): ?>
                                    <?= date('d-m-Y', strtotime($item['tanggal_pembayaran'])) ?>
                                  <?php elseif ($isLunas): ?>
                                    <span class="text-muted">-</span>
                                  <?php elseif ($isZero): ?>
                                    <span class="text-muted">-</span>
                                  <?php elseif (!empty($isReadOnly) || empty($canPayBulanan)): ?>
                                    <span class="text-muted small">Hanya Lihat</span>
                                  <?php else: ?>
                                    <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                                  <?php endif ?>
                                </td>
                                <td class="cara <?= $c ?>">
                                  <?php if ($isLunas): ?>
                                    <?= esc(ucfirst((string) ($item['cara_bayar_detail'] ?: 'Tunai'))) ?>
                                  <?php elseif ($isZero || !empty($isReadOnly) || empty($canPayBulanan)): ?>
                                    <span class="text-muted small">-</span>
                                  <?php else: ?>
                                    <select name="cara_bayar" class="form-select form-select-sm">
                                      <?php foreach (finance_payment_methods() as $m): ?>
                                        <option value="<?= esc($m) ?>"><?= esc($m) ?></option>
                                      <?php endforeach; ?>
                                    </select>
                                  <?php endif ?>
                                </td>
                                <td class="aksi">
                                  <?php if ($isZero): ?>
                                    <span class="text-muted small">Tidak ditagih</span>
                                  <?php elseif ($isLunas && !empty($item['pembayaran_id'])): ?>
                                    <div class="d-inline-flex gap-1">
                                      <a href="<?= base_url('admin/finance/pembayaran/cetak/' . (int) $item['pembayaran_id']) ?>"
                                        target="_blank" class="btn btn-sm btn-info text-white">Cetak</a>
                                      <?php if (!empty($canVoid)): ?>
                                        <button type="button" class="btn btn-sm btn-danger btn-hapus-bulanan"
                                          data-id="<?= (int) $item['pembayaran_id'] ?>">Hapus</button>
                                      <?php endif; ?>
                                    </div>
                                  <?php elseif (!empty($isReadOnly) || empty($canPayBulanan)): ?>
                                    <span class="badge bg-secondary">Terkunci</span>
                                  <?php else: ?>
                                    <form class="form-bayar-bulanan d-flex gap-1 align-items-center mb-0">
                                      <?= csrf_field() ?>
                                      <input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>">
                                      <input type="hidden" name="jenis_bayar_id" value="<?= (int) $b['id'] ?>">
                                      <button type="submit" class="btn btn-sm btn-success">Bayar</button>
                                    </form>
                                  <?php endif ?>
                                </td>
                              </tr>
                            <?php endforeach ?>
                          </tbody>
                        </table>
                      </div>
                    </td>
                  </tr>
                <?php endforeach ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    <?php endif ?>

    <!-- 2. Tagihan Bebas -->
    <?php if (!empty($bebas)): ?>
      <div class="card card-modern mb-4" id="cardTagihanBebas">
        <div class="card-header bg-warning text-dark fw-semibold">
          <i class="bi bi-cash-stack me-1"></i> Tagihan Bebas
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-bordered table-pembayaran m-0">
              <thead class="table-light">
                <tr>
                  <th>No</th>
                  <th>Jenis Bayaran</th>
                  <th>Kelas</th>
                  <th>Tagihan</th>
                  <th>Dibayar</th>
                  <th>Tunggakan</th>
                  <th>Status</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($bebas as $i => $b): ?>
                  <?php
                    $isBebasLunas = ($b['sisa'] <= 0);
                    $bb = $isBebasLunas ? 'text-success' : 'text-danger';
                    $firstItem = $b['items'][0] ?? null;
                    $riwayatBebas = $b['pembayaran'] ?? [];
                  ?>
                  <tr data-ringkasan="bebas-<?= (int) $b['id'] ?>">
                    <td class="<?= $bb ?>"><?= $i + 1 ?></td>
                    <td class="<?= $bb ?> fw-semibold"><?= esc($b['nama']) ?></td>
                    <td class="<?= $bb ?>"><?= esc($b['kelas_tagihan'] ?? '-') ?></td>
                    <td class="<?= $bb ?>"><?= esc(format_rupiah($b['total'])) ?></td>
                    <td class="<?= $bb ?>"><?= esc(format_rupiah($b['dibayar'])) ?></td>
                    <td class="<?= $bb ?>"><?= esc(format_rupiah($b['sisa'])) ?></td>
                    <td>
                      <?php if ($b['dibayar'] == 0 && $b['total'] > 0): ?>
                        <span class="badge bg-danger">Belum Bayar</span>
                      <?php elseif ($b['sisa'] > 0): ?>
                        <span class="badge bg-warning text-dark">Kurang Bayar</span>
                      <?php else: ?>
                        <span class="badge bg-success">Lunas</span>
                      <?php endif ?>
                    </td>
                    <td>
                      <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse"
                        data-bs-target="#detail_bebas_<?= (int) $b['id'] ?>">
                        Rincian
                      </button>
                    </td>
                  </tr>

                  <tr class="collapse border-top border-2" id="detail_bebas_<?= (int) $b['id'] ?>">
                    <td colspan="8" class="p-3 bg-light">
                      <?php if (empty($isReadOnly) && !empty($canPayBebas) && $b['sisa'] > 0 && $firstItem): ?>
                        <form class="form-bayar-bebas row g-2 align-items-end mb-3" id="form_bebas_<?= (int) $b['id'] ?>"
                          method="post" action="<?= base_url('admin/finance/pembayaran/bayar') ?>">
                          <?= csrf_field() ?>
                          <input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>">
                          <input type="hidden" name="tagihan_id" value="<?= (int) $firstItem['id'] ?>">
                          <input type="hidden" name="jenis_bayar_id" value="<?= (int) $b['id'] ?>">

                          <div class="col-12 col-md-2">
                            <label class="form-label small text-muted mb-1 d-md-none">Tanggal</label>
                            <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                          </div>
                          <div class="col-12 col-md-3">
                            <label class="form-label small text-muted mb-1 d-md-none">Nominal Bayar (Sisa: <?= esc(format_rupiah($b['sisa'])) ?>)</label>
                            <input type="text" name="jumlah_bayar" class="form-control form-control-sm input-angka"
                              placeholder="Jumlah (Sisa <?= number_format($b['sisa'], 0, ',', '.') ?>)" required>
                          </div>
                          <div class="col-12 col-md-2">
                            <label class="form-label small text-muted mb-1 d-md-none">Cara Bayar</label>
                            <select name="cara_bayar" class="form-select form-select-sm" required>
                              <?php foreach (finance_payment_methods() as $m): ?>
                                <option value="<?= esc($m) ?>"><?= esc($m) ?></option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                          <div class="col-12 col-md-2">
                            <label class="form-label small text-muted mb-1 d-md-none">Angsuran ke-</label>
                            <input type="number" name="angsuran_ke" class="form-control form-control-sm" min="1"
                              value="<?= count($riwayatBebas) + 1 ?>" placeholder="Angsuran ke" required>
                          </div>
                          <div class="col-12 col-md-3">
                            <button type="submit" class="btn btn-sm btn-success w-100">Bayar</button>
                          </div>
                        </form>
                      <?php endif; ?>

                      <div class="table-responsive">
                        <table class="table table-sm table-bordered table-striped table-hover table-pembayaran mb-0 bg-white">
                          <thead class="table-light text-center">
                            <tr>
                              <th>#</th>
                              <th>Tanggal</th>
                              <th>Jumlah</th>
                              <th>Cara</th>
                              <th>Keterangan</th>
                              <th>Aksi</th>
                            </tr>
                          </thead>
                          <tbody id="riwayat_bebas_<?= (int) $b['id'] ?>">
                            <?php if (empty($riwayatBebas)): ?>
                              <tr>
                                <td colspan="6" class="text-center text-muted">Belum ada pembayaran</td>
                              </tr>
                            <?php else: ?>
                              <?php foreach ($riwayatBebas as $j => $p): ?>
                                <tr>
                                  <td class="text-center"><?= $j + 1 ?></td>
                                  <td><?= date('d-m-Y', strtotime($p['tanggal'])) ?></td>
                                  <td class="fw-semibold"><?= esc(format_rupiah($p['jumlah_bayar'])) ?></td>
                                  <td><?= esc(ucfirst((string) $p['cara_bayar'])) ?></td>
                                  <td><?= esc($p['keterangan'] ?: '-') ?></td>
                                  <td>
                                    <div class="d-inline-flex gap-1">
                                      <a href="<?= base_url('admin/finance/pembayaran/cetak/' . (int) $p['id']) ?>" target="_blank"
                                        class="btn btn-sm btn-info text-white">Cetak</a>
                                      <?php if (!empty($canVoid)): ?>
                                        <form method="post" action="<?= base_url('admin/finance/pembayaran/void/' . (int) $p['id']) ?>"
                                          class="form-hapus-bebas d-inline mb-0" data-id="<?= (int) $p['id'] ?>"
                                          data-jenis="<?= (int) $b['id'] ?>">
                                          <?= csrf_field() ?>
                                          <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
                                      <?php endif; ?>
                                    </div>
                                  </td>
                                </tr>
                              <?php endforeach ?>
                            <?php endif ?>
                          </tbody>
                        </table>
                      </div>

                    </td>
                  </tr>
                <?php endforeach ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    <?php endif ?>

    <?php if (empty($bulanan) && empty($bebas)): ?>
      <div class="alert alert-info border-0 shadow-sm">
        <i class="bi bi-info-circle me-1"></i> Siswa ini belum memiliki daftar tagihan aktif.
      </div>
    <?php endif; ?>

  <?php endif; ?>
</div>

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
            <small class="text-muted">Diambil otomatis dari nomor wali murid/siswa. Dapat diubah jika wali membawa nomor lain.</small>
          </div>
          <div class="col-md-5">
            <label class="form-label small fw-bold">Tanggal Pembayaran</label>
            <input type="date" id="wa_tanggal_bukti" class="form-control" value="<?= date('Y-m-d') ?>" onchange="loadWaBuktiPreview()">
            <small class="text-muted">Mengambil seluruh transaksi pada tanggal ini.</small>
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

<script>
const FINANCE_BASE_URL = '<?= rtrim(base_url('admin/finance/pembayaran'), '/') ?>';
const CSRF_NAME = '<?= csrf_token() ?>';
let CSRF_HASH = '<?= csrf_hash() ?>';
const CURRENT_STUDENT_ID = <?= !empty($student) ? (int) $student['id'] : 0 ?>;

function updateCSRF(res) {
  if (res && res.csrf_hash) {
    CSRF_HASH = res.csrf_hash;
    $(`input[name="${CSRF_NAME}"]`).val(res.csrf_hash);
  }
}

function showPayAlert(type, title, text) {
  if (typeof Swal !== 'undefined') {
    Swal.fire({
      icon: type,
      title: title,
      text: text,
      timer: type === 'success' ? 1800 : undefined,
      showConfirmButton: type !== 'success'
    });
  } else {
    alert((title ? title + ': ' : '') + text);
  }
}

function confirmPayAction(message, onConfirm) {
  if (typeof Swal !== 'undefined') {
    Swal.fire({
      title: 'Konfirmasi',
      text: message,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#dc3545',
      cancelButtonColor: '#6c757d',
      confirmButtonText: 'Ya, Hapus!',
      cancelButtonText: 'Batal'
    }).then((result) => {
      if (result.isConfirmed) onConfirm();
    });
  } else if (confirm(message)) {
    onConfirm();
  }
}

function formatRupiahJS(n) {
  const num = parseInt(n, 10);
  return isNaN(num) ? 'Rp 0' : 'Rp ' + num.toLocaleString('id-ID');
}

function refreshBillingSections() {
  if (!CURRENT_STUDENT_ID) return;
  const openedCollapse = $('.collapse.show').map(function () {
    return this.id;
  }).get();

  $.get(FINANCE_BASE_URL + '?student_id=' + CURRENT_STUDENT_ID, function (html) {
    const doc = $('<div>').html(html);

    const newHash = doc.find(`input[name="${CSRF_NAME}"]`).first().val()
      || (doc.html().match(/CSRF_HASH\s*=\s*'([^']+)'/)?.[1]);
    if (newHash) updateCSRF({ csrf_hash: newHash });

    if (doc.find('#ringkasanKeuanganBox').length) {
      $('#ringkasanKeuanganBox').replaceWith(doc.find('#ringkasanKeuanganBox'));
    }
    if (doc.find('#cardTagihanBulanan').length) {
      $('#cardTagihanBulanan').replaceWith(doc.find('#cardTagihanBulanan'));
    }
    if (doc.find('#cardTagihanBebas').length) {
      $('#cardTagihanBebas').replaceWith(doc.find('#cardTagihanBebas'));
    }

    openedCollapse.forEach(function (id) {
      const el = document.getElementById(id);
      if (el) {
        $(el).addClass('show');
        if (typeof bootstrap !== 'undefined' && bootstrap.Collapse) {
          bootstrap.Collapse.getOrCreateInstance(el, { toggle: false }).show();
        }
      }
    });
  });
}

document.addEventListener('DOMContentLoaded', function () {
  if (typeof $ !== 'undefined' && $.fn.select2) {
    $('#select_student_id').select2({
      theme: 'bootstrap-5',
      placeholder: 'Ketik nama atau NIS siswa',
      allowClear: true,
      minimumInputLength: 2,
      width: '100%',
      ajax: {
        url: FINANCE_BASE_URL + '/search-siswa',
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

// Format angka ribuan otomatis (.input-angka)
$(document).on('input', '.input-angka', function () {
  const raw = this.value.replace(/\D/g, '');
  this.dataset.raw = raw;
  this.value = raw ? Number(raw).toLocaleString('id-ID') : '';
});

// Bayar Bulanan via AJAX inline (identik dengan bayaran)
$(document).on('submit', '.form-bayar-bulanan', function (e) {
  e.preventDefault();
  const form = $(this);
  const row = form.closest('tr');
  const btn = form.find('button[type="submit"]');
  if (btn.prop('disabled')) return;

  const tagihanId = row.data('id');
  const tanggal = row.find('input[name="tanggal"]').val();
  const caraBayar = row.find('select[name="cara_bayar"]').val();

  if (!tanggal) return showPayAlert('warning', 'Peringatan', 'Tanggal wajib diisi.');
  if (!caraBayar) return showPayAlert('warning', 'Peringatan', 'Pilih cara bayar.');

  btn.prop('disabled', true).text('...');

  const payload = {
    student_id: form.find('input[name="student_id"]').val(),
    tagihan_id: tagihanId,
    jenis_bayar_id: form.find('input[name="jenis_bayar_id"]').val(),
    tanggal: tanggal,
    cara_bayar: caraBayar,
    [CSRF_NAME]: CSRF_HASH
  };

  $.ajax({
    url: FINANCE_BASE_URL + '/bayar',
    type: 'POST',
    data: payload,
    dataType: 'json',
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
  }).done(function (res) {
    updateCSRF(res);
    if (!res || (!res.success && res.status !== 'ok')) {
      btn.prop('disabled', false).text('Bayar');
      return showPayAlert('error', 'Gagal', (res && res.message) || 'Terjadi kesalahan.');
    }
    refreshBillingSections();
    showPayAlert('success', 'Berhasil', res.message || 'Pembayaran berhasil disimpan.');
  }).fail(function (jqXHR) {
    const res = jqXHR.responseJSON;
    updateCSRF(res);
    btn.prop('disabled', false).text('Bayar');
    showPayAlert('error', 'Gagal', (res && res.message) || 'Gagal menyimpan pembayaran.');
  });
});

// Hapus/Void Pembayaran Bulanan via AJAX
$(document).on('click', '.btn-hapus-bulanan', function (e) {
  e.preventDefault();
  e.stopImmediatePropagation();

  const btn = $(this);
  if (btn.prop('disabled') || btn.data('running')) return;
  const pembayaranId = btn.data('id');
  if (!pembayaranId) return showPayAlert('error', 'Error', 'ID pembayaran tidak valid.');

  confirmPayAction('Yakin batalkan / hapus pembayaran ini?', function () {
    btn.prop('disabled', true).data('running', true);
    $.ajax({
      url: FINANCE_BASE_URL + '/void/' + pembayaranId,
      type: 'POST',
      data: { [CSRF_NAME]: CSRF_HASH },
      dataType: 'json',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).done(function (res) {
      updateCSRF(res);
      if (res && (res.success || res.status === 'ok')) {
        refreshBillingSections();
        showPayAlert('success', 'Berhasil', res.message || 'Pembayaran berhasil dibatalkan.');
      } else {
        showPayAlert('error', 'Gagal', (res && res.message) || 'Gagal membatalkan pembayaran.');
      }
    }).fail(function (jqXHR) {
      const res = jqXHR.responseJSON;
      updateCSRF(res);
      showPayAlert('error', 'Gagal', (res && res.message) || 'Gagal membatalkan pembayaran.');
    }).always(function () {
      btn.prop('disabled', false).data('running', false);
    });
  });
});

// Bayar Bebas (Cicilan) via AJAX inline
$(document).on('submit', '.form-bayar-bebas', function (e) {
  e.preventDefault();
  const form = $(this);
  const btn = form.find('button[type="submit"]');
  if (btn.prop('disabled')) return;

  const tanggal = form.find('input[name="tanggal"]').val();
  const rawInput = form.find('input[name="jumlah_bayar"]');
  const jumlahRaw = rawInput.data('raw') || rawInput.val().replace(/\D/g, '');
  const jumlah = parseInt(jumlahRaw || '0', 10);
  const caraBayar = form.find('select[name="cara_bayar"]').val();
  const angsuranKe = form.find('input[name="angsuran_ke"]').val();

  if (!tanggal) return showPayAlert('warning', 'Peringatan', 'Tanggal wajib diisi.');
  if (!jumlah || jumlah <= 0) return showPayAlert('warning', 'Peringatan', 'Jumlah bayar harus lebih dari 0.');
  if (!angsuranKe) return showPayAlert('warning', 'Peringatan', 'Angsuran ke- wajib diisi.');

  btn.prop('disabled', true).text('Menyimpan...');

  const payload = {
    student_id: form.find('input[name="student_id"]').val(),
    tagihan_id: form.find('input[name="tagihan_id"]').val(),
    jenis_bayar_id: form.find('input[name="jenis_bayar_id"]').val(),
    tanggal: tanggal,
    jumlah_bayar: jumlah,
    cara_bayar: caraBayar,
    angsuran_ke: angsuranKe,
    keterangan: 'Angsuran ke-' + angsuranKe,
    [CSRF_NAME]: CSRF_HASH
  };

  $.ajax({
    url: FINANCE_BASE_URL + '/bayar',
    type: 'POST',
    data: payload,
    dataType: 'json',
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
  }).done(function (res) {
    updateCSRF(res);
    if (!res || (!res.success && res.status !== 'ok')) {
      btn.prop('disabled', false).text('Bayar');
      return showPayAlert('error', 'Gagal', (res && res.message) || 'Gagal menyimpan pembayaran.');
    }
    refreshBillingSections();
    showPayAlert('success', 'Berhasil', res.message || 'Pembayaran angsuran berhasil disimpan.');
  }).fail(function (jqXHR) {
    const res = jqXHR.responseJSON;
    updateCSRF(res);
    btn.prop('disabled', false).text('Bayar');
    showPayAlert('error', 'Gagal', (res && res.message) || 'Gagal menyimpan pembayaran.');
  });
});

// Hapus/Void Pembayaran Bebas via AJAX
$(document).on('submit', '.form-hapus-bebas', function (e) {
  e.preventDefault();
  const form = $(this);
  const pembayaranId = form.data('id');
  const submitBtn = form.find('button[type="submit"]');

  confirmPayAction('Yakin batalkan / hapus angsuran ini?', function () {
    submitBtn.prop('disabled', true);
    $.ajax({
      url: FINANCE_BASE_URL + '/void/' + pembayaranId,
      type: 'POST',
      data: { [CSRF_NAME]: CSRF_HASH },
      dataType: 'json',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).done(function (res) {
      updateCSRF(res);
      if (res && (res.success || res.status === 'ok')) {
        refreshBillingSections();
        showPayAlert('success', 'Berhasil', res.message || 'Pembayaran berhasil dibatalkan.');
      } else {
        showPayAlert('error', 'Gagal', (res && res.message) || 'Gagal membatalkan pembayaran.');
      }
    }).fail(function (jqXHR) {
      const res = jqXHR.responseJSON;
      updateCSRF(res);
      showPayAlert('error', 'Gagal', (res && res.message) || 'Gagal membatalkan pembayaran.');
    }).always(function () {
      submitBtn.prop('disabled', false);
    });
  });
});

// Cetak Banyak Bulanan (Kumpulkan checkbox tercentang)
$(document).on('click', '.btn-cetak-banyak', function (e) {
  const container = $(this).closest('.form-cetak-bulanan');
  const ids = container.closest('td')
    .find('.check-cetak-bulanan:checked')
    .map(function () { return this.value; })
    .get();

  if (ids.length === 0) {
    e.preventDefault();
    return showPayAlert('warning', 'Peringatan', 'Pilih minimal satu bulan lunas yang akan dicetak.');
  }
  container.find('.input-pembayaran-ids').val(ids.join(','));
  container.find(`input[name="${CSRF_NAME}"]`).val(CSRF_HASH);
});

$(document).on('click', '.btn-pilih-semua-lunas', function () {
  const checks = $(this).closest('td').find('.check-cetak-bulanan');
  const allChecked = checks.length > 0 && checks.filter(':checked').length === checks.length;
  checks.prop('checked', !allChecked);
});

<?php if (!empty($student)): ?>
function openWaBuktiModal() {
  const tglInput = document.getElementById('tglCetakBukti');
  const tanggal = tglInput ? tglInput.value : '<?= date('Y-m-d') ?>';
  document.getElementById('wa_tanggal_bukti').value = tanggal;
  loadWaBuktiPreview();
  new bootstrap.Modal(document.getElementById('modalWaBukti')).show();
}

function loadWaBuktiPreview() {
  const tanggal = document.getElementById('wa_tanggal_bukti').value;
  const phone = document.getElementById('wa_target_phone').value;
  const box = document.getElementById('waBuktiPreviewBox');
  const alertBox = document.getElementById('waBuktiAlert');
  const btnDirect = document.getElementById('btnWaDirect');

  box.textContent = 'Memuat format bukti pembayaran...';
  alertBox.classList.add('d-none');
  btnDirect.classList.add('d-none');

  const formData = new FormData();
  formData.append('student_id', CURRENT_STUDENT_ID);
  formData.append('tanggal', tanggal);
  formData.append('target_phone', phone);
  formData.append('preview_only', '1');
  formData.append(CSRF_NAME, CSRF_HASH);

  fetch(FINANCE_BASE_URL + '/kirim-wa-bukti', {
    method: 'POST',
    headers: { 'X-Requested-With': 'XMLHttpRequest' },
    body: formData
  })
  .then(r => r.json())
  .then(data => {
    updateCSRF(data);
    if (data.success) {
      box.textContent = data.pesan;
      if (data.direct_url) {
        btnDirect.href = data.direct_url;
        btnDirect.classList.remove('d-none');
      }
    } else {
      box.textContent = '(Tidak ada transaksi pembayaran pada tanggal tersebut)';
      alertBox.className = 'alert alert-warning small mb-3';
      alertBox.innerHTML = '<i class="bi bi-info-circle me-1"></i> ' + (data.message || 'Data tidak ditemukan.');
      alertBox.classList.remove('d-none');
    }
  })
  .catch(() => {
    box.textContent = 'Gagal memuat pratinjau pesan.';
  });
}

function sendWaBuktiAuto() {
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
  formData.append('student_id', CURRENT_STUDENT_ID);
  formData.append('tanggal', tanggal);
  formData.append('target_phone', phone);
  formData.append(CSRF_NAME, CSRF_HASH);

  fetch(FINANCE_BASE_URL + '/kirim-wa-bukti', {
    method: 'POST',
    headers: { 'X-Requested-With': 'XMLHttpRequest' },
    body: formData
  })
  .then(r => r.json())
  .then(data => {
    updateCSRF(data);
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
  .catch(() => {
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

<?= $this->endSection() ?>
