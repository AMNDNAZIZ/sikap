<?php

namespace App\Controllers\Siswa;

use App\Controllers\BaseController;
use App\Models\RaporPublicationModel;
use App\Services\RaporSemesterService;
use CodeIgniter\Database\BaseConnection;
use Dompdf\Dompdf;
use Dompdf\Options;

class Grades extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    private function resolveSessionStudentId(array $user): int
    {
        return (int) ($user['student_id'] ?? $user['related_id'] ?? 0);
    }

    /** ============================================================
     *  VIEW INDEX
     *  ============================================================*/
    public function index()
    {
        $user = session()->get('user');
        if (!$user || !in_array((int) ($user['role_id'] ?? 0), [4, 5], true)) {
            return redirect()->to('/login')->with('error', 'Akses ditolak.');
        }

        $studentId = $this->resolveSessionStudentId($user);
        if ($studentId <= 0) {
            return redirect()->to('/login')->with('error', 'Data siswa tidak ditemukan pada sesi.');
        }

        $data = $this->buildGradesData($studentId);
        return view('siswa/grades/index', $data);
    }


    /** ============================================================
     *  PDF EXPORT (DAFTAR NILAI FORMATIF/SUMATIF/ACUAN)
     *  ============================================================*/
    public function pdf($studentId = null)
    {
        $user = session()->get('user');
        if (!$user || !in_array((int) ($user['role_id'] ?? 0), [4, 5], true)) {
            return redirect()->to('/login')->with('error', 'Akses ditolak.');
        }

        $sessionStudentId = $this->resolveSessionStudentId($user);
        if ($sessionStudentId <= 0) {
            return redirect()->to('/login')->with('error', 'Data siswa tidak ditemukan pada sesi.');
        }

        $semester = (int) $this->request->getGet('semester');

        $data = $this->buildGradesData($sessionStudentId);

        if (!in_array($semester, $data['semesters'], true)) {
            return redirect()->back()->with('error', 'Semester tidak valid.');
        }

        $html = view('siswa/grades/pdf', array_merge($data, [
            'semester' => $semester
        ]));

        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $dompdf = new Dompdf($options);

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = "Nilai_Semester_{$semester}.pdf";
        if (ob_get_length()) {
            @ob_end_clean();
        }
        $dompdf->stream($filename, ["Attachment" => true]);
        exit;
    }

    /** ============================================================
     *  LIHAT / DOWNLOAD ERAPOR RESMI (HANYA JIKA SUDAH DITERBITKAN WALI KELAS)
     *  ============================================================*/
    private function resolvePublishedRaporPayload(int $semester): array|\CodeIgniter\HTTP\RedirectResponse
    {
        $user = session()->get('user');
        if (!$user || !in_array((int) ($user['role_id'] ?? 0), [4, 5], true)) {
            return redirect()->to('/login')->with('error', 'Akses ditolak.');
        }

        $semStr = (string) $semester;
        if (!in_array($semStr, ['1', '2'], true)) {
            return redirect()->to('siswa/grades')->with('error', 'Semester tidak valid.');
        }

        $studentId = $this->resolveSessionStudentId($user);
        if ($studentId <= 0) {
            return redirect()->to('/login')->with('error', 'Data siswa tidak ditemukan.');
        }

        $activeYear = $this->db->table('academic_years')->where('is_active', 1)->get()->getRowArray();
        if (!$activeYear) {
            return redirect()->to('siswa/grades')->with('error', 'Tahun ajaran aktif tidak ditemukan.');
        }
        $yearId = (int) $activeYear['id'];

        $record = $this->db->table('student_records')
            ->where('student_id', $studentId)
            ->where('academic_year_id', $yearId)
            ->where('status', 'aktif')
            ->orderBy('id', 'DESC')
            ->get()->getRowArray();

        if (!$record) {
            $record = $this->db->table('student_records')
                ->where('student_id', $studentId)
                ->orderBy('id', 'DESC')
                ->get()->getRowArray();
        }

        $classId = (int) ($record['class_id'] ?? 0);
        if ($classId <= 0) {
            return redirect()->to('siswa/grades')->with('error', 'Data kelas siswa tidak ditemukan.');
        }

        $pubModel = new RaporPublicationModel();
        if (!$pubModel->isPublished($yearId, $semStr, $classId)) {
            return redirect()->to('siswa/grades')->with('error', "eRapor Semester {$semStr} belum diterbitkan oleh Wali Kelas.");
        }

        $payload = (new RaporSemesterService())->buildPrintPayload($classId, $semStr, $activeYear, $studentId);
        if (!$payload || empty($payload['reportData'])) {
            return redirect()->to('siswa/grades')->with('error', 'Data eRapor siswa tidak ditemukan.');
        }

        return $payload;
    }

    public function rapor($semester)
    {
        $payload = $this->resolvePublishedRaporPayload((int) $semester);
        if ($payload instanceof \CodeIgniter\HTTP\RedirectResponse) {
            return $payload;
        }

        $payload['viewerMode']     = 'siswa';
        $payload['pdfDownloadUrl'] = site_url('siswa/grades/rapor-pdf/' . (int) $semester);

        return view('admin/rapor_semester/print', $payload);
    }

    public function raporPdf($semester)
    {
        $payload = $this->resolvePublishedRaporPayload((int) $semester);
        if ($payload instanceof \CodeIgniter\HTTP\RedirectResponse) {
            return $payload;
        }

        $html = view('siswa/grades/rapor_pdf', $payload);

        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $stuName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', (string) ($payload['reportData'][0]['student']['name'] ?? 'Siswa'));
        $filename = "eRapor_Semester_{$payload['semester']}_{$stuName}.pdf";
        if (ob_get_length()) {
            @ob_end_clean();
        }
        $dompdf->stream($filename, ['Attachment' => true]);
        exit;
    }


    /** ============================================================
     *  FUNGSI UTAMA PEMBENTUK DATA NILAI
     *  ============================================================*/
    private function buildGradesData($studentId)
    {
        if (!function_exists('get_subject_level_class_scope')) {
            helper('authorization');
        }

        /** --- Tahun ajaran aktif --- */
        $activeYear = $this->db->table('academic_years')->where('is_active', 1)->get()->getRowArray();
        if (!$activeYear) {
            throw new \RuntimeException('Tahun ajaran aktif tidak ditemukan.');
        }

        $activeYearId  = (int) $activeYear['id'];
        $yearStartDate = trim((string) ($activeYear['start_date'] ?? ''));
        $yearStartDT   = $yearStartDate !== '' ? ($yearStartDate . ' 00:00:00') : '';

        /** --- Ambil data siswa (prioritaskan record aktif pada tahun ajaran aktif) --- */
        $student = $this->db->table('students s')
            ->select('s.*, c.id as class_id, c.name as class_name, c.level as class_level, sr.academic_year_id')
            ->join('student_records sr', 'sr.student_id = s.id AND sr.academic_year_id = ' . $activeYearId . " AND sr.status = 'aktif'", 'left')
            ->join('classes c', 'c.id = sr.class_id', 'left')
            ->where('s.id', $studentId)
            ->orderBy('sr.id', 'DESC')
            ->get()
            ->getRowArray();

        if ($student && empty($student['class_id'])) {
            $fallbackRec = $this->db->table('student_records sr')
                ->select('sr.class_id, sr.academic_year_id, c.name as class_name, c.level as class_level')
                ->join('classes c', 'c.id = sr.class_id', 'left')
                ->where('sr.student_id', $studentId)
                ->orderBy('sr.id', 'DESC')
                ->get()
                ->getRowArray();
            if ($fallbackRec) {
                $student['class_id']         = $fallbackRec['class_id'];
                $student['class_name']       = $fallbackRec['class_name'];
                $student['class_level']      = $fallbackRec['class_level'];
                $student['academic_year_id'] = $fallbackRec['academic_year_id'];
            }
        }

        if (!$student) {
            throw new \RuntimeException('Data siswa tidak ditemukan.');
        }

        $classId    = (int) ($student['class_id'] ?? 0);
        $classLevel = (int) ($student['class_level'] ?? 0);

        /** --- Mata pelajaran siswa --- */
        $subjectsRaw = $this->db->table('teaching_assignments ta')
            ->select('ta.subject_id, s.name as subject_name, s.religion, s.sort_order')
            ->join('subjects s', 's.id = ta.subject_id')
            ->where('ta.class_id', $student['class_id'])
            ->where('ta.academic_year_id', $activeYear['id'])
            ->orderBy('s.sort_order', 'ASC')
            ->orderBy('s.name', 'ASC')
            ->get()
            ->getResultArray();

        // Filter subjects based on student's religion
        $subjects = [];
        foreach ($subjectsRaw as $subject) {
            if (!student_matches_religion($student['religion'] ?? null, subject_target_religion([
                'name'     => $subject['subject_name'] ?? '',
                'religion' => $subject['religion'] ?? '',
            ]))) {
                continue;
            }
            $subjects[] = $subject;
        }

        $semesters = [1, 2];

        $grades      = [];
        $maxFormatif = [];
        $maxSumatif  = [];
        $hasFinal    = false;

        /** ============================================================
         *  LOOP SETIAP SEMESTER
         *  ============================================================*/
        foreach ($semesters as $semester) {
            $maxFormatif[$semester] = 0;
            $maxSumatif[$semester]  = 0;

            // Tentukan cakupan class_id ATP yang valid per mata pelajaran (mendukung single-guru se-level & multi-guru)
            $allowedAtpClassIdsBySub = [];
            foreach ($subjects as $sub) {
                $sid = (int) $sub['subject_id'];
                if ($classLevel > 0 && function_exists('get_subject_level_class_scope')) {
                    $scope = get_subject_level_class_scope($sid, $classLevel, $classId, $activeYearId);
                    if (!empty($scope['is_multi_guru']) && !empty($scope['class_ids'])) {
                        $hasOwnAtp = $this->db->table('alur_tujuan_pembelajaran')
                            ->where('subject_id', $sid)
                            ->whereIn('class_id', $scope['class_ids'])
                            ->where('semester', $semester)
                            ->countAllResults() > 0;
                        $allowedAtpClassIdsBySub[$sid] = $hasOwnAtp
                            ? array_map('intval', $scope['class_ids'])
                            : array_map('intval', $scope['all_level_class_ids'] ?? []);
                    } else {
                        $allowedAtpClassIdsBySub[$sid] = array_map('intval', $scope['all_level_class_ids'] ?? []);
                    }
                }
            }

            // 1. Ambil semua asesmen formatif berbasis ATP (alur_tujuan_pembelajaran) yang AKTUAL ADA untuk kelas, level, & tahun ajaran aktif ini
            $atpBuilder = $this->db->table('material_scores ms')
                ->select('atp.subject_id, atp.class_id as atp_class_id, c_atp.level as atp_level, ms.material_id, ms.type, atp.lingkup_materi as title, atp.urutan as sort_order')
                ->distinct()
                ->join('alur_tujuan_pembelajaran atp', 'atp.id = ms.material_id')
                ->join('classes c_atp', 'c_atp.id = atp.class_id', 'left')
                ->where('atp.semester', $semester)
                ->where('ms.score IS NOT NULL', null, false);

            if ($classLevel > 0) {
                $atpBuilder->where('c_atp.level', $classLevel);
            }

            if ($yearStartDT !== '') {
                $escStart = $this->db->escape($yearStartDT);
                $atpBuilder->where("((ms.created_at IS NOT NULL AND ms.created_at >= {$escStart}) OR (ms.created_at IS NULL AND ms.updated_at >= {$escStart}))", null, false);
            }

            if ($classId > 0) {
                $atpBuilder->join('student_records sr', 'sr.student_id = ms.student_id AND sr.academic_year_id = ' . $activeYearId . " AND sr.status = 'aktif'")
                           ->where('sr.class_id', $classId);
            }
            $atpAssessments = $atpBuilder->orderBy('atp.subject_id', 'ASC')
                ->orderBy('COALESCE(atp.urutan, 999999)', 'ASC', false)
                ->orderBy('atp.id', 'ASC')
                ->orderBy('ms.type', 'ASC')
                ->get()->getResultArray();

            // Kelompokkan asesmen secara berurutan mulai dari awal per mata pelajaran (sesuai scope kelas/level)
            $assessmentsBySub = [];
            foreach ($atpAssessments as $a) {
                $subId    = (int) $a['subject_id'];
                $atpClsId = (int) ($a['atp_class_id'] ?? 0);
                if (isset($allowedAtpClassIdsBySub[$subId]) && !empty($allowedAtpClassIdsBySub[$subId])) {
                    if (!in_array($atpClsId, $allowedAtpClassIdsBySub[$subId], true)) {
                        continue;
                    }
                }
                $key = $a['material_id'] . ':' . $a['type'];
                if (!isset($assessmentsBySub[$subId][$key])) {
                    $assessmentsBySub[$subId][$key] = $a;
                }
            }

            // 2. Ambil seluruh skor formatif milik siswa ini (berbasis ATP kelas/level & tahun ajaran aktif)
            $stuFormatifBuilder = $this->db->table('material_scores ms')
                ->select('ms.*, atp.subject_id as atp_subject_id, atp.class_id as atp_class_id, atp.lingkup_materi as atp_title, atp.urutan as atp_urutan')
                ->join('alur_tujuan_pembelajaran atp', 'atp.id = ms.material_id', 'inner')
                ->join('classes c_atp', 'c_atp.id = atp.class_id', 'left')
                ->where('ms.student_id', $student['id'])
                ->where('atp.semester', $semester)
                ->where('ms.score IS NOT NULL', null, false);

            if ($classLevel > 0) {
                $stuFormatifBuilder->where('c_atp.level', $classLevel);
            }

            if ($yearStartDT !== '') {
                $escStart = $this->db->escape($yearStartDT);
                $stuFormatifBuilder->where("((ms.created_at IS NOT NULL AND ms.created_at >= {$escStart}) OR (ms.created_at IS NULL AND ms.updated_at >= {$escStart}))", null, false);
            }

            $studentFormatifScores = $stuFormatifBuilder
                ->orderBy('COALESCE(atp.urutan, 999999)', 'ASC', false)
                ->orderBy('atp.id', 'ASC')
                ->orderBy('ms.type', 'ASC')
                ->get()->getResultArray();

            $scoresMap = [];
            foreach ($studentFormatifScores as $sc) {
                $subId    = (int) $sc['atp_subject_id'];
                $atpClsId = (int) ($sc['atp_class_id'] ?? 0);
                if (isset($allowedAtpClassIdsBySub[$subId]) && !empty($allowedAtpClassIdsBySub[$subId])) {
                    if (!in_array($atpClsId, $allowedAtpClassIdsBySub[$subId], true)) {
                        continue;
                    }
                }

                $mid   = (int)$sc['material_id'];
                $mType = $sc['type'];
                $scoresMap[$mid][$mType] = $sc;

                $key   = $mid . ':' . $mType;
                if (!isset($assessmentsBySub[$subId][$key])) {
                    $assessmentsBySub[$subId][$key] = [
                        'subject_id'  => $subId,
                        'material_id' => $mid,
                        'type'        => $mType,
                        'title'       => $sc['atp_title'] ?: 'Materi',
                        'sort_order'  => $sc['atp_urutan'],
                    ];
                }
            }

            // 3. Ambil asesmen sumatif yang AKTUAL ADA di database
            $sumBuilder = $this->db->table('summative_scores ss')
                ->select('ss.subject_id, ss.type')
                ->distinct()
                ->where('ss.year_id', $activeYear['id'])
                ->where('ss.semester', $semester)
                ->where('ss.score IS NOT NULL', null, false);

            if ($classId > 0) {
                $sumBuilder->join('student_records sr', 'sr.student_id = ss.student_id AND sr.academic_year_id = ' . $activeYearId . " AND sr.status = 'aktif'")
                           ->where('sr.class_id', $classId);
            }
            $sumAssessments = $sumBuilder->orderBy('ss.id', 'ASC')->get()->getResultArray();

            $sumatifBySub = [];
            foreach ($sumAssessments as $sa) {
                $sumatifBySub[$sa['subject_id']][$sa['type']] = $sa['type'];
            }

            // Skor sumatif siswa ini
            $studentSumatifScores = $this->db->table('summative_scores')
                ->where('student_id', $student['id'])
                ->where('year_id', $activeYear['id'])
                ->where('semester', $semester)
                ->where('score IS NOT NULL', null, false)
                ->get()->getResultArray();

            $sumScoresMap = [];
            foreach ($studentSumatifScores as $ssc) {
                $sumScoresMap[$ssc['subject_id']][$ssc['type']] = $ssc;
                if (!isset($sumatifBySub[$ssc['subject_id']][$ssc['type']])) {
                    $sumatifBySub[$ssc['subject_id']][$ssc['type']] = $ssc['type'];
                }
            }

            // 4. Ambil nilai erapor untuk semester ini (prerogatif guru)
            $semesterLabel = $semester == 1 ? 'ganjil' : 'genap';
            $eraporScores = $this->db->table('grades')
                ->select('subject_id, erapor_score')
                ->where('student_id', $student['id'])
                ->where('year_id', $activeYear['id'])
                ->where('semester', $semesterLabel)
                ->where('erapor_score IS NOT NULL', null, false)
                ->get()->getResultArray();

            $eraporBySub = [];
            foreach ($eraporScores as $row) {
                $eraporBySub[$row['subject_id']] = $row['erapor_score'];
            }

            // 5. Cek nilai final (semester 2 untuk tingkat akhir)
            $finalScores = [];
            if ($semester == 2) {
                $maxLevel = $this->db->table('classes')->selectMax('level')->get()->getRowArray()['level'];
                if ($student['class_level'] == $maxLevel) {
                    $hasFinal = true;
                    $finalRows = $this->db->table('final_exam_scores')
                        ->select('subject_id, score')
                        ->where('student_id', $student['id'])
                        ->where('year_id', $activeYear['id'])
                        ->get()->getResultArray();

                    foreach ($finalRows as $row) {
                        $finalScores[$row['subject_id']] = $row['score'];
                    }
                }
            }

            // 6. Bentuk baris nilai per mata pelajaran
            foreach ($subjects as $sub) {
                $sid   = $sub['subject_id'];
                $sname = $sub['subject_name'];

                $fItems = array_values($assessmentsBySub[$sid] ?? []);
                $sItems = array_values($sumatifBySub[$sid] ?? []);

                // Susun nilai formatif berurutan
                $fList = [];
                foreach ($fItems as $item) {
                    $sc = $scoresMap[(int)$item['material_id']][$item['type']] ?? null;
                    $fList[] = [
                        'material_id'    => $item['material_id'],
                        'material_title' => $item['title'] ?: 'Materi',
                        'type'           => $item['type'],
                        'score'          => $sc ? $sc['score'] : null,
                    ];
                }

                // Susun nilai sumatif berurutan
                $sList = [];
                foreach ($sItems as $stype) {
                    $sc = $sumScoresMap[$sid][$stype] ?? null;
                    $sList[] = [
                        'type'  => $stype,
                        'score' => $sc ? $sc['score'] : null,
                    ];
                }

                // Hitung jumlah penilaian maksimal yang ada
                if (count($fList) > $maxFormatif[$semester]) {
                    $maxFormatif[$semester] = count($fList);
                }
                if (count($sList) > $maxSumatif[$semester]) {
                    $maxSumatif[$semester] = count($sList);
                }

                // Rata-rata Formatif (hanya dari yang sudah dinilai)
                $avgFormatif = null;
                $fScored = array_filter($fList, fn($item) => $item['score'] !== null && $item['score'] !== '');
                if (!empty($fScored)) {
                    $fVals = array_map(fn($item) => (float) $item['score'], $fScored);
                    $avgFormatif = round(array_sum($fVals) / count($fVals), 2);
                }

                // Rata-rata Sumatif (hanya dari yang sudah dinilai)
                $avgSumatif = null;
                $sScored = array_filter($sList, fn($item) => $item['score'] !== null && $item['score'] !== '');
                if (!empty($sScored)) {
                    $sVals = array_map(fn($item) => (float) $item['score'], $sScored);
                    $avgSumatif = round(array_sum($sVals) / count($sVals), 2);
                }

                // Nilai akhir sistem (% formatif + sumatif)
                $nilaiSistem = null;
                if ($avgFormatif !== null || $avgSumatif !== null) {
                    $fWeight = ($activeYear['formatif_weight'] ?? 60) / 100;
                    $sWeight = ($activeYear['sumatif_weight'] ?? 40) / 100;
                    $nilaiSistem = round((($avgFormatif ?? 0) * $fWeight) + (($avgSumatif ?? 0) * $sWeight), 2);
                }

                $erapor = $eraporBySub[$sid] ?? null;

                $grades[$semester][$sid] = [
                    'subject'      => $sname,
                    'formatif'     => $fList,
                    'sumatif'      => $sList,
                    'avg_formatif' => $avgFormatif,
                    'avg_sumatif'  => $avgSumatif,
                    'nilai_akhir'  => $nilaiSistem,
                    'nilai_sistem' => $nilaiSistem,
                ];

                if ($semester == 2 && $hasFinal) {
                    $grades[$semester][$sid]['final'] = $finalScores[$sid] ?? null;
                }
            }
        }

        $pubModel     = new RaporPublicationModel();
        $publications = $pubModel->getStudentPublicationsMap((int) $activeYear['id'], $classId);

        return [
            'student'      => $student,
            'activeYear'   => $activeYear,
            'semesters'    => $semesters,
            'grades'       => $grades,
            'maxFormatif'  => $maxFormatif,
            'maxSumatif'   => $maxSumatif,
            'hasFinal'     => $hasFinal,
            'publications' => $publications,
        ];
    }

}
