<?= $this->extend('layouts/print') ?>
<?= $this->section('content') ?>

<!-- Tombol Navigasi & Filter (Hanya tampil di layar, tidak ikut tercetak) -->
<div class="no-print mb-4 p-3 bg-light border rounded d-flex justify-content-between align-items-center flex-wrap gap-2">
  <div class="d-flex align-items-center gap-2">
    <a href="javascript:window.close()" class="btn btn-secondary btn-sm">
      &larr; Tutup / Kembali
    </a>
    <form method="get" class="d-inline-flex align-items-center gap-2 m-0">
      <label class="form-label mb-0 fw-semibold small">Tahun Ajaran:</label>
      <select name="tahun_ajaran_id" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
        <?php foreach ($semuaTahunAjaran as $ta): ?>
          <option value="<?= $ta['id'] ?>" <?= $tahunAjaranId == $ta['id'] ? 'selected' : '' ?>>
            <?= esc($ta['year'] ?? ($ta['nama'] ?? '')) ?> <?= !empty($ta['is_active'] ?? $ta['aktif']) ? '(Aktif)' : '' ?>
          </option>
        <?php endforeach ?>
      </select>
    </form>
  </div>
  <div>
    <button onclick="window.print()" class="btn btn-primary btn-sm">
      🖨️ Cetak Dokumen
    </button>
    <button
        id="btnKirimWa"
        class="btn btn-success btn-sm"
        <?= empty($siswa['no_wa']) ? 'disabled title="No. WA siswa belum diisi"' : 'title="Kirim WA tagihan tunggakan"' ?>
        data-id="<?= $siswa['id'] ?>"
        data-nama="<?= esc($siswa['nama']) ?>">
        <i class="bi bi-whatsapp me-1"></i> Kirim WA Tagihan
    </button>
  </div>
</div>

<div class="text-center mb-3">
  <h5 class="mb-1 fw-bold text-uppercase">RINCIAN TAGIHAN & PEMBAYARAN SISWA</h5>
  <p class="text-muted small mb-0">Tahun Ajaran <?= esc($tahun) ?></p>
</div>

<table class="table table-borderless table-sm w-auto mb-3" style="font-size: 13px;">
  <tr>
    <td style="width: 120px;" class="fw-semibold">NAMA SISWA</td>
    <td style="width: 10px;">:</td>
    <td class="fw-bold"><?= esc($siswa['nama']) ?></td>
  </tr>
  <tr>
    <td class="fw-semibold">NIS</td>
    <td>:</td>
    <td><?= esc($siswa['nis']) ?></td>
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
  <thead class="table-light">
    <tr class="text-center">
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
    <?php if (empty($rekapTagihan)): ?>
      <tr>
        <td colspan="7" class="text-center py-3 text-muted">
          Tidak ada data pos bayar terkait untuk siswa ini pada Tahun Ajaran <?= esc($tahun) ?>.
        </td>
      </tr>
    <?php else: ?>
      <?php foreach ($rekapTagihan as $idx => $row): ?>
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
          <td class="text-end">Rp <?= number_format($row['tagihan'], 0, ',', '.') ?></td>
          <td class="text-end text-success">Rp <?= number_format($row['dibayar'], 0, ',', '.') ?></td>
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
      <?php endforeach ?>

      <tr class="fw-bold table-light">
        <td colspan="3" class="text-end">TOTAL TAHUN AJARAN <?= esc($tahun) ?></td>
        <td class="text-end">Rp <?= number_format($totalTagihan, 0, ',', '.') ?></td>
        <td class="text-end text-success">Rp <?= number_format($totalBayar, 0, ',', '.') ?></td>
        <td class="text-end text-danger">Rp <?= number_format($totalSisa, 0, ',', '.') ?></td>
        <td class="text-center">
          <?php if ($totalSisa <= 0 && $totalTagihan > 0): ?>
            <span class="badge bg-success">Lunas</span>
          <?php elseif ($totalBayar > 0): ?>
            <span class="badge bg-warning text-dark">Kurang</span>
          <?php else: ?>
            <span class="badge bg-danger">Belum</span>
          <?php endif ?>
        </td>
      </tr>
    <?php endif ?>
  </tbody>
</table>

<?php if (!empty($tunggakanLalu)): ?>
  <div class="mt-4">
    <h6 class="fw-bold text-danger mb-2">TUNGGAKAN TAHUN AJARAN SEBELUMNYA</h6>
    <table class="table table-bordered table-sm align-middle" style="font-size: 13px;">
      <thead class="table-light">
        <tr class="text-center">
          <th style="width: 35px;">No</th>
          <th style="width: 120px;">Tahun Ajaran</th>
          <th style="width: 150px;">Pos Bayar</th>
          <th>Jenis Bayaran</th>
          <th class="text-end" style="width: 130px;">Tagihan</th>
          <th class="text-end" style="width: 130px;">Dibayar</th>
          <th class="text-end" style="width: 130px;">Sisa Tunggakan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($tunggakanLalu as $i => $tl): ?>
          <tr>
            <td class="text-center"><?= $i + 1 ?></td>
            <td class="text-center fw-semibold"><?= esc($tl['tahun']) ?></td>
            <td><?= esc($tl['pos_bayar']) ?></td>
            <td>
              <div class="fw-medium"><?= esc($tl['nama_jenis_bayar']) ?></div>
              <?php if ($tl['tipe'] === 'bulanan' && !empty($tl['tunggakan_bulan'])): ?>
                <div class="text-danger small" style="font-size: 11px;">
                  (Tunggakan <?= $tl['tunggakan_bulan'] ?> Bulan)
                </div>
              <?php endif ?>
            </td>
            <td class="text-end">Rp <?= number_format($tl['tagihan'], 0, ',', '.') ?></td>
            <td class="text-end text-success">Rp <?= number_format($tl['dibayar'], 0, ',', '.') ?></td>
            <td class="text-end text-danger fw-bold">Rp <?= number_format($tl['sisa'], 0, ',', '.') ?></td>
          </tr>
        <?php endforeach ?>
        <tr class="fw-bold table-light">
          <td colspan="6" class="text-end">TOTAL TUNGGAKAN TAHUN SEBELUMNYA</td>
          <td class="text-end text-danger">Rp <?= number_format($totalTunggakanLalu, 0, ',', '.') ?></td>
        </tr>
      </tbody>
    </table>

    <div class="alert alert-secondary py-2 px-3 d-flex justify-content-between align-items-center mt-2 mb-4" style="font-size: 14px;">
      <span class="fw-bold">GRAND TOTAL KEWAJIBAN / TUNGGAKAN YANG HARUS DIBAYAR:</span>
      <span class="fs-5 fw-bold text-danger">Rp <?= number_format($grandTotalSisa, 0, ',', '.') ?></span>
    </div>
  </div>
<?php endif ?>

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

<script>
(function() {
    var btn = document.getElementById('btnKirimWa');
    if (!btn) return;
    var csrfName = '<?= csrf_token() ?>';
    var csrfHash = '<?= csrf_hash() ?>';
    btn.addEventListener('click', function() {
        var siswaId = this.dataset.id;
        var nama    = this.dataset.nama;
        if (!confirm('Kirim pesan WA tagihan tunggakan ke ' + nama + '?')) return;

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Mengirim...';

        fetch('<?= site_url('admin/finance/laporan/kirim-wa-tunggakan') ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: csrfName + '=' + encodeURIComponent(csrfHash) + '&siswa_id=' + siswaId
        })
        .then(r => r.json())
        .then(function(res) {
            if (res && res.csrf_hash) csrfHash = res.csrf_hash;
            alert(res.message);
        })
        .catch(function() {
            alert('Terjadi kesalahan saat mengirim permintaan.');
        })
        .finally(function() {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-whatsapp me-1"></i> Kirim WA Tagihan';
        });
    });
})();
</script>

<?= $this->endSection() ?>

