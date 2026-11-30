<?php

namespace App\Models\Finance;

use CodeIgniter\Model;

class FinTransaksiPosModel extends Model
{
    protected $table            = 'fin_transaksi_pos';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'pos_bayar_id',
        'tanggal',
        'tipe',
        'jumlah',
        'keterangan',
        'sinkron_id',
        'created_by',
    ];
    protected $useTimestamps    = true;
}
