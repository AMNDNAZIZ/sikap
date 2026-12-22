<?php

use CodeIgniter\Test\CIUnitTestCase;
use Dompdf\Dompdf;

final class SuratCutiKkiTest extends CIUnitTestCase
{
    public function testBeritaAcaraKkiTanpaBankTemplate(): void
    {
        $data = [
            'kki_mulai' => '2026-12-23', 'kki_selesai' => '2026-12-29',
            'kki_tempat' => 'SD Contoh', 'kki_kota' => 'Jakarta',
            'kki_nama1' => 'Dewi & Rani', 'kki_nama2' => 'Rudi Contoh',
            'kki_nip1' => '0123456789', 'kki_nip2' => '9876543210',
            'kki_unit1' => 'SD Contoh', 'kki_unit2' => 'SD Contoh',
            'kki_jabatan1' => 'Guru Kelas', 'kki_jabatan2' => 'Guru Kelas',
        ];
        $html = view('admin/surat/pdf_templates/cuti_kki', [
            'letter' => [
                'letter_type' => 'cuti_kki', 'letter_number' => '123/2026',
                'issued_at' => '2026-12-22', 'letter_data' => $data, 'use_kop' => 0,
            ],
            'school' => ['headmaster' => 'Kepala Contoh', 'principal_nip' => '123'],
            'qr_data_url' => '',
        ]);
        $this->assertSame(2, substr_count($html, 'Dewi &amp; Rani'));
        $this->assertSame(2, substr_count($html, 'Rudi Contoh'));
        $this->assertStringContainsString('Selasa, tanggal 22 Desember 2026', $html);
        $this->assertStringContainsString('23 Desember 2026 sampai dengan tanggal 29 Desember 2026', $html);
        $this->assertStringContainsString('Kepala Contoh', $html);
        $pdf = new Dompdf();
        $pdf->setPaper('A4');
        $pdf->loadHtml($html);
        $pdf->render();
        $this->assertSame(1, $pdf->getCanvas()->get_page_count());
    }
}
