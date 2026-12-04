<?php

namespace App\Models;

use CodeIgniter\Model;

class RaporNoteModel extends Model
{
    protected $table            = 'rapor_notes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'student_id',
        'academic_year_id',
        'semester',
        'class_id',
        'teacher_note',
        'promotion_status',
        'promotion_class_name',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Ambil catatan wali kelas untuk seluruh siswa di suatu kelas & semester
     */
    public function getNotesByClass(int $classId, int $yearId, string $semester): array
    {
        $rows = $this->where('class_id', $classId)
            ->where('academic_year_id', $yearId)
            ->where('semester', (string) $semester)
            ->findAll();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['student_id']] = $row;
        }
        return $map;
    }

    /**
     * Upsert catatan wali kelas per siswa
     */
    public function saveNote(array $data): bool
    {
        $existing = $this->where('student_id', (int) $data['student_id'])
            ->where('academic_year_id', (int) $data['academic_year_id'])
            ->where('semester', (string) $data['semester'])
            ->first();

        if ($existing) {
            return (bool) $this->update($existing['id'], $data);
        }

        return (bool) $this->insert($data);
    }

    /**
     * Upsert catatan wali kelas secara masal untuk satu kelas & semester dalam transaksi.
     *
     * @param int    $classId
     * @param int    $yearId
     * @param string $semester
     * @param array  $items
     * @return int|false Jumlah siswa yang diproses, atau false jika transaksi gagal
     */
    public function saveNotesBulk(int $classId, int $yearId, string $semester, array $items)
    {
        if (empty($items)) {
            return 0;
        }

        $studentIds = array_values(array_unique(array_filter(array_map(
            static fn($item) => (int) ($item['student_id'] ?? 0),
            $items
        ))));

        if (empty($studentIds)) {
            return 0;
        }

        // Pre-fetch existing notes dalam 1 query agar tidak terjadi N+1 query
        $existingRows = $this->whereIn('student_id', $studentIds)
            ->where('academic_year_id', $yearId)
            ->where('semester', (string) $semester)
            ->findAll();

        $existingMap = [];
        foreach ($existingRows as $row) {
            $existingMap[(int) $row['student_id']] = $row;
        }

        $this->db->transStart();
        $processed = 0;

        foreach ($items as $item) {
            $sid = (int) ($item['student_id'] ?? 0);
            if ($sid <= 0) {
                continue;
            }

            $payload = [
                'student_id'       => $sid,
                'academic_year_id' => $yearId,
                'semester'         => (string) $semester,
                'class_id'         => $classId,
                'teacher_note'     => (string) ($item['teacher_note'] ?? ''),
            ];

            if ((string) $semester === '2') {
                $payload['promotion_status']     = $item['promotion_status'] ?? null;
                $payload['promotion_class_name'] = $item['promotion_class_name'] ?? null;
            }

            if (isset($existingMap[$sid])) {
                $this->update($existingMap[$sid]['id'], $payload);
            } else {
                if ((string) $semester !== '2') {
                    $payload['promotion_status']     = null;
                    $payload['promotion_class_name'] = null;
                }
                $this->insert($payload);
            }

            $processed++;
        }

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return false;
        }

        return $processed;
    }
}
