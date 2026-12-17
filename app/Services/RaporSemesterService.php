<?php

namespace App\Services;

use App\Models\RaporConfigModel;
use App\Models\RaporNoteModel;
use App\Models\SchoolModel;

class RaporSemesterService
{
    protected $db;
    protected SchoolModel $schoolModel;
    protected RaporNoteModel $noteModel;
    protected RaporConfigModel $configModel;

    public function __construct()
    {
        $this->db          = \Config\Database::connect();
        $this->schoolModel = new SchoolModel();
        $this->noteModel   = new RaporNoteModel();
        $this->configModel = new RaporConfigModel();
    }

    public function levelToFase(int $level): string
    {
        return JenjangService::getFaseByLevel($level);
    }

    public function imageToBase64(?string $path): string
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

    public function resolvePrincipalIdentityAndSig(array $school): array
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
     * Bangun seluruh payload Rapor Semester Kurikulum Merdeka untuk 1 kelas atau 1 siswa tertentu.
     */
    public function buildPrintPayload(int $classId, string $semester, array $activeYear, ?int $singleStudentId = null): ?array
    {
        $activeYearId = (int) ($activeYear['id'] ?? 0);
        if ($activeYearId <= 0 || $classId <= 0 || !in_array($semester, ['1', '2'], true)) {
            return null;
        }

        $class = $this->db->table('classes c')
            ->select('c.*, t.name as wali_name, t.nip as wali_nip, t.signature as wali_signature')
            ->join('teachers t', 't.id = c.teacher_id', 'left')
            ->where('c.id', $classId)
            ->get()->getRowArray();
        if (!$class) {
            return null;
        }

        $school     = $this->schoolModel->getProfile();
        $classLevel = (int) ($class['level'] ?? 0);
        $fase       = $this->levelToFase($classLevel);

        $config = $this->configModel->getConfig($activeYearId, $semester);
        $titimangsaDate = !empty($config['report_date']) ? date('d F Y', strtotime($config['report_date'])) : date('d F Y');
        $titimangsaCity = !empty($config['place_city']) ? $config['place_city'] : ($school['city_regency'] ?? 'Kota/Kab.');
        $ttdLayout      = $config['ttd_layout'] ?? '1_baris';
        $showSignature  = $config !== null ? !empty($config['show_signature']) : true;
        $showWatermark  = !empty($config['show_watermark']);

        $logoBase64         = $this->imageToBase64($school['logo'] ?? '');
        $principalInfo      = $this->resolvePrincipalIdentityAndSig($school);
        $school['headmaster']    = $principalInfo['name'];
        $school['principal_nip'] = $principalInfo['nip'];
        $principalSigBase64 = $principalInfo['sig_base64'];
        $waliSigBase64      = $this->imageToBase64($class['wali_signature'] ?? '');

        $bkKeywords = ['%Bimbingan%', '%Konseling%'];

        $subjectsRegular = $this->db->table('subjects s')
            ->select('s.id, s.name, s.subject_group, s.sort_order, s.religion')
            ->distinct()
            ->join('teaching_assignments ta', 'ta.subject_id = s.id AND ta.class_id = ' . $classId . ' AND ta.academic_year_id = ' . $activeYearId, 'inner')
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
            foreach ($all as $s) {
                $subjectMap[$s['id']] = $s;
            }
        }

        uasort($subjectMap, function ($a, $b) {
            $diff = (int) $a['sort_order'] - (int) $b['sort_order'];
            return $diff !== 0 ? $diff : strcmp($a['name'], $b['name']);
        });
        $subjects = array_values($subjectMap);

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

        $gradesMap = [];
        if (!empty($studentIds)) {
            $gradeRows = $this->db->table('grades')
                ->select('student_id, subject_id, erapor_score, report_score, competency_desc')
                ->whereIn('student_id', $studentIds)
                ->where('year_id', $activeYearId)
                ->where('semester', $semesterLabel)
                ->get()->getResultArray();
            foreach ($gradeRows as $gRow) {
                $gradesMap[(int) $gRow['student_id']][(int) $gRow['subject_id']] = $gRow;
            }
        }

        $reportData = [];
        foreach ($students as $stu) {
            $sid = (int) $stu['id'];

            $rows = [];
            foreach ($subjects as $subj) {
                $subjectId = (int) $subj['id'];

                if (!student_matches_religion($stu['religion'] ?? null, subject_target_religion($subj))) {
                    continue;
                }

                $gradeRow   = $gradesMap[$sid][$subjectId] ?? null;
                $nilaiAkhir = null;
                $deskripsi  = 'Deskripsi belum diproses.';

                if ($gradeRow) {
                    $rawScore = ($gradeRow['erapor_score'] !== null && $gradeRow['erapor_score'] !== '')
                        ? $gradeRow['erapor_score']
                        : (($gradeRow['report_score'] !== null && $gradeRow['report_score'] !== '') ? $gradeRow['report_score'] : null);

                    if ($rawScore !== null) {
                        $nilaiAkhir = round((float) $rawScore, 0);
                        $descText   = trim((string) ($gradeRow['competency_desc'] ?? ''));
                        $deskripsi  = $descText !== '' ? $descText : 'Deskripsi belum diproses.';
                    }
                }

                $rows[] = [
                    'subject_name'  => $subj['name'],
                    'subject_group' => $subj['subject_group'] ?? 'A',
                    'nilai'         => $nilaiAkhir,
                    'deskripsi'     => $deskripsi,
                ];
            }

            $kokurikulerList = [];
            foreach ($kokuDocs as $kDoc) {
                $docId     = (int) $kDoc['id'];
                $penilaian = $kokuPenilaianMap[$docId][$sid] ?? null;
                $rubrik    = $kokuRubrikMap[$docId] ?? [];
                $detail    = [];
                if ($penilaian && !empty($penilaian['penilaian_detail'])) {
                    $detail = json_decode($penilaian['penilaian_detail'], true) ?: [];
                }
                $catatanKoku = trim((string) ($penilaian['catatan_tambahan'] ?? ''));

                if (!empty($detail) || $catatanKoku !== '') {
                    $narasiKoku = \App\Models\KokurikulerPenilaianModel::buildStudentDescription(
                        $stu,
                        $kDoc,
                        $rubrik,
                        $detail,
                        $penilaian['catatan_tambahan'] ?? null
                    );
                } else {
                    $narasiKoku = '';
                }

                $kokurikulerList[] = [
                    'tema'      => $kDoc['tema'],
                    'kegiatan'  => $kDoc['bentuk_kegiatan_konkret'] ?: $kDoc['tema'],
                    'deskripsi' => $narasiKoku,
                ];
            }

            $ekskul = $this->db->table('ekskul_scores es')
                ->select('em.name as ekskul_name, es.predicate, es.description')
                ->join('ekskul_master em', 'em.id = es.ekskul_id')
                ->where('es.student_id', $sid)
                ->where('es.academic_year_id', $activeYearId)
                ->whereIn('es.semester', $semValues)
                ->get()->getResultArray();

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

            $noteData   = $notesMap[$sid] ?? null;
            $waliNote   = $noteData['teacher_note'] ?? 'Tingkatkan terus semangat belajar dan pertahankan prestasi yang telah dicapai.';
            $promStatus = $noteData['promotion_status'] ?? 'naik';
            $promClass  = $noteData['promotion_class_name'] ?? '';

            $reportData[] = [
                'student'               => $stu,
                'rows'                  => $rows,
                'kokurikuler'           => $kokurikulerList,
                'ekskul'                => $ekskul,
                'attendance'            => $att,
                'wali_note'             => $waliNote,
                'prom_status'           => $promStatus,
                'prom_class'            => $promClass,
                'wali_signature_base64' => $waliSigBase64,
            ];
        }

        return [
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
        ];
    }
}
