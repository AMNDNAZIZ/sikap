<?= $this->extend('layouts/print') ?>
<?= $this->section('content') ?>
<h5 class="text-center fw-bold mb-1">LAPORAN PENERIMAAN KAS HARIAN</h5>
<p class="text-center text-muted mb-3">Tanggal: <?= date('d-m-Y', strtotime($tanggal)) ?></p>

<table class="table table-bordered table-sm align-middle">
  <thead class="table-light text-center">
    <tr>
      <th width="45">No</th>
      <th width="110">NIS</th>
      <th>Nama Siswa</th>
      <th>Jenis Bayaran</th>
      <th>Keterangan</th>
      <th class="text-end" width="140">Jumlah</th>
    </tr>
  </thead>
  <tbody>
    <?php $i = 1; $total = 0; ?>
    <?php if (empty($data)): ?>
      <tr>
        <td colspan="6" class="text-center text-muted py-3">Tidak ada transaksi pada tanggal ini.</td>
      </tr>
    <?php else: ?>
      <?php foreach ($data as $row): ?>
        <?php $total += (float) ($row['jumlah'] ?? 0); ?>
        <tr>
          <td class="text-center"><?= $i++ ?></td>
          <td class="text-center"><?= esc($row['nis'] ?? '-') ?></td>
          <td><?= esc($row['nama'] ?? '-') ?></td>
          <td><?= esc($row['jenis'] ?? '-') ?> (<?= ucfirst(esc($row['tipe'] ?? '-')) ?>)</td>
          <td><?= esc($row['keterangan'] ?? '-') ?></td>
          <td class="text-end">Rp <?= number_format((float) ($row['jumlah'] ?? 0), 0, ',', '.') ?></td>
        </tr>
      <?php endforeach ?>
    <?php endif; ?>
    <tr class="table-light fw-bold">
      <td colspan="5" class="text-end">TOTAL KESELURUHAN</td>
      <td class="text-end">Rp <?= number_format($total, 0, ',', '.') ?></td>
    </tr>
  </tbody>
</table>
<?= $this->endSection() ?>
