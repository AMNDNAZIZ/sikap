<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <?php
        $printSemVal   = (int) ($atp['semester'] ?? 0);
        $printSemLabel = $printSemVal === 1 ? 'Semester 1 (Ganjil)' : ($printSemVal === 2 ? 'Semester 2 (Genap)' : '');
    ?>
    <title>Cetak Modul Ajar - <?= esc($subject['name']) ?><?= $printSemLabel ? ' - ' . esc($printSemLabel) : '' ?></title>
    <?= $this->include('partials/favicon') ?>
    <style>
        @page {
            size: portrait;
            margin: 1.5cm;
        }
        body {
            font-family: 'Times New Roman', Times, serif, Arial, sans-serif;
            font-size: 12pt;
            line-height: 1.4;
            color: #000;
            margin: 0;
            padding: 0;
        }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        
        /* Toolbar Kontrol Cetak (Tidak ikut tercetak) */
        .print-toolbar {
            background: #ffffff;
            border-bottom: 2px solid #0d6efd;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            padding: 10px 20px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            font-size: 13px;
        }
        .toolbar-left, .toolbar-center {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .toolbar-separator {
            width: 1px;
            height: 24px;
            background: #dee2e6;
            margin: 0 4px;
        }
        .btn-toolbar {
            padding: 6px 14px;
            border-radius: 6px;
            border: 1px solid transparent;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease-in-out;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .btn-print { background: #0d6efd; color: #fff; }
        .btn-print:hover { background: #0b5ed7; }
        .btn-close-print { background: #6c757d; color: #fff; }
        .btn-close-print:hover { background: #5c636a; }
        
        .sig-option-group {
            display: flex;
            align-items: center;
            gap: 6px;
            background: #f8f9fa;
            padding: 5px 10px;
            border-radius: 6px;
            border: 1px solid #e9ecef;
        }
        .sig-label {
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            color: #212529;
            margin: 0;
            user-select: none;
        }
        .sig-badge {
            font-size: 10px;
            padding: 2px 6px;
            border-radius: 4px;
            font-weight: bold;
        }
        .badge-success { background: #d1e7dd; color: #0f5132; }
        .badge-warning { background: #fff3cd; color: #664d03; }
        .badge-sem-1 { background: #cfe2ff; color: #084298; }
        .badge-sem-2 { background: #cff4fc; color: #055160; }
        
        .btn-sig-upload {
            background: #e7f1ff;
            color: #0d6efd;
            border: 1px solid #b6d4fe;
            border-radius: 4px;
            padding: 3px 8px;
            font-size: 11px;
            cursor: pointer;
            font-weight: 500;
            transition: background 0.15s;
        }
        .btn-sig-upload:hover {
            background: #cfe2ff;
        }
        .input-date {
            padding: 3px 8px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 12px;
            font-family: inherit;
        }
        
        .content-wrapper {
            padding: 0 1.5cm;
        }
        
        .signature-section {
            width: 100%;
            margin-top: 50px;
            padding: 0 1.5cm 1.5cm 1.5cm;
            box-sizing: border-box;
            display: flex;
            justify-content: space-between;
            clear: both;
            page-break-inside: avoid;
        }
        .signature-block {
            width: 45%;
            text-align: center;
        }
        .signature-space {
            min-height: 85px;
            height: 85px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 6px 0;
            position: relative;
        }
        .signature-img {
            max-height: 80px;
            max-width: 190px;
            object-fit: contain;
            display: block;
            margin: 0 auto;
        }
        .d-none { display: none !important; }
        
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; padding: 0; }
            .content-wrapper { padding: 0; }
            .signature-section { padding: 0; }
        }

        /* Adjusting standard tags generated by AI/CKEditor */
        table {
            border-collapse: collapse;
            width: 100%;
            margin-bottom: 1em;
        }
        table, th, td {
            border: 1px solid black;
        }
        
        th, td {
            padding: 5px;
        }
        h1, h2, h3, h4 {
            margin-top: 1em;
            margin-bottom: 0.5em;
        }
    </style>
</head>
<body>
    <!-- Toolbar Kontrol Cetak (Tidak tampil saat print) -->
    <div class="no-print print-toolbar">
        <div class="toolbar-left">
            <button type="button" class="btn-toolbar btn-print" onclick="window.print()">
                🖨️ Cetak Dokumen
            </button>
            <button type="button" class="btn-toolbar btn-close-print" onclick="window.close()">
                ❌ Tutup
            </button>
        </div>

        <div class="toolbar-center">
            <?php if ($printSemLabel !== ''): ?>
            <div class="sig-option-group">
                <span class="sig-badge <?= $printSemVal === 1 ? 'badge-sem-1' : 'badge-sem-2' ?>" style="font-size: 11px;">
                    <?= esc($printSemLabel) ?>
                </span>
            </div>
            <div class="toolbar-separator"></div>
            <?php endif; ?>
            <!-- Opsi TTD Kepala Sekolah -->
            <div class="sig-option-group">
                <label class="sig-label">
                    <input type="checkbox" id="chk_ttd_kepsek" <?= !empty($principal_sig_base64) ? 'checked' : '' ?> onchange="toggleSignature('kepsek', this.checked)">
                    <span>TTD Kepsek</span>
                </label>
                <span id="badge_kepsek" class="sig-badge <?= !empty($principal_sig_base64) ? 'badge-success' : 'badge-warning' ?>">
                    <?= !empty($principal_sig_base64) ? 'Scan Tersedia' : 'Belum Ada' ?>
                </span>
                <button type="button" class="btn-sig-upload" onclick="triggerUpload('principal')">
                    📁 <?= !empty($principal_sig_base64) ? 'Ganti TTD' : 'Upload TTD' ?>
                </button>
            </div>

            <div class="toolbar-separator"></div>

            <!-- Opsi TTD Guru Mapel -->
            <div class="sig-option-group">
                <label class="sig-label">
                    <input type="checkbox" id="chk_ttd_guru" <?= !empty($teacher_sig_base64) ? 'checked' : '' ?> onchange="toggleSignature('guru', this.checked)">
                    <span>TTD Guru</span>
                </label>
                <span id="badge_guru" class="sig-badge <?= !empty($teacher_sig_base64) ? 'badge-success' : 'badge-warning' ?>">
                    <?= !empty($teacher_sig_base64) ? 'Scan Tersedia' : 'Belum Ada' ?>
                </span>
                <button type="button" class="btn-sig-upload" onclick="triggerUpload('teacher')">
                    📁 <?= !empty($teacher_sig_base64) ? 'Ganti TTD' : 'Upload TTD' ?>
                </button>
            </div>

            <div class="toolbar-separator"></div>

            <!-- Opsi Titimangsa Tanggal -->
            <div class="sig-option-group">
                <label class="sig-label" style="font-size: 11px; color: #555;">Titimangsa:</label>
                <input type="date" id="input_titimangsa_date" value="<?= esc($current_date_iso) ?>" class="input-date" onchange="updateTitimangsaDate(this.value)">
            </div>
        </div>
    </div>

    <!-- Hidden input untuk trigger upload file tanda tangan -->
    <input type="file" id="input_sig_file" accept="image/png,image/jpeg,image/webp" style="display:none;" onchange="handleFileSelected(this)">

    <!-- Generated Content -->
    <div class="content-wrapper">
        <?php
            // Bersihkan format judul lama "Bagian X (Judul)" menjadi "X. Judul"
            $content = $modul['content'];
            $content = preg_replace('/<h3>\s*Bagian\s+([A-K])\s*\(([^)]+)\)\s*<\/h3>/i', '<h3>$1. $2</h3>', $content);
            $content = preg_replace('/<h3>\s*Bagian\s+([A-K])\s*[:\-–]\s*(.+?)\s*<\/h3>/i', '<h3>$1. $2</h3>', $content);

            // Normalisasi HTML hasil AI: tutup otomatis tag <table>/<tr>/<td> yang menggantung
            // agar blok tanda tangan tidak ikut masuk ke dalam sel tabel terakhir.
            if (trim($content) !== '' && class_exists('DOMDocument')) {
                $dom = new DOMDocument('1.0', 'UTF-8');
                libxml_use_internal_errors(true);
                // Bungkus dengan wrapper + deklarasi charset agar UTF-8 terbaca benar
                $dom->loadHTML(
                    '<?xml encoding="UTF-8"><div id="__ma_wrap">' . $content . '</div>',
                    LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
                );
                libxml_clear_errors();
                $wrap = $dom->getElementById('__ma_wrap');
                if ($wrap) {
                    $fixed = '';
                    foreach ($wrap->childNodes as $child) {
                        $fixed .= $dom->saveHTML($child);
                    }
                    $content = $fixed;
                }
            }

            echo $content;
        ?>
    </div>

    <div style="clear: both;"></div>

    <div class="signature-section">
        <div class="signature-block">
            Mengetahui,<br>
            Kepala Sekolah
            <div class="signature-space">
                <img id="img_ttd_kepsek" 
                     class="signature-img <?= empty($principal_sig_base64) ? 'd-none' : '' ?>" 
                     src="<?= $principal_sig_base64 ?: '' ?>" 
                     alt="Tanda Tangan Kepala Sekolah">
            </div>
            <strong><?= esc($school['headmaster'] ?? '-') ?></strong><br>
            NIP <?= esc($school['principal_nip'] ?? '-') ?>
        </div>
        <div class="signature-block">
            <span><?= esc($school['city_regency'] ?? 'Indramayu') ?></span>, 
            <span id="doc_titimangsa_date"><?= esc($formatted_date) ?></span><br>
            Guru Kelas/Mapel
            <div class="signature-space">
                <img id="img_ttd_guru" 
                     class="signature-img <?= empty($teacher_sig_base64) ? 'd-none' : '' ?>" 
                     src="<?= $teacher_sig_base64 ?: '' ?>" 
                     alt="Tanda Tangan Guru">
            </div>
            <strong><?= esc($teacher['name'] ?? '-') ?></strong><br>
            NIP <?= esc($teacher['nip'] ?? '-') ?>
        </div>
    </div>

    <script>
    let currentUploadType = null;
    const teacherId = <?= (int)($teacher_id ?? 0) ?>;
    const uploadUrl = '<?= base_url("admin/administrasi-guru/modul-ajar/upload-signature") ?>';
    const csrfName  = '<?= csrf_token() ?>';
    let csrfHash    = '<?= csrf_hash() ?>';

    // Inisialisasi status tanda tangan dari localStorage jika pernah disimpan
    document.addEventListener('DOMContentLoaded', function () {
        const savedKepsek = localStorage.getItem('modul_ajar_ttd_kepsek');
        const savedGuru   = localStorage.getItem('modul_ajar_ttd_guru');

        if (savedKepsek !== null) {
            const isChecked = savedKepsek === '1';
            const chk = document.getElementById('chk_ttd_kepsek');
            const img = document.getElementById('img_ttd_kepsek');
            if (img.getAttribute('src')) {
                chk.checked = isChecked;
                if (!isChecked) img.classList.add('d-none');
                else img.classList.remove('d-none');
            }
        }

        if (savedGuru !== null) {
            const isChecked = savedGuru === '1';
            const chk = document.getElementById('chk_ttd_guru');
            const img = document.getElementById('img_ttd_guru');
            if (img.getAttribute('src')) {
                chk.checked = isChecked;
                if (!isChecked) img.classList.add('d-none');
                else img.classList.remove('d-none');
            }
        }
    });

    function toggleSignature(type, show) {
        const img = document.getElementById(type === 'kepsek' ? 'img_ttd_kepsek' : 'img_ttd_guru');
        if (!img) return;

        if (show) {
            if (!img.getAttribute('src')) {
                alert('Tanda tangan scan ' + (type === 'kepsek' ? 'Kepala Sekolah' : 'Guru') + ' belum diunggah. Silakan klik tombol "Upload TTD".');
                document.getElementById(type === 'kepsek' ? 'chk_ttd_kepsek' : 'chk_ttd_guru').checked = false;
                return;
            }
            img.classList.remove('d-none');
        } else {
            img.classList.add('d-none');
        }

        localStorage.setItem('modul_ajar_ttd_' + type, show ? '1' : '0');
    }

    function triggerUpload(type) {
        currentUploadType = type;
        const fileInput = document.getElementById('input_sig_file');
        fileInput.value = '';
        fileInput.click();
    }

    function handleFileSelected(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];

        if (file.size > 2 * 1024 * 1024) {
            alert('Ukuran file maksimal 2 MB.');
            return;
        }

        const formData = new FormData();
        formData.append('type', currentUploadType);
        formData.append('teacher_id', teacherId);
        formData.append('signature_file', file);
        formData.append(csrfName, csrfHash);

        const targetBadge = document.getElementById(currentUploadType === 'principal' ? 'badge_kepsek' : 'badge_guru');
        const prevBadgeText = targetBadge.textContent;
        targetBadge.textContent = 'Mengunggah...';

        fetch(uploadUrl, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(async res => {
            const data = await res.json();
            return data;
        })
        .then(data => {
            if (data.success && data.base64) {
                if (currentUploadType === 'principal') {
                    const img = document.getElementById('img_ttd_kepsek');
                    img.src = data.base64;
                    img.classList.remove('d-none');
                    document.getElementById('chk_ttd_kepsek').checked = true;
                    targetBadge.className = 'sig-badge badge-success';
                    targetBadge.textContent = 'Scan Tersedia';
                    localStorage.setItem('modul_ajar_ttd_kepsek', '1');
                } else {
                    const img = document.getElementById('img_ttd_guru');
                    img.src = data.base64;
                    img.classList.remove('d-none');
                    document.getElementById('chk_ttd_guru').checked = true;
                    targetBadge.className = 'sig-badge badge-success';
                    targetBadge.textContent = 'Scan Tersedia';
                    localStorage.setItem('modul_ajar_ttd_guru', '1');
                }
                alert(data.message || 'Tanda tangan berhasil diperbarui!');
            } else {
                targetBadge.textContent = prevBadgeText;
                alert(data.message || 'Gagal mengunggah tanda tangan.');
            }
        })
        .catch(err => {
            targetBadge.textContent = prevBadgeText;
            alert('Terjadi kesalahan saat mengunggah: ' + err.message);
        });
    }

    function updateTitimangsaDate(val) {
        if (!val) return;
        const months = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        const parts = val.split('-');
        if (parts.length === 3) {
            const d = parseInt(parts[2], 10);
            const m = months[parseInt(parts[1], 10) - 1] || '';
            const y = parts[0];
            const formatted = d + ' ' + m + ' ' + y;
            document.getElementById('doc_titimangsa_date').textContent = formatted;
        }
    }
    </script>
</body>
</html>
