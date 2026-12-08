<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AcademicYearModel;
use App\Models\SchoolModel;
use App\Models\SettingsModel;
use App\Models\RaporNoteModel;
use App\Models\RaporConfigModel;

/**
 * Controller Rapor Semester (Laporan Hasil Belajar Akhir Semester)
 * Standar Kurikulum Merdeka (Permendikbudristek 12/2024 & Panduan PPA 2024)
 * - Kelengkapan Awal: Cover Depan, Petunjuk, Identitas Sekolah & Peserta Didik
 * - Tata Letak Nilai: Tanpa Kop, Identitas 2 Kolom, Garis, Judul
 *   Lembar 1: Intrakurikuler (Nilai Akhir + Deskripsi Capaian TP tanpa Predikat)
 *   Lembar 2: Identitas 2 Kolom, Kokurikuler, Ekskul, Presensi, Catatan Wali, Kenaikan Kelas, Tanggapan Orang Tua
 * - Opsi Layout Tanda Tangan: 1 Baris (3 Kolom) vs 2 Baris (Segitiga)
 * - Alternatif Foto Tanda Tangan Guru & Kepala Sekolah
 * - Watermark Logo Transparan di Tiap Lembar Rapor
 * - Catatan Mutasi Siswa (Pindah Masuk & Keluar)
 */
class RaporSemester extends BaseController
{
    protected $db;
    protected $yearModel;
    protected $schoolModel;
    protected $settingsModel;
    protected $noteModel;
    protected $configModel;

    public function __construct()
    {
        $this->db            = \Config\Database::connect();
        $this->yearModel     = new AcademicYearModel();
        $this->schoolModel   = new SchoolModel();
        $this->settingsModel = new SettingsModel();
        $this->noteModel     = new RaporNoteModel();
        $this->configModel   = new RaporConfigModel();
    }

    /**
     * Konversi jenjang kelas ke Fase Kurikulum Merdeka
     */
    protected function levelToFase(int $level): string
    {
        return \App\Services\JenjangService::getFaseByLevel($level);
    }

    /**
     * Helper: Konversi file gambar ke base64 data URI agar aman di cetak/offline
     */
    protected function imageToBase64(?string $path): string
    {
        if (empty($path)) return '';
        $cleanPath = ltrim(str_replace('\\', '/', trim($path)), '/');
        if ($cleanPath === '') return '';

        $baseName = basename($cleanPath);
        $candidatePaths = [
            FCPATH . $cleanPath,
            FCPATH . 'uploads/signatures/' . $baseName,
            FCPATH . 'uploads/signature/' . $baseName,
            FCPATH . 'uploads/logo/' . $baseName,
            FCPATH . 'uploads/logo/' . $cleanPath,
            FCPATH . 'uploads/' . $cleanPath,
            ROOTPATH . 'public/' . $cleanPath,
            ROOTPATH . 'public/uploads/signatures/' . $baseName,
            ROOTPATH . 'public/uploads/signature/' . $baseName,
            ROOTPATH . 'public/uploads/logo/' . $baseName,
            ROOTPATH . 'public/uploads/logo/' . $cleanPath,
            ROOTPATH . 'public/uploads/' . $cleanPath,
        ];

        $abs = null;
        foreach ($candidatePaths as $candidate) {
            if (is_file($candidate)) {
                $abs = $candidate;
                break;
            }
        }

        if (!$abs) {
            return '';
        }

        $ext  = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
        $mime = in_array($ext, ['jpg', 'jpeg']) ? 'jpeg' : ($ext === 'png' ? 'png' : ($ext === 'webp' ? 'webp' : 'gif'));
        $raw  = @file_get_contents($abs);
        if ($raw === false) {
            return '';
        }
        return 'data:image/' . $mime . ';base64,' . base64_encode($raw);
    }

    /**
     * Selesaikan nama, NIP, serta gambar tanda tangan Kepala Sekolah dari profil sekolah, settings, atau data guru.
     */
    protected function resolvePrincipalIdentityAndSig(array $school): array
    {
        $settingsModel = new \App\Models\SettingsModel();
        $kepsek = $this->db->table('teachers')
            ->select('name, nip, signature')
            ->like('functional_position', 'Kepala Sekolah')
            ->get()->getRowArray();

        $pName = trim($school['headmaster'] ?? '');
        if ($pName === '' || $pName === '-') {
            $pName = trim($settingsModel->getValue('principal_name') ?? '');
        }
        if (($pName === '' || $pName === '-') && $kepsek) {
            $pName = trim($kepsek['name'] ?? '');
        }

        $pNip = trim($school['principal_nip'] ?? '');
        if ($pNip === '' || $pNip === '-') {
            $pNip = trim($settingsModel->getValue('principal_nip') ?? '');
        }
        if (($pNip === '' || $pNip === '-') && $kepsek && !empty($kepsek['nip'])) {
            $pNip = trim($kepsek['nip']);
        }

        // Urutan sumber TTD Kepsek: school_profile.principal_signature -> settings.ks_signature_path -> teachers.signature
        $principalSigBase64 = $this->imageToBase64($school['principal_signature'] ?? '');
        if ($principalSigBase64 === '') {
            $principalSigBase64 = $this->imageToBase64($settingsModel->getValue('ks_signature_path') ?? '');
        }
        if ($principalSigBase64 === '' && $kepsek && !empty($kepsek['signature'])) {
            $kepsekName = trim($kepsek['name'] ?? '');
            if ($pName === '' || $pName === '-' || strcasecmp($kepsekName, $pName) === 0) {
                $principalSigBase64 = $this->imageToBase64($kepsek['signature']);
            }
        }

        return [
            'name'       => $pName !== '' ? $pName : 'Kepala Sekolah',
            'nip'        => ($pNip !== '' && $pNip !== '-') ? $pNip : '-',
            'sig_base64' => $principalSigBase64,
        ];
    }

    /**
     * Verifikasi hak akses kelas: Admin, Kepsek, atau Wali Kelas terkait
     */
    protected function canAccessClass(int $classId): bool
    {
        $user   = session()->get('user');
        $roleId = (int) ($user['role_id'] ?? 0);

        if (in_array($roleId, [1, 2], true)) {
            return true; // Admin & Kepsek
        }
        if ($roleId === 3) {
            $teacherId = (int) ($user['related_id'] ?? $user['teacher_id'] ?? 0);
            $cls = $this->db->table('classes')->where('id', $classId)->get()->getRowArray();
            return $cls && (int) $cls['teacher_id'] === $teacherId;
        }
        return false;
    }

    // =========================================================
    // INDEX — Dashboard Kelas Rapor Semester
    // =========================================================
    public function index()
    {
        $user   = session()->get('user');
        $roleId = (int) ($user['role_id'] ?? 0);

        if (!in_array($roleId, [1, 2, 3], true)) {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak.');
        }

        $activeYear   = $this->yearModel->getActiveYear();
        $activeYearId = $activeYear['id'] ?? null;
        if (!$activeYearId) {
            return redirect()->to('admin/academic-years')->with('error', 'Belum ada tahun ajaran aktif.');
        }

        $selectedSemester = (string) $this->request->getGet('semester');
        if (!in_array($selectedSemester, ['1', '2'], true)) {
            $selectedSemester = (string) ($activeYear['semester'] ?? '1');
            if ($selectedSemester === 'ganjil') $selectedSemester = '1';
            if ($selectedSemester === 'genap')  $selectedSemester = '2';
            if (!in_array($selectedSemester, ['1', '2'], true)) $selectedSemester = '1';
        }

        $builder = $this->db->table('classes c')
            ->select('c.id, c.name, c.level, t.name as wali_name, t.id as wali_id')
            ->join('teachers t', 't.id = c.teacher_id', 'left')
            ->where('c.is_active', 1);

        if ($roleId === 3) {
            $teacherId = (int) ($user['related_id'] ?? 0);
            $builder->where('c.teacher_id', $teacherId);
        }

        $classes = $builder->orderBy('c.level', 'ASC')->orderBy('c.name', 'ASC')->get()->getResultArray();

        $classStats = [];
        foreach ($classes as $cls) {
            $cid = (int) $cls['id'];

            $studentCount = $this->db->table('student_records')
                ->where('class_id', $cid)
                ->where('academic_year_id', $activeYearId)
                ->where('status', 'aktif')
                ->countAllResults();

            $subjectCount = $this->db->table('teaching_assignments')
                ->where('class_id', $cid)
                ->where('academic_year_id', $activeYearId)
                ->countAllResults();

            $notesCount = $this->db->table('rapor_notes')
                ->where('class_id', $cid)
                ->where('academic_year_id', $activeYearId)
                ->where('semester', $selectedSemester)
                ->where('teacher_note IS NOT NULL')
                ->where("teacher_note !=", '')
                ->countAllResults();

            $kokuCount = $this->db->table('kokurikuler_documents')
                ->where('year_id', $activeYearId)
                ->where('semester', $selectedSemester)
                ->groupStart()
                    ->where('class_id', $cid)
                    ->orWhere('level_kelas', (string) $cls['level'])
                ->groupEnd()
                ->countAllResults();

            $classStats[$cid] = [
                'students' => $studentCount,
                'subjects' => $subjectCount,
                'notes'    => $notesCount,
                'has_koku' => $kokuCount > 0,
            ];
        }

        $config = $this->configModel->getConfig($activeYearId, $selectedSemester);
        $school = $this->schoolModel->getProfile();

        return view('admin/rapor_semester/index', [
            'title'            => 'Rapor Semester (Kurikulum Merdeka)',
            'classes'          => $classes,
            'classStats'       => $classStats,
            'activeYear'       => $activeYear,
            'selectedSemester' => $selectedSemester,
            'config'           => $config,
            'school'           => $school,
            'roleId'           => $roleId,
        ]);
    }

    // =========================================================
    // KELAS DETAIL — Ruang Kerja Wali Kelas
    // =========================================================
    public function kelasDetail($classId)
    {
        $classId = (int) $classId;
        if (!$this->canAccessClass($classId)) {
            return redirect()->to('admin/rapor-semester')->with('error', 'Anda tidak memiliki akses ke kelas ini.');
        }

        $activeYear   = $this->yearModel->getActiveYear();
        $activeYearId = $activeYear['id'] ?? null;
        if (!$activeYearId) {
            return redirect()->to('admin/academic-years')->with('error', 'Belum ada tahun ajaran aktif.');
        }

        $semester = (string) $this->request->getGet('semester');
        if (!in_array($semester, ['1', '2'], true)) {
            $semester = (string) ($activeYear['semester'] ?? '1');
            if ($semester === 'ganjil') $semester = '1';
            if ($semester === 'genap')  $semester = '2';
            if (!in_array($semester, ['1', '2'], true)) $semester = '1';
        }

        $class = $this->db->table('classes c')
            ->select('c.*, t.name as wali_name, t.nip as wali_nip, t.signature as wali_signature')
            ->join('teachers t', 't.id = c.teacher_id', 'left')
            ->where('c.id', $classId)
            ->get()->getRowArray();
        if (!$class) {
            return redirect()->to('admin/rapor-semester')->with('error', 'Kelas tidak ditemukan.');
        }

        $students = $this->db->table('student_records sr')
            ->select('s.id, s.name, s.nisn, s.nis, s.religion')
            ->join('students s', 's.id = sr.student_id', 'inner')
            ->where('sr.class_id', $classId)
            ->where('sr.academic_year_id', $activeYearId)
            ->where('sr.status', 'aktif')
            ->orderBy('s.name', 'ASC')
            ->get()->getResultArray();

        $notesMap = $this->noteModel->getNotesByClass($classId, $activeYearId, $semester);
        $config   = $this->configModel->getConfig($activeYearId, $semester);
        $school   = $this->schoolModel->getProfile();

        $targetClasses = $this->db->table('classes')
            ->where('is_active', 1)
            ->orderBy('level', 'ASC')
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();

        $kokuDocs = $this->db->table('kokurikuler_documents')
            ->where('year_id', $activeYearId)
            ->where('semester', $semester)
            ->groupStart()
                ->where('class_id', $classId)
                ->orWhere('level_kelas', (string) $class['level'])
            ->groupEnd()
            ->get()->getResultArray();

        $ekskuls = $this->db->table('ekskul_master')
            ->where('is_active', 1)
            ->orderBy('category', 'DESC')
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();

        $studentIds = array_values(array_filter(array_map('intval', array_column($students, 'id'))));
        $ekskulScoresByStudent  = $this->getStudentEkskulScoresMap($studentIds, (int) $activeYearId, $semester);
        $ekskulMembersByStudent = $this->getStudentEkskulMembersMap($studentIds, (int) $activeYearId);

        $roleId = (int) (session()->get('user')['role_id'] ?? 0);

        return view('admin/rapor_semester/detail', [
            'title'                  => 'Kelola Rapor Semester – ' . $class['name'],
            'class'                  => $class,
            'activeYear'             => $activeYear,
            'semester'               => $semester,
            'students'               => $students,
            'notesMap'               => $notesMap,
            'config'                 => $config,
            'school'                 => $school,
            'targetClasses'          => $targetClasses,
            'kokuDocs'               => $kokuDocs,
            'ekskuls'                => $ekskuls,
            'ekskulScoresByStudent'  => $ekskulScoresByStudent,
            'ekskulMembersByStudent' => $ekskulMembersByStudent,
            'isReadOnly'             => ($roleId === 2),
        ]);
    }

    // =========================================================
    // SAVE NOTE — Simpan Catatan Wali Kelas & Status Kenaikan (AJAX)
    // =========================================================
    public function saveNote()
    {
        $studentId   = (int) $this->request->getPost('student_id');
        $classId     = (int) $this->request->getPost('class_id');
        $yearId      = (int) $this->request->getPost('year_id');
        $semester    = (string) $this->request->getPost('semester');
        $teacherNote = trim((string) $this->request->getPost('teacher_note'));
        $promotion   = $this->request->getPost('promotion_status') ?: null;
        $targetClass = trim((string) $this->request->getPost('promotion_class_name')) ?: null;

        if (!$studentId || !$classId || !$yearId || !$semester) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Parameter tidak lengkap.']);
        }

        if (!$this->canAccessClass($classId)) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses ditolak.']);
        }

        $data = [
            'student_id'           => $studentId,
            'academic_year_id'     => $yearId,
            'semester'             => $semester,
            'class_id'             => $classId,
            'teacher_note'         => $teacherNote,
            'promotion_status'     => $promotion,
            'promotion_class_name' => $targetClass,
        ];

        $saved = $this->noteModel->saveNote($data);

        return $this->response->setJSON([
            'status'  => $saved ? 'success' : 'error',
            'message' => $saved ? 'Catatan & status berhasil disimpan.' : 'Gagal menyimpan catatan.',
        ]);
    }

    // =========================================================
    // SAVE NOTES BULK — Simpan Catatan Masal Satu Kelas (AJAX)
    // =========================================================
    public function saveNotesBulk()
    {
        $classId  = (int) $this->request->getPost('class_id');
        $yearId   = (int) $this->request->getPost('year_id');
        $semester = (string) $this->request->getPost('semester');
        $rawNotes = $this->request->getPost('notes');

        if ($classId <= 0 || $yearId <= 0 || !in_array($semester, ['1', '2'], true) || !is_array($rawNotes) || empty($rawNotes)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Parameter atau daftar catatan tidak lengkap.',
            ]);
        }

        if (!$this->canAccessClass($classId)) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Akses ditolak.',
            ]);
        }

        // Validasi anti-IDOR: pastikan hanya siswa aktif di kelas & tahun ajaran ini yang diproses
        $validStudentRows = $this->db->table('student_records')
            ->select('student_id')
            ->where('class_id', $classId)
            ->where('academic_year_id', $yearId)
            ->where('status', 'aktif')
            ->get()->getResultArray();
        $validStudentSet = array_flip(array_map('intval', array_column($validStudentRows, 'student_id')));

        $allowedPromStatuses = ['naik', 'tinggal', 'lulus'];
        $items = [];

        foreach ($rawNotes as $sidKey => $entry) {
            $sid = (int) $sidKey;
            if ($sid <= 0 || !isset($validStudentSet[$sid]) || !is_array($entry)) {
                continue;
            }

            $teacherNote = trim((string) ($entry['teacher_note'] ?? ''));
            $promStatus  = null;
            $promClass   = null;

            if ($semester === '2') {
                $rawStatus = strtolower(trim((string) ($entry['promotion_status'] ?? 'naik')));
                $promStatus = in_array($rawStatus, $allowedPromStatuses, true) ? $rawStatus : 'naik';
                if ($promStatus === 'naik') {
                    $promClass = trim((string) ($entry['promotion_class_name'] ?? '')) ?: null;
                }
            }

            $items[] = [
                'student_id'           => $sid,
                'teacher_note'         => $teacherNote,
                'promotion_status'     => $promStatus,
                'promotion_class_name' => $promClass,
            ];
        }

        if (empty($items)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Tidak ada data siswa valid pada kelas ini untuk disimpan.',
            ]);
        }

        $savedCount = $this->noteModel->saveNotesBulk($classId, $yearId, $semester, $items);
        if ($savedCount === false) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Gagal menyimpan catatan secara masal.',
            ]);
        }

        return $this->response->setJSON([
            'status'      => 'success',
            'message'     => "Berhasil menyimpan catatan untuk {$savedCount} siswa.",
            'saved_count' => $savedCount,
            'csrf_hash'   => csrf_hash(),
        ]);
    }

    // =========================================================
    // EKSTRAKURIKULER — Input Nilai Ekskul oleh Wali Kelas / Admin
    // =========================================================

    /**
     * Ambil daftar nilai ekskul per siswa pada tahun ajaran & semester tertentu.
     */
    protected function getStudentEkskulScoresMap(array $studentIds, int $yearId, string $semester): array
    {
        if (empty($studentIds) || $yearId <= 0) {
            return [];
        }

        $semValues = ($semester === '2') ? ['2', 'genap'] : ['1', 'ganjil'];
        $rows = $this->db->table('ekskul_scores es')
            ->select('es.id, es.ekskul_id, es.student_id, es.predicate, es.description, em.name as ekskul_name, em.category')
            ->join('ekskul_master em', 'em.id = es.ekskul_id', 'inner')
            ->whereIn('es.student_id', $studentIds)
            ->where('es.academic_year_id', $yearId)
            ->whereIn('es.semester', $semValues)
            ->orderBy('em.category', 'DESC')
            ->orderBy('em.name', 'ASC')
            ->get()->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $sid = (int) $row['student_id'];
            $map[$sid][] = [
                'id'          => (int) $row['id'],
                'ekskul_id'   => (int) $row['ekskul_id'],
                'ekskul_name' => $row['ekskul_name'],
                'category'    => $row['category'],
                'predicate'   => $row['predicate'],
                'description' => $row['description'] ?? '',
            ];
        }

        return $map;
    }

    /**
     * Ambil daftar ID ekskul yang diikuti siswa (status aktif) pada tahun ajaran aktif.
     */
    protected function getStudentEkskulMembersMap(array $studentIds, int $yearId): array
    {
        if (empty($studentIds) || $yearId <= 0) {
            return [];
        }

        $rows = $this->db->table('ekskul_members')
            ->select('student_id, ekskul_id')
            ->whereIn('student_id', $studentIds)
            ->where('academic_year_id', $yearId)
            ->where('status', 'aktif')
            ->get()->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['student_id']][] = (int) $row['ekskul_id'];
        }

        return $map;
    }

    /**
     * Validasi otorisasi kelas & siswa aktif untuk endpoint nilai ekskul Wali Kelas.
     */
    protected function validateClassEkskulContext(int $classId, int $yearId, string $semester): array
    {
        if ($classId <= 0 || $yearId <= 0 || !in_array($semester, ['1', '2'], true)) {
            return ['ok' => false, 'status' => 400, 'message' => 'Parameter tidak lengkap atau semester tidak valid.'];
        }

        $roleId = (int) (session()->get('user')['role_id'] ?? 0);
        if ($roleId === 2) {
            return ['ok' => false, 'status' => 403, 'message' => 'Hak akses Anda hanya baca (Read-Only) untuk modul ini.'];
        }

        if (!$this->canAccessClass($classId)) {
            return ['ok' => false, 'status' => 403, 'message' => 'Anda tidak memiliki akses ke kelas ini.'];
        }

        $validRows = $this->db->table('student_records')
            ->select('student_id')
            ->where('class_id', $classId)
            ->where('academic_year_id', $yearId)
            ->where('status', 'aktif')
            ->get()->getResultArray();

        $validStudentSet = array_flip(array_map('intval', array_column($validRows, 'student_id')));

        return [
            'ok'              => true,
            'validStudentSet' => $validStudentSet,
        ];
    }

    /**
     * Pastikan keanggotaan aktif dan simpan/perbarui nilai ekskul siswa untuk semester terkait.
     */
    protected function upsertStudentEkskulScore(int $ekskulId, int $studentId, int $yearId, string $semester, string $predicate, string $description): void
    {
        $now = date('Y-m-d H:i:s');

        $member = $this->db->table('ekskul_members')
            ->where('ekskul_id', $ekskulId)
            ->where('student_id', $studentId)
            ->where('academic_year_id', $yearId)
            ->get()->getRowArray();

        if (!$member) {
            $this->db->table('ekskul_members')->insert([
                'ekskul_id'        => $ekskulId,
                'student_id'       => $studentId,
                'academic_year_id' => $yearId,
                'status'           => 'aktif',
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
        } elseif (($member['status'] ?? '') !== 'aktif') {
            $this->db->table('ekskul_members')
                ->where('id', (int) $member['id'])
                ->update(['status' => 'aktif', 'updated_at' => $now]);
        }

        $semValues = ($semester === '2') ? ['2', 'genap'] : ['1', 'ganjil'];
        $existing = $this->db->table('ekskul_scores')
            ->where('ekskul_id', $ekskulId)
            ->where('student_id', $studentId)
            ->where('academic_year_id', $yearId)
            ->whereIn('semester', $semValues)
            ->get()->getRowArray();

        if ($existing) {
            $this->db->table('ekskul_scores')
                ->where('id', (int) $existing['id'])
                ->update([
                    'semester'    => $semester,
                    'predicate'   => $predicate,
                    'description' => $description,
                    'updated_at'  => $now,
                ]);
        } else {
            $this->db->table('ekskul_scores')->insert([
                'ekskul_id'        => $ekskulId,
                'student_id'       => $studentId,
                'academic_year_id' => $yearId,
                'semester'         => $semester,
                'predicate'        => $predicate,
                'description'      => $description,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
        }
    }

    /**
     * Simpan nilai ekskul untuk satu siswa (AJAX)
     */
    public function saveEkskul()
    {
        $classId     = (int) $this->request->getPost('class_id');
        $yearId      = (int) $this->request->getPost('year_id');
        $semester    = (string) $this->request->getPost('semester');
        $studentId   = (int) $this->request->getPost('student_id');
        $ekskulId    = (int) $this->request->getPost('ekskul_id');
        $predicate   = trim((string) $this->request->getPost('predicate'));
        $description = trim((string) $this->request->getPost('description'));

        $ctx = $this->validateClassEkskulContext($classId, $yearId, $semester);
        if (!$ctx['ok']) {
            return $this->response->setStatusCode($ctx['status'])->setJSON([
                'status'    => 'error',
                'message'   => $ctx['message'],
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if ($studentId <= 0 || !isset($ctx['validStudentSet'][$studentId])) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'    => 'error',
                'message'   => 'Siswa bukan anggota aktif di kelas ini.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $ekskul = $this->db->table('ekskul_master')->where('id', $ekskulId)->where('is_active', 1)->get()->getRowArray();
        if (!$ekskul) {
            return $this->response->setJSON([
                'status'    => 'error',
                'message'   => 'Ekstrakurikuler tidak ditemukan atau tidak aktif.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $allowedPredicates = ['Sangat Baik', 'Baik', 'Cukup', 'Kurang'];
        if (!in_array($predicate, $allowedPredicates, true)) {
            return $this->response->setJSON([
                'status'    => 'error',
                'message'   => 'Pilih predikat nilai ekstrakurikuler yang valid.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $this->upsertStudentEkskulScore($ekskulId, $studentId, $yearId, $semester, $predicate, $description);

        $scoresMap  = $this->getStudentEkskulScoresMap([$studentId], $yearId, $semester);
        $membersMap = $this->getStudentEkskulMembersMap([$studentId], $yearId);

        return $this->response->setJSON([
            'status'      => 'success',
            'message'     => 'Nilai ekstrakurikuler berhasil disimpan.',
            'student_id'  => $studentId,
            'scores'      => $scoresMap[$studentId] ?? [],
            'member_ids'  => $membersMap[$studentId] ?? [],
            'csrf_hash'   => csrf_hash(),
        ]);
    }

    /**
     * Simpan nilai ekskul secara masal untuk satu kelas per ekstrakurikuler (AJAX)
     */
    public function saveEkskulBulk()
    {
        $classId   = (int) $this->request->getPost('class_id');
        $yearId    = (int) $this->request->getPost('year_id');
        $semester  = (string) $this->request->getPost('semester');
        $ekskulId  = (int) $this->request->getPost('ekskul_id');
        $rawScores = $this->request->getPost('scores');

        $ctx = $this->validateClassEkskulContext($classId, $yearId, $semester);
        if (!$ctx['ok']) {
            return $this->response->setStatusCode($ctx['status'])->setJSON([
                'status'    => 'error',
                'message'   => $ctx['message'],
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $ekskul = $this->db->table('ekskul_master')->where('id', $ekskulId)->where('is_active', 1)->get()->getRowArray();
        if (!$ekskul) {
            return $this->response->setJSON([
                'status'    => 'error',
                'message'   => 'Pilih ekstrakurikuler yang valid terlebih dahulu.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if (!is_array($rawScores) || empty($rawScores)) {
            return $this->response->setJSON([
                'status'    => 'error',
                'message'   => 'Tidak ada data nilai yang dikirim.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $allowedPredicates = ['Sangat Baik', 'Baik', 'Cukup', 'Kurang'];
        $savedCount = 0;

        foreach ($rawScores as $sidKey => $entry) {
            $sid = (int) $sidKey;
            if ($sid <= 0 || !isset($ctx['validStudentSet'][$sid]) || !is_array($entry)) {
                continue;
            }

            $predicate   = trim((string) ($entry['predicate'] ?? ''));
            $description = trim((string) ($entry['description'] ?? ''));

            if (!in_array($predicate, $allowedPredicates, true)) {
                continue;
            }

            $this->upsertStudentEkskulScore($ekskulId, $sid, $yearId, $semester, $predicate, $description);
            $savedCount++;
        }

        if ($savedCount === 0) {
            return $this->response->setJSON([
                'status'    => 'error',
                'message'   => 'Pilih minimal satu predikat siswa sebelum menyimpan.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $allStudentIds = array_keys($ctx['validStudentSet']);
        $scoresMap     = $this->getStudentEkskulScoresMap($allStudentIds, $yearId, $semester);
        $membersMap    = $this->getStudentEkskulMembersMap($allStudentIds, $yearId);

        return $this->response->setJSON([
            'status'            => 'success',
            'message'           => "Berhasil menyimpan nilai {$ekskul['name']} untuk {$savedCount} siswa.",
            'saved_count'       => $savedCount,
            'scores_by_student' => $scoresMap,
            'members_by_student'=> $membersMap,
            'csrf_hash'         => csrf_hash(),
        ]);
    }

    /**
     * Hapus satu entri nilai ekskul siswa pada semester aktif (AJAX)
     */
    public function deleteEkskul()
    {
        $classId   = (int) $this->request->getPost('class_id');
        $yearId    = (int) $this->request->getPost('year_id');
        $semester  = (string) $this->request->getPost('semester');
        $studentId = (int) $this->request->getPost('student_id');
        $scoreId   = (int) $this->request->getPost('score_id');

        $ctx = $this->validateClassEkskulContext($classId, $yearId, $semester);
        if (!$ctx['ok']) {
            return $this->response->setStatusCode($ctx['status'])->setJSON([
                'status'    => 'error',
                'message'   => $ctx['message'],
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if ($studentId <= 0 || !isset($ctx['validStudentSet'][$studentId]) || $scoreId <= 0) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'    => 'error',
                'message'   => 'Data nilai ekskul tidak valid untuk kelas ini.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $semValues = ($semester === '2') ? ['2', 'genap'] : ['1', 'ganjil'];
        $deleted = $this->db->table('ekskul_scores')
            ->where('id', $scoreId)
            ->where('student_id', $studentId)
            ->where('academic_year_id', $yearId)
            ->whereIn('semester', $semValues)
            ->delete();

        if (!$deleted) {
            return $this->response->setJSON([
                'status'    => 'error',
                'message'   => 'Data nilai ekskul tidak ditemukan atau sudah dihapus.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $scoresMap = $this->getStudentEkskulScoresMap([$studentId], $yearId, $semester);

        return $this->response->setJSON([
            'status'     => 'success',
            'message'    => 'Nilai ekstrakurikuler berhasil dihapus.',
            'student_id' => $studentId,
            'scores'     => $scoresMap[$studentId] ?? [],
            'csrf_hash'  => csrf_hash(),
        ]);
    }

    // =========================================================
    // SAVE CONFIG — Simpan Titimangsa & Pengaturan Cetak (AJAX)
    // =========================================================
    public function saveConfig()
    {
        $yearId     = (int) $this->request->getPost('year_id');
        $semester   = (string) $this->request->getPost('semester');
        $reportDate = $this->request->getPost('report_date') ?: null;
        $placeCity  = trim((string) $this->request->getPost('place_city')) ?: null;
        $ttdLayout  = $this->request->getPost('ttd_layout') ?: '1_baris';
        $showSig    = (int) ($this->request->getPost('show_signature') ? 1 : 0);
        $showWm     = (int) ($this->request->getPost('show_watermark') ? 1 : 0);

        if (!$yearId || !$semester) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Parameter tidak lengkap.']);
        }

        $saved = $this->configModel->saveConfig($yearId, $semester, $reportDate, $placeCity, $ttdLayout, $showSig, $showWm);

        return $this->response->setJSON([
            'status'  => $saved ? 'success' : 'error',
            'message' => $saved ? 'Pengaturan cetak & titimangsa berhasil disimpan.' : 'Gagal menyimpan pengaturan.',
        ]);
    }

    // =========================================================
    // UPLOAD SIGNATURE — Upload Tanda Tangan Guru / Kepala Sekolah
    // =========================================================
    public function uploadSignature()
    {
        $type      = $this->request->getPost('type'); // 'teacher' atau 'principal'
        $teacherId = (int) $this->request->getPost('teacher_id');
        $file      = $this->request->getFile('signature_file');

        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'File tidak valid atau gagal diunggah.']);
        }

        $allowedExt = ['png', 'jpg', 'jpeg', 'webp'];
        if (!in_array(strtolower($file->getExtension()), $allowedExt, true)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Format file harus PNG, JPG, atau WEBP. Disarankan PNG transparan.']);
        }

        $targetDir = FCPATH . 'uploads/signatures/';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $newName = ($type === 'principal' ? 'principal_' : 'teacher_' . $teacherId . '_') . time() . '.' . $file->getExtension();
        $file->move($targetDir, $newName);
        $relPath = 'uploads/signatures/' . $newName;

        if ($type === 'principal') {
            $school = $this->schoolModel->getProfile();
            if ($school) {
                $this->schoolModel->update($school['id'], ['principal_signature' => $relPath]);
            }
        } elseif ($type === 'teacher' && $teacherId > 0) {
            $this->db->table('teachers')->where('id', $teacherId)->update(['signature' => $relPath]);
        }

        return $this->response->setJSON([
            'status'   => 'success',
            'message'  => 'Tanda tangan berhasil diunggah.',
            'filepath' => base_url($relPath),
        ]);
    }

    // =========================================================
    // UPLOAD REGIONAL LOGO — Upload Logo Daerah (AJAX)
    // =========================================================
    public function uploadRegionalLogo()
    {
        $file = $this->request->getFile('regional_logo_file');

        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'File tidak valid atau gagal diunggah.']);
        }

        $allowedExt = ['png', 'jpg', 'jpeg', 'webp'];
        if (!in_array(strtolower($file->getExtension()), $allowedExt, true)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Format file harus PNG, JPG, atau WEBP. Disarankan PNG transparan.']);
        }

        $targetDir = FCPATH . 'uploads/logo/';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $newName = 'regional_logo_' . time() . '.' . $file->getExtension();
        $file->move($targetDir, $newName);
        $relPath = 'uploads/logo/' . $newName;

        $school = $this->schoolModel->getProfile();
        if ($school) {
            $db = \Config\Database::connect();
            if (!$db->fieldExists('regional_logo', 'school_profile')) {
                try {
                    $forge = \Config\Database::forge();
                    $forge->addColumn('school_profile', [
                        'regional_logo' => [
                            'type'       => 'VARCHAR',
                            'constraint' => 255,
                            'null'       => true,
                            'default'    => null,
                            'after'      => 'logo',
                        ],
                    ]);
                } catch (\Throwable $e) {
                    log_message('warning', '[RaporSemester] Auto-add regional_logo column notice: ' . $e->getMessage());
                }
            }

            if ($db->fieldExists('regional_logo', 'school_profile')) {
                $this->schoolModel->update($school['id'], ['regional_logo' => $relPath]);
            }
        }

        return $this->response->setJSON([
            'status'   => 'success',
            'message'  => 'Logo daerah berhasil diunggah.',
            'filepath' => base_url($relPath),
        ]);
    }

    // =========================================================
    // CETAK KELAS & SISWA — Bagian Nilai (Lembar 1 & Lembar 2)
    // =========================================================
    public function cetakKelas($classId, $semester)
    {
        return $this->renderPrint((int) $classId, (string) $semester, null);
    }

    public function cetakSiswa($classId, $semester, $studentId)
    {
        return $this->renderPrint((int) $classId, (string) $semester, (int) $studentId);
    }

    /**
     * Mesin Cetak Bagian Nilai Rapor Semester
     */
    protected function renderPrint(int $classId, string $semester, ?int $singleStudentId = null)
    {
        if (!in_array($semester, ['1', '2'], true)) {
            return redirect()->to('admin/rapor-semester')->with('error', 'Semester tidak valid.');
        }

        if (!$this->canAccessClass($classId)) {
            return redirect()->to('admin/rapor-semester')->with('error', 'Anda tidak memiliki akses ke kelas ini.');
        }

        $activeYear   = $this->yearModel->getActiveYear();
        $activeYearId = $activeYear['id'] ?? null;
        if (!$activeYearId) {
            return redirect()->to('admin/academic-years')->with('error', 'Belum ada tahun ajaran aktif.');
        }

        $class = $this->db->table('classes c')
            ->select('c.*, t.name as wali_name, t.nip as wali_nip, t.signature as wali_signature')
            ->join('teachers t', 't.id = c.teacher_id', 'left')
            ->where('c.id', $classId)
            ->get()->getRowArray();
        if (!$class) {
            return redirect()->to('admin/rapor-semester')->with('error', 'Kelas tidak ditemukan.');
        }

        $school     = $this->schoolModel->getProfile();
        $classLevel = (int) ($class['level'] ?? 0);
        $fase       = $this->levelToFase($classLevel);

        // Ambil konfigurasi titimangsa, layout tanda tangan, dan watermark
        $config = $this->configModel->getConfig($activeYearId, $semester);
        $titimangsaDate = !empty($config['report_date']) ? date('d F Y', strtotime($config['report_date'])) : date('d F Y');
        $titimangsaCity = !empty($config['place_city']) ? $config['place_city'] : ($school['city_regency'] ?? 'Kota/Kab.');
        $ttdLayout      = $config['ttd_layout'] ?? '1_baris';
        $showSignature  = $config !== null ? !empty($config['show_signature']) : true;
        $showWatermark  = !empty($config['show_watermark']);

        // Base64 Logo, Identitas & TTD Kepala Sekolah, serta TTD Wali Kelas
        $logoBase64         = $this->imageToBase64($school['logo'] ?? '');
        $principalInfo      = $this->resolvePrincipalIdentityAndSig($school);
        $school['headmaster']    = $principalInfo['name'];
        $school['principal_nip'] = $principalInfo['nip'];
        $principalSigBase64 = $principalInfo['sig_base64'];
        $waliSigBase64      = $this->imageToBase64($class['wali_signature'] ?? '');

        // Kumpulkan mapel aktif non-BK
        $bkKeywords = ['%Bimbingan%', '%Konseling%'];

        $subjectsRegular = $this->db->table('subjects s')
            ->select('s.id, s.name, s.subject_group, s.sort_order, s.religion')
            ->distinct()
            ->join('teaching_assignments ta', 'ta.subject_id = s.id AND ta.class_id = ' . $classId . ' AND ta.academic_year_id = ' . (int) $activeYearId, 'inner')
            ->where('s.is_active', 1)
            ->where("(s.religion IS NULL OR s.religion = '')")
            ->groupStart()
                ->where('s.name NOT LIKE', $bkKeywords[0])
                ->where('s.name NOT LIKE', $bkKeywords[1])
            ->groupEnd()
            ->orderBy('s.sort_order', 'ASC')
            ->orderBy('s.name', 'ASC')
            ->get()->getResultArray();

        $subjectsAgama = $this->db->table('subjects s')
            ->select('s.id, s.name, s.subject_group, s.sort_order, s.religion')
            ->where('s.is_active', 1)
            ->where("s.religion IS NOT NULL")
            ->where("s.religion !=", '')
            ->groupStart()
                ->where('s.name NOT LIKE', $bkKeywords[0])
                ->where('s.name NOT LIKE', $bkKeywords[1])
            ->groupEnd()
            ->orderBy('s.sort_order', 'ASC')
            ->orderBy('s.name', 'ASC')
            ->get()->getResultArray();

        $subjectMap = [];
        foreach (array_merge($subjectsAgama, $subjectsRegular) as $s) {
            $subjectMap[$s['id']] = $s;
        }

        if (empty($subjectMap)) {
            $all = $this->db->table('subjects')
                ->select('id, name, subject_group, sort_order, religion')
                ->where('is_active', 1)
                ->groupStart()
                    ->where('name NOT LIKE', $bkKeywords[0])
                    ->where('name NOT LIKE', $bkKeywords[1])
                ->groupEnd()
                ->orderBy('sort_order', 'ASC')
                ->orderBy('name', 'ASC')
                ->get()->getResultArray();
            foreach ($all as $s) $subjectMap[$s['id']] = $s;
        }

        uasort($subjectMap, function ($a, $b) {
            $diff = (int)$a['sort_order'] - (int)$b['sort_order'];
            return $diff !== 0 ? $diff : strcmp($a['name'], $b['name']);
        });
        $subjects = array_values($subjectMap);

        // Siswa yang akan dicetak
        $stuBuilder = $this->db->table('student_records sr')
            ->select('s.id, s.name, s.nisn, s.nis, s.religion')
            ->join('students s', 's.id = sr.student_id', 'inner')
            ->where('sr.class_id', $classId)
            ->where('sr.academic_year_id', $activeYearId)
            ->where('sr.status', 'aktif');

        if ($singleStudentId) {
            $stuBuilder->where('s.id', $singleStudentId);
        }

        $students = $stuBuilder->orderBy('s.name', 'ASC')->get()->getResultArray();

        // Dokumen Kokurikuler (dukung class_id spesifik maupun level_kelas tunggal/multi-level)
        $allYearSemKoku = $this->db->table('kokurikuler_documents')
            ->where('year_id', $activeYearId)
            ->where('semester', $semester)
            ->where('status', 'completed')
            ->get()->getResultArray();

        $classLevelStr     = trim((string) ($class['level'] ?? ''));
        $classSpecificKoku = [];
        $levelWideKoku     = [];
        foreach ($allYearSemKoku as $kDoc) {
            if (!empty($kDoc['class_id'])) {
                if ((int) $kDoc['class_id'] === $classId) {
                    $classSpecificKoku[] = $kDoc;
                }
            } elseif ($classLevelStr !== '' && !empty($kDoc['level_kelas'])) {
                $levels = array_map('trim', explode(',', (string) $kDoc['level_kelas']));
                if (in_array($classLevelStr, $levels, true)) {
                    $levelWideKoku[] = $kDoc;
                }
            }
        }

        $studentIds = array_map('intval', array_column($students, 'id'));

        if (!empty($classSpecificKoku)) {
            $kokuDocs = $classSpecificKoku;
            // Sertakan dokumen level jika memang memiliki penilaian langsung untuk siswa kelas ini
            if (!empty($levelWideKoku) && !empty($studentIds)) {
                $levelWideIds = array_map('intval', array_column($levelWideKoku, 'id'));
                $assessedLevelIds = array_unique(array_map('intval', array_column(
                    $this->db->table('kokurikuler_penilaian')
                        ->distinct()->select('document_id')
                        ->whereIn('document_id', $levelWideIds)
                        ->whereIn('student_id', $studentIds)
                        ->get()->getResultArray(),
                    'document_id'
                )));
                foreach ($levelWideKoku as $lDoc) {
                    if (in_array((int) $lDoc['id'], $assessedLevelIds, true)) {
                        $kokuDocs[] = $lDoc;
                    }
                }
            }
        } elseif (!empty($levelWideKoku)) {
            $kokuDocs = $levelWideKoku;
        } else {
            $kokuDocs = $this->db->table('kokurikuler_documents')
                ->where('year_id', $activeYearId)
                ->where('semester', $semester)
                ->groupStart()
                    ->where('class_id', $classId)
                    ->orWhere('level_kelas', $classLevelStr)
                ->groupEnd()
                ->get()->getResultArray();
        }

        // Pre-fetch rubrik & penilaian kokurikuler sekaligus (hindari N+1 query)
        $kokuDocIds       = array_map('intval', array_column($kokuDocs, 'id'));
        $kokuRubrikMap    = [];
        $kokuPenilaianMap = [];
        if (!empty($kokuDocIds)) {
            $rubrikRows = $this->db->table('kokurikuler_rubrik')
                ->whereIn('document_id', $kokuDocIds)
                ->orderBy('dimensi_profil', 'ASC')
                ->get()->getResultArray();
            foreach ($rubrikRows as $rRow) {
                $kokuRubrikMap[(int) $rRow['document_id']][] = $rRow;
            }

            if (!empty($studentIds)) {
                $penRows = $this->db->table('kokurikuler_penilaian')
                    ->whereIn('document_id', $kokuDocIds)
                    ->whereIn('student_id', $studentIds)
                    ->get()->getResultArray();
                foreach ($penRows as $pRow) {
                    $kokuPenilaianMap[(int) $pRow['document_id']][(int) $pRow['student_id']] = $pRow;
                }
            }
        }

        $notesMap      = $this->noteModel->getNotesByClass($classId, $activeYearId, $semester);
        $semesterLabel = $semester === '1' ? 'ganjil' : 'genap';
        $semValues     = ($semester === '2') ? ['2', 'genap'] : ['1', 'ganjil'];

        $reportData = [];
        foreach ($students as $stu) {
            $sid = (int) $stu['id'];

            // 1. INTRAKURIKULER
            $rows = [];
            foreach ($subjects as $subj) {
                $subjectId = (int) $subj['id'];

                if (!student_matches_religion($stu['religion'] ?? null, subject_target_religion($subj))) {
                    continue;
                }

                $gradeRow = $this->db->table('grades')
                    ->where('student_id', $sid)
                    ->where('subject_id', $subjectId)
                    ->where('year_id', $activeYearId)
                    ->where('semester', $semesterLabel)
                    ->get()->getRowArray();

                $nilaiAkhir = null;
                $deskripsi  = '';

                if ($gradeRow && $gradeRow['erapor_score'] !== null) {
                    $nilaiAkhir = round((float) $gradeRow['erapor_score'], 0);
                    $deskripsi  = trim((string) ($gradeRow['competency_desc'] ?? ''));
                } else {
                    $materiAvg = $this->db->table('material_scores ms')
                        ->select('AVG(ms.score) as avg_score')
                        ->join('alur_tujuan_pembelajaran atp', 'atp.id = ms.material_id', 'inner')
                        ->where('ms.student_id', $sid)
                        ->where('atp.subject_id', $subjectId)
                        ->where('ms.score IS NOT NULL')
                        ->get()->getRowArray();
                    $nilaiMateri = isset($materiAvg['avg_score']) ? (float)$materiAvg['avg_score'] : null;

                    $ptsRow = $this->db->table('pts_scores')
                        ->select('score')
                        ->where('student_id', $sid)
                        ->where('subject_id', $subjectId)
                        ->where('year_id', $activeYearId)
                        ->where('semester', $semester)
                        ->get()->getRowArray();
                    $nilaiPts = isset($ptsRow['score']) ? (float)$ptsRow['score'] : null;

                    if ($nilaiMateri !== null && $nilaiPts !== null) {
                        $nilaiAkhir = round(($nilaiMateri * 0.6) + ($nilaiPts * 0.4), 0);
                    } elseif ($nilaiMateri !== null) {
                        $nilaiAkhir = round($nilaiMateri, 0);
                    } elseif ($nilaiPts !== null) {
                        $nilaiAkhir = round($nilaiPts, 0);
                    }
                }

                if (empty($deskripsi)) {
                    if ($nilaiAkhir !== null) {
                        if ($nilaiAkhir >= 85) {
                            $deskripsi = "Menunjukkan penguasaan yang sangat baik dalam mencapai seluruh tujuan pembelajaran mata pelajaran ini.";
                        } elseif ($nilaiAkhir >= 75) {
                            $deskripsi = "Menunjukkan penguasaan yang baik dalam mencapai tujuan pembelajaran, terus pertahankan dan tingkatkan prestasi.";
                        } else {
                            $deskripsi = "Cukup menguasai materi pembelajaran, perlu bimbingan dan latihan lebih giat untuk optimalisasi capaian kompetensi.";
                        }
                    } else {
                        $deskripsi = "-";
                    }
                }

                $rows[] = [
                    'subject_name'  => $subj['name'],
                    'subject_group' => $subj['subject_group'] ?? 'A',
                    'nilai'         => $nilaiAkhir,
                    'deskripsi'     => $deskripsi,
                ];
            }

            // 2. KOKURIKULER (Terintegrasi penuh sesuai rubrik & penilaian di /admin/kokurikuler/pelaporan)
            $kokurikulerList = [];
            foreach ($kokuDocs as $kDoc) {
                $docId     = (int) $kDoc['id'];
                $penilaian = $kokuPenilaianMap[$docId][$sid] ?? null;
                $rubrik    = $kokuRubrikMap[$docId] ?? [];
                $detail    = [];
                if ($penilaian && !empty($penilaian['penilaian_detail'])) {
                    $detail = json_decode($penilaian['penilaian_detail'], true) ?: [];
                }

                $narasiKoku = \App\Models\KokurikulerPenilaianModel::buildStudentDescription(
                    $stu,
                    $kDoc,
                    $rubrik,
                    $detail,
                    $penilaian['catatan_tambahan'] ?? null
                );

                $kokurikulerList[] = [
                    'tema'      => $kDoc['tema'],
                    'kegiatan'  => $kDoc['bentuk_kegiatan_konkret'] ?: $kDoc['tema'],
                    'deskripsi' => $narasiKoku,
                ];
            }

            // 3. EKSTRAKURIKULER
            $ekskul = $this->db->table('ekskul_scores es')
                ->select('em.name as ekskul_name, es.predicate, es.description')
                ->join('ekskul_master em', 'em.id = es.ekskul_id')
                ->where('es.student_id', $sid)
                ->where('es.academic_year_id', $activeYearId)
                ->whereIn('es.semester', $semValues)
                ->get()->getResultArray();

            // 4. PRESENSI
            $att = [
                'sakit' => $this->db->table('attendances')
                    ->where('student_id', $sid)
                    ->where('class_id', $classId)
                    ->where('status', 'S')
                    ->countAllResults(),
                'izin'  => $this->db->table('attendances')
                    ->where('student_id', $sid)
                    ->where('class_id', $classId)
                    ->where('status', 'I')
                    ->countAllResults(),
                'alpa'  => $this->db->table('attendances')
                    ->where('student_id', $sid)
                    ->where('class_id', $classId)
                    ->where('status', 'A')
                    ->countAllResults(),
            ];

            // 5. CATATAN WALI KELAS & KENAIKAN KELAS
            $noteData = $notesMap[$sid] ?? null;
            $waliNote = $noteData['teacher_note'] ?? 'Tingkatkan terus semangat belajar dan pertahankan prestasi yang telah dicapai.';
            $promStatus = $noteData['promotion_status'] ?? 'naik';
            $promClass  = $noteData['promotion_class_name'] ?? '';

            $reportData[] = [
                'student'                => $stu,
                'rows'                   => $rows,
                'kokurikuler'            => $kokurikulerList,
                'ekskul'                 => $ekskul,
                'attendance'             => $att,
                'wali_note'              => $waliNote,
                'prom_status'            => $promStatus,
                'prom_class'             => $promClass,
                'wali_signature_base64'  => $waliSigBase64,
            ];
        }

        return view('admin/rapor_semester/print', [
            'class'              => $class,
            'school'             => $school,
            'semester'           => $semester,
            'activeYear'         => $activeYear,
            'reportData'         => $reportData,
            'fase'               => $fase,
            'titimangsaDate'     => $titimangsaDate,
            'titimangsaCity'     => $titimangsaCity,
            'ttdLayout'          => $ttdLayout,
            'showSignature'      => $showSignature,
            'showWatermark'      => $showWatermark,
            'logoBase64'         => $logoBase64,
            'principalSigBase64' => $principalSigBase64,
            'isSingle'           => $singleStudentId !== null,
        ]);
    }

    // =========================================================
    // CETAK KELENGKAPAN RAPOR (Cover, Petunjuk, Identitas Sekolah, Identitas Siswa & Lembar Mutasi)
    // =========================================================
    public function cetakKelengkapan($classId)
    {
        return $this->renderAwal((int) $classId, null);
    }

    public function cetakKelengkapanSiswa($classId, $studentId)
    {
        return $this->renderAwal((int) $classId, (int) $studentId);
    }

    public function cetakAwal($classId)
    {
        return $this->renderAwal((int) $classId, null);
    }

    public function cetakAwalSiswa($classId, $studentId)
    {
        return $this->renderAwal((int) $classId, (int) $studentId);
    }

    protected function renderAwal(int $classId, ?int $studentId = null)
    {
        if (!$this->canAccessClass($classId)) {
            return redirect()->to('admin/rapor-semester')->with('error', 'Akses ditolak.');
        }

        $activeYear = $this->yearModel->getActiveYear();
        $class = $this->db->table('classes c')
            ->select('c.*, t.name as wali_name, t.nip as wali_nip')
            ->join('teachers t', 't.id = c.teacher_id', 'left')
            ->where('c.id', $classId)
            ->get()->getRowArray();

        $stuBuilder = $this->db->table('students s')
            ->select('s.*, sr.class_id')
            ->join('student_records sr', 'sr.student_id = s.id', 'inner')
            ->where('sr.class_id', $classId)
            ->where('sr.academic_year_id', $activeYear['id'])
            ->where('sr.status', 'aktif');

        if ($studentId) {
            $stuBuilder->where('s.id', $studentId);
        }

        $students = $stuBuilder->orderBy('s.name', 'ASC')->get()->getResultArray();
        $school   = $this->schoolModel->getProfile();

        $config   = $this->configModel->getConfig($activeYear['id'], '1');
        $titimangsaDate = !empty($config['report_date']) ? date('d F Y', strtotime($config['report_date'])) : date('d F Y');
        $titimangsaCity = !empty($config['place_city']) ? $config['place_city'] : ($school['city_regency'] ?? 'Kota/Kab.');
        $showSignature  = $config !== null ? !empty($config['show_signature']) : true;
        $showWatermark  = !empty($config['show_watermark']);

        $logoBase64         = $this->imageToBase64($school['logo'] ?? '');
        if (empty($logoBase64)) {
            $logoBase64 = $this->imageToBase64('uploads/logo/logo_sekolah_from_cover.png');
        }
        $principalInfo      = $this->resolvePrincipalIdentityAndSig($school);
        $school['headmaster']    = $principalInfo['name'];
        $school['principal_nip'] = $principalInfo['nip'];
        $principalSigBase64 = $principalInfo['sig_base64'];

        // Logo Daerah (Pemerintah Provinsi / Kota / Kabupaten)
        $regionalLogoPath = !empty($school['regional_logo']) ? $school['regional_logo'] : 'uploads/logo/logo_daerah_default.png';
        $regionalLogoBase64 = $this->imageToBase64($regionalLogoPath);
        if (empty($regionalLogoBase64)) {
            $regionalLogoBase64 = $this->imageToBase64('uploads/logo/logo_daerah_default.png');
        }

        // Tentukan Jenjang Pendidikan Dinamis Berdasarkan Level Sekolah
        $schoolLevel = isset($school['level']) ? (int) $school['level'] : 0;
        $classLevel  = isset($class['level']) ? (int) $class['level'] : 0;

        if ($schoolLevel === 1) {
            $jenjangText = 'SEKOLAH DASAR';
            $jenjangCode = '( SD )';
        } elseif ($schoolLevel === 2) {
            $jenjangText = 'SEKOLAH MENENGAH PERTAMA';
            $jenjangCode = '( SMP )';
        } elseif ($schoolLevel === 3) {
            $jenjangText = 'SEKOLAH MENENGAH ATAS';
            $jenjangCode = '( SMA )';
        } elseif ($schoolLevel === 4) {
            $jenjangText = 'SEKOLAH MENENGAH KEJURUAN';
            $jenjangCode = '( SMK )';
        } else {
            // Fallback jika level sekolah di profil belum dipilih/kosong
            if ($classLevel >= 1 && $classLevel <= 6) {
                $jenjangText = 'SEKOLAH DASAR';
                $jenjangCode = '( SD )';
            } elseif ($classLevel >= 7 && $classLevel <= 9) {
                $jenjangText = 'SEKOLAH MENENGAH PERTAMA';
                $jenjangCode = '( SMP )';
            } elseif ($classLevel >= 10 && $classLevel <= 12) {
                $jenjangText = 'SEKOLAH MENENGAH ATAS';
                $jenjangCode = '( SMA )';
            } elseif (stripos($school['name'] ?? '', 'SD') !== false) {
                $jenjangText = 'SEKOLAH DASAR';
                $jenjangCode = '( SD )';
            } elseif (stripos($school['name'] ?? '', 'SMA') !== false) {
                $jenjangText = 'SEKOLAH MENENGAH ATAS';
                $jenjangCode = '( SMA )';
            } elseif (stripos($school['name'] ?? '', 'SMK') !== false) {
                $jenjangText = 'SEKOLAH MENENGAH KEJURUAN';
                $jenjangCode = '( SMK )';
            } else {
                $jenjangText = 'SEKOLAH MENENGAH PERTAMA';
                $jenjangCode = '( SMP )';
            }
        }

        return view('admin/rapor_semester/cover_print', [
            'class'              => $class,
            'school'             => $school,
            'activeYear'         => $activeYear,
            'students'           => $students,
            'titimangsaDate'     => $titimangsaDate,
            'titimangsaCity'     => $titimangsaCity,
            'showSignature'      => $showSignature,
            'showWatermark'      => $showWatermark,
            'logoBase64'         => $logoBase64,
            'regionalLogoBase64' => $regionalLogoBase64,
            'jenjangText'        => $jenjangText,
            'jenjangCode'        => $jenjangCode,
            'principalSigBase64' => $principalSigBase64,
            'isSingle'           => $studentId !== null,
        ]);
    }

    // =========================================================
    // CETAK BAGIAN AKHIR (Lembar Catatan Mutasi Siswa)
    // =========================================================
    public function cetakMutasi($classId)
    {
        return $this->renderMutasi((int) $classId, null);
    }

    public function cetakMutasiSiswa($classId, $studentId)
    {
        return $this->renderMutasi((int) $classId, (int) $studentId);
    }

    protected function renderMutasi(int $classId, ?int $studentId = null)
    {
        if (!$this->canAccessClass($classId)) {
            return redirect()->to('admin/rapor-semester')->with('error', 'Akses ditolak.');
        }

        $activeYear = $this->yearModel->getActiveYear();
        $class = $this->db->table('classes')->where('id', $classId)->get()->getRowArray();

        $stuBuilder = $this->db->table('students s')
            ->select('s.*, sr.class_id')
            ->join('student_records sr', 'sr.student_id = s.id', 'inner')
            ->where('sr.class_id', $classId)
            ->where('sr.academic_year_id', $activeYear['id'])
            ->where('sr.status', 'aktif');

        if ($studentId) {
            $stuBuilder->where('s.id', $studentId);
        }

        $students = $stuBuilder->orderBy('s.name', 'ASC')->get()->getResultArray();
        $school   = $this->schoolModel->getProfile();

        $config   = $this->configModel->getConfig($activeYear['id'], '1');
        $showWatermark = !empty($config['show_watermark']);
        $logoBase64    = $this->imageToBase64($school['logo'] ?? '');

        return view('admin/rapor_semester/mutasi_print', [
            'class'         => $class,
            'school'        => $school,
            'activeYear'    => $activeYear,
            'students'      => $students,
            'showWatermark' => $showWatermark,
            'logoBase64'    => $logoBase64,
            'isSingle'      => $studentId !== null,
        ]);
    }
}
