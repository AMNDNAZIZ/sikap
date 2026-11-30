<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid px-4 pb-5">
    <!-- Header -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-4 mb-4">
        <div>
            <h2 class="fw-bold mb-1"><i class="bi bi-whatsapp text-success me-2"></i>Pengaturan Notifikasi &amp; Gateway WhatsApp</h2>
            <p class="text-muted mb-0">Kelola token gateway Fonnte, kustomisasi template tagihan tunggakan, dan notifikasi kuitansi pembayaran digital sekolah.</p>
        </div>
        <div>
            <a href="<?= base_url('admin/finance/dashboard') ?>" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-arrow-left me-1"></i> Dashboard Keuangan
            </a>
        </div>
    </div>

    <!-- Flash Messages -->
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?= session()->getFlashdata('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= session()->getFlashdata('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!$canManage): ?>
        <div class="alert alert-warning border-0 shadow-sm rounded-3 d-flex align-items-center">
            <i class="bi bi-shield-lock-fill fs-4 me-3 text-warning"></i>
            <div>
                <strong>Akses Terbatas (Read-Only):</strong>
                <div>Akun Anda hanya berhak meninjau konfigurasi notifikasi. Hanya Staf Utama / Admin Keuangan yang berhak mengubah token dan template pesan.</div>
            </div>
        </div>
    <?php endif; ?>

    <form action="<?= base_url('admin/finance/wa-settings/save') ?>" method="post" id="formWaSettings">
        <?= csrf_field() ?>

        <div class="row">
            <!-- Kolom Kiri: Konfigurasi Token & Status Gateway -->
            <div class="col-lg-5 mb-4">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-header bg-white border-0 pt-4 px-4 pb-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-broadcast me-2 text-success"></i>Koneksi Fonnte Gateway</h5>
                            <?php if (!empty($token)): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                    <i class="bi bi-check-circle-fill me-1"></i>Terkonfigurasi
                                </span>
                            <?php else: ?>
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">
                                    <i class="bi bi-exclamation-circle-fill me-1"></i>Belum Ada Token
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <p class="text-muted small">
                            ESPATA menggunakan integrasi REST API resmi <strong>Fonnte</strong> untuk pengiriman pesan WhatsApp secara otomatis ke nomor wali murid tanpa bergantung pada perangkat lokal yang harus terus menyala.
                        </p>

                        <div class="mb-3">
                            <label for="finance_wa_token" class="form-label fw-bold small text-muted">
                                Token Fonnte API <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-key-fill text-success"></i></span>
                                <input type="text" name="finance_wa_token" id="finance_wa_token"
                                    class="form-control border-start-0 font-monospace bg-light"
                                    value="<?= esc($token) ?>"
                                    placeholder="Tempelkan token akun Fonnte di sini..."
                                    <?= !$canManage ? 'readonly' : '' ?>>
                            </div>
                            <small class="text-muted extra-small d-block mt-1">
                                Dapatkan token di <a href="https://fonnte.com" target="_blank" class="text-decoration-none">fonnte.com</a> &rarr; Masuk Dashboard &rarr; Menu Devices &rarr; Salin Token.
                            </small>
                        </div>

                        <div class="mb-4">
                            <label for="finance_wa_sender" class="form-label fw-bold small text-muted">
                                Nomor Pengirim WhatsApp (Sender / Opsional)
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-phone-fill text-primary"></i></span>
                                <input type="text" name="finance_wa_sender" id="finance_wa_sender"
                                    class="form-control border-start-0 bg-light"
                                    value="<?= esc($sender) ?>"
                                    placeholder="Contoh: 628123456789"
                                    <?= !$canManage ? 'readonly' : '' ?>>
                            </div>
                            <small class="text-muted extra-small d-block mt-1">
                                Nomor WhatsApp yang terdaftar/terhubung pada device Fonnte (format 628xxx).
                            </small>
                        </div>

                        <div class="p-3 bg-light rounded-3 border mb-4">
                            <div class="d-flex align-items-center mb-2">
                                <i class="bi bi-info-circle-fill text-primary me-2"></i>
                                <span class="fw-bold small">Uji Langsung Pengiriman Pesan</span>
                            </div>
                            <p class="text-muted extra-small mb-3">
                                Pastikan token Fonnte aktif dan kuota pesan Anda mencukupi dengan melakukan tes kirim langsung ke nomor WhatsApp pribadi Anda.
                            </p>
                            <button type="button" class="btn btn-outline-success btn-sm rounded-pill w-100 fw-semibold"
                                data-bs-toggle="modal" data-bs-target="#modalTestSend" <?= empty($token) ? 'disabled title="Isi token terlebih dahulu"' : '' ?>>
                                <i class="bi bi-send-check me-1"></i> Uji Coba Kirim Pesan (Test Send)
                            </button>
                        </div>

                        <?php if ($canManage): ?>
                            <button type="submit" class="btn btn-success rounded-pill px-4 py-2 w-100 fw-bold shadow-sm">
                                <i class="bi bi-floppy-fill me-2"></i>Simpan Pengaturan
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Kustomisasi Template Pesan Dinamis -->
            <div class="col-lg-7 mb-4">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                        <h5 class="fw-bold mb-3 text-dark"><i class="bi bi-chat-text-fill me-2 text-primary"></i>Kustomisasi Template Pesan Dinamis</h5>
                        
                        <!-- Nav Tabs -->
                        <ul class="nav nav-pills card-header-pills" id="waTemplateTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active rounded-pill px-3 py-2 fw-semibold" id="tab-tagihan" data-bs-toggle="tab" data-bs-target="#pane-tagihan" type="button" role="tab">
                                    <i class="bi bi-receipt-cutoff me-1"></i> 1. Notifikasi Tagihan / Tunggakan
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link rounded-pill px-3 py-2 fw-semibold" id="tab-pembayaran" data-bs-toggle="tab" data-bs-target="#pane-pembayaran" type="button" role="tab">
                                    <i class="bi bi-check2-circle me-1"></i> 2. Bukti Pembayaran Kasir
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="card-body p-4">
                        <div class="tab-content" id="waTemplateTabContent">
                            <!-- TAB 1: TEMPLATE TAGIHAN -->
                            <div class="tab-pane fade show active" id="pane-tagihan" role="tabpanel">
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-muted">
                                        Placeholder Tersedia <small class="text-primary">(Klik badge untuk menyisipkan ke kursor)</small>
                                    </label>
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill" onclick="insertPlaceholder('inputTagihan', '{nama_sekolah}')">{nama_sekolah}</button>
                                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill" onclick="insertPlaceholder('inputTagihan', '{nama}')">{nama}</button>
                                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill" onclick="insertPlaceholder('inputTagihan', '{nis}')">{nis}</button>
                                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill" onclick="insertPlaceholder('inputTagihan', '{kelas}')">{kelas}</button>
                                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill" onclick="insertPlaceholder('inputTagihan', '{bulan}')">{bulan}</button>
                                        <button type="button" class="btn btn-xs btn-outline-success rounded-pill fw-bold" onclick="insertPlaceholder('inputTagihan', '{rincian}')">{rincian}</button>
                                        <button type="button" class="btn btn-xs btn-outline-danger rounded-pill fw-bold" onclick="insertPlaceholder('inputTagihan', '{total}')">{total}</button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill" onclick="insertPlaceholder('inputTagihan', '{no_hp_sekolah}')">{no_hp_sekolah}</button>
                                    </div>
                                    <div class="text-muted extra-small mt-1">
                                        * <code>{rincian}</code> akan otomatis diisi baris rincian pos tagihan siswa yang menunggak.
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="inputTagihan" class="form-label small fw-bold text-muted">Format Template Teks</label>
                                    <textarea name="finance_wa_template" id="inputTagihan"
                                        class="form-control font-monospace bg-light" rows="9"
                                        placeholder="Tuliskan format pesan..."
                                        oninput="updatePreviewTagihan()"
                                        <?= !$canManage ? 'readonly' : '' ?>><?= esc($templateTagihan) ?></textarea>
                                </div>

                                <div>
                                    <label class="form-label small fw-bold text-muted d-flex align-items-center">
                                        <i class="bi bi-eye me-1 text-primary"></i> Pratinjau Tampilan di WhatsApp Wali Murid:
                                    </label>
                                    <div id="previewTagihanBox" class="p-3 bg-light border rounded-3 font-monospace small" style="white-space: pre-wrap; min-height: 120px; background-color: #efeae2 !important; border-color: #d1d7db !important;"></div>
                                </div>
                            </div>

                            <!-- TAB 2: TEMPLATE PEMBAYARAN -->
                            <div class="tab-pane fade" id="pane-pembayaran" role="tabpanel">
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-muted">
                                        Placeholder Tersedia <small class="text-primary">(Klik badge untuk menyisipkan ke kursor)</small>
                                    </label>
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill" onclick="insertPlaceholder('inputPembayaran', '{nama_sekolah}')">{nama_sekolah}</button>
                                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill" onclick="insertPlaceholder('inputPembayaran', '{nama}')">{nama}</button>
                                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill" onclick="insertPlaceholder('inputPembayaran', '{nis}')">{nis}</button>
                                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill" onclick="insertPlaceholder('inputPembayaran', '{kelas}')">{kelas}</button>
                                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill" onclick="insertPlaceholder('inputPembayaran', '{tanggal_bayar}')">{tanggal_bayar}</button>
                                        <button type="button" class="btn btn-xs btn-outline-success rounded-pill fw-bold" onclick="insertPlaceholder('inputPembayaran', '{rincian_bayar}')">{rincian_bayar}</button>
                                        <button type="button" class="btn btn-xs btn-outline-success rounded-pill fw-bold" onclick="insertPlaceholder('inputPembayaran', '{total_bayar}')">{total_bayar}</button>
                                        <button type="button" class="btn btn-xs btn-outline-danger rounded-pill" onclick="insertPlaceholder('inputPembayaran', '{sisa_tagihan}')">{sisa_tagihan}</button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill" onclick="insertPlaceholder('inputPembayaran', '{nama_kasir}')">{nama_kasir}</button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill" onclick="insertPlaceholder('inputPembayaran', '{no_hp_sekolah}')">{no_hp_sekolah}</button>
                                    </div>
                                    <div class="text-muted extra-small mt-1">
                                        * Dikirimkan sebagai kuitansi/tanda terima digital setelah transaksi loket pembayaran selesai diproses.
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="inputPembayaran" class="form-label small fw-bold text-muted">Format Template Teks</label>
                                    <textarea name="finance_wa_template_pembayaran" id="inputPembayaran"
                                        class="form-control font-monospace bg-light" rows="9"
                                        placeholder="Tuliskan format pesan tanda terima..."
                                        oninput="updatePreviewPembayaran()"
                                        <?= !$canManage ? 'readonly' : '' ?>><?= esc($templatePembayaran) ?></textarea>
                                </div>

                                <div>
                                    <label class="form-label small fw-bold text-muted d-flex align-items-center">
                                        <i class="bi bi-eye me-1 text-primary"></i> Pratinjau Tampilan Kuitansi WhatsApp:
                                    </label>
                                    <div id="previewPembayaranBox" class="p-3 bg-light border rounded-3 font-monospace small" style="white-space: pre-wrap; min-height: 120px; background-color: #efeae2 !important; border-color: #d1d7db !important;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Modal Uji Coba Kirim WA (Test Send) -->
<div class="modal fade" id="modalTestSend" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-success"><i class="bi bi-whatsapp me-2"></i>Uji Coba Kirim Pesan WA</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <p class="text-muted small mb-3">
                    Masukkan nomor WhatsApp pribadi Anda untuk memastikan gateway Fonnte berhasil mengirimkan notifikasi.
                </p>

                <div id="testSendAlert" class="alert d-none mb-3" role="alert"></div>

                <div class="mb-3">
                    <label class="form-label fw-bold small">Nomor Tujuan WhatsApp</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-phone"></i></span>
                        <input type="text" id="testTargetPhone" class="form-control" placeholder="Contoh: 08123456789 atau 628123456789">
                    </div>
                    <small class="text-muted extra-small">Boleh diawali 08... atau 628...</small>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small">Pilih Format Simulasi</label>
                    <div class="d-flex gap-2">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="testTipe" id="tipeTagihan" value="tagihan" checked>
                            <label class="form-check-label small" for="tipeTagihan">Template Tagihan</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="testTipe" id="tipePembayaran" value="pembayaran">
                            <label class="form-check-label small" for="tipePembayaran">Template Bukti Bayar</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-success rounded-pill px-4 fw-bold" id="btnExecuteTest" onclick="executeTestSend()">
                    <span id="testSpinner" class="spinner-border spinner-border-sm me-1 d-none"></span>
                    <i id="testIcon" class="bi bi-send-fill me-1"></i> Kirim Pesan Tes
                </button>
            </div>
        </div>
    </div>
</div>

<script>
const DUMMY_TAGIHAN = <?= json_encode($previewDataTagihan) ?>;
const DUMMY_PEMBAYARAN = <?= json_encode($previewDataPembayaran) ?>;

function insertPlaceholder(textareaId, placeholder) {
    const el = document.getElementById(textareaId);
    if (!el || el.readOnly) return;

    const start = el.selectionStart;
    const end = el.selectionEnd;
    const text = el.value;

    el.value = text.substring(0, start) + placeholder + text.substring(end);
    el.selectionStart = el.selectionEnd = start + placeholder.length;
    el.focus();

    if (textareaId === 'inputTagihan') {
        updatePreviewTagihan();
    } else {
        updatePreviewPembayaran();
    }
}

function updatePreviewTagihan() {
    const el = document.getElementById('inputTagihan');
    const box = document.getElementById('previewTagihanBox');
    if (!el || !box) return;

    let text = el.value;
    const map = {
        '{nama_sekolah}': DUMMY_TAGIHAN.nama_sekolah,
        '{nama}': DUMMY_TAGIHAN.nama,
        '{nis}': DUMMY_TAGIHAN.nis,
        '{kelas}': DUMMY_TAGIHAN.kelas,
        '{bulan}': DUMMY_TAGIHAN.bulan,
        '{rincian}': DUMMY_TAGIHAN.rincian,
        '{total}': 'Rp ' + Number(DUMMY_TAGIHAN.total).toLocaleString('id-ID'),
        '{total_tunggakan}': 'Rp ' + Number(DUMMY_TAGIHAN.total).toLocaleString('id-ID'),
        '{no_hp_sekolah}': DUMMY_TAGIHAN.no_hp_sekolah,
        '{kontak_sekolah}': DUMMY_TAGIHAN.no_hp_sekolah
    };

    for (const [key, val] of Object.entries(map)) {
        text = text.split(key).join(val);
    }
    box.textContent = text;
}

function updatePreviewPembayaran() {
    const el = document.getElementById('inputPembayaran');
    const box = document.getElementById('previewPembayaranBox');
    if (!el || !box) return;

    let text = el.value;
    const map = {
        '{nama_sekolah}': DUMMY_PEMBAYARAN.nama_sekolah,
        '{nama}': DUMMY_PEMBAYARAN.nama,
        '{nis}': DUMMY_PEMBAYARAN.nis,
        '{kelas}': DUMMY_PEMBAYARAN.kelas,
        '{tanggal_bayar}': DUMMY_PEMBAYARAN.tanggal_bayar,
        '{rincian_bayar}': DUMMY_PEMBAYARAN.rincian_bayar,
        '{total_bayar}': 'Rp ' + Number(DUMMY_PEMBAYARAN.total_bayar).toLocaleString('id-ID'),
        '{sisa_tagihan}': 'Rp ' + Number(DUMMY_PEMBAYARAN.sisa_tagihan).toLocaleString('id-ID'),
        '{nama_kasir}': DUMMY_PEMBAYARAN.nama_kasir,
        '{no_hp_sekolah}': DUMMY_PEMBAYARAN.no_hp_sekolah,
        '{kontak_sekolah}': DUMMY_PEMBAYARAN.no_hp_sekolah
    };

    for (const [key, val] of Object.entries(map)) {
        text = text.split(key).join(val);
    }
    box.textContent = text;
}

document.addEventListener('DOMContentLoaded', function() {
    updatePreviewTagihan();
    updatePreviewPembayaran();
});

function executeTestSend() {
    const phone = document.getElementById('testTargetPhone').value.trim();
    const tipe = document.querySelector('input[name="testTipe"]:checked').value;
    const alertBox = document.getElementById('testSendAlert');
    const spinner = document.getElementById('testSpinner');
    const icon = document.getElementById('testIcon');
    const btn = document.getElementById('btnExecuteTest');

    if (!phone) {
        alertBox.className = 'alert alert-danger small';
        alertBox.innerHTML = '<i class="bi bi-x-circle me-1"></i> Harap masukkan nomor tujuan WhatsApp.';
        alertBox.classList.remove('d-none');
        return;
    }

    spinner.classList.remove('d-none');
    icon.classList.add('d-none');
    btn.disabled = true;
    alertBox.classList.add('d-none');

    const formData = new FormData();
    formData.append('target_phone', phone);
    formData.append('tipe', tipe);
    formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

    fetch('<?= base_url('admin/finance/wa-settings/test-send') ?>', {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        spinner.classList.add('d-none');
        icon.classList.remove('d-none');
        btn.disabled = false;

        alertBox.classList.remove('d-none');
        if (data.success) {
            alertBox.className = 'alert alert-success small';
            alertBox.innerHTML = '<i class="bi bi-check-circle me-1"></i> ' + data.message;
        } else {
            alertBox.className = 'alert alert-danger small';
            alertBox.innerHTML = '<i class="bi bi-exclamation-triangle me-1"></i> ' + data.message;
        }
    })
    .catch(err => {
        spinner.classList.add('d-none');
        icon.classList.remove('d-none');
        btn.disabled = false;
        alertBox.classList.remove('d-none');
        alertBox.className = 'alert alert-danger small';
        alertBox.innerHTML = '<i class="bi bi-exclamation-triangle me-1"></i> Terjadi kesalahan jaringan: ' + err.message;
    });
}
</script>

<?= $this->endSection() ?>
