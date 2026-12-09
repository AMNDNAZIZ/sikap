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

        return $syncedCount;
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
