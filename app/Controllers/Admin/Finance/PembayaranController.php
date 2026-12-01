<?php

namespace App\Controllers\Admin\Finance;

use App\Controllers\BaseController;
use App\Models\Finance\FinPembayaranModel;
use App\Models\Finance\FinTagihanSiswaModel;
use App\Models\SchoolModel;
use App\Models\SettingsModel;
use App\Services\Finance\FinancePaymentService;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

class PembayaranController extends BaseController
{
    protected FinancePaymentService $paymentService;
    protected FinPembayaranModel $pembayaranModel;
    protected FinTagihanSiswaModel $tagihanModel;

    public function __construct()
    {
        $this->paymentService  = new FinancePaymentService();
        $this->pembayaranModel = new FinPembayaranModel();
        $this->tagihanModel    = new FinTagihanSiswaModel();
        helper(['authorization', 'finance', 'form']);
    }

    public function index()
    {
        if (!can_access_finance()) {
            return redirect()->to(base_url('dashboard'))->with('error', 'Anda tidak memiliki kewenangan mengakses menu pembayaran.');
        }

        $studentId = (int) ($this->request->getGet('student_id') ?? 0);
        $nis = trim((string) ($this->request->getGet('nis') ?? ''));

        $student = null;
        $billing = null;
        $notFound = false;

        if ($studentId > 0 || $nis !== '') {
            $student = $this->paymentService->getStudentProfile($studentId > 0 ? $studentId : null, $nis !== '' ? $nis : null);
            if ($student) {
                $billing = $this->paymentService->getStudentBillingData((int) $student['id']);
            } else {
                $notFound = true;
            }
        }

        return view('admin/finance/pembayaran/index', [
            'title'          => 'Loket Pembayaran Siswa',
            'student'        => $student,
            'billing'        => $billing,
            'notFound'       => $notFound,
            'studentId'      => $studentId,
            'nis'            => $nis,
            'canPayBulanan'  => can_pay_finance_bulanan(),
            'canPayBebas'    => can_pay_finance_bebas(),
            'canVoid'        => can_manage_finance_all(),
            'isReadOnly'     => is_finance_readonly(),
        ]);
    }

    public function bayar()
    {
        if (is_finance_readonly()) {
            $msg = 'Akses ditolak. Akun Anda berstatus Read-Only dan tidak diperkenankan memproses transaksi pembayaran.';
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(403)->setJSON([
                    'success'   => false,
                    'status'    => 'error',
                    'message'   => $msg,
                    'csrf_name' => csrf_token(),
                    'csrf_hash' => csrf_hash(),
                ]);
            }
            return redirect()->back()->with('error', $msg);
        }

        $tagihanId = (int) $this->request->getPost('tagihan_id');
        $tagihanRow = $this->tagihanModel->find($tagihanId);
        if (!$tagihanRow) {
            $msg = 'Data tagihan siswa tidak ditemukan.';
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(404)->setJSON([
                    'success'   => false,
                    'status'    => 'error',
                    'message'   => $msg,
                    'csrf_name' => csrf_token(),
                    'csrf_hash' => csrf_hash(),
                ]);
            }
            return redirect()->back()->with('error', $msg);
        }

        // Validasi spesialisasi kasir (Bulanan vs Bebas)
        if ($tagihanRow['tipe'] === 'bulanan' && !can_pay_finance_bulanan()) {
            $msg = 'Akses ditolak. Anda tidak berwenang memproses pembayaran tagihan Bulanan (SPP).';
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(403)->setJSON([
                    'success'   => false,
                    'status'    => 'error',
                    'message'   => $msg,
                    'csrf_name' => csrf_token(),
                    'csrf_hash' => csrf_hash(),
                ]);
            }
            return redirect()->back()->with('error', $msg);
        }

        if ($tagihanRow['tipe'] === 'bebas' && !can_pay_finance_bebas()) {
            $msg = 'Akses ditolak. Anda tidak berwenang memproses pembayaran tagihan Bebas.';
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(403)->setJSON([
                    'success'   => false,
                    'status'    => 'error',
                    'message'   => $msg,
                    'csrf_name' => csrf_token(),
                    'csrf_hash' => csrf_hash(),
                ]);
            }
            return redirect()->back()->with('error', $msg);
        }

        $user = session()->get('user');
        $userId = (int) ($user['id'] ?? 0);

        $data = [
            'tagihan_id'   => $tagihanId,
            'tanggal'      => trim((string) $this->request->getPost('tanggal')) ?: date('Y-m-d'),
            'cara_bayar'   => trim((string) $this->request->getPost('cara_bayar')) ?: 'Tunai',
            'jumlah_bayar' => $this->request->getPost('jumlah_bayar'),
            'angsuran_ke'  => $this->request->getPost('angsuran_ke'),
            'keterangan'   => $this->request->getPost('keterangan'),
        ];

        $res = $this->paymentService->applyPayment($data, $userId > 0 ? $userId : null);

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'success'      => !empty($res['success']),
                'status'       => !empty($res['success']) ? 'ok' : 'error',
                'message'      => $res['message'] ?? '',
                'id'           => $res['pembayaran_id'] ?? null,
                'jumlah_bayar' => $res['jumlah_bayar'] ?? 0,
                'cara_bayar'   => $res['cara_bayar'] ?? $data['cara_bayar'],
                'keterangan'   => $res['keterangan'] ?? '',
                'csrf_name'    => csrf_token(),
                'csrf_hash'    => csrf_hash(),
            ]);
        }

        $flashKey = $res['success'] ? 'success' : 'error';
        $studentId = (int) $this->request->getPost('student_id');
        return redirect()->to(base_url("admin/finance/pembayaran?student_id={$studentId}"))
            ->with($flashKey, $res['message']);
    }

    public function void($id)
    {
        if (!can_manage_finance_all()) {
            $msg = 'Akses ditolak. Pembatalan (Void) transaksi pembayaran hanya dapat dilakukan oleh Staf Utama / Bendahara.';
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(403)->setJSON([
                    'success'   => false,
                    'status'    => 'error',
                    'message'   => $msg,
                    'csrf_name' => csrf_token(),
                    'csrf_hash' => csrf_hash(),
                ]);
            }
            return redirect()->back()->with('error', $msg);
        }

        $id = (int) $id;
        $res = $this->paymentService->voidPayment($id);

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'success'   => !empty($res['success']),
                'status'    => !empty($res['success']) ? 'ok' : 'error',
                'message'   => $res['message'] ?? '',
                'csrf_name' => csrf_token(),
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $flashKey = $res['success'] ? 'success' : 'error';
        return redirect()->back()->with($flashKey, $res['message']);
    }

    public function cetak($id)
    {
        if (!can_access_finance()) {
            return redirect()->to(base_url('dashboard'))->with('error', 'Akses ditolak.');
        }

        $id = (int) $id;
        $db = \Config\Database::connect();
        $pembayaran = $db->table('fin_pembayaran p')
            ->select('p.*, t.bulan, t.tipe as tagihan_tipe, jb.nama_jenis_bayar, s.name as student_name, s.nis, c.name as class_name, u.fullname as petugas_name')
            ->join('fin_tagihan_siswa t', 't.id = p.tagihan_id')
            ->join('fin_jenis_bayar jb', 'jb.id = t.jenis_bayar_id')
            ->join('students s', 's.id = t.student_id')
            ->join('student_records sr', 'sr.student_id = s.id AND sr.academic_year_id = t.academic_year_id', 'left')
            ->join('classes c', 'c.id = sr.class_id', 'left')
            ->join('users u', 'u.id = p.created_by', 'left')
            ->where('p.id', $id)
            ->get()
            ->getRowArray();

        if (!$pembayaran) {
            return redirect()->back()->with('error', 'Data pembayaran tidak ditemukan.');
        }

        $school = (new SchoolModel())->first() ?: [];
        $settings = new SettingsModel();

        return view('admin/finance/pembayaran/cetak', [
            'data'     => $pembayaran,
            'school'   => $school,
            'settings' => $settings,
        ]);
    }

    public function cetakBanyak()
    {
        if (!can_access_finance()) {
            return redirect()->to(base_url('dashboard'))->with('error', 'Akses ditolak.');
        }

        $rawPostIds = trim((string) ($this->request->getPost('pembayaran_ids') ?? ''));
        if ($rawPostIds !== '') {
            $ids = explode(',', $rawPostIds);
        } else {
            $getIds = $this->request->getGet('ids');
            $ids = is_array($getIds) ? $getIds : ($getIds ? explode(',', (string) $getIds) : []);
        }
        $cleanIds = array_filter(array_map('intval', $ids));
        if (empty($cleanIds)) {
            return redirect()->back()->with('error', 'Pilih minimal satu transaksi untuk dicetak.');
        }

        $db = \Config\Database::connect();
        $transaksi = $db->table('fin_pembayaran p')
            ->select('p.*, t.bulan, t.tipe as tagihan_tipe, jb.nama_jenis_bayar, s.name as student_name, s.nis, c.name as class_name')
            ->join('fin_tagihan_siswa t', 't.id = p.tagihan_id')
            ->join('fin_jenis_bayar jb', 'jb.id = t.jenis_bayar_id')
            ->join('students s', 's.id = t.student_id')
            ->join('student_records sr', 'sr.student_id = s.id AND sr.academic_year_id = t.academic_year_id', 'left')
            ->join('classes c', 'c.id = sr.class_id', 'left')
            ->whereIn('p.id', $cleanIds)
            ->orderBy('p.tanggal', 'ASC')
            ->orderBy('p.id', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($transaksi)) {
            return redirect()->back()->with('error', 'Transaksi pembayaran tidak ditemukan.');
        }

        $studentData = [
            'nama'  => $transaksi[0]['student_name'] ?? '-',
            'nis'   => $transaksi[0]['nis'] ?? '-',
            'kelas' => $transaksi[0]['class_name'] ?? '-',
        ];

        // Buat QR Code verifikasi kuitansi
        $qrLines = [
            "Bukti Pembayaran {$studentData['nama']}",
            "NIS: {$studentData['nis']} | Kelas: {$studentData['kelas']}",
        ];
        foreach ($transaksi as $t) {
            $labelBulan = $t['bulan'] ? finance_month_name((int) $t['bulan']) : ($t['keterangan'] ?: '-');
            $qrLines[] = date('d-m-Y', strtotime($t['tanggal'])) . " - {$labelBulan} - Rp " . number_format($t['jumlah_bayar'], 0, ',', '.');
        }

        $qrCode = new QrCode(implode("\n", $qrLines), size: 140, margin: 8);
        $qrImage = base64_encode((new SvgWriter())->write($qrCode)->getString());

        $school = (new SchoolModel())->first() ?: [];
        $settings = new SettingsModel();

        return view('admin/finance/pembayaran/cetak_banyak', [
            'student'   => $studentData,
            'transaksi' => $transaksi,
            'qrCode'    => $qrImage,
            'school'    => $school,
            'settings'  => $settings,
            'namaJenis' => $transaksi[0]['nama_jenis_bayar'] ?? 'Pembayaran',
        ]);
    }

    public function cetakBukti()
    {
        if (!can_access_finance()) {
            return redirect()->to(base_url('dashboard'))->with('error', 'Akses ditolak.');
        }

        $studentId = (int) $this->request->getGet('student_id');
        $tanggal = trim((string) ($this->request->getGet('tanggal') ?? date('Y-m-d')));

        if ($studentId <= 0) {
            return redirect()->back()->with('error', 'Siswa tidak ditemukan.');
        }

        $student = $this->paymentService->getStudentProfile($studentId);
        if (!$student) {
            return redirect()->back()->with('error', 'Siswa tidak ditemukan.');
        }

        $db = \Config\Database::connect();
        $transaksi = $db->table('fin_pembayaran p')
            ->select('p.*, t.bulan, t.tipe as tagihan_tipe, jb.nama_jenis_bayar')
            ->join('fin_tagihan_siswa t', 't.id = p.tagihan_id')
            ->join('fin_jenis_bayar jb', 'jb.id = t.jenis_bayar_id')
            ->where('t.student_id', $studentId)
            ->where('p.tanggal', $tanggal)
            ->orderBy('p.id', 'ASC')
            ->get()
            ->getResultArray();

        $school = (new SchoolModel())->first() ?: [];

        return view('admin/finance/pembayaran/bukti_cetak', [
            'student'   => $student,
            'tanggal'   => $tanggal,
            'transaksi' => $transaksi,
            'school'    => $school,
        ]);
    }

    public function searchSiswa()
    {
        if (!can_access_finance()) {
            return $this->response->setStatusCode(403)->setJSON([]);
        }

        $q = trim((string) $this->request->getGet('q'));
        if (strlen($q) < 2) {
            return $this->response->setJSON([]);
        }

        $db = \Config\Database::connect();
        $students = $db->table('students s')
            ->select('s.id, s.nis, s.name')
            ->groupStart()
                ->like('s.name', $q)
                ->orLike('s.nis', $q)
                ->orLike('s.nisn', $q)
            ->groupEnd()
            ->orderBy('s.name', 'ASC')
            ->limit(20)
            ->get()
            ->getResultArray();

        if (empty($students)) {
            return $this->response->setJSON([]);
        }

        $activeYear = (new \App\Models\AcademicYearModel())->getActiveYear();
        $activeYearId = (int) ($activeYear['id'] ?? 0);
        $studentIds = array_column($students, 'id');

        $srBuilder = $db->table('student_records sr')
            ->select('sr.student_id, sr.academic_year_id, sr.status, c.name as class_name')
            ->join('classes c', 'c.id = sr.class_id', 'left')
            ->join('academic_years ay', 'ay.id = sr.academic_year_id', 'left')
            ->whereIn('sr.student_id', $studentIds)
            ->where('sr.class_id >', 0);

        if ($activeYearId > 0) {
            $srBuilder->orderBy("(sr.academic_year_id = {$activeYearId})", 'DESC', false);
        }

        $srRows = $srBuilder
            ->orderBy("(sr.status = 'aktif')", 'DESC', false)
            ->orderBy('ay.start_date', 'DESC')
            ->orderBy('sr.id', 'DESC')
            ->get()
            ->getResultArray();

        $classMap = [];
        foreach ($srRows as $sr) {
            $sid = (int) $sr['student_id'];
            if (!isset($classMap[$sid]) && !empty($sr['class_name'])) {
                $classMap[$sid] = $sr['class_name'];
            }
        }

        $formatted = [];
        foreach ($students as $r) {
            $sid = (int) $r['id'];
            $className = $classMap[$sid] ?? '';
            $formatted[] = [
                'id'   => $r['id'],
                'text' => ($r['nis'] ? $r['nis'] . ' - ' : '') . $r['name'] . ($className !== '' ? ' (' . $className . ')' : ''),
            ];
        }

        return $this->response->setJSON($formatted);
    }

    public function kirimWaBukti()
    {
        if (!can_access_finance()) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Akses ditolak.']);
        }

        $studentId   = (int) $this->request->getPost('student_id');
        $tanggal     = trim((string) ($this->request->getPost('tanggal') ?: date('Y-m-d')));
        $targetPhone = trim((string) $this->request->getPost('target_phone'));
        $previewOnly = (bool) $this->request->getPost('preview_only');

        if ($studentId <= 0) {
            return $this->response->setJSON(['success' => false, 'message' => 'Data siswa tidak valid.']);
        }

        $student = $this->paymentService->getStudentProfile($studentId);
        if (!$student) {
            return $this->response->setJSON(['success' => false, 'message' => 'Siswa tidak ditemukan.']);
        }

        $noWa = !empty($targetPhone) ? $targetPhone : finance_student_wa($student);
        if (empty($noWa)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Nomor WhatsApp siswa/wali belum tersedia. Harap masukkan nomor tujuan.']);
        }

        // Ambil transaksi pembayaran pada tanggal tersebut
        $db = \Config\Database::connect();
        $transaksi = $db->table('fin_pembayaran p')
            ->select('p.*, t.bulan, t.tipe as tagihan_tipe, jb.nama_jenis_bayar')
            ->join('fin_tagihan_siswa t', 't.id = p.tagihan_id')
            ->join('fin_jenis_bayar jb', 'jb.id = t.jenis_bayar_id')
            ->where('t.student_id', $studentId)
            ->where('p.tanggal', $tanggal)
            ->orderBy('p.id', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($transaksi)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Tidak ditemukan transaksi pembayaran pada tanggal ' . date('d-m-Y', strtotime($tanggal))
            ]);
        }

        $rincianLines = [];
        $totalBayar   = 0;
        foreach ($transaksi as $t) {
            $labelBulan = $t['bulan'] ? ' (Bulan ' . finance_month_name((int)$t['bulan']) . ')' : ($t['keterangan'] ? ' (' . $t['keterangan'] . ')' : '');
            $rincianLines[] = '- ' . $t['nama_jenis_bayar'] . $labelBulan . ': ' . format_rupiah($t['jumlah_bayar']);
            $totalBayar += (float) $t['jumlah_bayar'];
        }

        $billing     = $this->paymentService->getStudentBillingData($studentId);
        $summary     = $billing['summary'] ?? ['sisa' => 0];
        $sisaTagihan = $summary['sisa'] ?? 0;

        $schoolName = (string) get_setting('school_name', 'ESPATA School');
        $kontak     = (string) get_setting('finance_info_call_center', get_setting('school_phone', '-'));
        $kasirName  = session('user')['fullname'] ?? 'Kasir Keuangan';

        $message = finance_build_wa_pembayaran_message([
            'nama_sekolah'   => $schoolName,
            'nama'           => $student['name'],
            'nis'            => $student['nis'],
            'kelas'          => $student['nama_kelas'] ?? ($student['class_name'] ?? '-'),
            'tanggal_bayar'  => date('d-m-Y', strtotime($tanggal)),
            'rincian_bayar'  => implode("\n", $rincianLines),
            'total_bayar'    => $totalBayar,
            'sisa_tagihan'   => $sisaTagihan,
            'nama_kasir'     => $kasirName,
            'no_hp_sekolah'  => $kontak,
        ]);

        $directUrl = finance_wa_direct_url($noWa, $message);

        if ($previewOnly) {
            return $this->response->setJSON([
                'success'    => true,
                'no_wa'      => $noWa,
                'pesan'      => $message,
                'direct_url' => $directUrl,
                'csrf_name'  => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        $gateway = \App\Libraries\FinanceWaGateway::instance();
        $sendRes = $gateway->send($noWa, $message);

        if ($sendRes['status']) {
            return $this->response->setJSON([
                'success'    => true,
                'message'    => 'Bukti pembayaran berhasil dikirim ke WhatsApp ' . $student['name'] . " ({$noWa}).",
                'direct_url' => $directUrl,
                'pesan'      => $message,
                'csrf_name'  => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        return $this->response->setJSON([
            'success'    => false,
            'message'    => $sendRes['message'] ?? 'Gagal mengirim pesan via Fonnte.',
            'direct_url' => $directUrl,
            'pesan'      => $message,
            'csrf_name'  => csrf_token(),
            'csrf_hash'  => csrf_hash(),
        ]);
    }
}
