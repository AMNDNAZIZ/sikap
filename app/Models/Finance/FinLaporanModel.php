<?php

namespace App\Models\Finance;

use CodeIgniter\Model;

class FinLaporanModel extends Model
{
    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    public function terima_per_tahun($tahunAjaranId, $posBayarId = null)
    {
        $builder = $this->db->table('fin_pembayaran p')
            ->select('ta.year AS tahun_ajaran, ta.year AS nama, SUM(p.jumlah_bayar) AS total')
            ->join('fin_tagihan_siswa t', 't.id = p.tagihan_id')
            ->join('fin_jenis_bayar j', 'j.id = t.jenis_bayar_id')
            ->join('fin_pos_bayar pos', 'pos.id = j.pos_bayar_id')
            ->join('academic_years ta', 'ta.id = t.academic_year_id')
            ->where('t.academic_year_id', $tahunAjaranId);

        if ($posBayarId) {
            $builder->where('pos.id', $posBayarId);
        }

        $row = $builder->groupBy('ta.id')->get()->getRowArray();
        if ($row) {
            return $row;
        }

        $ta = $this->db->table('academic_years')->where('id', $tahunAjaranId)->get()->getRowArray();
        if (!$ta) {
            return null;
        }

        return [
            'tahun_ajaran' => $ta['year'],
            'nama'         => $ta['year'],
            'total'        => 0,
        ];
    }

    public function terima_bulanan($tahunAjaranId): array
    {
        return $this->db->table('fin_pembayaran p')
            ->select('MONTH(p.tanggal) AS bulan, SUM(p.jumlah_bayar) AS total')
            ->join('fin_tagihan_siswa t', 't.id = p.tagihan_id')
            ->where('t.academic_year_id', $tahunAjaranId)
            ->where('t.tipe', 'bulanan')
            ->groupBy('MONTH(p.tanggal)')
            ->orderBy('MONTH(p.tanggal)', 'asc')
            ->get()
            ->getResultArray();
    }

    public function terima_rentang(?string $startDate, ?string $endDate, ?int $posBayarId = null): array
    {
        $builder = $this->db->table('fin_pembayaran p')
            ->select('ta.year AS tahun_ajaran, ta.year AS nama, SUM(p.jumlah_bayar) AS total')
            ->join('fin_tagihan_siswa t', 't.id = p.tagihan_id')
            ->join('fin_jenis_bayar j', 'j.id = t.jenis_bayar_id')
            ->join('fin_pos_bayar pos', 'pos.id = j.pos_bayar_id')
            ->join('academic_years ta', 'ta.id = t.academic_year_id');

        if ($startDate) {
            $builder->where('p.tanggal >=', $startDate);
        }

        if ($endDate) {
            $builder->where('p.tanggal <=', $endDate);
        }

        if ($posBayarId) {
            $builder->where('pos.id', $posBayarId);
        }

        return $builder->groupBy('ta.id')->orderBy('ta.start_date', 'desc')->orderBy('ta.id', 'desc')->get()->getResultArray();
    }
}
