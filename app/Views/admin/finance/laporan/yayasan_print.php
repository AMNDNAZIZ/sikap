<?= $this->extend('layouts/print') ?>
<?= $this->section('content') ?>

<?php
  $bulanList = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
  ];
  $namaBulan = $bulanList[$bulan] ?? '-';
?>

<div class="text-center mb-4">
  <h4 class="fw-bold mb-1">LAPORAN PEMBAGIAN SPP YAYASAN</h4>
  <p class="text-muted mb-0">Bulan: <strong><?= $namaBulan ?> <?= $tahunBulan ?></strong> | Tahun Ajaran: <strong><?= esc($tahunTerpilih['year'] ?? ($tahunTerpilih['nama'] ?? '-')) ?></strong></p>
</div>

<table class="table table-bordered table-sm align-middle mb-4">
  <thead class="table-light text-center">
    <tr>
      <th width="40">No</th>
      <th width="100">Tanggal</th>
      <th>NIS - Nama Siswa</th>
      <th>Kelas</th>
      <th>Jenis Pembayaran</th>
      <th>Bulan Tagihan</th>
      <th class="text-end">Jumlah Bayar</th>
    </tr>
  </thead>
  <tbody>
    <?php if (empty($data)): ?>
      <tr><td colspan="7" class="text-center text-muted p-3">Tidak ada data pembayaran SPP pada periode ini.</td></tr>
    <?php else: ?>
      <?php $i = 1; foreach ($data as $row): ?>
        <tr>
          <td class="text-center"><?= $i++ ?></td>
          <td class="text-center"><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
          <td><?= esc($row['nis']) ?> - <?= esc($row['nama']) ?></td>
          <td class="text-center"><?= esc($row['nama_kelas'] ?? '-') ?></td>
          <td><?= esc($row['nama_jenis_bayar']) ?></td>
          <td class="text-center"><?= $bulanList[(int) $row['tagihan_bulan']] ?? '-' ?></td>
          <td class="text-end fw-semibold">Rp <?= number_format($row['jumlah_bayar'], 0, ',', '.') ?></td>
        </tr>
      <?php endforeach; ?>
    <?php endif; ?>
  </tbody>
  <tfoot class="table-light fw-bold">
    <tr>
      <td colspan="6" class="text-end">Total Penerimaan SPP:</td>
      <td class="text-end fs-6">Rp <?= number_format($totalPenerimaan, 0, ',', '.') ?></td>
    </tr>
  </tfoot>
</table>

<!-- Ringkasan Alokasi Pembagian -->
<div class="row mt-4">
  <div class="col-6 ms-auto">
    <table class="table table-bordered table-sm">
      <thead class="table-light">
        <tr>
          <th colspan="2" class="text-center fw-bold">REKAPITULASI BAGIAN YAYASAN & OPERASIONAL</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>Total Penerimaan SPP</td>
          <td class="text-end fw-bold">Rp <?= number_format($totalPenerimaan, 0, ',', '.') ?></td>
        </tr>
        <tr>
          <td>Bagian Yayasan (<?= esc($persentase) ?>%)</td>
          <td class="text-end fw-bold text-success">Rp <?= number_format($totalYayasan, 0, ',', '.') ?></td>
        </tr>
        <tr>
          <td>Operasional Sekolah (<?= esc($persenSekolah) ?>%)</td>
          <td class="text-end fw-bold text-primary">Rp <?= number_format($totalSekolah, 0, ',', '.') ?></td>
        </tr>
      </tbody>
    </table>
  </div>
</div>

<?= $this->endSection() ?>
