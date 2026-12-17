<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Kuitansi Pembayaran - <?= esc($data['student_name']) ?></title>
  <?= $this->include('partials/favicon') ?>
  <style>
    body { font-family: 'Helvetica Neue', Arial, sans-serif; font-size: 12px; margin: 20px; color: #111; line-height: 1.3; }
    .kuitansi-box { max-width: 650px; margin: 0 auto; border: 1.5px solid #222; padding: 18px 22px; border-radius: 8px; }
    .kop { display: flex; align-items: center; border-bottom: 2px solid #222; padding-bottom: 10px; margin-bottom: 12px; }
    .kop-logo { width: 60px; height: 60px; object-fit: contain; margin-right: 14px; }
    .kop-info h3 { margin: 0; font-size: 15px; font-weight: 800; text-transform: uppercase; }
    .kop-info p { margin: 2px 0 0; font-size: 10px; color: #444; }
    .title { text-align: center; font-size: 13px; font-weight: 800; text-transform: uppercase; margin-bottom: 14px; letter-spacing: 0.5px; }
    table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    table.data-table td { padding: 4px 6px; font-size: 11.5px; vertical-align: top; }
    .total-box { background: #f4f4f4; border: 1px solid #ccc; padding: 8px 12px; border-radius: 4px; font-size: 13px; font-weight: 700; margin-bottom: 14px; }
    .signatures { display: flex; justify-content: space-between; margin-top: 25px; text-align: center; }
    .sig-block { width: 180px; }
    .sig-space { height: 50px; }
    @media print {
      body { margin: 0; padding: 0; }
      .no-print { display: none; }
    }
  </style>
</head>
<body>

<div class="no-print" style="text-align: right; margin-bottom: 10px; max-width: 650px; margin-left: auto; margin-right: auto;">
  <button onclick="window.print()" style="padding: 6px 16px; font-weight: bold; cursor: pointer;">🖨️ Cetak Kuitansi</button>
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

  <div class="title">Tanda Bukti Pembayaran</div>

  <table class="data-table">
    <tr>
      <td width="130">No. Transaksi</td>
      <td width="10">:</td>
      <td width="200"><strong>#<?= str_pad((string) $data['id'], 6, '0', STR_PAD_LEFT) ?></strong></td>
      <td width="100">Tanggal</td>
      <td width="10">:</td>
      <td><?= date('d F Y', strtotime($data['tanggal'])) ?></td>
    </tr>
    <tr>
      <td>Nama Siswa</td>
      <td>:</td>
      <td><strong><?= esc($data['student_name']) ?></strong></td>
      <td>Kelas</td>
      <td>:</td>
      <td><?= esc($data['class_name'] ?: '-') ?></td>
    </tr>
    <tr>
      <td>NIS</td>
      <td>:</td>
      <td><?= esc($data['nis'] ?: '-') ?></td>
      <td>Metode Bayar</td>
      <td>:</td>
      <td><?= esc($data['cara_bayar'] ?: 'Tunai') ?></td>
    </tr>
    <tr>
      <td>Pembayaran Untuk</td>
      <td>:</td>
      <td colspan="4">
        <strong><?= esc($data['nama_jenis_bayar']) ?></strong>
        <?php if ($data['tagihan_tipe'] === 'bulanan' && !empty($data['bulan'])): ?>
          (Bulan <?= esc(finance_month_name((int) $data['bulan'])) ?>)
        <?php elseif (!empty($data['keterangan'])): ?>
          (<?= esc($data['keterangan']) ?>)
        <?php endif; ?>
      </td>
    </tr>
  </table>

  <div class="total-box">
    Jumlah Dibayar: <?= esc(format_rupiah($data['jumlah_bayar'])) ?>
  </div>

  <div class="signatures">
    <div class="sig-block">
      <div>Yang Membayar,</div>
      <div class="sig-space"></div>
      <div>( Orang Tua / Siswa )</div>
    </div>
    <div class="sig-block">
      <div>Petugas Kasir,</div>
      <div class="sig-space"></div>
      <div><strong><?= esc($data['petugas_name'] ?: 'Petugas Keuangan') ?></strong></div>
    </div>
  </div>
</div>

</body>
</html>
