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

                <!-- 3. Gateway WhatsApp Fonnte & Template Pesan Dinamis -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white py-3 fw-bold d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-whatsapp me-1 text-success fs-5"></i>
                            <span class="fs-6">Gateway WhatsApp Fonnte &amp; Template Pesan</span>
                            <?php if (!empty($finance_wa_token)): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 ms-1">
                                    <i class="bi bi-check-circle-fill me-1"></i>Terkonfigurasi
                                </span>
                            <?php else: ?>
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1 ms-1">
                                    <i class="bi bi-exclamation-circle-fill me-1"></i>Belum Ada Token
                                </span>
                            <?php endif; ?>
                        </div>
                        <div>
                            <button type="button" class="btn btn-outline-success btn-sm rounded-pill fw-semibold"
                                data-bs-toggle="modal" data-bs-target="#modalTestSend" <?= empty($finance_wa_token) ? 'disabled title="Simpan token terlebih dahulu"' : '' ?>>
                                <i class="bi bi-send-check me-1"></i> Uji Coba Kirim Pesan (Test Send)
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <p class="text-muted small mb-3">
                            ESPATA menggunakan integrasi REST API resmi <strong>Fonnte</strong> untuk mengirimkan notifikasi tagihan dan kuitansi pembayaran langsung ke nomor WhatsApp wali murid.
                        </p>

                        <div class="row g-3 mb-4">
                            <div class="col-md-7">
                                <label class="form-label fw-bold small text-muted">
                                    Token Fonnte API <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-key-fill text-success"></i></span>
                                    <input type="text" name="finance_wa_token" id="finance_wa_token" class="form-control border-start-0 font-monospace bg-light"
                                        value="<?= esc($finance_wa_token) ?>" placeholder="Token dari dashboard Fonnte">
                                </div>
                                <small class="text-muted extra-small d-block mt-1">
                                    Dapatkan token di <a href="https://fonnte.com" target="_blank" class="text-decoration-none">fonnte.com</a> &rarr; Masuk Dashboard &rarr; Devices &rarr; Salin Token.
                                </small>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-bold small text-muted">
                                    Nomor Pengirim (Sender / Opsional)
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-phone-fill text-primary"></i></span>
                                    <input type="text" name="finance_wa_sender" id="finance_wa_sender" class="form-control border-start-0 bg-light"
                                        value="<?= esc($finance_wa_sender) ?>" placeholder="Contoh: 628123456789">
                                </div>
                                <small class="text-muted extra-small d-block mt-1">
                                    Nomor WhatsApp terdaftar pada device Fonnte.
                                </small>
                            </div>
                        </div>

                        <hr class="my-3">

                        <!-- Nav Tabs Template -->
                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark d-block mb-2">
                                <i class="bi bi-chat-text-fill text-primary me-1"></i> Desain Template Pesan WhatsApp:
                            </label>
                            <ul class="nav nav-pills mb-3" id="waTemplateTabs" role="tablist">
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
                                        class="form-control font-monospace bg-light small" rows="8"
                                        placeholder="Tuliskan format pesan..."
                                        oninput="updatePreviewTagihan()"><?= esc($finance_wa_template) ?></textarea>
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
                                        * Dikirimkan sebagai kuitansi/tanda terima digital setelah transaksi kasir pembayaran berhasil diproses.
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="inputPembayaran" class="form-label small fw-bold text-muted">Format Template Teks</label>
                                    <textarea name="finance_wa_template_pembayaran" id="inputPembayaran"
                                        class="form-control font-monospace bg-light small" rows="8"
                                        placeholder="Tuliskan format pesan tanda terima..."
                                        oninput="updatePreviewPembayaran()"><?= esc($finance_wa_template_pembayaran ?? '') ?></textarea>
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
                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                <div>
                                    <label class="form-label fw-bold mb-0">
                                        <i class="bi bi-whatsapp text-success me-1"></i>Layanan Bantuan &amp; Konfirmasi (Multi-Nomor WhatsApp)
                                    </label>
                                    <div class="text-muted small">Tambahkan satu atau beberapa kontak, misal nomor khusus <strong>Konfirmasi Transfer</strong> dan nomor khusus <strong>Informasi / Pembayaran Lainnya</strong>.</div>
                                </div>
                                <button type="button" class="btn btn-outline-success btn-sm rounded-pill fw-semibold" id="btnAddSupportContact" onclick="addSupportContactRow()">
                                    <i class="bi bi-plus-circle me-1"></i>Tambah Nomor
                                </button>
                            </div>
                            <div id="supportContactsContainer" class="d-flex flex-column gap-2">
                                <?php
                                    $contactsList = !empty($support_contacts) ? $support_contacts : [['label' => 'Konfirmasi Transfer & SPP', 'name' => '', 'phone' => '']];
                                    foreach ($contactsList as $contactItem):
                                ?>
                                <div class="row g-2 align-items-center border rounded-3 p-2 bg-light support-contact-row">
                                    <div class="col-md-4">
                                        <label class="form-label extra-small fw-semibold text-muted mb-1">Label / Keperluan</label>
                                        <input type="text" name="support_contact_label[]" class="form-control form-control-sm"
                                            value="<?= esc($contactItem['label'] ?? '') ?>"
                                            placeholder="Misal: Konfirmasi Transfer &amp; SPP">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label extra-small fw-semibold text-muted mb-1">Nama Narahubung (Opsional)</label>
                                        <input type="text" name="support_contact_name[]" class="form-control form-control-sm"
                                            value="<?= esc($contactItem['name'] ?? '') ?>"
                                            placeholder="Misal: Bendahara / Ibu Dina">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label extra-small fw-semibold text-muted mb-1">Nomor WhatsApp</label>
                                        <input type="text" name="support_contact_phone[]" class="form-control form-control-sm"
                                            value="<?= esc($contactItem['phone'] ?? '') ?>"
                                            placeholder="0812-3456-7890">
                                    </div>
                                    <div class="col-md-1 text-end pt-md-3">
                                        <button type="button" class="btn btn-outline-danger btn-sm" title="Hapus nomor ini" onclick="removeDynamicRow(this, 'support-contact-row', '#supportContactsContainer', true)">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="form-text text-muted extra-small mt-1">
                                Kontak pada baris pertama otomatis disinkronkan sebagai <code>{no_hp_sekolah}</code> untuk notifikasi WhatsApp otomatis.
                            </div>
                        </div>

                        <hr class="my-3">

                        <div class="mb-2">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                <div>
                                    <label class="form-label fw-bold mb-0">
                                        <i class="bi bi-archive text-primary me-1"></i>Tautan Eksternal Arsip Pembayaran Tahun Sebelumnya
                                        <span class="badge bg-secondary-subtle text-secondary border ms-1">Opsional</span>
                                    </label>
                                    <div class="text-muted small">Opsional: isi jika sekolah memiliki portal arsip pembayaran tahun ajaran / lulusan sebelumnya. Jika dibiarkan kosong, bagian arsip tidak akan tampil di halaman <code>/cek-tagihan</code>.</div>
                                </div>
                                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill fw-semibold" id="btnAddArchiveLink" onclick="addArchiveLinkRow()">
                                    <i class="bi bi-plus-circle me-1"></i>Tambah Tautan Arsip
                                </button>
                            </div>
                            <div id="archiveLinksContainer" class="d-flex flex-column gap-2">
                                <?php foreach (($archive_links ?? []) as $archiveItem): ?>
                                <div class="row g-2 align-items-center border rounded-3 p-2 bg-light archive-link-row">
                                    <div class="col-md-5">
                                        <label class="form-label extra-small fw-semibold text-muted mb-1">Judul / Keterangan Tahun</label>
                                        <input type="text" name="archive_link_label[]" class="form-control form-control-sm"
                                            value="<?= esc($archiveItem['label'] ?? '') ?>"
                                            placeholder="Misal: Arsip Pembayaran TA 2024/2025 &amp; Sebelumnya">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label extra-small fw-semibold text-muted mb-1">URL Eksternal (https://...)</label>
                                        <input type="url" name="archive_link_url[]" class="form-control form-control-sm"
                                            value="<?= esc($archiveItem['url'] ?? '') ?>"
                                            placeholder="https://arsip.bayaran.sekolah.sch.id">
                                    </div>
                                    <div class="col-md-1 text-end pt-md-3">
                                        <button type="button" class="btn btn-outline-danger btn-sm" title="Hapus tautan arsip" onclick="removeDynamicRow(this, 'archive-link-row', '#archiveLinksContainer', false)">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if (empty($archive_links)): ?>
                            <div id="archiveEmptyHint" class="text-muted extra-small fst-italic mt-1">
                                Belum ada tautan arsip eksternal (opsional). Klik <strong>+ Tambah Tautan Arsip</strong> apabila ingin menautkan situs arsip tahun sebelumnya.
                            </div>
                            <?php endif; ?>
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

                <div id="waTestAlert" class="alert d-none mb-3" role="alert"></div>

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
                    <div class="d-flex gap-3">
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
                <button type="button" class="btn btn-success rounded-pill px-4 fw-bold" id="btnExecuteWaTest" onclick="executeTestSend()">
                    <span id="waTestSpinner" class="spinner-border spinner-border-sm me-1 d-none"></span>
                    <i id="waTestIcon" class="bi bi-send-fill me-1"></i> Kirim Pesan Tes
                </button>
            </div>
        </div>
    </div>
</div>

<script>
const DUMMY_TAGIHAN = <?= json_encode($previewDataTagihan ?? []) ?>;
const DUMMY_PEMBAYARAN = <?= json_encode($previewDataPembayaran ?? []) ?>;

function formatRupiahJs(number) {
    return 'Rp ' + Number(number).toLocaleString('id-ID');
}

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
    } else if (textareaId === 'inputPembayaran') {
        updatePreviewPembayaran();
    }
}

function renderPreview(template, dummy) {
    let out = template;
    for (const [key, val] of Object.entries(dummy)) {
        let displayVal = val;
        if (typeof val === 'number' && (key.includes('total') || key.includes('sisa') || key.includes('tarif'))) {
            displayVal = formatRupiahJs(val);
        }
        const regex = new RegExp('{' + key + '}', 'g');
        out = out.replace(regex, displayVal);
    }
    return out;
}

function updatePreviewTagihan() {
    const el = document.getElementById('inputTagihan');
    const box = document.getElementById('previewTagihanBox');
    if (!el || !box) return;
    box.textContent = renderPreview(el.value, DUMMY_TAGIHAN);
}

function updatePreviewPembayaran() {
    const el = document.getElementById('inputPembayaran');
    const box = document.getElementById('previewPembayaranBox');
    if (!el || !box) return;
    box.textContent = renderPreview(el.value, DUMMY_PEMBAYARAN);
}

function executeTestSend() {
    const phone = document.getElementById('testTargetPhone').value.trim();
    const tipeEl = document.querySelector('input[name="testTipe"]:checked');
    const tipe = tipeEl ? tipeEl.value : 'tagihan';
    const alertBox = document.getElementById('waTestAlert');
    const spinner = document.getElementById('waTestSpinner');
    const icon = document.getElementById('waTestIcon');
    const btn = document.getElementById('btnExecuteWaTest');

    if (!phone) {
        alertBox.className = 'alert alert-warning border-0';
        alertBox.textContent = 'Silakan masukkan nomor tujuan WhatsApp terlebih dahulu.';
        alertBox.classList.remove('d-none');
        return;
    }

    spinner.classList.remove('d-none');
    icon.classList.add('d-none');
    btn.disabled = true;
    alertBox.classList.add('d-none');

    const tplTagihan = document.getElementById('inputTagihan') ? document.getElementById('inputTagihan').value : '';
    const tplBayar   = document.getElementById('inputPembayaran') ? document.getElementById('inputPembayaran').value : '';

    const payload = new URLSearchParams();
    payload.append('target_phone', phone);
    payload.append('tipe', tipe);
    payload.append('template_tagihan', tplTagihan);
    payload.append('template_pembayaran', tplBayar);

    fetch('<?= base_url('admin/settings/payment/test-wa') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: payload.toString()
    })
    .then(r => r.json())
    .then(data => {
        spinner.classList.add('d-none');
        icon.classList.remove('d-none');
        btn.disabled = false;

        alertBox.classList.remove('d-none', 'alert-success', 'alert-danger');
        if (data.success) {
            alertBox.classList.add('alert-success');
            alertBox.innerHTML = '<i class="bi bi-check-circle-fill me-2"></i>' + data.message;
        } else {
            alertBox.classList.add('alert-danger');
            alertBox.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-2"></i>' + data.message;
        }
    })
    .catch(err => {
        spinner.classList.add('d-none');
        icon.classList.remove('d-none');
        btn.disabled = false;
        alertBox.classList.remove('d-none', 'alert-success');
        alertBox.classList.add('alert-danger');
        alertBox.innerHTML = '<i class="bi bi-x-circle-fill me-2"></i>Gagal memproses permintaan tes kirim: ' + err.message;
    });
}

document.addEventListener('DOMContentLoaded', function() {
    updatePreviewTagihan();
    updatePreviewPembayaran();
});

function addSupportContactRow() {
    const container = document.getElementById('supportContactsContainer');
    if (!container) return;
    const row = document.createElement('div');
    row.className = 'row g-2 align-items-center border rounded-3 p-2 bg-light support-contact-row';
    row.innerHTML = `
        <div class="col-md-4">
            <label class="form-label extra-small fw-semibold text-muted mb-1">Label / Keperluan</label>
            <input type="text" name="support_contact_label[]" class="form-control form-control-sm" placeholder="Misal: Informasi &amp; Pengaduan">
        </div>
        <div class="col-md-4">
            <label class="form-label extra-small fw-semibold text-muted mb-1">Nama Narahubung (Opsional)</label>
            <input type="text" name="support_contact_name[]" class="form-control form-control-sm" placeholder="Misal: Tata Usaha Keuangan">
        </div>
        <div class="col-md-3">
            <label class="form-label extra-small fw-semibold text-muted mb-1">Nomor WhatsApp</label>
            <input type="text" name="support_contact_phone[]" class="form-control form-control-sm" placeholder="0812-3456-7890">
        </div>
        <div class="col-md-1 text-end pt-md-3">
            <button type="button" class="btn btn-outline-danger btn-sm" title="Hapus nomor ini" onclick="removeDynamicRow(this, 'support-contact-row', '#supportContactsContainer', true)">
                <i class="bi bi-trash"></i>
            </button>
        </div>
    `;
    container.appendChild(row);
}

function addArchiveLinkRow() {
    const container = document.getElementById('archiveLinksContainer');
    if (!container) return;
    const hint = document.getElementById('archiveEmptyHint');
    if (hint) hint.classList.add('d-none');
    const row = document.createElement('div');
    row.className = 'row g-2 align-items-center border rounded-3 p-2 bg-light archive-link-row';
    row.innerHTML = `
        <div class="col-md-5">
            <label class="form-label extra-small fw-semibold text-muted mb-1">Judul / Keterangan Tahun</label>
            <input type="text" name="archive_link_label[]" class="form-control form-control-sm" placeholder="Misal: Arsip Pembayaran TA 2024/2025 &amp; Sebelumnya">
        </div>
        <div class="col-md-6">
            <label class="form-label extra-small fw-semibold text-muted mb-1">URL Eksternal (https://...)</label>
            <input type="url" name="archive_link_url[]" class="form-control form-control-sm" placeholder="https://arsip.bayaran.sekolah.sch.id">
        </div>
        <div class="col-md-1 text-end pt-md-3">
            <button type="button" class="btn btn-outline-danger btn-sm" title="Hapus tautan arsip" onclick="removeDynamicRow(this, 'archive-link-row', '#archiveLinksContainer', false)">
                <i class="bi bi-trash"></i>
            </button>
        </div>
    `;
    container.appendChild(row);
}

function removeDynamicRow(btn, rowClass, containerSel, keepOneEmpty) {
    const container = document.querySelector(containerSel);
    const row = btn.closest('.' + rowClass);
    if (!container || !row) return;
    const rows = container.querySelectorAll('.' + rowClass);
    if (keepOneEmpty && rows.length <= 1) {
        row.querySelectorAll('input').forEach(inp => { inp.value = ''; });
        return;
    }
    row.remove();
    if (!keepOneEmpty && container.querySelectorAll('.' + rowClass).length === 0) {
        const hint = document.getElementById('archiveEmptyHint');
        if (hint) hint.classList.remove('d-none');
    }
}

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
