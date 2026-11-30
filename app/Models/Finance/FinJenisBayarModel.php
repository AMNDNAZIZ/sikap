<?php

namespace App\Models\Finance;

use CodeIgniter\Model;

class FinJenisBayarModel extends Model
{
    protected $table            = 'fin_jenis_bayar';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'pos_bayar_id',
        'academic_year_id',
        'nama_jenis_bayar',
        'tipe',
        'tarif_default',
        'wajib',
    ];
    protected $useTimestamps    = true;

    public function withRelations()
    {
        return $this->select('fin_jenis_bayar.*, fin_pos_bayar.nama_pos, academic_years.year as tahun_ajaran')
            ->join('fin_pos_bayar', 'fin_pos_bayar.id = fin_jenis_bayar.pos_bayar_id', 'left')
            ->join('academic_years', 'academic_years.id = fin_jenis_bayar.academic_year_id', 'left');
    }
}
