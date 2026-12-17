<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Bukti Pembayaran Kasbon</title>
  <?= $this->include('partials/favicon') ?>
  <style>
    body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; font-size: 13px; color: #333; margin: 0; padding: 20px; }
    .kuitansi-box { width: 520px; margin: auto; padding: 20px; border: 2px dashed #666; border-radius: 6px; }
    .header-box { text-align: center; border-bottom: 2px solid #333; padding-bottom: 8px; margin-bottom: 15px; }
    .header-box h2 { margin: 0; font-size: 18px; text-transform: uppercase; }
    .header-box p { margin: 2px 0 0; font-size: 11px; color: #555; }
    .title { text-align: center; font-weight: bold; font-size: 14px; text-decoration: underline; margin-bottom: 15px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
    table td { padding: 5px 4px; vertical-align: top; }
    .nominal-box { background: #f4f4f4; border: 1px solid #ccc; padding: 8px 12px; font-weight: bold; font-size: 15px; display: inline-block; border-radius: 4px; }
    .ttd-box { display: flex; justify-content: space-between; margin-top: 30px; text-align: center; }
    .ttd-box div { width: 45%; }
    .ttd-space { height: 60px; }
    @media print {
      body { padding: 0; }
      .no-print { display: none; }
      .kuitansi-box { border: 1px solid #000; }
    }
  </style>
</head>
<body onload="window.print()">
  <div class="kuitansi-box">
    <div class="header-box">
      <h2><?= esc($school['name'] ?? get_setting('school_name', 'ESPATA')) ?></h2>
      <p><?= esc($school['address'] ?? get_setting('school_address', '-')) ?></p>
    </div>

    <div class="title">BUKTI ANGSURAN PINJAMAN / KASBON</div>

    <table>
      <tr>
        <td width="140">Nama Pegawai</td>
        <td width="10">:</td>
        <td><strong><?= esc($guru['nama'] ?? '-') ?></strong></td>
      </tr>
      <tr>
        <td>Tanggal Setor</td>
        <td>:</td>
        <td><?= date('d-m-Y', strtotime($cicilan['tanggal'])) ?></td>
      </tr>
      <tr>
        <td>Jumlah Angsuran</td>
        <td>:</td>
        <td><div class="nominal-box"><?= format_rupiah($cicilan['jumlah']) ?></div></td>
      </tr>
      <tr>
        <td>Keterangan</td>
        <td>:</td>
        <td><?= esc(!empty($cicilan['keterangan']) ? $cicilan['keterangan'] : '-') ?></td>
      </tr>
    </table>

    <div class="ttd-box">
      <div>
        Pegawai / Penyetor,<br>
        <div class="ttd-space"></div>
        <strong><?= esc($guru['nama'] ?? '-') ?></strong>
      </div>
      <div>
        Petugas Kasir,<br>
        <div class="ttd-space"></div>
        <strong><?= esc(session('user')['fullname'] ?? (session('user')['username'] ?? 'Bendahara')) ?></strong>
      </div>
    </div>
  </div>
</body>
</html>
