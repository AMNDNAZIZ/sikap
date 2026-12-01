<?php

namespace App\Services;

use App\Models\AcademicYearModel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * StudentExportService
 *
 * Layanan terpusat untuk ekspor data siswa ESPATA ke format Excel (.xlsx)
 * dengan dukungan pemilihan kolom, preset cepat, pencegahan duplikasi baris,
 * proteksi format angka panjang (NIK/NISN/HP), proteksi formula injection,
 * serta opsi 1 sheet gabungan atau pisah sheet per kelas aktif.
 */
class StudentExportService
{
    /**
     * Kolom sensitif yang tidak boleh diekspor dalam kondisi apa pun.
     */
    private const FORBIDDEN_COLUMNS = [
        'plain_password',
        'password',
        'user_password',
        'user_id',
        'photo',
    ];

    /**
     * Katalog kolom resmi yang dikelompokkan per kategori.
     *
     * @return array<string, array{label: string, icon: string, columns: array<string, array{label: string, type: string}>}>
     */
    public function getColumnCatalog(): array
    {
        return [
            'identitas' => [
                'label'   => 'Identitas Pokok',
                'icon'    => 'bi-person-vcard',
                'columns' => [
                    'nisn'        => ['label' => 'NISN', 'type' => 'text'],
                    'nis'         => ['label' => 'NIS', 'type' => 'text'],
                    'name'        => ['label' => 'Nama Lengkap', 'type' => 'string'],
                    'nik'         => ['label' => 'NIK', 'type' => 'text'],
                    'gender'      => ['label' => 'Jenis Kelamin', 'type' => 'gender'],
                    'birth_place' => ['label' => 'Tempat Lahir', 'type' => 'string'],
                    'birth_date'  => ['label' => 'Tanggal Lahir', 'type' => 'date'],
                    'religion'    => ['label' => 'Agama', 'type' => 'string'],
                    'nationality' => ['label' => 'Kewarganegaraan', 'type' => 'string'],
                    'child_order' => ['label' => 'Anak Ke-', 'type' => 'string'],
                ],
            ],
            'akademik' => [
                'label'   => 'Akademik & Status',
                'icon'    => 'bi-mortarboard',
                'columns' => [
                    'class_name'        => ['label' => 'Kelas / Rombel', 'type' => 'string'],
                    'academic_year'     => ['label' => 'Tahun Ajaran', 'type' => 'string'],
                    'status'            => ['label' => 'Status Siswa', 'type' => 'status'],
                    'admission_date'    => ['label' => 'Tanggal Masuk', 'type' => 'date'],
                    'admission_class'   => ['label' => 'Kelas Awal Masuk', 'type' => 'string'],
                    'registration_type' => ['label' => 'Jenis Pendaftaran', 'type' => 'string'],
                    'school_origin'     => ['label' => 'Asal Sekolah', 'type' => 'string'],
                    'room'              => ['label' => 'Ruang', 'type' => 'string'],
                    'graduation_date'   => ['label' => 'Tanggal Lulus', 'type' => 'date'],
                ],
            ],
            'domisili' => [
                'label'   => 'Domisili & Kontak Siswa',
                'icon'    => 'bi-geo-alt',
                'columns' => [
                    'address'        => ['label' => 'Alamat', 'type' => 'string'],
                    'residence_type' => ['label' => 'Jenis Tinggal', 'type' => 'string'],
                    'transportation' => ['label' => 'Transportasi', 'type' => 'string'],
                    'distance'       => ['label' => 'Jarak ke Sekolah', 'type' => 'string'],
                    'latitude'       => ['label' => 'Latitude', 'type' => 'coord'],
                    'longitude'      => ['label' => 'Longitude', 'type' => 'coord'],
                    'phone'          => ['label' => 'No. HP Siswa', 'type' => 'text'],
                    'special_needs'  => ['label' => 'Kebutuhan Khusus', 'type' => 'string'],
                    'family_status'  => ['label' => 'Status Keluarga', 'type' => 'string'],
                ],
            ],
            'ayah' => [
                'label'   => 'Data Ayah',
                'icon'    => 'bi-person',
                'columns' => [
                    'father_name'       => ['label' => 'Nama Ayah', 'type' => 'string'],
                    'father_nik'        => ['label' => 'NIK Ayah', 'type' => 'text'],
                    'father_birth_year' => ['label' => 'Tahun Lahir Ayah', 'type' => 'text'],
                    'father_education'  => ['label' => 'Pendidikan Ayah', 'type' => 'string'],
                    'father_job'        => ['label' => 'Pekerjaan Ayah', 'type' => 'string'],
                    'father_income'     => ['label' => 'Penghasilan Ayah', 'type' => 'string'],
                ],
            ],
            'ibu' => [
                'label'   => 'Data Ibu',
                'icon'    => 'bi-person-heart',
                'columns' => [
                    'mother_name'       => ['label' => 'Nama Ibu', 'type' => 'string'],
                    'mother_nik'        => ['label' => 'NIK Ibu', 'type' => 'text'],
                    'mother_birth_year' => ['label' => 'Tahun Lahir Ibu', 'type' => 'text'],
                    'mother_education'  => ['label' => 'Pendidikan Ibu', 'type' => 'string'],
                    'mother_job'        => ['label' => 'Pekerjaan Ibu', 'type' => 'string'],
                    'mother_income'     => ['label' => 'Penghasilan Ibu', 'type' => 'string'],
                ],
            ],
            'wali_kontak' => [
                'label'   => 'Data Wali & Kontak Ortu',
                'icon'    => 'bi-telephone',
                'columns' => [
                    'parent_address'     => ['label' => 'Alamat Orang Tua', 'type' => 'string'],
                    'parent_phone'       => ['label' => 'No. HP Orang Tua', 'type' => 'text'],
                    'guardian_name'      => ['label' => 'Nama Wali', 'type' => 'string'],
                    'guardian_education' => ['label' => 'Pendidikan Wali', 'type' => 'string'],
                    'guardian_job'       => ['label' => 'Pekerjaan Wali', 'type' => 'string'],
                    'guardian_income'    => ['label' => 'Penghasilan Wali', 'type' => 'string'],
                    'guardian_address'   => ['label' => 'Alamat Wali', 'type' => 'string'],
                    'guardian_phone'     => ['label' => 'No. HP Wali', 'type' => 'text'],
                ],
            ],
        ];
    }

    /**
     * Daftar flat semua kolom yang diperbolehkan.
     *
     * @return array<string, array{label: string, type: string}>
     */
    public function getAllowedColumns(): array
    {
        $flat = [];
        foreach ($this->getColumnCatalog() as $group) {
            foreach ($group['columns'] as $key => $meta) {
                if (!in_array($key, self::FORBIDDEN_COLUMNS, true)) {
                    $flat[$key] = $meta;
                }
            }
        }
        return $flat;
    }

    /**
     * Preset cepat untuk mempermudah pemilihan kolom di antarmuka.
     *
     * @return array<string, array{label: string, columns: string[]}>
     */
    public function getPresets(): array
    {
        return [
            'ringkas' => [
                'label'   => 'Ringkas / Absensi',
                'columns' => ['nisn', 'nis', 'name', 'gender', 'class_name', 'status'],
            ],
            'biodata_ortu' => [
                'label'   => 'Biodata & Kontak Ortu',
                'columns' => [
                    'nisn', 'nis', 'name', 'nik', 'gender', 'birth_place', 'birth_date',
                    'religion', 'class_name', 'status', 'address', 'phone',
                    'father_name', 'mother_name', 'parent_phone', 'guardian_name', 'guardian_phone',
                ],
            ],
            'semua' => [
                'label'   => 'Semua Data (Lengkap)',
                'columns' => array_keys($this->getAllowedColumns()),
            ],
        ];
    }

    /**
     * Memvalidasi & menyaring daftar kolom yang diminta terhadap whitelist.
     *
     * @param array<int, string> $requestedKeys
     * @return array<string, array{label: string, type: string}>
     */
    public function resolveColumns(array $requestedKeys): array
    {
        $allowed = $this->getAllowedColumns();
        $selected = [];

        // Pertahankan urutan katalog agar struktur Excel konsisten dan mudah dibaca
        $requestedSet = array_flip(array_map('strval', $requestedKeys));
        foreach ($allowed as $key => $meta) {
            if (isset($requestedSet[$key]) && !in_array($key, self::FORBIDDEN_COLUMNS, true)) {
                $selected[$key] = $meta;
            }
        }

        // Fallback ke preset ringkas bila kosong / seluruhnya tidak valid
        if (empty($selected)) {
            foreach ($this->getPresets()['ringkas']['columns'] as $key) {
                if (isset($allowed[$key])) {
                    $selected[$key] = $allowed[$key];
                }
            }
        }

        return $selected;
    }

    /**
     * Mengambil data siswa unik sesuai cakupan & filter.
     *
     * Options:
     * - scope: 'active' | 'all' (default 'active')
     * - academic_year_id: int|string|null ('all' atau ID tahun ajaran)
     * - class_id: int|null
     *
     * @param array<string, mixed> $options
     * @return array<int, array<string, mixed>>
     */
    public function fetchStudents(array $options = []): array
    {
        $db = \Config\Database::connect();
        $scope = ($options['scope'] ?? 'active') === 'all' ? 'all' : 'active';
        $classId = !empty($options['class_id']) ? (int) $options['class_id'] : null;
        $academicYearId = $options['academic_year_id'] ?? null;

        $selectColumns = 'students.id, students.nisn, students.nis, students.name, students.nik, '
            . 'students.gender, students.birth_place, students.birth_date, students.child_order, '
            . 'students.religion, students.nationality, students.admission_date, students.admission_class, '
            . 'students.registration_type, students.address, students.residence_type, students.transportation, '
            . 'students.distance, students.latitude, students.longitude, students.special_needs, '
            . 'students.father_name, students.father_nik, students.father_birth_year, students.father_education, '
            . 'students.father_job, students.father_income, students.mother_name, students.mother_nik, '
            . 'students.mother_birth_year, students.mother_education, students.mother_job, students.mother_income, '
            . 'students.guardian_name, students.guardian_education, students.guardian_job, students.guardian_income, '
            . 'students.phone, students.school_origin, students.family_status, students.parent_address, '
            . 'students.parent_phone, students.guardian_address, students.guardian_phone, students.room, '
            . 'classes.name AS class_name, classes.level AS class_level, classes.is_active AS class_is_active, '
            . 'academic_years.year AS academic_year, sr.status, sr.graduation_date';

        if ($scope === 'all') {
            // Ambil riwayat akademik terakhir per siswa agar 1 siswa = 1 baris unik (anti duplikat)
            $latestSubquery = '(SELECT student_id, MAX(id) AS max_id FROM student_records GROUP BY student_id) latest_sr';

            $builder = $db->table('students')
                ->select($selectColumns)
                ->join($latestSubquery, 'latest_sr.student_id = students.id', 'left', false)
                ->join('student_records sr', 'sr.id = latest_sr.max_id', 'left')
                ->join('classes', 'classes.id = sr.class_id', 'left')
                ->join('academic_years', 'academic_years.id = sr.academic_year_id', 'left');

            if ($classId) {
                $builder->where('sr.class_id', $classId);
            }

            if ($academicYearId && $academicYearId !== 'all') {
                $builder->where('sr.academic_year_id', (int) $academicYearId);
            }

            return $builder
                ->orderBy("CASE WHEN sr.status = 'aktif' THEN 0 ELSE 1 END", 'ASC', false)
                ->orderBy('classes.level', 'ASC')
                ->orderBy('classes.name', 'ASC')
                ->orderBy('students.name', 'ASC')
                ->get()
                ->getResultArray();
        }

        // Mode Siswa Aktif Saja
        if ($academicYearId === null || $academicYearId === '') {
            $activeYear = (new AcademicYearModel())->getActiveYear();
            $academicYearId = $activeYear['id'] ?? null;
        }

        $activeSubqueryWhere = "status = 'aktif'";
        if ($academicYearId && $academicYearId !== 'all') {
            $activeSubqueryWhere .= ' AND academic_year_id = ' . (int) $academicYearId;
        }
        $latestActiveSubquery = "(SELECT student_id, MAX(id) AS max_id FROM student_records WHERE {$activeSubqueryWhere} GROUP BY student_id) latest_sr";

        $builder = $db->table('students')
            ->select($selectColumns)
            ->join($latestActiveSubquery, 'latest_sr.student_id = students.id', 'inner', false)
            ->join('student_records sr', 'sr.id = latest_sr.max_id', 'inner')
            ->join('classes', 'classes.id = sr.class_id', 'left')
            ->join('academic_years', 'academic_years.id = sr.academic_year_id', 'left');

        if ($classId) {
            $builder->where('sr.class_id', $classId);
        }

        return $builder
            ->orderBy('classes.level', 'ASC')
            ->orderBy('classes.name', 'ASC')
            ->orderBy('students.name', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Menghitung jumlah siswa yang akan diekspor untuk pratinjau di modal.
     *
     * @param array<string, mixed> $options
     */
    public function countStudents(array $options = []): int
    {
        return count($this->fetchStudents($options));
    }

    /**
     * Membangun objek Spreadsheet siap unduh.
     *
     * Meta:
     * - school_name: string
     * - scope: 'active'|'all'
     * - sheet_mode: 'combined'|'per_class'
     * - filter_summary: string
     *
     * @param array<int, array<string, mixed>> $students
     * @param array<string, array{label: string, type: string}> $columns
     * @param array<string, mixed> $meta
     */
    public function buildSpreadsheet(array $students, array $columns, array $meta = []): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('ESPATA')
            ->setTitle('Data Siswa ESPATA')
            ->setSubject('Ekspor Data Siswa');

        $sheetMode = ($meta['sheet_mode'] ?? 'combined') === 'per_class' ? 'per_class' : 'combined';
        $schoolName = trim((string) ($meta['school_name'] ?? 'ESPATA'));
        $filterSummary = trim((string) ($meta['filter_summary'] ?? ''));

        $usedSheetTitles = [];

        if ($sheetMode === 'per_class' && !empty($students)) {
            $groups = $this->groupStudentsByActiveClass($students);
            $sheetIndex = 0;

            foreach ($groups as $groupTitle => $groupRows) {
                $sheet = $sheetIndex === 0
                    ? $spreadsheet->getActiveSheet()
                    : $spreadsheet->createSheet();

                $safeTitle = $this->sanitizeSheetTitle($groupTitle, $usedSheetTitles);
                $sheet->setTitle($safeTitle);

                $subtitle = $filterSummary !== ''
                    ? $filterSummary . ' | Sheet: ' . $groupTitle
                    : 'Sheet: ' . $groupTitle;

                $this->populateWorksheet($sheet, $groupRows, $columns, $schoolName, $subtitle);
                $sheetIndex++;
            }
        } else {
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle($this->sanitizeSheetTitle('Data Siswa', $usedSheetTitles));
            $this->populateWorksheet($sheet, $students, $columns, $schoolName, $filterSummary);
        }

        $spreadsheet->setActiveSheetIndex(0);
        return $spreadsheet;
    }

    /**
     * Mengelompokkan siswa berdasarkan kelas aktif; siswa non-aktif/tanpa kelas aktif
     * masuk ke grup terakhir "Non-Aktif & Lainnya".
     *
     * @param array<int, array<string, mixed>> $students
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function groupStudentsByActiveClass(array $students): array
    {
        $activeGroups = [];
        $otherRows = [];

        foreach ($students as $student) {
            $status = strtolower((string) ($student['status'] ?? ''));
            $className = trim((string) ($student['class_name'] ?? ''));
            $classIsActive = isset($student['class_is_active']) ? (int) $student['class_is_active'] : 1;

            if ($status === 'aktif' && $className !== '' && $classIsActive === 1) {
                $activeGroups[$className][] = $student;
            } else {
                $otherRows[] = $student;
            }
        }

        if (!empty($otherRows)) {
            $activeGroups['Non-Aktif & Lainnya'] = $otherRows;
        }

        if (empty($activeGroups)) {
            $activeGroups['Data Siswa'] = $students;
        }

        return $activeGroups;
    }

    /**
     * Sanitasi judul tab sheet Excel (maksimal 31 karakter, bebas karakter terlarang, unik).
     *
     * @param array<string, bool> $usedTitles
     */
    public function sanitizeSheetTitle(string $title, array &$usedTitles): string
    {
        // Karakter terlarang di nama sheet Excel: \ / ? * : [ ]
        $clean = preg_replace('/[\\\\\/\?\*\:\[\]]+/', '-', $title);
        $clean = trim((string) $clean, " '");
        if ($clean === '') {
            $clean = 'Data Siswa';
        }

        $base = mb_substr($clean, 0, 31);
        $candidate = $base;
        $counter = 2;

        while (isset($usedTitles[strtolower($candidate)])) {
            $suffix = ' (' . $counter . ')';
            $candidate = mb_substr($base, 0, 31 - strlen($suffix)) . $suffix;
            $counter++;
        }

        $usedTitles[strtolower($candidate)] = true;
        return $candidate;
    }

    /**
     * Proteksi Formula Injection pada sel teks Excel.
     * Nilai yang diawali =, +, -, @, tab, atau CR diawali tanda petik tunggal,
     * kecuali angka koordinat murni (contoh: -6.2088).
     */
    public function sanitizeCellValue($value, string $type = 'string'): string
    {
        if ($value === null) {
            return '';
        }

        $str = trim((string) $value);
        if ($str === '') {
            return '';
        }

        if ($type === 'gender') {
            $upper = strtoupper($str);
            if ($upper === 'L') {
                return 'Laki-laki';
            }
            if ($upper === 'P') {
                return 'Perempuan';
            }
            return $str;
        }

        if ($type === 'status') {
            $map = [
                'aktif'    => 'Aktif',
                'lulus'    => 'Lulus (Alumni)',
                'pindah'   => 'Pindah (Mutasi)',
                'dropout'  => 'Drop Out',
                'nonaktif' => 'Nonaktif',
            ];
            return $map[strtolower($str)] ?? ucfirst($str);
        }

        if ($type === 'date') {
            if ($str === '0000-00-00') {
                return '';
            }
            $ts = strtotime($str);
            return $ts ? date('d-m-Y', $ts) : $str;
        }

        if ($type === 'coord' && preg_match('/^-?\d+(\.\d+)?$/', $str)) {
            return $str;
        }

        // Proteksi formula injection (=, +, -, @, \t, \r)
        if (preg_match('/^[\=\+\-\@\t\r]/', $str)) {
            return "'" . $str;
        }

        return $str;
    }

    /**
     * Membuat nama file unduhan yang rapi dan aman.
     *
     * @param array<string, mixed> $meta
     */
    public function buildFilename(array $meta = []): string
    {
        $parts = ['Data_Siswa'];

        if (!empty($meta['class_name'])) {
            $classSlug = preg_replace('/[^A-Za-z0-9\-]+/', '_', (string) $meta['class_name']);
            $parts[] = 'Kelas_' . trim((string) $classSlug, '_');
        } elseif (($meta['scope'] ?? 'active') === 'all') {
            $parts[] = 'Semua';
        } else {
            $parts[] = 'Aktif';
        }

        if (($meta['sheet_mode'] ?? 'combined') === 'per_class') {
            $parts[] = 'PerKelas';
        }

        $parts[] = date('Y-m-d_His');

        return implode('_', $parts) . '.xlsx';
    }

    /**
     * Mengisi satu worksheet dengan kop laporan, header tabel, dan baris data siswa.
     *
     * @param array<int, array<string, mixed>> $students
     * @param array<string, array{label: string, type: string}> $columns
     */
    private function populateWorksheet(
        Worksheet $sheet,
        array $students,
        array $columns,
        string $schoolName,
        string $filterSummary
    ): void {
        $totalCols = count($columns) + 1; // +1 untuk kolom "No"
        $lastColLetter = Coordinate::stringFromColumnIndex($totalCols);

        // Baris 1-3: Kop Ringkas
        $sheet->setCellValue('A1', strtoupper($schoolName));
        $sheet->mergeCells("A1:{$lastColLetter}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setARGB('FF1E3A8A');

        $sheet->setCellValue('A2', 'DATA SISWA ESPATA' . ($filterSummary !== '' ? ' — ' . $filterSummary : ''));
        $sheet->mergeCells("A2:{$lastColLetter}2");
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(10);

        $sheet->setCellValue(
            'A3',
            'Diekspor pada: ' . date('d/m/Y H:i') . ' WIB | Jumlah Data: ' . count($students) . ' siswa'
        );
        $sheet->mergeCells("A3:{$lastColLetter}3");
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(9)->getColor()->setARGB('FF64748B');

        // Baris 5: Header Tabel
        $headerRow = 5;
        $sheet->setCellValue('A' . $headerRow, 'No');

        $colIdx = 2;
        $columnKeys = array_keys($columns);
        foreach ($columns as $meta) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx);
            $sheet->setCellValue($colLetter . $headerRow, $meta['label']);
            $colIdx++;
        }

        $headerRange = "A{$headerRow}:{$lastColLetter}{$headerRow}";
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => [
                'bold'  => true,
                'color' => ['argb' => 'FFFFFFFF'],
                'size'  => 10,
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF1E40AF'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['argb' => 'FFCBD5E1'],
                ],
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(24);

        // Baris 6+: Data Siswa
        $rowNum = $headerRow + 1;
        if (empty($students)) {
            $sheet->setCellValue("A{$rowNum}", 'Tidak ada data siswa yang sesuai dengan kriteria ekspor.');
            $sheet->mergeCells("A{$rowNum}:{$lastColLetter}{$rowNum}");
            $sheet->getStyle("A{$rowNum}")->getFont()->setItalic(true)->getColor()->setARGB('FF64748B');
            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        } else {
            $no = 1;
            $applyZebra = count($students) <= 1500; // Hemat memori di shared hosting bila ribuan baris

            foreach ($students as $student) {
                $sheet->setCellValueExplicit("A{$rowNum}", $no, DataType::TYPE_NUMERIC);

                $colIdx = 2;
                foreach ($columnKeys as $key) {
                    $colMeta = $columns[$key];
                    $colLetter = Coordinate::stringFromColumnIndex($colIdx);
                    $rawValue = $student[$key] ?? '';
                    $cleanValue = $this->sanitizeCellValue($rawValue, $colMeta['type']);

                    // Paksa TYPE_STRING agar NISN, NIK, dan No. HP tidak rusak di Excel
                    $sheet->setCellValueExplicit($colLetter . $rowNum, $cleanValue, DataType::TYPE_STRING);
                    $colIdx++;
                }

                if ($applyZebra && $no % 2 === 0) {
                    $sheet->getStyle("A{$rowNum}:{$lastColLetter}{$rowNum}")->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setARGB('FFF8FAFC');
                }

                $no++;
                $rowNum++;
            }

            $lastDataRow = $rowNum - 1;
            $sheet->getStyle("A{$headerRow}:{$lastColLetter}{$lastDataRow}")->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)
                ->getColor()->setARGB('FFCBD5E1');
            $sheet->getStyle("A6:A{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        // Freeze Pane & AutoFilter
        $sheet->freezePane('A6');
        $sheet->setAutoFilter($headerRange);

        // Auto-size kolom dengan batas maksimal agar tetap nyaman dibaca
        $sheet->getColumnDimension('A')->setWidth(6);
        for ($i = 2; $i <= $totalCols; $i++) {
            $colLetter = Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }
        $sheet->calculateColumnWidths();
        for ($i = 2; $i <= $totalCols; $i++) {
            $colLetter = Coordinate::stringFromColumnIndex($i);
            $width = $sheet->getColumnDimension($colLetter)->getWidth();
            if ($width > 42) {
                $sheet->getColumnDimension($colLetter)->setAutoSize(false);
                $sheet->getColumnDimension($colLetter)->setWidth(42);
            } elseif ($width < 12) {
                $sheet->getColumnDimension($colLetter)->setAutoSize(false);
                $sheet->getColumnDimension($colLetter)->setWidth(12);
            }
        }
    }
}
