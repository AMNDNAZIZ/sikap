<?php

namespace App\Models;

use CodeIgniter\Model;

class AcademicYearModel extends Model
{
    protected $table = 'academic_years';
    protected $primaryKey = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = ['year', 'start_date', 'end_date', 'is_active', 'formatif_weight', 'sumatif_weight', 'school_days'];
    protected $afterFind     = ['addAliases'];

    protected function addAliases(array $data): array
    {
        if (isset($data['data'])) {
            if ($data['singleton']) {
                $data['data']['nama'] = $data['data']['year'] ?? '';
                $data['data']['aktif'] = $data['data']['is_active'] ?? 0;
            } else {
                foreach ($data['data'] as &$row) {
                    if (is_array($row)) {
                        $row['nama'] = $row['year'] ?? '';
                        $row['aktif'] = $row['is_active'] ?? 0;
                    }
                }
                unset($row);
            }
        }
        return $data;
    }

    public function getActiveYear()
    {
        // Cari berdasarkan flag is_active
        $active = $this->where('is_active', 1)->first();

        if ($active) {
            return $active;
        }

        // Jika tidak ada, fallback ke tahun ajaran terbaru
        return $this->orderBy('start_date', 'DESC')->first();
    }
}
