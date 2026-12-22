<?php

namespace App\Services;

use App\Libraries\KopDinasBuilder;
use App\Models\AcademicYearModel;
use App\Models\AuditLogModel;
use App\Models\ClassModel;
use App\Models\OutgoingLetterModel;
use App\Models\SchoolModel;
use App\Models\SettingsModel;
use App\Models\StudentModel;
use App\Models\StudentMutationModel;
use App\Models\StudentRecordModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\Files\UploadedFile;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

/**
 * MutationLetterService — Orkestrasi paket surat mutasi keluar SD:
 * penomoran terintegrasi dengan Surat Keluar, snapshot data immutable,
 * transaksi simpan/batal atomik, auto-isi data siswa, cek BK, dan QR validasi.
 */
class MutationLetterService
{
    public const DEFAULT_ENCLOSURES = [
        'a' => 'Rapor Lengkap',
        'b' => 'Keterangan NISN',
        'c' => 'Permohonan pindah dari orang tua/wali',
        'd' => 'Surat Keterangan telah dikeluarkan dari Aplikasi Dapodik',
        'e' => 'Foto Copy Piagam Akreditasi Sekolah',
        'f' => 'Surat keterangan peserta didik tidak sedang menjalani sanksi karena melakukan pelanggaran terhadap tata tertib sekolah/madrasah.',
    ];

    public const DEFAULT_CLASSIFICATION_CODE = 'PK.01.01';

    protected $db;
    protected StudentMutationModel $mutationModel;
    protected StudentModel $studentModel;
    protected StudentRecordModel $recordModel;
    protected UserModel $userModel;
    protected ClassModel $classModel;
    protected AcademicYearModel $yearModel;
    protected OutgoingLetterModel $letterModel;
    protected SettingsModel $settingsModel;
    protected SchoolModel $schoolModel;

    public function __construct()
    {
        $this->db            = \Config\Database::connect();
        $this->mutationModel = new StudentMutationModel();
        $this->studentModel  = new StudentModel();
        $this->recordModel   = new StudentRecordModel();
        $this->userModel     = new UserModel();
        $this->classModel    = new ClassModel();
        $this->yearModel     = new AcademicYearModel();
        $this->letterModel   = new OutgoingLetterModel();
        $this->settingsModel = new SettingsModel();
        $this->schoolModel   = new SchoolModel();
    }

    public function isSdSchool(?array $school = null): bool
    {
        $school = $school ?? ($this->schoolModel->first() ?: []);
        return (int) ($school['level'] ?? 1) === 1;
    }

    public function getDefaultSemester(): string
    {
        $activeYear = $this->yearModel->where('is_active', 1)->first();
        $raw = (string) ($activeYear['semester'] ?? $this->settingsModel->getValue('active_semester') ?? '');
        $low = strtolower(trim($raw));
        if ($low === '1' || $low === 'ganjil') {
            return '1';
        }
        if ($low === '2' || $low === 'genap') {
            return '2';
        }
        $month = (int) date('n');
        return ($month >= 7) ? '1' : '2';
    }

    /**
     * Pratinjau nomor surat berikutnya tanpa mengonsumsi sequence.
     */
    public function previewNextLetterNumber(?int $year = null, ?string $classificationCode = null): string
    {
        $year    = $year ?? (int) date('Y');
        $padding = (int) ($this->settingsModel->getValue('letter_number_padding') ?? 3);
        $code    = $classificationCode ?: ($this->settingsModel->getValue('letter_default_code') ?: self::DEFAULT_CLASSIFICATION_CODE);

        $curLastSeq = 0;
        if ($this->db->tableExists('letter_number_sequences')) {
            $seqRow = $this->db->table('letter_number_sequences')->where('year', $year)->get()->getRowArray();
            $curLastSeq = max($curLastSeq, (int) ($seqRow['last_sequence'] ?? 0));
        }
        if ($this->db->tableExists('outgoing_letters')) {
            $maxRow = $this->db->table('outgoing_letters')
                ->selectMax('sequence_number')
                ->where('letter_type !=', 'register_sk')
                ->where('YEAR(issued_at)', $year)
                ->get()->getRowArray();
            $curLastSeq = max($curLastSeq, (int) ($maxRow['sequence_number'] ?? 0));
        }

        return OutgoingLetterModel::buildLetterNumber($curLastSeq + 1, $year, $padding, $code);
    }

    /**
     * Ambil data lengkap siswa untuk auto-isi form mutasi keluar.
     * Prioritas orang tua: Ibu -> Ayah -> Wali.
     */
    public function getStudentAutofill(int $studentId): ?array
    {
        $student = $this->studentModel->find($studentId);
        if (! $student) {
            return null;
        }

        $activeYear = $this->yearModel->where('is_active', 1)->first();
        $classId    = null;
        $className  = '';

        if ($activeYear) {
            $record = $this->recordModel
                ->where('student_id', $studentId)
                ->where('academic_year_id', $activeYear['id'])
                ->where('status', 'aktif')
                ->first();
            if (! $record) {
                $record = $this->recordModel
                    ->where('student_id', $studentId)
                    ->where('academic_year_id', $activeYear['id'])
                    ->first();
            }
            if ($record && ! empty($record['class_id'])) {
                $classId = (int) $record['class_id'];
                $cls     = $this->classModel->find($classId);
                $className = (string) ($cls['name'] ?? '');
            }
        }

        // Prioritas orang tua: Ibu -> Ayah -> Wali
        $parentName    = '';
        $parentJob     = '';
        $parentAddress = '';
        $parentSource  = '';

        if (! empty(trim((string) ($student['mother_name'] ?? '')))) {
            $parentName    = trim((string) $student['mother_name']);
            $parentJob     = trim((string) ($student['mother_job'] ?? ''));
            $parentAddress = trim((string) ($student['parent_address'] ?? ''));
            $parentSource  = 'Ibu';
        } elseif (! empty(trim((string) ($student['father_name'] ?? '')))) {
            $parentName    = trim((string) $student['father_name']);
            $parentJob     = trim((string) ($student['father_job'] ?? ''));
            $parentAddress = trim((string) ($student['parent_address'] ?? ''));
            $parentSource  = 'Ayah';
        } elseif (! empty(trim((string) ($student['guardian_name'] ?? '')))) {
            $parentName    = trim((string) $student['guardian_name']);
            $parentJob     = trim((string) ($student['guardian_job'] ?? ''));
            $parentAddress = trim((string) ($student['guardian_address'] ?? ''));
            $parentSource  = 'Wali';
        }

        if ($parentAddress === '') {
            $parentAddress = trim((string) ($student['parent_address'] ?? $student['guardian_address'] ?? $student['address'] ?? ''));
        }

        $activeBkCases = $this->getActiveBkCases($studentId);

        $missing = [];
        if (empty(trim((string) ($student['nik'] ?? '')))) {
            $missing[] = 'NIK';
        }
        if (empty(trim((string) ($student['nisn'] ?? '')))) {
            $missing[] = 'NISN';
        }
        if (empty(trim((string) ($student['birth_place'] ?? ''))) || empty($student['birth_date'])) {
            $missing[] = 'Tempat/Tanggal Lahir';
        }
        if ($parentName === '') {
            $missing[] = 'Nama Orang Tua/Wali';
        }

        return [
            'student' => [
                'id'          => (int) $student['id'],
                'name'        => (string) ($student['name'] ?? ''),
                'nik'         => (string) ($student['nik'] ?? ''),
                'nisn'        => (string) ($student['nisn'] ?? ''),
                'nis'         => (string) ($student['nis'] ?? ''),
                'gender'      => (string) ($student['gender'] ?? ''),
                'birth_place' => (string) ($student['birth_place'] ?? ''),
                'birth_date'  => (string) ($student['birth_date'] ?? ''),
                'address'     => (string) ($student['address'] ?? ''),
            ],
            'class_id'        => $classId,
            'class_name'      => $className,
            'semester'        => $this->getDefaultSemester(),
            'parent'          => [
                'name'    => $parentName,
                'job'     => $parentJob,
                'address' => $parentAddress,
                'source'  => $parentSource,
            ],
            'active_bk_count' => count($activeBkCases),
            'active_bk_cases' => $activeBkCases,
            'missing_fields'  => $missing,
        ];
    }

    /**
     * Ambil daftar ringkas kasus BK yang belum selesai (tanpa catatan rahasia).
     */
    public function getActiveBkCases(int $studentId): array
    {
        try {
            if (! $this->db->tableExists('bk_cases')) {
                return [];
            }
            $rows = $this->db->table('bk_cases')
                ->select('id, case_code, category, severity, status, incident_date')
                ->where('student_id', $studentId)
                ->whereNotIn('status', ['RESOLVED', 'CLOSED', 'Selesai', 'Closed', 'resolved', 'closed'])
                ->orderBy('created_at', 'DESC')
                ->get()
                ->getResultArray();

            return is_array($rows) ? $rows : [];
        } catch (\Throwable $e) {
            log_message('warning', '[MutationLetterService] Gagal membaca bk_cases: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Simpan Mutasi Keluar SD langsung aktif (tanpa approval) secara atomik:
     * - nomor surat terintegrasi dengan outgoing_letters + QR UUID
     * - snapshot lengkap data surat
     * - status student_records -> mutasi_keluar
     * - akun siswa dinonaktifkan (sambil mencatat prev_user_active)
     * - catatan aktivitas (audit_logs)
     *
     * @return array{ok: bool, id?: int, error?: string}
     */
    public function createOutgoingSdMutation(array $post, array $user, array $school, ?UploadedFile $attachment = null): array
    {
        $studentId = (int) ($post['student_id'] ?? 0);
        $student   = $this->studentModel->find($studentId);
        if (! $student) {
            return ['ok' => false, 'error' => 'Data siswa tidak ditemukan.'];
        }

        // Cek BK: jika ada kasus aktif, wajib centang konfirmasi
        $activeBk = $this->getActiveBkCases($studentId);
        $bkConfirmed = ! empty($post['bk_confirmed']) ? 1 : 0;
        if (! empty($activeBk) && $bkConfirmed !== 1) {
            return [
                'ok'    => false,
                'error' => 'Siswa memiliki ' . count($activeBk) . ' kasus BK yang belum selesai. Centang konfirmasi bahwa siswa tidak sedang menjalani sanksi untuk melanjutkan.',
            ];
        }

        $mutationDate = trim((string) ($post['mutation_date'] ?? date('Y-m-d')));
        $year         = (int) date('Y', strtotime($mutationDate));
        $numberMode   = ($post['number_mode'] ?? 'auto') === 'manual' ? 'manual' : 'auto';
        $manualNo     = trim((string) ($post['letter_number'] ?? ''));

        // Validasi nomor manual jika mode manual dipilih
        if ($numberMode === 'manual') {
            if ($manualNo === '') {
                return ['ok' => false, 'error' => 'Nomor surat manual wajib diisi jika memilih opsi input manual.'];
            }
            $dup = $this->letterModel->where('letter_number', $manualNo)->first();
            if ($dup) {
                return ['ok' => false, 'error' => 'Nomor surat <strong>' . esc($manualNo) . '</strong> sudah digunakan pada Surat Keluar. Gunakan nomor lain atau pilih nomor otomatis.'];
            }
        }

        // Handle dokumen pendukung opsional (jika ada)
        $attachmentPath = null;
        if ($attachment && $attachment->isValid() && ! $attachment->hasMoved()) {
            $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
            if (in_array($attachment->getMimeType(), $allowedTypes, true)) {
                $dir = WRITEPATH . 'uploads/mutations/';
                if (! is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                $newName = $attachment->getRandomName();
                $attachment->move($dir, $newName);
                $attachmentPath = 'uploads/mutations/' . $newName;
            }
        }

        // Siapkan data kelas & tahun ajaran aktif
        $activeYear = $this->yearModel->where('is_active', 1)->first();
        $fromClassId = ! empty($post['from_class_id']) ? (int) $post['from_class_id'] : null;
        $activeRecord = null;
        if ($activeYear) {
            $activeRecord = $this->recordModel
                ->where('student_id', $studentId)
                ->where('academic_year_id', $activeYear['id'])
                ->first();
            if (! $fromClassId && $activeRecord && ! empty($activeRecord['class_id'])) {
                $fromClassId = (int) $activeRecord['class_id'];
            }
        }
        $className = trim((string) ($post['class_name_snapshot'] ?? ''));
        if ($className === '' && $fromClassId) {
            $cls = $this->classModel->find($fromClassId);
            $className = (string) ($cls['name'] ?? '');
        }

        // Data orang tua (dari form yang sudah auto-isi & bisa diedit)
        $parentName    = trim((string) ($post['parent_name_used'] ?? ''));
        $parentJob     = trim((string) ($post['parent_job_used'] ?? ''));
        $parentAddress = trim((string) ($post['parent_address_used'] ?? ''));
        if ($parentName === '') {
            $autofill      = $this->getStudentAutofill($studentId);
            $parentName    = $autofill['parent']['name'] ?? '';
            $parentJob     = $parentJob !== '' ? $parentJob : ($autofill['parent']['job'] ?? '');
            $parentAddress = $parentAddress !== '' ? $parentAddress : ($autofill['parent']['address'] ?? '');
        }

        // Data surat & lampiran
        $semester            = trim((string) ($post['semester'] ?? $this->getDefaultSemester()));
        $sifatRaw            = trim((string) ($post['letter_priority'] ?? 'Penting'));
        $sifatValid          = in_array($sifatRaw, ['Biasa', 'Penting', 'Rahasia', 'Segera'], true) ? $sifatRaw : 'Penting';
        $attachmentCountText = trim((string) ($post['attachment_count_text'] ?? '1 (satu) berkas'));
        if ($attachmentCountText === '') {
            $attachmentCountText = '1 (satu) berkas';
        }
        $toSchool        = trim((string) ($post['to_school'] ?? ''));
        $toSchoolAddress = trim((string) ($post['to_school_address'] ?? ''));
        $reason          = trim((string) ($post['reason'] ?? 'Permintaan Orang Tua'));
        if ($reason === '') {
            $reason = 'Permintaan Orang Tua';
        }

        $selectedEnclosures = $post['enclosures'] ?? array_keys(self::DEFAULT_ENCLOSURES);
        if (! is_array($selectedEnclosures)) {
            $selectedEnclosures = array_keys(self::DEFAULT_ENCLOSURES);
        }
        $selectedEnclosures = array_values(array_intersect(array_keys(self::DEFAULT_ENCLOSURES), $selectedEnclosures));

        // Data siswa yang bisa disesuaikan ringan di form (tetap fallback ke master siswa)
        $studentName  = trim((string) ($post['student_name_snapshot'] ?? '')) ?: (string) ($student['name'] ?? '');
        $studentNik   = trim((string) ($post['student_nik_snapshot'] ?? '')) ?: (string) ($student['nik'] ?? '');
        $studentNisn  = trim((string) ($post['student_nisn_snapshot'] ?? '')) ?: (string) ($student['nisn'] ?? '');
        $birthPlace   = trim((string) ($post['student_birth_place_snapshot'] ?? '')) ?: (string) ($student['birth_place'] ?? '');
        $birthDate    = trim((string) ($post['student_birth_date_snapshot'] ?? '')) ?: (string) ($student['birth_date'] ?? '');

        // Info kepala sekolah & kop dinas
        $principalName = trim((string) ($school['headmaster'] ?? $this->settingsModel->getValue('principal_name') ?? ''));
        $principalNip  = trim((string) ($school['principal_nip'] ?? $this->settingsModel->getValue('principal_nip') ?? ''));
        $kopData       = KopDinasBuilder::build($school);

        // Mulai transaksi atomik
        $this->db->transStart();

        try {
            // 1. Tentukan nomor surat & sequence
            $padding = (int) ($this->settingsModel->getValue('letter_number_padding') ?? 3);
            $code    = $this->settingsModel->getValue('letter_default_code') ?: self::DEFAULT_CLASSIFICATION_CODE;

            if ($numberMode === 'manual') {
                $letterNo = $manualNo;
                $seq = 0;
                if (preg_match('/^(\d+)/', $manualNo, $match)) {
                    $seq = (int) $match[1];
                    $this->db->query(
                        "INSERT INTO letter_number_sequences (year, last_sequence, updated_at)
                         VALUES (?, ?, NOW())
                         ON DUPLICATE KEY UPDATE
                             last_sequence = GREATEST(last_sequence, VALUES(last_sequence)),
                             updated_at    = NOW()",
                        [$year, $seq]
                    );
                }
            } else {
                $seq      = $this->letterModel->getNextSequenceNumber($year);
                $letterNo = OutgoingLetterModel::buildLetterNumber($seq, $year, $padding, $code);
            }

            // 2. Buat UUID untuk QR verifikasi
            $qrCodeId = $this->generateUuid4();

            // 3. Simpan ke outgoing_letters
            $outgoingPayload = [
                'qr_code_id'              => $qrCodeId,
                'sequence_number'         => $seq,
                'letter_number'           => $letterNo,
                'issued_at'               => $mutationDate,
                'letter_type'             => 'mutasi_keluar',
                'classification_code'     => $code,
                'subject'                 => 'Perpindahan Peserta Didik',
                'sifat'                   => $sifatValid,
                'recipient_type'          => 'siswa',
                'recipient_ref_id'        => (string) $studentId,
                'recipient_name'          => $studentName,
                'recipient_detail'        => json_encode([
                    'student_id' => $studentId,
                    'class_name' => $className,
                    'source'     => 'student_mutation',
                ], JSON_UNESCAPED_UNICODE),
                'letter_data'             => json_encode([
                    'source'            => 'student_mutation',
                    'to_school'         => $toSchool,
                    'to_school_address' => $toSchoolAddress,
                    'class_name'        => $className,
                    'semester'          => $semester,
                    'reason'            => $reason,
                ], JSON_UNESCAPED_UNICODE),
                'use_kop'                 => 0,
                'status'                  => 'active',
                'principal_name_snapshot' => $principalName !== '' ? $principalName : '-',
                'principal_nip_snapshot'  => $principalNip !== '' ? $principalNip : '-',
                'created_by'              => (int) ($user['id'] ?? 0),
            ];
            $this->letterModel->insert($outgoingPayload);
            $outgoingLetterId = (int) $this->letterModel->getInsertID();

            // 4. Susun snapshot immutable untuk cetak ulang 1:1
            $snapshot = [
                'version' => 1,
                'qr_code_id' => $qrCodeId,
                'school' => [
                    'kop'               => $kopData,
                    'name'              => $school['name'] ?? '',
                    'address'           => $school['address'] ?? '',
                    'district'          => KopDinasBuilder::cleanDistrict((string) ($school['district'] ?? '')),
                    'city_regency'      => $school['city_regency'] ?? '',
                    'city_display'      => $kopData['city_display'],
                    'province'          => $school['province'] ?? '',
                    'postal_code'       => $school['postal_code'] ?? '',
                    'phone'             => $school['phone'] ?? '',
                    'email'             => $school['email'] ?? '',
                    'dinas_level'       => $kopData['dinas_level'],
                    'dinas_target'      => $kopData['dinas_target'],
                    'sudin_region'      => $school['sudin_region'] ?? '',
                    'kepala_sudin_title'=> $kopData['kepala_sudin_title'],
                    'principal_name'    => $principalName,
                    'principal_nip'     => $principalNip,
                    'kasatpel_name'     => trim((string) ($school['kasatpel_name'] ?? '')),
                    'kasatpel_nip'      => trim((string) ($school['kasatpel_nip'] ?? '')),
                    'kepala_sudin_name' => trim((string) ($school['kepala_sudin_name'] ?? '')),
                    'kepala_sudin_nip'  => trim((string) ($school['kepala_sudin_nip'] ?? '')),
                    'level'             => (int) ($school['level'] ?? 1),
                ],
                'letter' => [
                    'letter_number'         => $letterNo,
                    'sifat'                 => $sifatValid,
                    'attachment_count_text' => $attachmentCountText,
                    'mutation_date'         => $mutationDate,
                    'year'                  => $year,
                    'enclosures'            => $selectedEnclosures,
                    'enclosures_map'        => self::DEFAULT_ENCLOSURES,
                ],
                'student' => [
                    'id'          => $studentId,
                    'name'        => $studentName,
                    'nik'         => $studentNik,
                    'nisn'        => $studentNisn,
                    'nis'         => (string) ($student['nis'] ?? ''),
                    'gender'      => (string) ($student['gender'] ?? ''),
                    'birth_place' => $birthPlace,
                    'birth_date'  => $birthDate,
                    'class_name'  => $className,
                    'semester'    => $semester,
                ],
                'parent' => [
                    'name'    => $parentName,
                    'job'     => $parentJob,
                    'address' => $parentAddress,
                ],
                'destination' => [
                    'to_school'         => $toSchool,
                    'to_school_address' => $toSchoolAddress,
                    'reason'            => $reason,
                ],
            ];

            // 5. Catat status akun siswa sebelumnya lalu nonaktifkan
            $prevUserActive = null;
            if (! empty($student['user_id'])) {
                $userRow = $this->userModel->find($student['user_id']);
                if ($userRow) {
                    $prevUserActive = (int) ($userRow['is_active'] ?? 0);
                    $this->userModel->update($student['user_id'], ['is_active' => 0]);
                }
            } else {
                $linkedUser = $this->db->table('users')
                    ->where(['related_id' => $studentId, 'related_type' => 'student'])
                    ->get()->getRowArray();
                if ($linkedUser) {
                    $prevUserActive = (int) ($linkedUser['is_active'] ?? 0);
                    $this->db->table('users')
                        ->where('id', $linkedUser['id'])
                        ->update(['is_active' => 0]);
                }
            }

            // 6. Ubah status catatan kelas siswa menjadi mutasi_keluar
            if ($activeRecord) {
                $this->recordModel->update($activeRecord['id'], ['status' => 'mutasi_keluar']);
            }

            // 7. Insert data mutasi keluar (langsung berstatus approved)
            $mutationPayload = [
                'student_id'            => $studentId,
                'type'                  => 'keluar',
                'from_school'           => $school['name'] ?? null,
                'to_school'             => $toSchool,
                'to_school_address'     => $toSchoolAddress !== '' ? $toSchoolAddress : null,
                'from_class_id'         => $fromClassId,
                'to_class_id'           => null,
                'semester'              => $semester,
                'mutation_date'         => $mutationDate,
                'reason'                => $reason,
                'letter_number'         => $letterNo,
                'letter_priority'       => $sifatValid,
                'attachment_count_text' => $attachmentCountText,
                'enclosures'            => json_encode($selectedEnclosures),
                'parent_name_used'      => $parentName !== '' ? $parentName : null,
                'parent_job_used'       => $parentJob !== '' ? $parentJob : null,
                'parent_address_used'   => $parentAddress !== '' ? $parentAddress : null,
                'letter_snapshot'       => json_encode($snapshot, JSON_UNESCAPED_UNICODE),
                'outgoing_letter_id'    => $outgoingLetterId,
                'prev_user_active'      => $prevUserActive,
                'bk_confirmed'          => $bkConfirmed,
                'attachment'            => $attachmentPath,
                'status'                => 'approved',
                'approved_by'           => (int) ($user['id'] ?? 0),
                'approved_at'           => date('Y-m-d H:i:s'),
            ];
            $this->mutationModel->insert($mutationPayload);
            $mutationId = (int) $this->mutationModel->getInsertID();

            // 8. Sinkronkan mutation_id ke outgoing_letters.letter_data
            $ld = json_decode($outgoingPayload['letter_data'], true) ?: [];
            $ld['mutation_id'] = $mutationId;
            $this->letterModel->update($outgoingLetterId, [
                'letter_data' => json_encode($ld, JSON_UNESCAPED_UNICODE),
            ]);

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return ['ok' => false, 'error' => 'Transaksi database gagal. Tidak ada data yang berubah.'];
            }

            // 9. Catat audit log aktivitas
            $this->logAudit('create_mutasi_keluar', $mutationId, null, [
                'student_id'         => $studentId,
                'student_name'       => $studentName,
                'letter_number'      => $letterNo,
                'outgoing_letter_id' => $outgoingLetterId,
                'to_school'          => $toSchool,
            ]);

            return ['ok' => true, 'id' => $mutationId, 'letter_number' => $letterNo];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', '[MutationLetterService::createOutgoingSdMutation] ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Gagal menyimpan mutasi keluar: ' . $e->getMessage()];
        }
    }

    /**
     * Batalkan mutasi keluar (hanya diizinkan jika belum ada PDF bertanda tangan).
     *
     * @return array{ok: bool, error?: string}
     */
    public function cancelMutation(int $mutationId, string $reason, array $user): array
    {
        $mutation = $this->mutationModel->find($mutationId);
        if (! $mutation) {
            return ['ok' => false, 'error' => 'Data mutasi tidak ditemukan.'];
        }
        if ($mutation['type'] !== 'keluar' || $mutation['status'] !== 'approved') {
            return ['ok' => false, 'error' => 'Hanya mutasi keluar yang sudah berlaku yang dapat dibatalkan.'];
        }
        if (! empty($mutation['signed_file'])) {
            return ['ok' => false, 'error' => 'Mutasi tidak dapat dibatalkan karena dokumen PDF bertanda tangan sudah diunggah.'];
        }

        $reason = trim($reason);
        if (mb_strlen($reason, 'UTF-8') < 5) {
            return ['ok' => false, 'error' => 'Alasan pembatalan wajib diisi (minimal 5 karakter).'];
        }

        $this->db->transStart();

        try {
            // 1. Update status mutasi menjadi dibatalkan
            $this->mutationModel->update($mutationId, [
                'status'        => 'dibatalkan',
                'cancelled_at'  => date('Y-m-d H:i:s'),
                'cancelled_by'  => (int) ($user['id'] ?? 0),
                'cancel_reason' => $reason,
            ]);

            // 2. Kembalikan status student_records menjadi aktif
            $studentId  = (int) ($mutation['student_id'] ?? 0);
            $activeYear = $this->yearModel->where('is_active', 1)->first();
            if ($studentId > 0 && $activeYear) {
                $record = $this->recordModel
                    ->where('student_id', $studentId)
                    ->where('academic_year_id', $activeYear['id'])
                    ->first();
                if ($record && in_array($record['status'], ['mutasi_keluar', 'nonaktif'], true)) {
                    $updateRec = ['status' => 'aktif'];
                    if (empty($record['class_id']) && ! empty($mutation['from_class_id'])) {
                        $updateRec['class_id'] = (int) $mutation['from_class_id'];
                    }
                    $this->recordModel->update($record['id'], $updateRec);
                }
            }

            // 3. Aktifkan kembali akun siswa HANYA jika sebelumnya aktif
            if ($studentId > 0 && (int) ($mutation['prev_user_active'] ?? 0) === 1) {
                $student = $this->studentModel->find($studentId);
                if ($student && ! empty($student['user_id'])) {
                    $this->userModel->update($student['user_id'], ['is_active' => 1]);
                } else {
                    $this->db->table('users')
                        ->where(['related_id' => $studentId, 'related_type' => 'student'])
                        ->update(['is_active' => 1]);
                }
            }

            // 4. Cabut surat keluar terkait agar QR menampilkan status "Dicabut"
            if (! empty($mutation['outgoing_letter_id'])) {
                $this->letterModel->update((int) $mutation['outgoing_letter_id'], [
                    'status'        => 'revoked',
                    'revoked_at'    => date('Y-m-d H:i:s'),
                    'revoke_reason' => 'Mutasi dibatalkan: ' . $reason,
                ]);
            }

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return ['ok' => false, 'error' => 'Gagal membatalkan mutasi (transaksi database gagal).'];
            }

            $this->logAudit('cancel_mutasi_keluar', $mutationId, ['status' => 'approved'], [
                'status'        => 'dibatalkan',
                'cancel_reason' => $reason,
            ]);

            return ['ok' => true];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', '[MutationLetterService::cancelMutation] ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Gagal membatalkan mutasi: ' . $e->getMessage()];
        }
    }

    /**
     * Generate QR Code PNG base64 data URI untuk verifikasi halaman 1.
     */
    public function generateQrDataUri(?string $qrCodeId): ?string
    {
        if (empty($qrCodeId)) {
            return null;
        }
        try {
            $verifyUrl = base_url('verify/' . $qrCodeId);
            $qrCode    = new QrCode($verifyUrl, size: 150, margin: 0);
            $writer    = new PngWriter();
            $result    = $writer->write($qrCode);
            return $result->getDataUri();
        } catch (\Throwable $e) {
            log_message('warning', '[MutationLetterService::generateQrDataUri] ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Samarkan nama siswa untuk halaman verifikasi QR publik demi privasi.
     * Contoh: "FELECIA SAVANA" -> "FEL*** S***"
     */
    public static function maskStudentName(string $name): string
    {
        $name = trim(preg_replace('/\s+/', ' ', $name) ?? '');
        if ($name === '') {
            return '***';
        }
        $words = explode(' ', $name);
        $masked = [];
        foreach ($words as $idx => $word) {
            $len = mb_strlen($word, 'UTF-8');
            if ($idx === 0) {
                $keep = $len >= 4 ? 3 : 1;
            } else {
                $keep = 1;
            }
            $prefix = mb_substr($word, 0, $keep, 'UTF-8');
            $masked[] = $prefix . '***';
        }
        return implode(' ', $masked);
    }

    /**
     * Format tanggal Indonesia dua digit hari, mis. "02 Agustus 2018", "13 Juli 2026".
     */
    public static function formatTanggalIndo(?string $date): string
    {
        if (empty($date)) {
            return '.......................';
        }
        $ts = strtotime($date);
        if ($ts === false) {
            return '.......................';
        }
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        return date('d', $ts) . ' ' . ($bulan[(int) date('n', $ts)] ?? '') . ' ' . date('Y', $ts);
    }

    /**
     * Catat aktivitas mutasi ke tabel audit_logs secara aman.
     */
    public function logAudit(string $action, int $mutationId, ?array $oldData = null, ?array $newData = null): void
    {
        try {
            if (! $this->db->tableExists('audit_logs')) {
                return;
            }
            $audit = new AuditLogModel();
            $audit->logAction($action, 'student_mutations', $mutationId, $oldData, $newData);
        } catch (\Throwable $e) {
            log_message('warning', '[MutationLetterService::logAudit] ' . $e->getMessage());
        }
    }

    /**
     * Ambil riwayat aktivitas mutasi dari audit_logs.
     */
    public function getActivityLogs(int $mutationId): array
    {
        try {
            if (! $this->db->tableExists('audit_logs')) {
                return [];
            }
            return $this->db->table('audit_logs al')
                ->select('al.*, u.username, u.fullname')
                ->join('users u', 'u.id = al.user_id', 'left')
                ->where('al.table_name', 'student_mutations')
                ->where('al.record_id', $mutationId)
                ->orderBy('al.created_at', 'DESC')
                ->limit(25)
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function generateUuid4(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
