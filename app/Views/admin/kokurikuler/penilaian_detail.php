<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<style>
    .table-penilaian {
        font-size: 0.9rem;
    }
    .table-penilaian th {
        background-color: #f8f9fa;
        position: sticky;
        top: 0;
        z-index: 10;
    }
    .select-capaian {
        width: 120px;
        font-size: 0.85rem;
    }
    .input-catatan {
        min-width: 200px;
        font-size: 0.85rem;
    }
    .filter-section {
        background-color: #f8f9fa;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 20px;
    }
    .badge-dimensi {
        font-size: 0.9rem;
        padding: 8px 12px;
    }
</style>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="mb-0"><?= esc($title) ?></h5>
            <small class="text-muted">
                <?= esc($document['year_name']) ?> - Semester <?= esc($document['semester']) ?> | 
                Fase <?= esc($document['fase']) ?> - <?= !empty($document['class_name']) ? esc($document['class_name']) : ('Kelas ' . esc($document['level_kelas'])) ?>
            </small>
        </div>
        <a href="<?= base_url('admin/kokurikuler/penilaian') ?>" class="btn btn-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>

    <!-- Filter Section -->
    <div class="filter-section">
        <div class="row align-items-end">
            <div class="col-md-4">
                <label class="form-label fw-bold"><i class="bi bi-star-fill text-primary"></i> Pilih Dimensi Profil</label>
                <select id="filterDimensi" class="form-select">
                    <option value="">-- Pilih Dimensi --</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold"><i class="bi bi-arrow-return-right text-secondary"></i> Pilih Sub Dimensi</label>
                <select id="filterSubDimensi" class="form-select" disabled>
                    <option value="">-- Pilih Dimensi terlebih dahulu --</option>
                </select>
            </div>
            <div class="col-md-4">
                <button type="button" id="btnLoadPenilaian" class="btn btn-primary w-100" disabled>
                    <i class="bi bi-search"></i> Tampilkan Penilaian
                </button>
            </div>
        </div>
    </div>

    <!-- Selected Info -->
    <div id="selectedInfo" class="alert alert-info d-none">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <strong><i class="bi bi-info-circle"></i> Penilaian untuk:</strong><br>
                <span class="badge bg-primary badge-dimensi me-2" id="infoDimensi"></span>
                <span class="badge bg-secondary badge-dimensi" id="infoSubDimensi"></span>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" id="btnSaveSelected" class="btn btn-outline-success bg-white" disabled>
                    <i class="bi bi-check2-square"></i> Simpan Terpilih (<span id="saveSelectedCount">0</span>)
                </button>
                <button type="button" id="btnSaveAll" class="btn btn-success">
                    <i class="bi bi-save"></i> Simpan Semua Penilaian
                </button>
            </div>
        </div>
    </div>

    <!-- Pengisian Masal Cepat (Semua Siswa / Siswa Terpilih) -->
    <div id="bulkFillSection" class="card border-primary shadow-sm mb-3 d-none">
        <div class="card-header bg-primary-subtle text-primary-emphasis py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <strong><i class="bi bi-lightning-charge-fill"></i> Pengisian Masal (Semua Siswa / Siswa Terpilih)</strong>
            <div class="d-flex gap-2">
                <button type="button" id="btnSelectUnsaved" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-filter-square"></i> Pilih Belum Tersimpan
                </button>
            </div>
        </div>
        <div class="card-body py-3">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Capaian Masal</label>
                    <select id="bulkCapaian" class="form-select form-select-sm">
                        <option value="Berkembang">🟡 Berkembang</option>
                        <option value="Cakap" selected>🔵 Cakap</option>
                        <option value="Mahir">🟢 Mahir</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Catatan Masal (Opsional)</label>
                    <input type="text" id="bulkCatatan" class="form-control form-control-sm" placeholder="Ketik catatan jika ingin diisi serentak...">
                    <div class="form-check mt-1">
                        <input class="form-check-input" type="checkbox" id="bulkApplyCatatan">
                        <label class="form-check-label small text-muted" for="bulkApplyCatatan">
                            Ikut terapkan/timpa catatan pada siswa sasaran
                        </label>
                    </div>
                </div>
                <div class="col-md-5 d-flex flex-wrap gap-2 justify-content-md-end">
                    <button type="button" id="btnApplySelected" class="btn btn-outline-primary btn-sm" disabled>
                        <i class="bi bi-check-square"></i> Terapkan ke Terpilih (<span id="applySelectedCount">0</span>)
                    </button>
                    <button type="button" id="btnApplyAll" class="btn btn-primary btn-sm">
                        <i class="bi bi-people-fill"></i> Terapkan ke Semua Siswa
                    </button>
                </div>
            </div>
            <small class="text-muted d-block mt-2">
                Setelah menerapkan capaian/catatan, Anda masih bisa menyesuaikan baris tertentu lalu klik <strong>Simpan Terpilih</strong> atau <strong>Simpan Semua Penilaian</strong>.
            </small>
        </div>
    </div>

    <!-- Progress Summary -->
    <div id="progressSection" class="card shadow-sm mb-3 d-none">
        <div class="card-body py-2">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <strong>Progress Penilaian:</strong> 
                    <span id="progressText">0 dari 0 siswa (0%)</span>
                </div>
                <div class="col-md-4">
                    <div class="progress" style="height: 25px;">
                        <div id="progressBar" class="progress-bar bg-secondary" role="progressbar" style="width: 0%;">
                            0%
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Penilaian -->
    <div id="penilaianSection" class="d-none">
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                    <table class="table table-penilaian table-hover mb-0">
                        <thead>
                            <tr>
                                <th width="4%" class="text-center">
                                    <input type="checkbox" class="form-check-input" id="checkAllStudents" title="Pilih semua siswa">
                                </th>
                                <th width="5%">No</th>
                                <th width="14%">NIS</th>
                                <th width="25%">Nama Siswa</th>
                                <th width="15%">Capaian</th>
                                <th width="37%">Catatan</th>
                            </tr>
                        </thead>
                        <tbody id="penilaianTableBody">
                            <!-- Data will be loaded here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Empty State -->
    <div id="emptyState" class="card shadow-sm">
        <div class="card-body text-center py-5">
            <i class="bi bi-clipboard-data text-muted" style="font-size: 3rem;"></i>
            <h5 class="mt-3 text-muted">Pilih Dimensi dan Sub Dimensi</h5>
            <p class="text-muted">Pilih dimensi dan sub dimensi di atas untuk mulai melakukan penilaian</p>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    const documentId = <?= $document['id'] ?>;
    let rubrikData = [];
    let studentsData = [];
    let currentRubrikId = null;
    let penilaianData = {}; // Store all penilaian data

    // Load rubrik data
    loadRubrikData();

    function loadRubrikData() {
        $.ajax({
            url: '<?= base_url('admin/kokurikuler/penilaian/get-rubrik') ?>/' + documentId,
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success && response.rubrik) {
                    rubrikData = response.rubrik;
                    populateDimensiFilter();
                } else {
                    alert('Gagal memuat rubrik: ' + (response.message || 'Unknown error'));
                }
            },
            error: function(xhr) {
                console.error('Error loading rubrik:', xhr);
                alert('Terjadi kesalahan saat memuat rubrik. Cek console untuk detail.');
            }
        });
    }

    function populateDimensiFilter() {
        const dimensiSet = new Set();
        rubrikData.forEach(r => {
            if (r.dimensi_profil) {
                dimensiSet.add(r.dimensi_profil);
            }
        });

        const $select = $('#filterDimensi');
        $select.empty().append('<option value="">-- Pilih Dimensi --</option>');
        
        dimensiSet.forEach(dimensi => {
            $select.append($('<option>', {
                value: dimensi,
                text: dimensi
            }));
        });

        // Jika hanya ada 1 dimensi, otomatis pilih untuk mempercepat akses guru
        if (dimensiSet.size === 1) {
            const firstDim = Array.from(dimensiSet)[0];
            $select.val(firstDim).trigger('change');
        }
    }

    // Handle dimensi change
    $('#filterDimensi').on('change', function() {
        const selectedDimensi = $(this).val();
        const $subDimensiSelect = $('#filterSubDimensi');
        
        $subDimensiSelect.empty().prop('disabled', true);
        $('#btnLoadPenilaian').prop('disabled', true);
        
        if (selectedDimensi) {
            const matchingRubriks = rubrikData.filter(r => r.dimensi_profil === selectedDimensi);
            $subDimensiSelect.append('<option value="">-- Pilih Sub Dimensi --</option>');

            matchingRubriks.forEach(r => {
                const label = (r.sub_dimensi && r.sub_dimensi.trim() !== '')
                    ? r.sub_dimensi
                    : (r.aspek_dinilai || ('Aspek #' + r.id));
                $subDimensiSelect.append($('<option>', {
                    value: String(r.id),
                    text: label
                }));
            });
            
            $subDimensiSelect.prop('disabled', false);

            // Jika hanya ada 1 sub dimensi/aspek di dimensi ini, pilih otomatis dan langsung muat siswa
            if (matchingRubriks.length === 1) {
                $subDimensiSelect.val(String(matchingRubriks[0].id)).trigger('change');
                $('#btnLoadPenilaian').trigger('click');
            }
        } else {
            $subDimensiSelect.append('<option value="">-- Pilih Dimensi terlebih dahulu --</option>');
        }
    });

    // Handle sub dimensi change
    $('#filterSubDimensi').on('change', function() {
        const selectedRubrikId = $(this).val();
        $('#btnLoadPenilaian').prop('disabled', !selectedRubrikId);
    });

    // Handle load penilaian
    $('#btnLoadPenilaian').on('click', function() {
        const selectedDimensi = $('#filterDimensi').val();
        const selectedRubrikId = $('#filterSubDimensi').val();
        const selectedSubLabel = $('#filterSubDimensi option:selected').text();
        
        if (!selectedDimensi || !selectedRubrikId) {
            alert('Pilih dimensi dan sub dimensi terlebih dahulu');
            return;
        }
        
        const rubrik = rubrikData.find(r => String(r.id) === String(selectedRubrikId));
        if (!rubrik) {
            alert('Rubrik tidak ditemukan!');
            return;
        }
        
        currentRubrikId = rubrik.id;
        $('#infoDimensi').text(selectedDimensi);
        $('#infoSubDimensi').text(selectedSubLabel);
        $('#selectedInfo').removeClass('d-none');
        
        loadPenilaianData();
    });

    function loadPenilaianData() {
        console.log('=== LOAD PENILAIAN DATA ===');
        console.log('Document ID:', documentId);
        console.log('Current Rubrik ID:', currentRubrikId);
        
        if (!currentRubrikId) {
            console.error('ERROR: currentRubrikId is null or undefined!');
            alert('Error: Rubrik ID tidak valid');
            return;
        }
        
        const url = '<?= base_url('admin/kokurikuler/penilaian/get-students-penilaian') ?>/' + documentId + '/' + currentRubrikId;
        console.log('AJAX URL:', url);
        console.log('Sending AJAX request NOW...');
        
        $.ajax({
            url: url,
            type: 'GET',
            dataType: 'json',
            beforeSend: function(xhr) {
                console.log('✓ AJAX beforeSend triggered');
                console.log('XHR object:', xhr);
            },
            success: function(response) {
                console.log('✓ AJAX Success! Response:', response);
                
                // Show debug info if available
                if (response.debug) {
                    console.log('📊 DEBUG INFO:', response.debug);
                    console.log('  - Document ID:', response.debug.document_id);
                    console.log('  - Rubrik ID:', response.debug.rubrik_id);
                    console.log('  - Class ID:', response.debug.class_id);
                    console.log('  - Year ID:', response.debug.year_id);
                    console.log('  - Students Count:', response.debug.students_count);
                }
                
                if (response.success) {
                    studentsData = response.students;
                    penilaianData = response.penilaian_data || {};
                    console.log('Students data:', studentsData);
                    console.log('Students count:', studentsData.length);
                    console.log('Penilaian data:', penilaianData);
                    console.log('Penilaian data keys:', Object.keys(penilaianData));
                    // Test lookup for first student
                    if (studentsData.length > 0) {
                        const firstId = studentsData[0].id;
                        console.log('First student id:', firstId, 'type:', typeof firstId);
                        console.log('penilaian_data type:', Array.isArray(penilaianData) ? 'array' : typeof penilaianData);
                        console.log('Lookup penilaianData[firstId]:', penilaianData[firstId]);
                        console.log('Lookup penilaianData[parseInt(firstId)]:', penilaianData[parseInt(firstId)]);
                    }
                    renderPenilaianTable();
                    
                    $('#emptyState').addClass('d-none');
                    $('#bulkFillSection').removeClass('d-none');
                    $('#penilaianSection').removeClass('d-none');
                    $('#progressSection').removeClass('d-none');
                } else {
                    console.error('Response not success:', response.message);
                    alert('Gagal memuat data: ' + response.message);
                }
            },
            error: function(xhr, status, error) {
                console.error('✗ AJAX Error!');
                console.error('Status:', status);
                console.error('Error:', error);
                console.error('XHR Status:', xhr.status);
                console.error('Response:', xhr.responseText);
                alert('Terjadi kesalahan saat memuat data penilaian\nStatus: ' + status + '\nError: ' + error);
            },
            complete: function() {
                console.log('✓ AJAX complete (finished)');
            }
        });
        
        console.log('AJAX request initiated (waiting for response...)');
    }

    function renderPenilaianTable() {
        const $tbody = $('#penilaianTableBody');
        $tbody.empty();
        $('#checkAllStudents').prop('checked', false);
        
        if (studentsData.length === 0) {
            $tbody.append('<tr><td colspan="6" class="text-center py-4 text-muted">Tidak ada siswa ditemukan</td></tr>');
            updateSelectionState();
            updateProgress();
            return;
        }
        
        studentsData.forEach((student, index) => {
            const sid = String(student.id);
            const penilaian = penilaianData[sid] || penilaianData[parseInt(sid)] || {};
            const capaian = penilaian.capaian || 'Cakap';
            const catatan = penilaian.catatan || '';
            const isSaved = !!(penilaianData[sid] || penilaianData[parseInt(sid)]);
            
            const savedBadge = isSaved 
                ? '<span class="badge bg-success ms-1" style="font-size:0.7rem;">✓ Tersimpan</span>'
                : '<span class="badge bg-warning text-dark ms-1" style="font-size:0.7rem;">Belum disimpan</span>';
            
            const row = `
                <tr data-student-id="${student.id}" data-saved="${isSaved}">
                    <td class="text-center">
                        <input type="checkbox" class="form-check-input student-checkbox" data-student-id="${student.id}">
                    </td>
                    <td>${index + 1}</td>
                    <td>${escapeHtml(student.nis)}</td>
                    <td>${escapeHtml(student.name)} ${savedBadge}</td>
                    <td>
                        <select class="form-select form-select-sm select-capaian" data-student-id="${student.id}">
                            <option value="Berkembang" ${capaian === 'Berkembang' ? 'selected' : ''}>🟡 Berkembang</option>
                            <option value="Cakap" ${capaian === 'Cakap' ? 'selected' : ''}>🔵 Cakap</option>
                            <option value="Mahir" ${capaian === 'Mahir' ? 'selected' : ''}>🟢 Mahir</option>
                        </select>
                    </td>
                    <td>
                        <input type="text" class="form-control form-control-sm input-catatan" 
                               data-student-id="${student.id}" 
                               value="${escapeHtml(catatan)}"
                               placeholder="Catatan untuk ${escapeHtml(student.name)}...">
                    </td>
                </tr>
            `;
            $tbody.append(row);
        });
        
        updateSelectionState();
        updateProgress();
    }

    function updateSelectionState() {
        const total = $('.student-checkbox').length;
        const checked = $('.student-checkbox:checked').length;
        $('#applySelectedCount, #saveSelectedCount').text(checked);
        $('#btnApplySelected, #btnSaveSelected').prop('disabled', checked === 0);
        $('#checkAllStudents').prop('checked', total > 0 && checked === total);
    }

    $('#checkAllStudents').on('change', function() {
        const isChecked = $(this).is(':checked');
        $('.student-checkbox').prop('checked', isChecked);
        updateSelectionState();
    });

    $(document).on('change', '.student-checkbox', function() {
        updateSelectionState();
    });

    $('#btnSelectUnsaved').on('click', function() {
        $('.student-checkbox').prop('checked', false);
        $('tr[data-saved="false"] .student-checkbox').prop('checked', true);
        updateSelectionState();
    });

    function applyBulkToRows($rows) {
        if ($rows.length === 0) {
            alert('Pilih minimal 1 siswa terlebih dahulu.');
            return;
        }
        const capaian = $('#bulkCapaian').val();
        const catatan = $('#bulkCatatan').val();
        const applyCatatan = $('#bulkApplyCatatan').is(':checked');

        $rows.each(function() {
            $(this).find('.select-capaian').val(capaian);
            if (applyCatatan) {
                $(this).find('.input-catatan').val(catatan);
            }
        });
    }

    $('#btnApplySelected').on('click', function() {
        const $selectedRows = $('.student-checkbox:checked').closest('tr');
        applyBulkToRows($selectedRows);
    });

    $('#btnApplyAll').on('click', function() {
        const $allRows = $('#penilaianTableBody tr[data-student-id]');
        if ($allRows.length === 0) return;
        applyBulkToRows($allRows);
    });

    function updateProgress() {
        // Count only students that have been SAVED (data-saved="true"), not just filled in UI
        let saved = 0;
        $('tr[data-student-id]').each(function() {
            if ($(this).attr('data-saved') === 'true') {
                saved++;
            }
        });
        
        const total = studentsData.length;
        const percentage = total > 0 ? Math.round((saved / total) * 100) : 0;
        
        $('#progressText').text(`${saved} dari ${total} siswa tersimpan (${percentage}%)`);
        $('#progressBar').css('width', percentage + '%').text(percentage + '%');
        
        // Update progress bar color
        let progressClass = 'bg-secondary';
        if (percentage === 100) {
            progressClass = 'bg-success';
        } else if (percentage > 0) {
            progressClass = 'bg-warning';
        }
        $('#progressBar').removeClass('bg-secondary bg-warning bg-success').addClass(progressClass);
    }

    function savePenilaianRows($rows, $btn, originalHtml) {
        if ($rows.length === 0) {
            alert('Tidak ada data siswa untuk disimpan.');
            return;
        }

        const penilaianList = [];
        $rows.each(function() {
            const studentId = $(this).data('student-id');
            const capaian = $(this).find('.select-capaian').val();
            const catatan = $(this).find('.input-catatan').val();

            penilaianList.push({
                student_id: studentId,
                rubrik_id: currentRubrikId,
                capaian: capaian,
                catatan: catatan
            });
        });

        $('#btnSaveAll, #btnSaveSelected').prop('disabled', true);
        $btn.html('<i class="bi bi-hourglass-split"></i> Menyimpan...');

        $.ajax({
            url: '<?= base_url('admin/kokurikuler/penilaian/save-batch') ?>',
            type: 'POST',
            data: {
                <?= csrf_token() ?>: '<?= csrf_hash() ?>',
                document_id: documentId,
                rubrik_id: currentRubrikId,
                penilaian_list: JSON.stringify(penilaianList)
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    penilaianList.forEach(item => {
                        const obj = { capaian: item.capaian, catatan: item.catatan };
                        penilaianData[String(item.student_id)] = obj;
                        penilaianData[parseInt(item.student_id)] = obj;
                        const $row = $(`tr[data-student-id="${item.student_id}"]`);
                        $row.attr('data-saved', 'true');
                        $row.find('.badge').removeClass('bg-warning text-dark').addClass('bg-success').text('✓ Tersimpan');
                    });

                    updateProgress();
                    alert('✓ ' + (response.message || 'Penilaian berhasil disimpan!'));
                } else {
                    alert('Error: ' + response.message);
                }
            },
            error: function(xhr) {
                console.error('Error saving penilaian:', xhr);
                alert('Terjadi kesalahan saat menyimpan penilaian');
            },
            complete: function() {
                $('#btnSaveAll').prop('disabled', false).html('<i class="bi bi-save"></i> Simpan Semua Penilaian');
                $btn.html(originalHtml);
                updateSelectionState();
            }
        });
    }

    $('#btnSaveSelected').on('click', function() {
        const $selectedRows = $('.student-checkbox:checked').closest('tr[data-student-id]');
        savePenilaianRows($selectedRows, $(this), '<i class="bi bi-check2-square"></i> Simpan Terpilih (<span id="saveSelectedCount">' + $selectedRows.length + '</span>)');
    });

    // Save all penilaian
    $('#btnSaveAll').on('click', function() {
        const $allRows = $('#penilaianTableBody tr[data-student-id]');
        savePenilaianRows($allRows, $(this), '<i class="bi bi-save"></i> Simpan Semua Penilaian');
    });

    function escapeHtml(text) {
        if (!text) return '';
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, m => map[m]);
    }
});
</script>
<?= $this->endSection() ?>
