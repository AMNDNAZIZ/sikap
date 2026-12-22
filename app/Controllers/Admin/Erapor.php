<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AcademicYearModel;
use App\Models\LegerArchiveModel;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * 🎯 Standar Skill Diterapkan: api-design-quality-review, api-security
 *
 * Erapor — Input Nilai Erapor (Prerogratif Guru)
 *
 * Nilai erapor adalah nilai rapor final yang diinput langsung oleh guru.
 * Sistem menyediakan nilai acuan (hasil perhitungan % formatif + sumatif)
 * sebagai referensi, tapi keputusan nilai akhir ada di tangan guru.
 *
 * Alur:
 *   Admin/Kepsek → pilih guru → daftar mapel → input nilai
 *   Guru         → langsung ke daftar mapel yang diampu → input nilai
 */
class Erapor extends BaseController
{
    protected $db;
    protected $yearModel;

    public function __construct()
    {
        $this->db        = \Config\Database::connect();
        $this->yearModel = new AcademicYearModel();
    }

    private function currentUser(): array
    {
        return session()->get('user') ?? [];
    }

    private function getTeacherId(): ?int
    {
        $user = $this->currentUser();
        if ($user['role_id'] == 3) {
            return (int) ($user['related_id'] ?? 0) ?: null;
        }
        return null;
    }

    // =========================================================
    // INDEX — Pilih guru (admin) atau langsung daftar mapel (guru)
    // =========================================================
    public function index()
    {
        $user   = $this->currentUser();
        $roleId = (int) ($user['role_id'] ?? 0);

        $activeYear = $this->yearModel->getActiveYear();
        $years      = $this->db->table('academic_years')->orderBy('year', 'DESC')->get()->getResultArray();

        if ($roleId == 1 || $roleId == 2) {
            // Admin / Kepsek: tampilkan daftar guru (hanya role Guru & aktif)
            $teachers = $this->db->table('teachers t')
                ->select('t.id, t.name, u.username')
                ->join('users u', 'u.id = t.user_id', 'inner')
                ->where('u.role_id', 3)
                ->where('t.is_active', 1)
                ->orderBy('t.name', 'ASC')
                ->get()->getResultArray();

            return view('admin/erapor/index_admin', [
                'title'      => 'Nilai Erapor',
                'teachers'   => $teachers,
                'activeYear' => $activeYear,
                'years'      => $years,
            ]);
        }

        if ($roleId == 3) {
            // Guru: langsung ke daftar mapel
            return $this->subjectList();
        }

        return redirect()->to('/dashboard')->with('error', 'Akses ditolak.');
    }

    // =========================================================
    // SUBJECT LIST — Daftar mapel yang diampu guru
    // =========================================================
    public function subjectList($teacherId = null)
    {
        $user   = $this->currentUser();
        $roleId = (int) ($user['role_id'] ?? 0);

        // Tentukan teacher_id
        if ($roleId == 3) {
            $teacherId = $this->getTeacherId();
        } elseif ($roleId == 1 || $roleId == 2) {
            $teacherId = $teacherId ?? (int) $this->request->getGet('teacher_id');
        }

        if (!$teacherId) {
            return redirect()->to('admin/erapor')->with('error', 'Guru tidak ditemukan.');
        }

        $activeYear = $this->yearModel->getActiveYear();
        $yearId     = $this->request->getGet('year_id');
        if (empty($yearId) || !is_numeric($yearId)) {
            $yearId = $activeYear['id'] ?? null;
        }
        $yearId = (int) $yearId;

        $teacher = $this->db->table('teachers')->where('id', $teacherId)->get()->getRowArray();
        if (!$teacher) {
            return redirect()->to('admin/erapor')->with('error', 'Data guru tidak ditemukan.');
        }

        // Ambil semua assignment guru ini
        $assignments = $this->db->table('teaching_assignments ta')
            ->select('ta.id, ta.class_id, ta.subject_id, ta.academic_year_id,
                      c.name as class_name, s.name as subject_name, s.id as sid,
                      ay.year as year_name')
            ->join('classes c', 'c.id = ta.class_id')
            ->join('subjects s', 's.id = ta.subject_id')
            ->join('academic_years ay', 'ay.id = ta.academic_year_id')
            ->where('ta.teacher_id', $teacherId)
            ->where('ta.academic_year_id', $yearId)
            ->orderBy('c.name', 'ASC')
            ->orderBy('s.name', 'ASC')
            ->get()->getResultArray();

        $years = $this->db->table('academic_years')->orderBy('year', 'DESC')->get()->getResultArray();

        return view('admin/erapor/subject_list', [
            'title'       => 'Nilai Erapor — Daftar Mapel',
            'teacher'     => $teacher,
            'assignments' => $assignments,
            'activeYear'  => $activeYear,
            'years'       => $years,
            'yearId'      => $yearId,
            'isAdmin'     => in_array($roleId, [1, 2]),
        ]);
    }

    // =========================================================
    // INPUT — Form input nilai erapor per kelas/mapel/semester
    // =========================================================
    public function input($classId, $subjectId, $semester = 1)
    {
        $user   = $this->currentUser();
        $roleId = (int) ($user['role_id'] ?? 0);

        $activeYear = $this->yearModel->getActiveYear();
        $yearId     = $this->request->getGet('year_id');
        if (empty($yearId) || !is_numeric($yearId)) {
            $yearId = $activeYear['id'] ?? null;
        }
        $yearId = (int) $yearId;

        // Validasi akses guru
        if ($roleId == 3) {
            $teacherId = $this->getTeacherId();
            $hasAccess = $this->db->table('teaching_assignments')
                ->where('teacher_id', $teacherId)
                ->where('class_id', $classId)
                ->where('subject_id', $subjectId)
                ->where('academic_year_id', $yearId)
                ->countAllResults();
            if (!$hasAccess) {
                return redirect()->to('admin/erapor')->with('error', 'Anda tidak memiliki akses ke kelas/mapel ini.');
            }
        }

        $class   = $this->db->table('classes')->where('id', $classId)->get()->getRowArray();
        $subject = $this->db->table('subjects')->where('id', $subjectId)->get()->getRowArray();
        $year    = $this->db->table('academic_years')->where('id', $yearId)->get()->getRowArray();

        if (!$class || !$subject || !$year) {
            return redirect()->back()->with('error', 'Data tidak ditemukan.');
        }

        // Daftar siswa di kelas ini pada tahun ajaran yang dipilih (hanya siswa aktif)
        $students = $this->db->table('student_records sr')
            ->select('s.id, s.name, s.religion')
            ->join('students s', 's.id = sr.student_id')
            ->where('sr.class_id', $classId)
            ->where('sr.academic_year_id', $yearId)
            ->where('sr.status', 'aktif')
            ->orderBy('s.name', 'ASC')
            ->get()->getResultArray();

        // Fallback jika belum terpetakan per tahun ajaran
        if (empty($students)) {
            $students = $this->db->table('student_records sr')
                ->select('s.id, s.name, s.religion')
                ->join('students s', 's.id = sr.student_id')
                ->where('sr.class_id', $classId)
                ->where('sr.status', 'aktif')
                ->groupBy('s.id')
                ->orderBy('s.name', 'ASC')
                ->get()->getResultArray();
        }

        if (empty($students)) {
            $students = $this->db->table('students')
                ->select('id, name, religion')
                ->where('class_id', $classId)
                ->orderBy('name', 'ASC')
                ->get()->getResultArray();
        }

        if (empty($students)) {
            return redirect()->back()->with('error', 'Tidak ada siswa di kelas ini.');
        }

        // Saring siswa berdasarkan agama mata pelajaran (jika mapel terkait agama)
        $targetReligion = subject_target_religion($subject);
        $students       = filter_students_by_subject_religion($students, $subject);

        $studentIds = array_column($students, 'id');

        // ── Hitung nilai acuan (% formatif + sumatif) ──────────────────
        $fWeight = ($year['formatif_weight'] ?? 60) / 100;
        $sWeight = ($year['sumatif_weight']  ?? 40) / 100;

        $formatifAvg = [];
        $sumatifAvg  = [];
        $savedErapor = [];
        $savedRapor  = [];
        $savedDesc   = [];
        $semesterLabel = $semester == 1 ? 'ganjil' : 'genap';

        if (!empty($studentIds)) {
            // Nilai formatif per siswa
            $fRows = $this->db->table('material_scores ms')
                ->select('ms.student_id, AVG(ms.score) as avg_score')
                ->join('alur_tujuan_pembelajaran atp', 'atp.id = ms.material_id')
                ->whereIn('ms.student_id', $studentIds)
                ->where('atp.subject_id', $subjectId)
                ->where('atp.semester', $semester)
                ->where('ms.score IS NOT NULL')
                ->groupBy('ms.student_id')
                ->get()->getResultArray();
            $formatifAvg = array_column($fRows, 'avg_score', 'student_id');

            // Nilai sumatif per siswa
            $sRows = $this->db->table('summative_scores')
                ->select('student_id, AVG(score) as avg_score')
                ->whereIn('student_id', $studentIds)
                ->where('subject_id', $subjectId)
                ->where('year_id', $yearId)
                ->where('semester', $semester)
                ->groupBy('student_id')
                ->get()->getResultArray();
            $sumatifAvg = array_column($sRows, 'avg_score', 'student_id');

            // Nilai erapor yang sudah tersimpan
            $savedRows = $this->db->table('grades')
                ->select('student_id, erapor_score, report_score, competency_desc')
                ->whereIn('student_id', $studentIds)
                ->where('subject_id', $subjectId)
                ->where('year_id', $yearId)
                ->where('semester', $semesterLabel)
                ->get()->getResultArray();
            $savedErapor  = array_column($savedRows, 'erapor_score', 'student_id');
            $savedRapor   = array_column($savedRows, 'report_score', 'student_id');
            $savedDesc    = array_column($savedRows, 'competency_desc', 'student_id');
        }

        // Referensi nilai kelas & tahun ajaran sebelumnya (semester yang sama)
        $prevBundle  = $this->loadPreviousGradeReferences($year, $class, (int) $subjectId, (int) $semester, $semesterLabel, $studentIds);
        $prevContext = $prevBundle['context'];
        $prevScores  = $prevBundle['scores'];
        $prevRecords = $prevBundle['records'];
        $currentLevelInt = (int) ($class['level'] ?? 0);

        // Gabungkan data per siswa
        $data = [];
        foreach ($students as $stu) {
            $sid  = $stu['id'];
            $fAvg = isset($formatifAvg[$sid]) ? round((float)$formatifAvg[$sid], 2) : null;
            $sAvg = isset($sumatifAvg[$sid])  ? round((float)$sumatifAvg[$sid], 2)  : null;

            // Nilai acuan = perhitungan sistem
            $acuan = null;
            if ($fAvg !== null || $sAvg !== null) {
                $acuan = round((($fAvg ?? 0) * $fWeight) + (($sAvg ?? 0) * $sWeight), 2);
            }

            $prevScoreRow    = $prevScores[$sid] ?? null;
            $prevScore       = $prevScoreRow['score'] ?? null;
            $prevScoreSource = $prevScoreRow['source'] ?? null;
            $prevRec         = $prevRecords[$sid] ?? null;
            $prevClassName   = $prevRec['class_name'] ?? null;
            $prevClassLevel  = isset($prevRec['class_level']) ? (int) $prevRec['class_level'] : null;
            $isRepeating     = ($prevClassLevel !== null && $currentLevelInt > 0 && $prevClassLevel >= $currentLevelInt);
            $acuanDelta      = ($acuan !== null && $prevScore !== null) ? round($acuan - $prevScore, 2) : null;

            $data[] = [
                'id'                => $sid,
                'name'              => $stu['name'],
                'religion'          => $stu['religion'],
                'formatif_avg'      => $fAvg,
                'sumatif_avg'       => $sAvg,
                'acuan'             => $acuan,                          // nilai acuan sistem
                'erapor'            => $savedErapor[$sid] ?? null,      // nilai erapor tersimpan
                'desc'              => $savedDesc[$sid] ?? '',          // deskripsi capaian tersimpan
                'prev_score'        => $prevScore,
                'prev_score_source' => $prevScoreSource,
                'prev_class_name'   => $prevClassName,
                'prev_class_level'  => $prevClassLevel,
                'is_repeating'      => $isRepeating,
                'acuan_delta'       => $acuanDelta,
            ];
        }

        $classLevel = (string) ($class['level'] ?? '');

        // 1. Ambil semua TP untuk mapel, tingkat kelas, dan semester ini
        $allTpsBuilder = $this->db->table('tujuan_pembelajaran tp')
            ->select('tp.id, tp.kode_tp, tp.deskripsi, tp.lingkup_materi, tp.elemen, tp.kelas, atp.semester, atp.class_id')
            ->join('atp_elemen ae', 'ae.id = tp.atp_elemen_id', 'left')
            ->join('alur_tujuan_pembelajaran atp', 'atp.id = COALESCE(tp.atp_id, ae.atp_id)', 'left')
            ->join('classes c', 'c.id = atp.class_id', 'left')
            ->where('tp.subject_id', $subjectId);

        if ($classLevel !== '') {
            $allTpsBuilder->groupStart()
                ->where('tp.kelas', $classLevel)
                ->orWhere('c.level', $classLevel)
                ->orWhere('tp.kelas IS NULL')
                ->orWhere('tp.kelas', '')
            ->groupEnd();
        }

        $allTpsBuilder->groupStart()
            ->where('atp.semester', (int) $semester)
            ->orWhere('atp.semester IS NULL')
        ->groupEnd();

        $allTps = $allTpsBuilder->groupBy('tp.id')
            ->orderBy('tp.kode_tp', 'ASC')
            ->orderBy('tp.id', 'ASC')
            ->get()->getResultArray();

        // Fallback jika kosong: ambil semua TP mapel ini
        if (empty($allTps)) {
            $allTps = $this->db->table('tujuan_pembelajaran tp')
                ->select('tp.id, tp.kode_tp, tp.deskripsi, tp.lingkup_materi, tp.elemen, tp.kelas, 0 as semester, 0 as class_id')
                ->where('tp.subject_id', $subjectId)
                ->orderBy('tp.kode_tp', 'ASC')
                ->get()->getResultArray();
        }

        // Deduplikasi TP agar setiap Tujuan Pembelajaran hanya muncul satu kali (mencegah dobel akibat kelas paralel / duplikasi data)
        $uniqueTps  = [];
        $tpEquivMap = []; // Pemetaan: tp_id -> representative_tp_id

        foreach ($allTps as $tp) {
            $descKey = mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string)($tp['deskripsi'] ?? ''))));
            $descKey = rtrim($descKey, '.');
            if ($descKey === '') {
                $descKey = 'tp_' . $tp['id'];
            }

            if (!isset($uniqueTps[$descKey])) {
                $uniqueTps[$descKey] = $tp;
                $tpEquivMap[(int)$tp['id']] = (int)$tp['id'];
            } else {
                $repId  = (int) $uniqueTps[$descKey]['id'];
                $currId = (int) $tp['id'];
                $tpEquivMap[$currId] = $repId;

                // Jika TP saat ini milik kelas yang sedang dibuka, jadikan sebagai representative utama
                if (isset($tp['class_id']) && (int)$tp['class_id'] === $classId) {
                    $uniqueTps[$descKey] = $tp;
                    $newRepId = $currId;
                    foreach ($tpEquivMap as $k => $v) {
                        if ($v === $repId) {
                            $tpEquivMap[$k] = $newRepId;
                        }
                    }
                } elseif (empty($uniqueTps[$descKey]['kode_tp']) && !empty($tp['kode_tp'])) {
                    $uniqueTps[$descKey]['kode_tp'] = $tp['kode_tp'];
                }
            }
        }
        $allTps = array_values($uniqueTps);

        // 2. Ambil TP yang sudah dipilih di tingkat level kelas
        $selectedTpRows = $this->db->table('erapor_tp_settings')
            ->where('academic_year_id', $yearId)
            ->where('class_level', $classLevel)
            ->where('subject_id', $subjectId)
            ->where('semester', (int) $semester)
            ->get()->getResultArray();

        $rawSelectedTpIds = array_map('intval', array_column($selectedTpRows, 'tp_id'));
        $selectedTpIds = [];
        foreach ($rawSelectedTpIds as $sId) {
            $repId = $tpEquivMap[$sId] ?? $sId;
            if (!in_array($repId, $selectedTpIds, true)) {
                $selectedTpIds[] = $repId;
            }
        }

        // Metadata pembuat TP Acuan level ini (untuk peringatan bila sebelumnya diatur guru/pengguna lain)
        $currentUserId = (int) ($user['id'] ?? 0);
        $tpOwnerUserId = 0;
        $tpUpdatedAt   = null;
        foreach ($selectedTpRows as $sRow) {
            if (!empty($sRow['created_by'])) {
                $tpOwnerUserId = (int) $sRow['created_by'];
            }
            if (!empty($sRow['updated_at'])) {
                $tpUpdatedAt = $sRow['updated_at'];
            }
        }

        $tpOwnerName      = null;
        $isTpSetByOther   = (!empty($selectedTpRows) && $tpOwnerUserId > 0 && $tpOwnerUserId !== $currentUserId);
        if ($isTpSetByOther) {
            $ownerRow = $this->db->table('users u')
                ->select('u.fullname, u.username, t.name as teacher_name')
                ->join('teachers t', "t.user_id = u.id OR (u.related_type = 'teacher' AND t.id = u.related_id)", 'left')
                ->where('u.id', $tpOwnerUserId)
                ->get()->getRowArray();
            if ($ownerRow) {
                $tpOwnerName = trim((string) ($ownerRow['teacher_name'] ?: ($ownerRow['fullname'] ?: $ownerRow['username'])));
            }
            if (empty($tpOwnerName)) {
                $tpOwnerName = 'guru/pengguna lain';
            }
        }

        $tpSettingsMeta = [
            'has_existing'  => !empty($selectedTpRows),
            'set_by_other'  => $isTpSetByOther,
            'owner_user_id' => $tpOwnerUserId,
            'owner_name'    => $tpOwnerName,
            'updated_at'    => $tpUpdatedAt,
        ];

        // Filter TP aktif yang terpilih
        $activeSelectedTps = [];
        if (!empty($selectedTpIds)) {
            foreach ($allTps as $tp) {
                if (in_array((int)$tp['id'], $selectedTpIds, true)) {
                    $activeSelectedTps[] = $tp;
                }
            }
        }

        // 3. Ambil pilihan TP Maksimal & Minimal per siswa
        $studentTpRows = [];
        if (!empty($studentIds)) {
            $studentTpRows = $this->db->table('erapor_student_tp')
                ->where('academic_year_id', $yearId)
                ->where('class_id', $classId)
                ->where('subject_id', $subjectId)
                ->where('semester', (int) $semester)
                ->whereIn('student_id', $studentIds)
                ->get()->getResultArray();
        }

        $studentTpMap = [];
        foreach ($studentTpRows as $str) {
            $mappedTpId = $tpEquivMap[(int)$str['tp_id']] ?? (int)$str['tp_id'];
            $studentTpMap[$str['student_id']][$mappedTpId] = $str['type'];
        }

        return view('admin/erapor/input', [
            'title'             => 'Input Nilai Erapor',
            'class'             => $class,
            'subject'           => $subject,
            'targetReligion'    => $targetReligion,
            'year'              => $year,
            'semester'          => (int) $semester,
            'students'          => $data,
            'fWeight'           => $fWeight * 100,
            'sWeight'           => $sWeight * 100,
            'isAdmin'           => in_array($roleId, [1, 2]),
            'allTps'            => $allTps,
            'selectedTpIds'     => $selectedTpIds,
            'activeSelectedTps' => $activeSelectedTps,
            'studentTpMap'      => $studentTpMap,
            'classLevel'        => $classLevel,
            'prevContext'       => $prevContext,
            'tpSettingsMeta'    => $tpSettingsMeta,
        ]);
    }

    /**
     * Cari tahun ajaran tepat sebelum tahun ajaran yang sedang dibuka.
     * Prioritas parsing format YYYY/YYYY agar tetap akurat meski start_date belum rapi,
     * lalu fallback ke start_date < current_year.start_date.
     */
    private function resolvePreviousAcademicYear(array $currentYear): ?array
    {
        $yearLabel = trim((string) ($currentYear['year'] ?? ''));
        $currentId = (int) ($currentYear['id'] ?? 0);

        if (preg_match('/^(\d{4})\s*\/\s*(\d{4})$/', $yearLabel, $m)) {
            $prevLabel = ((int) $m[1] - 1) . '/' . ((int) $m[2] - 1);
            $byLabel   = $this->db->table('academic_years')
                ->where('year', $prevLabel)
                ->where('id !=', $currentId)
                ->get()->getRowArray();
            if ($byLabel) {
                return $byLabel;
            }
        }

        if (!empty($currentYear['start_date'])) {
            $byDate = $this->db->table('academic_years')
                ->where('start_date <', $currentYear['start_date'])
                ->where('id !=', $currentId)
                ->orderBy('start_date', 'DESC')
                ->get()->getRowArray();
            if ($byDate) {
                return $byDate;
            }
        }

        return null;
    }

    /**
     * Ambil referensi nilai dan kelas tahun ajaran sebelumnya secara batch
     * untuk semester dan mata pelajaran yang sama.
     */
    private function loadPreviousGradeReferences(
        array $currentYear,
        array $class,
        int $subjectId,
        int $semester,
        string $semesterLabel,
        array $studentIds
    ): array {
        $prevYear     = $this->resolvePreviousAcademicYear($currentYear);
        $currentLevel = (int) ($class['level'] ?? 0);

        $minLevelRow = $this->db->table('classes')->selectMin('level', 'min_level')->get()->getRowArray();
        $minLevel    = isset($minLevelRow['min_level']) ? (int) $minLevelRow['min_level'] : 1;

        $showPrev = ($prevYear !== null && $currentLevel > $minLevel);
        $context  = [
            'show'       => $showPrev,
            'year_id'    => $prevYear ? (int) $prevYear['id'] : null,
            'year_label' => (string) ($prevYear['year'] ?? ''),
            'prev_level' => $showPrev ? ($currentLevel - 1) : null,
            'semester'   => $semester,
        ];

        if (!$showPrev || empty($studentIds)) {
            return [
                'context' => $context,
                'scores'  => [],
                'records' => [],
            ];
        }

        $prevYearId = (int) $prevYear['id'];

        // Prioritaskan erapor_score tahun lalu, fallback ke report_score jika erapor_score belum terisi
        $gradeRows = $this->db->table('grades')
            ->select('student_id, erapor_score, report_score')
            ->whereIn('student_id', $studentIds)
            ->where('subject_id', $subjectId)
            ->where('year_id', $prevYearId)
            ->where('semester', $semesterLabel)
            ->get()->getResultArray();

        $scores = [];
        foreach ($gradeRows as $row) {
            $sid = (int) $row['student_id'];
            if ($row['erapor_score'] !== null && $row['erapor_score'] !== '') {
                $scores[$sid] = [
                    'score'  => round((float) $row['erapor_score'], 2),
                    'source' => 'erapor',
                ];
            } elseif ($row['report_score'] !== null && $row['report_score'] !== '') {
                $scores[$sid] = [
                    'score'  => round((float) $row['report_score'], 2),
                    'source' => 'report_score',
                ];
            }
        }

        // Ambil kelas siswa pada tahun ajaran sebelumnya untuk konteks paralel & deteksi tinggal kelas
        $recordRows = $this->db->table('student_records sr')
            ->select('sr.student_id, c.name as class_name, c.level as class_level')
            ->join('classes c', 'c.id = sr.class_id')
            ->whereIn('sr.student_id', $studentIds)
            ->where('sr.academic_year_id', $prevYearId)
            ->orderBy('sr.id', 'DESC')
            ->get()->getResultArray();

        $records = [];
        foreach ($recordRows as $rec) {
            $sid = (int) $rec['student_id'];
            if (!isset($records[$sid])) {
                $records[$sid] = [
                    'class_name'  => $rec['class_name'],
                    'class_level' => (int) $rec['class_level'],
                ];
            }
        }

        return [
            'context' => $context,
            'scores'  => $scores,
            'records' => $records,
        ];
    }

    // =========================================================
    // SAVE — Simpan nilai erapor (AJAX POST)
    // =========================================================
    public function save()
    {
        $user   = $this->currentUser();
        $roleId = (int) ($user['role_id'] ?? 0);

        if (!in_array($roleId, [1, 2, 3])) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses ditolak.']);
        }

        $classId   = (int) $this->request->getPost('class_id');
        $subjectId = (int) $this->request->getPost('subject_id');
        $yearId    = (int) $this->request->getPost('year_id');
        $semester  = (int) $this->request->getPost('semester');
        $scores    = $this->request->getPost('scores'); // array [student_id => nilai]

        if (!$classId || !$subjectId || !$yearId || !$semester || empty($scores)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Data tidak lengkap.']);
        }

        // Validasi akses guru
        if ($roleId == 3) {
            $teacherId = $this->getTeacherId();
            $hasAccess = $this->db->table('teaching_assignments')
                ->where('teacher_id', $teacherId)
                ->where('class_id', $classId)
                ->where('subject_id', $subjectId)
                ->where('academic_year_id', $yearId)
                ->countAllResults();
            if (!$hasAccess) {
                return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses ditolak.']);
            }
        }

        $semesterLabel = $semester == 1 ? 'ganjil' : 'genap';
        $descriptions  = $this->request->getPost('descriptions') ?? [];
        $saved = 0;

        // Validasi agama siswa jika mata pelajaran terkait agama tertentu
        $subject        = $this->db->table('subjects')->where('id', $subjectId)->get()->getRowArray();
        $targetReligion = $subject ? subject_target_religion($subject) : '';
        $studentRelMap  = [];
        if ($targetReligion !== '') {
            $postedIds = array_values(array_filter(array_map('intval', array_keys($scores))));
            if (!empty($postedIds)) {
                $relRows = $this->db->table('students')
                    ->select('id, religion')
                    ->whereIn('id', $postedIds)
                    ->get()->getResultArray();
                $studentRelMap = array_column($relRows, 'religion', 'id');
            }
        }

        foreach ($scores as $studentId => $nilai) {
            $studentId = (int) $studentId;
            if ($targetReligion !== '' && !student_matches_religion($studentRelMap[$studentId] ?? null, $targetReligion)) {
                continue;
            }
            $nilai     = $nilai === '' ? null : round((float) $nilai, 2);
            $desc      = isset($descriptions[$studentId]) ? trim($descriptions[$studentId]) : null;

            // Validasi range nilai
            if ($nilai !== null && ($nilai < 0 || $nilai > 100)) {
                continue;
            }

            // Upsert ke tabel grades
            $existing = $this->db->table('grades')
                ->where('student_id', $studentId)
                ->where('subject_id', $subjectId)
                ->where('year_id', $yearId)
                ->where('semester', $semesterLabel)
                ->get()->getRowArray();

            $updateData = [
                'erapor_score' => $nilai,
                'updated_at'   => date('Y-m-d H:i:s'),
            ];
            if ($desc !== null) {
                $updateData['competency_desc'] = $desc;
            }

            if ($existing) {
                $this->db->table('grades')
                    ->where('id', $existing['id'])
                    ->update($updateData);
            } else {
                $insertData = [
                    'student_id'      => $studentId,
                    'subject_id'      => $subjectId,
                    'year_id'         => $yearId,
                    'semester'        => $semesterLabel,
                    'erapor_score'    => $nilai,
                    'competency_desc' => $desc,
                    'created_at'      => date('Y-m-d H:i:s'),
                    'updated_at'      => date('Y-m-d H:i:s'),
                ];
                $this->db->table('grades')->insert($insertData);
            }
            $saved++;
        }

        // ── Simpan pilihan TP Maksimal & Minimal per Siswa ──────────
        $studentTps = $this->request->getPost('student_tp'); // [student_id => [tp_id => 'maksimal'|'minimal']]
        if (is_array($studentTps)) {
            $this->db->table('erapor_student_tp')
                ->where('academic_year_id', $yearId)
                ->where('class_id', $classId)
                ->where('subject_id', $subjectId)
                ->where('semester', $semester)
                ->delete();

            $insertStudentTps = [];
            foreach ($studentTps as $sid => $tpSelections) {
                if (!is_array($tpSelections)) continue;
                foreach ($tpSelections as $tpId => $tpType) {
                    if (in_array($tpType, ['maksimal', 'minimal'], true)) {
                        $insertStudentTps[] = [
                            'academic_year_id' => $yearId,
                            'class_id'         => $classId,
                            'student_id'       => (int) $sid,
                            'subject_id'       => $subjectId,
                            'semester'         => $semester,
                            'tp_id'            => (int) $tpId,
                            'type'             => $tpType,
                            'created_at'       => date('Y-m-d H:i:s'),
                            'updated_at'       => date('Y-m-d H:i:s'),
                        ];
                    }
                }
            }
            if (!empty($insertStudentTps)) {
                $this->db->table('erapor_student_tp')->insertBatch($insertStudentTps);
            }
        }

        log_message('info', "Erapor saved: class=$classId subject=$subjectId year=$yearId semester=$semester count=$saved by user={$user['id']}");

        // ── Notifikasi nilai erapor: kirim ke siswa yang nilainya disimpan ───
        try {
            $subjectName   = $this->db->table('subjects')->select('name')->where('id', $subjectId)->get()->getRowArray()['name'] ?? 'Mata Pelajaran';
            $semesterLabel = $semester == 1 ? 'Ganjil' : 'Genap';

            $studentIds = array_map('intval', array_keys($scores));
            $studentIds = array_filter($studentIds, fn($id) => $id > 0);

            if (!empty($studentIds)) {
                $students = $this->db->table('students')
                    ->select('user_id')
                    ->whereIn('id', $studentIds)
                    ->get()->getResultArray();
                $directUserIds = array_filter(array_column($students, 'user_id'));

                $userRows = $this->db->table('users')
                    ->select('id')
                    ->groupStart()
                        ->whereIn('id', !empty($directUserIds) ? $directUserIds : [0])
                        ->orGroupStart()
                            ->where('related_type', 'student')
                            ->whereIn('related_id', $studentIds)
                            ->whereIn('role_id', [4, 5])
                        ->groupEnd()
                    ->groupEnd()
                    ->where('is_active', 1)
                    ->get()->getResultArray();

                $userIds = array_unique(array_column($userRows, 'id'));

                if (!empty($userIds)) {
                    notify_users(
                        $userIds,
                        'nilai_masuk',
                        "Nilai Rapor: {$subjectName}",
                        "Nilai e-Rapor semester {$semesterLabel} untuk {$subjectName} telah diperbarui.",
                        base_url('siswa/grades'),
                        'erapor'
                    );
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', '[Erapor::save] Notifikasi gagal: ' . $e->getMessage());
        }
        // ─────────────────────────────────────────────────────────────────────

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => "Nilai erapor, pilihan TP, dan deskripsi berhasil disimpan ($saved siswa).",
            'saved'   => $saved,
        ]);
    }

    // =========================================================
    // SAVE TP SETTINGS — Simpan TP Acuan Rapor Level Kelas
    // =========================================================
    public function saveTpSettings()
    {
        $user   = $this->currentUser();
        $roleId = (int) ($user['role_id'] ?? 0);
        if (!in_array($roleId, [1, 2, 3])) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses ditolak.']);
        }

        $yearId     = (int) $this->request->getPost('year_id');
        $classLevel = trim((string) $this->request->getPost('class_level'));
        $subjectId  = (int) $this->request->getPost('subject_id');
        $semester   = (int) $this->request->getPost('semester');
        $tpIds      = $this->request->getPost('tp_ids'); // array of int

        if (!$yearId || $classLevel === '' || !$subjectId || !$semester) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Parameter tidak lengkap.']);
        }

        // Hapus pengaturan TP sebelumnya untuk level, mapel, semester & tahun ini
        $this->db->table('erapor_tp_settings')
            ->where('academic_year_id', $yearId)
            ->where('class_level', $classLevel)
            ->where('subject_id', $subjectId)
            ->where('semester', $semester)
            ->delete();

        $count = 0;
        if (!empty($tpIds) && is_array($tpIds)) {
            $inserts = [];
            foreach ($tpIds as $tId) {
                $tId = (int) $tId;
                if ($tId > 0) {
                    $inserts[] = [
                        'academic_year_id' => $yearId,
                        'class_level'      => $classLevel,
                        'subject_id'       => $subjectId,
                        'semester'         => $semester,
                        'tp_id'            => $tId,
                        'created_by'       => $user['id'] ?? null,
                        'created_at'       => date('Y-m-d H:i:s'),
                        'updated_at'       => date('Y-m-d H:i:s'),
                    ];
                    $count++;
                }
            }
            if (!empty($inserts)) {
                $this->db->table('erapor_tp_settings')->insertBatch($inserts);
            }
        }

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => "Berhasil menyimpan {$count} TP Acuan untuk Tingkat Kelas {$classLevel}.",
            'count'   => $count,
        ]);
    }

    // =========================================================
    // GENERATE DESC — Otomatisasi deskripsi capaian berbasis TP
    // =========================================================
    public function generateDesc()
    {
        try {
            $user   = $this->currentUser();
            $roleId = (int) ($user['role_id'] ?? 0);
            if (!in_array($roleId, [1, 2, 3])) {
                return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses ditolak.']);
            }

            $classId   = (int) $this->request->getPost('class_id');
            $subjectId = (int) $this->request->getPost('subject_id');
            $yearId    = (int) $this->request->getPost('year_id');
            $semester  = (int) $this->request->getPost('semester');

            if (!$classId || !$subjectId || !$yearId || !$semester) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Parameter tidak lengkap.']);
            }

            // Siswa aktif di kelas
            $students = $this->db->table('student_records sr')
                ->select('s.id, s.name')
                ->join('students s', 's.id = sr.student_id', 'inner')
                ->where('sr.class_id', $classId)
                ->where('sr.academic_year_id', $yearId)
                ->where('sr.status', 'aktif')
                ->get()->getResultArray();

            // 1. Cek pilihan student_tp dari POST atau dari database
            $postStudentTps = $this->request->getPost('student_tp');
            $studentTpsMap  = [];

            if (is_array($postStudentTps)) {
                $studentTpsMap = $postStudentTps;
            } else {
                $dbStudentTps = $this->db->table('erapor_student_tp')
                    ->where('academic_year_id', $yearId)
                    ->where('class_id', $classId)
                    ->where('subject_id', $subjectId)
                    ->where('semester', $semester)
                    ->get()->getResultArray();

                foreach ($dbStudentTps as $str) {
                    $studentTpsMap[$str['student_id']][$str['tp_id']] = $str['type'];
                }
            }

            // 2. Preload seluruh data TP untuk mapel ini
            $allTpsList = $this->db->table('tujuan_pembelajaran')
                ->where('subject_id', $subjectId)
                ->get()->getResultArray();
            $tpDescMap = [];
            foreach ($allTpsList as $t) {
                $tpDescMap[(int)$t['id']] = $t['deskripsi'] ?? '';
            }

            // 🤖 SMART AI MASTER TP POLISH (Hanya 1x panggil API untuk 4-6 TP acuan, sangat hemat token!)
            $useAi = (bool)$this->request->getPost('use_ai');
            $aiMessage = '';

            // Identifikasi TP yang aktif dipakai di kelas ini
            $activeTpIds = [];
            foreach ($studentTpsMap as $stuTps) {
                if (is_array($stuTps)) {
                    foreach (array_keys($stuTps) as $tid) {
                        $activeTpIds[(int)$tid] = true;
                    }
                }
            }
            if (empty($activeTpIds)) {
                $classSettings = $this->db->table('erapor_class_tp_settings')
                    ->where('academic_year_id', $yearId)
                    ->where('class_id', $classId)
                    ->where('subject_id', $subjectId)
                    ->where('semester', $semester)
                    ->get()->getRowArray();
                if (!empty($classSettings['tp_ids'])) {
                    foreach (explode(',', $classSettings['tp_ids']) as $tid) {
                        $activeTpIds[(int)trim($tid)] = true;
                    }
                }
            }
            $targetTpIds = array_keys($activeTpIds);

            if ($useAi && !empty($targetTpIds)) {
                $aiConfig = $this->getAiConfig();
                if (!empty($aiConfig['api_key'])) {
                    $tpToPolish = [];
                    foreach ($targetTpIds as $tid) {
                        if (!empty($tpDescMap[$tid])) {
                            $tpToPolish[(string)$tid] = $tpDescMap[$tid];
                        }
                    }

                    if (!empty($tpToPolish)) {
                        $jsonInput = json_encode($tpToPolish, JSON_UNESCAPED_UNICODE);
                        $prompt = "Kamu adalah pakar bahasa Indonesia dan kurikulum e-Rapor Kurikulum Merdeka.
Berikut adalah daftar Tujuan Pembelajaran (TP) yang mungkin mengandung typo, salah ketik, atau kata pembuka mubazir.
Tugas:
1. Perbaiki typo, salah ketik, dan ejaan sesuai PUEBI/EYD.
2. Buang kata mubazir di awal seperti 'siswa dapat', 'peserta didik mampu', 'mampu', 'dapat'.
3. Jadikan frasa kompetensi baku yang mengalir alami, diawali kata kerja aktif huruf kecil (contoh: 'memahami konsep...', 'menganalisis struktur...', 'menghitung volume...').
4. Susun frasa secara ringkas dan padat tanpa menghilangkan kompetensi inti, agar gabungan deskripsi rapor tidak terlalu panjang (diupayakan maksimal 300 karakter per deskripsi siswa).
5. Jangan tambahkan tanda titik di akhir frasa.

Data input (JSON ID => Teks):
{$jsonInput}

KEMBALIKAN HANYA JSON VALID TANPA MARKDOWN DAN TANPA TEKS LAIN DENGAN FORMAT:
{\"ID\": \"frasa hasil perbaikan\"}";

                        if (session_status() === PHP_SESSION_ACTIVE) {
                            session_write_close();
                        }
                        $aiResponse = $this->callAiPrompt($prompt, $aiConfig['api_key'], $aiConfig['provider']);
                        if (!empty($aiResponse)) {
                            if (preg_match('/\{[\s\S]*\}/', $aiResponse, $mJson)) {
                                $parsed = json_decode($mJson[0], true);
                                if (is_array($parsed)) {
                                    $pCount = 0;
                                    foreach ($parsed as $tid => $cleanedText) {
                                        $tid = (int)$tid;
                                        if (isset($tpDescMap[$tid]) && !empty($cleanedText)) {
                                            $tpDescMap[$tid] = trim((string)$cleanedText);
                                            $pCount++;
                                        }
                                    }
                                    if ($pCount > 0) {
                                        $aiMessage = " (Disempurnakan dengan AI {$aiConfig['provider']}: {$pCount} TP acuan dibersihkan dari typo & diselaraskan EYD)";
                                    }
                                }
                            }
                        }
                    }
                } else {
                    $aiMessage = " (Catatan: API Key AI belum diatur, menggunakan pembersihan cerdas lokal)";
                }
            }

            $cleanTpText = function($raw) {
                $clean = trim((string) $raw);
                $clean = preg_replace('/^(peserta didik|siswa|anak|murid)\s+(dapat|mampu|bisa)\s+/iu', '', $clean);
                $clean = preg_replace('/^(mampu|siswa dapat|peserta didik dapat|dapat|bisa)\s+/iu', '', $clean);
                $clean = preg_replace('/\s+/', ' ', $clean);
                $clean = rtrim($clean, " .\t\n\r\0\x0B");
                return lcfirst($clean);
            };

            $descs = [];
            $semesterLabel = $semester == 1 ? 'ganjil' : 'genap';

            foreach ($students as $stu) {
                $sid = (int) $stu['id'];
                $stuSelections = $studentTpsMap[$sid] ?? [];

                $maksList = [];
                $minList  = [];

                if (!empty($stuSelections) && is_array($stuSelections)) {
                    foreach ($stuSelections as $tpId => $type) {
                        $tpId = (int) $tpId;
                        $tpDesc = $tpDescMap[$tpId] ?? '';
                        if ($tpDesc === '') continue;

                        if ($type === 'maksimal') {
                            $maksList[] = $cleanTpText($tpDesc);
                        } elseif ($type === 'minimal') {
                            $minList[] = $cleanTpText($tpDesc);
                        }
                    }
                }

                // Jika ada pilihan TP Maksimal atau Minimal untuk siswa ini
                if (!empty($maksList) || !empty($minList)) {
                    $parts = [];
                    if (!empty($maksList)) {
                        $parts[] = "Menunjukkan penguasaan yang sangat baik dalam " . implode(' dan ', $maksList) . ".";
                    }
                    if (!empty($minList)) {
                        $parts[] = "Perlu bimbingan dan peningkatan dalam " . implode(' serta ', $minList) . ".";
                    }
                    $descs[$sid] = implode(' ', $parts);
                    continue;
                }

                // Fallback jika belum memilih TP: gunakan skor formatif/materi atau nilai akhir
                $materiScores = $this->db->table('material_scores ms')
                    ->select('ms.score, atp.lingkup_materi AS materi, atp.alur_tujuan AS tujuan_pembelajaran')
                    ->join('alur_tujuan_pembelajaran atp', 'atp.id = ms.material_id', 'left')
                    ->where('ms.student_id', $sid)
                    ->where('atp.subject_id', $subjectId)
                    ->where('ms.score IS NOT NULL')
                    ->orderBy('ms.score', 'DESC')
                    ->get()->getResultArray();

                $existing = $this->db->table('grades')
                    ->where('student_id', $sid)
                    ->where('subject_id', $subjectId)
                    ->where('year_id', $yearId)
                    ->where('semester', $semesterLabel)
                    ->get()->getRowArray();
                $nilaiAkhir = $existing['erapor_score'] ?? null;

                if (!empty($materiScores)) {
                    $highest = $materiScores[0];
                    $lowest  = end($materiScores);

                    $topText = !empty($highest['materi']) ? trim($highest['materi']) : (!empty($highest['tujuan_pembelajaran']) ? trim($highest['tujuan_pembelajaran']) : 'materi pokok');
                    $lowText = !empty($lowest['materi']) ? trim($lowest['materi']) : (!empty($lowest['tujuan_pembelajaran']) ? trim($lowest['tujuan_pembelajaran']) : '');

                    $topText = rtrim($topText, " .\t\n\r\0\x0B");
                    $lowText = rtrim($lowText, " .\t\n\r\0\x0B");

                    $kalimat = "Menunjukkan penguasaan yang sangat baik dalam memahami " . lcfirst($topText) . ".";

                    if ($lowest && (float)$lowest['score'] < 75 && strcasecmp($topText, $lowText) !== 0) {
                        $kalimat .= " Perlu bimbingan dan peningkatan dalam " . lcfirst($lowText) . ".";
                    } elseif ($lowest && ((float)$highest['score'] - (float)$lowest['score'] >= 15) && strcasecmp($topText, $lowText) !== 0) {
                        $kalimat .= " Perlu penguatan lebih lanjut dalam " . lcfirst($lowText) . ".";
                    }

                    $descs[$sid] = $kalimat;
                } else {
                    if ($nilaiAkhir !== null) {
                        if ((float)$nilaiAkhir >= 85) {
                            $descs[$sid] = "Menunjukkan penguasaan yang sangat baik dalam mencapai seluruh tujuan pembelajaran yang ditetapkan.";
                        } elseif ((float)$nilaiAkhir >= 75) {
                            $descs[$sid] = "Menunjukkan penguasaan yang baik dalam mencapai tujuan pembelajaran, pertahankan dan tingkatkan prestasi.";
                        } else {
                            $descs[$sid] = "Cukup menguasai materi pembelajaran, perlu pendampingan dan latihan lebih giat untuk optimalisasi capaian kompetensi.";
                        }
                    } else {
                        $descs[$sid] = "Menunjukkan capaian pembelajaran yang baik pada semester ini.";
                    }
                }
            }

            $maxChars = 300;
            $overLimitStudents = [];
            foreach ($students as $stu) {
                $sid = (int) $stu['id'];
                $len = mb_strlen((string) ($descs[$sid] ?? ''), 'UTF-8');
                if ($len > $maxChars) {
                    $overLimitStudents[] = [
                        'id'    => $sid,
                        'name'  => $stu['name'],
                        'chars' => $len,
                    ];
                }
            }

            return $this->response->setJSON([
                'status'              => 'success',
                'descriptions'        => $descs,
                'ai_message'          => $aiMessage,
                'used_ai'             => !empty($aiMessage) && strpos($aiMessage, 'Disempurnakan') !== false,
                'max_chars'           => $maxChars,
                'over_limit_count'    => count($overLimitStudents),
                'over_limit_students' => $overLimitStudents,
            ]);
        } catch (\Throwable $e) {
            log_message('error', '[Erapor::generateDesc] ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'message' => 'Gagal memproses deskripsi otomatis: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * ✨ POLISH STUDENT DESC (On-Demand per siswa dengan AI)
     */
    public function polishStudentDesc()
    {
        try {
            $user = $this->currentUser();
            $roleId = (int) ($user['role_id'] ?? 0);
            if (!in_array($roleId, [1, 2, 3])) {
                return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses ditolak.']);
            }

            $desc = trim((string) $this->request->getPost('description'));
            if ($desc === '') {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Teks deskripsi kosong.']);
            }

            $aiConfig = $this->getAiConfig();
            if (empty($aiConfig['api_key'])) {
                return $this->response->setJSON([
                    'status'  => 'error',
                    'message' => 'API Key AI (' . ucfirst($aiConfig['provider']) . ') belum diatur di akun Anda. Silakan atur di menu Administrasi Guru.'
                ]);
            }

            $prompt = "Kamu adalah pakar bahasa Indonesia dan kurikulum e-Rapor Kurikulum Merdeka.
Berikut adalah kalimat deskripsi capaian rapor siswa yang perlu disempurnakan:
\"{$desc}\"

Tugas:
1. Perbaiki typo, ejaan, tanda baca ganda, dan susunan kalimat agar baku sesuai PUEBI / EYD.
2. Buat alur kalimat mengalir alami, padat, lugas, dan bernilai pedagogis positif.
3. Tetap pertahankan format Kurikulum Merdeka (Menunjukkan penguasaan yang sangat baik dalam... / Perlu bimbingan dan peningkatan dalam...) dan substansi capaian kompetensinya.
4. Ringkas redaksi agar tidak bertele-tele dan diupayakan maksimal 300 karakter bila memungkinkan tanpa menghilangkan kompetensi inti.

KEMBALIKAN HANYA kalimat hasil perbaikan tanpa tanda petik, tanpa pengantar, dan tanpa penutup:";

            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
            $polished = $this->callAiPrompt($prompt, $aiConfig['api_key'], $aiConfig['provider']);
            if (!$polished) {
                return $this->response->setJSON([
                    'status'  => 'error',
                    'message' => 'Gagal memanggil AI (' . ucfirst($aiConfig['provider']) . '). Periksa koneksi internet atau kuota API Anda.'
                ]);
            }

            $polished = trim($polished, " \"'\n\r");
            $maxChars = 300;
            $charCount = mb_strlen($polished, 'UTF-8');

            return $this->response->setJSON([
                'status'        => 'success',
                'polished'      => $polished,
                'char_count'    => $charCount,
                'max_chars'     => $maxChars,
                'is_over_limit' => $charCount > $maxChars,
                'message'       => 'Deskripsi berhasil disempurnakan dengan AI (' . ucfirst($aiConfig['provider']) . ').'
            ]);
        } catch (\Throwable $e) {
            log_message('error', '[Erapor::polishStudentDesc] ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Ambil konfigurasi AI pengguna / guru yang sedang login
     */
    private function getAiConfig(): array
    {
        $user = session()->get('user') ?? $this->currentUser();
        $apiKey = '';
        $aiProvider = 'gemini';

        if ($user) {
            if ($user['role_id'] == 3 && !empty($user['related_id'])) {
                $teacher = $this->db->table('teachers')->where('id', $user['related_id'])->get()->getRowArray();
                $apiKey = $teacher['gemini_api_key'] ?? '';
                $aiProvider = $teacher['ai_provider'] ?? 'gemini';
            } else {
                $userData = $this->db->table('users')->where('id', $user['id'])->get()->getRowArray();
                $apiKey = $userData['gemini_api_key'] ?? '';
                $aiProvider = $userData['ai_provider'] ?? 'gemini';
            }
        }

        $apiKey = $apiKey ?: (getenv('GEMINI_API_KEY') ?: ($_ENV['GEMINI_API_KEY'] ?? ''));

        return [
            'api_key'  => trim((string) $apiKey),
            'provider' => strtolower(trim((string) $aiProvider)) ?: 'gemini',
        ];
    }

    /**
     * Panggil AI (Gemini / Groq) dengan prompt sederhana & hemat token
     */
    private function callAiPrompt(string $prompt, string $apiKey, string $aiProvider = 'gemini'): ?string
    {
        if (empty($apiKey)) return null;

        if ($aiProvider === 'groq') {
            $url = 'https://api.groq.com/openai/v1/chat/completions';
            $headers = [
                'Authorization: Bearer ' . $apiKey,
                'Content-Type: application/json'
            ];
            $groqModels = [
                'openai/gpt-oss-120b',
                'qwen/qwen3.8-27b',
                'openai/gpt-oss-20b'
            ];

            foreach ($groqModels as $model) {
                $payload = json_encode([
                    "model"       => $model,
                    "messages"    => [["role" => "user", "content" => $prompt]],
                    "temperature" => 0.3,
                    "max_tokens"  => 2048,
                ]);

                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_TIMEOUT, 30);
                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($httpCode === 200) {
                    $resData = json_decode($response, true);
                    $content = $resData['choices'][0]['message']['content'] ?? '';
                    $content = preg_replace('/<think>[\s\S]*?<\/think>/i', '', $content);
                    return trim($content);
                }
            }
        } else {
            // Gemini (Google AI Studio)
            $geminiModels = ['gemini-2.0-flash', 'gemini-1.5-flash'];
            $headers = ['Content-Type: application/json'];
            $payload = json_encode([
                "contents" => [
                    ["parts" => [["text" => $prompt]]]
                ],
                "generationConfig" => [
                    "maxOutputTokens" => 2048,
                    "temperature"     => 0.3
                ]
            ]);

            foreach ($geminiModels as $gModel) {
                $url = "https://generativelanguage.googleapis.com/v1beta/models/{$gModel}:generateContent?key=" . $apiKey;
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_TIMEOUT, 30);
                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($httpCode === 200) {
                    $resData = json_decode($response, true);
                    $content = $resData['candidates'][0]['content']['parts'][0]['text'] ?? '';
                    $content = preg_replace('/<think>[\s\S]*?<\/think>/i', '', $content);
                    return trim($content);
                }
            }
        }

        return null;
    }

    // =========================================================
    // WIZARD IMPORT LEGER — LANGKAH 0: Form Upload File
    // =========================================================
    public function importForm()
    {
        $user   = $this->currentUser();
        $roleId = (int) ($user['role_id'] ?? 0);

        if ($roleId == 2) {
            return redirect()->to('admin/erapor')->with('error', 'Kepala Sekolah tidak memiliki akses untuk import nilai.');
        }

        $activeYear = $this->yearModel->getActiveYear();
        $years      = $this->db->table('academic_years')->orderBy('year', 'DESC')->get()->getResultArray();
        $yearId     = $this->request->getGet('year_id') ?? ($activeYear['id'] ?? null);
        $semester   = $this->request->getGet('semester') ?? 'ganjil';

        $teachers = $this->db->table('teachers')
            ->select('id, name, nip')
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();

        $defaultSig = $this->_buildLegerSignatureData([]);

        return view('admin/erapor/import_form', [
            'title'                => 'Import Leger Nilai Erapor',
            'years'                => $years,
            'yearId'               => $yearId,
            'semester'             => $semester,
            'teachers'             => $teachers,
            'defaultPrincipalName' => $defaultSig['principal']['name'] ?? '',
            'defaultPrincipalNip'  => $defaultSig['principal']['nip'] ?? '',
        ]);
    }

    // =========================================================
    // WIZARD IMPORT LEGER — LANGKAH 0 → 1: Parsing File & Mapping
    // =========================================================
    public function importParse()
    {
        $user   = $this->currentUser();
        $roleId = (int) ($user['role_id'] ?? 0);

        if ($roleId == 2) {
            return redirect()->to('admin/erapor')->with('error', 'Akses ditolak.');
        }

        $file = $this->request->getFile('file_leger');
        if (!$file || !$file->isValid()) {
            return redirect()->back()->with('error', 'File upload tidak valid atau kosong.');
        }

        $ext = strtolower($file->getClientExtension());
        if (!in_array($ext, ['xlsx', 'xls'])) {
            return redirect()->back()->with('error', 'Format file harus .xlsx atau .xls.');
        }

        if ($file->getSize() > 10 * 1024 * 1024) {
            return redirect()->back()->with('error', 'Ukuran file melebihi batas 10 MB.');
        }

        $activeYear    = $this->yearModel->getActiveYear();
        $yearId        = (int) $this->request->getPost('year_id');
        if ($yearId <= 0) {
            $yearId = (int) ($activeYear['id'] ?? 0);
        }
        $semester      = $this->request->getPost('semester');
        $importAbsence = (bool) $this->request->getPost('import_absence');

        // Metadata penanda tangan historis (opsional dari form)
        $waliTeacherId = (int) $this->request->getPost('wali_teacher_id');
        $waliManual    = (bool) $this->request->getPost('wali_manual');
        $waliName      = trim((string) $this->request->getPost('wali_name'));
        $waliNip       = trim((string) $this->request->getPost('wali_nip'));
        if (!$waliManual && $waliTeacherId > 0) {
            $tRow = $this->db->table('teachers')->select('name, nip')->where('id', $waliTeacherId)->get()->getRowArray();
            if ($tRow) {
                $waliName = $tRow['name'] ?? $waliName;
                $waliNip  = $tRow['nip'] ?? $waliNip;
            }
        } elseif ($waliManual) {
            $waliTeacherId = 0;
        }
        $principalName = trim((string) $this->request->getPost('principal_name'));
        $principalNip  = trim((string) $this->request->getPost('principal_nip'));

        try {
            $spreadsheet = IOFactory::load($file->getTempName());
        } catch (\Throwable $e) {
            log_message('error', '[Erapor::importParse] Load excel error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal membaca file Excel. Pastikan file tidak terproteksi/corrupt.');
        }

        $sheet = $spreadsheet->getSheet(0);
        $rows  = $sheet->toArray(null, true, true, false);

        if (empty($rows) || count($rows) < 5) {
            return redirect()->back()->with('error', 'Format file leger tidak sesuai atau baris terlalu sedikit.');
        }

        // Metadata detection
        $detectedClass = '';
        if (isset($rows[2][2]) && !empty(trim((string)$rows[2][2]))) {
            $detectedClass = trim((string)$rows[2][2]);
        } elseif (isset($rows[2][1]) && !empty(trim((string)$rows[2][1]))) {
            $detectedClass = trim((string)$rows[2][1]);
        }

        $classId = null;
        if (!empty($detectedClass)) {
            $cleanClassName = trim(str_replace([':', 'Kelas', 'kelas'], '', $detectedClass));
            $cleanClassName = preg_replace('/\s+/', ' ', $cleanClassName);

            $cls = $this->db->table('classes')
                ->where('name', $cleanClassName)
                ->orWhere('name', 'Kelas ' . $cleanClassName)
                ->orWhere('name', $detectedClass)
                ->get()->getRowArray();

            if (!$cls) {
                $cls = $this->db->table('classes')
                    ->like('name', $cleanClassName)
                    ->get()->getRowArray();
            }

            if ($cls) {
                $classId = (int) $cls['id'];
            }
        }

        if (!$classId) {
            $cls = $this->db->table('classes')->where('is_active', 1)->get()->getRowArray();
            if ($cls) {
                $classId = (int) $cls['id'];
            }
        }

        // Attendance columns detection (Row 6)
        $sakitColIdx = null;
        if (isset($rows[6])) {
            foreach ($rows[6] as $cIdx => $cellVal) {
                $cellValStr = strtolower(trim((string) $cellVal));
                if (str_contains($cellValStr, 'sakit') || $cellValStr === 's') {
                    $sakitColIdx = $cIdx;
                    break;
                }
            }
        }

        $canImportAbsence = ($sakitColIdx !== null);
        $izinColIdx       = $sakitColIdx !== null ? $sakitColIdx + 1 : null;
        $alpaColIdx       = $sakitColIdx !== null ? $sakitColIdx + 2 : null;

        // Subject headers detection (Row 4)
        $subjectHeaders = [];
        if (isset($rows[4])) {
            foreach ($rows[4] as $cIdx => $cellVal) {
                if ($cIdx < 4) continue; // Skip No, Name, NISN, NIS
                if ($canImportAbsence && $cIdx >= $sakitColIdx) break;

                $headerName = trim((string) $cellVal);
                if (!empty($headerName)) {
                    $subjectHeaders[$cIdx] = $headerName;
                }
            }
        }

        if (empty($subjectHeaders)) {
            return redirect()->back()->with('error', 'Tidak dapat menemukan kolom mata pelajaran pada file leger.');
        }

        // Ekstrakurikuler columns detection (Row 4 setelah kolom Alpa)
        $ekskulHeaders = [];
        if ($canImportAbsence && isset($rows[4])) {
            $startEkskulCol = $alpaColIdx + 1;
            foreach ($rows[4] as $cIdx => $cellVal) {
                if ($cIdx < $startEkskulCol) continue;
                $hEkskul = trim((string) $cellVal);
                if (!empty($hEkskul)) {
                    $ekskulHeaders[$cIdx] = $hEkskul;
                }
            }
        }

        // Fetch DB subjects
        $subjects = $this->db->table('subjects')->orderBy('name', 'ASC')->get()->getResultArray();

        // Auto-suggest mapping
        $suggestedMapping = [];
        foreach ($subjectHeaders as $cIdx => $hName) {
            $suggestedMapping[$cIdx] = $this->suggestSubjectId($hName, $subjects);
        }

        // Fetch DB students in detected class for this academic year (sertakan status historis)
        $dbStudents = [];
        if ($classId) {
            $dbStudents = $this->db->table('student_records sr')
                ->select('s.id, s.name, s.nisn, s.nis')
                ->join('students s', 's.id = sr.student_id')
                ->where('sr.class_id', $classId)
                ->where('sr.academic_year_id', $yearId)
                ->orderBy('s.name', 'ASC')
                ->get()->getResultArray();

            if (empty($dbStudents)) {
                $dbStudents = $this->db->table('students')
                    ->select('id, name, nisn, nis')
                    ->where('class_id', $classId)
                    ->get()->getResultArray();
            }
        }

        // Fetch all students as fallback pool
        $allDbStudents = $this->db->table('students')
            ->select('id, name, nisn, nis')
            ->get()->getResultArray();

        // Parse student rows starting from row index 7
        $parsedStudents = [];
        for ($r = 7; $r < count($rows); $r++) {
            $row = $rows[$r];
            $noCell = isset($row[0]) ? trim((string)$row[0]) : '';

            // Skip footer / legend rows (rows where No is not numeric)
            if (!is_numeric($noCell)) {
                continue;
            }

            $fileName = isset($row[1]) ? trim((string)$row[1]) : ''; // Col B: NAMA SISWA
            $fileNisn = isset($row[2]) ? trim((string)$row[2]) : ''; // Col C: NISN
            $fileNis  = isset($row[3]) ? trim((string)$row[3]) : ''; // Col D: NIS

            if (str_contains($fileNisn, 'E+')) {
                $fileNisn = number_format((float)$fileNisn, 0, '', '');
            }
            if (str_contains($fileNis, 'E+')) {
                $fileNis = number_format((float)$fileNis, 0, '', '');
            }

            if (empty($fileName) && empty($fileNisn) && empty($fileNis)) {
                continue;
            }

            $dbStudentId   = null;
            $dbStudentName = '';
            $matchStatus   = 'not_found';

            $cleanFileNisn = ltrim($fileNisn, '0');
            $cleanFileNis  = ltrim($fileNis, '0');
            $cleanFileName = strtolower(preg_replace('/\s+/', ' ', trim($fileName)));

            $findMatch = function (array $pool) use ($cleanFileNisn, $cleanFileNis, $cleanFileName, &$dbStudentId, &$dbStudentName, &$matchStatus) {
                foreach ($pool as $dbSt) {
                    $dbNisn = ltrim(trim((string)($dbSt['nisn'] ?? '')), '0');
                    $dbNis  = ltrim(trim((string)($dbSt['nis'] ?? '')), '0');
                    $dbName = strtolower(preg_replace('/\s+/', ' ', trim((string)($dbSt['name'] ?? ''))));

                    // Pass 1: NISN match
                    if (!empty($cleanFileNisn) && !empty($dbNisn) && $cleanFileNisn === $dbNisn) {
                        $dbStudentId   = (int) $dbSt['id'];
                        $dbStudentName = $dbSt['name'];
                        $matchStatus   = 'nisn_match';
                        return true;
                    }
                    // Pass 2: NIS match
                    if (!empty($cleanFileNis) && !empty($dbNis) && $cleanFileNis === $dbNis) {
                        $dbStudentId   = (int) $dbSt['id'];
                        $dbStudentName = $dbSt['name'];
                        $matchStatus   = 'nis_match';
                        return true;
                    }
                    // Pass 3: Exact Name match
                    if (!empty($cleanFileName) && !empty($dbName) && $cleanFileName === $dbName) {
                        $dbStudentId   = (int) $dbSt['id'];
                        $dbStudentName = $dbSt['name'];
                        $matchStatus   = 'name_match';
                        return true;
                    }
                }
                return false;
            };

            // 1st search in class pool
            $matched = $findMatch($dbStudents);

            // 2nd search in all students pool if not found in class pool
            if (!$matched && !empty($allDbStudents)) {
                $findMatch($allDbStudents);
            }

            $scores = [];
            foreach ($subjectHeaders as $cIdx => $hName) {
                $rawScore = $row[$cIdx] ?? null;
                if ($rawScore !== null && $rawScore !== '') {
                    $scores[$cIdx] = trim((string)$rawScore);
                } else {
                    $scores[$cIdx] = null;
                }
            }

            $sick = ($canImportAbsence && isset($row[$sakitColIdx])) ? (int) $row[$sakitColIdx] : 0;
            $permitted = ($canImportAbsence && isset($row[$izinColIdx])) ? (int) $row[$izinColIdx] : 0;
            $absent = ($canImportAbsence && isset($row[$alpaColIdx])) ? (int) $row[$alpaColIdx] : 0;

            $ekskulValues = [];
            foreach ($ekskulHeaders as $cIdx => $eName) {
                $rawEkskul = isset($row[$cIdx]) ? trim((string)$row[$cIdx]) : '';
                if ($rawEkskul !== '' && $rawEkskul !== '-') {
                    $ekskulValues[$cIdx] = $rawEkskul;
                }
            }

            $parsedStudents[] = [
                'file_nis'        => $fileNis,
                'nis'             => $fileNis,
                'nisn'            => $fileNisn,
                'file_name'       => $fileName,
                'match_status'    => $matchStatus,
                'db_student_id'   => $dbStudentId,
                'db_student_name' => $dbStudentName,
                'scores'          => $scores,
                'ekskul'          => $ekskulValues,
                'sick'            => max(0, $sick),
                'permitted'       => max(0, $permitted),
                'absent'          => max(0, $absent),
            ];
        }

        $yearRow = $this->db->table('academic_years')->where('id', $yearId)->get()->getRowArray();
        $selectedYearText = $yearRow['year'] ?? '';
        $allClasses = $this->db->table('classes')->orderBy('level', 'ASC')->orderBy('name', 'ASC')->get()->getResultArray();

        return view('admin/erapor/import_mapping', [
            'title'             => 'Mapping Mata Pelajaran — Import Leger',
            'subjectHeaders'    => $subjectHeaders,
            'ekskulHeaders'     => $ekskulHeaders,
            'ekskulHeadersJson' => json_encode($ekskulHeaders),
            'suggestedMapping'  => $suggestedMapping,
            'subjects'          => $subjects,
            'allClasses'        => $allClasses,
            'detectedClass'     => $detectedClass,
            'selectedYearText'  => $selectedYearText,
            'parsedStudents'    => $parsedStudents,
            'studentsJson'      => json_encode($parsedStudents),
            'canImportAbsence'  => $canImportAbsence,
            'yearId'            => $yearId,
            'semester'          => $semester,
            'classId'           => $classId,
            'importAbsence'     => $importAbsence,
            'waliTeacherId'     => $waliTeacherId,
            'waliName'          => $waliName,
            'waliNip'           => $waliNip,
            'principalName'     => $principalName,
            'principalNip'      => $principalNip,
        ]);
    }

    // Helper: Smart auto-suggest subject ID based on header text
    private function suggestSubjectId(string $headerName, array $subjects): int
    {
        $hClean = strtoupper(trim($headerName));
        $hClean = preg_replace('/[^A-Z0-9\s]/', '', $hClean);

        $aliases = [
            'MTK'   => ['MATEMATIKA'],
            'MAT'   => ['MATEMATIKA'],
            'PAI'   => ['PENDIDIKAN AGAMA ISLAM', 'AGAMA ISLAM', 'PAIBP'],
            'AGAMA' => ['PENDIDIKAN AGAMA'],
            'PKN'   => ['PENDIDIKAN PANCASILA', 'PPKN', 'PANCASILA'],
            'PPKN'  => ['PENDIDIKAN PANCASILA', 'PANCASILA'],
            'BIN'   => ['BAHASA INDONESIA'],
            'BIND'  => ['BAHASA INDONESIA'],
            'BIG'   => ['BAHASA INGGRIS'],
            'BING'  => ['BAHASA INGGRIS'],
            'IPA'   => ['ILMU PENGETAHUAN ALAM', 'IPAS'],
            'IPAS'  => ['ILMU PENGETAHUAN ALAM DAN SOSIAL', 'IPA'],
            'IPS'   => ['ILMU PENGETAHUAN SOSIAL'],
            'PJOK'  => ['PENDIDIKAN JASMANI', 'PENJAS'],
            'SBD'   => ['SENI BUDAYA', 'SBDP', 'SENI'],
            'SBDP'  => ['SENI BUDAYA DAN PRAKARYA', 'SENI BUDAYA'],
            'TIK'   => ['INFORMATIKA'],
        ];

        foreach ($subjects as $s) {
            $sName = strtoupper(trim($s['name']));
            $sCode = strtoupper(trim($s['code'] ?? ''));
            if ($hClean === $sName || ($sCode !== '' && $hClean === $sCode)) {
                return (int) $s['id'];
            }
        }

        if (isset($aliases[$hClean])) {
            foreach ($aliases[$hClean] as $targetName) {
                foreach ($subjects as $s) {
                    $sName = strtoupper(trim($s['name']));
                    if (str_contains($sName, $targetName)) {
                        return (int) $s['id'];
                    }
                }
            }
        }

        foreach ($subjects as $s) {
            $sName = strtoupper(trim($s['name']));
            if (str_contains($sName, $hClean) || str_contains($hClean, $sName)) {
                return (int) $s['id'];
            }
        }

        return 0;
    }

    // =========================================================
    // WIZARD IMPORT LEGER — LANGKAH 1 → 2: Preview & Anti-Tamper Check
    // =========================================================
    public function importPreview()
    {
        $user   = $this->currentUser();
        $roleId = (int) ($user['role_id'] ?? 0);

        if ($roleId == 2) {
            return redirect()->to('admin/erapor')->with('error', 'Akses ditolak.');
        }

        $studentsJson      = $this->request->getPost('students_json');
        $mapping           = (array) $this->request->getPost('mapping');
        $yearId            = (int) $this->request->getPost('year_id');
        $semester          = $this->request->getPost('semester');
        $classId           = (int) $this->request->getPost('class_id');
        $importAbsence     = (bool) $this->request->getPost('import_absence');
        $overwriteScores   = (bool) $this->request->getPost('overwrite_scores');
        $overwriteAbsence  = (bool) $this->request->getPost('overwrite_absence');
        $ekskulHeadersJson = (string) $this->request->getPost('ekskul_headers_json');
        $ekskulHeaders     = json_decode($ekskulHeadersJson, true) ?: [];
        $waliTeacherId     = (int) $this->request->getPost('wali_teacher_id');
        $waliName          = trim((string) $this->request->getPost('wali_name'));
        $waliNip           = trim((string) $this->request->getPost('wali_nip'));
        $principalName     = trim((string) $this->request->getPost('principal_name'));
        $principalNip      = trim((string) $this->request->getPost('principal_nip'));

        if (empty($studentsJson) || empty($mapping) || !$yearId) {
            return redirect()->to('admin/erapor/import')->with('error', 'Data form import tidak lengkap.');
        }

        $parsedStudents = json_decode($studentsJson, true) ?: [];
        $activeMapping  = array_filter($mapping, fn($val) => (int)$val > 0);

        if (empty($activeMapping)) {
            return redirect()->back()->with('error', 'Pilih minimal 1 kolom mata pelajaran untuk diimport.');
        }

        $subjectRows = $this->db->table('subjects')->whereIn('id', array_values($activeMapping))->get()->getResultArray();
        $validSubjectIds = array_column($subjectRows, 'id');
        $subjectNames = [];
        foreach ($subjectRows as $sr) {
            $subjectNames[$sr['id']] = $sr['name'];
        }

        $isWaliKelas = true;
        $skippedSubjectNamesTeacher = [];
        if ($roleId == 3) {
            $teacherId = $this->getTeacherId();
            $cls = $this->db->table('classes')->where('id', $classId)->where('teacher_id', $teacherId)->get()->getRowArray();
            $isWaliKelas = ($cls !== null);

            $assignments = $this->db->table('teaching_assignments')
                ->select('subject_id')
                ->where('teacher_id', $teacherId)
                ->where('class_id', $classId)
                ->groupStart()
                    ->where('academic_year_id', $yearId)
                    ->orWhere('year_id', $yearId)
                ->groupEnd()
                ->get()->getResultArray();
            $assignedSubjectIds = array_column($assignments, 'subject_id');

            foreach ($activeMapping as $cIdx => $subId) {
                if (!in_array($subId, $assignedSubjectIds)) {
                    $skippedSubjectNamesTeacher[] = $subjectNames[$subId] ?? "ID: {$subId}";
                }
            }
        }

        $studentIds = array_filter(array_column($parsedStudents, 'db_student_id'));
        $existingScores = [];
        if (!empty($studentIds) && !empty($validSubjectIds)) {
            $semesterLabel = ($semester == '1' || $semester == 'ganjil') ? 'ganjil' : 'genap';
            $scoreRows = $this->db->table('grades')
                ->select('student_id, subject_id, erapor_score')
                ->whereIn('student_id', $studentIds)
                ->whereIn('subject_id', $validSubjectIds)
                ->where('year_id', $yearId)
                ->where('semester', $semesterLabel)
                ->where('erapor_score IS NOT NULL')
                ->get()->getResultArray();
            foreach ($scoreRows as $sr) {
                $existingScores[$sr['student_id']][$sr['subject_id']] = true;
            }
        }

        $matchedCount  = 0;
        $notFoundCount = 0;
        foreach ($parsedStudents as $st) {
            if ($st['match_status'] === 'not_found') {
                $notFoundCount++;
            } else {
                $matchedCount++;
            }
        }

        $canImportAbsence = isset($parsedStudents[0]['sick']);

        return view('admin/erapor/import_preview', [
            'title'                      => 'Preview Import Leger Nilai',
            'parsedStudents'             => $parsedStudents,
            'studentsJson'               => $studentsJson,
            'mapping'                    => $mapping,
            'activeMapping'              => $activeMapping,
            'subjectNames'               => $subjectNames,
            'ekskulHeaders'              => $ekskulHeaders,
            'ekskulHeadersJson'          => $ekskulHeadersJson,
            'yearId'                     => $yearId,
            'semester'                   => $semester,
            'classId'                    => $classId,
            'importAbsence'              => $importAbsence,
            'overwriteScores'            => $overwriteScores,
            'overwriteAbsence'           => $overwriteAbsence,
            'existingScores'             => $existingScores,
            'isWaliKelas'                => $isWaliKelas,
            'canImportAbsence'           => $canImportAbsence,
            'matchedCount'               => $matchedCount,
            'notFoundCount'              => $notFoundCount,
            'skippedSubjectNamesTeacher' => $skippedSubjectNamesTeacher,
            'roleId'                     => $roleId,
            'waliTeacherId'              => $waliTeacherId,
            'waliName'                   => $waliName,
            'waliNip'                    => $waliNip,
            'principalName'              => $principalName,
            'principalNip'               => $principalNip,
        ]);
    }

    // =========================================================
    // WIZARD IMPORT LEGER — LANGKAH 2 → SIMPAN DB: Executing Import
    // =========================================================
    public function importConfirm()
    {
        $user   = $this->currentUser();
        $roleId = (int) ($user['role_id'] ?? 0);

        if ($roleId == 2) {
            return redirect()->to('admin/erapor')->with('error', 'Akses ditolak.');
        }

        $studentsJson      = $this->request->getPost('students_json');
        $mapping           = (array) $this->request->getPost('mapping');
        $yearId            = (int) $this->request->getPost('year_id');
        $semester          = $this->request->getPost('semester');
        $classId           = (int) $this->request->getPost('class_id');
        $importAbsence     = (bool) $this->request->getPost('import_absence');
        $overwriteScores   = (bool) $this->request->getPost('overwrite_scores');
        $overwriteAbsence  = (bool) $this->request->getPost('overwrite_absence');
        $autoCreateAlumni  = (bool) $this->request->getPost('auto_create_alumni') && ($roleId === 1);
        $importEkskul      = (bool) $this->request->getPost('import_ekskul');
        $ekskulHeaders     = json_decode((string) $this->request->getPost('ekskul_headers_json'), true) ?: [];
        $waliTeacherId     = (int) $this->request->getPost('wali_teacher_id');
        $waliName          = trim((string) $this->request->getPost('wali_name'));
        $waliNip           = trim((string) $this->request->getPost('wali_nip'));
        $principalName     = trim((string) $this->request->getPost('principal_name'));
        $principalNip      = trim((string) $this->request->getPost('principal_nip'));

        if (empty($studentsJson) || empty($mapping) || !$yearId) {
            return redirect()->to('admin/erapor/import')->with('error', 'Data konfirmasi import tidak lengkap.');
        }

        $parsedStudents = json_decode($studentsJson, true) ?: [];
        $activeMapping  = array_filter($mapping, fn($val) => (int)$val > 0);

        if (empty($activeMapping)) {
            return redirect()->to('admin/erapor/import')->with('error', 'Tidak ada kolom mata pelajaran yang dipilih.');
        }

        $semesterLabel = ($semester == '1' || $semester == 'ganjil') ? 'ganjil' : 'genap';

        $isWaliKelas = true;
        $allowedSubjectIds = null;

        if ($roleId == 3) {
            $teacherId = $this->getTeacherId();
            $cls = $this->db->table('classes')->where('id', $classId)->where('teacher_id', $teacherId)->get()->getRowArray();
            $isWaliKelas = ($cls !== null);

            $assignments = $this->db->table('teaching_assignments')
                ->select('subject_id')
                ->where('teacher_id', $teacherId)
                ->where('class_id', $classId)
                ->groupStart()
                    ->where('academic_year_id', $yearId)
                    ->orWhere('year_id', $yearId)
                ->groupEnd()
                ->get()->getResultArray();
            $allowedSubjectIds = array_column($assignments, 'subject_id');
        }

        $scoresSaved    = 0;
        $scoresSkipped  = 0;
        $absenceSaved   = 0;
        $absenceSkipped = 0;
        $ekskulSaved    = 0;
        $alumniCreated  = 0;
        $scoreErrors    = [];
        $warnings       = [];

        $activeYear    = $this->yearModel->getActiveYear();
        $isArchiveYear = ($activeYear && (int) $activeYear['id'] !== $yearId);

        // Siapkan peta ekskul_master jika ada kolom ekskul
        $ekskulIdByCol = [];
        if ($importEkskul && !empty($ekskulHeaders)) {
            $existingEkskul = $this->db->table('ekskul_master')->get()->getResultArray();
            $ekskulMap = [];
            foreach ($existingEkskul as $ek) {
                $ekskulMap[strtolower(trim($ek['name']))] = (int) $ek['id'];
            }
            foreach ($ekskulHeaders as $cIdx => $eName) {
                $cleanEName = trim((string) $eName);
                if ($cleanEName === '') continue;
                $lowerE = strtolower($cleanEName);
                if (isset($ekskulMap[$lowerE])) {
                    $ekskulIdByCol[$cIdx] = $ekskulMap[$lowerE];
                } else {
                    $kode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $cleanEName), 0, 12)) ?: 'EKS';
                    $this->db->table('ekskul_master')->insert([
                        'kode'        => $kode,
                        'name'        => $cleanEName,
                        'description' => 'Dibuat otomatis dari import leger',
                        'category'    => 'pilihan',
                        'is_active'   => 1,
                        'created_at'  => date('Y-m-d H:i:s'),
                        'updated_at'  => date('Y-m-d H:i:s'),
                    ]);
                    $newEkId = (int) $this->db->insertID();
                    if ($newEkId > 0) {
                        $ekskulMap[$lowerE] = $newEkId;
                        $ekskulIdByCol[$cIdx] = $newEkId;
                    }
                }
            }
        }

        $this->db->transStart();

        foreach ($parsedStudents as $st) {
            if ($st['match_status'] === 'not_found' || empty($st['db_student_id'])) {
                if ($autoCreateAlumni && !empty(trim((string) ($st['file_name'] ?? '')))) {
                    $this->db->table('students')->insert([
                        'name'       => trim((string) $st['file_name']),
                        'nisn'       => trim((string) ($st['nisn'] ?? '')),
                        'nis'        => trim((string) ($st['nis'] ?? '')),
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                    $studentId = (int) $this->db->insertID();
                    if ($studentId > 0) {
                        $alumniCreated++;
                    } else {
                        $warnings[] = "Siswa '{$st['file_name']}' gagal dibuat sebagai alumni — dilewati.";
                        $scoresSkipped += count($activeMapping);
                        if ($importAbsence) $absenceSkipped++;
                        continue;
                    }
                } else {
                    $warnings[] = "Siswa '{$st['file_name']}' tidak ditemukan di database — data dilewati.";
                    $scoresSkipped += count($activeMapping);
                    if ($importAbsence) $absenceSkipped++;
                    continue;
                }
            } else {
                $studentId = (int) $st['db_student_id'];
            }

            // Pastikan siswa punya student_records di tahun ajaran target
            if ($classId > 0 && $yearId > 0) {
                $hasRecord = $this->db->table('student_records')
                    ->where('student_id', $studentId)
                    ->where('academic_year_id', $yearId)
                    ->get()->getRowArray();
                if (!$hasRecord) {
                    $this->db->table('student_records')->insert([
                        'student_id'       => $studentId,
                        'class_id'         => $classId,
                        'academic_year_id' => $yearId,
                        'status'           => ($st['match_status'] === 'not_found') ? 'lulus' : ($isArchiveYear ? 'arsip' : 'aktif'),
                        'created_at'       => date('Y-m-d H:i:s'),
                        'updated_at'       => date('Y-m-d H:i:s'),
                    ]);
                }
            }

            foreach ($activeMapping as $cIdx => $subId) {
                $subId = (int) $subId;

                if ($allowedSubjectIds !== null && !in_array($subId, $allowedSubjectIds)) {
                    $scoresSkipped++;
                    continue;
                }

                $rawScore = $st['scores'][$cIdx] ?? null;
                if ($rawScore === null || $rawScore === '' || $rawScore === '-') {
                    $scoresSkipped++;
                    continue;
                }

                $scoreNum = (float) str_replace(',', '.', $rawScore);
                if ($scoreNum < 0 || $scoreNum > 100) {
                    $scoreErrors[] = "Siswa '{$st['file_name']}': nilai {$scoreNum} out of range (0-100) untuk mapel ID #{$subId}.";
                    $scoresSkipped++;
                    continue;
                }

                $existingScore = $this->db->table('grades')
                    ->where('student_id', $studentId)
                    ->where('subject_id', $subId)
                    ->where('year_id', $yearId)
                    ->where('semester', $semesterLabel)
                    ->get()->getRowArray();

                if ($existingScore) {
                    if ($overwriteScores) {
                        $this->db->table('grades')
                            ->where('id', $existingScore['id'])
                            ->update([
                                'erapor_score' => $scoreNum,
                                'report_score' => $scoreNum,
                                'updated_at'   => date('Y-m-d H:i:s'),
                            ]);
                        $scoresSaved++;
                    } else {
                        $scoresSkipped++;
                    }
                } else {
                    $this->db->table('grades')->insert([
                        'student_id'   => $studentId,
                        'subject_id'   => $subId,
                        'year_id'      => $yearId,
                        'semester'     => $semesterLabel,
                        'erapor_score' => $scoreNum,
                        'report_score' => $scoreNum,
                        'created_at'   => date('Y-m-d H:i:s'),
                        'updated_at'   => date('Y-m-d H:i:s'),
                    ]);
                    $scoresSaved++;
                }
            }

            if ($importAbsence && $isWaliKelas && isset($st['sick'])) {
                $sick      = max(0, (int) $st['sick']);
                $permitted = max(0, (int) $st['permitted']);
                $absent    = max(0, (int) $st['absent']);

                $existingRecap = $this->db->table('attendance_recaps')
                    ->where('student_id', $studentId)
                    ->where('academic_year_id', $yearId)
                    ->where('semester', $semesterLabel)
                    ->get()->getRowArray();

                if ($existingRecap) {
                    if ($overwriteAbsence) {
                        $this->db->table('attendance_recaps')
                            ->where('id', $existingRecap['id'])
                            ->update([
                                'class_id'   => $classId,
                                'sick'       => $sick,
                                'permitted'  => $permitted,
                                'absent'     => $absent,
                                'source'     => 'import_leger',
                                'updated_at' => date('Y-m-d H:i:s'),
                            ]);
                        $absenceSaved++;
                    } else {
                        $absenceSkipped++;
                    }
                } else {
                    $this->db->table('attendance_recaps')->insert([
                        'student_id'       => $studentId,
                        'class_id'         => $classId,
                        'academic_year_id' => $yearId,
                        'semester'         => $semesterLabel,
                        'sick'             => $sick,
                        'permitted'        => $permitted,
                        'absent'           => $absent,
                        'source'           => 'import_leger',
                        'created_at'       => date('Y-m-d H:i:s'),
                        'updated_at'       => date('Y-m-d H:i:s'),
                    ]);
                    $absenceSaved++;
                }
            }

            // Simpan Ekstrakurikuler ke ekskul_scores
            if ($importEkskul && !empty($ekskulIdByCol) && !empty($st['ekskul'])) {
                foreach ($st['ekskul'] as $cIdx => $rawPred) {
                    $ekId = $ekskulIdByCol[$cIdx] ?? 0;
                    if (!$ekId) continue;
                    $predUpper = strtoupper(trim((string) $rawPred));
                    $predMap = [
                        'SB'          => 'Sangat Baik',
                        'SANGAT BAIK' => 'Sangat Baik',
                        'A'           => 'Sangat Baik',
                        'B'           => 'Baik',
                        'BAIK'        => 'Baik',
                        'C'           => 'Cukup',
                        'CUKUP'       => 'Cukup',
                        'K'           => 'Kurang',
                        'KURANG'      => 'Kurang',
                    ];
                    $predicate = $predMap[$predUpper] ?? null;
                    if (!$predicate) continue;

                    $existingEkScore = $this->db->table('ekskul_scores')
                        ->where('ekskul_id', $ekId)
                        ->where('student_id', $studentId)
                        ->where('academic_year_id', $yearId)
                        ->where('semester', $semesterLabel)
                        ->get()->getRowArray();

                    if ($existingEkScore) {
                        if ($overwriteScores) {
                            $this->db->table('ekskul_scores')
                                ->where('id', $existingEkScore['id'])
                                ->update([
                                    'predicate'  => $predicate,
                                    'updated_at' => date('Y-m-d H:i:s'),
                                ]);
                            $ekskulSaved++;
                        }
                    } else {
                        $this->db->table('ekskul_scores')->insert([
                            'ekskul_id'        => $ekId,
                            'student_id'       => $studentId,
                            'academic_year_id' => $yearId,
                            'semester'         => $semesterLabel,
                            'predicate'        => $predicate,
                            'created_at'       => date('Y-m-d H:i:s'),
                            'updated_at'       => date('Y-m-d H:i:s'),
                        ]);
                        $ekskulSaved++;
                    }
                }
            }
        }

        // Simpan arsip penanda tangan leger (Wali Kelas & Kepala Sekolah tahun tersebut)
        if ($classId > 0 && $yearId > 0 && ($waliTeacherId > 0 || $waliName !== '' || $principalName !== '')) {
            $archiveModel = new LegerArchiveModel();
            $archiveModel->upsertArchive([
                'academic_year_id' => $yearId,
                'semester'         => $semesterLabel,
                'class_id'         => $classId,
                'wali_teacher_id'  => $waliTeacherId > 0 ? $waliTeacherId : null,
                'wali_name'        => $waliName !== '' ? $waliName : null,
                'wali_nip'         => $waliNip !== '' ? $waliNip : null,
                'principal_name'   => $principalName !== '' ? $principalName : null,
                'principal_nip'    => $principalNip !== '' ? $principalNip : null,
                'created_by'       => (int) ($user['id'] ?? 0) ?: null,
            ]);
        }

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return redirect()->to('admin/erapor/import')->with('error', 'Gagal menyimpan data import ke database (Database transaction error).');
        }

        log_message('info', "Import Leger Success: year=$yearId semester=$semester class=$classId scores_saved=$scoresSaved absence_saved=$absenceSaved by user={$user['id']}");

        $firstSubjectId = reset($activeMapping);
        $redirectInputUrl = ($classId && $firstSubjectId) 
            ? "admin/erapor/input/{$classId}/{$firstSubjectId}/" . ($semesterLabel === 'ganjil' ? '1' : '2') . "?year_id={$yearId}"
            : "admin/erapor";

        return view('admin/erapor/import_result', [
            'title'            => 'Hasil Import Leger Nilai',
            'stats'            => [
                'scores_saved'    => $scoresSaved,
                'scores_skipped'  => $scoresSkipped,
                'absence_saved'   => $absenceSaved,
                'absence_skipped' => $absenceSkipped,
                'ekskul_saved'    => $ekskulSaved,
                'alumni_created'  => $alumniCreated,
                'score_errors'    => $scoreErrors,
                'warnings'        => array_unique($warnings),
            ],
            'redirectInputUrl' => $redirectInputUrl,
        ]);
    }

    // =========================================================
    // LEGER INDEX — Daftar Kelas untuk Leger Rapor (Sidebar)
    // =========================================================
    public function legerIndex()
    {
        $user      = $this->currentUser();
        $roleId    = (int) ($user['role_id'] ?? 0);
        $teacherId = $this->getTeacherId();

        $activeYear = $this->yearModel->getActiveYear();
        $years      = $this->db->table('academic_years')->orderBy('year', 'DESC')->get()->getResultArray();

        $yearId = $this->request->getGet('year_id');
        if (empty($yearId) || !is_numeric($yearId)) {
            $yearId = $activeYear['id'] ?? ($years[0]['id'] ?? null);
        }
        $yearId        = (int) $yearId;
        $isArchiveYear = ($activeYear && (int) $activeYear['id'] !== $yearId);

        // Ambil daftar kelas: tahun aktif pakai is_active=1; tahun arsip sertakan kelas arsip yang punya student_records / leger_archives pada tahun tersebut
        $builder = $this->db->table('classes c')
            ->select('c.id, c.name, c.level, c.teacher_id, c.is_active, t.name AS wali_name')
            ->join('teachers t', 't.id = c.teacher_id', 'left')
            ->orderBy('c.level', 'ASC')
            ->orderBy('c.name', 'ASC');

        if ($isArchiveYear) {
            $builder->groupStart()
                ->where('c.is_active', 1)
                ->orWhere("EXISTS (SELECT 1 FROM student_records sr WHERE sr.class_id = c.id AND sr.academic_year_id = {$yearId})", null, false)
                ->orWhere("EXISTS (SELECT 1 FROM leger_archives la WHERE la.class_id = c.id AND la.academic_year_id = {$yearId})", null, false)
            ->groupEnd();
        } else {
            $builder->where('c.is_active', 1);
        }

        if ($roleId === 3) {
            if (!$teacherId) {
                return redirect()->to('/dashboard')->with('error', 'Data guru tidak ditemukan.');
            }
            if ($isArchiveYear) {
                $builder->groupStart()
                    ->where('c.teacher_id', $teacherId)
                    ->orWhere("EXISTS (SELECT 1 FROM leger_archives la WHERE la.class_id = c.id AND la.academic_year_id = {$yearId} AND la.wali_teacher_id = {$teacherId})", null, false)
                ->groupEnd();
            } else {
                $builder->where('c.teacher_id', $teacherId);
            }
        } elseif (!in_array($roleId, [1, 2], true)) {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak.');
        }

        $classes = $builder->get()->getResultArray();

        // Gabungkan info Wali Kelas & Kepala Sekolah dari leger_archives untuk tahun terpilih
        $archivesByClass = [];
        if ($yearId > 0 && $this->db->tableExists('leger_archives')) {
            $archRows = $this->db->table('leger_archives')
                ->where('academic_year_id', $yearId)
                ->get()->getResultArray();
            foreach ($archRows as $ar) {
                $semKey = $ar['semester'] ?? 'ganjil';
                $archivesByClass[(int)$ar['class_id']][$semKey] = $ar;
            }
        }

        foreach ($classes as &$cls) {
            $cid = (int) $cls['id'];
            $arch = $archivesByClass[$cid]['ganjil'] ?? $archivesByClass[$cid]['genap'] ?? null;
            if ($arch && !empty($arch['wali_name'])) {
                $cls['wali_name']         = $arch['wali_name'];
                $cls['is_archive_signer'] = true;
            } else {
                $cls['is_archive_signer'] = false;
            }
            $cls['archive_ganjil'] = $archivesByClass[$cid]['ganjil'] ?? null;
            $cls['archive_genap']  = $archivesByClass[$cid]['genap'] ?? null;
        }
        unset($cls);

        $teachers = $this->db->table('teachers')->select('id, name, nip')->orderBy('name', 'ASC')->get()->getResultArray();
        $defaultSig = $this->_buildLegerSignatureData([]);

        return view('admin/erapor/leger_index', [
            'title'                => 'Leger Rapor',
            'classes'              => $classes,
            'years'                => $years,
            'yearId'               => $yearId,
            'roleId'               => $roleId,
            'isArchiveYear'        => $isArchiveYear,
            'teachers'             => $teachers,
            'defaultPrincipalName' => $defaultSig['principal']['name'] ?? '',
            'defaultPrincipalNip'  => $defaultSig['principal']['nip'] ?? '',
        ]);
    }

    // =========================================================
    // SAVE LEGER ARCHIVE — Simpan/Edit Penanda Tangan Leger Historis
    // =========================================================
    public function saveLegerArchive()
    {
        $user   = $this->currentUser();
        $roleId = (int) ($user['role_id'] ?? 0);
        if ($roleId !== 1) {
            return redirect()->back()->with('error', 'Hanya Admin yang dapat mengubah arsip penanda tangan leger.');
        }

        $yearId        = (int) $this->request->getPost('academic_year_id');
        $classId       = (int) $this->request->getPost('class_id');
        $semester      = (string) $this->request->getPost('semester');
        $waliTeacherId = (int) $this->request->getPost('wali_teacher_id');
        $waliManual    = (bool) $this->request->getPost('wali_manual');
        $waliName      = trim((string) $this->request->getPost('wali_name'));
        $waliNip       = trim((string) $this->request->getPost('wali_nip'));
        $principalName = trim((string) $this->request->getPost('principal_name'));
        $principalNip  = trim((string) $this->request->getPost('principal_nip'));

        if (!$yearId || !$classId) {
            return redirect()->back()->with('error', 'Tahun ajaran dan kelas wajib dipilih.');
        }

        if (!$waliManual && $waliTeacherId > 0) {
            $tRow = $this->db->table('teachers')->select('name, nip')->where('id', $waliTeacherId)->get()->getRowArray();
            if ($tRow) {
                $waliName = $tRow['name'] ?? $waliName;
                $waliNip  = $tRow['nip'] ?? $waliNip;
            }
        } elseif ($waliManual) {
            $waliTeacherId = 0;
        }

        $archiveModel = new LegerArchiveModel();
        $archiveModel->upsertArchive([
            'academic_year_id' => $yearId,
            'semester'         => $semester,
            'class_id'         => $classId,
            'wali_teacher_id'  => $waliTeacherId > 0 ? $waliTeacherId : null,
            'wali_name'        => $waliName !== '' ? $waliName : null,
            'wali_nip'         => $waliNip !== '' ? $waliNip : null,
            'principal_name'   => $principalName !== '' ? $principalName : null,
            'principal_nip'    => $principalNip !== '' ? $principalNip : null,
            'created_by'       => (int) ($user['id'] ?? 0) ?: null,
        ]);

        return redirect()->to("admin/erapor/leger?year_id={$yearId}")->with('success', 'Arsip penanda tangan leger berhasil disimpan.');
    }

    // =========================================================
    // LEGER VIEW — Tampilan Leger Nilai & Rekap Absen Per Kelas
    // =========================================================
    public function legerView($classId, $semester = 1)
    {
        $user   = $this->currentUser();
        $roleId = (int) ($user['role_id'] ?? 0);

        $activeYear = $this->yearModel->getActiveYear();
        $yearId     = $this->request->getGet('year_id');
        if (empty($yearId) || !is_numeric($yearId)) {
            $yearId = $activeYear['id'] ?? null;
        }
        $yearId = (int) $yearId;

        $class = $this->db->table('classes')->where('id', $classId)->get()->getRowArray();
        $year  = $this->db->table('academic_years')->where('id', $yearId)->get()->getRowArray();

        if (!$class || !$year) {
            return redirect()->back()->with('error', 'Kelas atau tahun ajaran tidak ditemukan.');
        }

        $isArchiveYear = ($activeYear && (int) $activeYear['id'] !== $yearId);

        // Fetch students in class for specified academic year (tahun arsip menyertakan lulus/naik/arsip)
        $stBuilder = $this->db->table('student_records sr')
            ->select('s.id, s.name, s.nisn, s.nis, s.religion')
            ->join('students s', 's.id = sr.student_id')
            ->where('sr.class_id', $classId)
            ->where('sr.academic_year_id', $yearId);
        if (!$isArchiveYear) {
            $stBuilder->where('sr.status', 'aktif');
        }
        $students = $stBuilder->orderBy('s.name', 'ASC')->get()->getResultArray();

        // Only if truly no records at all for this class (no year filter fallback, active only)
        if (empty($students) && !$isArchiveYear) {
            $students = $this->db->table('student_records sr')
                ->select('s.id, s.name, s.nisn, s.nis, s.religion')
                ->join('students s', 's.id = sr.student_id')
                ->where('sr.class_id', $classId)
                ->where('sr.status', 'aktif')
                ->groupBy('s.id')
                ->orderBy('s.name', 'ASC')
                ->get()->getResultArray();
        }

        $semesterLabel = ($semester == 1 || $semester == 'ganjil') ? 'ganjil' : 'genap';
        $studentIds    = array_column($students, 'id');

        // Fetch subjects assigned to this class in teaching_assignments
        $taSubjects = $this->db->table('teaching_assignments ta')
            ->select('s.id, s.name, s.code, s.religion')
            ->join('subjects s', 's.id = ta.subject_id')
            ->where('ta.class_id', $classId)
            ->where('ta.academic_year_id', $yearId)
            ->get()->getResultArray();

        // ALSO fetch subjects that have scores saved in `grades` for students of this class
        $gradeSubjects = [];
        if (!empty($studentIds)) {
            $gradeSubjects = $this->db->table('grades g')
                ->select('s.id, s.name, s.code, s.religion')
                ->join('subjects s', 's.id = g.subject_id')
                ->whereIn('g.student_id', $studentIds)
                ->where('g.year_id', $yearId)
                ->where('g.semester', $semesterLabel)
                ->where('(g.erapor_score IS NOT NULL OR g.report_score IS NOT NULL)')
                ->get()->getResultArray();
        }

        // Merge both sources and remove duplicates
        $subjectMap = [];
        foreach (array_merge($taSubjects, $gradeSubjects) as $sub) {
            $subjectMap[$sub['id']] = $sub;
        }

        if (empty($subjectMap)) {
            $allSubs = $this->db->table('subjects')
                ->select('id, name, code, religion')
                ->orderBy('name', 'ASC')
                ->get()->getResultArray();
            foreach ($allSubs as $sub) {
                $subjectMap[$sub['id']] = $sub;
            }
        }

        $assignedSubjects = array_values($subjectMap);
        usort($assignedSubjects, fn($a, $b) => strcmp($a['name'], $b['name']));

        $studentRelMap = array_column($students, 'religion', 'id');

        // Fetch erapor scores from grades
        $scores = [];
        if (!empty($studentIds) && !empty($assignedSubjects)) {
            $subjectIds = array_column($assignedSubjects, 'id');
            $gradeRows = $this->db->table('grades')
                ->select('student_id, subject_id, erapor_score, report_score')
                ->whereIn('student_id', $studentIds)
                ->whereIn('subject_id', $subjectIds)
                ->where('year_id', $yearId)
                ->where('semester', $semesterLabel)
                ->get()->getResultArray();

            foreach ($gradeRows as $gr) {
                $subjInfo = $subjectMap[$gr['subject_id']] ?? [];
                if (!student_matches_religion($studentRelMap[$gr['student_id']] ?? null, subject_target_religion($subjInfo))) {
                    continue;
                }
                $val = $gr['erapor_score'] ?? $gr['report_score'];
                $scores[$gr['student_id']][$gr['subject_id']] = $val;
            }
        }

        // Fetch attendance recaps (sinkron dari absensi harian `attendances` + fallback/override `attendance_recaps`)
        $attendanceRecaps = $this->_buildLegerAttendanceRecaps(
            (int) $classId,
            $year,
            $semesterLabel === 'ganjil' ? 1 : 2,
            $semesterLabel,
            array_map('intval', $studentIds)
        );

        $sigData = $this->_buildLegerSignatureData($class, $yearId, $semesterLabel);

        return view('admin/erapor/leger_view', [
            'title'            => 'Leger Nilai & Rekap Absen — ' . $class['name'],
            'class'            => $class,
            'year'             => $year,
            'semester'         => $semester,
            'semesterLabel'    => ucfirst($semesterLabel),
            'subjects'         => $assignedSubjects,
            'students'         => $students,
            'scores'           => $scores,
            'attendanceRecaps' => $attendanceRecaps,
            'school'           => $sigData['school'],
            'principal'        => $sigData['principal'],
            'waliKelas'        => $sigData['waliKelas'],
            'isAdmin'          => in_array($roleId, [1, 2]),
        ]);
    }

    // =========================================================
    // PRINT LEGER — Standalone Printable View (Tab Baru)
    // =========================================================
    public function printLeger($classId, $semester = 1)
    {
        $user   = $this->currentUser();
        $roleId = (int) ($user['role_id'] ?? 0);

        $activeYear = $this->yearModel->getActiveYear();
        $yearId     = $this->request->getGet('year_id');
        if (empty($yearId) || !is_numeric($yearId)) {
            $yearId = $activeYear['id'] ?? null;
        }
        $yearId = (int) $yearId;

        // Options: Kop & Tanda Tangan
        $useKop       = $this->request->getGet('use_kop') !== '0';
        $useSignature = $this->request->getGet('use_signature') !== '0';

        $class = $this->db->table('classes')->where('id', $classId)->get()->getRowArray();
        $year  = $this->db->table('academic_years')->where('id', $yearId)->get()->getRowArray();

        if (!$class || !$year) {
            return 'Data kelas atau tahun ajaran tidak ditemukan.';
        }

        $isArchiveYear = ($activeYear && (int) $activeYear['id'] !== $yearId);

        $stPrintBuilder = $this->db->table('student_records sr')
            ->select('s.id, s.name, s.nisn, s.nis, s.religion')
            ->join('students s', 's.id = sr.student_id')
            ->where('sr.class_id', $classId)
            ->where('sr.academic_year_id', $yearId);
        if (!$isArchiveYear) {
            $stPrintBuilder->where('sr.status', 'aktif');
        }
        $students = $stPrintBuilder->orderBy('s.name', 'ASC')->get()->getResultArray();

        if (empty($students) && !$isArchiveYear) {
            $students = $this->db->table('student_records sr')
                ->select('s.id, s.name, s.nisn, s.nis, s.religion')
                ->join('students s', 's.id = sr.student_id')
                ->where('sr.class_id', $classId)
                ->where('sr.status', 'aktif')
                ->groupBy('s.id')
                ->orderBy('s.name', 'ASC')
                ->get()->getResultArray();
        }

        $semesterLabel = ($semester == 1 || $semester == 'ganjil') ? 'ganjil' : 'genap';
        $studentIds    = array_column($students, 'id');

        // Fetch subjects assigned to this class in teaching_assignments
        $taSubjects = $this->db->table('teaching_assignments ta')
            ->select('s.id, s.name, s.code, s.religion')
            ->join('subjects s', 's.id = ta.subject_id')
            ->where('ta.class_id', $classId)
            ->where('ta.academic_year_id', $yearId)
            ->get()->getResultArray();

        // ALSO fetch subjects that have scores saved in `grades` for students of this class
        $gradeSubjects = [];
        if (!empty($studentIds)) {
            $gradeSubjects = $this->db->table('grades g')
                ->select('s.id, s.name, s.code, s.religion')
                ->join('subjects s', 's.id = g.subject_id')
                ->whereIn('g.student_id', $studentIds)
                ->where('g.year_id', $yearId)
                ->where('g.semester', $semesterLabel)
                ->where('(g.erapor_score IS NOT NULL OR g.report_score IS NOT NULL)')
                ->get()->getResultArray();
        }

        // Merge both sources and remove duplicates
        $subjectMap = [];
        foreach (array_merge($taSubjects, $gradeSubjects) as $sub) {
            $subjectMap[$sub['id']] = $sub;
        }

        if (empty($subjectMap)) {
            $allSubs = $this->db->table('subjects')
                ->select('id, name, code, religion')
                ->orderBy('name', 'ASC')
                ->get()->getResultArray();
            foreach ($allSubs as $sub) {
                $subjectMap[$sub['id']] = $sub;
            }
        }

        $assignedSubjects = array_values($subjectMap);
        usort($assignedSubjects, fn($a, $b) => strcmp($a['name'], $b['name']));

        $studentRelMap = array_column($students, 'religion', 'id');

        $scores = [];
        if (!empty($studentIds) && !empty($assignedSubjects)) {
            $subjectIds = array_column($assignedSubjects, 'id');
            $gradeRows = $this->db->table('grades')
                ->select('student_id, subject_id, erapor_score, report_score')
                ->whereIn('student_id', $studentIds)
                ->whereIn('subject_id', $subjectIds)
                ->where('year_id', $yearId)
                ->where('semester', $semesterLabel)
                ->get()->getResultArray();

            foreach ($gradeRows as $gr) {
                $subjInfo = $subjectMap[$gr['subject_id']] ?? [];
                if (!student_matches_religion($studentRelMap[$gr['student_id']] ?? null, subject_target_religion($subjInfo))) {
                    continue;
                }
                $val = $gr['erapor_score'] ?? $gr['report_score'];
                $scores[$gr['student_id']][$gr['subject_id']] = $val;
            }
        }

        // Fetch attendance recaps (sinkron dari absensi harian `attendances` + fallback/override `attendance_recaps`)
        $attendanceRecaps = $this->_buildLegerAttendanceRecaps(
            (int) $classId,
            $year,
            $semesterLabel === 'ganjil' ? 1 : 2,
            $semesterLabel,
            array_map('intval', $studentIds)
        );

        $sigData = $this->_buildLegerSignatureData($class, $yearId, $semesterLabel);
        $school  = $sigData['school'];

        $logoBase64 = $this->_imageToBase64($school['logo'] ?? '');

        $pdfGenerator = new \App\Libraries\PdfGenerator();
        $legerLetterhead = $useKop
            ? \App\Libraries\LegerPdfLetterhead::prepare($pdfGenerator->getKopBase64())
            : null;
        $safeClassName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $class['name']);
        $safeYearName  = preg_replace('/[^A-Za-z0-9_\-]/', '-', $year['year'] ?? '');
        $semLabelFile  = ucfirst($semesterLabel);
        $yearSuffix    = $safeYearName !== '' ? "_{$safeYearName}" : '';
        $filename      = "Leger_Nilai_{$safeClassName}_Semester_{$semLabelFile}{$yearSuffix}.pdf";

        $pdfGenerator->stream(
            'admin/erapor/pdf_leger_template',
            [
                'title'            => 'Leger Nilai — ' . $class['name'],
                'class'            => $class,
                'year'             => $year,
                'semester'         => $semester,
                'semesterLabel'    => ucfirst($semesterLabel),
                'subjects'         => $assignedSubjects,
                'students'         => $students,
                'scores'           => $scores,
                'attendanceRecaps' => $attendanceRecaps,
                'school'           => $school,
                'principal'        => $sigData['principal'],
                'waliKelas'        => $sigData['waliKelas'],
                'useKop'           => $useKop,
                'useSignature'     => $useSignature,
                'logo_base64'      => $logoBase64 ?: null,
                // Kop leger dirender oleh templat agar ukurannya terkendali.
                'kop_base64'       => null,
                'legerLetterhead'  => $legerLetterhead,
            ],
            $filename,
            'landscape',
            $useKop,
            false, // Attachment = false (Stream langsung di tab browser)
            'A4'
        );
    }

    /**
     * Hitung rekap ketidakhadiran (Sakit, Izin, Alpa) untuk Leger E-Rapor.
     * Konsisten dengan modul Rekap Absensi (tabel `attendances` sesuai rentang semester,
     * mengecualikan akhir pekan berdasarkan `school_days` & tabel `holidays`), dan tetap
     * mendukung data `attendance_recaps` hasil impor Excel.
     */
    private function _buildLegerAttendanceRecaps(
        int $classId,
        array $year,
        int $semesterNum,
        string $semesterLabel,
        array $studentIds
    ): array {
        $studentIds = array_values(array_unique(array_filter(array_map('intval', $studentIds))));
        if (empty($studentIds)) {
            return [];
        }

        helper('holiday');

        $yearId    = (int) ($year['id'] ?? 0);
        $yearStart = !empty($year['start_date']) ? date('Y-m-d', strtotime($year['start_date'])) : date('Y-07-01');
        $yearEnd   = !empty($year['end_date'])   ? date('Y-m-d', strtotime($year['end_date']))   : date('Y-06-30');
        $startYear = (int) date('Y', strtotime($yearStart));

        if ($semesterNum === 1) {
            $startDate = "{$startYear}-07-01";
            $endDate   = "{$startYear}-12-31";
        } else {
            $nextYear  = $startYear + 1;
            $startDate = "{$nextYear}-01-01";
            $endDate   = "{$nextYear}-06-30";
        }

        if ($startDate < $yearStart) {
            $startDate = $yearStart;
        }
        if ($endDate > $yearEnd) {
            $endDate = $yearEnd;
        }

        $today      = date('Y-m-d');
        $schoolDays = (int) ($year['school_days'] ?? 5);

        // Hari libur nasional / sekolah pada rentang semester
        $holidayRows = $this->db->table('holidays')
            ->select('date')
            ->where('date >=', $startDate)
            ->where('date <=', $endDate)
            ->get()->getResultArray();
        $holidays = [];
        foreach ($holidayRows as $h) {
            $holidays[$h['date']] = true;
        }

        // Hitung dari absensi harian `attendances`
        $dailyCounts = [];
        $attRows = $this->db->table('attendances')
            ->select('student_id, date, status')
            ->where('class_id', $classId)
            ->whereIn('student_id', $studentIds)
            ->where('date >=', $startDate)
            ->where('date <=', $endDate)
            ->where('date <=', $today)
            ->whereIn('status', ['S', 'I', 'A'])
            ->get()->getResultArray();

        foreach ($attRows as $row) {
            $d = (string) $row['date'];
            if (is_weekend($d, $schoolDays) || isset($holidays[$d])) {
                continue;
            }
            $sid = (int) $row['student_id'];
            if (!isset($dailyCounts[$sid])) {
                $dailyCounts[$sid] = ['sick' => 0, 'permitted' => 0, 'absent' => 0];
            }
            if ($row['status'] === 'S') {
                $dailyCounts[$sid]['sick']++;
            } elseif ($row['status'] === 'I') {
                $dailyCounts[$sid]['permitted']++;
            } elseif ($row['status'] === 'A') {
                $dailyCounts[$sid]['absent']++;
            }
        }

        // Ambil data `attendance_recaps` (hasil impor Excel bila ada)
        $importedMap = [];
        if ($yearId > 0) {
            $recapRows = $this->db->table('attendance_recaps')
                ->select('student_id, sick, permitted, absent')
                ->whereIn('student_id', $studentIds)
                ->where('academic_year_id', $yearId)
                ->where('semester', $semesterLabel)
                ->get()->getResultArray();
            foreach ($recapRows as $rr) {
                $importedMap[(int) $rr['student_id']] = [
                    'sick'      => (int) $rr['sick'],
                    'permitted' => (int) $rr['permitted'],
                    'absent'    => (int) $rr['absent'],
                ];
            }
        }

        // Gabungkan: prioritaskan data absensi harian jika ada catatan; fallback ke attendance_recaps
        $result = [];
        foreach ($studentIds as $sid) {
            $daily    = $dailyCounts[$sid] ?? ['sick' => 0, 'permitted' => 0, 'absent' => 0];
            $dailySum = $daily['sick'] + $daily['permitted'] + $daily['absent'];

            if ($dailySum > 0) {
                $result[$sid] = $daily;
            } elseif (isset($importedMap[$sid])) {
                $result[$sid] = $importedMap[$sid];
            } else {
                $result[$sid] = $daily;
            }
        }

        return $result;
    }

    /**
     * Susun profil sekolah serta nama, NIP, dan gambar tanda tangan Kepala Sekolah & Wali Kelas untuk Leger.
     */
    private function _buildLegerSignatureData(array $class, int $yearId = 0, string $semesterLabel = 'ganjil'): array
    {
        $settingsModel = new \App\Models\SettingsModel();
        $schoolModel   = new \App\Models\SchoolModel();
        $school        = $schoolModel->first() ?? [];

        $kepsek = $this->db->table('teachers')
            ->select('name, nip, signature')
            ->like('functional_position', 'Kepala Sekolah')
            ->get()->getRowArray();

        $pName = trim($settingsModel->getValue('principal_name') ?? '');
        if ($pName === '' || $pName === '-') {
            $pName = trim($school['headmaster'] ?? '');
        }
        if (($pName === '' || $pName === '-') && $kepsek) {
            $pName = trim($kepsek['name'] ?? '');
        }

        $pNip = trim($settingsModel->getValue('principal_nip') ?? '');
        if ($pNip === '' || $pNip === '-') {
            $pNip = trim($school['principal_nip'] ?? '');
        }
        if (($pNip === '' || $pNip === '-') && $kepsek && !empty($kepsek['nip'])) {
            $pNip = trim($kepsek['nip']);
        }

        // Ambil gambar tanda tangan Kepsek: school_profile.principal_signature -> settings.ks_signature_path -> teachers.signature
        $principalSigBase64 = $this->_imageToBase64($school['principal_signature'] ?? '');
        if ($principalSigBase64 === '') {
            $principalSigBase64 = $this->_imageToBase64($settingsModel->getValue('ks_signature_path') ?? '');
        }
        if ($principalSigBase64 === '' && $kepsek && !empty($kepsek['signature'])) {
            $kepsekName = trim($kepsek['name'] ?? '');
            if ($pName === '' || $pName === '-' || strcasecmp($kepsekName, $pName) === 0) {
                $principalSigBase64 = $this->_imageToBase64($kepsek['signature']);
            }
        }

        // Ambil data & gambar tanda tangan Wali Kelas
        $waliKelas = null;
        if (!empty($class['teacher_id'])) {
            $waliKelas = $this->db->table('teachers')
                ->select('name, nip, signature')
                ->where('id', $class['teacher_id'])
                ->get()->getRowArray();
        }
        $waliSigBase64 = $waliKelas ? $this->_imageToBase64($waliKelas['signature'] ?? '') : '';

        // Override dengan Arsip Leger jika tersedia untuk tahun ajaran + semester + kelas ini
        if ($yearId > 0 && !empty($class['id']) && $this->db->tableExists('leger_archives')) {
            $archiveModel = new LegerArchiveModel();
            $arch = $archiveModel->getArchive($yearId, $semesterLabel, (int) $class['id']);
            if ($arch) {
                if (!empty($arch['principal_name'])) {
                    if (strcasecmp(trim($arch['principal_name']), trim($pName)) !== 0) {
                        $principalSigBase64 = ''; // Kepsek berbeda dengan pejabat sekarang -> kosongkan ttd digital agar tidak keliru
                    }
                    $pName = trim($arch['principal_name']);
                    $pNip  = trim((string) ($arch['principal_nip'] ?? ''));
                }

                if (!empty($arch['wali_teacher_id'])) {
                    $archWali = $this->db->table('teachers')
                        ->select('name, nip, signature')
                        ->where('id', $arch['wali_teacher_id'])
                        ->get()->getRowArray();
                    if ($archWali) {
                        $waliKelas     = $archWali;
                        $waliSigBase64 = $this->_imageToBase64($archWali['signature'] ?? '');
                    }
                } elseif (!empty($arch['wali_name'])) {
                    $waliKelas = [
                        'name' => trim($arch['wali_name']),
                        'nip'  => trim((string) ($arch['wali_nip'] ?? '')),
                    ];
                    $waliSigBase64 = ''; // Input manual (guru pensiun/mutasi) -> kosongkan ttd digital
                }
            }
        }

        return [
            'school'    => $school,
            'principal' => [
                'name'       => ($pName !== '' && $pName !== '-') ? $pName : '—',
                'nip'        => ($pNip !== '' && $pNip !== '-') ? $pNip : '—',
                'sig_base64' => $principalSigBase64,
            ],
            'waliKelas' => [
                'name'       => !empty($waliKelas['name']) ? $waliKelas['name'] : '—',
                'nip'        => !empty($waliKelas['nip']) ? $waliKelas['nip'] : '—',
                'sig_base64' => $waliSigBase64,
            ],
        ];
    }

    /**
     * Konversi file gambar lokal ke data URI Base64 agar tampil stabil di tampilan web, cetak browser, maupun PDF.
     */
    private function _imageToBase64(?string $path): string
    {
        if (empty($path)) {
            return '';
        }

        $cleanPath = ltrim(str_replace('\\', '/', trim($path)), '/');
        if ($cleanPath === '') {
            return '';
        }

        $baseName = basename($cleanPath);
        $candidatePaths = [
            FCPATH . $cleanPath,
            FCPATH . 'uploads/signatures/' . $baseName,
            FCPATH . 'uploads/signature/' . $baseName,
            FCPATH . 'uploads/logo/' . $baseName,
            FCPATH . 'uploads/settings/' . $baseName,
            FCPATH . 'uploads/' . $cleanPath,
            ROOTPATH . 'public/' . $cleanPath,
            ROOTPATH . 'public/uploads/signatures/' . $baseName,
            ROOTPATH . 'public/uploads/signature/' . $baseName,
            ROOTPATH . 'public/uploads/logo/' . $baseName,
            ROOTPATH . 'public/uploads/settings/' . $baseName,
            ROOTPATH . 'public/uploads/' . $cleanPath,
        ];

        $abs = null;
        foreach ($candidatePaths as $candidate) {
            if (is_file($candidate)) {
                $abs = $candidate;
                break;
            }
        }

        if ($abs === null) {
            return '';
        }

        $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
        $mimeMap = [
            'jpg'  => 'jpeg',
            'jpeg' => 'jpeg',
            'png'  => 'png',
            'webp' => 'webp',
            'gif'  => 'gif',
        ];
        $mime = $mimeMap[$ext] ?? 'png';

        $raw = @file_get_contents($abs);
        if ($raw === false) {
            return '';
        }

        return 'data:image/' . $mime . ';base64,' . base64_encode($raw);
    }
}




