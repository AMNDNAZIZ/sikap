<?php

namespace App\Controllers\Admin\Finance;

use App\Controllers\BaseController;
use App\Models\Finance\FinPembayaranModel;
use App\Models\Finance\FinTagihanSiswaModel;
use App\Models\Finance\FinJenisBayarModel;
use App\Models\Finance\FinPosBayarModel;
use App\Models\StudentModel;
use App\Models\ClassModel;
use App\Models\AcademicYearModel;
use App\Libraries\FinanceWaGateway;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class LaporanController extends BaseController
{
    protected AcademicYearModel $tahunAjaranModel;
    protected ClassModel $kelasModel;
    protected FinTagihanSiswaModel $tagihanModel;
    protected FinJenisBayarModel $jenisBayarModel;
    protected FinPembayaranModel $pembayaranModel;
    protected StudentModel $studentModel;

    public function __construct()
    {
        $this->tahunAjaranModel = new AcademicYearModel();
        $this->kelasModel       = new ClassModel();
        $this->tagihanModel     = new FinTagihanSiswaModel();
        $this->jenisBayarModel  = new FinJenisBayarModel();
        $this->pembayaranModel  = new FinPembayaranModel();
        $this->studentModel     = new StudentModel();
        helper(['finance']);
    }

    /**
     * Halaman Utama Direktori / Pusat Laporan Keuangan
     */
    public function index()
    {
        $tahunAktif = $this->tahunAjaranModel->where('is_active', 1)->first();
        $tahunAjaranId = $tahunAktif['id'] ?? null;

        $db = \Config\Database::connect();

        // Ringkasan Penerimaan Bulan Ini
        $currentMonth = date('Y-m');
        $sumBulanIni = $db->table('fin_pembayaran')
            ->select('SUM(jumlah_bayar) as total')
            ->like('tanggal', $currentMonth)
            ->get()->getRowArray()['total'] ?? 0;

        // Ringkasan Total Tagihan & Terbayar
        $tagihanSummary = $db->table('fin_tagihan_siswa')
            ->select('SUM(jumlah) as total_tagihan, SUM(terbayar) as total_terbayar')
            ->where('academic_year_id', $tahunAjaranId)
            ->get()->getRowArray();

        $totalTagihan  = (float) ($tagihanSummary['total_tagihan'] ?? 0);
        $totalTerbayar = (float) ($tagihanSummary['total_terbayar'] ?? 0);
        $totalTunggakan = max(0, $totalTagihan - $totalTerbayar);

        // Jumlah Siswa Bertagihan
        $totalSiswaBertagihan = $db->table('fin_tagihan_siswa')
            ->select('COUNT(DISTINCT student_id) as total')
            ->where('academic_year_id', $tahunAjaranId)
            ->get()->getRowArray()['total'] ?? 0;

        return view('admin/finance/laporan/index', [
            'title'                => 'Pusat Laporan Keuangan & SPP',
            'tahunAktif'           => $tahunAktif,
            'sumBulanIni'          => (float) $sumBulanIni,
            'totalTagihan'         => $totalTagihan,
            'totalTerbayar'        => $totalTerbayar,
            'totalTunggakan'       => $totalTunggakan,
            'totalSiswaBertagihan' => (int) $totalSiswaBertagihan,
        ]);
    }

    public function harian()
    {
        $tanggal = $this->request->getGet('tanggal') ?? date('Y-m-d');
        $tahunAktif = $this->tahunAjaranModel->where('is_active', 1)->first();
        $tahunAjaranId = $this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? null);
        $jenisBayarId = $this->request->getGet('jenis_bayar_id');

        $data = $this->getHarianData($tanggal, $tahunAjaranId, $jenisBayarId);

        $jenisBayarQuery = $this->jenisBayarModel;
        if (!empty($tahunAjaranId)) {
            $jenisBayarQuery = $jenisBayarQuery->where('academic_year_id', $tahunAjaranId);
        }

        return view('admin/finance/laporan/harian', [
            'tanggal'         => $tanggal,
            'tahun_ajaran_id' => $tahunAjaranId,
            'tahun_ajaran'    => $this->tahunAjaranModel->orderBy('start_date', 'DESC')->orderBy('year', 'DESC')->orderBy('id', 'DESC')->findAll(),
            'jenis_bayar_id'  => $jenisBayarId,
            'jenis_bayar'     => $jenisBayarQuery->orderBy('nama_jenis_bayar', 'ASC')->findAll(),
            'data'            => $data,
        ]);
    }

    public function harianPrint()
    {
        $tanggal       = $this->request->getGet('date') ?? ($this->request->getGet('tanggal') ?? date('Y-m-d'));
        $tahunAjaranId = $this->request->getGet('tahun_ajaran_id');
        $jenisBayarId  = $this->request->getGet('jenis_bayar_id');
        $data          = $this->getHarianData($tanggal, $tahunAjaranId, $jenisBayarId);

        return view('admin/finance/laporan/harian_print', [
            'title'   => 'Laporan Penerimaan Harian - ' . date('d-m-Y', strtotime($tanggal)),
            'tanggal' => $tanggal,
            'data'    => $data,
        ]);
    }

    public function harianExport()
    {
        $tanggal       = $this->request->getGet('date') ?? ($this->request->getGet('tanggal') ?? date('Y-m-d'));
        $tahunAjaranId = $this->request->getGet('tahun_ajaran_id');
        $jenisBayarId  = $this->request->getGet('jenis_bayar_id');
        $data          = $this->getHarianData($tanggal, $tahunAjaranId, $jenisBayarId);

        $rows = [];
        $no = 1;
        $total = 0;
        foreach ($data as $r) {
            $total += $r['jumlah'];
            $rows[] = [$no++, $r['nis'], $r['nama'], $r['jenis'] . ' (' . ucfirst($r['tipe']) . ')', $r['jumlah'], $r['keterangan'] ?? '-'];
        }
        $rows[] = ['', '', '', 'TOTAL', $total, ''];

        $this->exportExcelDirect($rows, ['No', 'NIS', 'Nama Siswa', 'Jenis Pembayaran', 'Jumlah (Rp)', 'Keterangan'], "laporan_harian_{$tanggal}.xlsx");
    }

    private function getHarianData($tanggal, $tahunAjaranId = null, $jenisBayarId = null): array
    {
        $query = $this->pembayaranModel
            ->select('fin_pembayaran.*, students.name as nama, students.nis, fin_jenis_bayar.nama_jenis_bayar, fin_jenis_bayar.tipe')
            ->join('fin_tagihan_siswa', 'fin_tagihan_siswa.id = fin_pembayaran.tagihan_id')
            ->join('students', 'students.id = fin_tagihan_siswa.student_id')
            ->join('fin_jenis_bayar', 'fin_jenis_bayar.id = fin_tagihan_siswa.jenis_bayar_id')
            ->where('fin_pembayaran.tanggal', $tanggal);

        if (!empty($tahunAjaranId)) {
            $query->where('fin_jenis_bayar.academic_year_id', $tahunAjaranId);
        }
        if (!empty($jenisBayarId)) {
            $query->where('fin_jenis_bayar.id', $jenisBayarId);
        }

        $pembayaran = $query->findAll();
        $data = [];

        foreach ($pembayaran as $p) {
            $key = $p['nis'] . '|' . $p['nama_jenis_bayar'];
            if ($p['tipe'] === 'bulanan') {
                if (!isset($data[$key])) {
                    $data[$key] = [
                        'nis'    => $p['nis'],
                        'nama'   => $p['nama'],
                        'jenis'  => $p['nama_jenis_bayar'],
                        'jumlah' => 0,
                        'tipe'   => $p['tipe'],
                    ];
                }
                $data[$key]['jumlah'] += $p['jumlah_bayar'];
            } else {
                $data[uniqid()] = [
                    'nis'        => $p['nis'],
                    'nama'       => $p['nama'],
                    'jenis'      => $p['nama_jenis_bayar'],
                    'jumlah'     => $p['jumlah_bayar'],
                    'tipe'       => $p['tipe'],
                    'keterangan' => $p['keterangan'] ?? '-',
                ];
            }
        }

        return $data;
    }

    public function periode()
    {
        $start   = $this->request->getGet('start') ?? date('Y-m-01');
        $end     = $this->request->getGet('end') ?? date('Y-m-d');
        $kelasId = $this->request->getGet('kelas_id');

        $kelasList = $this->kelasModel->orderBy('level', 'ASC')->orderBy('name', 'ASC')->findAll();
        $data      = $this->getPeriodeData($start, $end, $kelasId);

        return view('admin/finance/laporan/periode', [
            'kelasList' => array_map(fn($k) => ['kelas_id' => $k['id'], 'nama_kelas' => $k['name']], $kelasList),
            'kelasId'   => $kelasId,
            'start'     => $start,
            'end'       => $end,
            'data'      => $data,
        ]);
    }

    public function periodePrint()
    {
        $start   = $this->request->getGet('start') ?? date('Y-m-01');
        $end     = $this->request->getGet('end') ?? date('Y-m-d');
        $kelasId = $this->request->getGet('kelas_id');
        $data    = $this->getPeriodeData($start, $end, $kelasId);

        return view('admin/finance/laporan/periode_print', [
            'title' => "Laporan Penerimaan Periode ({$start} s/d {$end})",
            'start' => $start,
            'end'   => $end,
            'data'  => $data,
        ]);
    }

    public function periodeExport()
    {
        $start   = $this->request->getGet('start') ?? date('Y-m-01');
        $end     = $this->request->getGet('end') ?? date('Y-m-d');
        $kelasId = $this->request->getGet('kelas_id');
        $data    = $this->getPeriodeData($start, $end, $kelasId);

        $rows = [];
        $no = 1;
        $grandTotal = 0;
        foreach ($data as $kelas => $siswaList) {
            foreach ($siswaList as $siswa => $transList) {
                foreach ($transList as $jenis => $row) {
                    $grandTotal += $row['jumlah'];
                    $rows[] = [$no++, $kelas, $siswa, (is_array($row) && isset($row['jenis']) ? $row['jenis'] : $jenis) . ' (' . ($row['tipe'] ?? '') . ')', $row['jumlah'], $row['keterangan'] ?? '-'];
                }
            }
        }
        $rows[] = ['', '', '', 'GRAND TOTAL', $grandTotal, ''];

        $this->exportExcelDirect($rows, ['No', 'Kelas', 'NIS - Nama Siswa', 'Jenis Pembayaran', 'Jumlah (Rp)', 'Keterangan'], "laporan_periode_{$start}_{$end}.xlsx");
    }

    private function getPeriodeData($start, $end, $kelasId): array
    {
        $query = $this->pembayaranModel
            ->select('fin_pembayaran.*, students.name as nama, students.nis, classes.name as nama_kelas, classes.id as kelas_id, fin_jenis_bayar.nama_jenis_bayar, fin_jenis_bayar.tipe')
            ->join('fin_tagihan_siswa', 'fin_tagihan_siswa.id = fin_pembayaran.tagihan_id')
            ->join('students', 'students.id = fin_tagihan_siswa.student_id')
            ->join('fin_jenis_bayar', 'fin_jenis_bayar.id = fin_tagihan_siswa.jenis_bayar_id')
            ->join('student_records', 'student_records.student_id = students.id AND student_records.academic_year_id = fin_tagihan_siswa.academic_year_id', 'left')
            ->join('classes', 'classes.id = student_records.class_id', 'left')
            ->where('fin_pembayaran.tanggal >=', $start)
            ->where('fin_pembayaran.tanggal <=', $end);

        if ($kelasId) {
            $query->where('student_records.class_id', $kelasId);
        }

        $result = $query->orderBy('classes.name')->orderBy('students.name')->findAll();
        $data = [];

        foreach ($result as $row) {
            $kelas = $row['nama_kelas'] ?: 'Tanpa Kelas';
            $siswa = "{$row['nis']} - {$row['nama']}";
            $jenis = $row['nama_jenis_bayar'];
            $tipe  = $row['tipe'];

            if (!isset($data[$kelas][$siswa])) {
                $data[$kelas][$siswa] = [];
            }

            if ($tipe === 'bulanan') {
                if (!isset($data[$kelas][$siswa][$jenis])) {
                    $data[$kelas][$siswa][$jenis] = [
                        'tipe'       => $tipe,
                        'jumlah'     => 0,
                        'keterangan' => '-',
                    ];
                }
                $data[$kelas][$siswa][$jenis]['jumlah'] += $row['jumlah_bayar'];
            } else {
                $data[$kelas][$siswa][] = [
                    'tipe'       => $tipe,
                    'jenis'      => $jenis,
                    'jumlah'     => $row['jumlah_bayar'],
                    'keterangan' => $row['keterangan'] ?? '-',
                ];
            }
        }

        return $data;
    }

    public function yayasan()
    {
        $data = $this->getYayasanCalculationData();
        $data['canManage'] = can_manage_finance_all();
        return view('admin/finance/laporan/yayasan', $data);
    }

    public function updatePersentaseYayasan()
    {
        if (!can_manage_finance_all()) {
            return redirect()->back()->with('error', 'Akses ditolak. Pengaturan persentase yayasan hanya dapat diubah oleh Staf Utama / Bendahara.');
        }

        $persen = (float) $this->request->getPost('finance_persentase_yayasan');
        $persen = max(0, min(100, $persen));

        $settingsModel = new \App\Models\SettingsModel();
        $settingsModel->setValue('finance_persentase_yayasan', (string) $persen);

        return redirect()->back()->with('success', "Persentase bagian Yayasan berhasil disimpan: {$persen}%");
    }

    public function yayasanPrint()
    {
        $data = $this->getYayasanCalculationData();
        return view('admin/finance/laporan/yayasan_print', $data);
    }

    public function yayasanExport()
    {
        $d = $this->getYayasanCalculationData();
        $bulanNama = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $rows = [];
        $no = 1;
        foreach ($d['data'] as $row) {
            $tagihanBulan = $bulanNama[$row['tagihan_bulan']] ?? '-';
            $rows[] = [
                $no++,
                date('d/m/Y', strtotime($row['tanggal'])),
                $row['nis'] . ' - ' . $row['nama'],
                $row['nama_kelas'] ?? '-',
                $row['nama_jenis_bayar'],
                $tagihanBulan,
                $row['jumlah_bayar'],
            ];
        }

        $rows[] = ['', '', '', '', '', 'TOTAL PENERIMAAN SPP', $d['totalPenerimaan']];
        $rows[] = ['', '', '', '', '', "BAGIAN YAYASAN ({$d['persentase']}%)", $d['totalYayasan']];
        $rows[] = ['', '', '', '', '', "OPERASIONAL SEKOLAH ({$d['persenSekolah']}%)", $d['totalSekolah']];

        $filename = "laporan_spp_yayasan_bulan_{$d['bulan']}_{$d['tahunBulan']}.xlsx";
        $this->exportExcelDirect($rows, ['No', 'Tanggal Bayar', 'NIS - Nama Siswa', 'Kelas', 'Jenis Pembayaran', 'Bulan Tagihan', 'Jumlah Bayar (Rp)'], $filename);
    }

    private function getYayasanCalculationData(): array
    {
        $tahunAjaranId = $this->request->getGet('tahun_ajaran_id');
        $semuaTahunAjaran = $this->tahunAjaranModel->orderBy('start_date', 'DESC')->orderBy('year', 'DESC')->orderBy('id', 'DESC')->findAll();

        if ($tahunAjaranId) {
            $tahunTerpilih = $this->tahunAjaranModel->find($tahunAjaranId);
        } else {
            $tahunTerpilih = $this->tahunAjaranModel->where('is_active', 1)->first() ?? ($semuaTahunAjaran[0] ?? null);
        }

        $bulanFilter = $this->request->getGet('bulan') ?: date('n');
        $bulanFilterInt = (int) $bulanFilter;

        $taLabel = $tahunTerpilih['year'] ?? ($tahunTerpilih['nama'] ?? '');
        $parts = explode('/', $taLabel);
        if (count($parts) == 2) {
            $tahunAwal  = (int) trim($parts[0]);
            $tahunAkhir = (int) trim($parts[1]);
        } else {
            $tahunAwal  = (int) date('Y');
            $tahunAkhir = $tahunAwal + 1;
        }

        $tahunBulan = ($bulanFilterInt >= 7 && $bulanFilterInt <= 12) ? $tahunAwal : $tahunAkhir;
        $bulanStr   = str_pad((string) $bulanFilterInt, 2, '0', STR_PAD_LEFT);
        $start      = date('Y-m-01', strtotime("$tahunBulan-$bulanStr-01"));
        $end        = date('Y-m-t', strtotime("$tahunBulan-$bulanStr-01"));

        $persentase = (float) get_setting('finance_persentase_yayasan', 0);

        $query = $this->pembayaranModel
            ->select('fin_pembayaran.*, students.name as nama, students.nis, classes.name as nama_kelas, classes.id as kelas_id, fin_jenis_bayar.nama_jenis_bayar, fin_tagihan_siswa.bulan as tagihan_bulan')
            ->join('fin_tagihan_siswa', 'fin_tagihan_siswa.id = fin_pembayaran.tagihan_id')
            ->join('students', 'students.id = fin_tagihan_siswa.student_id')
            ->join('fin_jenis_bayar', 'fin_jenis_bayar.id = fin_tagihan_siswa.jenis_bayar_id')
            ->join('student_records', 'student_records.student_id = students.id AND student_records.academic_year_id = fin_tagihan_siswa.academic_year_id', 'left')
            ->join('classes', 'classes.id = student_records.class_id', 'left')
            ->where('fin_jenis_bayar.tipe', 'bulanan')
            ->where('fin_pembayaran.tanggal >=', $start)
            ->where('fin_pembayaran.tanggal <=', $end);

        if ($tahunTerpilih) {
            $query->where('fin_tagihan_siswa.academic_year_id', $tahunTerpilih['id']);
        }

        $result = $query->orderBy('fin_pembayaran.tanggal', 'DESC')->findAll();
        $totalPenerimaan = array_sum(array_column($result, 'jumlah_bayar'));
        $totalYayasan    = ($totalPenerimaan * $persentase) / 100;
        $totalSekolah    = max(0, $totalPenerimaan - $totalYayasan);
        $persenSekolah   = max(0, 100 - $persentase);

        $school = (new \App\Models\SchoolModel())->first() ?: [];

        return [
            'title'            => 'Laporan Pembagian SPP Yayasan',
            'bulan'            => $bulanFilterInt,
            'tahunBulan'       => $tahunBulan,
            'data'             => $result,
            'totalPenerimaan'  => $totalPenerimaan,
            'persentase'       => $persentase,
            'totalYayasan'     => $totalYayasan,
            'persenSekolah'    => $persenSekolah,
            'totalSekolah'     => $totalSekolah,
            'tahunTerpilih'    => $tahunTerpilih,
            'semuaTahunAjaran' => $semuaTahunAjaran,
            'tahunAjaranId'    => $tahunAjaranId ?: ($tahunTerpilih['id'] ?? ''),
            'school'           => $school,
        ];
    }

    public function tagihan()
    {
        $kelasId          = $this->request->getGet('kelas_id');
        $semuaTahunAjaran = $this->tahunAjaranModel->orderBy('start_date', 'DESC')->orderBy('year', 'DESC')->orderBy('id', 'DESC')->findAll();
        $tahunAktif       = $this->tahunAjaranModel->where('is_active', 1)->first() ?? ($semuaTahunAjaran[0] ?? null);
        $tahunAjaranId    = $this->request->getGet('tahun_ajaran_id') ?: ($tahunAktif['id'] ?? null);

        $db = \Config\Database::connect();
        $kelasList = [];
        if ($tahunAjaranId) {
            $kelasList = $db->table('student_records sr')
                ->select('c.id as kelas_id, c.name as nama_kelas')
                ->join('classes c', 'c.id = sr.class_id')
                ->where('sr.academic_year_id', $tahunAjaranId)
                ->where('sr.class_id >', 0)
                ->groupBy('c.id, c.name, c.level')
                ->orderBy('c.level', 'ASC')
                ->orderBy('c.name', 'ASC')
                ->get()
                ->getResultArray();
        }
        if (empty($kelasList)) {
            $rawClasses = $this->kelasModel->orderBy('level', 'ASC')->orderBy('name', 'ASC')->findAll();
            $kelasList  = array_map(fn($k) => ['kelas_id' => $k['id'], 'nama_kelas' => $k['name']], $rawClasses);
        }

        $data = ($kelasId && $tahunAjaranId)
            ? $this->_getTagihanKelasSummaryData((int) $kelasId, (int) $tahunAjaranId)
            : [];

        $tahunTerpilih = $tahunAjaranId ? $this->tahunAjaranModel->find($tahunAjaranId) : $tahunAktif;

        return view('admin/finance/laporan/tagihan', [
            'kelasList'        => $kelasList,
            'kelasId'          => $kelasId,
            'semuaTahunAjaran' => $semuaTahunAjaran,
            'tahunAjaranId'    => $tahunAjaranId,
            'data'             => $data,
            'tahun'            => $tahunTerpilih['year'] ?? ($tahunTerpilih['nama'] ?? ($tahunAktif['year'] ?? '-')),
        ]);
    }

    private function _getTagihanKelasSummaryData(int $kelasId, int $tahunAjaranId): array
    {
        $db = \Config\Database::connect();
        $siswaList = $db->table('student_records sr')
            ->select('s.id, s.nis, s.name, s.parent_phone, s.guardian_phone, s.phone, sr.status as status_kelas')
            ->join('students s', 's.id = sr.student_id')
            ->where('sr.class_id', $kelasId)
            ->where('sr.academic_year_id', $tahunAjaranId)
            ->whereNotIn('sr.status', ['pindah', 'do'])
            ->orderBy('s.name', 'ASC')
            ->get()
            ->getResultArray();

        $data = [];
        foreach ($siswaList as $siswa) {
            $tagihan = $this->tagihanModel
                ->where('student_id', $siswa['id'])
                ->where('academic_year_id', $tahunAjaranId)
                ->findAll();

            $total   = array_sum(array_column($tagihan, 'jumlah'));
            $dibayar = array_sum(array_column($tagihan, 'terbayar'));
            $sisa    = $total - $dibayar;

            $data[] = [
                'siswa'   => [
                    'siswa_id' => $siswa['id'],
                    'nama'     => $siswa['name'],
                    'nis'      => $siswa['nis'],
                    'no_wa'    => finance_student_wa($siswa),
                    'status'   => $siswa['status_kelas'] ?: 'aktif',
                ],
                'total'   => $total,
                'dibayar' => $dibayar,
                'sisa'    => $sisa,
                'status'  => $dibayar == 0 ? 'Belum Bayar' : ($sisa > 0 ? 'Kurang Bayar' : 'Lunas'),
            ];
        }

        return $data;
    }

    public function tagihanDetail($siswaId)
    {
        $siswa = $this->studentModel->find($siswaId);
        if (!$siswa) {
            return redirect()->back()->with('error', 'Siswa tidak ditemukan');
        }

        $tahunAktif       = $this->tahunAjaranModel->where('is_active', 1)->first();
        $semuaTahunAjaran = $this->tahunAjaranModel->orderBy('start_date', 'DESC')->orderBy('year', 'DESC')->orderBy('id', 'DESC')->findAll();
        $tahunAjaranId    = $this->request->getGet('tahun_ajaran_id');

        $db = \Config\Database::connect();
        if (!$tahunAjaranId) {
            $hasTagihanAktif = $tahunAktif
                ? $this->tagihanModel->where('student_id', $siswaId)->where('academic_year_id', $tahunAktif['id'])->countAllResults() > 0
                : false;

            if ($hasTagihanAktif) {
                $tahunAjaranId = $tahunAktif['id'];
            } else {
                $latestTagihan = $this->tagihanModel
                    ->select('fin_tagihan_siswa.academic_year_id')
                    ->join('academic_years ay', 'ay.id = fin_tagihan_siswa.academic_year_id', 'left')
                    ->where('fin_tagihan_siswa.student_id', $siswaId)
                    ->orderBy('ay.start_date', 'DESC')
                    ->orderBy('fin_tagihan_siswa.academic_year_id', 'DESC')
                    ->first();

                if ($latestTagihan) {
                    $tahunAjaranId = $latestTagihan['academic_year_id'];
                } else {
                    $latestRecord = $db->table('student_records sr')
                        ->select('sr.academic_year_id')
                        ->join('academic_years ay', 'ay.id = sr.academic_year_id', 'left')
                        ->where('sr.student_id', $siswaId)
                        ->where('sr.class_id >', 0)
                        ->orderBy('ay.start_date', 'DESC')
                        ->orderBy('sr.id', 'DESC')
                        ->get()
                        ->getRowArray();
                    $tahunAjaranId = $latestRecord['academic_year_id'] ?? ($tahunAktif['id'] ?? null);
                }
            }
        }

        $kelasSiswa = null;
        if ($tahunAjaranId) {
            $kelasSiswa = $db->table('student_records sr')
                ->select('c.name as nama_kelas')
                ->join('classes c', 'c.id = sr.class_id')
                ->where('sr.student_id', $siswaId)
                ->where('sr.academic_year_id', $tahunAjaranId)
                ->where('sr.class_id >', 0)
                ->orderBy('sr.id', 'DESC')
                ->get()
                ->getRowArray();
        }
        if (!$kelasSiswa) {
            $kelasSiswa = $db->table('student_records sr')
                ->select('c.name as nama_kelas')
                ->join('classes c', 'c.id = sr.class_id')
                ->join('academic_years ay', 'ay.id = sr.academic_year_id', 'left')
                ->where('sr.student_id', $siswaId)
                ->where('sr.class_id >', 0)
                ->orderBy('ay.start_date', 'DESC')
                ->orderBy('sr.id', 'DESC')
                ->get()
                ->getRowArray();
        }
        $namaKelas = $kelasSiswa['nama_kelas'] ?? '-';

        $tahunTerpilih = $tahunAjaranId ? $this->tahunAjaranModel->find($tahunAjaranId) : $tahunAktif;
        $namaTahun = $tahunTerpilih['year'] ?? ($tahunTerpilih['nama'] ?? '-');

        $tagihanQuery = $this->tagihanModel
            ->select('fin_tagihan_siswa.*, fin_jenis_bayar.nama_jenis_bayar, fin_jenis_bayar.tipe as jenis_tipe, fin_pos_bayar.nama_pos, academic_years.year as nama_tahun')
            ->join('fin_jenis_bayar', 'fin_jenis_bayar.id = fin_tagihan_siswa.jenis_bayar_id')
            ->join('fin_pos_bayar', 'fin_pos_bayar.id = fin_jenis_bayar.pos_bayar_id', 'left')
            ->join('academic_years', 'academic_years.id = fin_tagihan_siswa.academic_year_id', 'left')
            ->where('fin_tagihan_siswa.student_id', $siswaId);

        if ($tahunAjaranId) {
            $tagihanQuery->where('fin_tagihan_siswa.academic_year_id', $tahunAjaranId);
        }

        $tagihanList = $tagihanQuery
            ->orderBy('fin_jenis_bayar.tipe', 'ASC')
            ->orderBy('fin_pos_bayar.nama_pos', 'ASC')
            ->orderBy('fin_jenis_bayar.nama_jenis_bayar', 'ASC')
            ->findAll();

        $monthOrderFlip = array_flip(finance_academic_month_order());
        usort($tagihanList, function ($a, $b) use ($monthOrderFlip) {
            $cmp = strcmp((string) $a['jenis_tipe'], (string) $b['jenis_tipe']);
            if ($cmp !== 0) return $cmp;
            $cmp = ((int) $a['jenis_bayar_id']) <=> ((int) $b['jenis_bayar_id']);
            if ($cmp !== 0) return $cmp;
            return ($monthOrderFlip[(int) ($a['bulan'] ?? 0)] ?? 99) <=> ($monthOrderFlip[(int) ($b['bulan'] ?? 0)] ?? 99);
        });

        $rekapTagihan = [];
        $totalTagihan = 0;
        $totalBayar   = 0;
        $totalSisa    = 0;

        foreach ($tagihanList as $row) {
            $jbId = $row['jenis_bayar_id'];
            if (!isset($rekapTagihan[$jbId])) {
                $rekapTagihan[$jbId] = [
                    'pos_bayar'        => $row['nama_pos'] ?: 'Lain-lain',
                    'nama_jenis_bayar' => $row['nama_jenis_bayar'],
                    'tipe'             => $row['jenis_tipe'],
                    'nama_tahun'       => $row['nama_tahun'],
                    'tagihan'          => 0,
                    'dibayar'          => 0,
                    'sisa'             => 0,
                    'bulan_terbayar'   => [],
                    'bulan_belum'      => [],
                    'tunggakan_bulan'  => 0,
                ];
            }
            $rekapTagihan[$jbId]['tagihan'] += (float) $row['jumlah'];
            $rekapTagihan[$jbId]['dibayar'] += (float) $row['terbayar'];

            if ($row['jenis_tipe'] === 'bulanan') {
                $bNum = (int) $row['bulan'];
                $bName = finance_month_name($bNum);
                if ($row['status'] === 'lunas' || (float) $row['terbayar'] >= (float) $row['jumlah']) {
                    $rekapTagihan[$jbId]['bulan_terbayar'][] = $bName;
                } else {
                    $rekapTagihan[$jbId]['bulan_belum'][] = $bName;
                }
            }
        }

        foreach ($rekapTagihan as &$item) {
            $item['sisa'] = $item['tagihan'] - $item['dibayar'];
            if ($item['tipe'] === 'bulanan') {
                $item['tunggakan_bulan'] = count($item['bulan_belum']);
            }
            $item['status'] = ($item['sisa'] <= 0) ? 'Lunas' : (($item['dibayar'] > 0) ? 'Kurang Bayar' : 'Belum Bayar');
            $totalTagihan += $item['tagihan'];
            $totalBayar   += $item['dibayar'];
            $totalSisa    += $item['sisa'];
        }
        unset($item);

        // Tunggakan dari tahun-tahun ajaran sebelumnya
        $tunggakanLalu = [];
        $totalTunggakanLalu = 0.0;
        if ($tahunAjaranId) {
            $tunggakanLaluList = $this->tagihanModel
                ->select('fin_tagihan_siswa.*, fin_jenis_bayar.nama_jenis_bayar, fin_jenis_bayar.tipe as jenis_tipe, fin_pos_bayar.nama_pos, academic_years.year as nama_tahun')
                ->join('fin_jenis_bayar', 'fin_jenis_bayar.id = fin_tagihan_siswa.jenis_bayar_id')
                ->join('fin_pos_bayar', 'fin_pos_bayar.id = fin_jenis_bayar.pos_bayar_id', 'left')
                ->join('academic_years', 'academic_years.id = fin_tagihan_siswa.academic_year_id', 'left')
                ->where('fin_tagihan_siswa.student_id', $siswaId)
                ->where('fin_tagihan_siswa.academic_year_id !=', $tahunAjaranId)
                ->where('fin_tagihan_siswa.jumlah > fin_tagihan_siswa.terbayar')
                ->orderBy('academic_years.start_date', 'ASC')
                ->orderBy('fin_tagihan_siswa.academic_year_id', 'ASC')
                ->findAll();

            $rekapLalu = [];
            foreach ($tunggakanLaluList as $row) {
                $key = $row['academic_year_id'] . '_' . $row['jenis_bayar_id'];
                if (!isset($rekapLalu[$key])) {
                    $rekapLalu[$key] = [
                        'tahun'            => $row['nama_tahun'] ?: '-',
                        'pos_bayar'        => $row['nama_pos'] ?: 'Lain-lain',
                        'nama_jenis_bayar' => $row['nama_jenis_bayar'],
                        'tipe'             => $row['jenis_tipe'],
                        'tagihan'          => 0.0,
                        'dibayar'          => 0.0,
                        'sisa'             => 0.0,
                        'tunggakan_bulan'  => 0,
                    ];
                }
                $sisaItem = max(0.0, (float) $row['jumlah'] - (float) $row['terbayar']);
                $rekapLalu[$key]['tagihan'] += (float) $row['jumlah'];
                $rekapLalu[$key]['dibayar'] += (float) $row['terbayar'];
                $rekapLalu[$key]['sisa']    += $sisaItem;
                if ($row['jenis_tipe'] === 'bulanan') {
                    $rekapLalu[$key]['tunggakan_bulan']++;
                }
                $totalTunggakanLalu += $sisaItem;
            }
            $tunggakanLalu = array_values($rekapLalu);
        }

        return view('admin/finance/laporan/tagihan_detail', [
            'title'              => 'Rincian Tagihan - ' . $siswa['name'],
            'siswa'              => ['id' => $siswa['id'], 'nama' => $siswa['name'], 'nis' => $siswa['nis'], 'no_wa' => finance_student_wa($siswa)],
            'kelas'              => $namaKelas,
            'tahun'              => $namaTahun,
            'tahunAjaranId'      => $tahunAjaranId,
            'semuaTahunAjaran'   => $semuaTahunAjaran,
            'rekapTagihan'       => array_values($rekapTagihan),
            'totalTagihan'       => $totalTagihan,
            'totalBayar'         => $totalBayar,
            'totalSisa'          => $totalSisa,
            'tunggakanLalu'      => $tunggakanLalu,
            'totalTunggakanLalu' => $totalTunggakanLalu,
            'grandTotalSisa'     => $totalSisa + $totalTunggakanLalu,
            'autoPrint'          => false,
        ]);
    }

    /**
     * Cetak Lembar / Kuitansi Tagihan Siswa Individual
     */
    public function cetakTagihan($siswaId)
    {
        $siswa = $this->studentModel->find($siswaId);
        if (!$siswa) {
            return redirect()->back()->with('error', 'Siswa tidak ditemukan');
        }

        $res = $this->_getTagihanFilteredData(null, null, null, null, false, (int) $siswaId);

        return view('admin/finance/laporan/print_tagihan', [
            'title'   => 'Cetak Tagihan Siswa: ' . $siswa['name'],
            'siswa'   => $siswa,
            'tagihan' => $res['rows'],
        ]);
    }

    /**
     * Laporan Rincian Buku Pembantu Tagihan per Kelas Lengkap (Bulanan & Bebas)
     */
    public function tagihanDetailKelas($kelasId)
    {
        $kelas = $this->kelasModel->find($kelasId);
        if (!$kelas) {
            return redirect()->back()->with('error', 'Kelas tidak ditemukan');
        }

        $tahunAjaranId = $this->request->getGet('tahun_ajaran_id');
        $tahunAktif = $tahunAjaranId ? $this->tahunAjaranModel->find($tahunAjaranId) : $this->tahunAjaranModel->where('is_active', 1)->first();
        if (!$tahunAktif) {
            return redirect()->back()->with('error', 'Tahun ajaran tidak ditemukan');
        }

        $db = \Config\Database::connect();
        $siswaList = $db->table('student_records sr')
            ->select('s.id, s.nis, s.name as nama')
            ->join('students s', 's.id = sr.student_id')
            ->where('sr.class_id', $kelasId)
            ->where('sr.academic_year_id', $tahunAktif['id'])
            ->whereNotIn('sr.status', ['pindah', 'do'])
            ->orderBy('s.name', 'ASC')
            ->get()
            ->getResultArray();

        $reportData = [];

        foreach ($siswaList as $siswa) {
            $tagihanList = $this->tagihanModel
                ->select('fin_tagihan_siswa.*, fin_jenis_bayar.nama_jenis_bayar, fin_jenis_bayar.tipe as jenis_tipe, fin_pos_bayar.nama_pos, academic_years.year as nama_tahun')
                ->join('fin_jenis_bayar', 'fin_jenis_bayar.id = fin_tagihan_siswa.jenis_bayar_id')
                ->join('fin_pos_bayar', 'fin_pos_bayar.id = fin_jenis_bayar.pos_bayar_id', 'left')
                ->join('academic_years', 'academic_years.id = fin_tagihan_siswa.academic_year_id', 'left')
                ->where('fin_tagihan_siswa.student_id', $siswa['id'])
                ->where('fin_tagihan_siswa.academic_year_id', $tahunAktif['id'])
                ->orderBy('fin_jenis_bayar.tipe', 'ASC')
                ->orderBy('fin_pos_bayar.nama_pos', 'ASC')
                ->orderBy('fin_jenis_bayar.nama_jenis_bayar', 'ASC')
                ->orderBy('fin_tagihan_siswa.bulan', 'ASC')
                ->findAll();

            $rekap = [];
            $totalTagihan = 0;
            $totalBayar   = 0;
            $totalSisa    = 0;

            foreach ($tagihanList as $row) {
                $jbId = $row['jenis_bayar_id'];
                if (!isset($rekap[$jbId])) {
                    $rekap[$jbId] = [
                        'pos_bayar'        => $row['nama_pos'] ?: 'Lain-lain',
                        'nama_jenis_bayar' => $row['nama_jenis_bayar'],
                        'tipe'             => $row['jenis_tipe'],
                        'tagihan'          => 0,
                        'dibayar'          => 0,
                        'sisa'             => 0,
                        'bulan_belum'      => [],
                        'tunggakan_bulan'  => 0,
                    ];
                }

                $rekap[$jbId]['tagihan'] += (float) $row['jumlah'];
                $rekap[$jbId]['dibayar'] += (float) $row['terbayar'];

                if ($row['jenis_tipe'] === 'bulanan') {
                    $bNum = (int) $row['bulan'];
                    $bName = finance_month_name($bNum);
                    if (!($row['status'] === 'lunas' || (float) $row['terbayar'] >= (float) $row['jumlah'])) {
                        $rekap[$jbId]['bulan_belum'][] = $bName;
                    }
                }
            }

            foreach ($rekap as &$item) {
                $item['sisa'] = $item['tagihan'] - $item['dibayar'];
                if ($item['tipe'] === 'bulanan') {
                    $item['tunggakan_bulan'] = count($item['bulan_belum']);
                }
                if ($item['sisa'] <= 0) {
                    $item['status'] = 'Lunas';
                } elseif ($item['dibayar'] > 0) {
                    $item['status'] = 'Kurang Bayar';
                } else {
                    $item['status'] = 'Belum Bayar';
                }

                $totalTagihan += $item['tagihan'];
                $totalBayar   += $item['dibayar'];
                $totalSisa    += $item['sisa'];
            }
            unset($item);

            if (!empty($rekap)) {
                $reportData[] = [
                    'siswa'        => $siswa,
                    'tagihan'      => array_values($rekap),
                    'totalTagihan' => $totalTagihan,
                    'totalBayar'   => $totalBayar,
                    'totalSisa'    => $totalSisa,
                ];
            }
        }

        return view('admin/finance/laporan/tagihan_detail_kelas', [
            'title'      => 'Detail Tagihan Kelas ' . ($kelas['name'] ?? ''),
            'kelas'      => $kelas['name'] ?? '',
            'tahun'      => $tahunAktif['year'] ?? '-',
            'reportData' => $reportData,
        ]);
    }

    /**
     * Cetak Rekapitulasi Tagihan Kelas
     */
    public function tagihanPrint()
    {
        $kelasId = (int) $this->request->getGet('kelas_id');
        $tahunAjaranId = $this->request->getGet('tahun_ajaran_id');
        $tahunAktif = $tahunAjaranId ? $this->tahunAjaranModel->find($tahunAjaranId) : $this->tahunAjaranModel->where('is_active', 1)->first();

        if (!$kelasId || !$tahunAktif) {
            return redirect()->back();
        }

        $kelas = $this->kelasModel->find($kelasId);
        $data  = $this->_getTagihanKelasSummaryData($kelasId, (int) $tahunAktif['id']);

        return view('admin/finance/laporan/tagihan_print', [
            'title' => 'Rekap Tagihan Kelas ' . ($kelas['name'] ?? ''),
            'kelas' => array_merge($kelas ?: [], ['nama_kelas' => $kelas['name'] ?? '-']),
            'data'  => $data,
        ]);
    }

    /**
     * Ekspor Excel Rekapitulasi Tagihan Kelas
     */
    public function tagihanExport()
    {
        $kelasId = (int) $this->request->getGet('kelas_id');
        $tahunAjaranId = $this->request->getGet('tahun_ajaran_id');
        $tahunAktif = $tahunAjaranId ? $this->tahunAjaranModel->find($tahunAjaranId) : $this->tahunAjaranModel->where('is_active', 1)->first();

        if (!$kelasId || !$tahunAktif) {
            return redirect()->back();
        }

        $kelas = $this->kelasModel->find($kelasId);
        $data  = $this->_getTagihanKelasSummaryData($kelasId, (int) $tahunAktif['id']);

        $rows = [];
        foreach ($data as $row) {
            $rows[] = [
                $row['siswa']['nis'],
                $row['siswa']['nama'],
                $kelas['name'] ?? '',
                $row['total'],
                $row['dibayar'],
                $row['sisa'],
                $row['status'],
            ];
        }

        $heading = ['NIS', 'Nama Siswa', 'Kelas', 'Total Tagihan', 'Sudah Dibayar', 'Sisa Tunggakan', 'Status'];
        $this->exportExcelDirect($rows, $heading, 'rekap_tagihan_kelas_' . ($kelas['name'] ?? 'kelas') . '.xlsx');
    }

    public function rekapTunggakan()
    {
        $kelasId     = $this->request->getGet('kelas_id');
        $sampaiBulan = $this->request->getGet('sampai_bulan');

        $bulanAkademik = [7 => 1, 8 => 2, 9 => 3, 10 => 4, 11 => 5, 12 => 6, 1 => 7, 2 => 8, 3 => 9, 4 => 10, 5 => 11, 6 => 12];
        if (!$sampaiBulan) {
            $sampaiBulan = $bulanAkademik[(int) date('n')] ?? 12;
        }

        $kelas = $this->kelasModel->orderBy('level', 'ASC')->orderBy('name', 'ASC')->findAll();
        $data = [];
        $posList = [];

        if ($kelasId) {
            $rekapResult = $this->_getRekapData((int) $kelasId, (int) $sampaiBulan);
            $data = $rekapResult['data'];
            $posList = $rekapResult['posList'];
        }

        return view('admin/finance/laporan/rekap_tunggakan', [
            'kelas'   => $kelas,
            'data'    => $data,
            'posList' => $posList,
            'filter'  => [
                'kelas_id'     => $kelasId,
                'sampai_bulan' => (int) $sampaiBulan,
            ],
        ]);
    }

    public function rekapTunggakanPrint()
    {
        $kelasId     = $this->request->getGet('kelas_id');
        $sampaiBulan = $this->request->getGet('sampai_bulan');

        $bulanAkademik = [7 => 1, 8 => 2, 9 => 3, 10 => 4, 11 => 5, 12 => 6, 1 => 7, 2 => 8, 3 => 9, 4 => 10, 5 => 11, 6 => 12];
        if (!$sampaiBulan) {
            $sampaiBulan = $bulanAkademik[(int) date('n')] ?? 12;
        }

        if (!$kelasId) return redirect()->back();

        $kelas = $this->kelasModel->find($kelasId);
        $rekapResult = $this->_getRekapData((int) $kelasId, (int) $sampaiBulan);

        return view('admin/finance/laporan/rekap_tunggakan_print', [
            'title'      => 'Rekap Tunggakan Kelas ' . ($kelas['name'] ?? '-'),
            'kelas'      => $kelas['name'] ?? '-',
            'data'       => $rekapResult['data'],
            'posList'    => $rekapResult['posList'],
            'labelBulan' => finance_academic_month_name((int) $sampaiBulan),
        ]);
    }

    /**
     * Cetak Surat / Lembar Tunggakan Resmi Individu Siswa (Surat Pemberitahuan)
     */
    public function rekapTunggakanSiswaPrint()
    {
        $siswaId = (int) $this->request->getGet('id');
        $sampaiBulan = (int) ($this->request->getGet('sampai_bulan') ?: 12);

        if (!$siswaId) {
            return redirect()->back();
        }

        $siswa = $this->studentModel->find($siswaId);
        if (!$siswa) {
            return redirect()->back()->with('error', 'Siswa tidak ditemukan.');
        }

        $db = \Config\Database::connect();
        $kelasSiswa = $db->table('student_records sr')
            ->select('sr.class_id, c.name as nama_kelas')
            ->join('classes c', 'c.id = sr.class_id')
            ->join('academic_years ay', 'ay.id = sr.academic_year_id', 'left')
            ->where('sr.student_id', $siswaId)
            ->whereNotIn('sr.status', ['pindah', 'do', 'lulus'])
            ->orderBy('ay.start_date', 'DESC')
            ->orderBy('sr.id', 'DESC')
            ->get()
            ->getRowArray();

        $namaKelas = $kelasSiswa['nama_kelas'] ?? '-';
        $kelasId   = isset($kelasSiswa['class_id']) ? (int) $kelasSiswa['class_id'] : null;

        $rekapResult = $this->_getRekapData($kelasId, $sampaiBulan, $siswaId);

        return view('admin/finance/laporan/rekap_tunggakan_siswa_print', [
            'title'      => 'Surat Pemberitahuan Tunggakan - ' . $siswa['name'],
            'kelas'      => $namaKelas,
            'siswa'      => $siswa,
            'data'       => $rekapResult['data'][0] ?? null,
            'labelBulan' => finance_academic_month_name($sampaiBulan),
        ]);
    }

    /**
     * Laporan Filter Tagihan Siswa Tingkat Lanjut (Paginasi, Tipe, Status)
     */
    public function filterTagihan()
    {
        $tahunAjaranId = $this->request->getGet('tahun_ajaran_id');
        $kelasId       = $this->request->getGet('kelas_id');
        $tipe          = $this->request->getGet('tipe');
        $jenisBayarId  = $this->request->getGet('jenis_bayar_id');

        $tahunAjaran = $this->tahunAjaranModel->orderBy('start_date', 'DESC')->orderBy('year', 'DESC')->orderBy('id', 'DESC')->findAll();
        $kelas       = $this->kelasModel->orderBy('level', 'ASC')->orderBy('name', 'ASC')->findAll();
        $jenisBayar  = $this->jenisBayarModel->orderBy('nama_jenis_bayar')->findAll();

        $res = $this->_getTagihanFilteredData($tahunAjaranId, $kelasId, $tipe, $jenisBayarId, true);

        return view('admin/finance/laporan/filter_tagihan', [
            'title'       => 'Filter Tagihan Siswa',
            'tahunAjaran' => $tahunAjaran,
            'kelas'       => $kelas,
            'jenisBayar'  => $jenisBayar,
            'tagihan'     => $res['rows'],
            'pager'       => $res['pager'],
            'filter'      => [
                'tahun_ajaran_id' => $tahunAjaranId,
                'kelas_id'        => $kelasId,
                'tipe'            => $tipe,
                'jenis_bayar_id'  => $jenisBayarId,
            ]
        ]);
    }

    /**
     * Cetak Laporan Filter Tagihan
     */
    public function printFilterTagihan()
    {
        $tahunAjaranId = $this->request->getGet('tahun_ajaran_id');
        $kelasId       = $this->request->getGet('kelas_id');
        $tipe          = $this->request->getGet('tipe');
        $jenisBayarId  = $this->request->getGet('jenis_bayar_id');

        $res = $this->_getTagihanFilteredData($tahunAjaranId, $kelasId, $tipe, $jenisBayarId, false);

        return view('admin/finance/laporan/print_tagihan', [
            'title'   => 'Laporan Tagihan Siswa (Filter)',
            'tagihan' => $res['rows'],
        ]);
    }

    /**
     * Ekspor Excel Laporan Filter Tagihan
     */
    public function excelTagihan()
    {
        $tahunAjaranId = $this->request->getGet('tahun_ajaran_id');
        $kelasId       = $this->request->getGet('kelas_id');
        $tipe          = $this->request->getGet('tipe');
        $jenisBayarId  = $this->request->getGet('jenis_bayar_id');

        $res = $this->_getTagihanFilteredData($tahunAjaranId, $kelasId, $tipe, $jenisBayarId, false);
        $tagihan = $res['rows'];

        $rows = [];
        foreach ($tagihan as $row) {
            $sisa = (float) ($row['sisa'] ?? 0);
            $rows[] = [
                $row['nis'] ?? '',
                $row['siswa_nama'] ?? '',
                $row['kelas_nama'] ?? '',
                $row['tahun_ajaran_nama'] ?? '',
                $row['jenis_bayar_nama'] ?? '',
                ucfirst($row['tipe'] ?? ''),
                (float) ($row['total_jumlah'] ?? $row['jumlah'] ?? 0),
                (float) ($row['total_terbayar'] ?? $row['terbayar'] ?? 0),
                $sisa,
                $sisa <= 0 ? 'Lunas' : 'Belum'
            ];
        }

        $heading = ['NIS', 'Nama Siswa', 'Kelas', 'Tahun Ajaran', 'Jenis Bayar', 'Tipe', 'Jumlah Tagihan', 'Sudah Dibayar', 'Sisa Tagihan', 'Status'];
        $this->exportExcelDirect($rows, $heading, 'laporan_tagihan_filter_' . date('Ymd_His') . '.xlsx');
    }

    private function _getTagihanFilteredData($tahunAjaranId, $kelasId, $tipe, $jenisBayarId, bool $paginate = false, ?int $siswaId = null): array
    {
        $model = new FinTagihanSiswaModel();
        $builder = $model
            ->join('students', 'students.id = fin_tagihan_siswa.student_id')
            ->join('student_records', 'student_records.student_id = students.id AND student_records.academic_year_id = fin_tagihan_siswa.academic_year_id', 'left')
            ->join('classes', 'classes.id = student_records.class_id', 'left')
            ->join('academic_years', 'academic_years.id = fin_tagihan_siswa.academic_year_id', 'left')
            ->join('fin_jenis_bayar', 'fin_jenis_bayar.id = fin_tagihan_siswa.jenis_bayar_id');

        if ($tipe === 'bebas') {
            $builder->select('
                    fin_tagihan_siswa.id,
                    fin_tagihan_siswa.student_id,
                    fin_tagihan_siswa.jenis_bayar_id,
                    fin_tagihan_siswa.academic_year_id,
                    fin_tagihan_siswa.tipe,
                    fin_tagihan_siswa.jumlah,
                    fin_tagihan_siswa.terbayar,
                    fin_tagihan_siswa.jumlah as total_jumlah,
                    fin_tagihan_siswa.terbayar as total_terbayar,
                    (fin_tagihan_siswa.jumlah - fin_tagihan_siswa.terbayar) as sisa,
                    students.nis,
                    students.name as siswa_nama,
                    classes.name as kelas_nama,
                    academic_years.year as tahun_ajaran_nama,
                    fin_jenis_bayar.nama_jenis_bayar as jenis_bayar_nama
                ')
                ->where('fin_tagihan_siswa.tipe', 'bebas');
        } else {
            $builder->select('
                    fin_tagihan_siswa.student_id,
                    fin_tagihan_siswa.jenis_bayar_id,
                    fin_tagihan_siswa.academic_year_id,
                    MAX(students.nis) as nis,
                    MAX(students.name) as siswa_nama,
                    MAX(classes.name) as kelas_nama,
                    MAX(academic_years.year) as tahun_ajaran_nama,
                    MAX(fin_jenis_bayar.nama_jenis_bayar) as jenis_bayar_nama,
                    MAX(fin_tagihan_siswa.tipe) as tipe,
                    SUM(fin_tagihan_siswa.jumlah) as total_jumlah,
                    SUM(fin_tagihan_siswa.terbayar) as total_terbayar,
                    (SUM(fin_tagihan_siswa.jumlah) - SUM(fin_tagihan_siswa.terbayar)) as sisa
                ')
                ->groupBy('fin_tagihan_siswa.student_id, fin_tagihan_siswa.jenis_bayar_id, fin_tagihan_siswa.academic_year_id');

            if ($tipe === 'bulanan') {
                $builder->where('fin_tagihan_siswa.tipe', 'bulanan');
            }
        }

        if ($tahunAjaranId) {
            $builder->where('fin_tagihan_siswa.academic_year_id', $tahunAjaranId);
        }
        if ($kelasId) {
            $builder->where('student_records.class_id', $kelasId);
        }
        if ($jenisBayarId) {
            $builder->where('fin_jenis_bayar.id', $jenisBayarId);
        }
        if ($siswaId) {
            $builder->where('fin_tagihan_siswa.student_id', $siswaId);
        }

        $builder->orderBy('students.name', 'ASC');

        $rows = $paginate ? $builder->paginate(25, 'default') : $builder->findAll();
        return [
            'rows'  => $rows,
            'pager' => $model->pager,
        ];
    }

    private function _getRekapData($kelasId, $limitBulanAktif = 12, $siswaId = null): array
    {
        $tahunAktif = $this->tahunAjaranModel->where('is_active', 1)->first();
        if (!$tahunAktif) {
            $tahunAktif = $this->tahunAjaranModel->orderBy('start_date', 'DESC')->orderBy('id', 'DESC')->first();
        }
        if (!$tahunAktif) {
            return ['data' => [], 'posList' => []];
        }

        $db = \Config\Database::connect();
        $taDipakai = $tahunAktif;

        if ($siswaId) {
            $siswaList = $this->studentModel->where('id', $siswaId)->findAll();
            $lastTa = $db->table('student_records sr')
                ->select('ay.*')
                ->join('academic_years ay', 'ay.id = sr.academic_year_id')
                ->where('sr.student_id', $siswaId)
                ->whereNotIn('sr.status', ['pindah', 'do', 'lulus'])
                ->orderBy('ay.start_date', 'DESC')
                ->orderBy('sr.id', 'DESC')
                ->get()
                ->getRowArray();
            if ($lastTa) {
                $taDipakai = $lastTa;
            }
        } else {
            $siswaList = $db->table('student_records sr')
                ->select('s.*')
                ->join('students s', 's.id = sr.student_id')
                ->where('sr.class_id', $kelasId)
                ->where('sr.academic_year_id', $taDipakai['id'])
                ->whereNotIn('sr.status', ['pindah', 'do', 'lulus'])
                ->orderBy('s.name', 'ASC')
                ->get()
                ->getResultArray();

            // Fallback jika TA aktif belum ada siswa di kelas tersebut
            if (empty($siswaList) && $kelasId) {
                $lastTa = $db->table('student_records sr')
                    ->select('ay.*')
                    ->join('academic_years ay', 'ay.id = sr.academic_year_id')
                    ->where('sr.class_id', $kelasId)
                    ->whereNotIn('sr.status', ['pindah', 'do', 'lulus'])
                    ->orderBy('ay.start_date', 'DESC')
                    ->orderBy('sr.id', 'DESC')
                    ->get()
                    ->getRowArray();
                if ($lastTa) {
                    $taDipakai = $lastTa;
                    $siswaList = $db->table('student_records sr')
                        ->select('s.*')
                        ->join('students s', 's.id = sr.student_id')
                        ->where('sr.class_id', $kelasId)
                        ->where('sr.academic_year_id', $taDipakai['id'])
                        ->whereNotIn('sr.status', ['pindah', 'do', 'lulus'])
                        ->orderBy('s.name', 'ASC')
                        ->get()
                        ->getResultArray();
                }
            }
        }

        $posBayarModel = new FinPosBayarModel();
        $posListRaw = $posBayarModel->where('aktif', 1)->orderBy('id', 'ASC')->findAll();
        $jbRows = $db->table('fin_jenis_bayar')->select('pos_bayar_id, tipe')->get()->getResultArray();
        $posTipeMap = [];
        foreach ($jbRows as $jb) {
            if ($jb['tipe'] === 'bulanan') {
                $posTipeMap[(int) $jb['pos_bayar_id']] = true;
            }
        }
        $posList = [];
        foreach ($posListRaw as $p) {
            $p['is_bulanan'] = !empty($posTipeMap[(int) $p['id']]);
            $posList[] = $p;
        }

        $data = [];
        $academicMonths = finance_academic_month_order();
        $validMonths = array_slice($academicMonths, 0, max(1, (int) $limitBulanAktif));
        $monthOrderFlip = array_flip($academicMonths);
        $taDipakaiStart = (string) ($taDipakai['start_date'] ?? '');
        $taDipakaiYear  = (string) ($taDipakai['year'] ?? '');

        foreach ($siswaList as $s) {
            $tagihan = $this->tagihanModel
                ->select('fin_tagihan_siswa.*, fin_jenis_bayar.nama_jenis_bayar, fin_jenis_bayar.pos_bayar_id, fin_jenis_bayar.tipe, fin_pos_bayar.nama_pos, ay.year as nama_ta, ay.start_date as ta_start')
                ->join('fin_jenis_bayar', 'fin_jenis_bayar.id = fin_tagihan_siswa.jenis_bayar_id')
                ->join('fin_pos_bayar', 'fin_pos_bayar.id = fin_jenis_bayar.pos_bayar_id', 'left')
                ->join('academic_years ay', 'ay.id = fin_tagihan_siswa.academic_year_id', 'left')
                ->where('fin_tagihan_siswa.student_id', $s['id'])
                ->orderBy('ay.start_date', 'ASC')
                ->orderBy('fin_tagihan_siswa.academic_year_id', 'ASC')
                ->findAll();

            // Urutkan bulan sesuai urutan akademik (Juli - Juni)
            usort($tagihan, function ($a, $b) use ($monthOrderFlip) {
                $cmp = strcmp((string) ($a['ta_start'] ?? $a['nama_ta'] ?? ''), (string) ($b['ta_start'] ?? $b['nama_ta'] ?? ''));
                if ($cmp !== 0) return $cmp;
                return ($monthOrderFlip[(int) ($a['bulan'] ?? 0)] ?? 99) <=> ($monthOrderFlip[(int) ($b['bulan'] ?? 0)] ?? 99);
            });

            $posData = [];
            foreach ($posList as $pos) {
                $posData[$pos['id']] = [
                    'pos_id'        => $pos['id'],
                    'nama_pos'      => $pos['nama_pos'],
                    'is_bulanan'    => $pos['is_bulanan'],
                    'sisa'          => 0.0,
                    'bulan_count'   => 0,
                    'rincian_bulan' => [],
                ];
            }

            $totalSiswa = 0.0;
            foreach ($tagihan as $t) {
                $sisa = (float) $t['jumlah'] - (float) $t['terbayar'];
                if ($sisa <= 0) {
                    continue;
                }

                $posId = (int) ($t['pos_bayar_id'] ?? 0);
                if (!isset($posData[$posId])) {
                    $posData[$posId] = [
                        'pos_id'        => $posId,
                        'nama_pos'      => $t['nama_pos'] ?: ($t['nama_jenis_bayar'] ?: 'Lainnya'),
                        'is_bulanan'    => ($t['tipe'] === 'bulanan'),
                        'sisa'          => 0.0,
                        'bulan_count'   => 0,
                        'rincian_bulan' => [],
                    ];
                }

                $tYearId = (int) ($t['academic_year_id'] ?? 0);
                $tStart  = (string) ($t['ta_start'] ?? '');
                $tYear   = (string) ($t['nama_ta'] ?? '');
                $isCurrentOrPast = ($tYearId === (int) $taDipakai['id']);
                $isPastYear = false;
                if ($tYearId !== (int) $taDipakai['id']) {
                    if ($tStart !== '' && $taDipakaiStart !== '') {
                        $isPastYear = ($tStart < $taDipakaiStart);
                    } elseif ($tYear !== '' && $taDipakaiYear !== '') {
                        $isPastYear = ($tYear < $taDipakaiYear);
                    }
                    $isCurrentOrPast = $isPastYear;
                }

                if (!$isCurrentOrPast) {
                    continue;
                }

                if ($t['tipe'] === 'bulanan') {
                    $bNum = (int) $t['bulan'];
                    if ($isPastYear || in_array($bNum, $validMonths, true)) {
                        $bNama = finance_month_name($bNum);
                        $labelBulan = $bNama . (!empty($t['nama_ta']) ? " ({$t['nama_ta']})" : '');
                        $posData[$posId]['sisa'] += $sisa;
                        $posData[$posId]['bulan_count']++;
                        $posData[$posId]['rincian_bulan'][] = $labelBulan;
                        $totalSiswa += $sisa;
                    }
                } else {
                    $posData[$posId]['sisa'] += $sisa;
                    $totalSiswa += $sisa;
                }
            }

            if ($totalSiswa > 0 || $siswaId) {
                $posDetails = [];
                foreach ($posData as $pd) {
                    if ($pd['sisa'] > 0) {
                        $posDetails[] = $pd;
                    }
                }

                $data[] = [
                    'id'              => $s['id'],
                    'siswa_id'        => $s['id'],
                    'nis'             => $s['nis'],
                    'nama'            => $s['name'],
                    'no_wa'           => finance_student_wa($s),
                    'pos'             => $posData,
                    'pos_tunggakan'   => array_map(fn($pd) => $pd['sisa'], $posData),
                    'bulan_tunggakan' => array_map(fn($pd) => $pd['bulan_count'], $posData),
                    'pos_details'     => $posDetails,
                    'total'           => $totalSiswa,
                ];
            }
        }

        return ['data' => $data, 'posList' => $posList];
    }

    public function kirimWaTunggakan()
    {
        $siswaId     = (int) $this->request->getPost('siswa_id');
        $sampaiBulan = (int) ($this->request->getPost('sampai_bulan') ?: 12);

        if (!$siswaId) {
            return $this->response->setJSON(['success' => false, 'message' => 'siswa_id tidak valid.', 'csrf_name' => csrf_token(), 'csrf_hash' => csrf_hash()]);
        }

        $siswa = $this->studentModel->find($siswaId);
        if (!$siswa) {
            return $this->response->setJSON(['success' => false, 'message' => 'Siswa tidak ditemukan.', 'csrf_name' => csrf_token(), 'csrf_hash' => csrf_hash()]);
        }

        $noWa = finance_student_wa($siswa);
        if (empty($noWa)) {
            return $this->response->setJSON([
                'success'   => false,
                'message'   => 'Nomor WhatsApp siswa / wali belum diisi.',
                'csrf_name' => csrf_token(),
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $result = $this->_buildPesanTunggakan($siswa, $sampaiBulan);
        if ($result['grandTotal'] <= 0) {
            return $this->response->setJSON([
                'success'   => false,
                'message'   => 'Siswa ' . $siswa['name'] . ' tidak memiliki tunggakan.',
                'csrf_name' => csrf_token(),
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $gateway = FinanceWaGateway::instance();
        $kirim   = $gateway->send($noWa, $result['pesan']);

        if ($kirim['status']) {
            return $this->response->setJSON([
                'success'   => true,
                'message'   => 'Pesan WhatsApp berhasil dikirim ke ' . $siswa['name'] . " ({$noWa}).",
                'csrf_name' => csrf_token(),
                'csrf_hash' => csrf_hash(),
            ]);
        }

        return $this->response->setJSON([
            'success'   => false,
            'message'   => $kirim['message'] ?? 'Gagal mengirim pesan WhatsApp.',
            'csrf_name' => csrf_token(),
            'csrf_hash' => csrf_hash(),
        ]);
    }

    public function kirimWaMassal()
    {
        $json        = $this->request->getJSON(true);
        $siswaIds    = $json['siswa_ids'] ?? [];
        $sampaiBulan = (int) ($json['sampai_bulan'] ?? 12);

        if (empty($siswaIds) || !is_array($siswaIds)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Tidak ada siswa yang dipilih.', 'csrf_name' => csrf_token(), 'csrf_hash' => csrf_hash()]);
        }

        if (count($siswaIds) > 50) {
            return $this->response->setJSON(['success' => false, 'message' => 'Maksimal 50 siswa per kirim sekaligus.', 'csrf_name' => csrf_token(), 'csrf_hash' => csrf_hash()]);
        }

        // Lepaskan kunci sesi CI4 agar tidak blocking worker PHP lainnya saat perulangan cURL
        session_write_close();

        $gateway  = FinanceWaGateway::instance();
        $terkirim = 0;
        $gagal    = 0;
        $dilewati = 0;
        $detail   = [];

        foreach ($siswaIds as $siswaId) {
            $siswa = $this->studentModel->find((int) $siswaId);
            if (!$siswa) {
                $gagal++;
                $detail[] = ['nama' => 'ID:' . $siswaId, 'status' => 'gagal', 'alasan' => 'Siswa tidak ditemukan'];
                continue;
            }

            $noWa = finance_student_wa($siswa);
            if (empty($noWa)) {
                $gagal++;
                $detail[] = ['nama' => $siswa['name'], 'status' => 'gagal', 'alasan' => 'No. WA tidak ada'];
                continue;
            }

            $res = $this->_buildPesanTunggakan($siswa, $sampaiBulan);
            if ($res['grandTotal'] <= 0) {
                $dilewati++;
                $detail[] = ['nama' => $siswa['name'], 'status' => 'dilewati', 'alasan' => 'Tidak ada tunggakan'];
                continue;
            }

            $sendRes = $gateway->send($noWa, $res['pesan']);
            if ($sendRes['status']) {
                $terkirim++;
                $detail[] = ['nama' => $siswa['name'], 'status' => 'terkirim'];
            } else {
                $gagal++;
                $detail[] = ['nama' => $siswa['name'], 'status' => 'gagal', 'alasan' => $sendRes['message']];
            }

            usleep(400000); // jeda 0.4 detik agar aman dari rate limit fonnte
        }

        return $this->response->setJSON([
            'success'   => true,
            'total'     => count($siswaIds),
            'terkirim'  => $terkirim,
            'gagal'     => $gagal,
            'dilewati'  => $dilewati,
            'detail'    => $detail,
            'csrf_name' => csrf_token(),
            'csrf_hash' => csrf_hash(),
        ]);
    }

    private function _buildPesanTunggakan(array $siswa, int $sampaiBulan): array
    {
        $tahunAktif    = $this->tahunAjaranModel->where('is_active', 1)->first();
        $tahunAjaranId = $tahunAktif['id'] ?? null;
        $siswaId       = $siswa['id'];

        $db = \Config\Database::connect();
        $kelasRow = $db->table('student_records sr')
            ->select('c.name as nama_kelas')
            ->join('classes c', 'c.id = sr.class_id')
            ->join('academic_years ay', 'ay.id = sr.academic_year_id', 'left')
            ->where('sr.student_id', $siswaId)
            ->where('sr.class_id >', 0)
            ->orderBy($tahunAjaranId ? "(sr.academic_year_id = {$tahunAjaranId})" : '1', 'DESC', false)
            ->orderBy('ay.start_date', 'DESC')
            ->orderBy('sr.id', 'DESC')
            ->get()
            ->getRowArray();
        $namaKelas = $kelasRow['nama_kelas'] ?? '-';

        $namaSekolah = get_setting('school_name', 'ESPATA');
        $noHpSekolah = get_setting('finance_info_call_center', get_setting('school_phone', '-'));

        $rincianPesan = [];
        $grandTotal   = 0.0;

        $academicMonths = finance_academic_month_order();
        $validMonths = array_slice($academicMonths, 0, max(1, $sampaiBulan));

        if ($tahunAjaranId) {
            $tagihanList = $this->tagihanModel
                ->select('fin_tagihan_siswa.*, fin_jenis_bayar.nama_jenis_bayar, fin_jenis_bayar.tipe')
                ->join('fin_jenis_bayar', 'fin_jenis_bayar.id = fin_tagihan_siswa.jenis_bayar_id')
                ->where('fin_tagihan_siswa.student_id', $siswaId)
                ->where('fin_tagihan_siswa.academic_year_id', $tahunAjaranId)
                ->where('fin_tagihan_siswa.jumlah > fin_tagihan_siswa.terbayar')
                ->orderBy('fin_jenis_bayar.nama_jenis_bayar', 'ASC')
                ->findAll();

            $rekapAktif = [];
            foreach ($tagihanList as $row) {
                if ($row['tipe'] === 'bulanan' && !in_array((int) $row['bulan'], $validMonths, true)) {
                    continue;
                }
                $jbId = $row['jenis_bayar_id'];
                if (!isset($rekapAktif[$jbId])) {
                    $rekapAktif[$jbId] = ['nama' => $row['nama_jenis_bayar'], 'sisa' => 0.0];
                }
                $rekapAktif[$jbId]['sisa'] += ((float) $row['jumlah'] - (float) $row['terbayar']);
            }

            foreach ($rekapAktif as $item) {
                if ($item['sisa'] > 0) {
                    $rincianPesan[] = '- ' . $item['nama'] . ': ' . format_rupiah($item['sisa']);
                    $grandTotal    += $item['sisa'];
                }
            }

            // Tunggakan tahun ajaran sebelumnya (jika masih ada)
            $tunggakanLaluList = $this->tagihanModel
                ->select('fin_tagihan_siswa.*, fin_jenis_bayar.nama_jenis_bayar, academic_years.year as nama_tahun')
                ->join('fin_jenis_bayar', 'fin_jenis_bayar.id = fin_tagihan_siswa.jenis_bayar_id')
                ->join('academic_years', 'academic_years.id = fin_tagihan_siswa.academic_year_id', 'left')
                ->where('fin_tagihan_siswa.student_id', $siswaId)
                ->where('fin_tagihan_siswa.academic_year_id !=', $tahunAjaranId)
                ->where('fin_tagihan_siswa.jumlah > fin_tagihan_siswa.terbayar')
                ->orderBy('academic_years.start_date', 'ASC')
                ->orderBy('fin_tagihan_siswa.academic_year_id', 'ASC')
                ->findAll();

            $rekapLalu = [];
            foreach ($tunggakanLaluList as $row) {
                $key = $row['academic_year_id'] . '_' . $row['jenis_bayar_id'];
                if (!isset($rekapLalu[$key])) {
                    $rekapLalu[$key] = ['nama' => $row['nama_jenis_bayar'], 'sisa' => 0.0];
                }
                $rekapLalu[$key]['sisa'] += ((float) $row['jumlah'] - (float) $row['terbayar']);
            }
            foreach ($rekapLalu as $item) {
                if ($item['sisa'] > 0) {
                    $rincianPesan[] = '- ' . $item['nama'] . ': ' . format_rupiah($item['sisa']);
                    $grandTotal    += $item['sisa'];
                }
            }
        }

        $labelBulan = finance_academic_month_name($sampaiBulan);

        $defaultTemplate  = "*PEMBERITAHUAN TUNGGAKAN PEMBAYARAN*\n";
        $defaultTemplate .= "{nama_sekolah}\n\n";
        $defaultTemplate .= "Nama  : {nama}\n";
        $defaultTemplate .= "NIS   : {nis}\n";
        $defaultTemplate .= "Kelas : {kelas}\n";
        $defaultTemplate .= "Per   : s.d. {bulan}\n\n";
        $defaultTemplate .= "Rincian tunggakan:\n";
        $defaultTemplate .= "{rincian}\n";
        $defaultTemplate .= "*Total Tunggakan: {total}*\n\n";
        $defaultTemplate .= "Mohon segera melakukan pembayaran melalui kasir sekolah / transfer rekening.\n";
        $defaultTemplate .= "Info Call Center: {no_hp_sekolah}";

        $template = get_setting('finance_wa_template', $defaultTemplate);

        $replacements = [
            '{nama_sekolah}'  => $namaSekolah,
            '{nama}'          => $siswa['name'],
            '{nis}'           => $siswa['nis'],
            '{kelas}'         => $namaKelas,
            '{bulan}'         => $labelBulan,
            '{rincian}'       => implode("\n", $rincianPesan),
            '{total}'         => format_rupiah($grandTotal),
            '{no_hp_sekolah}' => $noHpSekolah,
        ];

        $pesan = str_replace(array_keys($replacements), array_values($replacements), $template);

        return ['pesan' => $pesan, 'grandTotal' => $grandTotal];
    }

    private function exportExcelDirect(array $rows, array $heading, string $filename)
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
