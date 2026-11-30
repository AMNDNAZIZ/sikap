<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($title) ?> - <?= esc(get_setting('school_name', 'ESPATA')) ?></title>
  
  <link rel="icon" type="image/png" href="<?= base_url('uploads/logo/' . get_setting('school_logo', 'espata.png')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  
  <style>
    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      background-color: #f8fafc;
      color: #1e293b;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }
    .header-bar {
      background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 100%);
      color: #ffffff;
      padding: 1.5rem 0;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    }
    .card-modern {
      background: #ffffff;
      border: 1px solid rgba(226, 232, 240, 0.9);
      border-radius: 16px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
      overflow: hidden;
    }
    .card-modern-header {
      background: #ffffff;
      padding: 1rem 1.25rem;
      border-bottom: 1px solid #e2e8f0;
      font-weight: 700;
    }
    .status-badge-paid {
      background-color: #dcfce7;
      color: #15803d;
      font-weight: 700;
      font-size: 0.75rem;
      padding: 0.35rem 0.65rem;
      border-radius: 9999px;
    }
    .status-badge-unpaid {
      background-color: #fee2e2;
      color: #b91c1c;
      font-weight: 700;
      font-size: 0.75rem;
      padding: 0.35rem 0.65rem;
      border-radius: 9999px;
    }
    .footer-bar {
      margin-top: auto;
      background-color: #ffffff;
      border-top: 1px solid #e2e8f0;
      padding: 1.25rem 0;
      font-size: 0.85rem;
      color: #64748b;
    }
  </style>
</head>
<body>

  <!-- Top Navigation Bar -->
  <header class="header-bar">
    <div class="container">
      <div class="d-flex align-items-center justify-content-between">
        <a href="<?= base_url('/') ?>" class="d-flex align-items-center gap-3 text-white text-decoration-none">
          <img src="<?= base_url('uploads/logo/' . get_setting('school_logo', 'espata.png')) ?>" alt="Logo" style="height: 44px; width: 44px; object-fit: contain;" onerror="this.src='<?= base_url('assets/img/logo.png') ?>'">
          <div>
            <div class="fw-bold fs-5 lh-1"><?= esc(get_setting('school_name', 'ESPATA')) ?></div>
            <small class="opacity-75">Portal Pengecekan Tagihan & Pembayaran SPP</small>
          </div>
        </a>
        <div>
          <a href="<?= base_url('/') ?>" class="btn btn-outline-light btn-sm rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
          </a>
        </div>
      </div>
    </div>
  </header>

  <!-- Main Content -->
  <main class="container py-4 flex-grow-1">
    <div class="row g-4">
      
      <!-- Kolom Kiri: Form Pencarian NIS & Petunjuk -->
      <div class="col-lg-4">
        <div class="card-modern mb-4">
          <div class="card-modern-header d-flex align-items-center gap-2 text-primary">
            <i class="bi bi-search"></i>
            <span>Cari Tagihan Siswa</span>
          </div>
          <div class="card-body p-4">
            <form method="get" action="<?= site_url('cek-tagihan') ?>">
              <div class="mb-3">
                <label for="nis" class="form-label fw-bold small text-muted">NOMOR INDUK SISWA (NIS)</label>
                <div class="input-group">
                  <span class="input-group-text bg-light border-end-0"><i class="bi bi-person-badge"></i></span>
                  <input type="text" name="nis" id="nis" class="form-control border-start-0" placeholder="Masukkan NIS..." value="<?= esc($nis ?? '') ?>" required autofocus autocomplete="off">
                </div>
                <div class="form-text small">Ketik NIS yang tercantum pada kartu pelajar siswa.</div>
              </div>

              <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary fw-semibold rounded-3 py-2">
                  <i class="bi bi-search me-1"></i> Cek Tagihan Sekarang
                </button>
                <?php if (!empty($nis)): ?>
                  <a href="<?= site_url('cek-tagihan') ?>" class="btn btn-light border fw-semibold rounded-3 py-2">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Pencarian
                  </a>
                <?php endif; ?>
              </div>
            </form>
          </div>
        </div>

        <!-- Info Rekening & Layanan Informasi -->
        <?php if (!empty($info_rekening) || !empty($info_call_center)): ?>
          <div class="card-modern">
            <div class="card-modern-header d-flex align-items-center gap-2 text-success">
              <i class="bi bi-credit-card-2-front"></i>
              <span>Informasi Rekening & Bantuan</span>
            </div>
            <div class="card-body p-4 small">
              <?php if (!empty($info_rekening)): ?>
                <div class="mb-3">
                  <div class="fw-bold text-dark mb-1"><i class="bi bi-bank me-1 text-primary"></i> Rekening Pembayaran Resmi:</div>
                  <div class="p-3 bg-light rounded-3 border font-monospace text-dark lh-base">
                    <?= nl2br(esc($info_rekening)) ?>
                  </div>
                </div>
              <?php endif; ?>

              <?php if (!empty($info_call_center)): ?>
                <div>
                  <div class="fw-bold text-dark mb-1"><i class="bi bi-telephone-inbound me-1 text-success"></i> Konfirmasi & Call Center:</div>
                  <div class="text-muted">
                    <?= esc($info_call_center) ?>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <!-- Kolom Kanan: Hasil Pencarian Tagihan -->
      <div class="col-lg-8">
        <?php if (!empty($notfound)): ?>
          <div class="card-modern p-4 text-center">
            <div class="d-inline-flex p-3 rounded-circle bg-warning bg-opacity-10 text-warning mb-3">
              <i class="bi bi-exclamation-triangle-fill fs-1"></i>
            </div>
            <h5 class="fw-bold">Data Siswa Tidak Ditemukan</h5>
            <p class="text-muted small mb-0">NIS <strong><?= esc($nis) ?></strong> tidak terdaftar dalam basis data siswa aktif sekolah kami. Silakan periksa kembali NIS yang dimasukkan atau hubungi bendahara sekolah.</p>
          </div>
        <?php elseif (!empty($siswa)): ?>
          
          <!-- Profil Siswa Card -->
          <div class="card-modern mb-4 border-top border-primary border-3">
            <div class="card-body p-4">
              <div class="row align-items-center">
                <div class="col-md-7">
                  <span class="badge bg-primary bg-opacity-10 text-primary mb-2">Profil Siswa</span>
                  <h4 class="fw-bold mb-1 text-dark"><?= esc($siswa['nama'] ?? $siswa['nama_lengkap'] ?? '') ?></h4>
                  <div class="text-muted small">
                    <span class="me-3"><i class="bi bi-card-text me-1"></i> NIS: <strong><?= esc($siswa['nis']) ?></strong></span>
                    <span><i class="bi bi-door-open me-1"></i> Kelas: <strong><?= esc($siswa['nama_kelas'] ?? '-') ?></strong></span>
                  </div>
                </div>
                <div class="col-md-5 text-md-end mt-3 mt-md-0">
                  <div class="small text-muted mb-1">Total Sisa Tagihan:</div>
                  <div class="fs-4 fw-bold <?= ($summary['sisa'] ?? 0) > 0 ? 'text-danger' : 'text-success' ?>">
                    <?= format_rupiah($summary['sisa'] ?? 0) ?>
                  </div>
                  <span class="badge <?= ($summary['sisa'] ?? 0) > 0 ? 'bg-danger' : 'bg-success' ?> rounded-pill">
                    <?= ($summary['sisa'] ?? 0) > 0 ? 'Belum Lunas' : 'Semua Lunas' ?>
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Tagihan SPP Bulanan -->
          <?php if (!empty($bulanan)): ?>
            <div class="card-modern mb-4">
              <div class="card-modern-header d-flex justify-content-between align-items-center">
                <span class="text-primary"><i class="bi bi-calendar-check me-2"></i>Tagihan SPP (Bulanan)</span>
              </div>
              <div class="card-body p-0">
                <?php foreach ($bulanan as $jb): ?>
                  <div class="p-3 bg-light border-bottom fw-bold d-flex justify-content-between align-items-center">
                    <div><?= esc($jb['nama']) ?></div>
                    <div class="small fw-normal">Sisa: <strong class="<?= ($jb['sisa'] > 0) ? 'text-danger' : 'text-success' ?>"><?= format_rupiah($jb['sisa']) ?></strong></div>
                  </div>
                  <div class="p-3">
                    <div class="row g-2">
                      <?php foreach ($jb['items'] as $item): ?>
                        <?php 
                          $isPaid = ($item['status'] === 'lunas' || $item['terbayar'] >= $item['jumlah']);
                          $bName = finance_month_name((int)$item['bulan']);
                        ?>
                        <div class="col-6 col-md-3">
                          <div class="p-2 rounded border text-center <?= $isPaid ? 'bg-success bg-opacity-10 border-success' : 'bg-white' ?>">
                            <div class="small fw-bold mb-1"><?= esc($bName) ?></div>
                            <div class="text-muted small mb-1"><?= format_rupiah($item['jumlah']) ?></div>
                            <span class="<?= $isPaid ? 'status-badge-paid' : 'status-badge-unpaid' ?>">
                              <?= $isPaid ? 'Lunas' : 'Belum' ?>
                            </span>
                          </div>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>

          <!-- Tagihan Non-Bulanan (Bebas) -->
          <?php if (!empty($bebas)): ?>
            <div class="card-modern mb-4">
              <div class="card-modern-header text-primary">
                <i class="bi bi-cash-stack me-2"></i>Tagihan Bebas / Non-Bulanan
              </div>
              <div class="card-body p-0">
                <div class="table-responsive">
                  <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light small">
                      <tr>
                        <th class="ps-3">Jenis Pembayaran</th>
                        <th class="text-end">Total Tagihan</th>
                        <th class="text-end">Telah Dibayar</th>
                        <th class="text-end">Sisa</th>
                        <th class="text-center pe-3">Status</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($bebas as $b): ?>
                        <tr>
                          <td class="ps-3 fw-semibold"><?= esc($b['nama']) ?></td>
                          <td class="text-end"><?= format_rupiah($b['total']) ?></td>
                          <td class="text-end text-success"><?= format_rupiah($b['dibayar']) ?></td>
                          <td class="text-end fw-bold <?= $b['sisa'] > 0 ? 'text-danger' : 'text-success' ?>"><?= format_rupiah($b['sisa']) ?></td>
                          <td class="text-center pe-3">
                            <span class="<?= $b['sisa'] <= 0 ? 'status-badge-paid' : 'status-badge-unpaid' ?>">
                              <?= $b['sisa'] <= 0 ? 'Lunas' : 'Kurang' ?>
                            </span>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          <?php endif; ?>

        <?php else: ?>
          <!-- Placeholder Panduan Awal -->
          <div class="card-modern p-4 text-center">
            <div class="d-inline-flex p-3 rounded-circle bg-primary bg-opacity-10 text-primary mb-3">
              <i class="bi bi-info-circle-fill fs-1"></i>
            </div>
            <h5 class="fw-bold">Pengecekan Pembayaran Siswa</h5>
            <p class="text-muted small mb-0">Silakan masukkan Nomor Induk Siswa (NIS) pada kotak pencarian di sebelah kiri untuk menampilkan rincian kewajiban SPP dan status pelunasan administrasi keuangan sekolah.</p>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </main>

  <!-- Footer -->
  <footer class="footer-bar text-center">
    <div class="container">
      &copy; <?= date('Y') ?> <strong><?= esc(get_setting('school_name', 'ESPATA')) ?></strong>. Seluruh hak cipta dilindungi.
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
