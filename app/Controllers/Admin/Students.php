<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\StudentModel;
use App\Models\ClassModel;
use App\Models\AcademicYearModel;
use App\Models\StudentRecordModel;
use App\Models\UserModel;

class Students extends BaseController
{
    protected $studentModel;
    protected $classModel;
    protected $yearModel;
    protected $recordModel;
    protected $userModel;
    protected $db;

    public function __construct()
    {
        $this->studentModel = new StudentModel();
        $this->classModel = new ClassModel();
        $this->yearModel = new AcademicYearModel();
        $this->recordModel = new StudentRecordModel();
        $this->userModel = new UserModel();
        $this->db = \Config\Database::connect();
    }

    public function index()
    {
        // ✅ Authorization check
        require_permission('students.view');
        
        $classId = $this->request->getGet('class_id');
        $search = $this->request->getGet('search');
        $academicYearId = $this->request->getGet('academic_year_id');
        $statusFilter = $this->request->getGet('status');

        if ($academicYearId === null) {
            $activeYear = $this->yearModel->where('is_active', 1)->first();
            $academicYearId = $activeYear ? $activeYear['id'] : '';
        }

        if ($statusFilter === null) {
            $statusFilter = 'aktif';
        }

        $builder = $this->studentModel
            ->select('students.*, classes.name as class_name, academic_years.year as academic_year, student_records.status, users.username')
            ->join('student_records', 'student_records.student_id = students.id', 'left')
            ->join('classes', 'classes.id = student_records.class_id', 'left')
            ->join('academic_years', 'academic_years.id = student_records.academic_year_id', 'left')
            ->join('users', 'users.id = students.user_id', 'left');

        if ($academicYearId && $academicYearId !== 'all') {
            $builder->where('student_records.academic_year_id', $academicYearId);
        }

        if ($statusFilter && $statusFilter !== 'all') {
            $builder->where('student_records.status', $statusFilter);
        }

        // ✅ For teachers, only show students in their class
        if (is_teacher()) {
            $user = session()->get('user');
            $teacherId = $user['teacher_id'] ?? $user['related_id'] ?? null;
            
            if ($teacherId) {
                $teacherClass = $this->classModel->where('teacher_id', $teacherId)->first();
                if ($teacherClass) {
                    $builder->where('student_records.class_id', $teacherClass['id']);
                }
            }
        }

        if ($classId) {
            // ✅ Check if teacher can access this class
            if (is_teacher() && !can_access_class($classId)) {
                return redirect()->back()->with('error', 'Anda tidak memiliki akses ke kelas ini.');
            }
            $builder->where('student_records.class_id', $classId);
        }

        if ($search) {
            $builder->groupStart()
                ->like('students.name', $search)
                ->orLike('students.nis', $search)
                ->orLike('students.nisn', $search)
                ->groupEnd();
        }

        $exportService = new \App\Services\StudentExportService();

        $data = [
            'title' => 'Manajemen Siswa',
            'students' => $builder->paginate(10),
            'pager' => $builder->pager,
            'classes' => $this->classModel->where('is_active', 1)->orderBy('level', 'ASC')->orderBy('name', 'ASC')->findAll(),
            'academicYears' => $this->yearModel->orderBy('start_date', 'DESC')->findAll(),
            'selectedClass' => $classId,
            'selectedYear' => $academicYearId,
            'selectedStatus' => $statusFilter,
            'search' => $search,
            'exportCatalog' => $exportService->getColumnCatalog(),
            'exportPresets' => $exportService->getPresets(),
        ];

        return view('admin/students/index', $data);
    }

    public function create()
    {
        // ✅ Authorization check
        require_permission('students.create');
        
        return view('admin/students/create', [
            'title' => 'Tambah Siswa',
            'classes' => $this->classModel->where('is_active', 1)->orderBy('level', 'ASC')->orderBy('name', 'ASC')->findAll()
        ]);
    }

    public function store()
    {
        // ✅ Authorization check
        require_permission('students.create');
        
        helper('security'); // Load security helper
        
        $post = $this->request->getPost();

        // ✅ File upload validation
        $photoName = null;
        if ($photo = $this->request->getFile('photo')) {
            if ($photo->isValid() && !$photo->hasMoved()) {
                // Validate MIME type
                $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
                if (!in_array($photo->getMimeType(), $allowedTypes)) {
                    return redirect()->back()->withInput()->with('error', 'Tipe file foto tidak valid. Hanya JPG, JPEG, dan PNG yang diperbolehkan.');
                }
                
                // Validate file size (max 2MB)
                if ($photo->getSize() > 2 * 1024 * 1024) {
                    return redirect()->back()->withInput()->with('error', 'Ukuran file foto terlalu besar. Maksimal 2MB.');
                }
                
                // Validate file extension
                $allowedExtensions = ['jpg', 'jpeg', 'png'];
                if (!in_array(strtolower($photo->getExtension()), $allowedExtensions)) {
                    return redirect()->back()->withInput()->with('error', 'Ekstensi file foto tidak valid.');
                }
                
                // Generate random filename
                $photoName = $photo->getRandomName();
                
                // Move to public uploads folder
                $uploadPath = FCPATH . 'uploads/students/';
                if (!is_dir($uploadPath)) {
                    mkdir($uploadPath, 0755, true);
                }
                
                try {
                    $photo->move($uploadPath, $photoName);
                } catch (\Exception $e) {
                    log_message('error', 'Failed to upload student photo: ' . $e->getMessage());
                    return redirect()->back()->withInput()->with('error', 'Gagal mengupload foto. Silakan coba lagi.');
                }
            }
        }

        $username = strtolower($post['nis']);
        $email = $username . '@siswa.local';

        // validasi user unik
        $existingUser = $this->userModel->where('username', $username)->orWhere('email', $email)->first();
        if ($existingUser) {
            return redirect()->back()->withInput()->with('error', 'User dengan NIS sudah ada.');
        }

        // Generate password dengan pattern: siswa[NIS]
        $defaultPassword = generate_default_password('siswa', $post['nis']);

        // insert user
        $this->userModel->insert([
            'username' => $username,
            'password' => password_hash($defaultPassword, PASSWORD_BCRYPT),
            'fullname' => $post['name'],
            'email' => $email,
            'role_id' => 5,
            'related_id' => null,
            'related_type' => 'student',
            'must_change_password' => 1, // Wajib ganti password
        ]);
        $userId = $this->userModel->getInsertID();

        // insert student
        $studentData = [
            'nisn' => $post['nisn'],
            'nis' => $post['nis'],
            'name' => $post['name'],
            'gender' => $post['gender'],
            'birth_place' => $post['birth_place'],
            'birth_date' => $post['birth_date'],
            'religion' => $post['religion'],
            'user_id' => $userId
        ];
        
        // Add photo if uploaded
        if ($photoName) {
            $studentData['photo'] = $photoName;
        }
        
        $this->studentModel->insert($studentData);
        $studentId = $this->studentModel->getInsertID();

        // update relasi user jika insert berhasil
        if (!empty($userId) && !empty($studentId)) {
            $this->userModel->update($userId, ['related_id' => $studentId]);
            // Otomatis buat akun orang tua
            $this->syncParentAccount($studentId, $post['nis'], $post['name']);
        }

        // simpan record akademik
        $year = $this->yearModel->where('is_active', 1)->first();
        if ($year && !empty($post['class_id'])) {
            $this->recordModel->insert([
                'student_id' => $studentId,
                'class_id' => $post['class_id'],
                'academic_year_id' => $year['id'],
                'status' => 'aktif'
            ]);
        }

        return redirect()->to('/admin/students')->with('success', 'Siswa berhasil ditambahkan beserta akun login.');
    }

    public function show($id)
    {
        // ✅ Authorization check
        require_permission('students.view');
        
        // ✅ Check if teacher can access this student
        if (is_teacher() && !can_access_student($id)) {
            return redirect()->back()->with('error', 'Anda tidak memiliki akses ke siswa ini.');
        }
        
        $student = $this->studentModel->find($id);

        if (!$student) {
            return redirect()->to('admin/students')->with('error', 'Siswa tidak ditemukan');
        }

        $db = db_connect();
        $record = $db->table('student_records')
            ->select('student_records.*, classes.name as class_name')
            ->join('classes', 'classes.id = student_records.class_id', 'left')
            ->join('academic_years', 'academic_years.id = student_records.academic_year_id', 'left')
            ->where('student_records.student_id', $id)
            ->orderBy('academic_years.start_date', 'DESC')
            ->get()
            ->getRowArray();

        return view('admin/students/show', [
            'title' => 'Detail Siswa',
            'student' => $student,
            'record' => $record,
        ]);
    }

    public function edit($id)
    {
        // ✅ Authorization check
        require_permission('students.update');
        
        // ✅ Check if teacher can access this student
        if (is_teacher() && !can_access_student($id)) {
            return redirect()->back()->with('error', 'Anda tidak memiliki akses ke siswa ini.');
        }
        
        $student = $this->studentModel->find($id);

        $db = db_connect();
        $record = $db->table('student_records')
            ->select('student_records.*, classes.name as class_name')
            ->join('classes', 'classes.id = student_records.class_id', 'left')
            ->join('academic_years', 'academic_years.id = student_records.academic_year_id', 'left')
            ->where('student_records.student_id', $id)
            ->orderBy('academic_years.start_date', 'DESC')
            ->get()
            ->getRowArray();

        return view('admin/students/edit', [
            'title' => 'Edit Siswa',
            'student' => $student,
            'classes' => $this->classModel->where('is_active', 1)->orderBy('level', 'ASC')->orderBy('name', 'ASC')->findAll(),
            'record' => $record,
        ]);
    }

    public function update($id)
    {
        // ✅ Authorization check
        require_permission('students.update');
        
        // ✅ Check if teacher can access this student
        if (is_teacher() && !can_access_student($id)) {
            return redirect()->back()->with('error', 'Anda tidak memiliki akses ke siswa ini.');
        }
        
        $post = $this->request->getPost();
        $student = $this->studentModel->find($id);

        if (!$student) {
            return redirect()->to('admin/students')->with('error', 'Siswa tidak ditemukan');
        }

        $data = [
            'nisn' => $post['nisn'],
            'nis' => $post['nis'],
            'name' => $post['name'],
            'nik' => $post['nik'] ?? null,
            'gender' => $post['gender'],
            'birth_place' => $post['birth_place'],
            'birth_date' => $post['birth_date'],
            'child_order' => $post['child_order'] ?? null,
            'religion' => $post['religion'],
            'nationality' => $post['nationality'] ?? 'WNI',
            'admission_date' => $post['admission_date'] ?? null,
            'admission_class' => $post['admission_class'] ?? null,
            'registration_type' => $post['registration_type'] ?? 'Siswa Baru',
            'address' => $post['address'] ?? null,
            'residence_type' => $post['residence_type'] ?? null,
            'transportation' => $post['transportation'] ?? null,
            'distance' => $post['distance'] ?? null,
            'latitude' => $post['latitude'] ?? null,
            'longitude' => $post['longitude'] ?? null,
            'special_needs' => $post['special_needs'] ?? null,
            'father_name' => $post['father_name'] ?? null,
            'father_nik' => $post['father_nik'] ?? null,
            'father_birth_year' => $post['father_birth_year'] ?? null,
            'father_education' => $post['father_education'] ?? null,
            'father_job' => $post['father_job'] ?? null,
            'father_income' => $post['father_income'] ?? null,
            'mother_name' => $post['mother_name'] ?? null,
            'mother_nik' => $post['mother_nik'] ?? null,
            'mother_birth_year' => $post['mother_birth_year'] ?? null,
            'mother_education' => $post['mother_education'] ?? null,
            'mother_job' => $post['mother_job'] ?? null,
            'mother_income' => $post['mother_income'] ?? null,
            'guardian_name' => $post['guardian_name'] ?? null,
            'guardian_education' => $post['guardian_education'] ?? null,
            'guardian_job' => $post['guardian_job'] ?? null,
            'guardian_income' => $post['guardian_income'] ?? null,
            'phone' => $post['phone'] ?? null,
            'school_origin' => $post['school_origin'] ?? null,
            'family_status' => $post['family_status'] ?? 'Anak Kandung',
            'parent_address' => $post['parent_address'] ?? null,
            'parent_phone' => $post['parent_phone'] ?? null,
            'guardian_address' => $post['guardian_address'] ?? null,
            'guardian_phone' => $post['guardian_phone'] ?? null,
        ];

        // ✅ Handle Photo Upload with validation
        $photo = $this->request->getFile('photo');
        if ($photo && $photo->isValid() && !$photo->hasMoved()) {
            // Validate MIME type
            $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
            if (!in_array($photo->getMimeType(), $allowedTypes)) {
                return redirect()->back()->withInput()->with('error', 'Tipe file foto tidak valid. Hanya JPG, JPEG, dan PNG yang diperbolehkan.');
            }
            
            // Validate file size (max 2MB)
            if ($photo->getSize() > 2 * 1024 * 1024) {
                return redirect()->back()->withInput()->with('error', 'Ukuran file foto terlalu besar. Maksimal 2MB.');
            }
            
            // Validate file extension
            $allowedExtensions = ['jpg', 'jpeg', 'png'];
            if (!in_array(strtolower($photo->getExtension()), $allowedExtensions)) {
                return redirect()->back()->withInput()->with('error', 'Ekstensi file foto tidak valid.');
            }
            
            // Delete old photo
            if (!empty($student['photo']) && file_exists(UPLOAD_PATH . 'students/' . $student['photo'])) {
                try {
                    unlink(UPLOAD_PATH . 'students/' . $student['photo']);
                } catch (\Exception $e) {
                    log_message('error', 'Failed to delete old student photo: ' . $e->getMessage());
                }
            }
            
            // Upload new photo
            $newName = $photo->getRandomName();
            try {
                $photo->move(UPLOAD_PATH . 'students', $newName);
                $data['photo'] = $newName;
            } catch (\Exception $e) {
                log_message('error', 'Failed to upload student photo: ' . $e->getMessage());
                return redirect()->back()->withInput()->with('error', 'Gagal mengupload foto. Silakan coba lagi.');
            }
        }

        $this->studentModel->update($id, $data);

        // sinkron ke user
        if (!empty($student['user_id'])) {
            $this->userModel->update($student['user_id'], [
                'fullname' => $post['name'],
            ]);
        }

        // update kelas & status
        $year = $this->yearModel->where('is_active', 1)->first();

        if ($year) {
            $newClassId = $post['class_id'] ?? null;
            $newStatus = $post['status'] ?? null;

            $record = $this->recordModel
                ->where('student_id', $id)
                ->where('academic_year_id', $year['id'])
                ->first();

            if ($record) {
                $updateData = [];
                if (!empty($newClassId)) {
                    $updateData['class_id'] = $newClassId;
                }
                if ($newStatus && $newStatus !== $record['status']) {
                    $updateData['status'] = $newStatus;
                    if ($newStatus === 'lulus') {
                        $updateData['graduation_date'] = date('Y-m-d');
                    }
                }
                if (!empty($updateData)) {
                    $this->recordModel->update($record['id'], $updateData);
                }

                // deactivate user account for non-active statuses
                if ($newStatus && in_array($newStatus, ['lulus', 'dropout', 'nonaktif', 'mutasi_keluar'])) {
                    if (!empty($student['user_id'])) {
                        $this->db->table('users')
                             ->where('id', $student['user_id'])
                             ->update(['is_active' => 0]);
                    }
                    $this->db->table('users')
                         ->where(['related_id' => $id, 'role_id' => 4, 'related_type' => 'student'])
                         ->update(['is_active' => 0]);
                } elseif ($newStatus === 'aktif' && in_array($record['status'], ['lulus', 'dropout', 'nonaktif', 'mutasi_keluar'])) {
                    // reactivate if changed back to aktif
                    if (!empty($student['user_id'])) {
                        $this->db->table('users')
                             ->where('id', $student['user_id'])
                             ->update(['is_active' => 1]);
                    }
                    $this->db->table('users')
                         ->where(['related_id' => $id, 'role_id' => 4, 'related_type' => 'student'])
                         ->update(['is_active' => 1]);
                }
            } elseif (!empty($newClassId)) {
                $this->recordModel->insert([
                    'student_id' => $id,
                    'academic_year_id' => $year['id'],
                    'class_id' => $newClassId,
                    'status' => 'aktif'
                ]);
            }
        }

        return redirect()->to('admin/students')->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function delete($id)
    {
        // ✅ Authorization check
        require_permission('students.delete');
        
        // ✅ Teachers cannot delete students
        if (is_teacher()) {
            return redirect()->back()->with('error', 'Anda tidak memiliki akses untuk menghapus siswa.');
        }
        
        $student = $this->studentModel->find($id);

        if ($student) {
            $db = db_connect();

            // Hapus data terkait di tabel lain untuk menghindari foreign key constraint
            $tables = [
                'student_records',
                'attendances',
                'student_notes',
                'material_scores',
                'summative_scores',
                'final_exam_scores',
                'cbt_sessions',
                'cbt_answers'
            ];

            // Hapus junction table yang tidak punya student_id langsung
            $noteIds = $db->table('student_notes')->where('student_id', $id)->get()->getResultArray();
            if (!empty($noteIds)) {
                $ids = array_column($noteIds, 'id');
                $db->table('student_note_behaviors')->whereIn('note_id', $ids)->delete();
            }

            foreach ($tables as $table) {
                // Cek apakah tabel ada sebelum mencoba menghapus
                if ($db->tableExists($table)) {
                    $db->table($table)->where('student_id', $id)->delete();
                }
            }

            // Hapus akun user siswa jika ada
            if (!empty($student['user_id'])) {
                $this->userModel->delete($student['user_id']);
            }

            // Hapus akun orang tua jika ada
            $this->userModel->where([
                'related_id' => $id,
                'role_id' => 4,
                'related_type' => 'student'
            ])->delete();

            // Hapus data siswa
            $this->studentModel->delete($id);
        }

        return redirect()->to('/admin/students')->with('success', 'Siswa beserta akun login dan data terkait berhasil dihapus.');
    }

    public function import()
    {
        if (!$this->request->is('post')) {
            return redirect()->to('/admin/students')->with('error', 'Invalid request method.');
        }

        $file = $this->request->getFile('file');

        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return redirect()->back()->with('error', 'File tidak valid atau tidak ditemukan.');
        }

        $allowedExtensions = ['xlsx', 'xls'];
        if (!in_array(strtolower($file->getExtension()), $allowedExtensions)) {
            return redirect()->back()->with('error', 'Format file tidak valid. Hanya file Excel (.xlsx, .xls) yang diperbolehkan.');
        }

        $importType = $this->request->getPost('import_type') ?: 'dapodik';

        try {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getTempName());
            $sheet  = $reader->getActiveSheet();
            $rows   = $sheet->toArray();

            $parsedStudents = [];

            if ($importType === 'dapodik') {
                $parsedStudents = $this->parseDapodikRows($rows);
            } else {
                $parsedStudents = $this->parseStandardRows($rows);
            }

            $inFileResult = $this->deduplicateParsedRows($parsedStudents);
            $parsedStudents = $inFileResult['rows'];
            $duplicateInFileCount = $inFileResult['removed_count'];

            if (empty($parsedStudents)) {
                return redirect()->back()->with('error', 'Tidak ada data siswa yang valid ditemukan dalam file Excel.');
            }

            // Lakukan Matching pencocokan ke database menggunakan index in-memory yang ternormalisasi
            $newCount = 0;
            $updateCount = 0;
            $possibleDupCount = 0;
            $newStudentUsersCount = 0;
            $newParentUsersCount  = 0;

            $studentLookup = $this->buildStudentLookupIndex();

            // Pre-fetch data users ke memory untuk lookup akun super cepat
            $allUsers = $this->userModel->select('id, username, role_id, related_id, related_type')->findAll();
            $usersById = [];
            $studentUsersByRelatedId = [];
            $parentUsersByRelatedId  = [];

            foreach ($allUsers as $u) {
                $usersById[$u['id']] = $u;
                if ($u['role_id'] == 5 && $u['related_type'] === 'student' && !empty($u['related_id'])) {
                    $studentUsersByRelatedId[$u['related_id']] = $u;
                }
                if ($u['role_id'] == 4 && $u['related_type'] === 'student' && !empty($u['related_id'])) {
                    $parentUsersByRelatedId[$u['related_id']] = $u;
                }
            }

            foreach ($parsedStudents as &$s) {
                $matchResult = $this->matchExistingStudentFromIndex($s, $studentLookup);
                $existing = $matchResult['student'];

                $hasStudentAccount = false;
                $studentUsername   = null;
                $hasParentAccount  = false;
                $parentUsername    = null;
                $s['match_reason'] = $matchResult['reason'];
                $s['possible_duplicate'] = false;
                $s['possible_duplicate_id'] = null;
                $s['possible_duplicate_info'] = '';

                if ($existing) {
                    $s['is_existing'] = true;
                    $s['existing_id'] = $existing['id'];
                    $s['user_id']     = $existing['user_id'] ?? null;
                    $updateCount++;

                    // 1. Cek Akun Siswa (role_id = 5)
                    if (!empty($existing['user_id']) && isset($usersById[$existing['user_id']]) && $usersById[$existing['user_id']]['role_id'] == 5) {
                        $hasStudentAccount = true;
                        $studentUsername   = $usersById[$existing['user_id']]['username'];
                    } elseif (isset($studentUsersByRelatedId[$existing['id']])) {
                        $hasStudentAccount = true;
                        $studentUsername   = $studentUsersByRelatedId[$existing['id']]['username'];
                        $s['user_id']      = $studentUsersByRelatedId[$existing['id']]['id'];
                    }

                    // 2. Cek Akun Orang Tua (role_id = 4)
                    if (isset($parentUsersByRelatedId[$existing['id']])) {
                        $hasParentAccount = true;
                        $parentUsername   = $parentUsersByRelatedId[$existing['id']]['username'];
                    }
                } else {
                    $s['is_existing'] = false;
                    $s['existing_id'] = null;
                    $s['user_id']     = null;
                    $newCount++;

                    if (!empty($matchResult['possible_duplicate'])) {
                        $dupCand = $matchResult['possible_duplicate'];
                        $s['possible_duplicate'] = true;
                        $s['possible_duplicate_id'] = $dupCand['id'];
                        $s['possible_duplicate_info'] = trim(
                            ($dupCand['name'] ?? '') .
                            (!empty($dupCand['birth_date']) && $dupCand['birth_date'] !== '0000-00-00' ? ' (' . $dupCand['birth_date'] . ')' : '')
                        );
                        $possibleDupCount++;
                    }
                }

                if (!$hasStudentAccount) {
                    $newStudentUsersCount++;
                }
                if (!$hasParentAccount) {
                    $newParentUsersCount++;
                }

                $s['has_student_account'] = $hasStudentAccount;
                $s['student_username']    = $studentUsername;
                $s['has_parent_account']  = $hasParentAccount;
                $s['parent_username']     = $parentUsername;
            }
            unset($s);

            $allClasses = $this->classModel->orderBy('level', 'ASC')->orderBy('name', 'ASC')->findAll();
            $activeClasses = array_values(array_filter($allClasses, fn($c) => (int)($c['is_active'] ?? 0) === 1));
            $classMap = [];
            foreach ($allClasses as $c) {
                $cleanName = strtolower(trim($c['name']));
                $classMap[$cleanName] = $c['id'];
                $withoutKelas = str_replace('kelas ', '', $cleanName);
                if ($withoutKelas !== $cleanName) {
                    $classMap[$withoutKelas] = $c['id'];
                }
            }

            $unmatchedRombels = [];
            foreach ($parsedStudents as $ps) {
                $r = trim((string)($ps['rombel'] ?? ''));
                if ($r === '' || $r === '-') {
                    continue;
                }
                $cleanR = strtolower($r);
                $matched = $classMap[$cleanR] ?? ($classMap[str_replace('kelas ', '', $cleanR)] ?? null);
                if (!$matched && !in_array($r, $unmatchedRombels, true)) {
                    $unmatchedRombels[] = $r;
                }
            }
            sort($unmatchedRombels);

            $years      = $this->yearModel->orderBy('year', 'DESC')->findAll();
            $activeYear = $this->yearModel->where('is_active', 1)->first();
            $targetYearId = (int)($this->request->getPost('target_year_id') ?: ($activeYear['id'] ?? 0));

            $data = [
                'title'                   => 'Pratinjau Impor Data Siswa',
                'import_type'             => $importType,
                'students'                => $parsedStudents,
                'new_count'               => $newCount,
                'update_count'            => $updateCount,
                'possible_dup_count'      => $possibleDupCount,
                'duplicate_in_file_count' => $duplicateInFileCount,
                'new_student_users_count' => $newStudentUsersCount,
                'new_parent_users_count'  => $newParentUsersCount,
                'classes'                 => $activeClasses,
                'all_classes'             => $allClasses,
                'unmatched_rombels'       => $unmatchedRombels,
                'years'                   => $years,
                'active_year_id'          => (int)($activeYear['id'] ?? 0),
                'target_year_id'          => $targetYearId,
            ];

            return view('admin/students/preview_import', $data);

        } catch (\Exception $e) {
            log_message('error', 'Import preview error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal membaca file Excel: ' . $e->getMessage());
        }
    }

    /**
     * Eksekusi Konfirmasi Impor Data Siswa (High Performance Transactional Batch)
     */
    public function confirmImport()
    {
        if (!$this->request->is('post')) {
            return redirect()->to('/admin/students')->with('error', 'Invalid request method.');
        }

        @set_time_limit(0);
        @ini_set('memory_limit', '512M');
        if (function_exists('apache_setenv')) {
            @apache_setenv('no-gzip', 1);
        }

        $selected = $this->request->getPost('selected_students');
        $syncMode = $this->request->getPost('sync_mode') ?: 'merge';
        $fallbackClassId = $this->request->getPost('class_id');
        $studentsJson = $this->request->getPost('students_json');
        $rombelMapping = (array)($this->request->getPost('rombel_mapping') ?: []);
        $archiveDefaultStatus = $this->request->getPost('archive_default_status') ?: 'lulus';
        if (!in_array($archiveDefaultStatus, ['lulus', 'arsip', 'naik'], true)) {
            $archiveDefaultStatus = 'lulus';
        }

        $studentsArray = $studentsJson ? json_decode($studentsJson, true) : null;

        if (empty($selected) || empty($studentsArray)) {
            return redirect()->to('/admin/students')->with('error', 'Tidak ada data siswa yang dipilih untuk diimpor.');
        }

        $activeYear = $this->yearModel->where('is_active', 1)->first();
        $targetYearId = (int)($this->request->getPost('target_year_id') ?: ($activeYear['id'] ?? 0));
        $targetYear = $targetYearId ? $this->yearModel->find($targetYearId) : $activeYear;
        $isArchiveMode = $targetYear && ((int)($targetYear['is_active'] ?? 0) !== 1);

        // Peta Kelas untuk Plotting Rombel (sertakan kelas arsip non-aktif juga)
        $allClasses = $this->classModel->orderBy('level', 'ASC')->orderBy('name', 'ASC')->findAll();
        $classMap = [];
        foreach ($allClasses as $c) {
            $cleanName = strtolower(trim($c['name']));
            $classMap[$cleanName] = $c['id'];
            $withoutKelas = str_replace('kelas ', '', $cleanName);
            if ($withoutKelas !== $cleanName) {
                $classMap[$withoutKelas] = $c['id'];
            }
        }

        // Proses pemetaan rombel yang belum terdaftar di sistem (auto_archive atau map manual)
        foreach ($rombelMapping as $rawRombel => $mappedVal) {
            $rawRombel = trim((string)$rawRombel);
            if ($rawRombel === '') continue;
            $cleanR = strtolower($rawRombel);

            if ($mappedVal === 'auto_archive') {
                if (!isset($classMap[$cleanR])) {
                    $guessedLevel = 1;
                    if (preg_match('/(\d+)/', $rawRombel, $m)) {
                        $guessedLevel = max(1, min(12, (int)$m[1]));
                    }
                    $this->classModel->insert([
                        'name'        => $rawRombel,
                        'level'       => $guessedLevel,
                        'teacher_id'  => null,
                        'description' => 'Kelas Arsip Historis (Dibuat otomatis saat import)',
                        'is_active'   => 0,
                    ]);
                    $newClassId = (int)$this->classModel->getInsertID();
                    if ($newClassId > 0) {
                        $classMap[$cleanR] = $newClassId;
                        $withoutK = str_replace('kelas ', '', $cleanR);
                        if ($withoutK !== $cleanR) {
                            $classMap[$withoutK] = $newClassId;
                        }
                    }
                }
            } elseif (is_numeric($mappedVal) && (int)$mappedVal > 0) {
                $classMap[$cleanR] = (int)$mappedVal;
            }
        }

        helper('security');

        // Pre-fetch seluruh siswa existing ke memory agar verifikasi anti-duplikat bersifat live di transaksi
        $allExistingStudents = $this->studentModel->findAll();
        $existingStudentsMap = [];
        foreach ($allExistingStudents as $s) {
            $existingStudentsMap[(int)$s['id']] = $s;
        }
        $studentLookup = $this->buildStudentLookupIndex($allExistingStudents);

        // Pre-fetch semua user (username => user object, related_id => user object, id => user object)
        $allUsers = $this->userModel->findAll();
        $usersById = [];
        $usersByUsername = [];
        $usersByStudentId = []; // role_id = 5 (Siswa)
        $parentUsersByStudentId = []; // role_id = 4 (Ortu)

        foreach ($allUsers as $u) {
            $usersById[$u['id']] = $u;
            $usersByUsername[strtolower($u['username'])] = $u;
            if ($u['role_id'] == 5 && $u['related_type'] === 'student' && !empty($u['related_id'])) {
                $usersByStudentId[$u['related_id']] = $u;
            }
            if ($u['role_id'] == 4 && $u['related_type'] === 'student' && !empty($u['related_id'])) {
                $parentUsersByStudentId[$u['related_id']] = $u;
            }
        }

        // Pre-fetch student records untuk tahun ajaran target (bukan selalu tahun aktif!)
        $existingRecordsMap = [];
        if ($targetYearId) {
            $records = $this->recordModel->where('academic_year_id', $targetYearId)->findAll();
            foreach ($records as $r) {
                $existingRecordsMap[$r['student_id']] = $r;
            }
        }

        // MULAI TRANSAKSI DATABASE (Batch Commit -> 100x lebih cepat)
        $db = \Config\Database::connect();
        $db->transStart();

        $insertedCount           = 0;
        $updatedCount            = 0;
        $skippedCount            = 0;
        $createdStudentUserCount = 0;
        $createdParentUserCount  = 0;
        $successLogs             = [];

        foreach ($selected as $idx) {
            if (!isset($studentsArray[$idx])) continue;

            $d = $studentsArray[$idx];
            $name       = $this->normalizeStudentName($d['name'] ?? '-');
            $nisn       = $this->normalizeIdentifier($d['nisn'] ?? '');
            $nis        = $this->normalizeIdentifier($d['nis'] ?? '');
            $nik        = $this->normalizeIdentifier($d['nik'] ?? '');
            $birthDate  = $this->normalizeExcelDate($d['birth_date'] ?? '');
            $rombel     = trim((string)($d['rombel'] ?? ''));

            // Verifikasi ulang kecocokan terhadap data live (termasuk baris yang baru di-insert pada loop ini)
            $liveMatch = $this->matchExistingStudentFromIndex([
                'nik'        => $nik,
                'nisn'       => $nisn,
                'nis'        => $nis,
                'name'       => $name,
                'birth_date' => $birthDate,
            ], $studentLookup);

            $existingId = null;
            if (!empty($liveMatch['student']['id'])) {
                $existingId = (int)$liveMatch['student']['id'];
            } elseif (!empty($d['is_existing']) && !empty($d['existing_id']) && isset($existingStudentsMap[(int)$d['existing_id']])) {
                $existingId = (int)$d['existing_id'];
            }
            $isExisting = ($existingId !== null);

            // Atribut siswa
            $studentData = [
                'nisn'               => $nisn,
                'nis'                => $nis,
                'name'               => $name,
                'nik'                => $nik,
                'gender'             => $d['gender'] ?? 'L',
                'birth_place'        => trim((string)($d['birth_place'] ?? '')),
                'birth_date'         => $birthDate !== '' ? $birthDate : null,
                'religion'           => $d['religion'] ?? 'Islam',
                'address'            => trim((string)($d['address'] ?? '')),
                'residence_type'     => trim((string)($d['residence_type'] ?? '')),
                'transportation'     => trim((string)($d['transportation'] ?? '')),
                'distance'           => trim((string)($d['distance'] ?? '')),
                'latitude'           => trim((string)($d['latitude'] ?? '')),
                'longitude'          => trim((string)($d['longitude'] ?? '')),
                'special_needs'      => trim((string)($d['special_needs'] ?? '')),
                'child_order'        => trim((string)($d['child_order'] ?? '')),
                'father_name'        => trim((string)($d['father_name'] ?? '')),
                'father_nik'         => $this->normalizeIdentifier($d['father_nik'] ?? ''),
                'father_birth_year'  => trim((string)($d['father_birth_year'] ?? '')),
                'father_education'   => trim((string)($d['father_education'] ?? '')),
                'father_job'         => trim((string)($d['father_job'] ?? '')),
                'father_income'      => trim((string)($d['father_income'] ?? '')),
                'mother_name'        => trim((string)($d['mother_name'] ?? '')),
                'mother_nik'         => $this->normalizeIdentifier($d['mother_nik'] ?? ''),
                'mother_birth_year'  => trim((string)($d['mother_birth_year'] ?? '')),
                'mother_education'   => trim((string)($d['mother_education'] ?? '')),
                'mother_job'         => trim((string)($d['mother_job'] ?? '')),
                'mother_income'      => trim((string)($d['mother_income'] ?? '')),
                'guardian_name'      => trim((string)($d['guardian_name'] ?? '')),
                'guardian_education' => trim((string)($d['guardian_education'] ?? '')),
                'guardian_job'       => trim((string)($d['guardian_job'] ?? '')),
                'guardian_income'    => trim((string)($d['guardian_income'] ?? '')),
            ];

            // ── 1. PENANGANAN REKORD DATA SISWA ─────────────────────────────
            $studentId = null;
            $isNewStudent = false;

            if ($isExisting && $existingId) {
                $studentId = $existingId;
                $existingCurrent = $existingStudentsMap[$studentId] ?? $this->studentModel->find($studentId);

                if ($syncMode === 'skip') {
                    $skippedCount++;
                    // Tidak mengubah biodata siswa yang ada, namun akun siswa & ortu tetap dicek dan dilengkapi di bawah
                } elseif ($syncMode === 'merge') {
                    $mergedData = [];
                    foreach ($studentData as $key => $val) {
                        $curRaw = $existingCurrent[$key] ?? null;
                        $curStr = trim((string)$curRaw);
                        $isCurEmpty = ($curRaw === null || $curStr === '' || $curStr === '-' || $curStr === '0000-00-00');
                        $isNewFilled = ($val !== null && trim((string)$val) !== '');
                        if ($isCurEmpty && $isNewFilled) {
                            $mergedData[$key] = $val;
                        }
                    }
                    if (!empty($mergedData)) {
                        $this->studentModel->update($studentId, $mergedData);
                        if ($existingCurrent) {
                            $existingCurrent = array_merge($existingCurrent, $mergedData);
                            $existingStudentsMap[$studentId] = $existingCurrent;
                            $this->registerStudentInLookupIndex($existingCurrent, $studentLookup);
                        }
                    }
                    $updatedCount++;
                } else { // mode 'update' — timpa data, tetap lindungi identitas unik yang sudah ada jika di Excel kosong
                    $updatePayload = $studentData;
                    foreach (['nik', 'nisn', 'nis', 'birth_date'] as $protectedKey) {
                        $newVal = $updatePayload[$protectedKey] ?? null;
                        $oldVal = $existingCurrent[$protectedKey] ?? null;
                        if (($newVal === null || trim((string)$newVal) === '') && !empty($oldVal) && $oldVal !== '0000-00-00') {
                            $updatePayload[$protectedKey] = $oldVal;
                        }
                    }
                    $this->studentModel->update($studentId, $updatePayload);
                    if ($existingCurrent) {
                        $existingCurrent = array_merge($existingCurrent, $updatePayload);
                        $existingStudentsMap[$studentId] = $existingCurrent;
                        $this->registerStudentInLookupIndex($existingCurrent, $studentLookup);
                    }
                    $updatedCount++;
                }
            } else {
                $this->studentModel->insert($studentData);
                $studentId = (int)$this->studentModel->getInsertID();
                if ($studentId > 0) {
                    $insertedRow = array_merge($studentData, ['id' => $studentId, 'user_id' => null]);
                    $existingStudentsMap[$studentId] = $insertedRow;
                    $this->registerStudentInLookupIndex($insertedRow, $studentLookup);
                }
                $insertedCount++;
                $isNewStudent = true;
            }

            if (!$studentId) continue;

            $studentUserAction = 'none';
            $parentUserAction = 'none';

            if (!$isArchiveMode) {
            // ── 2. PENGECEKAN & PEMBUATAN AKUN SISWA (role_id = 5) ───────────
            $usernameBase = !empty($nis) ? $nis : (!empty($nisn) ? $nisn : (!empty($nik) ? $nik : 'siswa_' . rand(1000, 9999)));
            $cleanStudentUsername = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $usernameBase));
            $studentUserId = null;
            $studentUserAction = 'none';

            // Cek 1: Cek field user_id di data siswa existing yang valid di database
            $currentUserId = $d['user_id'] ?? null;
            if ($isExisting && $existingId && isset($existingStudentsMap[$existingId]['user_id'])) {
                $currentUserId = $existingStudentsMap[$existingId]['user_id'];
            }
            if (!empty($currentUserId) && isset($usersById[$currentUserId]) && $usersById[$currentUserId]['role_id'] == 5) {
                $studentUserId = $currentUserId;
            }

            // Cek 2: Cek akun user dengan role_id = 5 dan related_id = studentId
            if (!$studentUserId && isset($usersByStudentId[$studentId])) {
                $studentUserId = $usersByStudentId[$studentId]['id'];
            }

            // Cek 3: Cek akun user dengan username yang cocok (jika belum terikat ke siswa lain)
            if (!$studentUserId && isset($usersByUsername[$cleanStudentUsername])) {
                $candidate = $usersByUsername[$cleanStudentUsername];
                if ($candidate['role_id'] == 5 && (empty($candidate['related_id']) || $candidate['related_id'] == $studentId)) {
                    $studentUserId = $candidate['id'];
                }
            }

            if ($studentUserId) {
                // Akun siswa SUDAH ADA -> perbarui nama dan pastikan relasi tersambung
                $this->userModel->update($studentUserId, [
                    'fullname'     => $name,
                    'related_id'   => $studentId,
                    'related_type' => 'student',
                ]);
                $studentUserAction = 'updated';
            } else {
                // Akun siswa BELUM ADA -> Buat baru!
                $finalStudentUsername = $cleanStudentUsername;
                if (isset($usersByUsername[$finalStudentUsername])) {
                    $finalStudentUsername = $cleanStudentUsername . '_' . substr(md5($name . rand(100, 999)), 0, 4);
                }

                $defaultPassword = generate_default_password('siswa', $usernameBase);
                $this->userModel->insert([
                    'username'             => $finalStudentUsername,
                    'password'             => password_hash($defaultPassword, PASSWORD_BCRYPT),
                    'fullname'             => $name,
                    'email'                => $finalStudentUsername . '@siswa.local',
                    'role_id'              => 5,
                    'related_id'           => $studentId,
                    'related_type'         => 'student',
                    'must_change_password' => 1,
                ]);
                $studentUserId = $this->userModel->getInsertID();

                $newUserData = ['id' => $studentUserId, 'username' => $finalStudentUsername, 'role_id' => 5, 'related_id' => $studentId];
                $usersById[$studentUserId] = $newUserData;
                $usersByUsername[$finalStudentUsername] = $newUserData;
                $usersByStudentId[$studentId] = $newUserData;

                $createdStudentUserCount++;
                $studentUserAction = 'created';
            }

            // Pastikan tabel students menyimpan user_id yang valid
            $this->studentModel->update($studentId, ['user_id' => $studentUserId]);

            // ── 3. PENGECEKAN & PEMBUATAN AKUN ORANG TUA (role_id = 4) ────────
            $usernameOrtuKey = !empty($nis) ? $nis : (!empty($nisn) ? $nisn : $studentId);
            $cleanParentUsername = 'ortu_' . strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $usernameOrtuKey));
            $parentUserId = null;
            $parentUserAction = 'none';

            // Cek 1: Akun ortu dengan related_id = studentId
            if (isset($parentUsersByStudentId[$studentId])) {
                $parentUserId = $parentUsersByStudentId[$studentId]['id'];
            }

            // Cek 2: Akun ortu dengan username cocok (jika belum terikat ke siswa lain)
            if (!$parentUserId && isset($usersByUsername[$cleanParentUsername])) {
                $pCandidate = $usersByUsername[$cleanParentUsername];
                if ($pCandidate['role_id'] == 4 && (empty($pCandidate['related_id']) || $pCandidate['related_id'] == $studentId)) {
                    $parentUserId = $pCandidate['id'];
                }
            }

            if ($parentUserId) {
                // Akun orang tua SUDAH ADA -> perbarui nama dan pastikan relasi tersambung
                $this->userModel->update($parentUserId, [
                    'fullname'     => 'Orang Tua ' . $name,
                    'related_id'   => $studentId,
                    'related_type' => 'student',
                ]);
                $parentUserAction = 'updated';
            } else {
                // Akun orang tua BELUM ADA -> Buat baru!
                $finalParentUsername = $cleanParentUsername;
                if (isset($usersByUsername[$finalParentUsername])) {
                    $finalParentUsername = $cleanParentUsername . '_' . substr(md5($name . rand(100, 999)), 0, 4);
                }

                $defaultParentPassword = generate_default_password('ortu', $usernameOrtuKey);
                $this->userModel->insert([
                    'username'             => $finalParentUsername,
                    'password'             => password_hash($defaultParentPassword, PASSWORD_BCRYPT),
                    'fullname'             => 'Orang Tua ' . $name,
                    'email'                => $usernameOrtuKey . '@ortu.local',
                    'role_id'              => 4,
                    'related_id'           => $studentId,
                    'related_type'         => 'student',
                    'must_change_password' => 1,
                ]);
                $parentUserId = $this->userModel->getInsertID();

                $newParentData = ['id' => $parentUserId, 'username' => $finalParentUsername, 'role_id' => 4, 'related_id' => $studentId];
                $usersById[$parentUserId] = $newParentData;
                $usersByUsername[$finalParentUsername] = $newParentData;
                $parentUsersByStudentId[$studentId] = $newParentData;

                $createdParentUserCount++;
                $parentUserAction = 'created';
            }

            } // end if (!$isArchiveMode)

            // Catat log detail
            $logBadges = [];
            if ($isArchiveMode) {
                $logBadges[] = $isNewStudent ? "Arsip Alumni ($archiveDefaultStatus)" : "Arsip Riwayat Tahun Lama";
            } else {
                if ($studentUserAction === 'created') {
                    $logBadges[] = "Akun Siswa Dibuat";
                }
                if ($parentUserAction === 'created') {
                    $logBadges[] = "Akun Ortu Dibuat";
                }
            }
            $logBadgeStr = !empty($logBadges) ? ' (' . implode(', ', $logBadges) . ')' : '';

            if ($isNewStudent) {
                $successLogs[] = "➕ Siswa Baru: $name (NISN: " . ($nisn ?: '-') . ")$logBadgeStr";
            } else {
                $statusDesc = ($syncMode === 'skip') ? 'Dilewati' : 'Diperbarui';
                $successLogs[] = "✏️ Siswa Terdaftar: $name ($statusDesc)$logBadgeStr";
            }

            // ── 4. PLOTTING KELAS / ROMBEL ──────────────────────────────────
            if ($syncMode !== 'skip' || $isArchiveMode) {
                $targetClassId = null;
                if (!empty($rombel) && $rombel !== '-') {
                    $cleanRombel = strtolower(trim($rombel));
                    $targetClassId = $classMap[$cleanRombel] ?? ($classMap[str_replace('kelas ', '', $cleanRombel)] ?? null);
                }
                if (!$targetClassId && !empty($fallbackClassId)) {
                    $targetClassId = $fallbackClassId;
                }

                $recordStatus = $isArchiveMode
                    ? ($isNewStudent ? $archiveDefaultStatus : 'naik')
                    : 'aktif';

                if ($targetClassId && $targetYearId) {
                    if (isset($existingRecordsMap[$studentId])) {
                        $existingRecord = $existingRecordsMap[$studentId];
                        if ($syncMode === 'merge') {
                            if (empty($existingRecord['class_id'])) {
                                $this->recordModel->update($existingRecord['id'], [
                                    'class_id' => $targetClassId,
                                    'status'   => $recordStatus,
                                ]);
                            }
                        } elseif ($existingRecord['class_id'] != $targetClassId || $existingRecord['status'] !== $recordStatus) {
                            $this->recordModel->update($existingRecord['id'], [
                                'class_id' => $targetClassId,
                                'status'   => $recordStatus,
                            ]);
                        }
                    } else {
                        $this->recordModel->insert([
                            'student_id'       => $studentId,
                            'class_id'         => $targetClassId,
                            'academic_year_id' => $targetYearId,
                            'status'           => $recordStatus,
                        ]);
                        $existingRecordsMap[$studentId] = [
                            'id'       => $this->recordModel->getInsertID(),
                            'class_id' => $targetClassId,
                            'status'   => $recordStatus,
                        ];
                    }
                }
            }
        }

        // SELESAIKAN TRANSAKSI DATABASE
        $db->transComplete();

        $summaryMsg = "Impor Berhasil: $insertedCount siswa baru ditambahkan, $updatedCount data siswa diperbarui";
        if ($skippedCount > 0) {
            $summaryMsg .= ", $skippedCount siswa terdaftar dilewati pembaruan biodatanya";
        }
        $summaryMsg .= ". Berhasil memastikan/membuat $createdStudentUserCount akun siswa baru dan $createdParentUserCount akun orang tua baru.";

        return redirect()->to('/admin/students')
            ->with('success', $summaryMsg)
            ->with('import_success', array_slice($successLogs, 0, 50));
    }

    /**
     * Normalisasi pengenal (NIK / NISN / NIS): hapus apostrof Excel, spasi, notasi ilmiah, serta nilai kosong/nol.
     */
    private function normalizeIdentifier($raw): string
    {
        $str = trim((string)$raw);
        $str = ltrim($str, "' \t\n\r\0\x0B");
        $str = trim($str);
        if ($str === '' || $str === '-' || $str === '0') {
            return '';
        }
        if (preg_match('/^\d+(?:[.,]\d+)?[eE]\+?\d+$/', $str)) {
            $numStr = str_replace(',', '.', $str);
            $str = number_format((float)$numStr, 0, '', '');
        }
        if ($str === '0' || preg_match('/^0+$/', $str)) {
            return '';
        }
        return $str;
    }

    /**
     * Variasi pengenal untuk pencocokan yang toleran terhadap hilangnya angka 0 di depan di Excel.
     */
    private function identifierVariants(string $clean): array
    {
        if ($clean === '') {
            return [];
        }
        $variants = [$clean];
        $noZero = ltrim($clean, '0');
        if ($noZero !== '' && strlen($noZero) >= 4) {
            $variants[] = $noZero;
        }
        if (ctype_digit($clean) && strlen($clean) >= 7 && strlen($clean) < 10) {
            $variants[] = str_pad($clean, 10, '0', STR_PAD_LEFT);
        }
        return array_values(array_unique($variants));
    }

    /**
     * Normalisasi nama siswa (rapikan spasi ganda & huruf kapital).
     */
    private function normalizeStudentName($raw): string
    {
        $str = trim((string)$raw);
        $str = preg_replace('/\s+/u', ' ', $str);
        return mb_strtoupper($str ?? '', 'UTF-8');
    }

    /**
     * Normalisasi tanggal dari Excel (serial angka Excel, DD/MM/YYYY, DD-MM-YYYY, YYYY-MM-DD, maupun bulan Indonesia) ke YYYY-MM-DD.
     */
    private function normalizeExcelDate($raw): string
    {
        if ($raw === null) {
            return '';
        }
        $str = trim((string)$raw);
        $str = ltrim($str, "' \t\n\r\0\x0B");
        if ($str === '' || $str === '-' || $str === '0000-00-00') {
            return '';
        }

        if (is_numeric($str)) {
            $num = (float)$str;
            if ($num > 1000 && $num < 100000) {
                try {
                    return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($num)->format('Y-m-d');
                } catch (\Throwable $e) {
                }
            }
        }

        if (preg_match('/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})/', $str, $m)) {
            if (checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
                return sprintf('%04d-%02d-%02d', (int)$m[1], (int)$m[2], (int)$m[3]);
            }
        }

        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $str, $m)) {
            if (checkdate((int)$m[2], (int)$m[1], (int)$m[3])) {
                return sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
            }
        }

        $indoMonths = [
            'januari' => '01', 'februari' => '02', 'pebruari' => '02', 'maret' => '03',
            'april' => '04', 'mei' => '05', 'juni' => '06', 'juli' => '07',
            'agustus' => '08', 'september' => '09', 'oktober' => '10',
            'november' => '11', 'nopember' => '11', 'desember' => '12',
        ];
        $lower = mb_strtolower($str, 'UTF-8');
        foreach ($indoMonths as $mName => $mNum) {
            $lower = str_replace($mName, $mNum, $lower);
        }
        if (preg_match('/^(\d{1,2})\s+(\d{2})\s+(\d{4})$/', trim($lower), $m)) {
            if (checkdate((int)$m[2], (int)$m[1], (int)$m[3])) {
                return sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
            }
        }

        $ts = strtotime($str);
        if ($ts !== false && $ts > 0) {
            return date('Y-m-d', $ts);
        }

        return '';
    }

    /**
     * Daftarkan satu baris siswa ke dalam indeks pencarian in-memory.
     */
    private function registerStudentInLookupIndex(array $stu, array &$index): void
    {
        $nik = $this->normalizeIdentifier($stu['nik'] ?? '');
        foreach ($this->identifierVariants($nik) as $v) {
            if (!isset($index['by_nik'][$v])) {
                $index['by_nik'][$v] = $stu;
            }
        }

        $nisn = $this->normalizeIdentifier($stu['nisn'] ?? '');
        foreach ($this->identifierVariants($nisn) as $v) {
            if (!isset($index['by_nisn'][$v])) {
                $index['by_nisn'][$v] = $stu;
            }
        }

        $nis = $this->normalizeIdentifier($stu['nis'] ?? '');
        foreach ($this->identifierVariants($nis) as $v) {
            $index['by_nis'][$v][] = $stu;
        }

        $name = $this->normalizeStudentName($stu['name'] ?? '');
        $dob  = $this->normalizeExcelDate($stu['birth_date'] ?? '');
        if ($name !== '') {
            $index['by_name'][$name][] = $stu;
            if ($dob !== '') {
                $index['by_name_dob'][$name . '|' . $dob][] = $stu;
            }
        }
    }

    /**
     * Bangun indeks pencocokan siswa dari tabel students.
     */
    private function buildStudentLookupIndex(?array $students = null): array
    {
        $index = [
            'by_nik'      => [],
            'by_nisn'     => [],
            'by_nis'      => [],
            'by_name_dob' => [],
            'by_name'     => [],
        ];

        $rows = $students ?? $this->studentModel
            ->select('id, nik, nisn, nis, name, birth_date, user_id')
            ->findAll();

        foreach ($rows as $row) {
            $this->registerStudentInLookupIndex($row, $index);
        }

        return $index;
    }

    /**
     * Pencocokan siswa bertingkat yang toleran terhadap format Excel namun menghindari false-match nama kembar.
     */
    private function matchExistingStudentFromIndex(array $s, array $index): array
    {
        $nik  = $this->normalizeIdentifier($s['nik'] ?? '');
        $nisn = $this->normalizeIdentifier($s['nisn'] ?? '');
        $nis  = $this->normalizeIdentifier($s['nis'] ?? '');
        $name = $this->normalizeStudentName($s['name'] ?? '');
        $dob  = $this->normalizeExcelDate($s['birth_date'] ?? '');

        if ($nik !== '') {
            foreach ($this->identifierVariants($nik) as $v) {
                if (isset($index['by_nik'][$v])) {
                    return ['student' => $index['by_nik'][$v], 'reason' => 'NIK', 'possible_duplicate' => null];
                }
            }
        }

        if ($nisn !== '') {
            foreach ($this->identifierVariants($nisn) as $v) {
                if (isset($index['by_nisn'][$v])) {
                    return ['student' => $index['by_nisn'][$v], 'reason' => 'NISN', 'possible_duplicate' => null];
                }
            }
        }

        if ($nis !== '') {
            foreach ($this->identifierVariants($nis) as $v) {
                if (!empty($index['by_nis'][$v])) {
                    foreach ($index['by_nis'][$v] as $cand) {
                        $candNisn = $this->normalizeIdentifier($cand['nisn'] ?? '');
                        if ($nisn !== '' && $candNisn !== '' && !in_array($candNisn, $this->identifierVariants($nisn), true)) {
                            continue;
                        }
                        return ['student' => $cand, 'reason' => 'NIS', 'possible_duplicate' => null];
                    }
                }
            }
        }

        if ($name !== '' && $dob !== '' && !empty($index['by_name_dob'][$name . '|' . $dob])) {
            $candidates = $index['by_name_dob'][$name . '|' . $dob];
            if (count($candidates) === 1) {
                $cand = $candidates[0];
                $candNisn = $this->normalizeIdentifier($cand['nisn'] ?? '');
                if ($nisn === '' || $candNisn === '' || in_array($candNisn, $this->identifierVariants($nisn), true)) {
                    return ['student' => $cand, 'reason' => 'Nama + Tgl Lahir', 'possible_duplicate' => null];
                }
            } elseif ($nisn !== '' || $nik !== '' || $nis !== '') {
                foreach ($candidates as $cand) {
                    $cNik  = $this->normalizeIdentifier($cand['nik'] ?? '');
                    $cNisn = $this->normalizeIdentifier($cand['nisn'] ?? '');
                    $cNis  = $this->normalizeIdentifier($cand['nis'] ?? '');
                    if (($nik !== '' && $cNik === $nik) || ($nisn !== '' && $cNisn === $nisn) || ($nis !== '' && $cNis === $nis)) {
                        return ['student' => $cand, 'reason' => 'Nama + Tgl Lahir', 'possible_duplicate' => null];
                    }
                }
            }
        }

        $possibleDup = null;
        if ($name !== '' && !empty($index['by_name'][$name])) {
            $possibleDup = $index['by_name'][$name][0];
        }

        return ['student' => null, 'reason' => '', 'possible_duplicate' => $possibleDup];
    }

    /**
     * Gabungkan & bersihkan baris kembar di dalam satu file Excel yang sama.
     */
    private function deduplicateParsedRows(array $rows): array
    {
        $unique = [];
        $keyMap = [];
        $removed = 0;

        foreach ($rows as $row) {
            $nik  = $this->normalizeIdentifier($row['nik'] ?? '');
            $nisn = $this->normalizeIdentifier($row['nisn'] ?? '');
            $nis  = $this->normalizeIdentifier($row['nis'] ?? '');
            $name = $this->normalizeStudentName($row['name'] ?? '');
            $dob  = $this->normalizeExcelDate($row['birth_date'] ?? '');

            $keys = [];
            if ($nik !== '')  $keys[] = 'nik:' . $nik;
            if ($nisn !== '') $keys[] = 'nisn:' . (ltrim($nisn, '0') ?: $nisn);
            if ($nis !== '')  $keys[] = 'nis:' . $nis;
            if ($name !== '' && $dob !== '') $keys[] = 'nd:' . $name . '|' . $dob;

            $existingIdx = null;
            foreach ($keys as $k) {
                if (isset($keyMap[$k])) {
                    $existingIdx = $keyMap[$k];
                    break;
                }
            }

            if ($existingIdx !== null) {
                foreach ($row as $field => $val) {
                    if (empty($unique[$existingIdx][$field]) && !empty($val)) {
                        $unique[$existingIdx][$field] = $val;
                    }
                }
                $removed++;
            } else {
                $newIdx = count($unique);
                $unique[] = $row;
                foreach ($keys as $k) {
                    $keyMap[$k] = $newIdx;
                }
            }
        }

        return ['rows' => $unique, 'removed_count' => $removed];
    }

    /**
     * Parsing File Tarikan Dapodik (.xlsx) dengan deteksi header dinamis & fallback posisi kolom standar.
     */
    private function parseDapodikRows(array $rows): array
    {
        $headerRowIdx = -1;
        foreach ($rows as $idx => $row) {
            $rowStr = implode(' ', array_map('strval', $row));
            if (stripos($rowStr, 'Nama') !== false && (stripos($rowStr, 'NISN') !== false || stripos($rowStr, 'NIPD') !== false)) {
                $headerRowIdx = $idx;
                break;
            }
        }

        if ($headerRowIdx === -1) {
            return [];
        }

        $headerRow = $rows[$headerRowIdx] ?? [];
        $topHeaderStr = strtolower(implode(' ', array_map('strval', $headerRow)));
        $subHeaderRow = $rows[$headerRowIdx + 1] ?? [];
        $subHeaderStr = strtolower(implode(' ', array_map('strval', $subHeaderRow)));
        $hasSubHeader = (
            strpos($subHeaderStr, 'tahun lahir') !== false
            || strpos($subHeaderStr, 'jenjang pendidikan') !== false
            || strpos($topHeaderStr, 'data ayah') !== false
            || strpos($topHeaderStr, 'data ibu') !== false
            || (strpos($subHeaderStr, 'nama') !== false && strpos($subHeaderStr, 'nik') !== false)
        );

        // Deteksi posisi kolom secara dinamis dari teks header (fallback ke indeks Dapodik standar)
        $colMap = [];
        $section = '';
        $maxCols = max(count($headerRow), $hasSubHeader ? count($subHeaderRow) : 0);
        for ($c = 0; $c < $maxCols; $c++) {
            $hTop = strtolower(trim((string)($headerRow[$c] ?? '')));
            $hSub = $hasSubHeader ? strtolower(trim((string)($subHeaderRow[$c] ?? ''))) : '';
            if (strpos($hTop, 'ayah') !== false) {
                $section = 'ayah';
            } elseif (strpos($hTop, 'ibu') !== false) {
                $section = 'ibu';
            } elseif (strpos($hTop, 'wali') !== false) {
                $section = 'wali';
            } elseif (strpos($hTop, 'rombel') !== false || strpos($hTop, 'kebutuhan') !== false) {
                $section = '';
            }

            if ($section === '' && $hTop !== '') {
                if ($hTop === 'nama' && !isset($colMap['name'])) $colMap['name'] = $c;
                elseif (strpos($hTop, 'nipd') !== false && !isset($colMap['nis'])) $colMap['nis'] = $c;
                elseif ($hTop === 'nis' && !isset($colMap['nis'])) $colMap['nis'] = $c;
                elseif ($hTop === 'jk' || strpos($hTop, 'jenis kelamin') !== false) $colMap['gender'] = $c;
                elseif (strpos($hTop, 'nisn') !== false && !isset($colMap['nisn'])) $colMap['nisn'] = $c;
                elseif (strpos($hTop, 'tempat lahir') !== false && !isset($colMap['birth_place'])) $colMap['birth_place'] = $c;
                elseif (strpos($hTop, 'tanggal lahir') !== false && !isset($colMap['birth_date'])) $colMap['birth_date'] = $c;
                elseif ($hTop === 'nik' && !isset($colMap['nik'])) $colMap['nik'] = $c;
                elseif (strpos($hTop, 'agama') !== false && !isset($colMap['religion'])) $colMap['religion'] = $c;
                elseif ($hTop === 'alamat' && !isset($colMap['address'])) $colMap['address'] = $c;
                elseif (strpos($hTop, 'jenis tinggal') !== false) $colMap['residence_type'] = $c;
                elseif (strpos($hTop, 'transportasi') !== false) $colMap['transportation'] = $c;
                elseif (strpos($hTop, 'rombel') !== false) $colMap['rombel'] = $c;
                elseif (strpos($hTop, 'kebutuhan khusus') !== false) $colMap['special_needs'] = $c;
                elseif (strpos($hTop, 'anak ke') !== false) $colMap['child_order'] = $c;
                elseif ($hTop === 'lintang') $colMap['latitude'] = $c;
                elseif ($hTop === 'bujur') $colMap['longitude'] = $c;
                elseif (strpos($hTop, 'jarak') !== false) $colMap['distance'] = $c;
            } elseif ($section !== '' && $hSub !== '') {
                $prefix = $section === 'ayah' ? 'father_' : ($section === 'ibu' ? 'mother_' : 'guardian_');
                if ($hSub === 'nama' && !isset($colMap[$prefix . 'name'])) $colMap[$prefix . 'name'] = $c;
                elseif (strpos($hSub, 'tahun lahir') !== false && !isset($colMap[$prefix . 'birth_year'])) $colMap[$prefix . 'birth_year'] = $c;
                elseif (strpos($hSub, 'pendidikan') !== false && !isset($colMap[$prefix . 'education'])) $colMap[$prefix . 'education'] = $c;
                elseif (strpos($hSub, 'pekerjaan') !== false && !isset($colMap[$prefix . 'job'])) $colMap[$prefix . 'job'] = $c;
                elseif (strpos($hSub, 'penghasilan') !== false && !isset($colMap[$prefix . 'income'])) $colMap[$prefix . 'income'] = $c;
                elseif ($hSub === 'nik' && !isset($colMap[$prefix . 'nik'])) $colMap[$prefix . 'nik'] = $c;
            }
        }

        $defaults = [
            'name' => 1, 'nis' => 2, 'gender' => 3, 'nisn' => 4,
            'birth_place' => 5, 'birth_date' => 6, 'nik' => 7, 'religion' => 8,
            'address' => 9, 'residence_type' => 16, 'transportation' => 17,
            'father_name' => 24, 'father_birth_year' => 25, 'father_education' => 26,
            'father_job' => 27, 'father_income' => 28, 'father_nik' => 29,
            'mother_name' => 30, 'mother_birth_year' => 31, 'mother_education' => 32,
            'mother_job' => 33, 'mother_income' => 34, 'mother_nik' => 35,
            'guardian_name' => 36, 'guardian_education' => 38, 'guardian_job' => 39, 'guardian_income' => 40,
            'rombel' => 42, 'special_needs' => 55, 'child_order' => 57,
            'latitude' => 58, 'longitude' => 59, 'distance' => 65,
        ];
        $col = static fn (array $r, string $key): string => trim((string)($r[$colMap[$key] ?? $defaults[$key]] ?? ''));

        $validReligions = ['Islam', 'Kristen', 'Katholik', 'Hindu', 'Budha', 'Khonghucu'];
        $students = [];

        $startIdx = $headerRowIdx + ($hasSubHeader ? 2 : 1);
        for ($i = $startIdx; $i < count($rows); $i++) {
            $row = $rows[$i];
            $name = $this->normalizeStudentName($col($row, 'name'));

            if ($name === '' || $name === 'NAMA' || stripos($name, 'tahun lahir') !== false) {
                continue;
            }

            $nis          = $this->normalizeIdentifier($col($row, 'nis'));
            $gender       = strtoupper($col($row, 'gender') ?: 'L');
            $nisn         = $this->normalizeIdentifier($col($row, 'nisn'));
            $birthPlace   = $col($row, 'birth_place');
            $birthDate    = $this->normalizeExcelDate($row[$colMap['birth_date'] ?? $defaults['birth_date']] ?? '');
            $nik          = $this->normalizeIdentifier($col($row, 'nik'));
            $religion     = $col($row, 'religion') ?: 'Islam';
            $address      = $col($row, 'address');
            $residence    = $col($row, 'residence_type');
            $transport    = $col($row, 'transportation');
            $rombel       = $col($row, 'rombel');
            $specialNeeds = $col($row, 'special_needs');
            $childOrder   = $col($row, 'child_order');
            $latitude     = $col($row, 'latitude');
            $longitude    = $col($row, 'longitude');
            $distance     = $col($row, 'distance');

            if (!in_array($gender, ['L', 'P'])) {
                $gender = 'L';
            }

            if (!in_array($religion, $validReligions)) {
                $matchedReligion = false;
                foreach ($validReligions as $vr) {
                    if (strtolower($religion) === strtolower($vr)) {
                        $religion = $vr;
                        $matchedReligion = true;
                        break;
                    }
                }
                if (!$matchedReligion) {
                    $religion = 'Islam';
                }
            }

            $students[] = [
                'nisn'               => $nisn,
                'nis'                => $nis,
                'name'               => $name,
                'nik'                => $nik,
                'gender'             => $gender,
                'birth_place'        => $birthPlace,
                'birth_date'         => $birthDate,
                'religion'           => $religion,
                'address'            => $address,
                'residence_type'     => $residence,
                'transportation'     => $transport,
                'distance'           => $distance,
                'latitude'           => $latitude,
                'longitude'          => $longitude,
                'special_needs'      => $specialNeeds,
                'child_order'        => $childOrder,
                'rombel'             => $rombel,
                'father_name'        => $col($row, 'father_name'),
                'father_birth_year'  => $col($row, 'father_birth_year'),
                'father_education'   => $col($row, 'father_education'),
                'father_job'         => $col($row, 'father_job'),
                'father_income'      => $col($row, 'father_income'),
                'father_nik'         => $this->normalizeIdentifier($col($row, 'father_nik')),
                'mother_name'        => $col($row, 'mother_name'),
                'mother_birth_year'  => $col($row, 'mother_birth_year'),
                'mother_education'   => $col($row, 'mother_education'),
                'mother_job'         => $col($row, 'mother_job'),
                'mother_income'      => $col($row, 'mother_income'),
                'mother_nik'         => $this->normalizeIdentifier($col($row, 'mother_nik')),
                'guardian_name'      => $col($row, 'guardian_name'),
                'guardian_education' => $col($row, 'guardian_education'),
                'guardian_job'       => $col($row, 'guardian_job'),
                'guardian_income'    => $col($row, 'guardian_income'),
            ];
        }

        return $students;
    }

    /**
     * Parsing File Template ESPATA Manual
     */
    private function parseStandardRows(array $rows): array
    {
        $validReligions = ['Islam', 'Kristen', 'Katholik', 'Hindu', 'Budha', 'Khonghucu'];
        $students = [];

        foreach ($rows as $i => $row) {
            if ($i == 0) continue; // skip header

            $nisn       = $this->normalizeIdentifier($row[0] ?? '');
            $nis        = $this->normalizeIdentifier($row[1] ?? '');
            $name       = $this->normalizeStudentName($row[2] ?? '');
            $gender     = strtoupper(trim((string)($row[3] ?? 'L')));
            $birthPlace = trim((string)($row[4] ?? ''));
            $birthDate  = $this->normalizeExcelDate($row[5] ?? '');
            $religion   = trim((string)($row[6] ?? 'Islam'));

            if (empty($name)) continue;

            if (!in_array($gender, ['L', 'P'])) {
                $gender = 'L';
            }

            if (!in_array($religion, $validReligions)) {
                $matchedReligion = false;
                foreach ($validReligions as $vr) {
                    if (strtolower($religion) === strtolower($vr)) {
                        $religion = $vr;
                        $matchedReligion = true;
                        break;
                    }
                }
                if (!$matchedReligion) {
                    $religion = 'Islam';
                }
            }

            $students[] = [
                'nisn'        => $nisn,
                'nis'         => $nis,
                'name'        => $name,
                'nik'         => '',
                'gender'      => $gender,
                'birth_place' => $birthPlace,
                'birth_date'  => $birthDate,
                'religion'    => $religion,
                'rombel'      => '',
            ];
        }

        return $students;
    }

    public function downloadTemplate()
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

        // ── Sheet 1: Template (hanya header, siap diisi) ─────────────────
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Import');

        $headers = [
            'A1' => 'NISN',
            'B1' => 'NIS',
            'C1' => 'Nama Lengkap',
            'D1' => 'Jenis Kelamin (L/P)',
            'E1' => 'Tempat Lahir',
            'F1' => 'Tanggal Lahir (YYYY-MM-DD)',
            'G1' => 'Agama',
        ];
        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }

        // Style header
        $sheet->getStyle('A1:G1')->getFont()->setBold(true)->setColor(
            (new \PhpOffice\PhpSpreadsheet\Style\Color(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_WHITE))
        );
        $sheet->getStyle('A1:G1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF1976D2');
        $sheet->getStyle('A1:G1')->getAlignment()
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        // Dropdown validasi Agama di kolom G (baris 2-1000)
        $religions = 'Islam,Kristen,Katholik,Hindu,Budha,Khonghucu';
        $agamaValidation = $sheet->getCell('G2')->getDataValidation();
        $agamaValidation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
        $agamaValidation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
        $agamaValidation->setAllowBlank(true);
        $agamaValidation->setShowDropDown(true);
        $agamaValidation->setFormula1('"' . $religions . '"');
        $agamaValidation->setShowErrorMessage(true);
        $agamaValidation->setErrorTitle('Agama tidak valid');
        $agamaValidation->setError('Pilih: ' . $religions);
        for ($row = 2; $row <= 1000; $row++) {
            $sheet->getCell('G' . $row)->setDataValidation(clone $agamaValidation);
        }

        // Dropdown validasi Jenis Kelamin di kolom D (baris 2-1000)
        $genderValidation = $sheet->getCell('D2')->getDataValidation();
        $genderValidation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
        $genderValidation->setAllowBlank(true);
        $genderValidation->setShowDropDown(true);
        $genderValidation->setFormula1('"L,P"');
        $genderValidation->setShowErrorMessage(true);
        $genderValidation->setErrorTitle('Jenis Kelamin tidak valid');
        $genderValidation->setError('Pilih L (Laki-laki) atau P (Perempuan)');
        for ($row = 2; $row <= 1000; $row++) {
            $sheet->getCell('D' . $row)->setDataValidation(clone $genderValidation);
        }

        // Auto width
        foreach (['A','B','C','D','E','F','G'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // ── Sheet 2: Contoh Data (referensi, JANGAN copy ke sheet Template) ──
        $exampleSheet = $spreadsheet->createSheet();
        $exampleSheet->setTitle('Contoh Data');

        // Header contoh
        $exHeaders = ['NISN','NIS','Nama Lengkap','Jenis Kelamin (L/P)','Tempat Lahir','Tanggal Lahir (YYYY-MM-DD)','Agama'];
        foreach ($exHeaders as $col => $val) {
            $exampleSheet->setCellValue(['A','B','C','D','E','F','G'][$col] . '1', $val);
        }
        $exampleSheet->getStyle('A1:G1')->getFont()->setBold(true);
        $exampleSheet->getStyle('A1:G1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFFFC107');

        // Baris contoh
        $examples = [
            ['0012345678', '2024001', 'AHMAD FAUZI',  'L', 'Jakarta',   '2010-01-15', 'Islam'],
            ['0023456789', '2024002', 'SITI AISYAH',  'P', 'Bandung',   '2010-03-20', 'Islam'],
            ['0034567890', '2024003', 'BUDI SANTOSO', 'L', 'Surabaya',  '2010-07-10', 'Kristen'],
        ];
        $colLetters = ['A','B','C','D','E','F','G'];
        foreach ($examples as $rowIdx => $row) {
            foreach ($row as $colIdx => $val) {
                $exampleSheet->setCellValue($colLetters[$colIdx] . ($rowIdx + 2), $val);
            }
        }
        $exampleSheet->getStyle('A2:G4')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFFFF9C4');
        $exampleSheet->setCellValue('A6', '⚠️ Catatan: Sheet ini hanya contoh referensi.');
        $exampleSheet->setCellValue('A7', 'Masukkan data di sheet "Template Import", BUKAN di sheet ini.');
        $exampleSheet->getStyle('A6:A7')->getFont()->setBold(true)->getColor()->setARGB('FFD32F2F');
        foreach ($colLetters as $col) {
            $exampleSheet->getColumnDimension($col)->setAutoSize(true);
        }

        // ── Sheet 3: Petunjuk ────────────────────────────────────────────
        $guide = $spreadsheet->createSheet();
        $guide->setTitle('Petunjuk');
        $guide->setCellValue('A1', 'PETUNJUK PENGISIAN TEMPLATE IMPOR SISWA');
        $guide->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $guideData = [
            ['Kolom', 'Nama Field',       'Wajib', 'Format / Keterangan'],
            ['A',     'NISN',             'Ya *',  '10 digit angka, unik nasional'],
            ['B',     'NIS',              'Ya *',  'Nomor induk lokal sekolah'],
            ['C',     'Nama Lengkap',     'Ya',    'Nama siswa, otomatis jadi huruf kapital'],
            ['D',     'Jenis Kelamin',    'Tidak', 'L = Laki-laki | P = Perempuan (default: L)'],
            ['E',     'Tempat Lahir',     'Tidak', 'Kota/kabupaten tempat lahir'],
            ['F',     'Tanggal Lahir',    'Tidak', 'Format wajib: YYYY-MM-DD (contoh: 2010-01-15)'],
            ['G',     'Agama',            'Tidak', 'Islam / Kristen / Katholik / Hindu / Budha / Khonghucu (default: Islam)'],
        ];
        $guideColLetters = ['A','B','C','D'];
        foreach ($guideData as $idx => $rowData) {
            foreach ($rowData as $col => $val) {
                $guide->setCellValue($guideColLetters[$col] . ($idx + 3), $val);
            }
        }
        $guide->getStyle('A3:D3')->getFont()->setBold(true);
        $guide->getStyle('A3:D3')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE3F2FD');
        $guide->setCellValue('A12', '* Minimal salah satu dari NISN atau NIS harus diisi.');
        $guide->setCellValue('A13', '* Akun login siswa dan akun orang tua dibuat otomatis setelah import.');
        $guide->setCellValue('A14', '* Isi data di sheet "Template Import" saja, sheet Contoh dan Petunjuk diabaikan sistem.');
        $guide->getStyle('A12:A14')->getFont()->setItalic(true)->getColor()->setARGB('FF555555');
        foreach ($guideColLetters as $col) {
            $guide->getColumnDimension($col)->setAutoSize(true);
        }

        // Aktifkan sheet pertama saat dibuka
        $spreadsheet->setActiveSheetIndex(0);

        // ── Download ─────────────────────────────────────────────────────
        $writer   = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $filename = 'template_impor_siswa.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    /**
     * Pratinjau jumlah siswa yang akan diekspor (JSON untuk modal ekspor).
     */
    public function exportPreviewCount()
    {
        require_permission('students.view');

        $scope = $this->request->getGet('scope') === 'all' ? 'all' : 'active';
        $academicYearId = $this->request->getGet('academic_year_id');
        $classId = $this->request->getGet('class_id');

        if ($scope === 'all') {
            $academicYearId = 'all';
            $classId = null;
        }

        $exportService = new \App\Services\StudentExportService();
        $count = $exportService->countStudents([
            'scope'            => $scope,
            'academic_year_id' => $academicYearId,
            'class_id'         => $classId ? (int) $classId : null,
        ]);

        return $this->response->setJSON(['count' => $count]);
    }

    /**
     * Ekspor data siswa ke Excel (.xlsx) untuk Admin, Kepala Sekolah, dan TU/Staff.
     */
    public function exportExcel()
    {
        require_permission('students.view');

        $user = session()->get('user');
        $roleId = (int) ($user['role_id'] ?? 0);
        if (!in_array($roleId, [1, 2, 7], true)) {
            return redirect()->back()->with('error', 'Anda tidak memiliki hak akses untuk mengekspor seluruh data siswa.');
        }

        $scope = $this->request->getPost('scope') === 'all' ? 'all' : 'active';
        $sheetMode = $this->request->getPost('sheet_mode') === 'per_class' ? 'per_class' : 'combined';
        $academicYearId = $this->request->getPost('academic_year_id');
        $classId = $this->request->getPost('class_id');
        $requestedColumns = (array) ($this->request->getPost('columns') ?? []);

        $className = null;
        if ($scope === 'all') {
            $academicYearId = 'all';
            $classId = null;
        } else {
            if ($classId) {
                $classRow = $this->classModel->find((int) $classId);
                $className = $classRow['name'] ?? null;
                // Jika hanya 1 kelas spesifik yang dipilih, cukup 1 sheet gabungan
                $sheetMode = 'combined';
            }
        }

        $exportService = new \App\Services\StudentExportService();
        $columns = $exportService->resolveColumns($requestedColumns);

        $students = $exportService->fetchStudents([
            'scope'            => $scope,
            'academic_year_id' => $academicYearId,
            'class_id'         => $classId ? (int) $classId : null,
        ]);

        // Ringkasan filter untuk kop Excel
        $filterParts = [$scope === 'all' ? 'Semua Siswa (Aktif, Mutasi & Alumni)' : 'Siswa Aktif'];
        if ($scope === 'active') {
            if ($academicYearId && $academicYearId !== 'all') {
                $yearRow = $this->yearModel->find((int) $academicYearId);
                if (!empty($yearRow['year'])) {
                    $filterParts[] = 'TA ' . $yearRow['year'];
                }
            } else {
                $activeYear = $this->yearModel->where('is_active', 1)->first();
                if (!empty($activeYear['year'])) {
                    $filterParts[] = 'TA ' . $activeYear['year'];
                }
            }
            if ($className) {
                $filterParts[] = 'Kelas ' . $className;
            }
        }

        $school = (new \App\Models\SchoolModel())->first();
        $schoolName = $school['name'] ?? 'ESPATA';

        log_message(
            'info',
            sprintf(
                'StudentExport: user_id=%s role=%d scope=%s sheet_mode=%s class_id=%s rows=%d cols=%d',
                (string) ($user['id'] ?? 'unknown'),
                $roleId,
                $scope,
                $sheetMode,
                (string) ($classId ?? 'all'),
                count($students),
                count($columns)
            )
        );

        // Lepaskan session lock sebelum generate Excel (Shared Hosting friendly)
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $meta = [
            'school_name'    => $schoolName,
            'scope'          => $scope,
            'sheet_mode'     => $sheetMode,
            'class_name'     => $className,
            'filter_summary' => implode(' | ', $filterParts),
        ];

        $spreadsheet = $exportService->buildSpreadsheet($students, $columns, $meta);
        $filename = $exportService->buildFilename($meta);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    private function syncParentAccount($studentId, $nis, $name)
    {
        helper('security'); // Load security helper
        
        $username = 'ortu_' . $nis;
        $existing = $this->userModel->where([
            'related_id' => $studentId,
            'role_id' => 4,
            'related_type' => 'student'
        ])->first();

        // Generate password dengan pattern: ortu[NIS] atau tetap 12345678
        // Pilihan 1: Pattern (lebih unik)
        $defaultPassword = generate_default_password('ortu', $nis);
        
        // Pilihan 2: Fixed password (lebih mudah diingat untuk semua orang tua)
        // $defaultPassword = '12345678';

        $userData = [
            'username' => $username,
            'password' => password_hash($defaultPassword, PASSWORD_BCRYPT),
            'fullname' => 'Orang Tua ' . $name,
            'email' => $nis . '@ortu.com',
            'role_id' => 4,
            'related_id' => $studentId,
            'related_type' => 'student',
            'must_change_password' => 1, // Wajib ganti password
        ];

        if (!$existing) {
            $this->userModel->insert($userData);
        } else {
            $this->userModel->update($existing['id'], $userData);
        }
    }
}
