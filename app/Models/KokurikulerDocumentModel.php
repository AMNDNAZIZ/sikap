<?php

namespace App\Models;

use CodeIgniter\Model;

class KokurikulerDocumentModel extends Model
{
    protected $table = 'kokurikuler_documents';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'year_id',
        'semester',
        'fase',
        'level_kelas',
        'class_id',
        'jumlah_pertemuan',
        'dimensi_profil',
        'tema',
        'jenis_kokurikuler',
        'bentuk_kegiatan_konkret',
        'kegiatan_detail',
        'tujuan_pembelajaran',
        'praktik_pedagogis',
        'lingkungan_belajar',
        'kemitraan',
        'teknologi_digital',
        'kegiatan_kokurikuler',
        'status',
        'is_template',
        'parent_id',
        'used_by_teacher_id',
        'created_by',
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    /**
     * Pecah string level_kelas (mis. "7,8,9") menjadi array token level bersih.
     */
    public static function parseLevels(?string $levelKelas): array
    {
        if ($levelKelas === null || trim($levelKelas) === '') {
            return [];
        }

        $parts = array_map('trim', explode(',', $levelKelas));
        return array_values(array_unique(array_filter($parts, static fn ($v) => $v !== '')));
    }

    /**
     * Ambil semua ID kelas aktif yang diwalikan oleh teacher_id tertentu.
     */
    public function getTeacherClassIds(int $teacherId): array
    {
        if ($teacherId <= 0) {
            return [];
        }

        $rows = $this->db->table('classes')
            ->select('id')
            ->where('teacher_id', $teacherId)
            ->where('is_active', 1)
            ->get()
            ->getResultArray();

        return array_map('intval', array_column($rows, 'id'));
    }

    /**
     * Cek apakah dokumen termasuk milik guru (dibuat sendiri, diadopsi, atau class_id kelas yang diwalikannya).
     */
    public function isDocumentAccessibleByTeacher(array $document, int $userId, int $teacherId): bool
    {
        if ((int)($document['created_by'] ?? 0) === $userId) {
            return true;
        }
        if ($teacherId > 0 && (int)($document['used_by_teacher_id'] ?? 0) === $teacherId) {
            return true;
        }
        $docClassId = (int)($document['class_id'] ?? 0);
        if ($docClassId > 0 && $teacherId > 0) {
            return in_array($docClassId, $this->getTeacherClassIds($teacherId), true);
        }

        return false;
    }

    /**
     * Get documents with creator info
     */
    public function getDocumentsWithCreator($userId = null, $roleId = null)
    {
        $builder = $this->select('kokurikuler_documents.*, users.fullname as creator_name, academic_years.year as year_name, classes.name as class_name, parent_classes.name as parent_class_name')
            ->join('users', 'users.id = kokurikuler_documents.created_by', 'left')
            ->join('academic_years', 'academic_years.id = kokurikuler_documents.year_id', 'left')
            ->join('classes', 'classes.id = kokurikuler_documents.class_id', 'left')
            ->join('kokurikuler_documents as parent_docs', 'parent_docs.id = kokurikuler_documents.parent_id', 'left')
            ->join('classes as parent_classes', 'parent_classes.id = parent_docs.class_id', 'left');

        if ($roleId == 3 && $userId) {
            $userRecord = $this->db->table('users')->where('id', $userId)->get()->getRow();
            $teacherId = (int)($userRecord->related_id ?? 0);
            $waliClassIds = $this->getTeacherClassIds($teacherId);

            $builder->groupStart()
                ->where('kokurikuler_documents.created_by', $userId);
            if ($teacherId > 0) {
                $builder->orWhere('kokurikuler_documents.used_by_teacher_id', $teacherId);
            }
            if (!empty($waliClassIds)) {
                $builder->orWhereIn('kokurikuler_documents.class_id', $waliClassIds);
            }
            $builder->groupEnd();
        } elseif (in_array((int)$roleId, [1, 2], true)) {
            // Pada daftar Perencanaan Admin/Kepsek, tampilkan dokumen utama (bukan kloningan turunan) agar ringkas
            $builder->where('kokurikuler_documents.parent_id IS NULL', null, false);
        }

        $docs = $builder->orderBy('kokurikuler_documents.created_at', 'DESC')
            ->findAll();

        if (!empty($docs)) {
            $parentIds = array_column($docs, 'id');
            $childRows = $this->db->table('kokurikuler_documents')
                ->select('parent_id, COUNT(*) as cnt')
                ->whereIn('parent_id', $parentIds)
                ->groupBy('parent_id')
                ->get()
                ->getResultArray();
            $childCounts = [];
            foreach ($childRows as $cr) {
                $childCounts[(int)$cr['parent_id']] = (int)$cr['cnt'];
            }
            foreach ($docs as &$d) {
                $d['child_count'] = $childCounts[(int)$d['id']] ?? 0;
            }
        }

        return $docs;
    }

    /**
     * Ambil daftar dokumen untuk tahapan lanjutan (Pelaksanaan, Penilaian, Pelaporan).
     * Untuk Admin/Kepsek: tampilkan dokumen kelas (termasuk kelas pembuat sumber) + dokumen Admin yang belum memiliki turunan kelas.
     * Untuk Wali Kelas: tampilkan dokumen kelasnya / buatannya.
     */
    public function getWorkflowDocuments(int $userId, int $roleId, bool $onlyCompleted = true)
    {
        $builder = $this->select('kokurikuler_documents.*, users.fullname as creator_name, academic_years.year as year_name, classes.name as class_name')
            ->join('users', 'users.id = kokurikuler_documents.created_by', 'left')
            ->join('academic_years', 'academic_years.id = kokurikuler_documents.year_id', 'left')
            ->join('classes', 'classes.id = kokurikuler_documents.class_id', 'left');

        if ($onlyCompleted) {
            $builder->where('kokurikuler_documents.status', 'completed');
        }

        if ($roleId === 3) {
            $userRecord = $this->db->table('users')->where('id', $userId)->get()->getRow();
            $teacherId = (int)($userRecord->related_id ?? 0);
            $waliClassIds = $this->getTeacherClassIds($teacherId);

            $builder->groupStart()
                ->where('kokurikuler_documents.created_by', $userId);
            if ($teacherId > 0) {
                $builder->orWhere('kokurikuler_documents.used_by_teacher_id', $teacherId);
            }
            if (!empty($waliClassIds)) {
                $builder->orWhereIn('kokurikuler_documents.class_id', $waliClassIds);
            }
            $builder->groupEnd();
        } else {
            // Hanya sembunyikan dokumen induk Admin (class_id IS NULL) jika sudah memiliki dokumen turunan per kelas;
            // dokumen sumber buatan wali kelas (class_id terisi) tetap tampil untuk kelas pembuat tersebut.
            $parentsWithoutClass = $this->db->table('kokurikuler_documents child')
                ->select('child.parent_id')
                ->distinct()
                ->join('kokurikuler_documents parent', 'parent.id = child.parent_id', 'inner')
                ->where('child.parent_id IS NOT NULL', null, false)
                ->where('parent.class_id IS NULL', null, false)
                ->get()
                ->getResultArray();
            $parentIdsToHide = array_values(array_filter(array_map('intval', array_column($parentsWithoutClass, 'parent_id'))));
            if (!empty($parentIdsToHide)) {
                $builder->whereNotIn('kokurikuler_documents.id', $parentIdsToHide);
            }
        }

        return $builder->orderBy('kokurikuler_documents.created_at', 'DESC')
            ->findAll();
    }

    /**
     * Susun payload salinan dokumen kerja per kelas dari dokumen sumber.
     */
    private function buildClassCopyPayload(array $sourceDoc, int $classId, string $classLevel, int $creatorUserId, int $teacherId): array
    {
        return [
            'year_id' => $sourceDoc['year_id'],
            'semester' => $sourceDoc['semester'],
            'fase' => $sourceDoc['fase'],
            'level_kelas' => $classLevel,
            'class_id' => $classId,
            'jumlah_pertemuan' => $sourceDoc['jumlah_pertemuan'],
            'dimensi_profil' => $sourceDoc['dimensi_profil'],
            'tema' => $sourceDoc['tema'],
            'jenis_kokurikuler' => $sourceDoc['jenis_kokurikuler'] ?? $sourceDoc['bentuk_kegiatan'] ?? null,
            'bentuk_kegiatan_konkret' => $sourceDoc['bentuk_kegiatan_konkret'] ?? '',
            'kegiatan_detail' => $sourceDoc['kegiatan_detail'],
            'tujuan_pembelajaran' => $sourceDoc['tujuan_pembelajaran'],
            'praktik_pedagogis' => $sourceDoc['praktik_pedagogis'],
            'lingkungan_belajar' => $sourceDoc['lingkungan_belajar'],
            'kemitraan' => $sourceDoc['kemitraan'],
            'teknologi_digital' => $sourceDoc['teknologi_digital'],
            'kegiatan_kokurikuler' => $sourceDoc['kegiatan_kokurikuler'],
            'status' => 'completed',
            'is_template' => 0,
            'parent_id' => (int)$sourceDoc['id'],
            'used_by_teacher_id' => $teacherId > 0 ? $teacherId : null,
            'created_by' => $creatorUserId,
        ];
    }

    /**
     * Turunkan / sinkronkan satu dokumen perencanaan sumber (parent_id NULL & completed, baik dari Admin maupun Wali Kelas)
     * ke seluruh kelas aktif selevel (kecuali kelas pembuatnya sendiri).
     */
    public function syncParentPlanToClasses(int $parentDocId): int
    {
        $parentDoc = $this->find($parentDocId);
        if (!$parentDoc || ($parentDoc['status'] ?? '') !== 'completed') {
            return 0;
        }
        // Dokumen turunan (parent_id terisi) tidak memicu kloning berantai
        if (!empty($parentDoc['parent_id'])) {
            return 0;
        }

        $levels = self::parseLevels($parentDoc['level_kelas'] ?? '');
        if (empty($levels)) {
            return 0;
        }

        $classes = $this->db->table('classes')
            ->where('is_active', 1)
            ->whereIn('level', $levels)
            ->orderBy('level', 'ASC')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($classes)) {
            return 0;
        }

        $sourceClassId = (int)($parentDoc['class_id'] ?? 0);
        $rubrikModel = new KokurikulerRubrikModel();
        $pelaksanaanModel = new KokurikulerPelaksanaanModel();
        $penilaianModel = new KokurikulerPenilaianModel();

        $syncedCount = 0;
        foreach ($classes as $cls) {
            $classId = (int)$cls['id'];
            // Jangan duplikasi ke kelas pembuat sumbernya sendiri
            if ($sourceClassId > 0 && $classId === $sourceClassId) {
                continue;
            }

            $teacherId = (int)($cls['teacher_id'] ?? 0);
            $teacherUserId = (int)$parentDoc['created_by'];

            if ($teacherId > 0) {
                $uRow = $this->db->table('users')
                    ->select('id')
                    ->where('related_id', $teacherId)
                    ->where('role_id', 3)
                    ->get()
                    ->getRowArray();
                if ($uRow && !empty($uRow['id'])) {
                    $teacherUserId = (int)$uRow['id'];
                }
            }

            $existingChild = $this->where('parent_id', $parentDocId)
                ->where('class_id', $classId)
                ->first();

            $jenisKokurikuler = $parentDoc['jenis_kokurikuler'] ?? $parentDoc['bentuk_kegiatan'] ?? null;

            if (!$existingChild) {
                $newData = $this->buildClassCopyPayload($parentDoc, $classId, (string)$cls['level'], $teacherUserId, $teacherId);
                $newChildId = $this->insert($newData);
                if ($newChildId) {
                    $syncedCount++;
                }
            } else {
                $childId = (int)$existingChild['id'];
                $updateData = [
                    'semester' => $parentDoc['semester'],
                    'fase' => $parentDoc['fase'],
                    'level_kelas' => (string)$cls['level'],
                    'jumlah_pertemuan' => $parentDoc['jumlah_pertemuan'],
                    'tema' => $parentDoc['tema'],
                    'bentuk_kegiatan_konkret' => $parentDoc['bentuk_kegiatan_konkret'] ?? '',
                    'kemitraan' => $parentDoc['kemitraan'],
                    'teknologi_digital' => $parentDoc['teknologi_digital'],
                    'tujuan_pembelajaran' => $parentDoc['tujuan_pembelajaran'],
                    'praktik_pedagogis' => $parentDoc['praktik_pedagogis'],
                    'lingkungan_belajar' => $parentDoc['lingkungan_belajar'],
                    'kegiatan_kokurikuler' => $parentDoc['kegiatan_kokurikuler'],
                    'status' => 'completed',
                    'used_by_teacher_id' => $teacherId > 0 ? $teacherId : null,
                ];

                $penilaianCount = $penilaianModel->where('document_id', $childId)->countAllResults();
                $rubrikChanged = false;
                if ($penilaianCount === 0) {
                    $rubrikChanged = (($existingChild['dimensi_profil'] ?? '') !== ($parentDoc['dimensi_profil'] ?? ''))
                        || (($existingChild['jenis_kokurikuler'] ?? '') !== ($jenisKokurikuler ?? ''))
                        || (($existingChild['kegiatan_detail'] ?? '') !== ($parentDoc['kegiatan_detail'] ?? ''));

                    $updateData['dimensi_profil'] = $parentDoc['dimensi_profil'];
                    $updateData['jenis_kokurikuler'] = $jenisKokurikuler;
                    $updateData['kegiatan_detail'] = $parentDoc['kegiatan_detail'];
                }

                $this->update($childId, $updateData);

                if ($penilaianCount === 0 && $rubrikChanged) {
                    $existingRubrik = $rubrikModel->where('document_id', $childId)->countAllResults();
                    if ($existingRubrik > 0) {
                        $rubrikModel->deleteByDocument($childId);
                        $rubrikModel->generateRubrikFromDocument($childId);
                    }
                }

                $existingPelaksanaan = $pelaksanaanModel->where('document_id', $childId)->countAllResults();
                if ($existingPelaksanaan > 0) {
                    $pelaksanaanModel->initializePelaksanaan($childId, (int)$parentDoc['jumlah_pertemuan'], $teacherUserId);
                }

                $syncedCount++;
            }
        }

        // Bersihkan turunan kosong pada level yang sudah dilepas dari dokumen induk
        $allChildren = $this->select('kokurikuler_documents.id, kokurikuler_documents.level_kelas, classes.level as class_level')
            ->join('classes', 'classes.id = kokurikuler_documents.class_id', 'left')
            ->where('kokurikuler_documents.parent_id', $parentDocId)
            ->findAll();

        foreach ($allChildren as $ch) {
            $chLevel = trim((string)($ch['class_level'] ?? $ch['level_kelas'] ?? ''));
            if ($chLevel !== '' && !in_array($chLevel, $levels, true)) {
                $chId = (int)$ch['id'];
                $usage = $this->getDocumentUsageCounts($chId);
                if (!$usage['has_usage']) {
                    $pelaksanaanModel->where('document_id', $chId)->delete();
                    $rubrikModel->where('document_id', $chId)->delete();
                    $this->delete($chId);
                }
            }
        }

        return $syncedCount;
    }

    /**
     * Hitung jumlah penggunaan aktual (penilaian, pelaksanaan terisi, laporan) pada suatu dokumen.
     */
    public function getDocumentUsageCounts(int $docId): array
    {
        $penilaianCount = $this->db->table('kokurikuler_penilaian')
            ->where('document_id', $docId)
            ->countAllResults();

        $pelaksanaanCount = $this->db->table('kokurikuler_pelaksanaan')
            ->where('document_id', $docId)
            ->groupStart()
                ->where('status !=', 'belum_dilaksanakan')
                ->orGroupStart()
                    ->where('catatan_pelaksanaan IS NOT NULL', null, false)
                    ->where('catatan_pelaksanaan !=', '')
                ->groupEnd()
                ->orGroupStart()
                    ->where('dokumentasi IS NOT NULL', null, false)
                    ->where('dokumentasi !=', '')
                ->groupEnd()
            ->groupEnd()
            ->countAllResults();

        $laporanCount = $this->db->table('kokurikuler_laporan')
            ->where('document_id', $docId)
            ->countAllResults();

        return [
            'penilaian_count'   => (int)$penilaianCount,
            'pelaksanaan_count' => (int)$pelaksanaanCount,
            'laporan_count'     => (int)$laporanCount,
            'has_usage'         => ($penilaianCount > 0 || $pelaksanaanCount > 0 || $laporanCount > 0),
        ];
    }

    /**
     * Cari dokumen perencanaan sumber (parent_id IS NULL) lain yang memiliki irisan level kelas
     * pada tahun ajaran dan semester yang sama.
     */
    public function findOverlappingParentPlan(int $yearId, string $semester, array $levels, ?int $excludeDocId = null): ?array
    {
        $targetLevels = array_values(array_unique(array_filter(array_map('trim', $levels), static fn ($v) => $v !== '')));
        if (empty($targetLevels)) {
            return null;
        }

        $builder = $this->where('year_id', $yearId)
            ->where('semester', $semester)
            ->where('parent_id IS NULL', null, false);

        if ($excludeDocId !== null && $excludeDocId > 0) {
            $builder->where('id !=', $excludeDocId);
        }

        $candidates = $builder->orderBy('id', 'ASC')->findAll();
        foreach ($candidates as $cand) {
            $candLevels = self::parseLevels($cand['level_kelas'] ?? '');
            $overlap = array_values(array_intersect($targetLevels, $candLevels));
            if (!empty($overlap)) {
                $cand['overlapping_levels'] = $overlap;
                return $cand;
            }
        }

        return null;
    }

    /**
     * Rangkuman pemakaian tiap level pada dokumen induk (mencakup turunan kelas maupun penilaian langsung pada induk).
     */
    public function getLevelUsageSummary(int $parentDocId): array
    {
        $parentDoc = $this->find($parentDocId);
        if (!$parentDoc) {
            return [];
        }

        $levels = self::parseLevels($parentDoc['level_kelas'] ?? '');
        $children = $this->select('kokurikuler_documents.id, kokurikuler_documents.level_kelas, kokurikuler_documents.class_id, classes.name as class_name, classes.level as class_level')
            ->join('classes', 'classes.id = kokurikuler_documents.class_id', 'left')
            ->where('kokurikuler_documents.parent_id', $parentDocId)
            ->orderBy('classes.name', 'ASC')
            ->findAll();

        foreach ($children as $ch) {
            $chLvl = trim((string)($ch['class_level'] ?? $ch['level_kelas'] ?? ''));
            if ($chLvl !== '' && !in_array($chLvl, $levels, true)) {
                $levels[] = $chLvl;
            }
        }

        $summary = [];
        foreach ($levels as $lvl) {
            $summary[$lvl] = [
                'level'             => $lvl,
                'child_ids'         => [],
                'classes'           => [],
                'penilaian_count'   => 0,
                'pelaksanaan_count' => 0,
                'laporan_count'     => 0,
                'has_usage'         => false,
            ];
        }

        foreach ($children as $ch) {
            $chLvl = trim((string)($ch['class_level'] ?? $ch['level_kelas'] ?? ''));
            if ($chLvl === '' || !isset($summary[$chLvl])) {
                continue;
            }
            $chId = (int)$ch['id'];
            $usage = $this->getDocumentUsageCounts($chId);
            $summary[$chLvl]['child_ids'][] = $chId;
            if (!empty($ch['class_name'])) {
                $summary[$chLvl]['classes'][] = $ch['class_name'];
            }
            $summary[$chLvl]['penilaian_count'] += $usage['penilaian_count'];
            $summary[$chLvl]['pelaksanaan_count'] += $usage['pelaksanaan_count'];
            $summary[$chLvl]['laporan_count'] += $usage['laporan_count'];
            if ($usage['has_usage']) {
                $summary[$chLvl]['has_usage'] = true;
            }
        }

        // Cek juga jika ada penilaian langsung di dokumen induk (ketika class_id IS NULL)
        $directAssessments = $this->db->table('kokurikuler_penilaian kp')
            ->select('kp.id, c.level as class_level')
            ->join('student_records sr', 'sr.student_id = kp.student_id AND sr.academic_year_id = ' . (int)$parentDoc['year_id'] . ' AND sr.status = "aktif"', 'left')
            ->join('classes c', 'c.id = sr.class_id', 'left')
            ->where('kp.document_id', $parentDocId)
            ->get()
            ->getResultArray();

        foreach ($directAssessments as $da) {
            $lvl = trim((string)($da['class_level'] ?? ''));
            if ($lvl !== '' && isset($summary[$lvl])) {
                $summary[$lvl]['penilaian_count']++;
                $summary[$lvl]['has_usage'] = true;
            }
        }

        return $summary;
    }

    /**
     * Pisahkan dokumen perencanaan lintas-level (mis. "5,6" atau "7,8,9") menjadi dokumen per 1 level
     * tanpa menghapus nilai siswa, rubrik, pelaksanaan, maupun laporan yang sudah terisi.
     */
    public function splitMultiLevelPlan(int $parentDocId): array
    {
        $parentDoc = $this->find($parentDocId);
        if (!$parentDoc) {
            return ['success' => false, 'message' => 'Dokumen perencanaan tidak ditemukan.'];
        }
        if (!empty($parentDoc['parent_id'])) {
            return ['success' => false, 'message' => 'Hanya dokumen perencanaan utama yang dapat dipisahkan per level.'];
        }

        $levels = self::parseLevels($parentDoc['level_kelas'] ?? '');
        usort($levels, static fn ($a, $b) => (int)$a <=> (int)$b);
        if (count($levels) <= 1) {
            return ['success' => false, 'message' => 'Dokumen ini sudah hanya mencakup 1 level kelas.'];
        }

        $primaryLevel = $levels[0];
        if (!empty($parentDoc['class_id'])) {
            $ownCls = $this->db->table('classes')->select('level')->where('id', (int)$parentDoc['class_id'])->get()->getRowArray();
            if ($ownCls && in_array((string)$ownCls['level'], $levels, true)) {
                $primaryLevel = (string)$ownCls['level'];
            }
        }
        $otherLevels = array_values(array_diff($levels, [$primaryLevel]));

        $usageSummary = $this->getLevelUsageSummary($parentDocId);
        $rubrikModel = new KokurikulerRubrikModel();
        $pelaksanaanModel = new KokurikulerPelaksanaanModel();

        $parentRubriks = $rubrikModel->where('document_id', $parentDocId)->orderBy('urutan', 'ASC')->findAll();
        $parentPelaksanaan = $pelaksanaanModel->where('document_id', $parentDocId)->orderBy('pertemuan_ke', 'ASC')->findAll();
        $parentLaporan = $this->db->table('kokurikuler_laporan')->where('document_id', $parentDocId)->get()->getRowArray();

        $createdPlans = [];
        $cleanedLevels = [];

        $this->db->transBegin();
        try {
            // 1. Persempit dokumen utama hanya ke level primer
            $primaryFase = \App\Services\JenjangService::getFaseByLevel((int)$primaryLevel);
            $this->update($parentDocId, [
                'level_kelas' => $primaryLevel,
                'fase'        => $primaryFase,
            ]);

            $now = date('Y-m-d H:i:s');

            // 2. Proses tiap level lain yang dipisahkan
            foreach ($otherLevels as $lvl) {
                $lvlFase = \App\Services\JenjangService::getFaseByLevel((int)$lvl);
                $lvlUsage = $usageSummary[$lvl] ?? ['child_ids' => [], 'has_usage' => false];
                $childIds = $lvlUsage['child_ids'] ?? [];
                $hasUsage = !empty($lvlUsage['has_usage']);

                // Jika dokumen sudah selesai atau level ini sudah terpakai (ada nilai/pelaksanaan), buatkan induk mandiri baru
                if ($hasUsage || ($parentDoc['status'] ?? '') === 'completed') {
                    $newParentPayload = [
                        'year_id'                 => $parentDoc['year_id'],
                        'semester'                => $parentDoc['semester'],
                        'fase'                    => $lvlFase,
                        'level_kelas'             => $lvl,
                        'class_id'                => null,
                        'jumlah_pertemuan'        => $parentDoc['jumlah_pertemuan'],
                        'dimensi_profil'          => $parentDoc['dimensi_profil'],
                        'tema'                    => $parentDoc['tema'],
                        'jenis_kokurikuler'       => $parentDoc['jenis_kokurikuler'] ?? $parentDoc['bentuk_kegiatan'] ?? null,
                        'bentuk_kegiatan_konkret' => $parentDoc['bentuk_kegiatan_konkret'] ?? '',
                        'kegiatan_detail'         => $parentDoc['kegiatan_detail'],
                        'tujuan_pembelajaran'     => $parentDoc['tujuan_pembelajaran'],
                        'praktik_pedagogis'       => $parentDoc['praktik_pedagogis'],
                        'lingkungan_belajar'      => $parentDoc['lingkungan_belajar'],
                        'kemitraan'               => $parentDoc['kemitraan'],
                        'teknologi_digital'       => $parentDoc['teknologi_digital'],
                        'kegiatan_kokurikuler'    => $parentDoc['kegiatan_kokurikuler'],
                        'status'                  => $parentDoc['status'],
                        'is_template'             => $parentDoc['is_template'] ?? 1,
                        'parent_id'               => null,
                        'used_by_teacher_id'      => null,
                        'created_by'              => $parentDoc['created_by'],
                    ];

                    $newParentId = (int)$this->insert($newParentPayload);

                    // Pindahkan pointer child dokumen kelas pada level ini ke induk baru tanpa mengubah document_id penilaiannya
                    if (!empty($childIds)) {
                        $this->whereIn('id', $childIds)->set([
                            'parent_id'   => $newParentId,
                            'fase'        => $lvlFase,
                            'level_kelas' => $lvl,
                        ])->update();
                    }

                    // Jika terdapat rubrik/penilaian/pelaksanaan/laporan langsung pada dokumen induk lama untuk siswa di level ini, salin/pindahkan dengan pemetaan ID rubrik
                    $rubrikIdMap = [];
                    if (!empty($parentRubriks)) {
                        foreach ($parentRubriks as $pr) {
                            $this->db->table('kokurikuler_rubrik')->insert([
                                'document_id'    => $newParentId,
                                'dimensi_profil' => $pr['dimensi_profil'],
                                'sub_dimensi'    => $pr['sub_dimensi'],
                                'aspek_dinilai'  => $pr['aspek_dinilai'],
                                'urutan'         => $pr['urutan'],
                                'created_at'     => $now,
                            ]);
                            $newRubrikId = (int)$this->db->insertID();
                            $rubrikIdMap[(int)$pr['id']] = $newRubrikId;
                        }
                    }

                    $directPenilaianRows = $this->db->table('kokurikuler_penilaian kp')
                        ->select('kp.id, kp.penilaian_detail')
                        ->join('student_records sr', 'sr.student_id = kp.student_id AND sr.academic_year_id = ' . (int)$parentDoc['year_id'] . ' AND sr.status = "aktif"', 'inner')
                        ->join('classes c', 'c.id = sr.class_id', 'inner')
                        ->where('kp.document_id', $parentDocId)
                        ->where('c.level', $lvl)
                        ->get()
                        ->getResultArray();

                    foreach ($directPenilaianRows as $dp) {
                        $detailArr = json_decode($dp['penilaian_detail'] ?? '{}', true);
                        if (is_array($detailArr) && !empty($rubrikIdMap)) {
                            $remapped = [];
                            foreach ($detailArr as $rId => $val) {
                                $targetRId = $rubrikIdMap[(int)$rId] ?? $rId;
                                $remapped[(string)$targetRId] = $val;
                            }
                            $detailJson = json_encode($remapped, JSON_UNESCAPED_UNICODE);
                        } else {
                            $detailJson = $dp['penilaian_detail'];
                        }
                        $this->db->table('kokurikuler_penilaian')
                            ->where('id', (int)$dp['id'])
                            ->update([
                                'document_id'      => $newParentId,
                                'penilaian_detail' => $detailJson,
                            ]);
                    }

                    if (!empty($parentPelaksanaan)) {
                        foreach ($parentPelaksanaan as $pp) {
                            $pelaksanaanModel->insert([
                                'document_id'             => $newParentId,
                                'pertemuan_ke'            => $pp['pertemuan_ke'],
                                'status'                  => $pp['status'],
                                'tanggal_pelaksanaan'     => $pp['tanggal_pelaksanaan'],
                                'catatan_pelaksanaan'     => $pp['catatan_pelaksanaan'],
                                'dokumentasi'             => $pp['dokumentasi'],
                                'alasan_tidak_terlaksana' => $pp['alasan_tidak_terlaksana'],
                                'created_by'              => $pp['created_by'],
                            ]);
                        }
                    }

                    if (!empty($parentLaporan)) {
                        $this->db->table('kokurikuler_laporan')->insert([
                            'document_id' => $newParentId,
                            'refleksi'    => $parentLaporan['refleksi'],
                            'rekomendasi' => $parentLaporan['rekomendasi'],
                            'created_by'  => $parentLaporan['created_by'],
                            'created_at'  => $now,
                            'updated_at'  => $now,
                        ]);
                    }

                    // Sinkronkan kelas aktif lain di level ini jika memang tidak ada penilaian langsung di parent
                    if (($parentDoc['status'] ?? '') === 'completed' && empty($directPenilaianRows)) {
                        $this->syncParentPlanToClasses($newParentId);
                    }

                    $createdPlans[] = [
                        'id'        => $newParentId,
                        'level'     => $lvl,
                        'has_usage' => $hasUsage,
                    ];
                } else {
                    // Draft yang masih kosong pada level ini: hapus turunan kosong jika ada
                    foreach ($childIds as $chId) {
                        $pelaksanaanModel->where('document_id', (int)$chId)->delete();
                        $rubrikModel->where('document_id', (int)$chId)->delete();
                        $this->delete((int)$chId);
                    }
                    $cleanedLevels[] = $lvl;
                }
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                return ['success' => false, 'message' => 'Gagal memisahkan dokumen perencanaan per level (transaksi dibatalkan).'];
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', '[Kokurikuler::splitMultiLevelPlan] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Terjadi kesalahan saat memisahkan perencanaan: ' . $e->getMessage()];
        }

        // Pastikan turunan level primer tetap tersinkron jika dokumen completed & tidak ada penilaian langsung
        $hasDirectParentPenilaian = $this->db->table('kokurikuler_penilaian')->where('document_id', $parentDocId)->countAllResults() > 0;
        if (($parentDoc['status'] ?? '') === 'completed' && !$hasDirectParentPenilaian) {
            $this->syncParentPlanToClasses($parentDocId);
        }

        return [
            'success'        => true,
            'primary_id'     => $parentDocId,
            'primary_level'  => $primaryLevel,
            'created_plans'  => $createdPlans,
            'cleaned_levels' => $cleanedLevels,
            'message'        => 'Perencanaan berhasil dipisahkan menjadi dokumen per level. Seluruh data penilaian, pelaksanaan, dan pelaporan yang sudah masuk tetap utuh.',
        ];
    }

    /**
     * Sinkronkan semua perencanaan sumber selesai (dari Admin maupun Wali Kelas lain selevel) untuk kelas wali kelas tertentu.
     */
    public function syncAdminPlansForTeacher(int $userId, int $teacherId): int
    {
        if ($teacherId <= 0) {
            return 0;
        }

        $waliClasses = $this->db->table('classes')
            ->where('teacher_id', $teacherId)
            ->where('is_active', 1)
            ->get()
            ->getResultArray();

        if (empty($waliClasses)) {
            return 0;
        }

        $parentDocs = $this->where('status', 'completed')
            ->where('parent_id IS NULL', null, false)
            ->findAll();

        if (empty($parentDocs)) {
            return 0;
        }

        $provisioned = 0;
        foreach ($waliClasses as $cls) {
            $classId = (int)$cls['id'];
            $classLevel = trim((string)$cls['level']);

            foreach ($parentDocs as $parentDoc) {
                $sourceClassId = (int)($parentDoc['class_id'] ?? 0);
                if ($sourceClassId > 0 && $sourceClassId === $classId) {
                    continue;
                }

                $levels = self::parseLevels($parentDoc['level_kelas'] ?? '');
                if (!in_array($classLevel, $levels, true)) {
                    continue;
                }

                $existing = $this->where('parent_id', $parentDoc['id'])
                    ->where('class_id', $classId)
                    ->first();

                if (!$existing) {
                    $newData = $this->buildClassCopyPayload($parentDoc, $classId, $classLevel, $userId, $teacherId);
                    if ($this->insert($newData)) {
                        $provisioned++;
                    }
                } elseif ((int)($existing['used_by_teacher_id'] ?? 0) !== $teacherId) {
                    $this->update($existing['id'], ['used_by_teacher_id' => $teacherId]);
                }
            }
        }

        return $provisioned;
    }

    /**
     * Get document with full details
     */
    public function getDocumentWithDetails($id)
    {
        return $this->select('kokurikuler_documents.*, users.fullname as creator_name, academic_years.year as year_name, classes.name as class_name')
            ->join('users', 'users.id = kokurikuler_documents.created_by', 'left')
            ->join('academic_years', 'academic_years.id = kokurikuler_documents.year_id', 'left')
            ->join('classes', 'classes.id = kokurikuler_documents.class_id', 'left')
            ->where('kokurikuler_documents.id', $id)
            ->first();
    }
}
