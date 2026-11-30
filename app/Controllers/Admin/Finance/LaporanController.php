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
            'tahun_ajaran'    => $this->tahunAjaranModel->findAll(),
            'jenis_bayar_id'  => $jenisBayarId,
            'jenis_bayar'     => $jenisBayarQuery->findAll(),
            'data'            => $data,
        ]);
    }

    public function harianPrint()
    {
        $tanggal       = $this->request->getGet('date') ?? date('Y-m-d');
        $tahunAjaranId = $this->request->getGet('tahun_ajaran_id');
        $jenisBayarId  = $this->request->getGet('jenis_bayar_id');
        $data          = $this->getHarianData($tanggal, $tahunAjaranId, $jenisBayarId);

        return view('admin/finance/laporan/harian_print', [
            'tanggal' => $tanggal,
            'data'    => $data,
        ]);
    }

    public function harianExport()
    {
        $tanggal       = $this->request->getGet('date') ?? date('Y-m-d');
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

        $kelasList = $this->kelasModel->orderBy('name')->findAll();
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
            ->join('classes', 'classes.id = students.class_id', 'left')
            ->where('fin_pembayaran.tanggal >=', $start)
            ->where('fin_pembayaran.tanggal <=', $end);

        if ($kelasId) {
            $query->where('classes.id', $kelasId);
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
        $tahunAjaranId = $this->request->getGet('tahun_ajaran_id');
        $semuaTahunAjaran = $this->tahunAjaranModel->orderBy('id', 'DESC')->findAll();

        if ($tahunAjaranId) {
            $tahunTerpilih = $this->tahunAjaranModel->find($tahunAjaranId);
        } else {
            $tahunTerpilih = $this->tahunAjaranModel->where('is_active', 1)->first();
        }

        $bulanFilter = $this->request->getGet('bulan') ?: date('n');
        $bulanFilterInt = (int) $bulanFilter;

        $parts = explode('/', $tahunTerpilih['nama'] ?? '');
        if (count($parts) == 2) {
            $tahunAwal  = (int) $parts[0];
            $tahunAkhir = (int) $parts[1];
        } else {
            $tahunAwal  = (int) date('Y');
            $tahunAkhir = $tahunAwal + 1;
        }

        $tahunBulan = ($bulanFilterInt >= 7 && $bulanFilterInt <= 12) ? $tahunAwal : $tahunAkhir;
        $bulanStr   = str_pad($bulanFilterInt, 2, '0', STR_PAD_LEFT);
        $start      = date('Y-m-01', strtotime("$tahunBulan-$bulanStr-01"));
        $end        = date('Y-m-t', strtotime("$tahunBulan-$bulanStr-01"));

        $persentase = (float) get_setting('finance_persentase_yayasan', 0);

        $query = $this->pembayaranModel
            ->select('fin_pembayaran.*, students.name as nama, students.nis, classes.name as nama_kelas, classes.id as kelas_id, fin_jenis_bayar.nama_jenis_bayar, fin_tagihan_siswa.bulan as tagihan_bulan')
            ->join('fin_tagihan_siswa', 'fin_tagihan_siswa.id = fin_pembayaran.tagihan_id')
            ->join('students', 'students.id = fin_tagihan_siswa.student_id')
            ->join('fin_jenis_bayar', 'fin_jenis_bayar.id = fin_tagihan_siswa.jenis_bayar_id')
            ->join('classes', 'classes.id = students.class_id', 'left')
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

        return view('admin/finance/laporan/yayasan', [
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
            'canManage'        => can_manage_finance_all(),
        ]);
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
        $semuaTahunAjaran = $this->tahunAjaranModel->orderBy('id', 'DESC')->findAll();

        if ($tahunAjaranId) {
            $tahunTerpilih = $this->tahunAjaranModel->find($tahunAjaranId);
        } else {
            $tahunTerpilih = $this->tahunAjaranModel->where('is_active', 1)->first();
        }

        $bulanFilter = $this->request->getGet('bulan') ?: date('n');
        $bulanFilterInt = (int) $bulanFilter;

        $parts = explode('/', $tahunTerpilih['nama'] ?? '');
        if (count($parts) == 2) {
            $tahunAwal  = (int) $parts[0];
            $tahunAkhir = (int) $parts[1];
        } else {
            $tahunAwal  = (int) date('Y');
            $tahunAkhir = $tahunAwal + 1;
        }

        $tahunBulan = ($bulanFilterInt >= 7 && $bulanFilterInt <= 12) ? $tahunAwal : $tahunAkhir;
        $bulanStr   = str_pad($bulanFilterInt, 2, '0', STR_PAD_LEFT);
        $start      = date('Y-m-01', strtotime("$tahunBulan-$bulanStr-01"));
        $end        = date('Y-m-t', strtotime("$tahunBulan-$bulanStr-01"));

        $persentase = (float) get_setting('finance_persentase_yayasan', 0);

        $query = $this->pembayaranModel
            ->select('fin_pembayaran.*, students.name as nama, students.nis, classes.name as nama_kelas, classes.id as kelas_id, fin_jenis_bayar.nama_jenis_bayar, fin_tagihan_siswa.bulan as tagihan_bulan')
            ->join('fin_tagihan_siswa', 'fin_tagihan_siswa.id = fin_pembayaran.tagihan_id')
            ->join('students', 'students.id = fin_tagihan_siswa.student_id')
            ->join('fin_jenis_bayar', 'fin_jenis_bayar.id = fin_tagihan_siswa.jenis_bayar_id')
            ->join('classes', 'classes.id = students.class_id', 'left')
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
        $semuaTahunAjaran = $this->tahunAjaranModel->orderBy('id', 'DESC')->findAll();
        $tahunAktif       = $this->tahunAjaranModel->where('is_active', 1)->first();
        $tahunAjaranId    = $this->request->getGet('tahun_ajaran_id') ?: ($tahunAktif['id'] ?? null);

        $kelasList = $this->kelasModel->orderBy('name')->findAll();
        $data = [];

        if ($kelasId) {
            $siswaList = $this->studentModel
                ->where('class_id', $kelasId)
                ->orderBy('name', 'ASC')
                ->findAll();

            foreach ($siswaList as $siswa) {
                $tagihanQuery = $this->tagihanModel->where('student_id', $siswa['id']);
                if ($tahunAjaranId) {
                    $tagihanQuery->where('academic_year_id', $tahunAjaranId);
                }
                $tagihan = $tagihanQuery->findAll();

                $total   = array_sum(array_column($tagihan, 'jumlah'));
                $dibayar = array_sum(array_column($tagihan, 'terbayar'));
                $sisa    = $total - $dibayar;

                $data[] = [
                    'siswa'   => [
                        'siswa_id' => $siswa['id'],
                        'nama'     => $siswa['name'],
                        'nis'      => $siswa['nis'],
                        'no_wa'    => finance_student_wa($siswa),
                        'status'   => 'aktif',
                    ],
                    'total'   => $total,
                    'dibayar' => $dibayar,
                    'sisa'    => $sisa,
                    'status'  => $dibayar == 0 ? 'Belum Bayar' : ($sisa > 0 ? 'Kurang Bayar' : 'Lunas'),
                ];
            }
        }

        $tahunTerpilih = $tahunAjaranId ? $this->tahunAjaranModel->find($tahunAjaranId) : $tahunAktif;

        return view('admin/finance/laporan/tagihan', [
            'kelasList'        => array_map(fn($k) => ['kelas_id' => $k['id'], 'nama_kelas' => $k['name']], $kelasList),
            'kelasId'          => $kelasId,
            'semuaTahunAjaran' => $semuaTahunAjaran,
            'tahunAjaranId'    => $tahunAjaranId,
            'data'             => $data,
            'tahun'            => $tahunTerpilih['year'] ?? ($tahunTerpilih['nama'] ?? ($tahunAktif['year'] ?? '-')),
        ]);
    }

    public function tagihanDetail($siswaId)
    {
        $siswa = $this->studentModel->find($siswaId);
        if (!$siswa) {
            return redirect()->back()->with('error', 'Siswa tidak ditemukan');
        }

        $tahunAktif       = $this->tahunAjaranModel->where('is_active', 1)->first();
        $tahunAjaranId    = $this->request->getGet('tahun_ajaran_id') ?: ($tahunAktif['id'] ?? null);
        $semuaTahunAjaran = $this->tahunAjaranModel->orderBy('id', 'DESC')->findAll();

        $kelas = $this->kelasModel->find($siswa['class_id'] ?? 0);
        $namaKelas = $kelas['name'] ?? '-';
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

        $tagihanList = $tagihanQuery->orderBy('fin_jenis_bayar.tipe', 'ASC')->findAll();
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
                if ($row['status'] === 'lunas' || (float)$row['terbayar'] >= (float)$row['jumlah']) {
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
            'tunggakanLalu'      => [],
            'totalTunggakanLalu' => 0,
            'grandTotalSisa'     => $totalSisa,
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

        $tagihan = $this->tagihanModel
            ->select('fin_tagihan_siswa.*, fin_jenis_bayar.nama_jenis_bayar, fin_jenis_bayar.tipe')
            ->join('fin_jenis_bayar', 'fin_jenis_bayar.id = fin_tagihan_siswa.jenis_bayar_id')
            ->where('fin_tagihan_siswa.student_id', $siswaId)
            ->findAll();

        return view('admin/finance/laporan/print_tagihan', [
            'title'   => 'Cetak Tagihan Siswa: ' . $siswa['name'],
            'siswa'   => $siswa,
            'tagihan' => $tagihan,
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
            ->where('sr.status', 'aktif')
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
        $kelasId = $this->request->getGet('kelas_id');
        $tahunAjaranId = $this->request->getGet('tahun_ajaran_id');
        $tahunAktif = $tahunAjaranId ? $this->tahunAjaranModel->find($tahunAjaranId) : $this->tahunAjaranModel->where('is_active', 1)->first();

        if (!$kelasId || !$tahunAktif) {
            return redirect()->back();
        }

        $kelas = $this->kelasModel->find($kelasId);
        $db = \Config\Database::connect();
        $siswaList = $db->table('student_records sr')
            ->select('s.id as student_id, s.name as nama, s.nis')
            ->join('students s', 's.id = sr.student_id')
            ->where('sr.class_id', $kelasId)
            ->where('sr.academic_year_id', $tahunAktif['id'])
            ->where('sr.status', 'aktif')
            ->orderBy('s.name', 'ASC')
            ->get()
            ->getResultArray();

        $data = [];
        foreach ($siswaList as $siswa) {
            $tagihan = $this->tagihanModel
                ->where('student_id', $siswa['student_id'])
                ->where('academic_year_id', $tahunAktif['id'])
                ->findAll();

            $total = array_sum(array_column($tagihan, 'jumlah'));
            $dibayar = array_sum(array_column($tagihan, 'terbayar'));
            $sisa = $total - $dibayar;

            $data[] = [
                'siswa' => [
                    'siswa_id' => $siswa['student_id'],
                    'nama'     => $siswa['nama'],
                    'nis'      => $siswa['nis'],
                ],
                'total'   => $total,
                'dibayar' => $dibayar,
                'sisa'    => $sisa,
                'status'  => $dibayar == 0 ? 'Belum Bayar' : ($sisa > 0 ? 'Kurang Bayar' : 'Lunas')
            ];
        }

        return view('admin/finance/laporan/tagihan_print', [
            'title' => 'Rekap Tagihan Kelas ' . ($kelas['name'] ?? ''),
            'kelas' => $kelas,
            'data'  => $data
        ]);
    }

    /**
     * Ekspor Excel Rekapitulasi Tagihan Kelas
     */
    public function tagihanExport()
    {
        $kelasId = $this->request->getGet('kelas_id');
        $tahunAjaranId = $this->request->getGet('tahun_ajaran_id');
        $tahunAktif = $tahunAjaranId ? $this->tahunAjaranModel->find($tahunAjaranId) : $this->tahunAjaranModel->where('is_active', 1)->first();

        if (!$kelasId || !$tahunAktif) {
            return redirect()->back();
        }

        $kelas = $this->kelasModel->find($kelasId);
        $db = \Config\Database::connect();
        $siswaList = $db->table('student_records sr')
            ->select('s.id as student_id, s.name as nama, s.nis')
            ->join('students s', 's.id = sr.student_id')
            ->where('sr.class_id', $kelasId)
            ->where('sr.academic_year_id', $tahunAktif['id'])
            ->where('sr.status', 'aktif')
            ->orderBy('s.name', 'ASC')
            ->get()
            ->getResultArray();

        $rows = [];
        foreach ($siswaList as $siswa) {
            $tagihan = $this->tagihanModel
                ->where('student_id', $siswa['student_id'])
                ->where('academic_year_id', $tahunAktif['id'])
                ->findAll();

            $total = array_sum(array_column($tagihan, 'jumlah'));
            $dibayar = array_sum(array_column($tagihan, 'terbayar'));
            $sisa = $total - $dibayar;
            $status = $dibayar == 0 ? 'Belum Bayar' : ($sisa > 0 ? 'Kurang Bayar' : 'Lunas');

            $rows[] = [
                $siswa['nis'],
                $siswa['nama'],
                $kelas['name'] ?? '',
                $total,
                $dibayar,
                $sisa,
                $status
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

        $kelas = $this->kelasModel->orderBy('name')->findAll();
        $data = [];
        $posList = [];

        if ($kelasId) {
            $rekapResult = $this->_getRekapData($kelasId, $sampaiBulan);
            $data = $rekapResult['data'];
            $posList = $rekapResult['posList'];
        }

        return view('admin/finance/laporan/rekap_tunggakan', [
            'kelas'   => $kelas,
            'data'    => $data,
            'posList' => $posList,
            'filter'  => [
                'kelas_id'     => $kelasId,
                'sampai_bulan' => $sampaiBulan,
            ],
        ]);
    }

    public function rekapTunggakanPrint()
    {
        $kelasId     = $this->request->getGet('kelas_id');
        $sampaiBulan = $this->request->getGet('sampai_bulan') ?: 12;

        if (!$kelasId) return redirect()->back();

        $kelas = $this->kelasModel->find($kelasId);
        $rekapResult = $this->_getRekapData($kelasId, $sampaiBulan);

        return view('admin/finance/laporan/rekap_tunggakan_print', [
            'kelas'      => $kelas['name'] ?? '-',
            'data'       => $rekapResult['data'],
            'posList'    => $rekapResult['posList'],
            'labelBulan' => finance_academic_month_name((int)$sampaiBulan),
        ]);
    }

    /**
     * Cetak Surat / Lembar Tunggakan Resmi Individu Siswa (Surat Pemberitahuan)
     */
    public function rekapTunggakanSiswaPrint()
    {
        $siswaId = $this->request->getGet('id');
        $sampaiBulan = (int) ($this->request->getGet('sampai_bulan') ?: 12);

        if (!$siswaId) {
            return redirect()->back();
        }

        $siswa = $this->studentModel->find($siswaId);
        if (!$siswa) {
            return redirect()->back()->with('error', 'Siswa tidak ditemukan.');
        }

        $kelas = $this->kelasModel->find($siswa['class_id'] ?? 0);
        $namaKelas = $kelas['name'] ?? '-';

        $rekapResult = $this->_getRekapData(null, $sampaiBulan, (int)$siswaId);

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

        $tahunAjaran = $this->tahunAjaranModel->orderBy('start_date', 'DESC')->findAll();
        $kelas       = $this->kelasModel->orderBy('level', 'ASC')->orderBy('name', 'ASC')->findAll();
        $jenisBayar  = $this->jenisBayarModel->orderBy('nama_jenis_bayar')->findAll();

        $tagihan = $this->_getTagihanFilteredData($tahunAjaranId, $kelasId, $tipe, $jenisBayarId, true);

        return view('admin/finance/laporan/filter_tagihan', [
            'title'       => 'Filter Tagihan Siswa',
            'tahunAjaran' => $tahunAjaran,
            'kelas'       => $kelas,
            'jenisBayar'  => $jenisBayar,
            'tagihan'     => $tagihan,
            'pager'       => $this->tagihanModel->pager,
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

        $tagihan = $this->_getTagihanFilteredData($tahunAjaranId, $kelasId, $tipe, $jenisBayarId, false);

        return view('admin/finance/laporan/print_tagihan', [
            'title'   => 'Laporan Tagihan Siswa (Filter)',
            'tagihan' => $tagihan,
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

        $tagihan = $this->_getTagihanFilteredData($tahunAjaranId, $kelasId, $tipe, $jenisBayarId, false);

        $rows = [];
        foreach ($tagihan as $row) {
            $sisa = (float)($row['sisa'] ?? 0);
            $rows[] = [
                $row['nis'] ?? '',
                $row['siswa_nama'] ?? '',
                $row['kelas_nama'] ?? '',
                $row['tahun_ajaran_nama'] ?? '',
                $row['jenis_bayar_nama'] ?? '',
                ucfirst($row['tipe'] ?? ''),
                (float)($row['total_jumlah'] ?? $row['jumlah'] ?? 0),
                (float)($row['total_terbayar'] ?? $row['terbayar'] ?? 0),
                $sisa,
                $sisa <= 0 ? 'Lunas' : 'Belum'
            ];
        }

        $heading = ['NIS', 'Nama Siswa', 'Kelas', 'Tahun Ajaran', 'Jenis Bayar', 'Tipe', 'Jumlah Tagihan', 'Sudah Dibayar', 'Sisa Tagihan', 'Status'];
        $this->exportExcelDirect($rows, $heading, 'laporan_tagihan_filter_' . date('Ymd_His') . '.xlsx');
    }

    private function _getTagihanFilteredData($tahunAjaranId, $kelasId, $tipe, $jenisBayarId, bool $paginate = false)
    {
        $builder = $this->tagihanModel
            ->select('
                fin_tagihan_siswa.*,
                students.nis,
                students.name as siswa_nama,
                classes.name as kelas_nama,
                academic_years.year as tahun_ajaran_nama,
                fin_jenis_bayar.nama_jenis_bayar as jenis_bayar_nama,
                SUM(fin_tagihan_siswa.jumlah) as total_jumlah,
                SUM(fin_tagihan_siswa.terbayar) as total_terbayar,
                (SUM(fin_tagihan_siswa.jumlah) - SUM(fin_tagihan_siswa.terbayar)) as sisa
            ')
            ->join('students', 'students.id = fin_tagihan_siswa.student_id')
            ->join('student_records', 'student_records.student_id = students.id AND student_records.academic_year_id = fin_tagihan_siswa.academic_year_id', 'left')
            ->join('classes', 'classes.id = student_records.class_id', 'left')
            ->join('academic_years', 'academic_years.id = fin_tagihan_siswa.academic_year_id', 'left')
            ->join('fin_jenis_bayar', 'fin_jenis_bayar.id = fin_tagihan_siswa.jenis_bayar_id');

        if ($tipe === 'bulanan') {
            $builder->where('fin_tagihan_siswa.tipe', 'bulanan')
                    ->groupBy('fin_tagihan_siswa.student_id, student_records.class_id, fin_tagihan_siswa.academic_year_id, fin_tagihan_siswa.jenis_bayar_id');
        } elseif ($tipe === 'bebas') {
            $builder->where('fin_tagihan_siswa.tipe', 'bebas')
                    ->groupBy('fin_tagihan_siswa.id');
        } else {
            $builder->groupBy('fin_tagihan_siswa.student_id, fin_tagihan_siswa.jenis_bayar_id, fin_tagihan_siswa.academic_year_id');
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

        $builder->orderBy('students.name', 'ASC');

        return $paginate ? $builder->paginate(25, 'default') : $builder->findAll();
    }

    private function _getRekapData($kelasId, $limitBulanAktif = 12, $siswaId = null): array
    {
        $tahunAktif = $this->tahunAjaranModel->where('is_active', 1)->first();
        if (!$tahunAktif) {
            return ['data' => [], 'posList' => []];
        }

        $posBayarModel = new FinPosBayarModel();
        $posListRaw = $posBayarModel->where('aktif', 1)->findAll();
        $posList = [];
        foreach ($posListRaw as $p) {
            $hasBulanan = (new FinJenisBayarModel())
                ->where('pos_bayar_id', $p['id'])
                ->where('academic_year_id', $tahunAktif['id'])
                ->where('tipe', 'bulanan')
                ->countAllResults() > 0;
            $p['is_bulanan'] = $hasBulanan;
            $posList[] = $p;
        }

        $siswaQuery = $this->studentModel;
        if ($kelasId) {
            $siswaQuery->where('class_id', $kelasId);
        }
        if ($siswaId) {
            $siswaQuery->where('id', $siswaId);
        }
        $siswaList = $siswaQuery->orderBy('name', 'ASC')->findAll();

        $data = [];
        $academicMonths = [7, 8, 9, 10, 11, 12, 1, 2, 3, 4, 5, 6];
        $validMonths = array_slice($academicMonths, 0, $limitBulanAktif);

        foreach ($siswaList as $s) {
            $tagihan = $this->tagihanModel
                ->select('fin_tagihan_siswa.*, fin_jenis_bayar.pos_bayar_id, fin_jenis_bayar.tipe')
                ->join('fin_jenis_bayar', 'fin_jenis_bayar.id = fin_tagihan_siswa.jenis_bayar_id')
                ->where('fin_tagihan_siswa.student_id', $s['id'])
                ->where('fin_tagihan_siswa.academic_year_id', $tahunAktif['id'])
                ->findAll();

            $posTunggakan = [];
            $posBulanTunggakan = [];
            $totalSiswa = 0;

            foreach ($posList as $pos) {
                $posTunggakan[$pos['id']] = 0;
                $posBulanTunggakan[$pos['id']] = 0;
            }

            foreach ($tagihan as $t) {
                $posId = $t['pos_bayar_id'];
                if (!isset($posTunggakan[$posId])) continue;

                if ($t['tipe'] === 'bulanan') {
                    if (in_array((int)$t['bulan'], $validMonths)) {
                        $sisa = (float)$t['jumlah'] - (float)$t['terbayar'];
                        if ($sisa > 0) {
                            $posTunggakan[$posId] += $sisa;
                            $posBulanTunggakan[$posId]++;
                            $totalSiswa += $sisa;
                        }
                    }
                } else {
                    $sisa = (float)$t['jumlah'] - (float)$t['terbayar'];
                    if ($sisa > 0) {
                        $posTunggakan[$posId] += $sisa;
                        $totalSiswa += $sisa;
                    }
                }
            }

            $data[] = [
                'siswa_id'        => $s['id'],
                'nis'             => $s['nis'],
                'nama'            => $s['name'],
                'no_wa'           => finance_student_wa($s),
                'pos_tunggakan'   => $posTunggakan,
                'bulan_tunggakan' => $posBulanTunggakan,
                'total'           => $totalSiswa,
            ];
        }

        return ['data' => $data, 'posList' => $posList];
    }

    public function kirimWaTunggakan()
    {
        $siswaId     = (int) $this->request->getPost('siswa_id');
        $sampaiBulan = (int) ($this->request->getPost('sampai_bulan') ?: 12);

        if (!$siswaId) {
            return $this->response->setJSON(['success' => false, 'message' => 'siswa_id tidak valid.']);
        }

        $siswa = $this->studentModel->find($siswaId);
        if (!$siswa) {
            return $this->response->setJSON(['success' => false, 'message' => 'Siswa tidak ditemukan.']);
        }

        $noWa = finance_student_wa($siswa);
        if (empty($noWa)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nomor WhatsApp siswa / wali belum diisi.',
            ]);
        }

        $result = $this->_buildPesanTunggakan($siswa, $sampaiBulan);
        if ($result['grandTotal'] <= 0) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Siswa ' . $siswa['name'] . ' tidak memiliki tunggakan.',
            ]);
        }

        $gateway = FinanceWaGateway::instance();
        $kirim   = $gateway->send($noWa, $result['pesan']);

        if ($kirim['status']) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Pesan WhatsApp berhasil dikirim ke ' . $siswa['name'] . " ({$noWa}).",
            ]);
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => $kirim['message'] ?? 'Gagal mengirim pesan WhatsApp.',
        ]);
    }

    public function kirimWaMassal()
    {
        $json        = $this->request->getJSON(true);
        $siswaIds    = $json['siswa_ids'] ?? [];
        $sampaiBulan = (int) ($json['sampai_bulan'] ?? 12);

        if (empty($siswaIds) || !is_array($siswaIds)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Tidak ada siswa yang dipilih.']);
        }

        if (count($siswaIds) > 50) {
            return $this->response->setJSON(['success' => false, 'message' => 'Maksimal 50 siswa per kirim sekaligus.']);
        }

        // Lepaskan kunci sesi CI4 agar tidak blocking worker PHP lainnya saat perulangan cURL
        session_write_close();

        $gateway  = FinanceWaGateway::instance();
        $terkirim = 0;
        $gagal    = 0;
        $dilewati = 0;
        $detail   = [];

        foreach ($siswaIds as $siswaId) {
            $siswa = $this->studentModel->find((int)$siswaId);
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
            'success'  => true,
            'total'    => count($siswaIds),
            'terkirim' => $terkirim,
            'gagal'    => $gagal,
            'dilewati' => $dilewati,
            'detail'   => $detail,
        ]);
    }

    private function _buildPesanTunggakan(array $siswa, int $sampaiBulan): array
    {
        $tahunAktif    = $this->tahunAjaranModel->where('is_active', 1)->first();
        $tahunAjaranId = $tahunAktif['id'] ?? null;
        $siswaId       = $siswa['id'];

        $kelas = $this->kelasModel->find($siswa['class_id'] ?? 0);
        $namaKelas = $kelas['name'] ?? '-';

        $namaSekolah = get_setting('school_name', 'ESPATA');
        $noHpSekolah = get_setting('finance_info_call_center', get_setting('school_phone', '-'));

        $rincianPesan = [];
        $grandTotal   = 0;

        $academicMonths = [7, 8, 9, 10, 11, 12, 1, 2, 3, 4, 5, 6];
        $validMonths = array_slice($academicMonths, 0, $sampaiBulan);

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
                if ($row['tipe'] === 'bulanan' && !in_array((int)$row['bulan'], $validMonths)) {
                    continue;
                }
                $jbId = $row['jenis_bayar_id'];
                if (!isset($rekapAktif[$jbId])) {
                    $rekapAktif[$jbId] = ['nama' => $row['nama_jenis_bayar'], 'sisa' => 0];
                }
                $rekapAktif[$jbId]['sisa'] += ((float)$row['jumlah'] - (float)$row['terbayar']);
            }

            foreach ($rekapAktif as $item) {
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
