<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\{AttendanceModel, StudentModel, ClassModel, HolidayModel, AcademicYearModel};
use Dompdf\Dompdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class Attendance extends BaseController
{
    protected $attendanceModel;
    protected $studentModel;
    protected $classModel;
    protected $holidayModel;
    protected $yearModel;

    public function __construct()
    {
        $this->attendanceModel = new AttendanceModel();
        $this->studentModel = new StudentModel();
        $this->classModel = new ClassModel();
        $this->holidayModel = new HolidayModel();
        $this->yearModel = new AcademicYearModel();
    }

    public function index()
    {
        log_message('error', '--- ATTENDANCE INDEX START ---');
        $session = session();
        $user = $session->get('user');
        $roleId = $user['role_id'] ?? null;

        // Deteksi mobile — jika HP, langsung arahkan ke mode harian
        $forceDesktop = $this->request->getGet('view') === 'desktop';
        $isMobile = false;
        if (!$forceDesktop) {
            $userAgent = $this->request->getUserAgent();
            $isMobile = $userAgent->isMobile();
        }

        if ($roleId == 1 || $roleId == 2) { // Admin atau Kepala Sekolah
            $classes = $this->classModel->where('is_active', 1)->orderBy('name', 'ASC')->findAll();

            // Mobile + hanya 1 kelas → langsung ke daily
            if ($isMobile && count($classes) === 1) {
                return redirect()->to('/admin/attendance/daily?class_id=' . $classes[0]['id'] . '&date=' . date('Y-m-d'));
            }

            return view('admin/attendance/select_class', [
                'title' => 'Absensi Siswa',
                'classes' => $classes,
                'isAdmin' => true,
                'isMobile' => $isMobile,
            ]);
        }

        if ($roleId == 3) { // Guru
            $teacherId = $user['related_id'] ?? null;
            $db = \Config\Database::connect();

            // Ambil tahun ajaran aktif
            $activeYear = $this->yearModel->getActiveYear() ?: [];
            $activeYearId = $activeYear['id'] ?? 0;

            // Get classes where teacher is Wali Kelas (hanya kelas aktif)
            $waliClasses = $this->classModel
                ->where('teacher_id', $teacherId)
                ->where('is_active', 1)
                ->findAll();

            // Get classes where teacher is Guru Mapel (tahun ajaran aktif & kelas aktif)
            $mapelClasses = $db->table('teaching_assignments ta')
                ->select('c.id, c.name, c.level, c.teacher_id, c.description, c.is_active')
                ->join('classes c', 'c.id = ta.class_id')
                ->where('ta.teacher_id', $teacherId)
                ->where('ta.academic_year_id', $activeYearId)
                ->where('c.is_active', 1)
                ->groupBy('c.id')
                ->orderBy('c.name', 'ASC')
                ->get()
                ->getResultArray();

            // Merge and remove duplicates
            $classesMap = [];
            foreach ($waliClasses as $c)
                $classesMap[$c['id']] = $c;
            foreach ($mapelClasses as $c)
                $classesMap[$c['id']] = $c;

            $classes = array_values($classesMap);

            if (empty($classes)) {
                return redirect()->to('/dashboard')->with('error', 'Anda tidak memiliki akses absensi untuk kelas mana pun.');
            }

            // Mobile + hanya 1 kelas → langsung ke daily
            if ($isMobile && count($classes) === 1) {
                return redirect()->to('/admin/attendance/daily?class_id=' . $classes[0]['id'] . '&date=' . date('Y-m-d'));
            }

            return view('admin/attendance/select_class', [
                'title' => 'Absensi Siswa',
                'classes' => $classes,
                'isAdmin' => false,
                'isMobile' => $isMobile,
            ]);
        }

        return redirect()->to('/dashboard')->with('error', 'Akses ditolak.');
    }


    /**
     * Bulanan (grid)
     */
    public function view()
    {
        $classId = $this->request->getGet('class_id');
        $jenis = $this->request->getGet('jenis_laporan') ?? 'bulan';
        $month = $this->request->getGet('month') ?? date('Y-m');
        $week = $this->request->getGet('week');
        $today = date('Y-m-d');

        if (!$classId) {
            return redirect()->to('/admin/attendance')->with('error', 'Pilih kelas terlebih dahulu.');
        }

        if (!$this->canAccessAttendance($classId)) {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak ke kelas ini.');
        }

        // Data kelas dan siswa
        $class = $this->classModel->find($classId);
        $students = $this->getStudentsByClass((int)$classId);

        // Tahun ajaran aktif
        $activeYear = $this->yearModel->getActiveYear() ?: [];
        $yearStart = date('Y-m-d', strtotime($activeYear['start_date']));
        $yearEnd = date('Y-m-d', strtotime($activeYear['end_date']));

        // =========================
        // Tentukan rentang tanggal
        // =========================
        if ($jenis === 'bulan') {
            $monthStart = date('Y-m-01', strtotime($month));
            $monthEnd   = date('Y-m-t',  strtotime($month));

            // Bulan yang sama sekali di luar tahun ajaran → tolak
            // (monthEnd < yearStart) atau (monthStart > yearEnd)
            if ($monthEnd < $yearStart || $monthStart > $yearEnd) {
                return redirect()->to("/admin/attendance?class_id={$classId}")
                    ->with('error', 'Bulan yang dipilih di luar tahun ajaran aktif ('
                        . date('d M Y', strtotime($yearStart)) . ' - '
                        . date('d M Y', strtotime($yearEnd)) . ').');
            }

            $start = strtotime($monthStart);
            $end   = strtotime($monthEnd);

        } elseif ($jenis === 'minggu') {
            if (!$week) {
                $week = date('o-\WW');
            }

            [$yearWeek, $weekNumber] = explode('-W', $week);
            $dto = new \DateTime();
            $dto->setISODate((int) $yearWeek, (int) $weekNumber);
            $weekStart = $dto->format('Y-m-d');
            $dto->modify('+6 days');
            $weekEnd = $dto->format('Y-m-d');

            if ($weekEnd < $yearStart || $weekStart > $yearEnd) {
                return redirect()->to("/admin/attendance?class_id={$classId}")
                    ->with('error', 'Minggu yang dipilih di luar tahun ajaran aktif ('
                        . date('d M Y', strtotime($yearStart)) . ' - '
                        . date('d M Y', strtotime($yearEnd)) . ').');
            }

            $start = strtotime($weekStart);
            $end = strtotime($weekEnd);

        } elseif ($jenis === 'semester1') {
            $start = strtotime(date('Y', strtotime($yearStart)) . '-07-01');
            $end = strtotime(date('Y', strtotime($yearStart)) . '-12-31');
        } elseif ($jenis === 'semester2') {
            $start = strtotime((date('Y', strtotime($yearStart)) + 1) . '-01-01');
            $end = strtotime((date('Y', strtotime($yearStart)) + 1) . '-06-30');
        } else { // tahunan
            $start = strtotime($yearStart);
            $end = strtotime($yearEnd);
        }

        // =========================
        // Buat daftar tanggal
        // =========================
        $dates = [];
        for ($d = $start; $d <= $end; $d = strtotime('+1 day', $d)) {
            $dates[] = date('Y-m-d', $d);
        }

        // Ambil absensi dari DB (H tidak disimpan, hanya S/I/A)
        // Gunakan student_id agar siswa yang pindah kelas tetap terbaca data absensi sebelumnya
        $studentIds = array_column($students, 'id');
        $attendances = [];
        if (!empty($studentIds)) {
            $attendances = $this->attendanceModel
                ->whereIn('student_id', $studentIds)
                ->where('date >=', date('Y-m-d', $start))
                ->where('date <=', date('Y-m-d', $end))
                ->findAll();
        }

        $attMap = [];
        foreach ($attendances as $a) {
            $attMap[$a['student_id']][$a['date']] = $a['status'];
        }

        // Ambil hari libur custom
        $holidays = [];
        $customHolidays = $this->holidayModel
            ->where('date >=', date('Y-m-d', $start))
            ->where('date <=', date('Y-m-d', $end))
            ->findAll();
        foreach ($customHolidays as $h) {
            $holidays[$h['date']] = $h['description'];
        }

        // Tandai tanggal di luar periode tahun ajaran sebagai "libur periode"
        // Berlaku untuk bulan awal (sebelum start_date) dan bulan akhir (setelah end_date)
        foreach ($dates as $d) {
            if ($d < $yearStart || $d > $yearEnd) {
                $holidays[$d] = 'Di luar periode tahun ajaran';
            }
        }

        // Ambil pengaturan hari pembelajaran (5 atau 6 hari)
        $schoolDays = $activeYear['school_days'] ?? 5;

        // =========================
        // Hitung rekap kelas
        // =========================
        $totalH = $totalI = $totalS = $totalA = 0;
        foreach ($students as $s) {
            foreach ($dates as $d) {
                // Gunakan helper is_weekend untuk cek weekend berdasarkan school_days
                $isWeekend = is_weekend($d, $schoolDays);
                $isHoliday = $isWeekend || isset($holidays[$d]);

                if ($isHoliday || $d > $today)
                    continue;

                $val = $attMap[$s['id']][$d] ?? null;
                if ($val === 'I')
                    $totalI++;
                elseif ($val === 'S')
                    $totalS++;
                elseif ($val === 'A')
                    $totalA++;
                else
                    $totalH++; // default hadir
            }
        }
        $totalAll = $totalH + $totalI + $totalS + $totalA;
        $percentClass = $totalAll ? round(($totalH / $totalAll) * 100, 1) : 0;

        // =========================
        // Hitung rekap per siswa
        // =========================
        $rekapSiswa = [];
        foreach ($students as $s) {
            $countH = $countI = $countS = $countA = 0;
            foreach ($dates as $d) {
                // Gunakan helper is_weekend untuk cek weekend berdasarkan school_days
                $isWeekend = is_weekend($d, $schoolDays);
                $isHoliday = $isWeekend || isset($holidays[$d]);

                if ($isHoliday || $d > $today)
                    continue;

                $val = $attMap[$s['id']][$d] ?? null;
                if ($val === 'I')
                    $countI++;
                elseif ($val === 'S')
                    $countS++;
                elseif ($val === 'A')
                    $countA++;
                else
                    $countH++; // default hadir
            }
            $totalHari = $countH + $countI + $countS + $countA;
            $percent = $totalHari ? round(($countH / $totalHari) * 100, 1) : 0;

            $rekapSiswa[$s['id']] = [
                'student' => $s,
                'H' => $countH,
                'I' => $countI,
                'S' => $countS,
                'A' => $countA,
                'percent' => $percent
            ];
        }

        // =========================
        // Hitung Statistik Siswa (L/P)
        // =========================
        $stats = ['total' => count($students), 'L' => 0, 'P' => 0];
        foreach ($students as $s) {
            if ($s['gender'] == 'L')
                $stats['L']++;
            elseif ($s['gender'] == 'P')
                $stats['P']++;
        }

        // =========================
        // Tentukan view & Mode Guru Mapel
        // =========================
        $session = session();
        $user = $session->get('user') ?? [];
        $roleId = (int)($user['role_id'] ?? 0);
        $teacherId = (int)($user['related_id'] ?? 0);

        // Hanya aktif untuk guru yang BUKAN wali kelas dari kelas ini
        $isWali = (!empty($class['teacher_id']) && (int)$class['teacher_id'] === $teacherId);
        $isMapelView = ($roleId === 3 && !$isWali);

        $scheduleInfo = null;
        if ($isMapelView && $teacherId > 0) {
            $scheduleInfo = $this->getGuruMapelScheduleInfo((int)$classId, $teacherId, (int)($activeYear['id'] ?? 0), $dates);
        }

        if ($jenis === 'bulan') {
            return view('admin/attendance/month_grid', [
                'title' => 'Absensi Bulanan',
                'class' => $class,
                'students' => $students,
                'dates' => $dates,
                'attMap' => $attMap,
                'holidays' => $holidays,
                'month' => $month,
                'rekap' => [
                    'H' => $totalH,
                    'I' => $totalI,
                    'S' => $totalS,
                    'A' => $totalA,
                    'percent' => $percentClass
                ],
                'activeYear' => $activeYear,
                'studentStats' => $stats,
                'schoolDays' => $schoolDays,
                'isMapelView'   => $isMapelView,
                'scheduleInfo'  => $scheduleInfo,
                'teachingDates' => $scheduleInfo['teachingDates'] ?? [],
            ]);
        } elseif ($jenis === 'minggu') {
            return view('admin/attendance/week_grid', [
                'title' => 'Absensi Mingguan',
                'class' => $class,
                'students' => $students,
                'dates' => $dates,
                'attMap' => $attMap,
                'holidays' => $holidays,
                'week' => $week,
                'rekap' => [
                    'H' => $totalH,
                    'I' => $totalI,
                    'S' => $totalS,
                    'A' => $totalA,
                    'percent' => $percentClass
                ],
                'activeYear' => $activeYear,
                'schoolDays' => $schoolDays,
            ]);
        } else {
            return view('admin/attendance/rekap_view', [
                'title' => 'Rekapitulasi Absensi',
                'class' => $class,
                'students' => $students,
                'dates' => $dates,
                'attMap' => $attMap,
                'holidays' => $holidays,
                'jenis' => $jenis,
                'periode' => $jenis,
                'activeYear' => $activeYear,
                'rekap' => [
                    'H' => $totalH,
                    'I' => $totalI,
                    'S' => $totalS,
                    'A' => $totalA,
                    'percent' => $percentClass
                ],
                'rekapSiswa' => $rekapSiswa
            ]);
        }
    }



    /**
     * Mode harian (mobile-friendly) — tampilkan absensi 1 hari dalam format card/list.
     * Default menampilkan hari ini, tapi bisa pilih tanggal lain.
     */
    public function daily()
    {
        $classId = $this->request->getGet('class_id');
        $date = $this->request->getGet('date') ?? date('Y-m-d');

        if (!$classId) {
            return redirect()->to('/admin/attendance')->with('error', 'Pilih kelas terlebih dahulu.');
        }

        if (!$this->canAccessAttendance($classId)) {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak.');
        }

        $class = $this->classModel->find($classId);
        if (!$class) {
            return redirect()->to('/admin/attendance')->with('error', 'Kelas tidak ditemukan.');
        }

        $activeYear = $this->yearModel->getActiveYear() ?: [];
        $schoolDays = $activeYear['school_days'] ?? 5;
        $students = $this->getStudentsByClass((int) $classId, $activeYear);

        // Cek apakah tanggal ini hari libur
        $isWeekend = is_weekend($date, $schoolDays);
        $holiday = $this->holidayModel->where('date', $date)->first();
        $isHoliday = $isWeekend || !empty($holiday);
        $holidayDesc = '';
        if ($isWeekend) {
            $holidayDesc = (date('N', strtotime($date)) == 6) ? 'Sabtu' : 'Minggu';
        } elseif ($holiday) {
            $holidayDesc = $holiday['description'] ?? 'Hari Libur';
        }

        // Cek apakah tanggal di luar tahun ajaran
        $yearStart = date('Y-m-d', strtotime($activeYear['start_date']));
        $yearEnd = date('Y-m-d', strtotime($activeYear['end_date']));
        if ($date < $yearStart || $date > $yearEnd) {
            $isHoliday = true;
            $holidayDesc = 'Di luar periode tahun ajaran';
        }

        // Ambil data absensi untuk tanggal ini berdasarkan siswa di kelas
        $studentIds = array_column($students, 'id');
        $attendances = [];
        if (!empty($studentIds)) {
            $attendances = $this->attendanceModel
                ->whereIn('student_id', $studentIds)
                ->where('date', $date)
                ->findAll();
        }

        $attMap = [];
        foreach ($attendances as $a) {
            $attMap[$a['student_id']] = $a['status'];
        }

        $today = date('Y-m-d');
        $isFuture = $date > $today;
        $isReadonly = (session()->get('user')['role_id'] ?? 0) == 2; // Kepsek read-only

        return view('admin/attendance/daily', [
            'title'       => 'Absensi Harian',
            'class'       => $class,
            'students'    => $students,
            'date'        => $date,
            'today'       => $today,
            'attMap'      => $attMap,
            'isHoliday'   => $isHoliday,
            'holidayDesc' => $holidayDesc,
            'isFuture'    => $isFuture,
            'isReadonly'  => $isReadonly,
            'schoolDays'  => $schoolDays,
        ]);
    }


    /**
     * Simpan absensi per tanggal (hemat storage):
     * - jika status = 'H' -> hapus record (anggap default hadir)
     * - jika status != 'H' -> insert / update
     */
    public function save()
    {
        $classId = $this->request->getPost('class_id');
        $date = $this->request->getPost('date');
        $status = $this->request->getPost('status'); // [student_id => status]

        if (!$classId || !$date || $status === null) {
            return redirect()->back()->with('error', 'Data tidak lengkap.');
        }

        if (!$this->canAccessAttendance($classId)) {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak.');
        }

        foreach ($status as $studentId => $st) {
            // jika H -> hapus record (karena default hadir)
            // Hapus berdasarkan student_id dan date agar record dari kelas lama/baru sama-sama bersih
            if ($st === 'H') {
                $this->attendanceModel
                    ->where('student_id', $studentId)
                    ->where('date', $date)
                    ->delete();
                continue;
            }

            // Cari data eksisting berdasarkan student_id dan date (sesuai UNIQUE KEY uniq_att)
            $existing = $this->attendanceModel
                ->where('student_id', $studentId)
                ->where('date', $date)
                ->first();

            if ($existing) {
                // Update status dan pastikan class_id diperbarui ke kelas siswa saat ini
                $this->attendanceModel->update($existing['id'], [
                    'class_id' => $classId,
                    'status'   => $st,
                ]);
            } else {
                try {
                    $this->attendanceModel->insert([
                        'class_id'   => $classId,
                        'student_id' => $studentId,
                        'date'       => $date,
                        'status'     => $st,
                    ]);
                } catch (\Exception $e) {
                    // Fallback jika terjadi race condition (double click) sehingga record sudah ada
                    $this->attendanceModel
                        ->where('student_id', $studentId)
                        ->where('date', $date)
                        ->set(['class_id' => $classId, 'status' => $st])
                        ->update();
                }
            }
        }

        return redirect()->back()->with('success', 'Absensi berhasil disimpan.');
    }


    /**
     * Tampilkan absensi mingguan
     */
    public function week()
    {
        $classId = $this->request->getGet('class_id');
        if (!$this->canAccessAttendance($classId)) {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak.');
        }
        $weekStr = $this->request->getGet('week') ?? date('Y-\WW');

        if (!preg_match('/^(\d{4})-W(\d{2})$/', $weekStr, $m)) {
            $weekStr = date('Y-\WW');
            preg_match('/^(\d{4})-W(\d{2})$/', $weekStr, $m);
        }
        $year = (int) $m[1];
        $week = (int) $m[2];

        $dto = new \DateTime();
        $dto->setISODate($year, $week);
        $weekDates = [];
        for ($i = 0; $i < 7; $i++) {
            $weekDates[] = $dto->format('Y-m-d');
            $dto->modify('+1 day');
        }

        $start = $weekDates[0];
        $end   = $weekDates[6];

        $class = $this->classModel->find($classId);

        // Ambil activeYear DULU sebelum dipakai di query siswa
        $activeYear = $this->yearModel->getActiveYear() ?: [];
        $schoolDays = $activeYear['school_days'] ?? 5;

        $students = $this->getStudentsByClass((int) $classId, $activeYear);

        $studentIds = array_column($students, 'id');
        $attendances = [];
        if (!empty($studentIds)) {
            $attendances = $this->attendanceModel
                ->whereIn('student_id', $studentIds)
                ->where('date >=', $start)
                ->where('date <=', $end)
                ->findAll();
        }

        $attMap = [];
        foreach ($attendances as $a) {
            $attMap[$a['student_id']][$a['date']] = $a['status'];
        }

        $holidays = [];
        $holidayRows = $this->holidayModel
            ->where('date >=', $start)
            ->where('date <=', $end)
            ->findAll();
        foreach ($holidayRows as $h) {
            $holidays[$h['date']] = $h['description'] ?? 'Libur';
        }

        // Ambil pengaturan hari pembelajaran (5 atau 6 hari) — sudah diambil di atas

        // Tandai tanggal di luar periode tahun ajaran sebagai "libur periode"
        $yearStart = date('Y-m-d', strtotime($activeYear['start_date']));
        $yearEnd   = date('Y-m-d', strtotime($activeYear['end_date']));
        foreach ($weekDates as $d) {
            if ($d < $yearStart || $d > $yearEnd) {
                $holidays[$d] = 'Di luar periode tahun ajaran';
            }
        }

        return view('admin/attendance/week_grid', [
            'title' => 'Absensi Mingguan',
            'class' => $class,
            'students' => $students,
            'weekDates' => $weekDates,
            'attMap' => $attMap,
            'holidays' => $holidays,
            'week' => $weekStr,
            'schoolDays' => $schoolDays,
        ]);
    }


    /**
     * Cetak PDF (menggunakan view admin/attendance/pdf_grid yang sudah menampilkan '-' jika tidak ada data)
     */
    public function pdf()
    {
        $classId = $this->request->getGet('class_id');
        $month = $this->request->getGet('month') ?? date('Y-m');

        if (!$classId) {
            return redirect()->back()->with('error', 'Pilih kelas terlebih dahulu.');
        }

        if (!$this->canAccessAttendance($classId)) {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak.');
        }

        $class = $this->classModel->find($classId);
        if (!$class) {
            return redirect()->back()->with('error', 'Kelas tidak ditemukan.');
        }

        // Ambil activeYear DULU sebelum dipakai query siswa
        $activeYear = $this->yearModel->getActiveYear() ?: [];

        // siswa via join student_records (jangan pakai where('class_id', ...) di students)
        $students = $this->getStudentsByClass((int) $classId, $activeYear);

        // daftar tanggal bulan
        $start = $month . '-01';
        $end = date('Y-m-t', strtotime($start));
        $dates = [];
        for ($d = strtotime($start); $d <= strtotime($end); $d = strtotime('+1 day', $d)) {
            $dates[] = date('Y-m-d', $d);
        }

        // ambil absensi (hanya yang tersimpan: biasanya I/S/A) berdasarkan siswa
        $studentIds = array_column($students, 'id');
        $attendances = [];
        if (!empty($studentIds)) {
            $attendances = $this->attendanceModel
                ->whereIn('student_id', $studentIds)
                ->where('date >=', $start)
                ->where('date <=', $end)
                ->findAll();
        }

        $attMap = [];
        foreach ($attendances as $a) {
            $attMap[$a['student_id']][$a['date']] = $a['status'];
        }

        // libur
        $holidayRows = $this->holidayModel
            ->where('date >=', $start)
            ->where('date <=', $end)
            ->findAll();
        $holidays = [];
        foreach ($holidayRows as $h) {
            $holidays[$h['date']] = $h['description'] ?? '';
        }

        // Ambil pengaturan hari pembelajaran ($activeYear sudah diambil di atas)
        $schoolDays = $activeYear['school_days'] ?? 5;

        // Tandai tanggal di luar periode tahun ajaran sebagai "libur periode"
        $yearStart = date('Y-m-d', strtotime($activeYear['start_date']));
        $yearEnd   = date('Y-m-d', strtotime($activeYear['end_date']));
        foreach ($dates as $d) {
            if ($d < $yearStart || $d > $yearEnd) {
                $holidays[$d] = 'Di luar periode tahun ajaran';
            }
        }

        // Ambil profil sekolah untuk kepala sekolah & titimangsa
        $schoolModel = new \App\Models\SchoolModel();
        $school = $schoolModel->getProfile() ?? [];

        // Format bulan dan titimangsa tanggal Indonesia
        $bulanIndo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $titimangsaCity = !empty($school['city_regency']) ? $school['city_regency'] : (!empty($school['city']) ? $school['city'] : 'Jakarta');

        $printDate = $end;
        $pTime = strtotime($printDate);
        $mNum = (int) date('n', $pTime);
        $titimangsaDate = date('j', $pTime) . ' ' . ($bulanIndo[$mNum] ?? date('F', $pTime)) . ' ' . date('Y', $pTime);

        $monthNum = (int) date('n', strtotime($start));
        $monthNameIndo = ($bulanIndo[$monthNum] ?? date('F', strtotime($start))) . ' ' . date('Y', strtotime($start));

        $principalSigBase64 = !empty($school['principal_signature']) ? $this->imageToBase64($school['principal_signature']) : '';

        // Tentukan penandatangan kanan (otomatis mendeteksi jika yang membuka adalah Guru Mapel)
        $requestedTeacherId = $this->request->getGet('teacher_id') ? (int)$this->request->getGet('teacher_id') : null;
        $signerData = $this->determineAttendanceSigner($class, $activeYear, $requestedTeacherId);

        $targetTeacherId = (int)($signerData['targetTeacherId'] ?? 0);
        $isWali = (!empty($class['teacher_id']) && (int)$class['teacher_id'] === $targetTeacherId);
        $isMapelView = ($targetTeacherId > 0 && !$isWali);

        $scheduleInfo = null;
        if ($isMapelView && $targetTeacherId > 0) {
            $scheduleInfo = $this->getGuruMapelScheduleInfo((int)$classId, $targetTeacherId, (int)($activeYear['id'] ?? 0), $dates);
        }

        $data = [
            'class'              => $class,
            'month'              => $month,
            'monthNameIndo'      => $monthNameIndo,
            'students'           => $students,
            'dates'              => $dates,
            'attMap'             => $attMap,
            'holidays'           => $holidays,
            'schoolDays'         => $schoolDays,
            'school'             => $school,
            'waliKelas'          => $signerData['signerTeacher'],
            'signerTeacher'      => $signerData['signerTeacher'],
            'signerTitle'        => $signerData['signerTitle'],
            'mapelName'          => $signerData['mapelName'],
            'activeYear'         => $activeYear,
            'titimangsaCity'     => $titimangsaCity,
            'titimangsaDate'     => $titimangsaDate,
            'principalSigBase64' => $principalSigBase64,
            'waliSigBase64'      => $signerData['signerSigBase64'],
            'signerSigBase64'    => $signerData['signerSigBase64'],
            'isMapelView'        => $isMapelView,
            'scheduleInfo'       => $scheduleInfo,
            'teachingDates'      => $scheduleInfo['teachingDates'] ?? [],
        ];

        $html = view('admin/attendance/pdf_grid', $data);

        // bersihkan output buffer agar PDF tidak corrupt
        if (ob_get_length()) {
            @ob_end_clean();
        }

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        // orientasi landscape agar tabel bulanan muat A4
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = 'Absensi_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $class['name']) . "_{$month}.pdf";
        $dompdf->stream($filename, ['Attachment' => false]);
        exit;
    }

    /**
     * Export Excel (bulanan)
     */
    public function excel()
    {
        $classId = $this->request->getGet('class_id');
        $month = $this->request->getGet('month') ?? date('Y-m');

        if (!$classId) {
            return redirect()->back()->with('error', 'Pilih kelas terlebih dahulu.');
        }

        if (!$this->canAccessAttendance($classId)) {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak.');
        }

        $class = $this->classModel->find($classId);
        if (!$class) {
            return redirect()->back()->with('error', 'Kelas tidak ditemukan.');
        }

        // Ambil activeYear DULU sebelum dipakai query siswa
        $activeYear = $this->yearModel->getActiveYear() ?: [];

        $students = $this->getStudentsByClass((int) $classId, $activeYear);

        $start = $month . '-01';
        $end = date('Y-m-t', strtotime($start));
        $dates = [];
        for ($d = strtotime($start); $d <= strtotime($end); $d = strtotime('+1 day', $d)) {
            $dates[] = date('Y-m-d', $d);
        }

        $studentIds = array_column($students, 'id');
        $attendances = [];
        if (!empty($studentIds)) {
            $attendances = $this->attendanceModel
                ->whereIn('student_id', $studentIds)
                ->where('date >=', $start)
                ->where('date <=', $end)
                ->findAll();
        }

        $attMap = [];
        foreach ($attendances as $a) {
            $attMap[$a['student_id']][$a['date']] = $a['status'];
        }

        // holidays
        $holidayRows = $this->holidayModel
            ->where('date >=', $start)
            ->where('date <=', $end)
            ->findAll();
        $holidaySet = [];
        foreach ($holidayRows as $h)
            $holidaySet[$h['date']] = true;

        // Ambil pengaturan hari pembelajaran ($activeYear sudah diambil di atas)
        $schoolDays = $activeYear['school_days'] ?? 5;

        // Tandai tanggal di luar periode tahun ajaran sebagai "libur periode"
        $yearStart = date('Y-m-d', strtotime($activeYear['start_date']));
        $yearEnd   = date('Y-m-d', strtotime($activeYear['end_date']));
        foreach ($dates as $d) {
            if ($d < $yearStart || $d > $yearEnd) {
                $holidaySet[$d] = true;
            }
        }

        // buat excel
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // header
        $sheet->setCellValue('A1', 'No');
        $sheet->setCellValue('B1', 'NIS');
        $sheet->setCellValue('C1', 'Nama');
        $sheet->setCellValue('D1', 'JK');

        $firstDataCol = 5; // E
        foreach ($dates as $i => $d) {
            $colIndex = $firstDataCol + $i;
            $colLetter = Coordinate::stringFromColumnIndex($colIndex);
            $sheet->setCellValue($colLetter . '1', date('d', strtotime($d)));
        }

        // rekap cols
        $lastDateColIndex = $firstDataCol + count($dates) - 1;
        $rekapCols = ['H', 'I', 'S', 'A', '%'];
        foreach ($rekapCols as $j => $label) {
            $colLetter = Coordinate::stringFromColumnIndex($lastDateColIndex + 1 + $j);
            $sheet->setCellValue($colLetter . '1', $label);
        }

        $row = 2;
        foreach ($students as $index => $s) {
            $sheet->setCellValue('A' . $row, $index + 1);
            $sheet->setCellValue('B' . $row, $s['nis'] ?? '-');
            $sheet->setCellValue('C' . $row, $s['name']);
            $sheet->setCellValue('D' . $row, $s['gender']);

            $H = $I = $S = $A = 0;

            foreach ($dates as $i => $d) {
                $colIndex = $firstDataCol + $i;
                $colLetter = Coordinate::stringFromColumnIndex($colIndex);
                // Gunakan helper is_weekend untuk cek weekend berdasarkan school_days
                $isWeekend = is_weekend($d, $schoolDays);
                $isHoliday = $isWeekend || !empty($holidaySet[$d]);
                $val = $attMap[$s['id']][$d] ?? null;

                if ($isHoliday) {
                    $display = '-';
                } elseif ($d <= date('Y-m-d')) {
                    $display = $val ?? 'H';
                } else {
                    $display = '-';
                }

                $sheet->setCellValue($colLetter . $row, $display);

                if ($display === 'H')
                    $H++;
                elseif ($display === 'I')
                    $I++;
                elseif ($display === 'S')
                    $S++;
                elseif ($display === 'A')
                    $A++;
            }

            $workDays = 0;
            foreach ($dates as $d) {
                // Gunakan helper is_weekend untuk cek weekend berdasarkan school_days
                $isWeekend = is_weekend($d, $schoolDays);
                $isHoliday = $isWeekend || !empty($holidaySet[$d]);
                if ($d <= date('Y-m-d') && !$isHoliday)
                    $workDays++;
            }

            $percent = $workDays ? round(($H / $workDays) * 100, 1) : 0;

            $sheet->setCellValue(Coordinate::stringFromColumnIndex($lastDateColIndex + 1) . $row, $H);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($lastDateColIndex + 2) . $row, $I);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($lastDateColIndex + 3) . $row, $S);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($lastDateColIndex + 4) . $row, $A);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($lastDateColIndex + 5) . $row, $percent . '%');

            $row++;
        }

        // kirim file
        $filename = 'Absensi_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $class['name']) . "_{$month}.xlsx";
        if (ob_get_length())
            @ob_end_clean();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header("Content-Disposition: attachment; filename=\"{$filename}\"");
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    public function rekap()
    {
        $session = session();
        $user = $session->get('user');
        $role = $user['role_id'] ?? null;

        $classId = $this->request->getGet('class_id');
        $periode = $this->request->getGet('periode');
        $activeYear = $this->yearModel->getActiveYear() ?: [];

        // =================================
        // VALIDASI WAJIB (sebelum cek akses)
        // =================================
        if (!$classId || !$periode) {
            return redirect()->to('/admin/attendance')->with('error', 'Pilih kelas dan periode rekap.');
        }

        if (!$this->canAccessAttendance($classId)) {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak.');
        }

        // Dapatkan detail kelas
        $class = $this->classModel->find($classId);
        if (!$class) {
            return redirect()->to('/admin/attendance')->with('error', 'Kelas tidak ditemukan.');
        }

        // =================================
        // AMBIL SISWA DI KELAS
        // =================================
        $students = $this->studentModel
            ->select('students.*')
            ->join('student_records sr', 'sr.student_id = students.id')
            ->where('sr.class_id', $classId)
            ->where('sr.academic_year_id', $activeYear['id'] ?? 0)
            ->where('sr.status', 'aktif')
            ->findAll();

        // =================================
        // TENTUKAN RANGE TANGGAL
        // =================================
        [$startDate, $endDate] = $this->getRekapDateRange($activeYear, $periode);
        $today = date('Y-m-d');

        $period = new \DatePeriod(
            new \DateTime($startDate),
            new \DateInterval('P1D'),
            (new \DateTime($endDate))->modify('+1 day')
        );

        // daftar tanggal
        $dates = [];
        foreach ($period as $d) {
            $dates[] = $d->format('Y-m-d');
        }

        // ambil data absensi dalam range
        $attendances = $this->attendanceModel
            ->where('class_id', $classId)
            ->where('date >=', $startDate)
            ->where('date <=', $endDate)
            ->findAll();

        $attMap = [];
        foreach ($attendances as $a) {
            $attMap[$a['student_id']][$a['date']] = $a['status'];
        }

        // ambil hari libur
        $holidayList = $this->holidayModel
            ->where('date >=', $startDate)
            ->where('date <=', $endDate)
            ->findAll();

        $holidays = [];
        foreach ($holidayList as $h) {
            $holidays[$h['date']] = true;
        }

        // Ambil pengaturan hari pembelajaran
        $schoolDays = $activeYear['school_days'] ?? 5;

        // =================================
        // HITUNG REKAP
        // =================================
        $rekapSiswa = [];

        foreach ($students as $s) {
            $H = $I = $S = $A = 0;

            foreach ($dates as $d) {
                // Gunakan helper is_weekend untuk cek weekend berdasarkan school_days
                $isWeekend = is_weekend($d, $schoolDays);

                // skip weekend, hari libur, atau tanggal yang belum terjadi
                if ($isWeekend || isset($holidays[$d]) || $d > $today)
                    continue;

                // default kehadiran = 'H'
                $status = $attMap[$s['id']][$d] ?? 'H';

                if ($status === 'H')
                    $H++;
                elseif ($status === 'I')
                    $I++;
                elseif ($status === 'S')
                    $S++;
                elseif ($status === 'A')
                    $A++;
            }

            $total = $H + $I + $S + $A;
            $percent = $total > 0 ? round(($H / $total) * 100, 1) : 0;

            $rekapSiswa[] = [
                'student' => $s,
                'H' => $H,
                'I' => $I,
                'S' => $S,
                'A' => $A,
                'percent' => $percent
            ];
        }

        // =================================
        // TAMPILKAN VIEW
        // =================================
        return view('admin/attendance/rekap_view', [
            'title' => 'Rekap Absensi',
            'class' => $class,
            'rekapSiswa' => $rekapSiswa,
            'periode' => $periode,
            'activeYear' => $activeYear
        ]);
    }

    public function rekapPdf()
    {
        $session = session();
        $user = $session->get('user') ?? [];
        $role = $user['role_id'] ?? null;
        $periode = $this->request->getGet('periode');
        $classId = $this->request->getGet('class_id');

        // =========================
        // 4. Validasi parameter
        // =========================
        if (!$classId || !$periode) {
            return redirect()->back()->with('error', 'Parameter tidak lengkap.');
        }

        if (!$this->canAccessAttendance($classId)) {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak.');
        }

        // =========================
        // 5. Ambil data kelas dan rekap
        // =========================
        $class = $this->classModel->find($classId);
        $rekap = $this->generateRekap((int) $classId, $periode);

        $schoolModel = new \App\Models\SchoolModel();
        $school = $schoolModel->getProfile() ?? [];
        $requestedTeacherId = $this->request->getGet('teacher_id') ? (int)$this->request->getGet('teacher_id') : null;
        $signerData = $this->determineAttendanceSigner($class, $rekap['activeYear'] ?? [], $requestedTeacherId);

        $principalSigBase64 = $this->imageToBase64($school['principal_signature'] ?? '');

        // Format tanggal titimangsa Indonesia (menyesuaikan tanggal terakhir periode / bulan yang dipilih)
        $bulanIndo = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
        [$startDate, $endDate] = $this->getPeriodeRange($rekap['activeYear'], $periode);
        $pTime = !empty($endDate) ? strtotime($endDate) : time();
        $mNum = (int) date('n', $pTime);
        $titimangsaDate = date('j', $pTime) . ' ' . ($bulanIndo[$mNum] ?? date('F', $pTime)) . ' ' . date('Y', $pTime);

        $html = view('admin/attendance/rekap_pdf_template', [
            'class'              => $class,
            'activeYear'         => $rekap['activeYear'],
            'periode'            => $periode,
            'rekapSiswa'         => $rekap['rekapSiswa'],
            'school'             => $school,
            'waliKelas'          => $signerData['signerTeacher'],
            'signerTeacher'      => $signerData['signerTeacher'],
            'signerTitle'        => $signerData['signerTitle'],
            'mapelName'          => $signerData['mapelName'],
            'principalSigBase64' => $principalSigBase64,
            'waliSigBase64'      => $signerData['signerSigBase64'],
            'signerSigBase64'    => $signerData['signerSigBase64'],
            'titimangsaDate'     => $titimangsaDate,
        ]);

        // =========================
        // 6. Generate PDF
        // =========================
        if (ob_get_length())
            @ob_end_clean();

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream("Rekap_{$class['name']}_{$periode}.pdf", ['Attachment' => true]);
        exit;
    }

    public function rekapExcel()
    {
        $session = session();
        $user = $session->get('user') ?? [];
        $role = $user['role_id'] ?? null;
        $periode = $this->request->getGet('periode');
        $classId = $this->request->getGet('class_id');

        // =========================
        // 4. Validasi
        // =========================
        if (!$classId || !$periode) {
            return redirect()->back()->with('error', 'Parameter tidak lengkap.');
        }

        if (!$this->canAccessAttendance($classId)) {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak.');
        }

        // =========================
        // 5. Ambil data rekap
        // =========================
        $class = $this->classModel->find($classId);
        $rekap = $this->generateRekap((int) $classId, $periode);
        $rekapSiswa = $rekap['rekapSiswa'];

        // =========================
        // 6. Generate Excel
        // =========================
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->fromArray(['No', 'NIS', 'Nama', 'JK', 'H', 'I', 'S', 'A', '%'], null, 'A1');

        $row = 2;
        foreach ($rekapSiswa as $i => $r) {
            $s = $r['student'];
            $sheet->fromArray([
                $i + 1,
                $s['nis'] ?? '-',
                $s['name'] ?? '-',
                $s['gender'] ?? '-',
                $r['H'],
                $r['I'],
                $r['S'],
                $r['A'],
                $r['percent'] . '%'
            ], null, "A{$row}");
            $row++;
        }

        $filename = "Rekap_{$class['name']}_{$periode}.xlsx";

        if (ob_get_length())
            @ob_end_clean();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header("Content-Disposition: attachment; filename=\"{$filename}\"");
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }


    /**
     * Helper periode (dipakai rekap)
     */
    private function getPeriodeRange(array $activeYear, string $periode): array
    {
        $yearStart = date('Y-m-d', strtotime($activeYear['start_date'] ?? date('Y-07-01')));
        $yearEnd = date('Y-m-d', strtotime($activeYear['end_date'] ?? date('Y-06-30')));

        $startYear = date('Y', strtotime($yearStart));
        $endYear = date('Y', strtotime($yearEnd));

        // Jika periode adalah format bulan YYYY-MM
        if (preg_match('/^\d{4}-\d{2}$/', $periode)) {
            $start = $periode . '-01';
            $end = date('Y-m-t', strtotime($start));
            return [$start, $end];
        }

        switch ($periode) {

            case 'semester1':
                // HARUS identik dengan fungsi view()
                $start = "{$startYear}-07-01";
                $end = "{$startYear}-12-31";
                break;

            case 'semester2':
                // identik dengan fungsi view()
                $start = ($startYear + 1) . "-01-01";
                $end = ($startYear + 1) . "-06-30";
                break;

            case 'tahunan':
            case 'satu_tahun':
            case 'tahun':
                $start = $yearStart;
                $end = $yearEnd;
                break;

            default:
                // fallback aman
                $start = $yearStart;
                $end = $yearEnd;
        }

        return [$start, $end];
    }



    private function generateRekap(int $classId, string $periode): array
    {
        $today = date('Y-m-d');
        $activeYear = $this->yearModel->getActiveYear() ?: [];

        // ================================
        // Ambil rentang periode mentah
        // ================================
        [$startDate, $endDate] = $this->getPeriodeRange($activeYear, $periode);

        // ================================
        // Samakan dengan fungsi view()
        // ================================
        // Clamp ke tahun ajaran aktif jika bukan periode bulanan
        if (!preg_match('/^\d{4}-\d{2}$/', $periode)) {
            if (!empty($activeYear['start_date']) && $startDate < $activeYear['start_date']) {
                $startDate = $activeYear['start_date'];
            }
            if (!empty($activeYear['end_date']) && $endDate > $activeYear['end_date']) {
                $endDate = $activeYear['end_date'];
            }
        }

        // ================================
        // Buat daftar tanggal
        // ================================
        $period = new \DatePeriod(
            new \DateTime($startDate),
            new \DateInterval('P1D'),
            (new \DateTime($endDate))->modify('+1 day')
        );
        $dates = array_map(fn($d) => $d->format('Y-m-d'), iterator_to_array($period));

        // ================================
        // Ambil siswa
        // ================================
        $students = $this->studentModel
            ->select('students.*')
            ->join('student_records sr', 'sr.student_id = students.id')
            ->where('sr.class_id', $classId)
            ->where('sr.academic_year_id', $activeYear['id'] ?? 0)
            ->where('sr.status', 'aktif')
            ->orderBy('students.name', 'ASC')
            ->findAll();

        // ================================
        // Ambil absensi
        // ================================
        $attendances = $this->attendanceModel
            ->where('class_id', $classId)
            ->where('date >=', $startDate)
            ->where('date <=', $endDate)
            ->findAll();

        $attMap = [];
        foreach ($attendances as $a) {
            $attMap[$a['student_id']][$a['date']] = $a['status'];
        }

        // ================================
        // Ambil hari libur custom
        // ================================
        $holidayRows = $this->holidayModel
            ->where('date >=', $startDate)
            ->where('date <=', $endDate)
            ->findAll();

        $holidays = [];
        foreach ($holidayRows as $h) {
            $holidays[$h['date']] = true;
        }

        // ================================
        // Hitung rekap per siswa
        // (identik dengan fungsi view)
        // ================================
        $rekapSiswa = [];

        // Ambil pengaturan hari pembelajaran
        $schoolDays = $activeYear['school_days'] ?? 5;

        foreach ($students as $s) {
            $H = $I = $S = $A = 0;

            foreach ($dates as $d) {

                // Gunakan helper is_weekend untuk cek weekend berdasarkan school_days
                $isWeekend = is_weekend($d, $schoolDays);
                $isHoliday = $isWeekend || isset($holidays[$d]);
                if ($isHoliday || $d > $today)
                    continue;

                // Ambil status, default H
                $val = $attMap[$s['id']][$d] ?? 'H';

                if ($val === 'I')
                    $I++;
                elseif ($val === 'S')
                    $S++;
                elseif ($val === 'A')
                    $A++;
                else
                    $H++;
            }

            $total = $H + $I + $S + $A;
            $percent = $total ? round(($H / $total) * 100, 1) : 0;

            $rekapSiswa[] = [
                'student' => $s,
                'H' => $H,
                'I' => $I,
                'S' => $S,
                'A' => $A,
                'percent' => $percent
            ];
        }

        return [
            'activeYear' => $activeYear,
            'dates' => $dates,
            'holidays' => $holidays,
            'rekapSiswa' => $rekapSiswa
        ];
    }


    private function getRekapDateRange($year, $periode)
    {
        $yearStart = $year['start_date'] ?? date('Y-07-01'); // e.g., '2023-08-01'
        $yearEnd = $year['end_date'] ?? date('Y-06-30');   // e.g., '2024-07-31'

        $startYear = date('Y', strtotime($yearStart)); // e.g., 2023

        if (preg_match('/^\d{4}-\d{2}$/', $periode)) {
            $start = $periode . '-01';
            $end = date('Y-m-t', strtotime($start));
            return [$start, $end];
        }

        if ($periode === 'semester1') {
            // Identik dengan view(): Juli - Desember tahun start
            return [
                date('Y-m-d', strtotime("{$startYear}-07-01")),
                date('Y-m-d', strtotime("{$startYear}-12-31"))
            ];
        }

        if ($periode === 'semester2') {
            // Identik dengan view(): Januari - Juni tahun berikutnya
            $nextYear = $startYear + 1;
            return [
                date('Y-m-d', strtotime("{$nextYear}-01-01")),
                date('Y-m-d', strtotime("{$nextYear}-06-30"))
            ];
        }

        // Tahunan: Tetap clamp ke tahun ajaran
        return [$yearStart, $yearEnd];
    }

    /**
     * Ambil siswa aktif di kelas berdasarkan tahun ajaran aktif.
     * Filter academic_year_id dan status='aktif' mencegah siswa tahun lalu ikut tampil.
     */
    private function getStudentsByClass(int $classId, ?array $activeYear = null): array
    {
        if (!$activeYear) {
            $activeYear = $this->yearModel->getActiveYear() ?: [];
        }
        return $this->studentModel
            ->select('students.*')
            ->join('student_records sr', 'sr.student_id = students.id')
            ->where('sr.class_id', $classId)
            ->where('sr.academic_year_id', $activeYear['id'] ?? 0)
            ->where('sr.status', 'aktif')
            ->orderBy('students.name', 'ASC')
            ->findAll();
    }

    private function canAccessAttendance($classId)
    {
        if (!$classId)
            return false;
        $session = session();
        $user = $session->get('user');

        if (!$user)
            return false;
        if ($user['role_id'] == 1 || $user['role_id'] == 2)
            return true; // Admin atau Kepala Sekolah

        if ($user['role_id'] == 3) {
            $teacherId = $user['related_id'] ?? null;
            if (!$teacherId)
                return false;

            // Ambil tahun ajaran aktif
            $activeYear = $this->yearModel->getActiveYear() ?: [];
            $activeYearId = $activeYear['id'] ?? 0;

            // Wali Kelas? (harus kelas aktif)
            $isWali = $this->classModel
                ->where('id', $classId)
                ->where('teacher_id', $teacherId)
                ->where('is_active', 1)
                ->countAllResults();
            if ($isWali > 0)
                return true;

            // Guru Mapel? (harus kelas aktif & di tahun ajaran aktif)
            $db = \Config\Database::connect();
            $isMapel = $db->table('teaching_assignments ta')
                ->join('classes c', 'c.id = ta.class_id')
                ->where('ta.class_id', $classId)
                ->where('ta.teacher_id', $teacherId)
                ->where('ta.academic_year_id', $activeYearId)
                ->where('c.is_active', 1)
                ->countAllResults();
            if ($isMapel > 0)
                return true;
        }

        return false;
    }

    /**
     * Tentukan penandatangan kanan secara dinamis (Wali Kelas vs Guru Mapel yang sedang login atau diminta)
     */
    private function determineAttendanceSigner(array $class, array $activeYear, ?int $requestedTeacherId = null): array
    {
        $teacherModel = new \App\Models\TeacherModel();
        $db = \Config\Database::connect();
        $activeYearId = (int)($activeYear['id'] ?? 0);
        $classId = (int)($class['id'] ?? 0);

        // Ambil data wali kelas bawaan dari kelas
        $waliKelas = null;
        if (!empty($class['teacher_id'])) {
            $waliKelas = $teacherModel->find($class['teacher_id']);
        }

        $session = session();
        $user = $session->get('user') ?? [];
        $roleId = (int)($user['role_id'] ?? 0);

        // Target teacher ID: jika guru yang login (role 3), pakai related_id guru tersebut.
        // Jika Admin/Kepsek, bisa menerima query parameter teacher_id
        $targetTeacherId = 0;
        if ($roleId === 3) {
            $targetTeacherId = (int)($user['related_id'] ?? 0);
        } elseif (!empty($requestedTeacherId)) {
            $targetTeacherId = $requestedTeacherId;
        }

        // Default adalah Wali Kelas
        $signerTitle = \App\Helpers\SignatureHelper::formatWaliKelasTitle($class['name'] ?? '', 'Guru Kelas / Wali Kelas');
        $signerTeacher = $waliKelas;
        $mapelName = '';

        if ($targetTeacherId > 0) {
            $isWali = (!empty($class['teacher_id']) && (int)$class['teacher_id'] === $targetTeacherId);

            if ($isWali) {
                $signerTitle = \App\Helpers\SignatureHelper::formatWaliKelasTitle($class['name'] ?? '', 'Guru Kelas / Wali Kelas');
                $signerTeacher = $waliKelas ?? $teacherModel->find($targetTeacherId);
            } else {
                // Guru yang membuka adalah Guru Mapel di kelas ini
                $currentTeacher = $teacherModel->find($targetTeacherId);
                if ($currentTeacher) {
                    $mapelRows = $db->table('teaching_assignments ta')
                        ->select('s.name as subject_name')
                        ->join('subjects s', 's.id = ta.subject_id')
                        ->where('ta.teacher_id', $targetTeacherId)
                        ->where('ta.class_id', $classId)
                        ->where('ta.academic_year_id', $activeYearId)
                        ->get()
                        ->getResultArray();

                    $subjectNames = array_unique(array_filter(array_column($mapelRows, 'subject_name')));
                    if (!empty($subjectNames)) {
                        $mapelName = implode(', ', $subjectNames);
                    }
                    // Cukup 'Guru Mata Pelajaran' tanpa nama mapel untuk menghemat tempat (mapel sudah ada di header)
                    $signerTitle = 'Guru Mata Pelajaran';

                    $signerTeacher = $currentTeacher;
                }
            }
        }

        $signerSigBase64 = !empty($signerTeacher['signature']) ? $this->imageToBase64($signerTeacher['signature']) : '';

        return [
            'targetTeacherId' => $targetTeacherId,
            'signerTeacher'   => $signerTeacher,
            'signerTitle'     => $signerTitle,
            'signerSigBase64' => $signerSigBase64,
            'mapelName'       => $mapelName,
            'waliKelas'       => $signerTeacher,
            'waliSigBase64'   => $signerSigBase64,
        ];
    }

    /**
     * Ambil data jadwal mengajar guru mapel di kelas tertentu
     */
    private function getGuruMapelScheduleInfo(int $classId, int $teacherId, int $activeYearId, array $dates): array
    {
        $db = \Config\Database::connect();
        $schedules = $db->table('schedules s')
            ->select('s.day_of_week, s.start_time, s.end_time, sub.name as subject_name')
            ->join('subjects sub', 'sub.id = s.subject_id')
            ->where('s.class_id', $classId)
            ->where('s.teacher_id', $teacherId)
            ->where('s.academic_year_id', $activeYearId)
            ->orderBy('s.day_of_week', 'ASC')
            ->get()
            ->getResultArray();

        $teachingDaysOfWeek = array_values(array_unique(array_map('intval', array_column($schedules, 'day_of_week'))));

        $namaHariIndo = [
            1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'
        ];
        $teachingDayNames = [];
        foreach ($teachingDaysOfWeek as $dw) {
            if (isset($namaHariIndo[$dw])) {
                $teachingDayNames[] = $namaHariIndo[$dw];
            }
        }

        $teachingDates = [];
        $totalTeachingDaysInMonth = 0;
        foreach ($dates as $d) {
            $dw = (int)date('N', strtotime($d));
            $isTeaching = in_array($dw, $teachingDaysOfWeek);
            $teachingDates[$d] = $isTeaching;
            if ($isTeaching) {
                $totalTeachingDaysInMonth++;
            }
        }

        $subjectNames = array_values(array_unique(array_column($schedules, 'subject_name')));
        if (empty($subjectNames)) {
            $taSubjects = $db->table('teaching_assignments ta')
                ->select('sub.name as subject_name')
                ->join('subjects sub', 'sub.id = ta.subject_id')
                ->where('ta.class_id', $classId)
                ->where('ta.teacher_id', $teacherId)
                ->where('ta.academic_year_id', $activeYearId)
                ->get()->getResultArray();
            $subjectNames = array_values(array_unique(array_column($taSubjects, 'subject_name')));
        }

        return [
            'hasSchedule'        => !empty($teachingDaysOfWeek),
            'teachingDaysOfWeek' => $teachingDaysOfWeek,
            'teachingDayNames'   => $teachingDayNames,
            'teachingDates'      => $teachingDates,
            'totalTeachingDays'  => $totalTeachingDaysInMonth,
            'subjectNames'       => $subjectNames,
        ];
    }

    /**
     * Helper: Konversi file gambar ke base64 data URI agar aman di PDF/offline
     */
    protected function imageToBase64(?string $path): string
    {
        if (empty($path)) return '';
        $cleanPath = ltrim(str_replace('\\', '/', $path), '/');

        $candidatePaths = [
            FCPATH . $cleanPath,
            FCPATH . 'uploads/signatures/' . basename($cleanPath),
            FCPATH . 'uploads/logo/' . basename($cleanPath),
            FCPATH . 'uploads/' . $cleanPath,
            ROOTPATH . 'public/' . $cleanPath,
            ROOTPATH . 'public/uploads/signatures/' . basename($cleanPath),
            ROOTPATH . 'public/uploads/logo/' . basename($cleanPath),
            ROOTPATH . 'public/uploads/' . $cleanPath,
        ];

        $abs = null;
        foreach ($candidatePaths as $candidate) {
            if (file_exists($candidate) && !is_dir($candidate)) {
                $abs = $candidate;
                break;
            }
        }

        if (!$abs) {
            return '';
        }

        $ext  = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
        $mime = in_array($ext, ['jpg', 'jpeg']) ? 'jpeg' : ($ext === 'png' ? 'png' : ($ext === 'webp' ? 'webp' : 'gif'));
        return 'data:image/' . $mime . ';base64,' . base64_encode(file_get_contents($abs));
    }

}

