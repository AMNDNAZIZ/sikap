<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid px-4 pb-5">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
      <h1 class="mt-4 fw-bold"><i class="bi bi-exclamation-octagon text-danger me-2"></i>Rekapitulasi Tunggakan &amp; Gateway WhatsApp</h1>
      <p class="text-muted mb-0">Pantau akumulasi tunggakan siswa s.d. bulan berjalan dan kirim notifikasi pengingat via WhatsApp.</p>
    </div>
  </div>

  <?= $this->include('admin/finance/laporan/_nav') ?>

<div class="card shadow-sm border-0 rounded-4">
    <div class="card-header bg-white py-3 fw-bold">
        <i class="bi bi-funnel me-2 text-primary"></i>Filter Kelas &amp; Batas Bulan Tunggakan
    </div>
    <div class="card-body">
        <form method="get" class="row g-3 mb-4">
            <div class="col-md-5">
                <label class="form-label">Pilih Kelas</label>
                <select name="kelas_id" class="form-select" required>
                    <option value="">Pilih Kelas</option>
                    <?php foreach ($kelas as $k): ?>
                        <option value="<?= $k['id'] ?>" <?= $filter['kelas_id'] == $k['id'] ? 'selected' : '' ?>>
                            <?= esc($k['name'] ?? ($k['nama_kelas'] ?? '')) ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Sampai Bulan</label>
                <select name="sampai_bulan" class="form-select" required>
                    <?php
                    $months = ['Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni'];
                    foreach ($months as $idx => $m): ?>
                        <option value="<?= $idx + 1 ?>" <?= $filter['sampai_bulan'] == ($idx + 1) ? 'selected' : '' ?>>
                            <?= $m ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search me-1"></i> Tampilkan
                </button>
            </div>
        </form>

        <?php if ($filter['kelas_id']): ?>
            <div class="d-flex justify-content-end mb-3">
                <a href="<?= site_url("admin/finance/laporan/rekap-tunggakan/print?kelas_id={$filter['kelas_id']}&sampai_bulan={$filter['sampai_bulan']}") ?>"
                    class="btn btn-warning" target="_blank">
                    <i class="bi bi-printer me-1"></i> Cetak Rekap
                </a>
            </div>

            <!-- Toolbar Kirim WA Massal -->
            <div class="d-flex flex-wrap gap-2 align-items-center mb-3" id="toolbar-wa-massal">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-pilih-semua">
                    <i class="bi bi-check-all me-1"></i> Pilih Semua
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-batal-pilih">
                    <i class="bi bi-square me-1"></i> Batal Pilih
                </button>
                <button type="button" class="btn btn-success btn-sm" id="btn-kirim-wa-massal" disabled>
                    <i class="bi bi-whatsapp me-1"></i> Kirim WA ke yang Dipilih (<span id="jumlah-terpilih">0</span>)
                </button>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light text-center small fw-bold">
                        <tr>
                            <th style="width: 40px;"><i class="bi bi-check2-square"></i></th>
                            <th style="width: 50px;">NO</th>
                            <th style="width: 120px;">NIS</th>
                            <th>NAMA SISWA</th>
                            <?php foreach ($posList as $pos): ?>
                                <th><?= esc(strtoupper($pos['nama_pos'])) ?></th>
                                <?php if (!empty($pos['is_bulanan'])): ?>
                                    <th style="width: 60px;">BLN</th>
                                <?php endif ?>
                            <?php endforeach ?>
                            <th>TOTAL</th>
                            <th style="width: 80px;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $totalCols = 4 + count($posList);
                        foreach ($posList as $p) {
                            if (!empty($p['is_bulanan'])) $totalCols++;
                        }
                        ?>
                        <?php if (empty($data)): ?>
                            <tr>
                                <td colspan="<?= $totalCols ?>" class="text-center py-4 text-muted">Tidak ada data tunggakan untuk filter ini.</td>
                            </tr>
                        <?php else: ?>
                            <?php
                            $no = 1;
                            $totalsPerPos = [];
                            foreach ($posList as $pos) {
                                $totalsPerPos[$pos['id']] = 0;
                            }
                            $grandTotalAll = 0;
                            ?>
                            <?php foreach ($data as $row): ?>
                                <?php $grandTotalAll += $row['total']; ?>
                                <tr>
                                    <td class="text-center">
                                        <input type="checkbox" class="cb-siswa form-check-input"
                                            value="<?= $row['id'] ?>"
                                            <?= empty($row['no_wa']) ? 'disabled title="No. WA belum diisi"' : '' ?>>
                                    </td>
                                    <td class="text-center">
                                        <?= $no++ ?>
                                    </td>
                                    <td class="text-center">
                                        <?= esc($row['nis']) ?>
                                    </td>
                                    <td>
                                        <?= esc($row['nama']) ?>
                                    </td>
                                    <?php foreach ($posList as $pos): ?>
                                        <?php
                                        $pId = $pos['id'];
                                        $sisaPos = $row['pos'][$pId]['sisa'] ?? 0;
                                        $totalsPerPos[$pId] += $sisaPos;
                                        ?>
                                        <td class="text-end text-nowrap">
                                            <?= number_format($sisaPos, 0, ',', '.') ?>
                                        </td>
                                        <?php if (!empty($pos['is_bulanan'])): ?>
                                            <td class="text-center">
                                                <?= $row['pos'][$pId]['bulan_count'] ?? 0 ?>
                                            </td>
                                        <?php endif ?>
                                    <?php endforeach ?>
                                    <td class="text-end text-nowrap fw-bold">
                                        <?= number_format($row['total'], 0, ',', '.') ?>
                                    </td>
                                    <td class="text-center">
                                        <a href="<?= site_url("admin/finance/laporan/rekap-tunggakan/print-siswa?id={$row['id']}&sampai_bulan={$filter['sampai_bulan']}") ?>"
                                            class="btn btn-sm btn-outline-primary" target="_blank" title="Cetak Surat Tunggakan">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                        <button
                                            class="btn btn-sm btn-outline-success btn-kirim-wa"
                                            <?= empty($row['no_wa']) ? 'disabled title="No. WA belum diisi"' : 'title="Kirim WA Tagihan"' ?>
                                            data-id="<?= $row['id'] ?>"
                                            data-nama="<?= esc($row['nama']) ?>">
                                            <i class="bi bi-whatsapp"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                            <tr class="table-light fw-bold text-end">
                                <td></td>
                                <td colspan="3" class="text-center">TOTAL KESELURUHAN</td>
                                <?php foreach ($posList as $pos): ?>
                                    <td>
                                        <?= number_format($totalsPerPos[$pos['id']], 0, ',', '.') ?>
                                    </td>
                                    <?php if (!empty($pos['is_bulanan'])): ?>
                                        <td></td>
                                    <?php endif ?>
                                <?php endforeach ?>
                                <td>
                                    <?= number_format($grandTotalAll, 0, ',', '.') ?>
                                </td>
                                <td></td>
                            </tr>
                        <?php endif ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </div>
</div>

<!-- Modal Progress Kirim WA Massal -->
<div class="modal fade" id="modalKirimWa" tabindex="-1" aria-labelledby="modalKirimWaLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalKirimWaLabel"><i class="bi bi-whatsapp me-2 text-success"></i>Mengirim WA Tagihan...</h5>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span id="wa-progress-label">Memproses...</span>
                        <span id="wa-progress-pct">0%</span>
                    </div>
                    <div class="progress">
                        <div class="progress-bar progress-bar-striped progress-bar-animated" id="wa-progress-bar" role="progressbar" style="width: 0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
                <div id="wa-progress-log" class="small" style="max-height: 300px; overflow-y: auto;"></div>
            </div>
            <div class="modal-footer">
                <div id="wa-ringkasan" class="me-auto fw-bold text-muted small"></div>
                <button type="button" class="btn btn-secondary" id="btn-tutup-modal" data-bs-dismiss="modal" disabled>Tutup</button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function() {
    // Ambil nilai PHP di section scripts — CI4 memproses sections dalam 1 pass
    // sehingga variabel PHP tetap tersedia di sini
    var URL_PER_SISWA = '<?= site_url("admin/finance/laporan/kirim-wa-tunggakan") ?>';
    var URL_MASSAL    = '<?= site_url("admin/finance/laporan/kirim-wa-massal") ?>';
    var CSRF_NAME     = '<?= csrf_token() ?>';
    var CSRF_HASH     = '<?= csrf_hash() ?>';
    var SAMPAI_BULAN  = <?= (int)($filter['sampai_bulan'] ?? 12) ?>;

    function init() {
        // === Kirim WA per-siswa ===
        document.querySelectorAll('.btn-kirim-wa').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var siswaId = this.dataset.id;
                var nama    = this.dataset.nama;
                if (!confirm('Kirim pesan WA tagihan tunggakan ke ' + nama + '?')) return;

                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

                var body = CSRF_NAME + '=' + encodeURIComponent(CSRF_HASH)
                         + '&siswa_id=' + siswaId
                         + '&sampai_bulan=' + SAMPAI_BULAN;

                fetch(URL_PER_SISWA, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: body
                })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res && res.csrf_hash) CSRF_HASH = res.csrf_hash;
                    alert(res.message);
                })
                .catch(function() { alert('Terjadi kesalahan saat mengirim permintaan.'); })
                .finally(function() {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="bi bi-whatsapp"></i>';
                });
            });
        });

        // === Checkbox massal ===
        function updateJumlahTerpilih() {
            var checked = document.querySelectorAll('.cb-siswa:checked').length;
            var el = document.getElementById('jumlah-terpilih');
            var btnMassal = document.getElementById('btn-kirim-wa-massal');
            if (el) el.textContent = checked;
            if (btnMassal) btnMassal.disabled = (checked === 0);
        }

        var btnPilihSemua  = document.getElementById('btn-pilih-semua');
        var btnBatalPilih  = document.getElementById('btn-batal-pilih');
        var btnKirimMassal = document.getElementById('btn-kirim-wa-massal');

        if (btnPilihSemua) {
            btnPilihSemua.addEventListener('click', function() {
                document.querySelectorAll('.cb-siswa:not(:disabled)').forEach(function(cb) {
                    cb.checked = true;
                });
                updateJumlahTerpilih();
            });
        }

        if (btnBatalPilih) {
            btnBatalPilih.addEventListener('click', function() {
                document.querySelectorAll('.cb-siswa').forEach(function(cb) {
                    cb.checked = false;
                });
                updateJumlahTerpilih();
            });
        }

        document.querySelectorAll('.cb-siswa').forEach(function(cb) {
            cb.addEventListener('change', updateJumlahTerpilih);
        });

        // === Kirim WA Massal ===
        if (btnKirimMassal) {
            btnKirimMassal.addEventListener('click', function() {
                var ids = [];
                document.querySelectorAll('.cb-siswa:checked').forEach(function(cb) {
                    ids.push(parseInt(cb.value));
                });

                if (ids.length === 0) {
                    alert('Pilih minimal satu siswa terlebih dahulu.');
                    return;
                }
                if (!confirm('Kirim WA tagihan tunggakan ke ' + ids.length + ' siswa yang dipilih?')) return;

                document.getElementById('wa-progress-log').innerHTML = '';
                document.getElementById('wa-ringkasan').textContent  = '';
                document.getElementById('wa-progress-pct').textContent   = '0%';
                document.getElementById('wa-progress-label').textContent = 'Memproses...';
                document.getElementById('btn-tutup-modal').disabled = true;

                var progressBar = document.getElementById('wa-progress-bar');
                progressBar.className = 'progress-bar progress-bar-striped progress-bar-animated';
                progressBar.style.width = '100%';

                var modalEl = document.getElementById('modalKirimWa');
                var modal   = bootstrap.Modal.getOrCreateInstance(modalEl);
                modal.show();

                var payload = { siswa_ids: ids, sampai_bulan: SAMPAI_BULAN };
                payload[CSRF_NAME] = CSRF_HASH;

                fetch(URL_MASSAL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(payload)
                })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res && res.csrf_hash) CSRF_HASH = res.csrf_hash;
                    var log = document.getElementById('wa-progress-log');
                    if (res.detail && res.detail.length > 0) {
                        res.detail.forEach(function(item) {
                            var icon   = item.status === 'terkirim' ? '✅' : (item.status === 'dilewati' ? '⏭️' : '❌');
                            var alasan = item.alasan ? ' <span class="text-muted small">(' + item.alasan + ')</span>' : '';
                            var el = document.createElement('div');
                            el.innerHTML = icon + ' ' + item.nama + alasan;
                            log.appendChild(el);
                        });
                    }

                    progressBar.classList.remove('progress-bar-animated');
                    progressBar.classList.add((res.gagal || 0) > 0 ? 'bg-warning' : 'bg-success');
                    document.getElementById('wa-progress-pct').textContent   = '100%';
                    document.getElementById('wa-progress-label').textContent = 'Selesai';

                    var dilewati = res.dilewati || 0;
                    var ringkasan = 'Terkirim: ' + (res.terkirim || 0) + ' / Gagal: ' + (res.gagal || 0);
                    if (dilewati > 0) ringkasan += ' / Dilewati: ' + dilewati;
                    ringkasan += ' — dari ' + (res.total || 0) + ' siswa dipilih';
                    document.getElementById('wa-ringkasan').textContent = ringkasan;
                })
                .catch(function() {
                    document.getElementById('wa-progress-log').innerHTML =
                        '<span class="text-danger">Terjadi kesalahan saat mengirim permintaan.</span>';
                    progressBar.classList.remove('progress-bar-animated');
                    progressBar.classList.add('bg-danger');
                })
                .finally(function() {
                    document.getElementById('btn-tutup-modal').disabled = false;
                });
            });
        }
    } // end init()

    // Pastikan Bootstrap sudah tersedia sebelum init
    if (typeof bootstrap !== 'undefined') {
        init();
    } else {
        // Fallback: tunggu sampai Bootstrap JS selesai dimuat
        window.addEventListener('load', init);
    }

})();
</script>
<?= $this->endSection() ?>

