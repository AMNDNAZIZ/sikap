<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\TeachingAssignmentModel;
use App\Models\MaterialScoresModel;
use App\Models\SummativeScoresModel;
use App\Models\FinalExamScoresModel;
use App\Models\AcademicYearModel;
use App\Models\StudentModel;

class Assessment extends BaseController
{
    protected $assignmentModel;
    protected $materialScoresModel;
    protected $summativeScoresModel;
    protected $finalExamScoresModel;
    protected $academicYearModel;
    protected $studentModel;
    protected $db;

    public function __construct()
    {
        $this->assignmentModel = new TeachingAssignmentModel();
        $this->materialScoresModel = new MaterialScoresModel();
        $this->summativeScoresModel = new SummativeScoresModel();
        $this->finalExamScoresModel = new FinalExamScoresModel();
        $this->academicYearModel = new AcademicYearModel();
        $this->studentModel = new StudentModel();
        $this->db = \Config\Database::connect();
    }

    /**
     * Halaman Index Assessment
     */
    public function index()
    {
        $user = session()->get('user') ?? [];
        $roleId = $user['role_id'] ?? null;

        if ($roleId == 1 || $roleId == 2) { // admin atau kepala sekolah
            $teacherId = $this->request->getGet('teacher_id');
            $teachers = $this->db->table('teachers')->get()->getResultArray();

            $query = $this->assignmentModel
                ->select('teaching_assignments.*, 
                          classes.name as class_name, classes.level as class_level,
                          subjects.name as subject_name, 
                          teachers.name as teacher_name')
                ->join('classes', 'classes.id = teaching_assignments.class_id')
                ->join('subjects', 'subjects.id = teaching_assignments.subject_id')
                ->join('teachers', 'teachers.id = teaching_assignments.teacher_id')
                ->where('subjects.is_bk', 0);  // Kecualikan mapel BP/BK dari penilaian

            if ($teacherId) {
                $query->where('teaching_assignments.teacher_id', $teacherId);
            }

            $activeYear = $this->academicYearModel->getActiveYear();
            if ($activeYear) {
                $query->where('teaching_assignments.academic_year_id', $activeYear['id']);
            }

            $assignments = $query->get()->getResultArray();

            return view('admin/assessments/index', [
                'isAdmin' => true,
                'teachers' => $teachers,
                'assignments' => $assignments,
                'selected' => $teacherId
            ]);
        } elseif ($roleId == 3) { // guru
            $teacherId = $user['related_id'];

            $activeYear = $this->academicYearModel->getActiveYear();

            $query = $this->assignmentModel
                ->select('teaching_assignments.*, 
                          classes.name as class_name, classes.level as class_level,
                          subjects.name as subject_name')
                ->join('classes', 'classes.id = teaching_assignments.class_id')
                ->join('subjects', 'subjects.id = teaching_assignments.subject_id')
                ->where('teaching_assignments.teacher_id', $teacherId)
                ->where('subjects.is_bk', 0);  // Kecualikan mapel BP/BK dari penilaian

            if ($activeYear) {
                $query->where('teaching_assignments.academic_year_id', $activeYear['id']);
            }

            $assignments = $query->get()->getResultArray();

            return view('admin/assessments/index', [
                'isAdmin' => false,
                'assignments' => $assignments,
            ]);
        }

        return redirect()->to('/dashboard')->with('error', 'Tidak ada akses.');
    }


    /**
     * Halaman daftar materi untuk penilaian formatif
     */
    public function formatifList($classId, $subjectId)
    {
        $activeYear = $this->academicYearModel->getActiveYear();

        if (!$activeYear) {
            return redirect()->to('admin/academic-years')->with('error', 'Belum ada tahun ajaran aktif.');
        }

        $class = $this->db->table('classes')->where('id', $classId)->get()->getRowArray();
        $subject = $this->db->table('subjects')->where('id', $subjectId)->get()->getRowArray();

        if (!$class || !$subject) {
            return redirect()->to('admin/assessments')->with('error', 'Kelas atau Mata Pelajaran tidak ditemukan.');
        }

        $classLevel = (int) ($class['level'] ?? 0);

        // Cek apakah mapel ini diampu oleh lebih dari 1 guru di level yang sama.
        // Jika single-guru: ATP disimpan di salah satu kelas se-level → ambil semua se-level.
        // Jika multi-guru: tiap guru punya ATP per kelas sendiri → filter spesifik per class_id.
        $guruCount = $this->db->table('teaching_assignments ta')
            ->distinct()->select('ta.teacher_id')
            ->join('classes c', 'c.id = ta.class_id')
            ->where('ta.subject_id', $subjectId)
            ->where('c.level', $classLevel)
            ->where('ta.academic_year_id', $activeYear['id'])
            ->countAllResults();

        $isMultiGuru = $guruCount > 1;

        // Ambil student_id di kelas ini (dengan filter agama jika mapel terkait agama)
        $classStudentIds = $this->getClassStudentIds($classId, $activeYear['id'] ?? null, $subject);

        $atpBuilder = $this->db->table('alur_tujuan_pembelajaran atp')
            ->select('atp.id, atp.lingkup_materi as title, atp.semester,
                     GROUP_CONCAT(DISTINCT ms.type) as metode_terpakai,
                     COUNT(ms.id) as jumlah_nilai');

        if (!empty($classStudentIds)) {
            $atpBuilder->join('material_scores ms', 'ms.material_id = atp.id AND ms.student_id IN (' . implode(',', array_map('intval', $classStudentIds)) . ')', 'left');
        } else {
            $atpBuilder->join('material_scores ms', '1 = 0', 'left');
        }

        $atpBuilder->join('classes c_atp', 'c_atp.id = atp.class_id', 'left')
            ->where('atp.subject_id', $subjectId);

        if ($isMultiGuru) {
            // Multi-guru: filter ketat per kelas
            $atpBuilder->where('atp.class_id', $classId);
        } else {
            // Single-guru: ambil semua ATP se-level (ATP mungkin tersimpan di kelas lain)
            $atpBuilder->where('c_atp.level', $classLevel);
        }

        $materials = $atpBuilder
            ->groupBy('atp.id')
            ->orderBy('atp.semester', 'ASC')
            ->orderBy('atp.urutan', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/assessments/formatif_list', [
            'class'      => $class,
            'subject'    => $subject,
            'classId'    => $classId,
            'subjectId'  => $subjectId,
            'materials'  => $materials,
            'isMultiGuru' => $isMultiGuru,
        ]);
    }

    public function input($classId, $subjectId, $type)
    {
        helper('form');

        // Validasi
        if (!is_numeric($classId) || !is_numeric($subjectId) || empty($type)) {
            return redirect()->to('admin/assessments')->with('error', 'Parameter tidak valid.');
        }

        // Tahun ajaran aktif
        $activeYear = $this->academicYearModel->getActiveYear();
        if (!$activeYear) {
            return redirect()->to('admin/academic-years')->with('error', 'Belum ada tahun ajaran aktif.');
        }

        // --- DETEKSI FILTER AGAMA ---
        $subjectInfo    = $this->db->table('subjects')->where('id', $subjectId)->get()->getRowArray();
        $targetReligion = subject_target_religion($subjectInfo ?: []);
        $religionFilter = $targetReligion !== '' ? ucfirst($targetReligion) : null;
        // ----------------------------

        $students     = [];
        $materials    = [];
        $materialId   = $this->request->getGet('material_id');
        $method       = $this->request->getGet('method');
        $methodStatus = [];
        $semester     = null;

        if ($type === 'formatif') {
            // Ambil materi dari ATP — single-guru: ambil se-level, multi-guru: per kelas
            $classInfo  = $this->db->table('classes')->where('id', $classId)->get()->getRowArray();
            $classLevel = (int) ($classInfo['level'] ?? 0);

            $guruCount = $this->db->table('teaching_assignments ta')
                ->distinct()->select('ta.teacher_id')
                ->join('classes c', 'c.id = ta.class_id')
                ->where('ta.subject_id', $subjectId)
                ->where('c.level', $classLevel)
                ->where('ta.academic_year_id', $activeYear['id'])
                ->countAllResults();

            $matBuilder = $this->db->table('alur_tujuan_pembelajaran atp')
                ->select('atp.id, atp.lingkup_materi as title')
                ->join('classes c_atp', 'c_atp.id = atp.class_id', 'left')
                ->where('atp.subject_id', $subjectId);

            if ($guruCount > 1) {
                $matBuilder->where('atp.class_id', $classId);
            } else {
                $matBuilder->where('c_atp.level', $classLevel);
            }

            $materials = $matBuilder
                ->orderBy('atp.semester', 'ASC')
                ->orderBy('atp.urutan', 'ASC')
                ->get()
                ->getResultArray();

            if (!empty($materialId) && !empty($method)) {
                // Ambil siswa yang BELUM punya nilai valid, dengan filter agama jika mapel agama
                $q = $this->studentModel
                    ->select('students.*')
                    ->join('student_records sr', 'sr.student_id = students.id')
                    ->where('sr.class_id', $classId)
                    ->where('sr.academic_year_id', $activeYear['id'])
                    ->where('sr.status', 'aktif')
                    ->where("students.id NOT IN (
                        SELECT student_id FROM material_scores 
                        WHERE material_id = " . (int) $materialId . " 
                        AND type = " . $this->db->escape($method) . " 
                        AND score IS NOT NULL
                    )");

                $students = filter_students_by_subject_religion(
                    $q->orderBy('students.name', 'ASC')->findAll(),
                    $subjectInfo ?: []
                );

                // Status metode
                $rows = $this->db->table('material_scores')
                    ->select('type, COUNT(student_id) as total')
                    ->where('material_id', $materialId)
                    ->groupBy('type')
                    ->get()
                    ->getResultArray();

                $totalStudents = count($students);
                foreach ($rows as $r) {
                    $methodStatus[$r['type']] = ((int) $r['total'] >= $totalStudents) ? 'full' : 'partial';
                }
            } else {
                // Sebelum materi/metode dipilih: tampilkan semua siswa kelas (dengan filter agama)
                $q = $this->studentModel
                    ->select('students.*')
                    ->join('student_records sr', 'sr.student_id = students.id')
                    ->where('sr.class_id', $classId)
                    ->where('sr.academic_year_id', $activeYear['id'])
                    ->where('sr.status', 'aktif');

                $students = filter_students_by_subject_religion(
                    $q->orderBy('students.name', 'ASC')->findAll(),
                    $subjectInfo ?: []
                );
            }

        } elseif ($type === 'sumatif') {
            $semester = $this->request->getGet('semester');
            $method   = $this->request->getGet('method');

            if (!empty($semester)) {
                // Hitung status kelengkapan tiap metode agar opsi dropdown akurat (sudah ada / belum lengkap)
                $eligibleStudents = filter_students_by_subject_religion(
                    $this->studentModel
                        ->select('students.id, students.religion')
                        ->join('student_records sr', 'sr.student_id = students.id')
                        ->where('sr.class_id', $classId)
                        ->where('sr.academic_year_id', $activeYear['id'])
                        ->where('sr.status', 'aktif')
                        ->findAll(),
                    $subjectInfo ?: []
                );
                $eligibleIds   = array_map('intval', array_column($eligibleStudents, 'id'));
                $totalEligible = count($eligibleIds);

                if ($totalEligible > 0) {
                    $statusRows = $this->db->table('summative_scores')
                        ->select('type, COUNT(DISTINCT student_id) as total')
                        ->where('subject_id', (int) $subjectId)
                        ->where('year_id', (int) $activeYear['id'])
                        ->where('semester', (int) $semester)
                        ->where('score IS NOT NULL')
                        ->whereIn('student_id', $eligibleIds)
                        ->groupBy('type')
                        ->get()
                        ->getResultArray();

                    foreach ($statusRows as $r) {
                        $methodStatus[$r['type']] = ((int) $r['total'] >= $totalEligible) ? 'full' : 'partial';
                    }
                }
            }

            if (!empty($semester) && !empty($method)) {
                $q = $this->studentModel
                    ->select('students.*')
                    ->join('student_records sr', 'sr.student_id = students.id')
                    ->where('sr.class_id', $classId)
                    ->where('sr.academic_year_id', $activeYear['id'])
                    ->where('sr.status', 'aktif')
                    ->where("students.id NOT IN (
                        SELECT student_id FROM summative_scores 
                        WHERE student_id IS NOT NULL
                          AND subject_id = " . (int) $subjectId . " 
                          AND semester = " . (int) $semester . " 
                          AND type = " . $this->db->escape($method) . "
                          AND year_id = " . (int) $activeYear['id'] . "
                          AND score IS NOT NULL
                    )");

                $students = filter_students_by_subject_religion(
                    $q->orderBy('students.name', 'ASC')->findAll(),
                    $subjectInfo ?: []
                );
            } else {
                // Sebelum semester dan metode dipilih, jangan tampilkan daftar siswa
                $students = [];
            }

        } elseif ($type === 'final') {
            $semester = $this->request->getGet('semester');

            if (!empty($semester)) {
                $q = $this->studentModel
                    ->select('students.*')
                    ->join('student_records sr', 'sr.student_id = students.id')
                    ->where('sr.class_id', $classId)
                    ->where('sr.academic_year_id', $activeYear['id'])
                    ->where('sr.status', 'aktif')
                    ->where("students.id NOT IN (
                        SELECT student_id FROM final_exam_scores 
                        WHERE subject_id = {$subjectId} 
                          AND semester = " . $this->db->escape($semester) . "
                          AND year_id = " . (int) $activeYear['id'] . "
                          AND score IS NOT NULL
                    )");

                $students = filter_students_by_subject_religion(
                    $q->orderBy('students.name', 'ASC')->findAll(),
                    $subjectInfo ?: []
                );
            } else {
                $q = $this->studentModel
                    ->select('students.*')
                    ->join('student_records sr', 'sr.student_id = students.id')
                    ->where('sr.class_id', $classId)
                    ->where('sr.academic_year_id', $activeYear['id'])
                    ->where('sr.status', 'aktif');

                $students = filter_students_by_subject_religion(
                    $q->orderBy('students.name', 'ASC')->findAll(),
                    $subjectInfo ?: []
                );
            }

        } elseif ($type === 'pts') {
            // PTS: satu nilai per siswa per mapel per semester
            $semester = $this->request->getGet('semester');

            if (!empty($semester)) {
                $q = $this->studentModel
                    ->select('students.*')
                    ->join('student_records sr', 'sr.student_id = students.id')
                    ->where('sr.class_id', $classId)
                    ->where('sr.academic_year_id', $activeYear['id'])
                    ->where('sr.status', 'aktif')
                    ->where("students.id NOT IN (
                        SELECT student_id FROM pts_scores 
                        WHERE subject_id = {$subjectId} 
                          AND semester = " . $this->db->escape($semester) . "
                          AND year_id = " . (int) $activeYear['id'] . "
                          AND score IS NOT NULL
                    )");

                $students = filter_students_by_subject_religion(
                    $q->orderBy('students.name', 'ASC')->findAll(),
                    $subjectInfo ?: []
                );
            } else {
                // Tanpa semester terpilih → jangan tampilkan tabel input
                $students = [];
            }
        }

        return view('admin/assessments/input_form', [
            'classId'        => $classId,
            'subjectId'      => $subjectId,
            'type'           => $type,
            'materials'      => $materials,
            'students'       => $students,
            'materialId'     => $materialId,
            'method'         => $method,
            'methodStatus'   => $methodStatus,
            'activeYear'     => $activeYear,
            'semester'       => $semester ?? null,
            'redirect_url'   => site_url("admin/assessments/{$type}List/{$classId}/{$subjectId}"),
            'religionFilter' => $religionFilter,
        ]);
    }



    public function viewScores($type, $id, $p2 = null, $p3 = null)
    {
        // Validasi type
        if (!in_array($type, ['formatif', 'sumatif', 'final', 'pts'])) {
            return redirect()->back()->with('error', 'Tipe penilaian tidak valid.');
        }

        $material = null;
        $subject = null;
        $class_id = null;
        $types = [];
        $selected_method = $p2 ?? null;
        $scores = [];
        $activeYear = null;  // Init
        $semester = null;

        // Ambil active year (KRITIS untuk sumatif/final/pts)
        $activeYear = $this->academicYearModel->getActiveYear();
        if (!$activeYear) {
            // Fallback: Ambil terbaru
            $activeYear = $this->academicYearModel->orderBy('id', 'DESC')->first();
            if ($activeYear) {
                log_message('warning', 'No active year, using latest: ' . $activeYear['id']);
                // Optional: Set as active
                $this->academicYearModel->update($activeYear['id'], ['status' => 'active']);
            } else {
                log_message('error', 'No academic year available in viewScores.');
                if (in_array($type, ['sumatif', 'final', 'pts'])) {
                    return redirect()->to('admin/academic-years/create')->with('error', 'Belum ada tahun ajaran. Silakan buat terlebih dahulu.');
                }
            }
        }

        log_message('debug', 'Active Year in ViewScores: ' . json_encode($activeYear));

        // DB shortcut
        $db = $this->db;

        if ($type === 'formatif') {
            $method = $p2 ?? 'all';

            $material = $db->table('alur_tujuan_pembelajaran atp')
                ->select('atp.id, atp.lingkup_materi as title, atp.class_id, atp.semester, subjects.name as subject, subjects.id as subject_id, subjects.religion as subject_religion')
                ->join('subjects', 'subjects.id = atp.subject_id')
                ->where('atp.id', $id)
                ->get()
                ->getRowArray();

            if (!$material) {
                return redirect()->back()->with('error', 'Lingkup Materi (ATP) tidak ditemukan.');
            }

            // Ambil class_id dari query string (atau fallback dari ATP material)
            $class_id = $this->request->getGet('class_id');
            if (empty($class_id)) {
                $class_id = $material['class_id'] ?? null;
            }

            $currentClass = null;
            if (!empty($class_id)) {
                $currentClass = $db->table('classes')->where('id', $class_id)->get()->getRowArray();
            }

            // Ambil student IDs untuk kelas yang dipilih (dengan filter agama jika mapel agama)
            $classStudentIds = $this->getClassStudentIds($class_id, $activeYear['id'] ?? null, [
                'name'     => $material['subject'] ?? '',
                'religion' => $material['subject_religion'] ?? '',
            ]);

            // Ambil metode yang tersedia
            $typesQuery = $db->table('material_scores')
                ->select('type')
                ->distinct()
                ->where('material_id', $id);

            if (!empty($classStudentIds)) {
                $typesQuery->whereIn('student_id', $classStudentIds);
            }
            $types = array_column($typesQuery->get()->getResultArray(), 'type');

            if (empty($types)) {
                $allRows = $db->table('material_scores')
                    ->select('type')
                    ->distinct()
                    ->where('material_id', $id)
                    ->get()
                    ->getResultArray();
                $types = array_column($allRows, 'type');
            }

            $builder = $db->table('material_scores ms')
                ->select('ms.*, students.name as student_name')
                ->join('students', 'students.id = ms.student_id')
                ->where('ms.material_id', $id);

            if (!empty($class_id)) {
                if (!empty($classStudentIds)) {
                    $builder->whereIn('ms.student_id', $classStudentIds);
                } else {
                    $builder->where('1 = 0');
                }
            }

            if ($method && $method !== 'all') {
                $builder->where('ms.type', $method);
                $selected_method = $method;
            } else {
                $selected_method = 'all';
            }

            // Urutkan nama siswa dari A-Z, kemudian tipe metode
            $scores = $builder->orderBy('students.name', 'ASC')
                ->orderBy('ms.type', 'ASC')
                ->get()
                ->getResultArray();

            log_message('debug', 'Formatif Scores Count: ' . count($scores));

            $subject = [
                'id' => $material['subject_id'],
                'name' => $material['subject']
            ];

            return view('admin/assessments/view_scores', [
                'type' => $type,
                'material' => $material,
                'subject' => $subject,
                'class_id' => $class_id,
                'currentClass' => $currentClass,
                'types' => $types,
                'selected_method' => $selected_method,
                'scores' => $scores,
                'activeYear' => $activeYear,
                'semester' => $semester,
            ]);
        }

        if ($type === 'sumatif') {
            $semester = $p2 ?? null;
            $method = $p3 ?? null;

            $subject = $db->table('subjects')->where('id', $id)->get()->getRowArray();

            $class_id = $this->request->getGet('class_id');
            if (empty($class_id)) {
                $ta = $db->table('teaching_assignments')
                    ->select('class_id')
                    ->where('subject_id', $id)
                    ->limit(1)
                    ->get()
                    ->getRowArray();
                $class_id = $ta['class_id'] ?? null;
            }

            $currentClass = null;
            if (!empty($class_id)) {
                $currentClass = $db->table('classes')->where('id', $class_id)->get()->getRowArray();
            }

            $classStudentIds = $this->getClassStudentIds($class_id, $activeYear['id'] ?? null, $subject ?: null);

            $typesQuery = $db->table('summative_scores')
                ->select('type')
                ->distinct()
                ->where('subject_id', $id)
                ->where('year_id', $activeYear['id'] ?? 0);

            if ($semester !== null) {
                $typesQuery->where('semester', $semester);
            }
            if (!empty($classStudentIds)) {
                $typesQuery->whereIn('student_id', $classStudentIds);
            }

            $types = array_column($typesQuery->get()->getResultArray(), 'type');

            $builder = $db->table('summative_scores ss')
                ->select('ss.id, ss.student_id, ss.subject_id, ss.year_id, ss.semester, ss.type, ss.score, students.name as student_name')
                ->join('students', 'students.id = ss.student_id', 'left')
                ->where('ss.subject_id', $id)
                ->where('ss.year_id', $activeYear['id']);

            if (!empty($class_id)) {
                if (!empty($classStudentIds)) {
                    $builder->whereIn('ss.student_id', $classStudentIds);
                } else {
                    $builder->where('1 = 0');
                }
            }

            if ($semester !== null) {
                $builder->where('ss.semester', $semester);
            }

            if (!empty($method) && $method !== 'all') {
                $builder->where('ss.type', $method);
                $selected_method = $method;
            } else {
                $selected_method = 'all';
            }

            $scores = $builder->orderBy('students.name', 'ASC')->get()->getResultArray();

            log_message('debug', 'Sumatif Scores Data: ' . json_encode($scores));
            log_message('debug', 'Active Year: ' . json_encode($activeYear));
            log_message('debug', 'Semester: ' . $semester);
            log_message('debug', 'Method: ' . $method);
            log_message('debug', 'Scores Found: ' . count($scores));
            log_message('debug', 'Scores Data: ' . json_encode($scores));

            return view('admin/assessments/view_scores', [
                'type' => $type,
                'subject' => $subject,
                'class_id' => $class_id,
                'currentClass' => $currentClass,
                'semester' => $semester,
                'types' => $types,
                'selected_method' => $selected_method,
                'scores' => $scores,
                'activeYear' => $activeYear,
            ]);
        }


        if ($type === 'final') {
            $subject = $db->table('subjects')->where('id', $id)->get()->getRowArray();
            if (!$subject) {
                return redirect()->back()->with('error', 'Mata pelajaran tidak ditemukan.');
            }

            $classId = $this->request->getGet('class_id');
            if (empty($classId)) {
                $assignment = $db->table('teaching_assignments ta')
                    ->select('ta.class_id')
                    ->where('ta.subject_id', $id)
                    ->where('ta.academic_year_id', $activeYear['id'])
                    ->get()
                    ->getRowArray();
                $classId = $assignment['class_id'] ?? null;
            }

            $currentClass = null;
            if (!empty($classId)) {
                $currentClass = $db->table('classes')->where('id', $classId)->get()->getRowArray();
            }

            $classStudentIds = $this->getClassStudentIds($classId, $activeYear['id'] ?? null, $subject);

            $builder = $db->table('final_exam_scores fs')
                ->select('fs.id, fs.student_id, fs.subject_id, fs.year_id, fs.score, fs.created_at, fs.updated_at, students.name as student_name')
                ->join('students', 'students.id = fs.student_id', 'left')
                ->where('fs.subject_id', $id)
                ->where('fs.year_id', $activeYear['id']);

            if (!empty($classId)) {
                if (!empty($classStudentIds)) {
                    $builder->whereIn('fs.student_id', $classStudentIds);
                } else {
                    $builder->where('1 = 0');
                }
            }

            $scores = $builder->orderBy('students.name', 'ASC')
                ->get()
                ->getResultArray();

            return view('admin/assessments/view_scores', [
                'type' => $type,
                'subject' => $subject,
                'scores' => $scores,
                'selected_method' => null,
                'types' => [],
                'activeYear' => $activeYear,
                'class_id' => $classId,
                'currentClass' => $currentClass,
            ]);
        }

        if ($type === 'pts') {
            // $id = subject_id, $p2 = semester
            $semester = $p2 ?? null;

            $subject = $db->table('subjects')->where('id', $id)->get()->getRowArray();
            if (!$subject) {
                return redirect()->back()->with('error', 'Mata pelajaran tidak ditemukan.');
            }

            $class_id = $this->request->getGet('class_id');
            if (empty($class_id)) {
                $ta = $db->table('teaching_assignments')
                    ->select('class_id')
                    ->where('subject_id', $id)
                    ->where('academic_year_id', $activeYear['id'])
                    ->limit(1)
                    ->get()->getRowArray();
                $class_id = $ta['class_id'] ?? null;
            }

            $currentClass = null;
            if (!empty($class_id)) {
                $currentClass = $db->table('classes')->where('id', $class_id)->get()->getRowArray();
            }

            $classStudentIds = $this->getClassStudentIds($class_id, $activeYear['id'] ?? null, $subject);

            $builder = $db->table('pts_scores ps')
                ->select('ps.id, ps.student_id, ps.subject_id, ps.year_id, ps.semester, ps.score, ps.source, students.name as student_name')
                ->join('students', 'students.id = ps.student_id', 'left')
                ->where('ps.subject_id', $id)
                ->where('ps.year_id', $activeYear['id']);

            if ($semester !== null) {
                $builder->where('ps.semester', $semester);
            }
            if (!empty($class_id)) {
                if (!empty($classStudentIds)) {
                    $builder->whereIn('ps.student_id', $classStudentIds);
                } else {
                    $builder->where('1 = 0');
                }
            }

            $scores = $builder->orderBy('students.name', 'ASC')->get()->getResultArray();

            return view('admin/assessments/view_scores', [
                'type' => $type,
                'subject' => $subject,
                'scores' => $scores,
                'selected_method' => null,
                'types' => [],
                'semester' => $semester,
                'activeYear' => $activeYear,
                'class_id' => $class_id,
                'currentClass' => $currentClass,
            ]);
        }

        return redirect()->back()->with('error', 'Tipe penilaian belum didukung.');
    }

    /**
     * Halaman daftar status PTS per semester + aksi input.
     */
    public function ptsList($classId, $subjectId)
    {
        $activeYear = $this->academicYearModel->getActiveYear();
        if (!$activeYear) {
            return redirect()->to('admin/academic-years')->with('error', 'Belum ada tahun ajaran aktif.');
        }

        $class = $this->db->table('classes')->where('id', $classId)->get()->getRowArray();
        $subject = $this->db->table('subjects')->where('id', $subjectId)->get()->getRowArray();
        if (!$class || !$subject) {
            return redirect()->back()->with('error', 'Kelas atau Mata Pelajaran tidak ditemukan.');
        }

        // Ambil ID siswa kelas ini agar status nilai terisi spesifik untuk kelas & agama mapel yang dipilih
        $classStudentIds = $this->getClassStudentIds($classId, $activeYear['id'], $subject);

        // Status terisi per semester (1 & 2)
        $status = [];
        foreach (['1', '2'] as $sem) {
            if (empty($classStudentIds)) {
                $status[$sem] = ['jumlah' => 0, 'siswa_terisi' => 0];
                continue;
            }

            $info = $this->db->table('pts_scores')
                ->select('COUNT(id) as jumlah, COUNT(DISTINCT student_id) as siswa_terisi')
                ->where('subject_id', $subjectId)
                ->where('year_id', $activeYear['id'])
                ->where('semester', $sem)
                ->where('score IS NOT NULL')
                ->whereIn('student_id', $classStudentIds)
                ->get()->getRowArray();
            $status[$sem] = $info;
        }

        return view('admin/assessments/pts_list', [
            'class'     => $class,
            'subject'   => $subject,
            'classId'   => $classId,
            'subjectId' => $subjectId,
            'status'    => $status,
            'activeYear' => $activeYear,
        ]);
    }

    public function store()
    {
        $data = $this->request->getPost();
        $type = $data['type'] ?? null;
        $userId = session()->get('user')['id'] ?? null;

        if (empty($type)) {
            return redirect()->back()->with('error', 'Tipe penilaian tidak diketahui.');
        }

        // Normalisasi daftar nilai. Bila form tidak mengirim 'scores' (mis. tidak ada
        // siswa atau semua input kosong), jadikan array kosong agar tidak error.
        $scores = $data['scores'] ?? [];
        if (!is_array($scores)) {
            $scores = [];
        }
        if (empty($scores)) {
            return redirect()->back()->withInput()
                ->with('error', 'Tidak ada nilai yang diisi. Masukkan minimal satu nilai.');
        }

        $this->db->transStart();

        // =================== FORMATIF ===================
        if ($type === 'formatif') {
            $materialId = $data['material_id'] ?? null;
            $method     = $data['method'] ?? null;

            if (empty($materialId) || empty($method)) {
                return redirect()->back()->withInput()
                    ->with('error', 'Materi atau metode penilaian tidak valid.');
            }

            $model = new MaterialScoresModel();

            foreach ($scores as $studentId => $score) {
                if ($score === '' || $score === null)
                    continue;

                $existing = $this->db->table('material_scores')
                    ->where('student_id', $studentId)
                    ->where('material_id', $materialId)
                    ->where('type', $method)
                    ->get()
                    ->getRowArray();

                $insertData = [
                    'student_id' => $studentId,
                    'material_id' => $materialId,
                    'type' => $method,
                    'score' => (int) $score,
                    'created_by' => $userId,
                ];

                if ($existing) {
                    $model->update($existing['id'], $insertData);
                } else {
                    $model->insert($insertData);
                }
            }

            $classIdForRedirect = $data['class_id'] ?? '';
            $redirect = site_url("admin/assessments/viewScores/formatif/{$materialId}/{$method}" . ($classIdForRedirect ? "?class_id={$classIdForRedirect}" : ""));
        }

        // =================== SUMATIF ===================
        elseif ($type === 'sumatif') {
            $semester = (int) ($data['semester'] ?? 0);
            $method = $data['method'] ?? null;
            $yearId = (int) ($data['year_id'] ?? 0);

            if (!$semester || !$method || !$yearId) {
                return redirect()->back()->with('error', 'Semester, metode, atau tahun ajaran tidak valid.');
            }

            foreach ($scores as $studentId => $score) {
                if ($score === '' || $score === null)
                    continue;

                $existing = $this->db->table('summative_scores')
                    ->where('student_id', $studentId)
                    ->where('subject_id', $data['subject_id'])
                    ->where('semester', $semester)
                    ->where('year_id', $yearId)
                    ->where('type', $method)
                    ->get()
                    ->getRowArray();

                $insertData = [
                    'student_id' => $studentId,
                    'subject_id' => $data['subject_id'],
                    'semester' => $semester,
                    'year_id' => $yearId,
                    'type' => $method,
                    'score' => (int) $score,
                ];

                if ($existing) {
                    $this->db->table('summative_scores')->update($insertData, ['id' => $existing['id']]);
                } else {
                    $this->db->table('summative_scores')->insert($insertData);
                }
            }

            $classIdForRedirect = $data['class_id'] ?? '';
            $redirect = site_url("admin/assessments/viewScores/sumatif/{$data['subject_id']}/{$semester}/{$method}" . ($classIdForRedirect ? "?class_id={$classIdForRedirect}" : ""));
        }

        // =================== FINAL ===================
        elseif ($type === 'final') {
            $yearId = (int) ($data['year_id'] ?? 0);

            if (!$yearId) {
                return redirect()->back()->with('error', 'Tahun ajaran tidak valid.');
            }

            foreach ($scores as $studentId => $score) {
                if ($score === '' || $score === null)
                    continue;

                $existing = $this->db->table('final_exam_scores')
                    ->where('student_id', $studentId)
                    ->where('subject_id', $data['subject_id'])
                    ->where('year_id', $yearId)
                    ->get()
                    ->getRowArray();

                $insertData = [
                    'student_id' => $studentId,
                    'subject_id' => $data['subject_id'],
                    'year_id' => $yearId,
                    'score' => (int) $score,
                ];

                if ($existing) {
                    $this->db->table('final_exam_scores')
                        ->update($insertData, ['id' => $existing['id']]);
                } else {
                    $this->db->table('final_exam_scores')
                        ->insert($insertData);
                }
            }

            $classIdForRedirect = $data['class_id'] ?? '';
            $redirect = site_url("admin/assessments/viewScores/final/{$data['subject_id']}" . ($classIdForRedirect ? "?class_id={$classIdForRedirect}" : ""));
        }

        // =================== PTS (Penilaian Tengah Semester) ===================
        // Disimpan di pts_scores — TERPISAH, tidak masuk perhitungan rapor akhir.
        elseif ($type === 'pts') {
            $semester = (int) ($data['semester'] ?? 0);
            $yearId   = (int) ($data['year_id'] ?? 0);

            if (!$semester || !$yearId) {
                return redirect()->back()->with('error', 'Semester atau tahun ajaran tidak valid.');
            }

            foreach ($scores as $studentId => $score) {
                if ($score === '' || $score === null)
                    continue;

                $existing = $this->db->table('pts_scores')
                    ->where('student_id', $studentId)
                    ->where('subject_id', $data['subject_id'])
                    ->where('year_id', $yearId)
                    ->where('semester', $semester)
                    ->get()
                    ->getRowArray();

                $insertData = [
                    'student_id' => $studentId,
                    'subject_id' => $data['subject_id'],
                    'year_id'    => $yearId,
                    'semester'   => $semester,
                    'score'      => (float) $score,
                    'source'     => 'manual',
                    'created_by' => $userId,
                ];

                if ($existing) {
                    $this->db->table('pts_scores')->update($insertData, ['id' => $existing['id']]);
                } else {
                    $this->db->table('pts_scores')->insert($insertData);
                }
            }

            $classIdForRedirect = $data['class_id'] ?? '';
            $redirect = site_url("admin/assessments/viewScores/pts/{$data['subject_id']}/{$semester}" . ($classIdForRedirect ? "?class_id={$classIdForRedirect}" : ""));
        } else {
            return redirect()->back()->with('error', 'Tipe penilaian tidak didukung.');
        }

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menyimpan nilai.');
        }

        // ── Notifikasi nilai masuk: kirim ke setiap siswa yang dinilai ───────
        try {
            // Ambil nama mapel
            $subjectId   = $data['subject_id'] ?? null;
            $subjectName = $subjectId
                ? ($this->db->table('subjects')->select('name')->where('id', $subjectId)->get()->getRowArray()['name'] ?? 'Mata Pelajaran')
                : 'Mata Pelajaran';

            // Tentukan label tipe penilaian
            $typeLabel = match ($type) {
                'formatif' => 'Formatif',
                'sumatif'  => 'Sumatif',
                'final'    => 'Ujian Akhir',
                'pts'      => 'PTS',
                default    => 'Nilai',
            };

            // Kumpulkan user_id dari student_id yang punya nilai (tidak kosong)
            $studentIds = [];
            foreach ($scores as $studentId => $score) {
                if ($score !== '' && $score !== null) {
                    $studentIds[] = (int) $studentId;
                }
            }

            if (!empty($studentIds)) {
                // Resolusi user_id dari student_id via tabel students → users
                $userRows = $this->db->table('students s')
                    ->select('u.id as user_id')
                    ->join('users u', 'u.id = s.user_id', 'left')
                    ->whereIn('s.id', $studentIds)
                    ->where('u.id IS NOT NULL')
                    ->where('u.is_active', 1)
                    ->get()->getResultArray();

                $userIds = array_column($userRows, 'user_id');

                if (!empty($userIds)) {
                    notify_users(
                        $userIds,
                        'nilai_masuk',
                        "Nilai {$typeLabel} Masuk: {$subjectName}",
                        "Guru telah memasukkan nilai {$typeLabel} untuk mata pelajaran {$subjectName}.",
                        base_url('siswa/grades')
                    );
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', '[Assessment::store] Notifikasi gagal: ' . $e->getMessage());
        }
        // ─────────────────────────────────────────────────────────────────────

        return redirect()->to($redirect)->with('success', 'Nilai berhasil disimpan.');
    }



    /**
     * Helper method untuk build redirect URL (opsional, bisa inline jika tidak mau)
     */
    private function buildRedirectUrl($type, $data)
    {
        switch ($type) {
            case 'formatif':
                return site_url("admin/assessments/viewScores/formatif/{$data['material_id']}/{$data['method']}");
            case 'sumatif':
                return site_url("admin/assessments/viewScores/sumatif/{$data['subject_id']}/{$data['semester']}/{$data['method']}");
            case 'final':
                return site_url("admin/assessments/viewScores/final/{$data['subject_id']}/{$data['semester']}");
            default:
                return site_url('admin/assessments');
        }
    }


    public function edit($id, $type)
    {
        // Tentukan model sesuai tipe
        if ($type === 'formatif') {
            $model = new MaterialScoresModel();
        } elseif ($type === 'sumatif') {
            $model = new SummativeScoresModel();
        } elseif ($type === 'final') {
            $model = new FinalExamScoresModel();
        } elseif ($type === 'pts') {
            $model = new \App\Models\PtsScoreModel();
        } else {
            throw new \CodeIgniter\Exceptions\PageNotFoundException("Tipe penilaian tidak dikenali");
        }

        // Ambil score
        $score = $model->find($id);
        if (!$score) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException("Data nilai tidak ditemukan");
        }

        // Ambil data siswa
        $student = $this->studentModel->find($score['student_id']);

        // Ambil materi/mapel sesuai tipe
        if ($type === 'formatif') {
            $material = $this->db->table('alur_tujuan_pembelajaran')
                ->select('id, lingkup_materi as title')
                ->where('id', $score['material_id'])
                ->get()->getRowArray();
        } else {
            // Untuk sumatif, final, pts → pakai data mapel
            $material = $this->db->table('subjects')
                ->where('id', $score['subject_id'])
                ->get()->getRowArray();
            if ($type === 'sumatif') {
                $material['title'] = 'Sumatif';
            } elseif ($type === 'final') {
                $material['title'] = 'Ujian Akhir';
            } elseif ($type === 'pts') {
                $material['title'] = 'Penilaian Tengah Semester (PTS)';
            }
        }

        // Ambil redirect_url dari query (konsisten)
        $redirectUrl = $this->request->getGet('redirect_url');
        if (empty($redirectUrl)) {
            // fallback: kembalikan ke daftar penilaian jika kosong
            if ($type === 'formatif') {
                $redirectUrl = site_url("admin/assessments/viewScores/formatif/{$score['material_id']}/{$score['type']}");
            } elseif ($type === 'sumatif') {
                $redirectUrl = site_url("admin/assessments/viewScores/sumatif/{$score['subject_id']}/{$score['semester']}/{$score['type']}");
            } elseif ($type === 'pts') {
                $redirectUrl = site_url("admin/assessments/viewScores/pts/{$score['subject_id']}/{$score['semester']}");
            } else {
                $redirectUrl = site_url("admin/assessments/viewScores/final/{$score['subject_id']}/{$score['semester']}");
            }
        }

        return view('admin/assessments/edit_form', [
            'score' => $score,
            'student' => $student,
            'type' => $type,
            'material' => $material,
            'redirect_url' => $redirectUrl
        ]);
    }


    public function update($id, $type)
    {
        $post = $this->request->getPost();
        $redirectUrlRaw = $post['redirect_url'] ?? '';

        // decode jika dikirim urlencode
        $redirectUrl = $redirectUrlRaw ? urldecode($redirectUrlRaw) : '';

        // Sanitasi: terima hanya URL internal (site_url prefix) atau path yang diawali '/'
        $siteBase = rtrim(site_url(), '/'); // e.g. https://example.com
        $validRedirect = '';

        if (!empty($redirectUrl)) {
            // jika full URL dan berawalan site base -> valid
            if (stripos($redirectUrl, $siteBase) === 0) {
                $validRedirect = $redirectUrl;
            } elseif (strpos($redirectUrl, '/') === 0) {
                // jika path relatif ("/admin/assessments/..")
                $validRedirect = $siteBase . $redirectUrl;
            } else {
                // jika redirectUrl nampak bukan internal, ignore
                $validRedirect = '';
            }
        }

        // fallback jika tidak valid
        if (empty($validRedirect)) {
            // jika ingin kembali ke halaman viewScores default, coba bangun dari data post
            if ($type === 'formatif' && !empty($post['material_id']) && !empty($post['method'])) {
                $validRedirect = site_url("admin/assessments/viewScores/formatif/{$post['material_id']}/{$post['method']}");
            } else {
                // default fallback ke daftar penilaian
                $validRedirect = site_url('admin/assessments');
            }
        }

        // Pilih model sesuai tipe
        if ($type === 'formatif') {
            $model = new MaterialScoresModel();
        } elseif ($type === 'sumatif') {
            $model = new SummativeScoresModel();
        } elseif ($type === 'final') {
            $model = new FinalExamScoresModel();
        } elseif ($type === 'pts') {
            $model = new \App\Models\PtsScoreModel();
        } else {
            return redirect()->to($validRedirect)->with('error', 'Tipe penilaian tidak valid.');
        }

        // Update record (pastikan field 'score' ada di form)
        $score = (int) ($post['score'] ?? 0);
        $model->update($id, [
            'score' => $score,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to($validRedirect)->with('success', 'Nilai berhasil diperbarui.');
    }

    public function deleteBatch($type, $id, $p2 = null, $p3 = null)
    {
        $year = $this->academicYearModel->getActiveYear();
        $classId = $this->request->getGet('class_id');

        $classStudentIds = [];
        if (!empty($classId)) {
            $studentQuery = $this->db->table('students')
                ->distinct()
                ->select('students.id')
                ->join('student_records sr', 'sr.student_id = students.id AND sr.status = "aktif"', 'left')
                ->groupStart()
                    ->where('sr.class_id', $classId)
                    ->orWhere('students.class_id', $classId)
                ->groupEnd();

            if (!empty($year['id'])) {
                $studentQuery->groupStart()
                    ->where('sr.academic_year_id', $year['id'])
                    ->orWhere('sr.academic_year_id IS NULL')
                ->groupEnd();
            }
            $classStudentIds = array_column($studentQuery->get()->getResultArray(), 'id');
        }

        if ($type === 'formatif') {
            $materialId = $id;
            $method = $p2;

            $builder = $this->db->table('material_scores')
                ->where('material_id', $materialId);

            if ($method !== 'all') {
                $builder->where('type', $method);
            }

            if (!empty($classId)) {
                if (!empty($classStudentIds)) {
                    $builder->whereIn('student_id', $classStudentIds);
                } else {
                    $builder->where('1 = 0');
                }
            }

            $builder->delete();

            $redirectUrl = "admin/assessments/viewScores/formatif/{$materialId}/{$method}";
            if (!empty($classId)) {
                $redirectUrl .= "?class_id={$classId}";
            }

            return redirect()->to($redirectUrl)
                ->with('success', 'Semua nilai formatif berhasil dihapus.');

        } elseif ($type === 'sumatif') {
            $subjectId = $id;
            $semester = $p2;
            $method = $p3;

            $builder = $this->db->table('summative_scores')
                ->where('subject_id', $subjectId)
                ->where('year_id', $year['id'] ?? 0)
                ->where('semester', $semester)
                ->where('type', $method);

            if (!empty($classId)) {
                if (!empty($classStudentIds)) {
                    $builder->whereIn('student_id', $classStudentIds);
                } else {
                    $builder->where('1 = 0');
                }
            }

            $builder->delete();

            $redirectUrl = "admin/assessments/viewScores/sumatif/{$subjectId}/{$semester}/{$method}";
            if (!empty($classId)) {
                $redirectUrl .= "?class_id={$classId}";
            }

            return redirect()->to($redirectUrl)
                ->with('success', 'Semua nilai sumatif berhasil dihapus.');

        } elseif ($type === 'final') {
            $subjectId = $id;
            $semester = $p2;

            $builder = $this->db->table('final_exam_scores')
                ->where('subject_id', $subjectId)
                ->where('year_id', $year['id'] ?? 0)
                ->where('semester', $semester);

            if (!empty($classId)) {
                if (!empty($classStudentIds)) {
                    $builder->whereIn('student_id', $classStudentIds);
                } else {
                    $builder->where('1 = 0');
                }
            }

            $builder->delete();

            $redirectUrl = "admin/assessments/viewScores/final/{$subjectId}/{$semester}";
            if (!empty($classId)) {
                $redirectUrl .= "?class_id={$classId}";
            }

            return redirect()->to($redirectUrl)
                ->with('success', 'Semua nilai ujian akhir berhasil dihapus.');

        } elseif ($type === 'pts') {
            $subjectId = $id;
            $semester = $p2;

            $builder = $this->db->table('pts_scores')
                ->where('subject_id', $subjectId)
                ->where('year_id', $year['id'] ?? 0)
                ->where('semester', $semester);

            if (!empty($classId)) {
                if (!empty($classStudentIds)) {
                    $builder->whereIn('student_id', $classStudentIds);
                } else {
                    $builder->where('1 = 0');
                }
            }

            $builder->delete();

            $redirectUrl = "admin/assessments/viewScores/pts/{$subjectId}/{$semester}";
            if (!empty($classId)) {
                $redirectUrl .= "?class_id={$classId}";
            }

            return redirect()->to($redirectUrl)
                ->with('success', 'Semua nilai PTS berhasil dihapus.');
        }

        return redirect()->back()->with('error', 'Jenis penilaian tidak valid.');
    }


    /**
     * Petakan tipe penilaian ke nama tabel skor di database.
     */
    private function resolveScoreTable(string $type): ?string
    {
        $map = [
            'formatif' => 'material_scores',
            'sumatif'  => 'summative_scores',
            'final'    => 'final_exam_scores',
            'pts'      => 'pts_scores',
        ];

        return $map[$type] ?? null;
    }

    /**
     * Validasi URL redirect internal agar aman dari open redirect.
     */
    private function resolveValidRedirect(?string $redirectUrl): string
    {
        if (empty($redirectUrl)) {
            return '';
        }

        $siteBase = rtrim(site_url(), '/');
        if (stripos($redirectUrl, $siteBase) === 0) {
            return $redirectUrl;
        }
        if (strpos($redirectUrl, '/') === 0) {
            return $siteBase . $redirectUrl;
        }

        return '';
    }

    /**
     * Filter daftar ID skor agar guru hanya dapat menghapus nilai pada mata pelajaran yang diampunya.
     *
     * @param string $type
     * @param array  $ids
     * @return array
     */
    private function filterAuthorizedScoreIds(string $type, array $ids): array
    {
        helper('cbt');
        $ctx = get_cbt_user_context();
        if (!in_array($ctx['role_id'], [1, 2, 3], true)) {
            return [];
        }

        if (!$ctx['is_teacher']) {
            return $ids;
        }

        if (empty($ctx['teacher_id']) || empty($ids)) {
            return [];
        }

        $activeYear = $this->academicYearModel->getActiveYear();
        $taQuery    = $this->db->table('teaching_assignments')
            ->distinct()
            ->select('subject_id')
            ->where('teacher_id', $ctx['teacher_id']);
        if (!empty($activeYear['id'])) {
            $taQuery->where('academic_year_id', $activeYear['id']);
        }
        $allowedSubjects = array_map('intval', array_column($taQuery->get()->getResultArray(), 'subject_id'));
        if (empty($allowedSubjects)) {
            return [];
        }

        if ($type === 'formatif') {
            $rows = $this->db->table('material_scores ms')
                ->select('ms.id')
                ->join('alur_tujuan_pembelajaran atp', 'atp.id = ms.material_id')
                ->whereIn('ms.id', $ids)
                ->whereIn('atp.subject_id', $allowedSubjects)
                ->get()->getResultArray();
            return array_map('intval', array_column($rows, 'id'));
        }

        $table = $this->resolveScoreTable($type);
        if (!$table) {
            return [];
        }

        $rows = $this->db->table($table)
            ->select('id')
            ->whereIn('id', $ids)
            ->whereIn('subject_id', $allowedSubjects)
            ->get()->getResultArray();

        return array_map('intval', array_column($rows, 'id'));
    }

    public function deleteOne($id, $type)
    {
        $table = $this->resolveScoreTable((string) $type);
        if (!$table) {
            return redirect()->back()->with('error', 'Jenis penilaian tidak valid.');
        }

        $id = (int) $id;
        if ($id <= 0) {
            return redirect()->back()->with('error', 'ID nilai tidak valid.');
        }

        $authorizedIds = $this->filterAuthorizedScoreIds((string) $type, [$id]);
        if (empty($authorizedIds)) {
            return redirect()->back()->with('error', 'Anda tidak memiliki akses atau data nilai tidak ditemukan.');
        }

        // Hapus baris nilai secara langsung (kolom score di material_scores/summative_scores/final_exam_scores bertipe NOT NULL)
        $this->db->table($table)
            ->where('id', $id)
            ->delete();

        $validRedirect = $this->resolveValidRedirect($this->request->getPost('redirect_url'));
        if (!empty($validRedirect)) {
            return redirect()->to($validRedirect)->with('success', 'Nilai siswa berhasil dihapus.');
        }

        return redirect()->back()->with('success', 'Nilai siswa berhasil dihapus.');
    }

    /**
     * Hapus masal (pilih banyak) nilai siswa berdasarkan daftar ID.
     */
    public function deleteSelected($type)
    {
        $ids = $this->request->getPost('ids');
        $redirectUrl = $this->request->getPost('redirect_url');

        if (empty($ids) || !is_array($ids)) {
            return redirect()->back()->with('error', 'Tidak ada data nilai yang dipilih untuk dihapus.');
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($ids)) {
            return redirect()->back()->with('error', 'Pilihan nilai tidak valid.');
        }

        $table = $this->resolveScoreTable((string) $type);
        if (!$table) {
            return redirect()->back()->with('error', 'Jenis penilaian tidak valid.');
        }

        $authorizedIds = $this->filterAuthorizedScoreIds((string) $type, $ids);
        if (empty($authorizedIds)) {
            return redirect()->back()->with('error', 'Anda tidak memiliki akses untuk menghapus nilai terpilih.');
        }

        $this->db->table($table)
            ->whereIn('id', $authorizedIds)
            ->delete();

        $count = count($authorizedIds);
        $message = "Berhasil menghapus {$count} nilai siswa terpilih.";

        $validRedirect = $this->resolveValidRedirect($redirectUrl);
        if (!empty($validRedirect)) {
            return redirect()->to($validRedirect)->with('success', $message);
        }

        return redirect()->back()->with('success', $message);
    }


    public function sumatifList($classId, $subjectId)
    {
        // Pastikan tahun ajaran aktif
        $activeYear = $this->academicYearModel->getActiveYear();
        if (!$activeYear) {
            $activeYear = $this->academicYearModel->orderBy('id', 'DESC')->first();
            if ($activeYear) {
                $this->academicYearModel->update($activeYear['id'], ['is_active' => 1]);
            } else {
                return redirect()->to('admin/academic-years/create')
                    ->with('error', 'Belum ada tahun ajaran. Silakan buat terlebih dahulu.');
            }
        }

        // Ambil info kelas & mapel
        $class = $this->db->table('classes')->where('id', $classId)->get()->getRowArray();
        $subject = $this->db->table('subjects')->where('id', $subjectId)->get()->getRowArray();

        if (!$class || !$subject) {
            return redirect()->to('admin/assessments')->with('error', 'Kelas atau Mata Pelajaran tidak ditemukan.');
        }

        $classStudentIds = $this->getClassStudentIds($classId, $activeYear['id'], $subject);

        // Hitung status nilai per semester dan metode
        $status = [];
        foreach ([1, 2] as $sem) {
            foreach (['tulis', 'penugasan'] as $method) {
                if (empty($classStudentIds)) {
                    $status[$sem][$method] = 0;
                    continue;
                }
                $jumlah = $this->db->table('summative_scores')
                    ->where('subject_id', $subjectId)
                    ->where('year_id', $activeYear['id'])
                    ->where('semester', $sem)
                    ->where('type', $method)
                    ->where('score IS NOT NULL')
                    ->whereIn('student_id', $classStudentIds)
                    ->countAllResults();

                $status[$sem][$method] = $jumlah;
            }
        }

        return view('admin/assessments/sumatif_list', [
            'class' => $class,
            'subject' => $subject,
            'status' => $status,
            'classId' => $classId,
            'subjectId' => $subjectId,
            'activeYear' => $activeYear,
        ]);
    }

    public function finalList($classId, $subjectId)
    {
        $activeYear = $this->academicYearModel->getActiveYear();

        if (!$activeYear) {
            return redirect()->to('admin/academic-years')->with('error', 'Belum ada tahun ajaran aktif.');
        }

        // Ambil data kelas
        $class = $this->db->table('classes')->where('id', $classId)->get()->getRowArray();
        if (!$class) {
            return redirect()->back()->with('error', 'Kelas tidak ditemukan.');
        }

        // Ambil level tertinggi dari tabel classes
        $maxLevel = $this->db->table('classes')->selectMax('level')->get()->getRowArray();
        $finalLevel = $maxLevel ? ($maxLevel['level'] ?? null) : null;

        // Validasi: hanya kelas dengan level tertinggi
        if ($class['level'] != $finalLevel) {
            return redirect()->to('admin/assessments')
                ->with('error', 'Penilaian final hanya untuk kelas akhir (level ' . $finalLevel . ').');
        }

        $subject = $this->db->table('subjects')->where('id', $subjectId)->get()->getRowArray();

        $classStudentIds = $this->getClassStudentIds($classId, $activeYear['id'], $subject ?: null);

        if (!empty($classStudentIds)) {
            $info = $this->db->table('final_exam_scores fs')
                ->select('COUNT(fs.id) as jumlah, COUNT(DISTINCT fs.student_id) as siswa_terisi')
                ->where('fs.subject_id', $subjectId)
                ->where('fs.year_id', $activeYear['id'])
                ->where('fs.score IS NOT NULL')
                ->whereIn('fs.student_id', $classStudentIds)
                ->get()
                ->getRowArray();
        } else {
            $info = ['jumlah' => 0, 'siswa_terisi' => 0];
        }

        return view('admin/assessments/final_list', [
            'class' => $class,
            'subject' => $subject,
            'classId' => $classId,
            'subjectId' => $subjectId,
            'status' => $info,
        ]);
    }

    /**
     * Helper untuk mengambil ID seluruh siswa aktif di suatu kelas pada tahun ajaran tertentu,
     * dengan filter opsional berdasarkan agama mata pelajaran.
     */
    private function getClassStudentIds($classId, $academicYearId = null, ?array $subject = null): array
    {
        if (empty($classId)) {
            return [];
        }

        $studentQuery = $this->db->table('students')
            ->distinct()->select('students.id, students.religion')
            ->join('student_records sr', 'sr.student_id = students.id AND sr.status = "aktif"', 'left')
            ->groupStart()
                ->where('sr.class_id', $classId)
                ->orWhere('students.class_id', $classId)
            ->groupEnd();

        if (!empty($academicYearId)) {
            $studentQuery->groupStart()
                ->where('sr.academic_year_id', $academicYearId)
                ->orWhere('sr.academic_year_id IS NULL')
            ->groupEnd();
        }

        $students = $studentQuery->get()->getResultArray();
        if ($subject !== null) {
            $students = filter_students_by_subject_religion($students, $subject);
        }

        return array_column($students, 'id');
    }

    /**
     * Tentukan aksi penggabungan/pemindahan satu baris nilai sumatif agar tidak terjadi duplikasi.
     *
     * @param float|null $sourceScore
     * @param array|null $targetRow
     * @param string     $conflictPolicy keep_higher|overwrite|skip
     * @return array
     */
    public static function resolveSumatifConflictAction(?float $sourceScore, ?array $targetRow, string $conflictPolicy = 'keep_higher'): array
    {
        if ($sourceScore === null) {
            return ['action' => 'delete_source_only'];
        }

        if ($targetRow === null) {
            return ['action' => 'retype_source'];
        }

        $targetScore = ($targetRow['score'] !== null && $targetRow['score'] !== '')
            ? (float) $targetRow['score']
            : null;

        if ($targetScore === null) {
            return ['action' => 'merge_into_target', 'score' => $sourceScore];
        }

        if ($conflictPolicy === 'skip') {
            return ['action' => 'skip'];
        }

        if ($conflictPolicy === 'overwrite') {
            return ['action' => 'merge_into_target', 'score' => $sourceScore];
        }

        return ['action' => 'merge_into_target', 'score' => max($sourceScore, $targetScore)];
    }

    /**
     * Pindahkan metode nilai sumatif ('penugasan' <-> 'tulis') secara aman (anti-duplikat & berbasis transaksi).
     */
    public function moveSumatifMethod(int $subjectId, int $semester)
    {
        helper('cbt');

        $ctx = get_cbt_user_context();
        if (!in_array($ctx['role_id'], [1, 2, 3], true)) {
            return redirect()->to('/dashboard')->with('error', 'Anda tidak memiliki akses.');
        }

        if ($subjectId <= 0 || !in_array($semester, [1, 2], true)) {
            return redirect()->back()->with('error', 'Parameter mata pelajaran atau semester tidak valid.');
        }

        $activeYear = $this->academicYearModel->getActiveYear();
        if (!$activeYear) {
            return redirect()->back()->with('error', 'Tahun ajaran aktif tidak ditemukan.');
        }

        $subject = $this->db->table('subjects')->where('id', $subjectId)->get()->getRowArray();
        if (!$subject) {
            return redirect()->back()->with('error', 'Mata pelajaran tidak ditemukan.');
        }

        $classId        = (int) $this->request->getPost('class_id');
        $targetMethod   = strtolower(trim((string) $this->request->getPost('target_method')));
        $sourceMethod   = strtolower(trim((string) $this->request->getPost('source_method')));
        $conflictPolicy = strtolower(trim((string) ($this->request->getPost('conflict_policy') ?: 'keep_higher')));
        $rawIds         = $this->request->getPost('ids');

        if (!in_array($targetMethod, ['tulis', 'penugasan'], true)) {
            return redirect()->back()->with('error', 'Metode tujuan tidak valid.');
        }
        if ($sourceMethod !== '' && $sourceMethod === $targetMethod) {
            return redirect()->back()->with('error', 'Metode asal dan tujuan tidak boleh sama.');
        }
        if (!in_array($conflictPolicy, ['keep_higher', 'overwrite', 'skip'], true)) {
            $conflictPolicy = 'keep_higher';
        }

        if ($classId <= 0) {
            return redirect()->back()->with('error', 'Kelas tidak ditemukan.');
        }

        // Validasi IDOR untuk Guru: pastikan guru mengampu kelas & mapel di tahun ajaran aktif
        if ($ctx['is_teacher']) {
            if (empty($ctx['teacher_id'])) {
                return redirect()->back()->with('error', 'Profil guru tidak ditemukan.');
            }
            $hasAccess = $this->db->table('teaching_assignments')
                ->where('teacher_id', $ctx['teacher_id'])
                ->where('class_id', $classId)
                ->where('subject_id', $subjectId)
                ->where('academic_year_id', $activeYear['id'])
                ->countAllResults();
            if ($hasAccess <= 0) {
                return redirect()->back()->with('error', 'Anda tidak memiliki akses untuk mengubah nilai kelas/mapel ini.');
            }
        }

        $classStudentIds = $this->getClassStudentIds($classId, $activeYear['id'], $subject);
        if (empty($classStudentIds)) {
            return redirect()->back()->with('error', 'Tidak ada siswa aktif yang sesuai di kelas ini.');
        }

        $sourceBuilder = $this->db->table('summative_scores')
            ->where('subject_id', $subjectId)
            ->where('year_id', $activeYear['id'])
            ->where('semester', $semester)
            ->whereIn('student_id', $classStudentIds)
            ->where('type !=', $targetMethod);

        if (in_array($sourceMethod, ['tulis', 'penugasan'], true)) {
            $sourceBuilder->where('type', $sourceMethod);
        }

        if (is_array($rawIds) && !empty($rawIds)) {
            $selectedIds = array_values(array_filter(array_map('intval', $rawIds)));
            if (empty($selectedIds)) {
                return redirect()->back()->with('error', 'Tidak ada nilai valid yang dipilih.');
            }
            $sourceBuilder->whereIn('id', $selectedIds);
        }

        $sourceRows = $sourceBuilder->get()->getResultArray();
        if (empty($sourceRows)) {
            return redirect()->back()->with('info', 'Tidak ada nilai sumatif yang perlu dipindahkan ke ' . ucfirst($targetMethod) . '.');
        }

        $sourceStudentIds = array_values(array_unique(array_column($sourceRows, 'student_id')));
        $existingTargetsRaw = $this->db->table('summative_scores')
            ->where('subject_id', $subjectId)
            ->where('year_id', $activeYear['id'])
            ->where('semester', $semester)
            ->where('type', $targetMethod)
            ->whereIn('student_id', $sourceStudentIds)
            ->get()->getResultArray();

        $existingTargetMap = [];
        foreach ($existingTargetsRaw as $tr) {
            $existingTargetMap[(int) $tr['student_id']] = $tr;
        }

        $moved   = 0;
        $merged  = 0;
        $skipped = 0;
        $cleaned = 0;

        $hasUpdatedAt = $this->db->fieldExists('updated_at', 'summative_scores');

        $this->db->transStart();

        foreach ($sourceRows as $src) {
            $sid         = (int) $src['student_id'];
            $sourceScore = ($src['score'] !== null && $src['score'] !== '') ? (float) $src['score'] : null;
            $targetRow   = $existingTargetMap[$sid] ?? null;

            $decision = self::resolveSumatifConflictAction($sourceScore, $targetRow, $conflictPolicy);

            if ($decision['action'] === 'delete_source_only') {
                $this->db->table('summative_scores')->where('id', $src['id'])->delete();
                $cleaned++;
            } elseif ($decision['action'] === 'retype_source') {
                $upd = ['type' => $targetMethod];
                if ($hasUpdatedAt) {
                    $upd['updated_at'] = date('Y-m-d H:i:s');
                }
                $this->db->table('summative_scores')->where('id', $src['id'])->update($upd);
                // Catat ke map agar bila ada duplikat sumber di DB, baris berikutnya ikut merge
                $existingTargetMap[$sid] = [
                    'id'    => $src['id'],
                    'score' => $sourceScore,
                ];
                $moved++;
            } elseif ($decision['action'] === 'merge_into_target') {
                $upd = ['score' => $decision['score']];
                if ($hasUpdatedAt) {
                    $upd['updated_at'] = date('Y-m-d H:i:s');
                }
                $this->db->table('summative_scores')->where('id', $targetRow['id'])->update($upd);
                $this->db->table('summative_scores')->where('id', $src['id'])->delete();
                $existingTargetMap[$sid]['score'] = $decision['score'];
                $merged++;
            } else {
                $skipped++;
            }
        }

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return redirect()->back()->with('error', 'Gagal memindahkan metode nilai sumatif.');
        }

        $parts = [];
        if ($moved > 0)   $parts[] = "{$moved} dipindahkan";
        if ($merged > 0)  $parts[] = "{$merged} digabungkan";
        if ($skipped > 0) $parts[] = "{$skipped} dilewati";
        if ($cleaned > 0) $parts[] = "{$cleaned} baris kosong dibersihkan";

        $summary = !empty($parts) ? implode(', ', $parts) : 'tidak ada perubahan';
        $targetUrl = "admin/assessments/viewScores/sumatif/{$subjectId}/{$semester}/{$targetMethod}?class_id={$classId}";

        return redirect()->to($targetUrl)
            ->with('success', 'Pemindahan metode ke ' . ucfirst($targetMethod) . " selesai ({$summary}).");
    }

}
