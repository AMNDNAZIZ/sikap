<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\HolidayModel;
use DateInterval;
use DatePeriod;
use DateTime;

class Holidays extends BaseController
{
    private const MAX_RANGE_DAYS = 120;

    protected $holidayModel;

    public function __construct()
    {
        helper('holiday');
        $this->holidayModel = new HolidayModel();
    }

    public function index()
    {
        $year  = trim((string) $this->request->getGet('year'));
        $month = trim((string) $this->request->getGet('month'));
        $q     = trim((string) $this->request->getGet('q'));
        $view  = $this->request->getGet('view') === 'list' ? 'list' : 'grouped';

        if ($year !== '' && !preg_match('/^\d{4}$/', $year)) {
            $year = '';
        }
        if ($month !== '' && (!ctype_digit($month) || (int) $month < 1 || (int) $month > 12)) {
            $month = '';
        }

        $schoolDays = get_school_days();

        // Daftar tahun yang tersedia untuk dropdown filter
        $db = \Config\Database::connect();
        $yearRows = $db->table('holidays')
            ->select('YEAR(date) as y', false)
            ->groupBy('YEAR(date)', false)
            ->orderBy('y', 'DESC')
            ->get()
            ->getResultArray();
        $availableYears = array_map(static fn($r) => (int) $r['y'], $yearRows);
        $currentYear = (int) date('Y');
        if (!in_array($currentYear, $availableYears, true)) {
            $availableYears[] = $currentYear;
            rsort($availableYears);
        }

        // Bangun query dengan filter
        $builder = $this->holidayModel;
        if ($year !== '') {
            $builder = $builder->where('YEAR(date) =', (int) $year, false);
        }
        if ($month !== '') {
            $builder = $builder->where('MONTH(date) =', (int) $month, false);
        }
        if ($q !== '') {
            $builder = $builder->like('description', $q);
        }

        $page = max(1, (int) ($this->request->getGet('page') ?: 1));

        if ($view === 'grouped') {
            $allRows = $builder->orderBy('date', 'ASC')->orderBy('id', 'ASC')->findAll();
            $allGroups = $this->groupHolidays($allRows, $schoolDays);

            $totalRows   = count($allRows);
            $totalGroups = count($allGroups);
            $perPage     = 15;
            $offset      = ($page - 1) * $perPage;
            $groups      = array_slice($allGroups, $offset, $perPage);

            $pager = \Config\Services::pager();
            $pager->store('default', $page, $perPage, $totalGroups);

            $data = [
                'title'          => 'Hari Libur',
                'viewMode'       => 'grouped',
                'groups'         => $groups,
                'holidays'       => [],
                'pager'          => $pager,
                'perPage'        => $perPage,
                'page'           => $page,
                'totalRows'      => $totalRows,
                'totalGroups'    => $totalGroups,
                'availableYears' => $availableYears,
                'schoolDays'     => $schoolDays,
                'filters'        => [
                    'year'  => $year,
                    'month' => $month,
                    'q'     => $q,
                    'view'  => 'grouped',
                ],
            ];
        } else {
            // Hitung total grup tetap memakai salinan query baru agar ringkasan konsisten
            $countBuilder = $db->table('holidays');
            if ($year !== '') {
                $countBuilder->where('YEAR(date) =', (int) $year, false);
            }
            if ($month !== '') {
                $countBuilder->where('MONTH(date) =', (int) $month, false);
            }
            if ($q !== '') {
                $countBuilder->like('description', $q);
            }
            $allForSummary = $countBuilder->select('id, date, description')->orderBy('date', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
            $totalRows     = count($allForSummary);
            $totalGroups   = count($this->groupHolidays($allForSummary, $schoolDays));

            $perPage  = 20;
            $holidays = $builder->orderBy('date', 'DESC')->orderBy('id', 'DESC')->paginate($perPage);
            $pager    = $this->holidayModel->pager;

            $data = [
                'title'          => 'Hari Libur',
                'viewMode'       => 'list',
                'groups'         => [],
                'holidays'       => $holidays,
                'pager'          => $pager,
                'perPage'        => $perPage,
                'page'           => $page,
                'totalRows'      => $totalRows,
                'totalGroups'    => $totalGroups,
                'availableYears' => $availableYears,
                'schoolDays'     => $schoolDays,
                'filters'        => [
                    'year'  => $year,
                    'month' => $month,
                    'q'     => $q,
                    'view'  => 'list',
                ],
            ];
        }

        return view('admin/holidays/index', $data);
    }

    public function create()
    {
        $existingRows = $this->holidayModel
            ->select('date')
            ->orderBy('date', 'ASC')
            ->findAll();
        $existingDates = array_values(array_unique(array_column($existingRows, 'date')));

        return view('admin/holidays/create', [
            'title'         => 'Tambah Hari Libur',
            'schoolDays'    => get_school_days(),
            'maxRangeDays'  => self::MAX_RANGE_DAYS,
            'existingDates' => $existingDates,
        ]);
    }

    public function store()
    {
        $startDate       = trim((string) $this->request->getPost('date'));
        $endDateInput    = trim((string) $this->request->getPost('end_date'));
        $endDate         = $endDateInput !== '' ? $endDateInput : $startDate;
        $description     = trim((string) $this->request->getPost('description'));
        $skipWeekends    = $this->request->getPost('skip_weekends') === '1';
        $duplicateAction = $this->request->getPost('duplicate_action') === 'overwrite' ? 'overwrite' : 'skip';

        if ($description === '') {
            return redirect()->back()->withInput()->with('error', 'Keterangan hari libur wajib diisi.');
        }
        if (mb_strlen($description) > 255) {
            return redirect()->back()->withInput()->with('error', 'Keterangan hari libur maksimal 255 karakter.');
        }
        if (!$this->isValidDate($startDate)) {
            return redirect()->back()->withInput()->with('error', 'Format tanggal mulai tidak valid.');
        }
        if (!$this->isValidDate($endDate)) {
            return redirect()->back()->withInput()->with('error', 'Format tanggal selesai tidak valid.');
        }

        $startDt = new DateTime($startDate);
        $endDt   = new DateTime($endDate);

        if ($endDt < $startDt) {
            return redirect()->back()->withInput()->with('error', 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
        }

        $totalRangeDays = (int) $startDt->diff($endDt)->days + 1;
        if ($totalRangeDays > self::MAX_RANGE_DAYS) {
            return redirect()->back()->withInput()->with(
                'error',
                'Rentang tanggal terlalu panjang (' . $totalRangeDays . ' hari). Maksimal ' . self::MAX_RANGE_DAYS . ' hari per sekali simpan.'
            );
        }

        $schoolDays     = get_school_days();
        $weekendSkipped = 0;
        $targetDates    = [];

        $periodEnd = (clone $endDt)->modify('+1 day');
        $period    = new DatePeriod($startDt, new DateInterval('P1D'), $periodEnd);

        foreach ($period as $dt) {
            $dateStr = $dt->format('Y-m-d');
            if ($skipWeekends && is_weekend($dateStr, $schoolDays)) {
                $weekendSkipped++;
                continue;
            }
            $targetDates[] = $dateStr;
        }

        if (empty($targetDates)) {
            return redirect()->back()->withInput()->with(
                'error',
                'Tidak ada tanggal yang disimpan karena seluruh rentang tanggal yang dipilih jatuh pada akhir pekan. Hapus centang "Lewati akhir pekan" jika tetap ingin menyimpannya.'
            );
        }

        // Ambil tanggal yang sudah terdaftar dalam rentang tersebut
        $existingRows = $this->holidayModel
            ->where('date >=', $startDate)
            ->where('date <=', $endDate)
            ->findAll();

        $existingByDate = [];
        foreach ($existingRows as $row) {
            $existingByDate[$row['date']][] = (int) $row['id'];
        }

        $toInsert         = [];
        $updated          = 0;
        $duplicateSkipped = 0;

        $db = \Config\Database::connect();
        $db->transStart();

        foreach ($targetDates as $dateStr) {
            if (isset($existingByDate[$dateStr])) {
                if ($duplicateAction === 'overwrite') {
                    $this->holidayModel
                        ->where('date', $dateStr)
                        ->set(['description' => $description])
                        ->update();
                    $updated++;
                } else {
                    $duplicateSkipped++;
                }
            } else {
                $toInsert[] = [
                    'date'        => $dateStr,
                    'description' => $description,
                ];
            }
        }

        $inserted = 0;
        if (!empty($toInsert)) {
            $this->holidayModel->insertBatch($toInsert);
            $inserted = count($toInsert);
        }

        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Terjadi kesalahan saat menyimpan data hari libur. Tidak ada data yang diubah.');
        }

        $rangeLabel = $startDate === $endDate
            ? date('d-m-Y', strtotime($startDate))
            : date('d-m-Y', strtotime($startDate)) . ' s/d ' . date('d-m-Y', strtotime($endDate));

        $notes = [];
        if ($weekendSkipped > 0) {
            $notes[] = "{$weekendSkipped} hari akhir pekan dilewati";
        }
        if ($duplicateSkipped > 0) {
            $notes[] = "{$duplicateSkipped} tanggal sudah terdaftar (dilewati)";
        }
        $noteText = !empty($notes) ? ' (' . implode(', ', $notes) . ').' : '.';

        if ($inserted === 0 && $updated === 0) {
            return redirect()->to('/admin/holidays')->with(
                'info',
                "Tidak ada hari libur baru yang disimpan untuk periode {$rangeLabel}{$noteText}"
            );
        }

        $parts = [];
        if ($inserted > 0) {
            $parts[] = "menambahkan {$inserted} hari libur";
        }
        if ($updated > 0) {
            $parts[] = "memperbarui {$updated} hari libur yang sudah ada";
        }

        return redirect()->to('/admin/holidays')->with(
            'success',
            'Berhasil ' . implode(' dan ', $parts) . " ({$rangeLabel}){$noteText}"
        );
    }

    public function edit($id)
    {
        $holiday = $this->holidayModel->find($id);
        if (!$holiday) {
            return redirect()->to('/admin/holidays')->with('error', 'Hari libur tidak ditemukan.');
        }

        return view('admin/holidays/edit', [
            'title'   => 'Edit Hari Libur',
            'holiday' => $holiday,
        ]);
    }

    public function update($id)
    {
        $holiday = $this->holidayModel->find($id);
        if (!$holiday) {
            return redirect()->to('/admin/holidays')->with('error', 'Hari libur tidak ditemukan.');
        }

        $date        = trim((string) $this->request->getPost('date'));
        $description = trim((string) $this->request->getPost('description'));

        if (!$this->isValidDate($date)) {
            return redirect()->back()->withInput()->with('error', 'Format tanggal tidak valid.');
        }
        if ($description === '') {
            return redirect()->back()->withInput()->with('error', 'Keterangan hari libur wajib diisi.');
        }
        if (mb_strlen($description) > 255) {
            return redirect()->back()->withInput()->with('error', 'Keterangan hari libur maksimal 255 karakter.');
        }

        $duplicate = $this->holidayModel
            ->where('date', $date)
            ->where('id !=', (int) $id)
            ->first();
        if ($duplicate) {
            return redirect()->back()->withInput()->with(
                'error',
                'Tanggal ' . date('d-m-Y', strtotime($date)) . ' sudah terdaftar sebagai "' . $duplicate['description'] . '".'
            );
        }

        $this->holidayModel->update($id, [
            'date'        => $date,
            'description' => $description,
        ]);

        return redirect()->to('/admin/holidays')->with('success', 'Hari libur berhasil diperbarui.');
    }

    public function delete($id)
    {
        $this->holidayModel->delete($id);
        return redirect()->to($this->buildRedirectUrl())->with('success', 'Hari libur berhasil dihapus.');
    }

    public function bulkDelete()
    {
        $rawIds = $this->request->getPost('ids');
        if (!is_array($rawIds)) {
            $rawIds = $rawIds !== null && $rawIds !== '' ? explode(',', (string) $rawIds) : [];
        }

        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $rawIds),
            static fn($v) => $v > 0
        )));

        if (empty($cleanIds)) {
            return redirect()->to($this->buildRedirectUrl())->with('error', 'Pilih minimal satu hari libur untuk dihapus.');
        }

        $db = \Config\Database::connect();
        $this->holidayModel->whereIn('id', $cleanIds)->delete();
        $deleted = $db->affectedRows();

        if ($deleted > 0) {
            return redirect()->to($this->buildRedirectUrl())->with('success', "Berhasil menghapus {$deleted} hari libur.");
        }

        return redirect()->to($this->buildRedirectUrl())->with('info', 'Tidak ada data hari libur yang dihapus.');
    }

    public function sync()
    {
        $year = $this->request->getPost('year') ?: date('Y');
        $client = \Config\Services::curlrequest();

        try {
            $response = $client->get('https://raw.githubusercontent.com/guangrei/APIHariLibur_V2/main/calendar.json', [
                'timeout' => 15,
                'headers' => [
                    'User-Agent' => 'SIKAP-Application/1.0',
                ],
            ]);

            $statusCode = $response->getStatusCode();
            if ($statusCode !== 200) {
                return redirect()->to('/admin/holidays')->with('error', "Gagal mengambil data dari API (HTTP Status: {$statusCode}).");
            }

            $data = json_decode($response->getBody(), true);
            if (!is_array($data)) {
                return redirect()->to('/admin/holidays')->with('error', 'Format data API tidak valid.');
            }

            $inserted = 0;
            $skipped  = 0;

            foreach ($data as $date => $info) {
                if (!is_array($info)) {
                    continue;
                }

                // Cek apakah tanggal sesuai tahun & merupakan hari libur
                $isHoliday = !empty($info['holiday']) && $info['holiday'] !== false;
                if (str_starts_with($date, (string) $year) && $isHoliday) {
                    $description = $info['summary'] ?? ($info['description'] ?? 'Hari Libur Nasional');

                    // Cek apakah tanggal sudah terdaftar di DB
                    $exists = $this->holidayModel->where('date', $date)->first();
                    if (!$exists) {
                        $this->holidayModel->insert([
                            'date'        => $date,
                            'description' => $description,
                        ]);
                        $inserted++;
                    } else {
                        $skipped++;
                    }
                }
            }

            if ($inserted > 0) {
                $msg = "Berhasil mengimpor {$inserted} hari libur nasional untuk tahun {$year}.";
                if ($skipped > 0) {
                    $msg .= " ({$skipped} tanggal sudah ada di database).";
                }
                return redirect()->to('/admin/holidays')->with('success', $msg);
            } else {
                $msg = "Tidak ada hari libur baru yang diimpor untuk tahun {$year}.";
                if ($skipped > 0) {
                    $msg .= " ({$skipped} hari libur sudah terdaftar).";
                }
                return redirect()->to('/admin/holidays')->with('info', $msg);
            }
        } catch (\Exception $e) {
            return redirect()->to('/admin/holidays')->with('error', 'Gagal menghubungkan ke API Hari Libur: ' . $e->getMessage());
        }
    }

    /**
     * Kelompokkan tanggal libur berurutan (termasuk melewati akhir pekan sesuai school_days)
     * yang memiliki keterangan sama agar tampilan lebih ringkas.
     *
     * @param array $rows Terurut date ASC
     * @param int   $schoolDays 5 atau 6
     * @return array Terurut end_date DESC
     */
    private function groupHolidays(array $rows, int $schoolDays): array
    {
        $groups = [];
        $current = null;

        foreach ($rows as $row) {
            $descKey = mb_strtolower(trim((string) $row['description']));

            if ($current !== null && $current['desc_key'] === $descKey && $this->isConsecutiveWorkday($current['end_date'], $row['date'], $schoolDays)) {
                $current['end_date'] = $row['date'];
                $current['ids'][]    = (int) $row['id'];
                $current['items'][]  = $row;
                $current['count']++;
            } else {
                if ($current !== null) {
                    $groups[] = $current;
                }
                $current = [
                    'desc_key'    => $descKey,
                    'start_date'  => $row['date'],
                    'end_date'    => $row['date'],
                    'description' => $row['description'],
                    'ids'         => [(int) $row['id']],
                    'items'       => [$row],
                    'count'       => 1,
                ];
            }
        }

        if ($current !== null) {
            $groups[] = $current;
        }

        usort($groups, static function (array $a, array $b): int {
            $cmp = strcmp($b['end_date'], $a['end_date']);
            if ($cmp !== 0) {
                return $cmp;
            }
            return strcmp($b['start_date'], $a['start_date']);
        });

        return $groups;
    }

    /**
     * Cek apakah $nextDate merupakan hari berurutan setelah $prevDate,
     * baik langsung (+1 hari) maupun hanya dipisahkan oleh akhir pekan.
     */
    private function isConsecutiveWorkday(string $prevDate, string $nextDate, int $schoolDays): bool
    {
        if ($nextDate === $prevDate) {
            return true;
        }

        $prev = new DateTime($prevDate);
        $next = new DateTime($nextDate);

        if ($next < $prev) {
            return false;
        }

        $diff = (int) $prev->diff($next)->days;
        if ($diff === 1) {
            return true;
        }
        // Tidak mungkin dipisahkan akhir pekan saja jika lebih dari 3 hari kalender
        if ($diff > 3) {
            return false;
        }

        $cursor = (clone $prev)->modify('+1 day');
        while ($cursor < $next) {
            if (!is_weekend($cursor->format('Y-m-d'), $schoolDays)) {
                return false;
            }
            $cursor->modify('+1 day');
        }

        return true;
    }

    private function isValidDate(string $date): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        $dt = DateTime::createFromFormat('Y-m-d', $date);
        return $dt !== false && $dt->format('Y-m-d') === $date;
    }

    /**
     * Bangun URL kembali ke /admin/holidays dengan query filter yang di-whitelist.
     */
    private function buildRedirectUrl(): string
    {
        $allowed = [];
        $year    = trim((string) $this->request->getPost('filter_year'));
        $month   = trim((string) $this->request->getPost('filter_month'));
        $q       = trim((string) $this->request->getPost('filter_q'));
        $view    = $this->request->getPost('filter_view');

        if ($year !== '' && preg_match('/^\d{4}$/', $year)) {
            $allowed['year'] = $year;
        }
        if ($month !== '' && ctype_digit($month) && (int) $month >= 1 && (int) $month <= 12) {
            $allowed['month'] = $month;
        }
        if ($q !== '') {
            $allowed['q'] = $q;
        }
        if ($view === 'list' || $view === 'grouped') {
            $allowed['view'] = $view;
        }

        $query = http_build_query($allowed);
        return '/admin/holidays' . ($query !== '' ? '?' . $query : '');
    }
}
