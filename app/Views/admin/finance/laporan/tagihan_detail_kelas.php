<?= $this->extend('layouts/print') ?>
<?= $this->section('content') ?>

<?php if (empty($reportData)): ?>
  <div class="alert alert-info text-center my-4">
    Tidak ada data tagihan atau siswa aktif pada Kelas <?= esc($kelas) ?> Tahun Ajaran <?= esc($tahun) ?>.
  </div>
<?php endif ?>

<?php foreach ($reportData as $index => $data): ?>
    <div class="<?= $index > 0 ? 'page-break' : '' ?> mb-5">
        <div class="text-center mb-3">
          <h5 class="mb-1 fw-bold text-uppercase">RINCIAN TAGIHAN & PEMBAYARAN SISWA</h5>
          <p class="text-muted small mb-0">Tahun Ajaran <?= esc($tahun) ?></p>
        </div>

        <table class="table table-borderless table-sm w-auto mb-3" style="font-size: 13px;">
            <tr>
                <td style="width: 120px;" class="fw-semibold">NAMA SISWA</td>
                <td style="width: 10px;">:</td>
                <td class="fw-bold"><?= esc($data['siswa']['nama']) ?></td>
            </tr>
            <tr>
                <td class="fw-semibold">NIS</td>
                <td>:</td>
                <td><?= esc($data['siswa']['nis']) ?></td>
            </tr>
            <tr>
                <td class="fw-semibold">KELAS</td>
                <td>:</td>
                <td><?= esc($kelas) ?></td>
            </tr>
            <tr>
                <td class="fw-semibold">TAHUN AJARAN</td>
                <td>:</td>
                <td><?= esc($tahun) ?></td>
            </tr>
        </table>

        <table class="table table-bordered table-sm align-middle" style="font-size: 13px;">
            <thead class="table-light text-center">
                <tr>
                    <th style="width: 35px;">No</th>
                    <th style="width: 150px;">Pos Bayar</th>
                    <th>Jenis Bayaran</th>
                    <th class="text-end" style="width: 130px;">Tagihan</th>
                    <th class="text-end" style="width: 130px;">Dibayar</th>
                    <th class="text-end" style="width: 130px;">Sisa / Tunggakan</th>
                    <th class="text-center" style="width: 110px;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data['tagihan'] as $idx => $row): ?>
                    <tr>
                        <td class="text-center"><?= $idx + 1 ?></td>
                        <td class="fw-semibold"><?= esc($row['pos_bayar']) ?></td>
                        <td>
                            <div class="fw-medium"><?= esc($row['nama_jenis_bayar']) ?></div>
                            <?php if ($row['tipe'] === 'bulanan'): ?>
                              <?php $jmlTunggakan = isset($row['tunggakan_bulan']) ? $row['tunggakan_bulan'] : count($row['bulan_belum'] ?? []); ?>
                              <?php if ($jmlTunggakan > 0): ?>
                                <div class="text-danger small" style="font-size: 11px;">
                                  (Tunggakan <?= $jmlTunggakan ?> Bulan)
                                </div>
                              <?php else: ?>
                                <div class="text-success small" style="font-size: 11px;">
                                  (Lunas 12 Bulan)
                                </div>
                              <?php endif ?>
                            <?php endif ?>
                        </td>
                        <td class="text-end">
                            Rp <?= number_format($row['tagihan'], 0, ',', '.') ?>
                        </td>
                        <td class="text-end text-success">
                            Rp <?= number_format($row['dibayar'], 0, ',', '.') ?>
                        </td>
                        <td class="text-end <?= $row['sisa'] > 0 ? 'text-danger fw-bold' : '' ?>">
                            Rp <?= number_format($row['sisa'], 0, ',', '.') ?>
                        </td>
                        <td class="text-center">
                            <?php if ($row['status'] === 'Lunas'): ?>
                              <span class="badge bg-success">Lunas</span>
                            <?php elseif ($row['status'] === 'Kurang Bayar'): ?>
                              <span class="badge bg-warning text-dark">Kurang Bayar</span>
                            <?php else: ?>
                              <span class="badge bg-danger">Belum Bayar</span>
                            <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <tr class="fw-bold table-light">
                    <td colspan="3" class="text-end">TOTAL</td>
                    <td class="text-end">
                        Rp <?= number_format($data['totalTagihan'], 0, ',', '.') ?>
                    </td>
                    <td class="text-end text-success">
                        Rp <?= number_format($data['totalBayar'], 0, ',', '.') ?>
                    </td>
                    <td class="text-end text-danger">
                        Rp <?= number_format($data['totalSisa'], 0, ',', '.') ?>
                    </td>
                    <td class="text-center">
                        <?php if ($data['totalSisa'] <= 0 && $data['totalTagihan'] > 0): ?>
                          <span class="badge bg-success">Lunas</span>
                        <?php elseif ($data['totalBayar'] > 0): ?>
                          <span class="badge bg-warning text-dark">Kurang</span>
                        <?php else: ?>
                          <span class="badge bg-danger">Belum</span>
                        <?php endif ?>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Lembar Tanda Tangan -->
        <div class="row mt-4 pt-2 text-center" style="font-size: 13px;">
          <div class="col-6">
            <p class="mb-5">Orang Tua / Wali Siswa</p>
            <p class="fw-bold mb-0">( .................................................. )</p>
          </div>
          <div class="col-6">
            <p class="mb-5">
              Dicetak: <?= date('d/m/Y') ?><br>
              Staf Tata Usaha / Keuangan
            </p>
            <p class="fw-bold mb-0">( .................................................. )</p>
          </div>
        </div>
    </div>
<?php endforeach ?>

<style>
    @media print {
        .page-break {
            page-break-before: always;
        }
    }
</style>

<?= $this->endSection() ?>

