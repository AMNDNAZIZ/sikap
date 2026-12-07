<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\PdfGenerator;
use App\Models\AcademicYearModel;
use App\Models\ClassModel;
use App\Models\SchoolModel;
use App\Models\StudentModel;
use App\Models\StudentMutationModel;
use App\Models\StudentRecordModel;
use App\Models\UserModel;
use App\Services\MutationLetterService;

class StudentMutation extends BaseController
{
    protected $mutationModel;
    protected $studentModel;
    protected $recordModel;
    protected $userModel;
    protected $classModel;
    protected $yearModel;
    protected $schoolModel;
    protected MutationLetterService $letterService;

    public function __construct()
    {
        $this->mutationModel = new StudentMutationModel();
        $this->studentModel  = new StudentModel();
        $this->recordModel   = new StudentRecordModel();
        $this->userModel     = new UserModel();
        $this->classModel    = new ClassModel();
        $this->yearModel     = new AcademicYearModel();
        $this->schoolModel   = new SchoolModel();
        $this->letterService = new MutationLetterService();
    }

    public function index()
    {
        require_permission('student_mutation.manage');

        $params = [
            'type'      => $this->request->getGet('type'),
            'status'    => $this->request->getGet('status'),
            'date_from' => $this->request->getGet('date_from'),
            'date_to'   => $this->request->getGet('date_to'),
            'search'    => $this->request->getGet('search'),
        ];

        $builder = $this->mutationModel->getFiltered(array_filter($params));

        $data = [
            'title'     => 'Buku Mutasi Siswa',
            'mutations' => $builder->paginate(15),
            'pager'     => $builder->pager,
            'filters'   => $params,
        ];

        return view('admin/student_mutation/index', $data);
    }

    public function create()
    {
        require_permission('student_mutation.manage');

        $school     = $this->schoolModel->first() ?: [];
        $isSdSchool = $this->letterService->isSdSchool($school);

        $data = [
            'title'             => 'Tambah Mutasi',
            'isSdSchool'        => $isSdSchool,
            'nextLetterNumber'  => $isSdSchool ? $this->letterService->previewNextLetterNumber() : null,
            'defaultSemester'   => $this->letterService->getDefaultSemester(),
            'defaultEnclosures' => MutationLetterService::DEFAULT_ENCLOSURES,
            'students'          => $this->studentModel
                ->select('students.id, students.nisn, students.nis, students.name, classes.name as class_name')
                ->join('student_records sr', 'sr.student_id = students.id')
                ->where('sr.status', 'aktif')
                ->join('academic_years ay', 'ay.id = sr.academic_year_id')
                ->where('ay.is_active', 1)
                ->join('classes', 'classes.id = sr.class_id', 'left')
                ->orderBy('students.name', 'ASC')
                ->findAll(),
            'classes'       => $this->classModel->orderBy('name', 'ASC')->findAll(),
            'activeClasses' => $this->classModel->where('is_active', 1)->orderBy('name', 'ASC')->findAll(),
        ];

        return view('admin/student_mutation/create', $data);
    }

    /**
     * Endpoint AJAX auto-isi data siswa, orang tua (Ibu -> Ayah -> Wali),
     * kelas aktif, semester, dan pengecekan kasus BK aktif.
     */
    public function studentInfo($studentId)
    {
        require_permission('student_mutation.manage');

        $info = $this->letterService->getStudentAutofill((int) $studentId);
        if (! $info) {
            return $this->response->setStatusCode(404)->setJSON([
                'ok'    => false,
                'error' => 'Siswa tidak ditemukan.',
            ]);
        }

        return $this->response->setJSON(array_merge(['ok' => true], $info));
    }

    public function store()
    {
        require_permission('student_mutation.manage');

        $post = $this->request->getPost();
        $type = $post['type'] ?? '';

        $rules = [
            'type'          => 'required|in_list[masuk,keluar,pindah_kelas]',
            'mutation_date' => 'required|valid_date',
        ];

        if ($type === 'masuk') {
            $rules['from_school'] = 'required|max_length[200]';
            $rules['to_class_id'] = 'required|numeric';
        } elseif ($type === 'keluar') {
            $rules['student_id'] = 'required|numeric';
            $rules['to_school']  = 'required|max_length[200]';
        } elseif ($type === 'pindah_kelas') {
            $rules['student_id']  = 'required|numeric';
            $rules['to_class_id'] = 'required|numeric';
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode('<br>', $this->validator->getErrors()));
        }

        // Alur khusus Mutasi Keluar jenjang SD: langsung aktif tanpa approval,
        // bernomor surat otomatis + QR validasi + snapshot paket 4 surat F4
        $school = $this->schoolModel->first() ?: [];
        if ($type === 'keluar' && $this->letterService->isSdSchool($school)) {
            $user       = session()->get('user') ?: [];
            $attachment = $this->request->getFile('attachment');
            $result     = $this->letterService->createOutgoingSdMutation($post, $user, $school, $attachment);

            if (! $result['ok']) {
                return redirect()->back()->withInput()->with('error', $result['error'] ?? 'Gagal menyimpan mutasi keluar.');
            }

            return redirect()->to('/admin/student-mutation/show/' . $result['id'])
                ->with('success', 'Mutasi keluar berhasil disimpan (Nomor Surat: <strong>' . esc($result['letter_number']) . '</strong>). Status siswa otomatis menjadi <strong>Mutasi Keluar</strong>. Silakan cetak paket surat F4.');
        }

        // Alur lama untuk Mutasi Masuk, Pindah Kelas, dan jenjang non-SD (tetap tidak berubah)
        $mutationData = [
            'type'          => $type,
            'mutation_date' => $post['mutation_date'],
            'reason'        => ! empty($post['reason']) ? trim($post['reason']) : null,
            'letter_number' => ! empty($post['letter_number']) ? trim($post['letter_number']) : null,
            'from_school'   => ! empty($post['from_school']) ? trim($post['from_school']) : null,
            'to_school'     => ! empty($post['to_school']) ? trim($post['to_school']) : null,
            'from_class_id' => ! empty($post['from_class_id']) ? (int) $post['from_class_id'] : null,
            'to_class_id'   => ! empty($post['to_class_id']) ? (int) $post['to_class_id'] : null,
            'status'        => 'pending',
        ];

        if ($type === 'masuk') {
            $nisn    = $post['nisn'] ?? '';
            $student = ! empty($nisn) ? $this->studentModel->where('nisn', $nisn)->first() : null;

            if ($student) {
                $mutationData['student_id'] = $student['id'];
            } else {
                $mutationData['student_id']   = null;
                $mutationData['_new_student'] = [
                    'nisn'        => $post['nisn'] ?? '',
                    'nis'         => $post['nis'] ?? '',
                    'name'        => $post['student_name'] ?? '',
                    'gender'      => $post['gender'] ?? 'L',
                    'birth_place' => $post['birth_place'] ?? '',
                    'birth_date'  => ! empty($post['birth_date']) ? $post['birth_date'] : null,
                ];
            }
        } else {
            $studentId                  = ! empty($post['student_id']) ? (int) $post['student_id'] : null;
            $mutationData['student_id'] = $studentId;

            if (empty($mutationData['from_class_id']) && $studentId > 0) {
                $activeYear = $this->yearModel->where('is_active', 1)->first();
                if ($activeYear) {
                    $record = $this->recordModel
                        ->where('student_id', $studentId)
                        ->where('academic_year_id', $activeYear['id'])
                        ->where('status', 'aktif')
                        ->first();
                    if ($record && ! empty($record['class_id'])) {
                        $mutationData['from_class_id'] = (int) $record['class_id'];
                    }
                }
            }
        }

        $attachment = $this->request->getFile('attachment');
        if ($attachment && $attachment->isValid() && ! $attachment->hasMoved()) {
            $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
            if (in_array($attachment->getMimeType(), $allowedTypes, true)) {
                $dir = WRITEPATH . 'uploads/mutations/';
                if (! is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                $newName = $attachment->getRandomName();
                $attachment->move($dir, $newName);
                $mutationData['attachment'] = 'uploads/mutations/' . $newName;
            }
        }

        $newStudentData = $mutationData['_new_student'] ?? null;
        unset($mutationData['_new_student']);

        if ($type === 'masuk' && $newStudentData) {
            $mutationData['note']       = ($mutationData['note'] ?? '') . "\n[DATA_SISWA_BARU]" . json_encode($newStudentData);
            $mutationData['student_id'] = null;
        }

        $this->mutationModel->insert($mutationData);

        return redirect()->to('/admin/student-mutation')->with('success', 'Mutasi berhasil dibuat dan menunggu persetujuan.');
    }

    public function show($id)
    {
        require_permission('student_mutation.manage');

        $mutation = $this->mutationModel->getWithStudent($id);
        if (! $mutation) {
            return redirect()->to('/admin/student-mutation')->with('error', 'Data mutasi tidak ditemukan.');
        }

        $snapshot = null;
        if (! empty($mutation['letter_snapshot'])) {
            $decoded = json_decode((string) $mutation['letter_snapshot'], true);
            if (is_array($decoded)) {
                $snapshot = $decoded;
            }
        }

        $signedHistory = [];
        if (! empty($mutation['signed_file_history'])) {
            $decodedHist = json_decode((string) $mutation['signed_file_history'], true);
            if (is_array($decodedHist)) {
                $signedHistory = $decodedHist;
            }
        }

        $data = [
            'title'         => 'Detail Mutasi',
            'mutation'      => $mutation,
            'snapshot'      => $snapshot,
            'isPaketSd'     => ($mutation['type'] === 'keluar' && ! empty($snapshot)),
            'signedHistory' => $signedHistory,
            'activityLogs'  => $this->letterService->getActivityLogs((int) $id),
        ];

        return view('admin/student_mutation/show', $data);
    }

    public function approve($id)
    {
        require_permission('student_mutation.manage');

        $mutation = $this->mutationModel->find($id);
        if (! $mutation || $mutation['status'] !== 'pending') {
            return redirect()->to('/admin/student-mutation')->with('error', 'Mutasi tidak valid atau sudah diproses.');
        }

        $user = session()->get('user');
        $db   = db_connect();
        $db->transStart();

        $year = $this->yearModel->where('is_active', 1)->first();

        switch ($mutation['type']) {
            case 'masuk':
                $this->_processMasuk($mutation, $year);
                break;
            case 'keluar':
                $this->_processKeluar($mutation);
                break;
            case 'pindah_kelas':
                $this->_processPindahKelas($mutation, $year);
                break;
        }

        $this->mutationModel->update($id, [
            'status'      => 'approved',
            'approved_by' => $user['id'],
            'approved_at' => date('Y-m-d H:i:s'),
        ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to('/admin/student-mutation/show/' . $id)->with('error', 'Gagal memproses persetujuan mutasi.');
        }

        return redirect()->to('/admin/student-mutation/show/' . $id)->with('success', 'Mutasi berhasil disetujui.');
    }

    public function reject($id)
    {
        require_permission('student_mutation.manage');

        $mutation = $this->mutationModel->find($id);
        if (! $mutation || $mutation['status'] !== 'pending') {
            return redirect()->to('/admin/student-mutation')->with('error', 'Mutasi tidak valid atau sudah diproses.');
        }

        $user = session()->get('user');
        $note = $this->request->getPost('note') ?? '';

        $this->mutationModel->update($id, [
            'status'      => 'rejected',
            'approved_by' => $user['id'],
            'approved_at' => date('Y-m-d H:i:s'),
            'note'        => $note,
        ]);

        return redirect()->to('/admin/student-mutation/show/' . $id)->with('success', 'Mutasi ditolak.');
    }

    /**
     * Batalkan mutasi keluar SD (hanya jika belum ada PDF final bertanda tangan).
     */
    public function cancel($id)
    {
        require_permission('student_mutation.manage');

        $user   = session()->get('user') ?: [];
        $reason = (string) ($this->request->getPost('cancel_reason') ?? '');

        $result = $this->letterService->cancelMutation((int) $id, $reason, $user);
        if (! $result['ok']) {
            return redirect()->to('/admin/student-mutation/show/' . $id)->with('error', $result['error'] ?? 'Gagal membatalkan mutasi.');
        }

        return redirect()->to('/admin/student-mutation/show/' . $id)
            ->with('success', 'Mutasi berhasil dibatalkan. Status siswa dikembalikan ke aktif dan surat pengantar telah dicabut.');
    }

    /**
     * Unggah dokumen final PDF yang sudah ditandatangani & distempel basah (maks 5 MB).
     */
    public function uploadSigned($id)
    {
        require_permission('student_mutation.manage');

        $mutation = $this->mutationModel->find($id);
        if (! $mutation || $mutation['type'] !== 'keluar' || $mutation['status'] !== 'approved') {
            return redirect()->to('/admin/student-mutation/show/' . $id)
                ->with('error', 'Unggah dokumen final hanya tersedia untuk mutasi keluar yang berstatus berlaku.');
        }

        $file = $this->request->getFile('signed_pdf');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return redirect()->to('/admin/student-mutation/show/' . $id)
                ->with('error', 'Berkas PDF tidak valid atau gagal diunggah.');
        }

        // Batas ukuran 5 MB
        $maxBytes = 5 * 1024 * 1024;
        if ($file->getSize() > $maxBytes) {
            return redirect()->to('/admin/student-mutation/show/' . $id)
                ->with('error', 'Ukuran berkas melebihi batas maksimal 5 MB.');
        }

        // Validasi ekstensi .pdf
        $ext = strtolower((string) $file->getClientExtension());
        if ($ext !== 'pdf') {
            return redirect()->to('/admin/student-mutation/show/' . $id)
                ->with('error', 'Hanya berkas berformat PDF (.pdf) yang diizinkan.');
        }

        // Validasi isi berkas (magic bytes "%PDF-" + MIME finfo), bukan hanya ekstensi
        $tmpPath = $file->getTempName();
        $fh      = @fopen($tmpPath, 'rb');
        $header  = $fh ? fread($fh, 5) : '';
        if ($fh) {
            fclose($fh);
        }

        $finfoMime = '';
        if (function_exists('finfo_open')) {
            $finfo     = finfo_open(FILEINFO_MIME_TYPE);
            $finfoMime = $finfo ? (string) finfo_file($finfo, $tmpPath) : '';
            if ($finfo) {
                finfo_close($finfo);
            }
        }

        $validMime = ($finfoMime === '' || in_array($finfoMime, ['application/pdf', 'application/x-pdf', 'application/acrobat'], true));
        if ($header !== '%PDF-' || ! $validMime) {
            return redirect()->to('/admin/student-mutation/show/' . $id)
                ->with('error', 'Isi berkas bukan dokumen PDF yang sah. Pastikan Anda mengunggah file PDF asli.');
        }

        // Simpan di direktori non-publik writable/uploads/mutations/signed/
        $dir = WRITEPATH . 'uploads/mutations/signed/';
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }

        $randomName   = 'mutasi_' . (int) $id . '_' . bin2hex(random_bytes(12)) . '.pdf';
        $relativePath = 'uploads/mutations/signed/' . $randomName;

        try {
            $file->move($dir, $randomName);
        } catch (\Throwable $e) {
            log_message('error', '[StudentMutation::uploadSigned] ' . $e->getMessage());
            return redirect()->to('/admin/student-mutation/show/' . $id)
                ->with('error', 'Gagal menyimpan berkas PDF di server.');
        }

        // Arsipkan berkas lama jika ini merupakan unggah ulang
        $history = [];
        if (! empty($mutation['signed_file_history'])) {
            $decoded = json_decode((string) $mutation['signed_file_history'], true);
            if (is_array($decoded)) {
                $history = $decoded;
            }
        }
        if (! empty($mutation['signed_file'])) {
            $history[] = [
                'file'        => $mutation['signed_file'],
                'uploaded_at' => $mutation['signed_at'],
                'uploaded_by' => $mutation['signed_by'],
                'archived_at' => date('Y-m-d H:i:s'),
            ];
        }

        $user = session()->get('user') ?: [];
        $this->mutationModel->update($id, [
            'signed_file'         => $relativePath,
            'signed_file_history' => ! empty($history) ? json_encode($history, JSON_UNESCAPED_UNICODE) : null,
            'signed_at'           => date('Y-m-d H:i:s'),
            'signed_by'           => (int) ($user['id'] ?? 0),
        ]);

        $this->letterService->logAudit(
            ! empty($mutation['signed_file']) ? 'reupload_signed_mutasi_keluar' : 'upload_signed_mutasi_keluar',
            (int) $id,
            ! empty($mutation['signed_file']) ? ['signed_file' => $mutation['signed_file']] : null,
            ['signed_file' => $relativePath, 'size_bytes' => $file->getSize()]
        );

        return redirect()->to('/admin/student-mutation/show/' . $id)
            ->with('success', 'Dokumen PDF final bertanda tangan berhasil diunggah.');
    }

    /**
     * Unduh / lihat dokumen PDF final bertanda tangan melalui controller berizin (non-publik).
     */
    public function downloadSigned($id)
    {
        require_permission('student_mutation.manage');

        $mutation = $this->mutationModel->find($id);
        if (! $mutation || empty($mutation['signed_file'])) {
            return redirect()->to('/admin/student-mutation/show/' . $id)
                ->with('error', 'Dokumen PDF bertanda tangan tidak ditemukan.');
        }

        $baseDir  = realpath(WRITEPATH . 'uploads/mutations/signed');
        $fullPath = realpath(WRITEPATH . ltrim((string) $mutation['signed_file'], '/\\'));

        if (! $baseDir || ! $fullPath || strpos($fullPath, $baseDir) !== 0 || ! is_file($fullPath)) {
            return redirect()->to('/admin/student-mutation/show/' . $id)
                ->with('error', 'Berkas dokumen tidak ditemukan di penyimpanan server.');
        }

        $mode        = $this->request->getGet('mode') === 'download' ? 'attachment' : 'inline';
        $safeNum     = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($mutation['letter_number'] ?: ('mutasi_' . $id)));
        $downloadName = 'Mutasi_Final_' . $safeNum . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Disposition', $mode . '; filename="' . $downloadName . '"')
            ->setBody((string) file_get_contents($fullPath));
    }

    public function print($id)
    {
        require_permission('student_mutation.manage');

        $mutation = $this->mutationModel->getWithStudent($id);
        if (! $mutation) {
            return redirect()->to('/admin/student-mutation')->with('error', 'Data mutasi tidak ditemukan.');
        }

        // Paket Surat Mutasi Keluar SD (F4, 1:1 contoh dokumen, memakai snapshot immutable)
        if ($mutation['type'] === 'keluar' && ! empty($mutation['letter_snapshot'])) {
            $snapshot = json_decode((string) $mutation['letter_snapshot'], true);
            if (is_array($snapshot)) {
                $doc = (string) ($this->request->getGet('doc') ?? 'paket');
                if (! in_array($doc, ['paket', '1', '2', '3', '4'], true)) {
                    $doc = 'paket';
                }

                $qrCodeId  = $snapshot['qr_code_id'] ?? ($mutation['qr_code_id'] ?? null);
                $qrDataUri = $this->letterService->generateQrDataUri($qrCodeId);

                $this->letterService->logAudit('print_mutasi_keluar', (int) $id, null, ['doc' => $doc]);

                // Lepaskan kunci session sebelum render PDF (Aturan Shared Hosting)
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_write_close();
                }

                $safeNum  = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($mutation['letter_number'] ?: ('mutasi_' . $id)));
                $docLabel = match ($doc) {
                    '1'     => 'surat_pengantar',
                    '2'     => 'sk_dapodik',
                    '3'     => 'sk_kelakuan_baik',
                    '4'     => 'surat_permohonan',
                    default => 'paket_mutasi_keluar',
                };
                $filename = $docLabel . '_' . $safeNum . '.pdf';

                // Kertas F4 / Folio exact 1:1 dengan MediaBox contoh PDF (612.1 x 936.1 pt)
                $paperF4 = [0, 0, 612.1, 936.1];

                $pdfGen = new PdfGenerator();
                $pdfGen->stream(
                    'admin/student_mutation/pdf/paket_mutasi_keluar_sd',
                    [
                        'mutation'    => $mutation,
                        'snapshot'    => $snapshot,
                        'doc'         => $doc,
                        'qr_data_uri' => $qrDataUri,
                    ],
                    $filename,
                    'portrait',
                    false, // Kop dibuat berupa teks + logo daerah langsung di template (bukan kop gambar)
                    false,
                    $paperF4
                );
                return;
            }
        }

        // Fallback mutasi lama / mutasi masuk / pindah kelas / non-SD (tetap template lama)
        $school = $this->schoolModel->first() ?: [];
        $data   = [
            'mutation' => $mutation,
            'school'   => $school,
        ];

        if ($mutation['type'] === 'masuk') {
            $template = 'admin/student_mutation/pdf/surat_mutasi_masuk';
            $filename = 'surat_mutasi_masuk_' . $mutation['id'] . '.pdf';
        } else {
            $template = 'admin/student_mutation/pdf/surat_mutasi_keluar';
            $filename = 'surat_mutasi_' . $mutation['type'] . '_' . $mutation['id'] . '.pdf';
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $pdfGen = new PdfGenerator();
        $pdfGen->stream($template, $data, $filename, 'portrait', true);
    }

    public function delete($id)
    {
        require_permission('student_mutation.manage');

        $mutation = $this->mutationModel->find($id);
        if (! $mutation || $mutation['status'] === 'approved') {
            return redirect()->to('/admin/student-mutation')->with('error', 'Mutasi yang sudah disetujui tidak bisa dihapus.');
        }

        if (! empty($mutation['attachment'])) {
            $filePath = WRITEPATH . $mutation['attachment'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }

        $this->mutationModel->delete($id);

        return redirect()->to('/admin/student-mutation')->with('success', 'Mutasi berhasil dihapus.');
    }

    private function _processMasuk(array $mutation, $year): void
    {
        $noteData  = $mutation['note'] ?? '';
        $studentId = $mutation['student_id'];

        if (empty($studentId) && preg_match('/\[DATA_SISWA_BARU\](.*)/s', $noteData, $matches)) {
            $newStudent = json_decode(trim($matches[1]), true);

            if ($newStudent && ! empty($newStudent['name'])) {
                $username = ! empty($newStudent['nisn']) ? $newStudent['nisn'] : 'mutasi_' . time();
                $password = ! empty($newStudent['nisn']) ? $newStudent['nisn'] : 'mutasi123';

                $this->userModel->insert([
                    'username'     => $username,
                    'password'     => password_hash($password, PASSWORD_DEFAULT),
                    'fullname'     => $newStudent['name'],
                    'role_id'      => 5,
                    'related_type' => 'student',
                    'is_active'    => 1,
                ]);
                $userId = $this->userModel->getInsertID();

                $this->studentModel->insert([
                    'nisn'              => $newStudent['nisn'],
                    'nis'               => $newStudent['nis'],
                    'name'              => $newStudent['name'],
                    'gender'            => $newStudent['gender'],
                    'birth_place'       => $newStudent['birth_place'],
                    'birth_date'        => $newStudent['birth_date'],
                    'user_id'           => $userId,
                    'registration_type' => 'Mutasi Masuk',
                ]);
                $studentId = $this->studentModel->getInsertID();

                if ($userId && $studentId) {
                    $this->userModel->update($userId, ['related_id' => $studentId]);
                }

                $this->mutationModel->update($mutation['id'], ['student_id' => $studentId]);
            }
        }

        if ($studentId && $year) {
            $existing = $this->recordModel
                ->where('student_id', $studentId)
                ->where('academic_year_id', $year['id'])
                ->first();

            if ($existing) {
                $this->recordModel->update($existing['id'], [
                    'class_id' => $mutation['to_class_id'],
                    'status'   => 'aktif',
                ]);
            } else {
                $this->recordModel->insert([
                    'student_id'       => $studentId,
                    'academic_year_id' => $year['id'],
                    'class_id'         => $mutation['to_class_id'],
                    'status'           => 'aktif',
                ]);
            }

            $student = $this->studentModel->find($studentId);
            if ($student && ! empty($student['user_id'])) {
                $this->userModel->update($student['user_id'], ['is_active' => 1]);
            }
        }
    }

    private function _processKeluar(array $mutation): void
    {
        $studentId = $mutation['student_id'];
        $year      = $this->yearModel->where('is_active', 1)->first();

        if ($studentId && $year) {
            $record = $this->recordModel
                ->where('student_id', $studentId)
                ->where('academic_year_id', $year['id'])
                ->first();

            if ($record) {
                $this->recordModel->update($record['id'], ['status' => 'mutasi_keluar']);
            }

            $student = $this->studentModel->find($studentId);
            if ($student && ! empty($student['user_id'])) {
                $this->userModel->update($student['user_id'], ['is_active' => 0]);
            }
        }
    }

    private function _processPindahKelas(array $mutation, $year): void
    {
        $studentId = $mutation['student_id'];

        if ($studentId && $year) {
            $record = $this->recordModel
                ->where('student_id', $studentId)
                ->where('academic_year_id', $year['id'])
                ->first();

            if ($record) {
                $this->recordModel->update($record['id'], [
                    'class_id' => $mutation['to_class_id'],
                ]);
            }
        }
    }
}
