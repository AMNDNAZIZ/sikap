<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>
Riwayat Transaksi Pos: <?= esc($pos['nama_pos']) ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-fluid px-0">
  <div class="row align-items-center mb-3">
    <div class="col">
      <h4 class="mb-0 fw-bold">Riwayat Transaksi Pos: <span class="text-primary"><?= esc($pos['nama_pos']) ?></span></h4>
      <div class="text-muted small">Arus kas pemasukan dan pengeluaran pada pos pembayaran ini.</div>
    </div>
    <div class="col-auto">
      <a href="<?= site_url('admin/finance/transaksi-pos') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Kembali ke Rekap
      </a>
    </div>
  </div>

  <?php $flashSuccess = session()->getFlashdata('success') ?? session()->getFlashdata('message'); ?>
  <?php if ($flashSuccess): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <?= esc($flashSuccess) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <?= session()->getFlashdata('error') ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <!-- Filter -->
  <div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
      <form method="get" class="row g-2 align-items-end">
        <div class="col-md-3">
          <label class="form-label small fw-semibold">Tahun Ajaran</label>
          <select name="tahun_ajaran_id" class="form-select form-select-sm">
            <?php foreach (($semuaTahunAjaran ?? []) as $ta): ?>
              <option value="<?= $ta['id'] ?>" <?= (($tahunAjaranId ?? 0) == $ta['id']) ? 'selected' : '' ?>>
                <?= esc($ta['year'] ?? ($ta['nama'] ?? '')) ?> <?= !empty($ta['is_active'] ?? $ta['aktif']) ? '(Aktif)' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label small fw-semibold">Bulan</label>
          <select name="bulan" class="form-select form-select-sm">
            <option value="">-- Semua Bulan --</option>
            <?php foreach (($bulanList ?? []) as $bl): ?>
              <option value="<?= $bl['value'] ?>" <?= (($filterBulan ?? '') == $bl['value'] ? 'selected' : '') ?>>
                <?= esc($bl['label']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label small fw-semibold">Tanggal Mulai</label>
          <input type="date" name="start" class="form-control form-control-sm" value="<?= esc($start ?? '') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label small fw-semibold">Tanggal Akhir</label>
          <input type="date" name="end" class="form-control form-control-sm" value="<?= esc($end ?? '') ?>">
        </div>
        <div class="col-md-3 d-flex gap-2">
          <button type="submit" class="btn btn-primary btn-sm flex-fill">
            <i class="bi bi-filter"></i> Filter
          </button>
          <a href="<?= current_url() ?>" class="btn btn-light btn-sm border">Reset</a>
          <a href="<?= site_url("admin/finance/transaksi-pos/export/{$pos['id']}?start={$start}&end={$end}") ?>" class="btn btn-success btn-sm">
            <i class="bi bi-file-earmark-excel"></i> Excel
          </a>
        </div>
      </form>
    </div>
  </div>

  <!-- Ringkasan Total Card -->
  <div class="row g-3 mb-3">
    <div class="col-md-4">
      <div class="card border-0 shadow-sm bg-success bg-opacity-10 text-success">
        <div class="card-body py-2">
          <div class="text-muted small">Total Pemasukan</div>
          <div class="fs-5 fw-bold"><?= format_rupiah($summary['masuk'] ?? 0) ?></div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card border-0 shadow-sm bg-danger bg-opacity-10 text-danger">
        <div class="card-body py-2">
          <div class="text-muted small">Total Pengeluaran</div>
          <div class="fs-5 fw-bold"><?= format_rupiah($summary['keluar'] ?? 0) ?></div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card border-0 shadow-sm bg-primary bg-opacity-10 text-primary">
        <div class="card-body py-2">
          <div class="text-muted small">Saldo Akhir</div>
          <div class="fs-5 fw-bold"><?= format_rupiah($summary['saldo'] ?? 0) ?></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Ringkasan Bulanan -->
  <?php if (!empty($ringkasanBulanan)): ?>
  <div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white py-2 fw-semibold">Ringkasan Pemasukan & Pengeluaran Per Bulan</div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-sm table-bordered mb-0 align-middle">
          <thead class="table-light text-center small">
            <tr>
              <th>Bulan</th>
              <th>Pemasukan</th>
              <th>Pengeluaran</th>
              <th>Selisih</th>
            </tr>
          </thead>
          <tbody>
            <?php 
              $totalMasukTA = 0;
              $totalKeluarTA = 0;
            ?>
            <?php foreach ($ringkasanBulanan as $rb): ?>
              <?php 
                $totalMasukTA += $rb['total_masuk'];
                $totalKeluarTA += $rb['total_keluar'];
                $selisih = $rb['total_masuk'] - $rb['total_keluar'];
              ?>
              <tr>
                <td class="ps-3"><?= esc($rb['nama_bulan']) ?></td>
                <td class="text-end pe-3 text-success"><?= format_rupiah($rb['total_masuk']) ?></td>
                <td class="text-end pe-3 text-danger"><?= format_rupiah($rb['total_keluar']) ?></td>
                <td class="text-end pe-3 fw-semibold <?= $selisih >= 0 ? 'text-primary' : 'text-danger' ?>">
                  <?= format_rupiah($selisih) ?>
                </td>
              </tr>
            <?php endforeach ?>
          </tbody>
          <tfoot class="table-light fw-bold">
            <tr>
              <td class="ps-3">Total Tahun Ajaran:</td>
              <td class="text-end pe-3 text-success"><?= format_rupiah($totalMasukTA) ?></td>
              <td class="text-end pe-3 text-danger"><?= format_rupiah($totalKeluarTA) ?></td>
              <td class="text-end pe-3 text-primary"><?= format_rupiah($totalMasukTA - $totalKeluarTA) ?></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>
  <?php endif ?>

  <!-- Tabel Transaksi -->
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
      <span class="fw-semibold">Daftar Transaksi Arus Kas</span>
      <form method="get" class="d-flex gap-2">
        <input type="hidden" name="start" value="<?= esc($start ?? '') ?>">
        <input type="hidden" name="end" value="<?= esc($end ?? '') ?>">
        <input type="hidden" name="bulan" value="<?= esc($filterBulan ?? '') ?>">
        <input type="hidden" name="tahun_ajaran_id" value="<?= esc($tahunAjaranId ?? '') ?>">
        <div class="input-group input-group-sm">
          <input type="text" name="search" class="form-control" placeholder="Cari keterangan..." value="<?= esc($search ?? '') ?>">
          <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
        </div>
      </form>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover table-striped mb-0 align-middle">
          <thead class="table-light text-center small">
            <tr>
              <th>Tanggal</th>
              <th>Keterangan</th>
              <th>Pemasukan</th>
              <th>Pengeluaran</th>
              <th>Saldo Kumulatif</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($transaksi)): ?>
              <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada data transaksi pada pos ini.</td></tr>
            <?php else: ?>
              <?php foreach ($transaksi as $row): ?>
                <?php
                  $isMasuk = $row['tipe'] === 'masuk';
                  $jumlah = (int) $row['jumlah'];
                ?>
                <tr>
                  <td class="text-center"><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                  <td>
                    <?= esc($row['keterangan']) ?>
                    <?php if (!empty($row['sinkronisasi'])): ?>
                      <span class="badge bg-info bg-opacity-75 ms-1">Sinkron Kasir</span>
                    <?php endif ?>
                  </td>
                  <td class="text-end text-success fw-semibold">
                    <?= $isMasuk ? format_rupiah($jumlah) : '-' ?>
                  </td>
                  <td class="text-end text-danger fw-semibold">
                    <?= !$isMasuk ? format_rupiah($jumlah) : '-' ?>
                  </td>
                  <td class="text-end fw-bold">
                    <?= format_rupiah($saldoList[$row['id']] ?? 0) ?>
                  </td>
                  <td class="text-center">
                    <?php if (empty($row['sinkronisasi']) && !empty($canManage)): ?>
                      <div class="d-inline-flex gap-1">
                        <a href="<?= site_url("admin/finance/transaksi-pos/edit/{$row['id']}") ?>" class="btn btn-sm btn-outline-warning py-0 px-2" title="Edit Transaksi">
                          <i class="bi bi-pencil-square"></i>
                        </a>
                        <form action="<?= site_url("admin/finance/transaksi-pos/delete/{$row['id']}") ?>" method="post" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus catatan transaksi ini?')">
                          <?= csrf_field() ?>
                          <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Hapus Transaksi">
                            <i class="bi bi-trash"></i>
                          </button>
                        </form>
                      </div>
                    <?php else: ?>
                      <span class="text-muted small">-</span>
                    <?php endif ?>
                  </td>
                </tr>
              <?php endforeach ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
