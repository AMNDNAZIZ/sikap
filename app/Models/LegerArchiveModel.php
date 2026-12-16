<?php
// 🎯 Standar Skill Diterapkan: database-design-quality-review (DB)

namespace App\Models;

use CodeIgniter\Model;

class LegerArchiveModel extends Model
{
    protected $table         = 'leger_archives';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'academic_year_id',
        'semester',
        'class_id',
        'wali_teacher_id',
        'wali_name',
        'wali_nip',
        'principal_name',
        'principal_nip',
        'historical_class_name',
        'created_by',
    ];

    /**
     * Ambil arsip metadata leger untuk tahun ajaran, semester, dan kelas tertentu.
     */
    public function getArchive(int $academicYearId, string $semester, int $classId): ?array
    {
        $sem = ($semester === '1' || strtolower($semester) === 'ganjil') ? 'ganjil' : 'genap';

        $row = $this->where('academic_year_id', $academicYearId)
            ->where('semester', $sem)
            ->where('class_id', $classId)
            ->first();

        return $row ?: null;
    }

    /**
     * Simpan atau perbarui arsip metadata leger.
     */
    public function upsertArchive(array $data): bool
    {
        $yearId  = (int) ($data['academic_year_id'] ?? 0);
        $classId = (int) ($data['class_id'] ?? 0);
        $sem     = (($data['semester'] ?? 'ganjil') === '1' || strtolower((string) ($data['semester'] ?? '')) === 'ganjil')
            ? 'ganjil'
            : 'genap';

        if (!$yearId || !$classId) {
            return false;
        }

        $data['semester'] = $sem;
        $existing = $this->getArchive($yearId, $sem, $classId);

        if ($existing) {
            return (bool) $this->update($existing['id'], $data);
        }

        return (bool) $this->insert($data);
    }
}
