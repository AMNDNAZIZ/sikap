<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>
Migrator Data Bayaran ke ESPATA
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-fluid px-0">
  <div class="row align-items-center mb-3">
    <div class="col">
      <h4 class="mb-0 fw-bold"><?= esc($title) ?></h4>
      <div class="text-muted small">Peralatan pemindahan dan penyatuan data historis dari database aplikasi pembayaran terpisah (<code>/bayaran</code>) ke dalam ESPATA.</div>
    </div>
    <div class="col-auto">
      <a href="<?= site_url('admin/finance/dashboard') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Dashboard Keuangan
      </a>
    </div>
  </div>

  <?php if (session()->getFlashdata('message')): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
      <i class="bi bi-check-circle-fill me-2"></i><?= session()->getFlashdata('message') ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
      <i class="bi bi-exclamation-triangle-fill me-2"></i><?= session()->getFlashdata('error') ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <div class="alert alert-info border-0 shadow-sm rounded-4 mb-4" role="alert">
    <div class="d-flex">
      <i class="bi bi-info-circle-fill fs-4 me-3 text-info"></i>
      <div>
        <div class="fw-bold mb-1">Utilitas Migrasi Opsional</div>
        <div class="small">
          Halaman ini adalah <strong>alat bantu migrasi opsional</strong> bagi sekolah yang sebelumnya telah menggunakan aplikasi pembayaran terpisah (<code>bayaran</code> / <code>bayaranku</code>) dan ingin memindahkan data historis masa lalunya ke ESPATA.
          Jika sekolah Anda <strong>baru pertama kali menggunakan sistem pembayaran ini</strong>, Anda <strong>tidak perlu menjalankan migrasi ini</strong> dan dapat langsung mulai membuat pos bayar serta tarif tagihan melalui menu <a href="<?= site_url('admin/finance/jenis-bayar') ?>" class="alert-link">Jenis Bayar &amp; Tagihan</a>.
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4">
    <!-- Form Sumber Database & Konfirmasi -->
    <div class="col-lg-5">
      <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white py-3 fw-bold">
          <i class="bi bi-database-gear me-2 text-primary"></i>Konfigurasi Sumber Database
        </div>
        <div class="card-body p-4">
          <form method="get" class="mb-3">
            <div class="mb-3">
              <label class="form-label small fw-bold">Nama Database Sumber (MySQL) <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-hdd"></i></span>
                <input type="text" name="source_db" class="form-control font-monospace" value="<?= esc($source_db) ?>" placeholder="Contoh: bayaran atau u1234_bayaran" required>
              </div>
              <div class="form-text small">Nama database MySQL yang menyimpan data aplikasi bayaran sebelumnya.</div>
            </div>

            <!-- Accordion Pengaturan Tingkat Lanjut (Beda Host / Remote) -->
            <div class="accordion mb-3" id="accAdvanced">
              <div class="accordion-item border rounded-3 overflow-hidden">
                <h2 class="accordion-header">
                  <button class="accordion-button collapsed py-2 px-3 small fw-bold bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#collapseAdv">
                    <i class="bi bi-gear-fill me-2 text-primary"></i>Pengaturan Lanjutan (Beda Host / Remote)
                  </button>
                </h2>
                <div id="collapseAdv" class="accordion-collapse collapse <?= (!empty($config['host']) && $config['host'] !== 'localhost') ? 'show' : '' ?>" data-bs-parent="#accAdvanced">
                  <div class="accordion-body p-3 bg-white small">
                    <p class="text-muted small mb-2">Hanya diisi jika database bayaran berada di luar server lokal ESPATA:</p>
                    <div class="mb-2">
                      <label class="form-label small fw-semibold mb-1">Host Database Sumber</label>
                      <input type="text" name="source_host" class="form-control form-control-sm font-monospace" value="<?= esc($config['host'] ?? '') ?>" placeholder="localhost atau IP Remote (misal: 103.x.x.x)">
                    </div>
                    <div class="row g-2 mb-2">
                      <div class="col-8">
                        <label class="form-label small fw-semibold mb-1">Username DB Sumber</label>
                        <input type="text" name="source_user" class="form-control form-control-sm font-monospace" value="<?= esc($config['user'] ?? '') ?>" placeholder="Default: user ESPATA">
                      </div>
                      <div class="col-4">
                        <label class="form-label small fw-semibold mb-1">Port</label>
                        <input type="number" name="source_port" class="form-control form-control-sm font-monospace" value="<?= !empty($config['port']) ? (int)$config['port'] : 3306 ?>" placeholder="3306">
                      </div>
                    </div>
                    <div class="mb-1">
                      <label class="form-label small fw-semibold mb-1">Password DB Sumber</label>
                      <input type="password" name="source_pass" class="form-control form-control-sm font-monospace" value="<?= esc($config['pass'] ?? '') ?>" placeholder="Default: password ESPATA">
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <button class="btn btn-primary w-100 rounded-pill fw-bold" type="submit">
              <i class="bi bi-arrow-repeat me-1"></i> Uji Koneksi &amp; Cek Data
            </button>
          </form>

          <hr>

          <?php if (!empty($preview['success'])): ?>
            <form method="post" action="<?= site_url('admin/finance/migrator/execute') ?>" onsubmit="return confirm('Apakah Anda yakin ingin memulai proses migrasi data dari database <?= esc($source_db) ?> ke database ESPATA?')">
              <?= csrf_field() ?>
              <input type="hidden" name="source_db" value="<?= esc($source_db) ?>">
              <input type="hidden" name="source_host" value="<?= esc($config['host'] ?? '') ?>">
              <input type="hidden" name="source_user" value="<?= esc($config['user'] ?? '') ?>">
              <input type="hidden" name="source_pass" value="<?= esc($config['pass'] ?? '') ?>">
              <input type="hidden" name="source_port" value="<?= esc($config['port'] ?? 3306) ?>">

              <div class="alert alert-info border-0 shadow-sm p-3 mb-3 small rounded-3">
                <div class="fw-bold mb-1"><i class="bi bi-shield-check me-1 text-primary"></i> Mode Sinkronisasi Cerdas Berbasis ID Sumber:</div>
                <div class="text-muted">Setiap data dari <code><?= esc($source_db) ?></code> kini dilacak secara permanen dengan <code>source_id</code>. Anda dapat menjalankan sinkronisasi berulang kapan saja tanpa risiko data ganda, termasuk bila ada perubahan/revisi atau penghapusan data di aplikasi sumber.</div>
              </div>

              <?php $recommendFreshImport = !empty($preview['has_excess_duplicates']) || !empty($preview['needs_clean_reimport']); ?>
              <?php if ($recommendFreshImport): ?>
                <div class="alert alert-danger border-0 shadow-sm p-3 mb-3 small rounded-3">
                  <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-1"></i> Direkomendasikan 1x Pembersihan &amp; Penyelarasan Ulang (Fresh Import)!</div>
                  <div>
                    <?php if (!empty($preview['has_excess_duplicates'])): ?>
                      Terdeteksi kelebihan/duplikasi data dari migrasi terdahulu pada tabel perbandingan di kanan.
                    <?php else: ?>
                      Terdeteksi data tagihan bulanan dari migrasi lama yang belum terikat <code>source_id</code> &amp; konversi bulan kalender (Juli–Juni).
                    <?php endif; ?>
                    Silakan biarkan opsi <strong>Fresh Import</strong> tercentang <strong>satu kali ini saja</strong> agar seluruh urutan bulan (Juli–Juni) dan ID Sumber kembali 100% bersih dan akurat.
                  </div>
                </div>
              <?php endif; ?>

              <div class="form-check p-3 bg-danger bg-opacity-10 border border-danger border-opacity-25 rounded-3 mb-3">
                <input class="form-check-input ms-0 me-2" type="checkbox" name="truncate_first" id="checkTruncate" value="1" <?= $recommendFreshImport ? 'checked' : '' ?>>
                <label class="form-check-label small fw-bold text-danger" for="checkTruncate">
                  Opsi Khusus: Kosongkan Data Keuangan ESPATA Terlebih Dahulu (Fresh Import)
                </label>
                <div class="text-danger small mt-1">Gunakan opsi ini jika terdeteksi data duplikat dari migrasi terdahulu atau ingin mereset total data keuangan agar 100% identik dengan sumber. Jika kondisi sudah bersih, biarkan tidak dicentang agar sinkronisasi berjalan aman tanpa menghapus data ESPATA.</div>
              </div>

              <div class="d-grid">
                <button type="submit" class="btn btn-success py-2 fw-bold rounded-pill">
                  <i class="bi bi-play-circle-fill me-1"></i> Mulai Eksekusi Migrasi Data
                </button>
              </div>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Ringkasan Hasil Pengecekan / Preview -->
    <div class="col-lg-7">
      <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white py-3 fw-bold">
          <i class="bi bi-clipboard-data me-2 text-primary"></i>Status Pengecekan &amp; Pemetaan Data
        </div>
        <div class="card-body p-4">
          <?php if (empty($preview['success'])): ?>
            <div class="text-center py-5">
              <i class="bi bi-database-x fs-1 text-warning mb-2"></i>
              <h5 class="fw-bold">Database Tidak Ditemukan / Gagal Terhubung</h5>
              <p class="text-muted small mb-0"><?= esc($preview['message'] ?? 'Periksa nama database dan kredensial MySQL Anda.') ?></p>
            </div>
          <?php else: ?>
            <div class="alert alert-success border-0 shadow-sm mb-4">
              <i class="bi bi-check-circle-fill me-2"></i>Database <strong><?= esc($source_db) ?></strong> terdeteksi valid dan siap dimigrasikan ke ESPATA.
            </div>

            <h6 class="fw-bold mb-2">1. Pemetaan Entitas Kunci</h6>
            <table class="table table-sm table-bordered align-middle mb-4">
              <thead class="table-light small">
                <tr>
                  <th>Entitas</th>
                  <th class="text-center">Total di Sumber</th>
                  <th class="text-center">Cocok di ESPATA</th>
                  <th class="text-center">Status</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td>Siswa (Kesesuaian NIS)</td>
                  <td class="text-center fw-semibold"><?= (int)$preview['total_students'] ?></td>
                  <td class="text-center text-success fw-bold"><?= (int)$preview['matched_students'] ?></td>
                  <td class="text-center">
                    <?php if ($preview['unmatched_students'] == 0): ?>
                      <span class="badge bg-success">100% Cocok</span>
                    <?php else: ?>
                      <span class="badge bg-warning text-dark"><?= (int)$preview['unmatched_students'] ?> Belum Ada di ESPATA</span>
                    <?php endif; ?>
                  </td>
                </tr>
                <tr>
                  <td>Tahun Ajaran (Nama)</td>
                  <td class="text-center fw-semibold"><?= (int)$preview['total_tas'] ?></td>
                  <td class="text-center text-success fw-bold"><?= (int)$preview['matched_tas'] ?></td>
                  <td class="text-center">
                    <span class="badge bg-info">Otomatis Disesuaikan</span>
                  </td>
                </tr>
                <tr>
                  <td>Penempatan Kelas Lampau (Kelas Siswa)</td>
                  <td class="text-center fw-semibold"><?= (int)($preview['count_kelas_siswa'] ?? 0) ?></td>
                  <td class="text-center text-success fw-bold"><?= (int)($preview['count_kelas_siswa'] ?? 0) ?></td>
                  <td class="text-center">
                    <span class="badge bg-success">Siap Dimigrasikan</span>
                  </td>
                </tr>
              </tbody>
            </table>

            <h6 class="fw-bold mb-2">2. Perbandingan Data Sumber (<code><?= esc($source_db) ?></code>) vs ESPATA Saat Ini</h6>
            <div class="table-responsive">
              <table class="table table-sm table-bordered align-middle mb-3">
                <thead class="table-light small">
                  <tr>
                    <th>Entitas / Tabel</th>
                    <th class="text-end">Sumber (<code><?= esc($source_db) ?></code>)</th>
                    <th class="text-end">ESPATA Saat Ini</th>
                    <th class="text-center">Status</th>
                  </tr>
                </thead>
                <tbody class="small">
                  <?php
                    $compareRows = [
                        [
                            'label'   => 'Pos Bayar',
                            'srcCnt'  => (int) ($preview['count_pos'] ?? 0),
                            'tgtCnt'  => (int) ($preview['target_count_pos'] ?? 0),
                            'hasSum'  => false,
                        ],
                        [
                            'label'   => 'Jenis Bayar',
                            'srcCnt'  => (int) ($preview['count_jenis'] ?? 0),
                            'tgtCnt'  => (int) ($preview['target_count_jenis'] ?? 0),
                            'hasSum'  => false,
                        ],
                        [
                            'label'   => 'Tagihan Siswa',
                            'srcCnt'  => (int) ($preview['count_tagihan'] ?? 0),
                            'tgtCnt'  => (int) ($preview['target_count_tagihan'] ?? 0),
                            'hasSum'  => true,
                            'srcSum'  => (float) ($preview['sum_tagihan'] ?? 0),
                            'tgtSum'  => (float) ($preview['target_sum_tagihan'] ?? 0),
                        ],
                        [
                            'label'   => 'Pembayaran Siswa',
                            'srcCnt'  => (int) ($preview['count_bayar'] ?? 0),
                            'tgtCnt'  => (int) ($preview['target_count_bayar'] ?? 0),
                            'hasSum'  => true,
                            'srcSum'  => (float) ($preview['sum_bayar'] ?? 0),
                            'tgtSum'  => (float) ($preview['target_sum_bayar'] ?? 0),
                        ],
                        [
                            'label'   => 'Arus Kas Pos (Saldo)',
                            'srcCnt'  => (int) ($preview['count_tx_pos'] ?? 0),
                            'tgtCnt'  => (int) ($preview['target_count_tx_pos'] ?? 0),
                            'hasSum'  => true,
                            'srcSum'  => (float) ($preview['sum_tx_saldo'] ?? 0),
                            'tgtSum'  => (float) ($preview['target_sum_tx_saldo'] ?? 0),
                        ],
                        [
                            'label'   => 'Kasbon Pegawai',
                            'srcCnt'  => (int) ($preview['count_kasbon'] ?? 0),
                            'tgtCnt'  => (int) ($preview['target_count_kasbon'] ?? 0),
                            'hasSum'  => true,
                            'srcSum'  => (float) ($preview['sum_kasbon'] ?? 0),
                            'tgtSum'  => (float) ($preview['target_sum_kasbon'] ?? 0),
                        ],
                        [
                            'label'   => 'Angsuran Kasbon',
                            'srcCnt'  => (int) ($preview['count_kasbon_bayar'] ?? 0),
                            'tgtCnt'  => (int) ($preview['target_count_kasbon_bayar'] ?? 0),
                            'hasSum'  => false,
                        ],
                    ];
                  ?>
                  <?php foreach ($compareRows as $cr): ?>
                    <?php
                      $cntMatch = ($cr['srcCnt'] === $cr['tgtCnt']);
                      $sumMatch = !$cr['hasSum'] || (abs($cr['srcSum'] - $cr['tgtSum']) < 0.01);
                      $isExcess = ($cr['tgtCnt'] > $cr['srcCnt']);
                    ?>
                    <tr>
                      <td class="fw-semibold"><?= esc($cr['label']) ?></td>
                      <td class="text-end">
                        <div class="fw-semibold"><?= number_format($cr['srcCnt'], 0, ',', '.') ?> baris</div>
                        <?php if ($cr['hasSum']): ?>
                          <div class="text-muted"><?= esc(format_rupiah($cr['srcSum'])) ?></div>
                        <?php endif; ?>
                      </td>
                      <td class="text-end">
                        <div class="fw-semibold <?= $isExcess ? 'text-danger' : '' ?>"><?= number_format($cr['tgtCnt'], 0, ',', '.') ?> baris</div>
                        <?php if ($cr['hasSum']): ?>
                          <div class="<?= !$sumMatch ? 'text-danger fw-semibold' : 'text-muted' ?>"><?= esc(format_rupiah($cr['tgtSum'])) ?></div>
                        <?php endif; ?>
                      </td>
                      <td class="text-center">
                        <?php if ($cr['tgtCnt'] === 0 && $cr['srcCnt'] > 0): ?>
                          <span class="badge bg-secondary">Belum Dimigrasikan</span>
                        <?php elseif ($isExcess): ?>
                          <span class="badge bg-danger">Kelebihan / Dobel (+<?= number_format($cr['tgtCnt'] - $cr['srcCnt'], 0, ',', '.') ?>)</span>
                        <?php elseif ($cntMatch && $sumMatch): ?>
                          <span class="badge bg-success">100% Sama</span>
                        <?php elseif ($cr['tgtCnt'] < $cr['srcCnt']): ?>
                          <span class="badge bg-warning text-dark">Perlu Sinkron (<?= number_format($cr['srcCnt'] - $cr['tgtCnt'], 0, ',', '.') ?> baru)</span>
                        <?php else: ?>
                          <span class="badge bg-warning text-dark">Selisih Nominal</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Panduan Produksi Online -->
  <div class="card border-0 shadow-sm rounded-4 mt-4">
    <div class="card-header bg-white py-3 fw-bold">
      <i class="bi bi-cloud-check text-primary me-2"></i>Panduan Penanganan Saat Kedua Aplikasi Sudah Online di Server / Hosting
    </div>
    <div class="card-body p-4">
      <div class="row g-4">
        <div class="col-md-6 border-end">
          <h6 class="fw-bold text-dark"><i class="bi bi-server me-2 text-success"></i>Skenario 1: Satu Server / Akun cPanel yang Sama</h6>
          <p class="small text-muted mb-2">
            Jika ESPATA dan Bayaran berada di hosting yang sama (misalnya ESPATA di domain utama dan Bayaran di subdomain atau subfolder):
          </p>
          <ol class="small text-muted ps-3 mb-0">
            <li class="mb-1">Buka cPanel hosting Anda, masuk ke menu <strong>MySQL® Databases</strong>.</li>
            <li class="mb-1">Pada bagian <strong>Add User To Database</strong>, pilih User Database ESPATA dan arahkan ke Database Bayaran, lalu beri tanda centang <em>ALL PRIVILEGES</em>.</li>
            <li>Di halaman migrator ini, Anda cukup memasukkan <strong>Nama Database Sumber</strong> (misal: <code>u123_bayaran</code>) dan klik <strong>Uji Koneksi &amp; Cek Data</strong> tanpa perlu mengisi host/port/password tambahan.</li>
          </ol>
        </div>
        <div class="col-md-6">
          <h6 class="fw-bold text-dark"><i class="bi bi-cloud-arrow-down me-2 text-primary"></i>Skenario 2: Beda Server / Hosting Terpisah</h6>
          <p class="small text-muted mb-2">
            Jika aplikasi Bayaran lama berada di hosting lama yang berbeda server dengan ESPATA:
          </p>
          <div class="bg-light p-3 rounded-3 small">
            <div class="fw-bold text-success mb-1"><i class="bi bi-star-fill me-1"></i>Metode Terbaik &amp; Paling Direkomendasikan (Export-Import SQL):</div>
            <ol class="ps-3 mb-2 text-muted">
              <li>Export / Backup database Bayaran lama dari phpMyAdmin server lama menjadi file <code>.sql</code>.</li>
              <li>Di cPanel hosting ESPATA baru, buat database sementara (misal: <code>bayaran_temp</code>) lalu import file <code>.sql</code> tersebut.</li>
              <li>Ketikkan nama database <code>bayaran_temp</code> pada form migrator ini dan jalankan migrasi. Setelah selesai dan tervalidasi, database sementara tersebut dapat dihapus.</li>
            </ol>
            <div class="text-muted small border-top pt-2">
              <em>Alternatif Remote:</em> Anda juga dapat memasukkan IP Host remote pada <strong>Pengaturan Lanjutan</strong>, dengan catatan IP server ESPATA telah diizinkan pada menu <em>Remote MySQL</em> cPanel server lama.
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
