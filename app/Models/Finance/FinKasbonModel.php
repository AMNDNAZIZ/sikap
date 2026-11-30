<?php

namespace App\Models\Finance;

use CodeIgniter\Model;

class FinKasbonModel extends Model
{
    protected $table            = 'fin_kasbon';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'teacher_id',
        'tanggal',
        'nama',
        'jumlah',
        'dibayar',
        'status',
        'keterangan',
        'created_by',
    ];
    protected $useTimestamps    = true;
}
