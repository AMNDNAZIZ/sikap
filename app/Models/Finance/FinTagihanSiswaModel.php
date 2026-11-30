<?php

namespace App\Models\Finance;

use CodeIgniter\Model;

class FinTagihanSiswaModel extends Model
{
    protected $table            = 'fin_tagihan_siswa';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'student_id',
        'jenis_bayar_id',
        'academic_year_id',
        'tipe',
        'bulan',
        'jumlah',
        'terbayar',
        'status',
        'cara_bayar',
    ];
    protected $useTimestamps    = true;
}
