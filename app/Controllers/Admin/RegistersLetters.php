<?php

namespace App\Controllers\Admin;

use App\Models\OutgoingLetterModel;
use App\Models\SchoolModel;
use App\Models\SettingsModel;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

trait RegistersLetters
{
    public function registrationForm(string $kind)
    {
        $sk = $kind === 'sk';
        $settings = new SettingsModel();
        $principal = $this->getPrincipalInfo((new SchoolModel())->first(), $settings);
        return view('admin/surat/keluar/registration', [
            'title' => $sk ? 'Registrasi Nomor SK' : 'Registrasi Nomor Surat',
            'sk' => $sk,
            'principal' => $principal['name'],
            'code' => $settings->getValue('default_classification_code') ?: 'PK.01.01',
            'padding' => (int) ($settings->getValue('letter_number_padding') ?? 3),
            'next' => $this->model->estimateSequence((int) date('Y'), $sk),
        ]);
    }

    public function registerNumber(string $kind)
    {
        $sk = $kind === 'sk';
        $post = $this->request->getPost();
        $rules = [
            'issued_at' => 'required|valid_date[Y-m-d]',
            'subject' => 'required|max_length[500]',
            'signer' => 'required|max_length[255]',
            'notes' => 'permit_empty|max_length[1000]',
            'mode' => 'required|in_list[auto,manual]',
        ];
        if (!$sk) {
            $rules['recipient_name'] = 'required|max_length[255]';
            $rules['classification_code'] = 'required|max_length[50]';
        }
        if (($post['mode'] ?? '') === 'manual') {
            $rules['manual'] = $sk ? 'required|regex_match[/^[0-9]{1,9}$/]|greater_than[0]' : 'required|max_length[100]';
        }
        foreach ($rules as $field => $rule) {
            $post[$field] = is_string($post[$field] ?? null) ? trim($post[$field]) : '';
        }
        if (!$this->validateData($post, $rules) || (int) $post['issued_at'] < 1000) {
            return redirect()->back()->withInput()->with('error', 'Periksa tanggal dan isian wajib. Nomor manual SK harus berupa angka positif.');
        }
        $manual = $post['mode'] === 'manual' ? $post['manual'] : '';
        if (!$sk && preg_match('/^\d+\s+tahun\s+\d{4}$/i', $manual)) {
            return redirect()->back()->withInput()->with('error', 'Gunakan Registrasi Nomor SK untuk format ini.');
        }
        $settings = new SettingsModel();
        $principal = $this->getPrincipalInfo((new SchoolModel())->first(), $settings);
        $userId = session('user')['id'] ?? session('user_id');
        if (!$userId) {
            return redirect()->back()->with('error', 'Sesi pengguna tidak tersedia. Silakan masuk kembali.');
        }
        try {
            $id = $this->model->reserveNumber([
                'qr_code_id' => $this->generateUuid4(),
                'letter_type' => 'register_' . $kind,
                'issued_at' => $post['issued_at'],
                'classification_code' => $sk ? null : $post['classification_code'],
                'subject' => $post['subject'],
                'recipient_type' => $sk ? 'internal' : 'eksternal',
                'recipient_name' => $sk ? '-' : $post['recipient_name'],
                'principal_name_snapshot' => $post['signer'],
                'principal_nip_snapshot' => $post['signer'] === $principal['name'] ? $principal['nip'] : '-',
                'external_notes' => $post['notes'],
                'is_external' => 1,
                'created_by' => $userId,
                'status' => 'registered',
            ], $manual, (int) ($settings->getValue('letter_number_padding') ?? 3));
        } catch (\DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', 'Registrasi nomor gagal: {exception}', ['exception' => $e]);
            return redirect()->back()->withInput()->with('error', 'Nomor gagal disimpan. Periksa daftar surat sebelum mencoba lagi.');
        }
        return redirect()->to(base_url('admin/surat-keluar/detail/' . $id))->with('success', 'Nomor terdaftar. Salin nomor dan QR ke dokumen Word.');
    }

    private function registrationDetail(array $letter)
    {
        $url = base_url('verify/' . $letter['qr_code_id']);
        $images = [];
        foreach (['putih' => 0, 'transparan' => 127] as $key => $alpha) {
            $qr = new QrCode($url, size: 720, margin: 96, backgroundColor: new Color(255, 255, 255, $alpha));
            $images[$key] = (new PngWriter())->write($qr)->getDataUri();
        }
        return view('admin/surat/keluar/registered', [
            'title' => OutgoingLetterModel::REGISTER_TYPES[$letter['letter_type']],
            'letter' => $letter,
            'images' => $images,
            'url' => $url,
            'required' => (bool) (new SettingsModel())->getValue('register_pdf_required'),
        ]);
    }

    public function changeRegistration(int $id, string $action)
    {
        $letter = $this->model->find($id);
        $back = redirect()->to(base_url('admin/surat-keluar/detail/' . $id));
        $expected = in_array($action, ['cabut', 'arsip'], true) ? 'active' : 'registered';
        if (!isset(OutgoingLetterModel::REGISTER_TYPES[$letter['letter_type'] ?? '']) || $letter['status'] !== $expected) {
            return $back->with('error', 'Tindakan tidak sesuai dengan status surat saat ini.');
        }
        $path = null;
        $data = ['updated_at' => date('Y-m-d H:i:s')];
        $builder = $this->model->db->table('outgoing_letters')->where('id', $id)->where('status', $expected);
        if ($action === 'batal' || $action === 'cabut') {
            $reason = trim((string) $this->request->getPost('reason'));
            if (mb_strlen($reason) < 10 || mb_strlen($reason) > 500) {
                return $back->with('error', 'Tuliskan alasan sepanjang 10 hingga 500 karakter.');
            }
            $data['status'] = $action === 'batal' ? 'cancelled' : 'revoked';
            $data['revoked_at'] = $data['updated_at'];
            $data['revoke_reason'] = $reason;
        } else {
            $data['status'] = 'active';
            $file = $this->request->getFile('pdf_file');
            if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                if (!$this->validate(['pdf_file' => 'uploaded[pdf_file]|max_size[pdf_file,5120]|ext_in[pdf_file,pdf]|mime_in[pdf_file,application/pdf]'])) {
                    return $back->with('error', 'Gunakan PDF yang valid dengan ukuran maksimal 5 MB.');
                }
                $builder->where('pdf_path', null);
                $data['file_size_bytes'] = $file->getSize();
                $path = 'register_surat/' . $file->getRandomName();
                $data['pdf_path'] = $path;
            } elseif ($action === 'arsip' || (new SettingsModel())->getValue('register_pdf_required')) {
                return $back->with('error', 'PDF final wajib diunggah.');
            }
        }
        try {
            if ($path && !$file->move(WRITEPATH . 'register_surat', basename($path))) {
                throw new \RuntimeException('PDF gagal disimpan.');
            }
            if (!$builder->update($data) || $this->model->db->affectedRows() !== 1) {
                throw new \RuntimeException('Status atau arsip sudah berubah.');
            }
        } catch (\Throwable $e) {
            if ($path && is_file(WRITEPATH . $path)) {
                unlink(WRITEPATH . $path);
            }
            log_message('error', 'Perubahan register gagal: {exception}', ['exception' => $e]);
            return $back->with('error', 'Gagal menyimpan perubahan. Periksa status dan arsip surat.');
        }
        return $back->with('success', 'Register berhasil diperbarui.');
    }

    private function archiveDownload(array $letter)
    {
        $path = (string) $letter['pdf_path'];
        if (!preg_match('~^register_surat/[\w.-]+\.pdf$~i', $path) || !is_file(WRITEPATH . $path)) {
            return redirect()->back()->with('error', 'Arsip PDF belum tersedia.');
        }
        return $this->response->download(WRITEPATH . $path, null)->setFileName('Arsip-' . $letter['id'] . '.pdf');
    }

    public function exportDecisions(string $format)
    {
        $year = (int) ($this->request->getGet('year') ?: date('Y'));
        $rows = [['Nomor SK', 'Tanggal', 'Tentang', 'Penandatangan', 'Status', 'Arsip', 'Alasan']];
        foreach ($this->model->where('letter_type', 'register_sk')->where('YEAR(issued_at)', $year)
            ->orderBy('sequence_number')->findAll() as $item) {
            $rows[] = [$item['letter_number'], $item['issued_at'], $item['subject'], $item['principal_name_snapshot'],
                OutgoingLetterModel::REGISTER_STATUS[$item['status']], $item['pdf_path'] ? 'Ada' : 'Belum', $item['revoke_reason'] ?? ''];
        }
        $name = "Register-SK-$year.$format";
        if ($format === 'pdf') {
            $pdf = new \Dompdf\Dompdf();
            $html = "<h3>ESPATA &middot; Buku Register SK $year</h3><table border='1' cellspacing='0' cellpadding='5' style='font-size:10pt;width:100%;table-layout:fixed;word-wrap:break-word'>";
            foreach ($rows as $row) {
                $html .= '<tr><td>' . implode('</td><td>', esc($row)) . '</td></tr>';
            }
            $pdf->loadHtml($html . '</table>', 'UTF-8');
            $pdf->setPaper('A4', 'landscape');
            $pdf->render();
            return $this->response->download($name, $pdf->output());
        }
        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle("Register SK $year");
        foreach ($rows as $i => $row) {
            foreach ($row as $j => $value) {
                $sheet->setCellValueExplicit([$j + 1, $i + 1], $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
        }
        $sheet->getStyle('A1:G1')->getFont()->setBold(true);
        $sheet->freezePane('A2');
        foreach (['A'=>22, 'B'=>16, 'C'=>55, 'D'=>30, 'E'=>16, 'F'=>12, 'G'=>40] as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }
        $sheet->getStyle('A1:G' . count($rows))->getAlignment()->setWrapText(true);
        ob_start();
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');
        return $this->response->download($name, ob_get_clean());
    }
}
