<?php

namespace App\Models\Finance;

use CodeIgniter\Model;

class FinKasbonBayarModel extends Model
{
    protected $table            = 'fin_kasbon_bayar';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'kasbon_id',
        'tanggal',
        'jumlah',
        'keterangan',
        'created_by',
    ];
    protected $useTimestamps    = true;
}
