<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Kuitansi Pembayaran Kolektif - <?= esc($student['nama']) ?></title>
  <?= $this->include('partials/favicon') ?>
  <style>
    body { font-family: 'Helvetica Neue', Arial, sans-serif; font-size: 11px; margin: 20px; color: #111; line-height: 1.3; }
    .kuitansi-box { max-width: 650px; margin: 0 auto; border: 1.5px solid #222; padding: 18px 22px; border-radius: 8px; }
    .kop { display: flex; align-items: center; border-bottom: 2px solid #222; padding-bottom: 8px; margin-bottom: 10px; }
    .kop-logo { width: 55px; height: 55px; object-fit: contain; margin-right: 12px; }
    .kop-info h3 { margin: 0; font-size: 14px; font-weight: 800; text-transform: uppercase; }
    .kop-info p { margin: 2px 0 0; font-size: 9.5px; color: #444; }
    .title { text-align: center; font-size: 12px; font-weight: 800; text-transform: uppercase; margin-bottom: 10px; }
    table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    table.data-table td, table.data-table th { padding: 4px 6px; font-size: 10.5px; border: 1px solid #ccc; }
    .signatures { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 15px; }
    .sig-block { width: 160px; text-align: center; }
    .sig-space { height: 40px; }
    .qr-box { text-align: center; }
    @media print {
      body { margin: 0; padding: 0; }
      .no-print { display: none; }
    }
  </style>
</head>
<body>

<div class="no-print" style="text-align: right; margin-bottom: 10px; max-width: 650px; margin-left: auto; margin-right: auto;">
  <button onclick="window.print()" style="padding: 6px 16px; font-weight: bold; cursor: pointer;">🖨️ Cetak Kuitansi Kolektif</button>
</div>

<div class="kuitansi-box">
  <div class="kop">
    <?php if (!empty($school['logo'])): ?>
      <img src="<?= base_url('uploads/logo/' . $school['logo']) ?>" class="kop-logo" alt="Logo">
    <?php endif; ?>
    <div class="kop-info">
      <h3><?= esc($school['name'] ?? 'ESPATA SCHOOL') ?></h3>
      <p><?= esc($school['address'] ?? '') ?> • Telp: <?= esc($school['phone'] ?? '-') ?></p>
    </div>
  </div>

  <div class="title">Kuitansi Pembayaran <?= esc($namaJenis) ?></div>

  <div style="margin-bottom: 8px;">
    <strong>Nama:</strong> <?= esc($student['nama']) ?> &nbsp;|&nbsp;
    <strong>NIS:</strong> <?= esc($student['nis']) ?> &nbsp;|&nbsp;
    <strong>Kelas:</strong> <?= esc($student['kelas']) ?>
  </div>

  <table class="data-table">
    <thead style="background: #f4f4f4;">
      <tr>
        <th width="30">No</th>
        <th>Tanggal</th>
        <th>Rincian Item</th>
        <th>Metode</th>
        <th style="text-align: right;">Jumlah</th>
      </tr>
    </thead>
    <tbody>
      <?php $total = 0; foreach ($transaksi as $i => $t): $total += (float) $t['jumlah_bayar']; ?>
        <tr>
          <td style="text-align: center;"><?= $i + 1 ?></td>
          <td><?= date('d/m/Y', strtotime($t['tanggal'])) ?></td>
          <td>
            <?= esc($t['nama_jenis_bayar']) ?>
            <?= !empty($t['bulan']) ? ' (Bulan ' . esc(finance_month_name((int) $t['bulan'])) . ')' : (!empty($t['keterangan']) ? ' (' . esc($t['keterangan']) . ')' : '') ?>
          </td>
          <td><?= esc($t['cara_bayar'] ?: 'Tunai') ?></td>
          <td style="text-align: right;"><?= esc(format_rupiah($t['jumlah_bayar'])) ?></td>
        </tr>
      <?php endforeach; ?>
      <tr style="background: #f9f9f9; font-weight: bold;">
        <td colspan="4" style="text-align: right;">TOTAL:</td>
        <td style="text-align: right;"><?= esc(format_rupiah($total)) ?></td>
      </tr>
    </tbody>
  </table>

  <div class="signatures">
    <div class="qr-box">
      <?php if (!empty($qrCode)): ?>
        <img src="data:image/svg+xml;base64,<?= $qrCode ?>" style="width: 80px; height: 80px;" alt="QR Code">
        <div style="font-size: 8px; color: #555;">Verifikasi Digital</div>
      <?php endif; ?>
    </div>
    <div class="sig-block">
      <div>Petugas Kasir,</div>
      <div class="sig-space"></div>
      <div><strong>( Petugas Keuangan )</strong></div>
    </div>
  </div>
</div>

</body>
</html>
