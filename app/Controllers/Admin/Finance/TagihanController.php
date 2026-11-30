<?php

namespace App\Controllers\Admin\Finance;

use App\Controllers\BaseController;
use App\Models\AcademicYearModel;
use App\Models\ClassModel;
use App\Models\Finance\FinJenisBayarModel;
use App\Models\Finance\FinTagihanSiswaModel;
use App\Services\Finance\FinanceTagihanService;

class TagihanController extends BaseController
{
    protected FinanceTagihanService $tagihanService;

    public function __construct()
    {
        $this->tagihanService = new FinanceTagihanService();
        helper(['authorization', 'finance', 'form']);
    }

    /**
     * Halaman Hub / Index Daftar Jenis Bayar untuk Mengatur Tarif & Tagihan.
     */
    public function index()
    {
        require_permission('finance.billing', base_url('dashboard'));

        $yearModel = new AcademicYearModel();
        $tahunList = $yearModel->orderBy('start_date', 'DESC')->findAll();
        $activeYear = $yearModel->getActiveYear();
        $selectedYearId = (int) ($this->request->getGet('tahun_ajaran_id') ?: ($activeYear['id'] ?? 0));

        $jenisList = [];
        $stats = [
            'total_jenis'   => 0,
            'total_tagihan' => 0,
            'total_siswa'   => 0,
        ];

        if ($selectedYearId > 0) {
            $jenisList = (new FinJenisBayarModel())->withRelations()
                ->where('fin_jenis_bayar.academic_year_id', $selectedYearId)
                ->orderBy('fin_jenis_bayar.tipe', 'ASC')
                ->orderBy('fin_jenis_bayar.nama_jenis_bayar', 'ASC')
                ->findAll();

            $db = \Config\Database::connect();
            foreach ($jenisList as &$jb) {
                $jbId = (int) $jb['id'];
                $summary = $db->table('fin_tagihan_siswa')
                    ->select('COUNT(DISTINCT student_id) as count_siswa, SUM(jumlah) as total_nominal')
                    ->where('jenis_bayar_id', $jbId)
                    ->where('academic_year_id', $selectedYearId)
                    ->get()
                    ->getRowArray();

                $jb['count_siswa'] = (int) ($summary['count_siswa'] ?? 0);
                $jb['total_nominal'] = (float) ($summary['total_nominal'] ?? 0);
                $stats['total_tagihan'] += $jb['total_nominal'];
                $stats['total_siswa'] += $jb['count_siswa'];
            }
            unset($jb);

            $stats['total_jenis'] = count($jenisList);
        }

        return view('admin/finance/tagihan/index', [
            'title'          => 'Atur Tarif & Tagihan Siswa',
            'tahunList'      => $tahunList,
            'selectedYearId' => $selectedYearId,
            'activeYear'     => $activeYear,
            'jenisList'      => $jenisList,
            'stats'          => $stats,
            'canManage'      => can_manage_finance_all(),
        ]);
    }

    /**
     * Halaman Konfigurasi Tarif per Kelas & Generate Tagihan Massal / Per Siswa.
     */
    public function seting($jenisId = 0)
    {
        require_permission('finance.billing', base_url('dashboard'));

        $jenisId = (int) $jenisId;
        if ($jenisId <= 0) {
            return redirect()->to(base_url('admin/finance/tagihan'))->with('error', 'Silakan pilih Jenis Bayar terlebih dahulu.');
        }

        $jenis = (new FinJenisBayarModel())->withRelations()->find($jenisId);
        if (!$jenis) {
            return redirect()->to(base_url('admin/finance/tagihan'))->with('error', 'Jenis bayar tidak ditemukan.');
        }

        $academicYearId = (int) $jenis['academic_year_id'];
        $tahun = (new AcademicYearModel())->find($academicYearId);

        $classModel = new ClassModel();
        $kelasList = $classModel->getClassesByAcademicYear($academicYearId);
        if (empty($kelasList)) {
            $kelasList = $classModel->where('is_active', 1)->orderBy('level', 'ASC')->orderBy('name', 'ASC')->findAll();
        }

        $kelasFilter = (int) ($this->request->getGet('kelas_id') ?? 0);

        $siswaList = [];
        $tagihanMap = [];
        $hasTagihan = [];

        if ($kelasFilter > 0) {
            $siswaList = $this->tagihanService->getStudentsInClass($kelasFilter, $academicYearId);
            $studentIds = array_column($siswaList, 'student_id');

            if (!empty($studentIds)) {
                $tagihanRows = (new FinTagihanSiswaModel())
                    ->whereIn('student_id', $studentIds)
                    ->where('jenis_bayar_id', $jenisId)
                    ->where('academic_year_id', $academicYearId)
                    ->findAll();

                $orderMap = array_flip(finance_academic_month_order());
                foreach ($tagihanRows as $t) {
                    $tagihanMap[(int) $t['student_id']][] = $t;
                }
                foreach ($tagihanMap as &$items) {
                    usort($items, fn($a, $b) => ($orderMap[(int) ($a['bulan'] ?? 0)] ?? 99) <=> ($orderMap[(int) ($b['bulan'] ?? 0)] ?? 99));
                }
                unset($items);
            }

            foreach ($siswaList as $s) {
                $hasTagihan[(int) $s['student_id']] = !empty($tagihanMap[(int) $s['student_id']]);
            }
        }

        return view('admin/finance/tagihan/seting', [
            'title'       => 'Setting Tarif & Tagihan Siswa',
            'jenis'       => $jenis,
            'tahun'       => $tahun,
            'kelasList'   => $kelasList,
            'kelasFilter' => $kelasFilter,
            'siswaList'   => $siswaList,
            'tagihanMap'  => $tagihanMap,
            'hasTagihan'  => $hasTagihan,
            'canManage'   => can_manage_finance_all(),
        ]);
    }

    /**
     * Generate tagihan massal untuk satu kelas.
     */
    public function generateClass($jenisId)
    {
        if (!can_manage_finance_all()) {
            return redirect()->back()->with('error', 'Akses ditolak. Pengaturan tarif & tagihan hanya dapat dilakukan oleh Staf Utama / Bendahara.');
        }

        $jenisId = (int) $jenisId;
        $jenis = (new FinJenisBayarModel())->find($jenisId);
        if (!$jenis) {
            return redirect()->back()->with('error', 'Jenis bayar tidak ditemukan.');
        }

        $kelasId = (int) $this->request->getPost('kelas_id');
        $tarifClean = preg_replace('/[^0-9]/', '', (string) ($this->request->getPost('tarif') ?? '0'));
        $tarif = (float) $tarifClean;
        $custom = (array) ($this->request->getPost('custom') ?? []);

        if ($kelasId <= 0 || $tarif <= 0) {
            return redirect()->back()->with('error', 'Kelas dan tarif default yang valid wajib diisi.');
        }

        $res = $this->tagihanService->generateForClass($jenisId, $kelasId, (int) $jenis['academic_year_id'], $tarif, $custom);
        $flashKey = $res['success'] ? 'success' : 'error';

        return redirect()->to(base_url("admin/finance/tagihan/seting/{$jenisId}?kelas_id={$kelasId}"))
            ->with($flashKey, $res['message']);
    }

    /**
     * Generate tagihan untuk satu orang siswa secara individu.
     */
    public function generateSiswa($jenisId, $studentId)
    {
        if (!can_manage_finance_all()) {
            return $this->respondJsonOrRedirect(false, 'Akses ditolak. Anda tidak memiliki wewenang generate tagihan.');
        }

        $jenisId = (int) $jenisId;
        $studentId = (int) $studentId;
        $kelasId = (int) ($this->request->getGet('kelas_id') ?? $this->request->getPost('kelas_id') ?? 0);
        $jenis = (new FinJenisBayarModel())->find($jenisId);
        if (!$jenis) {
            return $this->respondJsonOrRedirect(false, 'Jenis bayar tidak ditemukan.', $jenisId, $kelasId);
        }

        $cleanJumlah = preg_replace('/[^0-9]/', '', (string) ($this->request->getPost('jumlah') ?? '0'));
        $jumlah = (float) $cleanJumlah;
        $res = $this->tagihanService->generateForStudent($jenisId, $studentId, (int) $jenis['academic_year_id'], $jumlah);

        return $this->respondJsonOrRedirect($res['success'], $res['message'], $jenisId, $kelasId);
    }

    /**
     * Update nominal tarif tagihan siswa.
     */
    public function updateTarif()
    {
        if (!can_manage_finance_all()) {
            return redirect()->back()->with('error', 'Akses ditolak. Pengubahan tarif tagihan hanya dapat dilakukan oleh Staf Utama / Bendahara.');
        }

        $studentId = (int) $this->request->getPost('student_id');
        $jenisBayarId = (int) $this->request->getPost('jenis_bayar_id');
        $kelasId = (int) $this->request->getPost('kelas_id');
        $jenis = (new FinJenisBayarModel())->find($jenisBayarId);
        if (!$jenis) {
            return redirect()->back()->with('error', 'Jenis bayar tidak ditemukan.');
        }

        $rawNominal = (array) ($this->request->getPost('nominal') ?? []);
        $map = [];
        foreach ($rawNominal as $tid => $val) {
            $clean = preg_replace('/[^0-9]/', '', (string) $val);
            if ($clean !== '') {
                $map[(int) $tid] = (float) $clean;
            }
        }

        $res = $this->tagihanService->updateStudentTariff($studentId, $jenisBayarId, (int) $jenis['academic_year_id'], $map);
        $flashKey = $res['success'] ? 'success' : 'error';

        return redirect()->to(base_url("admin/finance/tagihan/seting/{$jenisBayarId}?kelas_id={$kelasId}"))
            ->with($flashKey, $res['message']);
    }

    /**
     * Hapus tagihan satu siswa (hanya yang belum terbayar).
     */
    public function deleteSiswa($jenisId, $studentId)
    {
        if (!can_manage_finance_all()) {
            return redirect()->back()->with('error', 'Akses ditolak. Penghapusan tagihan siswa hanya dapat dilakukan oleh Staf Utama / Bendahara.');
        }

        $jenisId = (int) $jenisId;
        $studentId = (int) $studentId;
        $kelasId = (int) ($this->request->getGet('kelas_id') ?? $this->request->getPost('kelas_id') ?? 0);
        $jenis = (new FinJenisBayarModel())->find($jenisId);
        if (!$jenis) {
            return redirect()->back()->with('error', 'Jenis bayar tidak ditemukan.');
        }

        $res = $this->tagihanService->deleteStudentBills($studentId, $jenisId, (int) $jenis['academic_year_id']);
        $flashKey = $res['success'] ? 'success' : 'error';

        return redirect()->to(base_url("admin/finance/tagihan/seting/{$jenisId}?kelas_id={$kelasId}"))
            ->with($flashKey, $res['message']);
    }

    private function respondJsonOrRedirect(bool $success, string $message, int $jenisId = 0, int $kelasId = 0)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => $success,
                'message' => $message,
            ]);
        }

        if ($jenisId > 0 && $kelasId > 0) {
            return redirect()->to(base_url("admin/finance/tagihan/seting/{$jenisId}?kelas_id={$kelasId}"))
                ->with($success ? 'success' : 'error', $message);
        }

        return redirect()->back()->with($success ? 'success' : 'error', $message);
    }
}
