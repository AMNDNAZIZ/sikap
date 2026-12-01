<?php

namespace Tests\Unit;

use App\Services\StudentExportService;
use CodeIgniter\Test\CIUnitTestCase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class StudentExportServiceTest extends CIUnitTestCase
{
    private StudentExportService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new StudentExportService();
    }

    public function testForbiddenSensitiveColumnsAreNeverAllowed(): void
    {
        $allowed = $this->service->getAllowedColumns();

        $this->assertArrayNotHasKey('plain_password', $allowed);
        $this->assertArrayNotHasKey('password', $allowed);
        $this->assertArrayNotHasKey('user_id', $allowed);
        $this->assertArrayNotHasKey('photo', $allowed);

        $resolved = $this->service->resolveColumns(['nisn', 'plain_password', 'user_id', 'name']);
        $this->assertSame(['nisn', 'name'], array_keys($resolved));
    }

    public function testResolveColumnsFallsBackToRingkasWhenEmptyOrInvalid(): void
    {
        $resolved = $this->service->resolveColumns(['kolom_palsu', 'plain_password']);
        $this->assertSame(
            ['nisn', 'nis', 'name', 'gender', 'class_name', 'status'],
            array_keys($resolved)
        );
    }

    public function testSanitizeCellValuePreventsFormulaInjectionAndPreservesCoords(): void
    {
        $this->assertSame("'=CMD|' /C calc'!A0", $this->service->sanitizeCellValue("=CMD|' /C calc'!A0"));
        $this->assertSame("'+1+1", $this->service->sanitizeCellValue('+1+1'));
        $this->assertSame("'@SUM(A1:A2)", $this->service->sanitizeCellValue('@SUM(A1:A2)'));
        $this->assertSame("'-2+3", $this->service->sanitizeCellValue('-2+3'));

        // Koordinat negatif yang valid tidak boleh diawali petik
        $this->assertSame('-6.2088', $this->service->sanitizeCellValue('-6.2088', 'coord'));

        // Format gender, status, tanggal
        $this->assertSame('Laki-laki', $this->service->sanitizeCellValue('L', 'gender'));
        $this->assertSame('Perempuan', $this->service->sanitizeCellValue('P', 'gender'));
        $this->assertSame('Lulus (Alumni)', $this->service->sanitizeCellValue('lulus', 'status'));
        $this->assertSame('15-01-2010', $this->service->sanitizeCellValue('2010-01-15', 'date'));
    }

    public function testSanitizeSheetTitleHandlesInvalidCharsLengthAndDuplicates(): void
    {
        $used = [];
        $t1 = $this->service->sanitizeSheetTitle('Kelas VII/A: [Unggulan] * Baru 2026/2027', $used);
        $t2 = $this->service->sanitizeSheetTitle('Kelas VII/A: [Unggulan] * Baru 2026/2027', $used);

        $this->assertLessThanOrEqual(31, mb_strlen($t1));
        $this->assertLessThanOrEqual(31, mb_strlen($t2));
        $this->assertDoesNotMatchRegularExpression('/[\\\\\/\?\*\:\[\]]/', $t1);
        $this->assertNotSame($t1, $t2);
    }

    public function testBuildSpreadsheetCombinedPreservesLongDigitsAsText(): void
    {
        $students = [
            [
                'nisn'       => '0081234567',
                'nik'        => '3275011501100001',
                'name'       => 'Budi Santoso',
                'phone'      => '081234567890',
                'class_name' => 'VII-A',
                'status'     => 'aktif',
            ],
        ];
        $columns = $this->service->resolveColumns(['nisn', 'nik', 'name', 'phone', 'class_name', 'status']);

        $spreadsheet = $this->service->buildSpreadsheet($students, $columns, [
            'school_name'    => 'SMPN 1 Contoh',
            'scope'          => 'active',
            'sheet_mode'     => 'combined',
            'filter_summary' => 'Siswa Aktif',
        ]);

        $this->assertSame(1, $spreadsheet->getSheetCount());
        $sheet = $spreadsheet->getActiveSheet();

        // Baris 6 adalah baris data pertama (A6 = No, B6 = NISN, C6 = Nama, D6 = NIK, E6 = Kelas, F6 = Status, G6 = No HP)
        $this->assertSame(1, $sheet->getCell('A6')->getValue());
        $this->assertSame('0081234567', $sheet->getCell('B6')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B6')->getDataType());
        $this->assertSame('3275011501100001', $sheet->getCell('D6')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('D6')->getDataType());
        $this->assertSame('081234567890', $sheet->getCell('G6')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('G6')->getDataType());
    }

    public function testBuildSpreadsheetPerClassSeparatesActiveClassesAndNonActive(): void
    {
        $students = [
            ['nisn' => '1001', 'name' => 'Ani', 'class_name' => 'VII-A', 'class_is_active' => 1, 'status' => 'aktif'],
            ['nisn' => '1002', 'name' => 'Budi', 'class_name' => 'VII-B', 'class_is_active' => 1, 'status' => 'aktif'],
            ['nisn' => '1003', 'name' => 'Citra', 'class_name' => 'IX-A', 'class_is_active' => 1, 'status' => 'lulus'],
            ['nisn' => '1004', 'name' => 'Dedi', 'class_name' => 'VIII-A', 'class_is_active' => 1, 'status' => 'pindah'],
        ];
        $columns = $this->service->resolveColumns(['nisn', 'name', 'class_name', 'status']);

        $spreadsheet = $this->service->buildSpreadsheet($students, $columns, [
            'school_name'    => 'SMPN 1 Contoh',
            'scope'          => 'all',
            'sheet_mode'     => 'per_class',
            'filter_summary' => 'Semua Siswa',
        ]);

        $sheetTitles = $spreadsheet->getSheetNames();
        $this->assertSame(['VII-A', 'VII-B', 'Non-Aktif & Lainnya'], $sheetTitles);

        // Pastikan tab VII-A hanya berisi 1 siswa (baris 6), tidak ada baris 7
        $this->assertSame('Ani', $spreadsheet->getSheetByName('VII-A')->getCell('C6')->getValue());
        $this->assertNull($spreadsheet->getSheetByName('VII-A')->getCell('C7')->getValue());

        // Pastikan tab Non-Aktif & Lainnya berisi Citra (lulus) dan Dedi (pindah)
        $nonActiveSheet = $spreadsheet->getSheetByName('Non-Aktif & Lainnya');
        $this->assertSame('Citra', $nonActiveSheet->getCell('C6')->getValue());
        $this->assertSame('Dedi', $nonActiveSheet->getCell('C7')->getValue());
    }
}
