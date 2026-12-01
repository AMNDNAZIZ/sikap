<?php

namespace App\Controllers\Admin\Finance;

use App\Controllers\BaseController;
use App\Models\Finance\FinLaporanModel;
use App\Models\Finance\FinPosBayarModel;
use App\Models\AcademicYearModel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class LaporanLainController extends BaseController
{
    protected FinLaporanModel $laporanModel;
    protected AcademicYearModel $tahunModel;
    protected FinPosBayarModel $posModel;

    public function __construct()
    {
        $this->laporanModel = new FinLaporanModel();
        $this->tahunModel = new AcademicYearModel();
        $this->posModel = new FinPosBayarModel();
        helper(['finance']);
    }

    public function index()
    {
        return view('admin/finance/laporan_lain/per_tahun', [
            'data'      => null,
            'tahunList' => $this->tahunModel->orderBy('start_date', 'DESC')->orderBy('year', 'DESC')->orderBy('id', 'DESC')->findAll(),
            'posList'   => $this->posModel->where('aktif', 1)->findAll(),
            'tahun'     => null,
            'pos'       => null,
        ]);
    }

    public function terimaPerTahun()
    {
        $tahun  = $this->request->getGet('tahun');
        $posRaw = $this->request->getGet('pos');
        $pos    = $posRaw ? (int) $posRaw : null;
        $export = $this->request->getGet('export');

        $result = $tahun ? $this->laporanModel->terima_per_tahun($tahun, $pos) : null;
        if ($export && $result) {
            $this->exportExcel([[$result['tahun_ajaran'], (float) $result['total']]], ['Tahun Ajaran', 'Total'], 'laporan_per_tahun.xlsx');
        }

        return view('admin/finance/laporan_lain/per_tahun', [
            'data'      => $result,
            'tahunList' => $this->tahunModel->orderBy('start_date', 'DESC')->orderBy('year', 'DESC')->orderBy('id', 'DESC')->findAll(),
            'posList'   => $this->posModel->where('aktif', 1)->findAll(),
            'tahun'     => $tahun,
            'pos'       => $posRaw,
        ]);
    }

    public function terimaBulanan()
    {
        $tahun  = $this->request->getGet('tahun');
        $export = $this->request->getGet('export');

        $rows = $tahun ? $this->laporanModel->terima_bulanan($tahun) : null;

        if ($export && !empty($rows)) {
            $data = array_map(fn($r) => [finance_month_name((int) $r['bulan']), (float) $r['total']], $rows);
            $this->exportExcel($data, ['Bulan', 'Total'], "laporan_bulanan_$tahun.xlsx");
        }

        return view('admin/finance/laporan_lain/per_bulan', [
            'data'      => $rows,
            'tahunList' => $this->tahunModel->orderBy('start_date', 'DESC')->orderBy('year', 'DESC')->orderBy('id', 'DESC')->findAll(),
            'tahun'     => $tahun,
        ]);
    }

    public function terimaRentang()
    {
        $start  = $this->request->getGet('start');
        $end    = $this->request->getGet('end');
        $pos    = $this->request->getGet('pos');
        $export = $this->request->getGet('export');

        if (!$start || !$end || !$pos) {
            return view('admin/finance/laporan_lain/rentang', [
                'data'    => null,
                'posList' => $this->posModel->where('aktif', 1)->findAll(),
                'start'   => $start,
                'end'     => $end,
                'pos'     => $pos,
            ]);
        }

        $result = $this->laporanModel->terima_rentang($start, $end, $pos);

        if ($export && !empty($result)) {
            $rows = array_map(fn($r) => [$r['tahun_ajaran'], (float)$r['total']], $result);
            $this->exportExcel($rows, ['Tahun Ajaran', 'Total Penerimaan'], "laporan_rentang_{$start}_{$end}.xlsx");
        }

        return view('admin/finance/laporan_lain/rentang', [
            'data'    => $result,
            'posList' => $this->posModel->where('aktif', 1)->findAll(),
            'start'   => $start,
            'end'     => $end,
            'pos'     => $pos,
        ]);
    }

    public function exportPerTahun()
    {
        $_GET['export'] = 1;
        return $this->terimaPerTahun();
    }

    public function exportPerBulan()
    {
        $_GET['export'] = 1;
        return $this->terimaBulanan();
    }

    public function exportRentang()
    {
        $_GET['export'] = 1;
        return $this->terimaRentang();
    }

    private function exportExcel(array $rows, array $heading, string $filename)
    {
        if (ob_get_length()) {
            ob_end_clean();
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($heading, null, 'A1');
        $sheet->fromArray($rows, null, 'A2');

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header("Content-Disposition: attachment;filename=\"$filename\"");
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}
