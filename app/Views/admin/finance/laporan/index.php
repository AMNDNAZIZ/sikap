<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid px-4 pb-5">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
      <h1 class="mt-4 fw-bold"><i class="bi bi-file-earmark-bar-graph text-primary me-2"></i>Pusat Laporan Keuangan &amp; SPP</h1>
      <p class="text-muted mb-0">Direktori terpadu seluruh modul pelaporan transaksi kas, buku tagihan siswa, rekapitulasi tunggakan, dan bagi hasil Yayasan.</p>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= base_url('admin/finance/pembayaran') ?>" class="btn btn-primary rounded-pill px-3">
        <i class="bi bi-cash-coin me-1"></i> Kasir Pembayaran
      </a>
      <a href="<?= base_url('admin/finance/dashboard') ?>" class="btn btn-outline-secondary rounded-pill px-3">
        <i class="bi bi-speedometer2 me-1"></i> Dashboard
      </a>
    </div>
  </div>

  <?= $this->include('admin/finance/laporan/_nav') ?>

  <!-- Ringkasan Statistik Laporan -->
  <div class="row g-3 mb-4">
    <div class="col-md-3">
      <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
        <div class="d-flex align-items-center">
          <div class="rounded-circle bg-success bg-opacity-10 p-3 text-success me-3">
            <i class="bi bi-wallet2 fs-4"></i>
          </div>
          <div>
            <div class="text-muted small fw-semibold">Penerimaan Bulan Ini</div>
            <div class="fs-5 fw-bold text-success"><?= esc(format_rupiah($sumBulanIni ?? 0)) ?></div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
        <div class="d-flex align-items-center">
          <div class="rounded-circle bg-primary bg-opacity-10 p-3 text-primary me-3">
            <i class="bi bi-journal-text fs-4"></i>
          </div>
          <div>
            <div class="text-muted small fw-semibold">Total Tagihan Terbit (TA Aktif)</div>
            <div class="fs-5 fw-bold text-dark"><?= esc(format_rupiah($totalTagihan ?? 0)) ?></div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
        <div class="d-flex align-items-center">
          <div class="rounded-circle bg-info bg-opacity-10 p-3 text-info me-3">
            <i class="bi bi-check-circle-fill fs-4"></i>
          </div>
          <div>
            <div class="text-muted small fw-semibold">Total Kas Terbayar</div>
            <div class="fs-5 fw-bold text-primary"><?= esc(format_rupiah($totalTerbayar ?? 0)) ?></div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
        <div class="d-flex align-items-center">
          <div class="rounded-circle bg-danger bg-opacity-10 p-3 text-danger me-3">
            <i class="bi bi-exclamation-triangle-fill fs-4"></i>
          </div>
          <div>
            <div class="text-muted small fw-semibold">Sisa Tunggakan Tagihan</div>
            <div class="fs-5 fw-bold text-danger"><?= esc(format_rupiah($totalTunggakan ?? 0)) ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Direktori Modul Laporan -->
  <h5 class="fw-bold mb-3"><i class="bi bi-grid-3x3-gap-fill text-primary me-2"></i>Pilihan Kategori Laporan Tersedia</h5>
  <div class="row g-3">
    <!-- 1. Harian -->
    <div class="col-md-4">
      <div class="card border-0 shadow-sm rounded-4 h-100 p-4 transition-hover bg-white">
        <div class="d-flex align-items-center mb-3">
          <span class="badge bg-primary bg-opacity-10 text-primary p-2 rounded-3 me-2 fs-5"><i class="bi bi-calendar-day"></i></span>
          <h6 class="fw-bold mb-0">Penerimaan Kas Harian</h6>
        </div>
        <p class="text-muted small mb-4 flex-grow-1">
          Laporan penerimaan transaksi kasir per tanggal kalender spesifik. Menampilkan rincian siswa, jenis pos, kuitansi, cetak formulir, dan ekspor Excel.
        </p>
        <a href="<?= base_url('admin/finance/laporan/harian') ?>" class="btn btn-outline-primary rounded-pill w-100 fw-bold btn-sm">
          <i class="bi bi-arrow-right-circle me-1"></i> Buka Laporan Harian
        </a>
      </div>
    </div>

    <!-- 2. Periode -->
    <div class="col-md-4">
      <div class="card border-0 shadow-sm rounded-4 h-100 p-4 transition-hover bg-white">
        <div class="d-flex align-items-center mb-3">
          <span class="badge bg-success bg-opacity-10 text-success p-2 rounded-3 me-2 fs-5"><i class="bi bi-calendar-range"></i></span>
          <h6 class="fw-bold mb-0">Penerimaan Kas per Periode</h6>
        </div>
        <p class="text-muted small mb-4 flex-grow-1">
          Rekapitulasi transaksi pembayaran kasir dalam rentang tanggal fleksibel (tanggal awal s.d. akhir) per kelas atau semua kelas lengkap dengan ekspor.
        </p>
        <a href="<?= base_url('admin/finance/laporan/periode') ?>" class="btn btn-outline-success rounded-pill w-100 fw-bold btn-sm">
          <i class="bi bi-arrow-right-circle me-1"></i> Buka Laporan Periode
        </a>
      </div>
    </div>

    <!-- 3. Rekap Tagihan Kelas -->
    <div class="col-md-4">
      <div class="card border-0 shadow-sm rounded-4 h-100 p-4 transition-hover bg-white">
        <div class="d-flex align-items-center mb-3">
          <span class="badge bg-info bg-opacity-10 text-info p-2 rounded-3 me-2 fs-5"><i class="bi bi-file-earmark-ruled"></i></span>
          <h6 class="fw-bold mb-0">Rekapitulasi Tagihan per Kelas</h6>
        </div>
        <p class="text-muted small mb-4 flex-grow-1">
          Ringkasan status pelunasan seluruh siswa per kelas (Total Tagihan, Terbayar, Sisa, Status Lunas/Belum) dengan fitur cetak dan ekspor Excel per kelas.
        </p>
        <a href="<?= base_url('admin/finance/laporan/tagihan') ?>" class="btn btn-outline-info rounded-pill w-100 fw-bold btn-sm">
          <i class="bi bi-arrow-right-circle me-1"></i> Buka Rekap Tagihan
        </a>
      </div>
    </div>

    <!-- 4. Filter Detail Tagihan -->
    <div class="col-md-4">
      <div class="card border-0 shadow-sm rounded-4 h-100 p-4 transition-hover bg-white">
        <div class="d-flex align-items-center mb-3">
          <span class="badge bg-warning bg-opacity-10 text-warning p-2 rounded-3 me-2 fs-5"><i class="bi bi-funnel"></i></span>
          <h6 class="fw-bold mb-0">Filter Tagihan Tingkat Lanjut</h6>
        </div>
        <p class="text-muted small mb-4 flex-grow-1">
          Eksplorasi buku tagihan dengan multi-filter dinamis: berdasarkan Siswa, Kelas, Tahun Ajaran, Tipe (Bulanan / Bebas), dan Pos Bayar dengan paginasi.
        </p>
        <a href="<?= base_url('admin/finance/laporan/filter-tagihan') ?>" class="btn btn-outline-warning text-dark rounded-pill w-100 fw-bold btn-sm">
          <i class="bi bi-arrow-right-circle me-1"></i> Buka Filter Tagihan
        </a>
      </div>
    </div>

    <!-- 5. Rekap Tunggakan & WA -->
    <div class="col-md-4">
      <div class="card border-0 shadow-sm rounded-4 h-100 p-4 transition-hover bg-white">
        <div class="d-flex align-items-center mb-3">
          <span class="badge bg-danger bg-opacity-10 text-danger p-2 rounded-3 me-2 fs-5"><i class="bi bi-exclamation-octagon"></i></span>
          <h6 class="fw-bold mb-0">Rekap Tunggakan &amp; Notifikasi WA</h6>
        </div>
        <p class="text-muted small mb-4 flex-grow-1">
          Matriks tunggakan per pos s.d. bulan berjalan, cetak rekap kelas, cetak surat tunggakan resmi siswa, dan broadcast pengingat WhatsApp otomatis (Fonnte).
        </p>
        <a href="<?= base_url('admin/finance/laporan/rekap-tunggakan') ?>" class="btn btn-outline-danger rounded-pill w-100 fw-bold btn-sm">
          <i class="bi bi-arrow-right-circle me-1"></i> Buka Rekap Tunggakan
        </a>
      </div>
    </div>

    <!-- 6. Yayasan -->
    <div class="col-md-4">
      <div class="card border-0 shadow-sm rounded-4 h-100 p-4 transition-hover bg-white">
        <div class="d-flex align-items-center mb-3">
          <span class="badge bg-primary bg-opacity-10 text-primary p-2 rounded-3 me-2 fs-5"><i class="bi bi-buildings"></i></span>
          <h6 class="fw-bold mb-0">Laporan SPP Porsi Yayasan</h6>
        </div>
        <p class="text-muted small mb-4 flex-grow-1">
          Perhitungan bagi hasil bulanan penerimaan SPP antara kas operasional sekolah dan rekening Yayasan berdasarkan persentase resmi yang ditetapkan.
        </p>
        <a href="<?= base_url('admin/finance/laporan/yayasan') ?>" class="btn btn-outline-primary rounded-pill w-100 fw-bold btn-sm">
          <i class="bi bi-arrow-right-circle me-1"></i> Buka Laporan Yayasan
        </a>
      </div>
    </div>

    <!-- 7. Laporan Statistik Lanjutan (Tahunan/Bulanan/Rentang) -->
    <div class="col-md-4">
      <div class="card border-0 shadow-sm rounded-4 h-100 p-4 transition-hover bg-white">
        <div class="d-flex align-items-center mb-3">
          <span class="badge bg-secondary bg-opacity-10 text-secondary p-2 rounded-3 me-2 fs-5"><i class="bi bi-bar-chart-steps"></i></span>
          <h6 class="fw-bold mb-0">Rekap Penerimaan Tahunan / Bulanan</h6>
        </div>
        <p class="text-muted small mb-4 flex-grow-1">
          Analisis tren pendapatan sekolah: rekap total satu tahun ajaran, rekap distribusi penerimaan per bulan akademik (Juli–Juni), dan rentang kalender bebas.
        </p>
        <a href="<?= base_url('admin/finance/laporan-lain') ?>" class="btn btn-outline-secondary rounded-pill w-100 fw-bold btn-sm">
          <i class="bi bi-arrow-right-circle me-1"></i> Buka Rekap Lanjutan
        </a>
      </div>
    </div>

    <!-- 8. Kasbon Pegawai -->
    <div class="col-md-4">
      <div class="card border-0 shadow-sm rounded-4 h-100 p-4 transition-hover bg-white">
        <div class="d-flex align-items-center mb-3">
          <span class="badge bg-dark bg-opacity-10 text-dark p-2 rounded-3 me-2 fs-5"><i class="bi bi-person-lines-fill"></i></span>
          <h6 class="fw-bold mb-0">Laporan Kasbon &amp; Piutang Pegawai</h6>
        </div>
        <p class="text-muted small mb-4 flex-grow-1">
          Laporan daftar pinjaman kasbon guru dan staf, rekap angsuran yang telah dibayarkan, sisa saldo piutang sekolah, dan pencetakan bukti kuitansi.
        </p>
        <a href="<?= base_url('admin/finance/kasbon/laporan') ?>" class="btn btn-outline-dark rounded-pill w-100 fw-bold btn-sm">
          <i class="bi bi-arrow-right-circle me-1"></i> Buka Laporan Kasbon
        </a>
      </div>
    </div>

    <!-- 9. Arus Kas Pos -->
    <div class="col-md-4">
      <div class="card border-0 shadow-sm rounded-4 h-100 p-4 transition-hover bg-white">
        <div class="d-flex align-items-center mb-3">
          <span class="badge bg-success bg-opacity-10 text-success p-2 rounded-3 me-2 fs-5"><i class="bi bi-arrow-left-right"></i></span>
          <h6 class="fw-bold mb-0">Buku Arus Kas Pos Bayar</h6>
        </div>
        <p class="text-muted small mb-4 flex-grow-1">
          Pencatatan kas masuk dan kas keluar pada masing-masing buku pos pembayaran sekolah (misal: pengeluaran kegiatan seragam, pemeliharaan gedung).
        </p>
        <a href="<?= base_url('admin/finance/transaksi-pos') ?>" class="btn btn-outline-success rounded-pill w-100 fw-bold btn-sm">
          <i class="bi bi-arrow-right-circle me-1"></i> Buka Arus Kas Pos
        </a>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
