<?php

namespace App\Models\Finance;

use CodeIgniter\Model;

class FinPembayaranModel extends Model
{
    protected $table            = 'fin_pembayaran';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'tagihan_id',
        'tanggal',
        'jumlah_bayar',
        'angsuran_ke',
        'cara_bayar',
        'keterangan',
        'sinkronisasi_pos',
        'sinkron_id',
        'created_by',
    ];
    protected $useTimestamps    = true;
}
