<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid px-4 pb-5">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="mt-4 fw-bold">Pengaturan Pembayaran &amp; Keuangan</h1>
            <p class="text-muted">Kelola mode sumber data pembayaran (Internal ESPATA atau API Eksternal), persentase Yayasan, rekening sekolah, dan gateway WhatsApp Fonnte.</p>
        </div>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?= session()->getFlashdata('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('warning')): ?>
        <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= session()->getFlashdata('warning') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-x-circle-fill me-2"></i><?= session()->getFlashdata('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Alert hasil uji koneksi (AJAX) -->
    <div id="testConnAlert" class="d-none alert border-0 shadow-sm mb-4" role="alert">
        <div class="d-flex align-items-center">
            <i id="testConnIcon" class="bi me-2 fs-5"></i>
            <span id="testConnMessage"></span>
        </div>
    </div>

    <form action="<?= base_url('admin/settings/payment/save') ?>" method="post" id="paymentSettingsForm">
        <?= csrf_field() ?>

        <div class="row">
            <div class="col-lg-8 mb-4">
                <!-- 1. Mode Sumber Data Pembayaran -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white py-3 fw-bold">
                        <i class="bi bi-hdd-network me-2 text-primary"></i>Mode Sumber Data Pembayaran
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Pilih Sumber Modul Keuangan</label>
                            <div class="form-check p-3 border rounded-3 mb-2 <?= ($payment_source_mode === 'internal') ? 'border-primary bg-primary bg-opacity-10' : '' ?>">
                                <input class="form-check-input" type="radio" name="payment_source_mode" id="modeInternal" value="internal" <?= ($payment_source_mode === 'internal') ? 'checked' : '' ?> onchange="toggleModeFields()">
                                <label class="form-check-label fw-bold" for="modeInternal">
                                    <i class="bi bi-database-check text-primary me-1"></i> Internal ESPATA (Tersatu Penuh - Sangat Direkomendasikan)
                                </label>
                                <div class="text-muted small mt-1">Menggunakan modul kasir, tagihan, dan pos pembayaran lokal terintegrasi di ESPATA. Seluruh data murid otomatis tersinkron tanpa konfigurasi API rumit.</div>
                            </div>
                            <div class="form-check p-3 border rounded-3 <?= ($payment_source_mode === 'external') ? 'border-primary bg-primary bg-opacity-10' : '' ?>">
                                <input class="form-check-input" type="radio" name="payment_source_mode" id="modeExternal" value="external" <?= ($payment_source_mode === 'external') ? 'checked' : '' ?> onchange="toggleModeFields()">
                                <label class="form-check-label fw-bold" for="modeExternal">
                                    <i class="bi bi-cloud-arrow-up text-secondary me-1"></i> API Eksternal (Aplikasi Web Pembayaran Sibling Terpisah)
                                </label>
                                <div class="text-muted small mt-1">Mengambil data tagihan siswa via cURL API ke server aplikasi pembayaran terpisah di luar ESPATA.</div>
                            </div>
                        </div>

                        <!-- Pengaturan Mode Eksternal -->
                        <div id="externalApiFields" class="<?= ($payment_source_mode === 'internal') ? 'd-none' : '' ?>">
                            <hr>
                            <div class="mb-3">
                                <label class="form-label fw-bold">URL Aplikasi Pembayaran Eksternal</label>
                                <input type="url" name="payment_api_url" id="payment_api_url" class="form-control"
                                    value="<?= esc($payment_api_url) ?>"
                                    placeholder="https://bayaran.sekolah.sch.id">
                                <small class="text-muted">Endpoint yang dipanggil: <code>{URL}/api/payment-info?nis=xxx</code></small>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Secret API Key Eksternal</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-key-fill text-primary"></i></span>
                                    <input type="text" name="payment_api_key" id="payment_api_key" class="form-control font-monospace"
                                        value="<?= esc($payment_api_key) ?>"
                                        placeholder="Secret API Key dari aplikasi pembayaran">
                                </div>
                            </div>
                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill" id="btnTestConn" onclick="runTestConnection()">
                                <span id="testSpinner" class="spinner-border spinner-border-sm me-1 d-none" role="status"></span>
                                <i id="testIcon" class="bi bi-lightning-charge me-1"></i>
                                <span>Uji Koneksi API Eksternal</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 2. Pengaturan Inbound API & Persentase Yayasan -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white py-3 fw-bold">
                        <i class="bi bi-shield-lock me-2 text-primary"></i>Inbound API &amp; Persentase Yayasan
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Inbound Secret API Key (ESPATA Pembayaran API)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-key text-success"></i></span>
                                <input type="text" name="finance_inbound_api_key" class="form-control font-monospace" value="<?= esc($finance_inbound_api_key) ?>" placeholder="Contoh: espata_live_finance_key_...">
                            </div>
                            <small class="text-muted">Kunci rahasia untuk memvalidasi akses pihak ketiga/aplikasi eksternal yang memanggil endpoint <code>GET /api/payment-info?nis=...</code> dengan header <code>X-API-Key</code>.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Persentase SPP Yayasan (%)</label>
                            <div class="input-group" style="max-width: 200px;">
                                <input type="number" step="0.01" min="0" max="100" name="finance_persentase_yayasan" class="form-control" value="<?= esc($finance_persentase_yayasan) ?>" placeholder="0">
                                <span class="input-group-text">%</span>
                            </div>
                            <small class="text-muted">Digunakan dalam kalkulasi pembagian laporan bulanan SPP ke Yayasan.</small>
                        </div>
                    </div>
                </div>

                <!-- 3. Gateway WhatsApp Fonnte & Notifikasi Tunggakan -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white py-3 fw-bold d-flex justify-content-between align-items-center">
                        <div>
                            <i class="bi bi-whatsapp me-2 text-success"></i>Gateway WhatsApp Fonnte &amp; Template Pesan
                        </div>
                        <div>
                            <a href="<?= base_url('admin/finance/wa-settings') ?>" class="btn btn-outline-success btn-sm rounded-pill">
                                <i class="bi bi-sliders me-1"></i> Buka Editor Notifikasi Lengkap
                            </a>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3 mb-3">
                            <div class="col-md-7">
                                <label class="form-label fw-bold">Token Fonnte API</label>
                                <input type="text" name="finance_wa_token" class="form-control font-monospace" value="<?= esc($finance_wa_token) ?>" placeholder="Token dari dashboard Fonnte">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-bold">Nomor Pengirim (Sender / Opsional)</label>
                                <input type="text" name="finance_wa_sender" class="form-control" value="<?= esc($finance_wa_sender) ?>" placeholder="Contoh: 08123456789">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Template Pesan Pengingat Tagihan / Tunggakan</label>
                            <textarea name="finance_wa_template" class="form-control font-monospace small" rows="5"><?= esc($finance_wa_template) ?></textarea>
                            <small class="text-muted d-block mt-1">Placeholder: <code>{nama_sekolah}</code>, <code>{nama}</code>, <code>{nis}</code>, <code>{kelas}</code>, <code>{bulan}</code>, <code>{rincian}</code>, <code>{total}</code>, <code>{no_hp_sekolah}</code>.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Template Pesan Kuitansi / Bukti Pembayaran Kasir</label>
                            <textarea name="finance_wa_template_pembayaran" class="form-control font-monospace small" rows="5"><?= esc($finance_wa_template_pembayaran ?? '') ?></textarea>
                            <small class="text-muted d-block mt-1">Placeholder: <code>{nama_sekolah}</code>, <code>{nama}</code>, <code>{nis}</code>, <code>{kelas}</code>, <code>{tanggal_bayar}</code>, <code>{rincian_bayar}</code>, <code>{total_bayar}</code>, <code>{sisa_tagihan}</code>, <code>{nama_kasir}</code>, <code>{no_hp_sekolah}</code>.</small>
                        </div>
                    </div>
                </div>

                <!-- 4. Teks Informasi Portal Publik & Rekening -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white py-3 fw-bold">
                        <i class="bi bi-info-square me-2 text-primary"></i>Informasi Rekening &amp; Portal Cek Tagihan Publik
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Prakata / Pengumuman Singkat</label>
                            <textarea name="finance_prakata" class="form-control" rows="2" placeholder="Catatan atau pengumuman yang tampil pada portal cek tagihan..."><?= esc($finance_prakata) ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Informasi Rekening Sekolah (Transfer Bank)</label>
                            <textarea name="finance_info_rekening" class="form-control font-monospace small" rows="3" placeholder="Contoh: Bank BSI No. Rek 1234567890 a.n Yayasan Pendidikan..."><?= esc($finance_info_rekening) ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Kontak Call Center / WhatsApp Konfirmasi</label>
                            <input type="text" name="finance_info_call_center" class="form-control" value="<?= esc($finance_info_call_center) ?>" placeholder="Contoh: 0812-3456-7890 (Bendahara Sekolah)">
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary px-4 py-2 rounded-pill fw-bold">
                    <i class="bi bi-save me-2"></i>Simpan Semua Pengaturan
                </button>
            </div>

            <div class="col-lg-4 mb-4">
                <!-- Card Migrasi Data Historis (Opsional) -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <h6 class="fw-bold mb-2 text-dark"><i class="bi bi-database-up me-2 text-warning"></i>Migrasi Data Historis</h6>
                        <hr class="mt-0">
                        <p class="small text-muted mb-3">
                            Khusus sekolah yang sebelumnya menggunakan aplikasi standalone <strong>bayaran / bayaranku</strong>: Anda dapat menarik data historis (pos, tarif, tagihan, pembayaran, kasbon, hingga penempatan kelas lama) ke database ESPATA secara opsional.
                        </p>
                        <a href="<?= base_url('admin/finance/migrator') ?>" class="btn btn-outline-primary btn-sm rounded-pill w-100 fw-bold">
                            <i class="bi bi-box-arrow-in-up-right me-1"></i> Buka Migrator Bayaran
                        </a>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-4 sticky-top" style="top: 20px;">
                    <div class="card-body p-4">
                        <h6 class="fw-bold mb-3"><i class="bi bi-shield-check me-2 text-primary"></i>Spesifikasi Integrasi</h6>
                        <hr class="mt-0">
                        <p class="small text-muted mb-2">Endpoint Inbound ESPATA untuk konsumen eksternal:</p>
                        <div class="bg-light rounded p-2 mb-3 font-monospace small text-break">
                            <span class="badge bg-primary me-1">GET</span> <code>/api/payment-info?nis={nis}</code>
                        </div>
                        <p class="small text-muted mb-1"><strong>Header HTTP:</strong></p>
                        <div class="bg-light rounded p-2 mb-3 font-monospace small text-break">
                            <code>X-API-Key: {finance_inbound_api_key}</code>
                        </div>
                        <p class="small text-muted mb-0">Halaman publik cek tagihan siswa dapat diakses langsung oleh wali murid di URL: <a href="<?= site_url('cek-tagihan') ?>" target="_blank" class="fw-bold text-decoration-none">/cek-tagihan</a></p>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function toggleModeFields() {
    const isExt = document.getElementById('modeExternal').checked;
    const extBox = document.getElementById('externalApiFields');
    if (isExt) {
        extBox.classList.remove('d-none');
    } else {
        extBox.classList.add('d-none');
    }
}

function runTestConnection() {
    const url = document.getElementById('payment_api_url').value;
    const key = document.getElementById('payment_api_key').value;
    const spinner = document.getElementById('testSpinner');
    const icon = document.getElementById('testIcon');
    const alertBox = document.getElementById('testConnAlert');
    const alertMsg = document.getElementById('testConnMessage');
    const alertIcon = document.getElementById('testConnIcon');

    spinner.classList.remove('d-none');
    icon.classList.add('d-none');

    fetch('<?= base_url('admin/settings/payment/test') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: 'payment_api_url=' + encodeURIComponent(url) + '&payment_api_key=' + encodeURIComponent(key)
    })
    .then(r => r.json())
    .then(data => {
        spinner.classList.add('d-none');
        icon.classList.remove('d-none');
        alertBox.classList.remove('d-none', 'alert-success', 'alert-danger');

        if (data.success) {
            alertBox.classList.add('alert-success');
            alertIcon.className = 'bi bi-check-circle-fill me-2 fs-5 text-success';
        } else {
            alertBox.classList.add('alert-danger');
            alertIcon.className = 'bi bi-x-circle-fill me-2 fs-5 text-danger';
        }
        alertMsg.textContent = data.message;
    })
    .catch(err => {
        spinner.classList.add('d-none');
        icon.classList.remove('d-none');
        alertBox.classList.remove('d-none', 'alert-success');
        alertBox.classList.add('alert-danger');
        alertIcon.className = 'bi bi-x-circle-fill me-2 fs-5 text-danger';
        alertMsg.textContent = 'Terjadi kesalahan jaringan: ' + err.message;
    });
}
</script>

<?= $this->endSection() ?>
