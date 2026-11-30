<?php

namespace App\Models\Finance;

use CodeIgniter\Model;

class FinPosBayarModel extends Model
{
    protected $table            = 'fin_pos_bayar';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['nama_pos', 'keterangan', 'aktif'];
    protected $useTimestamps    = true;
}
