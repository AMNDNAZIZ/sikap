<?= $this->extend('layouts/print') ?>
<?= $this->section('content') ?>

<h5 class="text-center fw-bold mb-1">LAPORAN PENERIMAAN KAS PER PERIODE</h5>
<p class="text-center text-muted mb-4">Periode: <?= date('d-m-Y', strtotime($start)) ?> s/d <?= date('d-m-Y', strtotime($end)) ?></p>

<?php $totalKeseluruhan = 0; ?>

<?php if (empty($data)): ?>
  <div class="alert alert-info text-center">Tidak ada data transaksi pembayaran pada periode ini.</div>
<?php else: ?>
  <?php foreach ($data as $kelas => $siswaData): ?>
    <h6 class="mt-4 fw-bold">Kelas: <?= esc($kelas) ?></h6>
    <table class="table table-bordered table-sm align-middle mb-3">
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
        <?php $i = 1; $subtotal = 0; ?>
        <?php foreach ($siswaData as $siswaKey => $jenisList): ?>
          <?php
            $partsSiswa = explode(' - ', (string) $siswaKey, 2);
            $nisLabel   = count($partsSiswa) === 2 ? $partsSiswa[0] : '-';
            $namaLabel  = count($partsSiswa) === 2 ? $partsSiswa[1] : $siswaKey;
          ?>
          <?php foreach ($jenisList as $jenisKey => $row): ?>
            <?php
              $jumlah = is_array($row) ? (float) ($row['jumlah'] ?? 0) : (float) $row;
              $jenisNama = (is_array($row) && isset($row['jenis'])) ? $row['jenis'] : $jenisKey;
              $tipeLabel = (is_array($row) && !empty($row['tipe'])) ? ' (' . ucfirst($row['tipe']) . ')' : '';
              $ketLabel  = is_array($row) ? ($row['keterangan'] ?? '-') : '-';
              $subtotal += $jumlah;
              $totalKeseluruhan += $jumlah;
            ?>
            <tr>
              <td class="text-center"><?= $i++ ?></td>
              <td class="text-center"><?= esc($nisLabel) ?></td>
              <td><?= esc($namaLabel) ?></td>
              <td><?= esc($jenisNama . $tipeLabel) ?></td>
              <td><?= esc($ketLabel) ?></td>
              <td class="text-end">Rp <?= number_format($jumlah, 0, ',', '.') ?></td>
            </tr>
          <?php endforeach ?>
        <?php endforeach ?>
        <tr class="fw-bold table-light">
          <td colspan="5" class="text-end">Total Kelas <?= esc($kelas) ?></td>
          <td class="text-end">Rp <?= number_format($subtotal, 0, ',', '.') ?></td>
        </tr>
      </tbody>
    </table>
  <?php endforeach ?>

  <div class="mt-4 border-top pt-2">
    <h5 class="text-end fw-bold">Total Keseluruhan: Rp <?= number_format($totalKeseluruhan, 0, ',', '.') ?></h5>
  </div>
<?php endif; ?>

<?= $this->endSection() ?>
