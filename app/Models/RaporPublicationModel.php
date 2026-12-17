<?php

namespace App\Models;

use CodeIgniter\Model;

class RaporPublicationModel extends Model
{
    protected $table            = 'rapor_semester_publications';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'academic_year_id',
        'semester',
        'class_id',
        'is_published',
        'published_at',
        'published_by',
        'unpublished_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getPublication(int $yearId, string $semester, int $classId): ?array
    {
        if (!$this->db->tableExists($this->table)) {
            return null;
        }

        return $this->where('academic_year_id', $yearId)
            ->where('semester', (string) $semester)
            ->where('class_id', $classId)
            ->first();
    }

    public function isPublished(int $yearId, string $semester, int $classId): bool
    {
        $row = $this->getPublication($yearId, $semester, $classId);
        return !empty($row['is_published']);
    }

    public function getClassPublicationsMap(int $yearId, string $semester): array
    {
        if (!$this->db->tableExists($this->table)) {
            return [];
        }

        $rows = $this->where('academic_year_id', $yearId)
            ->where('semester', (string) $semester)
            ->findAll();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['class_id']] = $row;
        }
        return $map;
    }

    public function getStudentPublicationsMap(int $yearId, int $classId): array
    {
        $map = ['1' => null, '2' => null];
        if (!$this->db->tableExists($this->table) || $yearId <= 0 || $classId <= 0) {
            return $map;
        }

        $rows = $this->where('academic_year_id', $yearId)
            ->where('class_id', $classId)
            ->findAll();

        foreach ($rows as $row) {
            $sem = (string) ($row['semester'] ?? '');
            if (in_array($sem, ['1', '2'], true)) {
                $map[$sem] = $row;
            }
        }
        return $map;
    }

    public function setPublicationStatus(int $yearId, string $semester, int $classId, bool $publish, int $userId): bool
    {
        if (!$this->db->tableExists($this->table)) {
            return false;
        }

        $existing = $this->getPublication($yearId, $semester, $classId);
        $now = date('Y-m-d H:i:s');

        $payload = [
            'is_published' => $publish ? 1 : 0,
            'published_by' => $userId > 0 ? $userId : null,
        ];
        if ($publish) {
            $payload['published_at'] = $now;
        } else {
            $payload['unpublished_at'] = $now;
        }

        if ($existing) {
            return (bool) $this->update((int) $existing['id'], $payload);
        }

        return (bool) $this->insert(array_merge([
            'academic_year_id' => $yearId,
            'semester'         => (string) $semester,
            'class_id'         => $classId,
        ], $payload));
    }
}
