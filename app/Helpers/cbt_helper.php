<?php

if (!function_exists('get_cbt_user_context')) {
    /**
     * Get user context for CBT access control
     * 
     * @return array ['role_id' => int, 'user_id' => int, 'teacher_id' => int|null, 'is_admin' => bool, 'is_teacher' => bool]
     */
    function get_cbt_user_context(): array
    {
        $user = session()->get('user');
        
        if (!$user) {
            return [
                'role_id' => 0,
                'user_id' => 0,
                'teacher_id' => null,
                'is_admin' => false,
                'is_teacher' => false,
                'is_headmaster' => false
            ];
        }
        
        $roleId = (int)($user['role_id'] ?? 0);
        $userId = (int)($user['id'] ?? 0);
        $teacherId = null;
        
        // Coba ambil teacher_id dari berbagai kemungkinan field
        if ($roleId === 3) {
            // Prioritas 1: related_id dengan related_type = 'teacher'
            if (!empty($user['related_id']) && ($user['related_type'] ?? '') === 'teacher') {
                $teacherId = (int)$user['related_id'];
                log_message('debug', "CBT Context: teacher_id from related_id = {$teacherId}");
            }
            // Prioritas 2: field teacher_id langsung
            elseif (!empty($user['teacher_id'])) {
                $teacherId = (int)$user['teacher_id'];
                log_message('debug', "CBT Context: teacher_id from teacher_id field = {$teacherId}");
            }
            // Prioritas 3: query database berdasarkan user_id
            else {
                log_message('debug', "CBT Context: teacher_id not in session, querying database for user_id = {$userId}");
                $db = \Config\Database::connect();
                $userRow = $db->table('users')
                    ->select('related_id, related_type, teacher_id')
                    ->where('id', $userId)
                    ->get()
                    ->getRowArray();
                
                if ($userRow) {
                    log_message('debug', "CBT Context: DB result = " . json_encode($userRow));
                    if (!empty($userRow['related_id']) && ($userRow['related_type'] ?? '') === 'teacher') {
                        $teacherId = (int)$userRow['related_id'];
                        log_message('debug', "CBT Context: teacher_id from DB related_id = {$teacherId}");
                    } elseif (!empty($userRow['teacher_id'])) {
                        $teacherId = (int)$userRow['teacher_id'];
                        log_message('debug', "CBT Context: teacher_id from DB teacher_id field = {$teacherId}");
                    }
                } else {
                    log_message('warning', "CBT Context: No user found in DB for user_id = {$userId}");
                }
            }
        }
        
        return [
            'role_id' => $roleId,
            'user_id' => $userId,
            'teacher_id' => $teacherId,
            'is_admin' => $roleId === 1,
            'is_teacher' => $roleId === 3,
            'is_headmaster' => $roleId === 2
        ];
    }
}

if (!function_exists('can_access_cbt_bank')) {
    /**
     * Check if user can access a specific bank soal
     * 
     * @param int $bankId
     * @return bool
     */
    function can_access_cbt_bank(int $bankId): bool
    {
        $context = get_cbt_user_context();
        
        // Admin can access all
        if ($context['is_admin']) {
            return true;
        }
        
        // Teacher can only access their own
        if ($context['is_teacher'] && $context['teacher_id']) {
            $db = \Config\Database::connect();
            $bank = $db->table('cbt_question_banks')
                ->select('teacher_id')
                ->where('id', $bankId)
                ->get()
                ->getRow();
            
            return $bank && (int)$bank->teacher_id === $context['teacher_id'];
        }
        
        return false;
    }
}

if (!function_exists('can_access_cbt_test_status')) {
    /**
     * Check if user can access a specific test status
     * 
     * @param int $testStatusId
     * @return bool
     */
    function can_access_cbt_test_status(int $testStatusId): bool
    {
        $context = get_cbt_user_context();
        
        // Admin can access all
        if ($context['is_admin']) {
            return true;
        }
        
        // Guru bisa akses jika:
        // 1. Ia yang membuat jadwal ujian (created_by), ATAU
        // 2. Bank soal ujian tersebut miliknya, ATAU
        // 3. Salah satu kelas yang diampu masuk dalam class_codes ujian
        if ($context['is_teacher'] && $context['teacher_id'] && $context['user_id']) {
            $db = \Config\Database::connect();

            $testStatus = $db->table('cbt_test_status ts')
                ->select('ts.created_by, ts.class_codes, qb.teacher_id AS bank_teacher_id')
                ->join('cbt_question_banks qb', 'qb.id = ts.bank_id', 'left')
                ->where('ts.id', $testStatusId)
                ->get()
                ->getRowArray();

            if (!$testStatus) return false;

            // Cek 1: pembuat jadwal
            if ((int)$testStatus['created_by'] === $context['user_id']) return true;

            // Cek 2: bank soal milik guru ini
            if ((int)$testStatus['bank_teacher_id'] === $context['teacher_id']) return true;

            // Cek 3: salah satu kelas yang diampu ada di class_codes
            $classCodes = json_decode($testStatus['class_codes'] ?? '[]', true);
            if (!empty($classCodes)) {
                $teacherClasses = get_teacher_classes($context['teacher_id']);
                $teacherClassNames = array_map(
                    fn($c) => strtolower(trim($c['name'])),
                    $teacherClasses
                );
                foreach ($classCodes as $code) {
                    if (in_array(strtolower(trim((string)$code)), $teacherClassNames)) {
                        return true;
                    }
                }
            }
        }
        
        return false;
    }
}

if (!function_exists('can_access_cbt_exam_name')) {
    /**
     * Check if user can access a specific exam name
     * 
     * @param int $examNameId
     * @return bool
     */
    function can_access_cbt_exam_name(int $examNameId): bool
    {
        $context = get_cbt_user_context();
        
        // Admin can access all
        if ($context['is_admin']) {
            return true;
        }
        
        // Teacher can only access their own
        if ($context['is_teacher'] && $context['user_id']) {
            $db = \Config\Database::connect();
            $examName = $db->table('cbt_exam_names')
                ->select('created_by')
                ->where('id', $examNameId)
                ->get()
                ->getRow();
            
            // If created_by is null, it's accessible by all (legacy data)
            if (!$examName || $examName->created_by === null) {
                return true;
            }
            
            return (int)$examName->created_by === $context['user_id'];
        }
        
        return false;
    }
}

if (!function_exists('get_teacher_classes')) {
    /**
     * Get classes taught by a teacher
     * 
     * @param int $teacherId
     * @return array
     */
    function get_teacher_classes(int $teacherId): array
    {
        $db = \Config\Database::connect();
        
        $classes = $db->table('teaching_assignments ta')
            ->select('c.id, c.name, c.level')
            ->join('classes c', 'c.id = ta.class_id')
            ->where('ta.teacher_id', $teacherId)
            ->groupBy('c.id')
            ->get()
            ->getResultArray();
            
        // Ambil juga kelas di mana guru tersebut menjadi Wali Kelas
        $waliClasses = $db->table('classes c')
            ->select('c.id, c.name, c.level')
            ->where('c.teacher_id', $teacherId)
            ->get()
            ->getResultArray();

        $result = [];
        $addedIds = [];
        
        foreach ($classes as $c) {
            $result[] = $c;
            $addedIds[] = $c['id'];
        }
        
        foreach ($waliClasses as $wc) {
            if (!in_array($wc['id'], $addedIds)) {
                $result[] = $wc;
                $addedIds[] = $wc['id'];
            }
        }
        
        return $result;
    }
}

if (!function_exists('get_teacher_subjects')) {
    /**
     * Get subjects taught by a teacher
     * 
     * @param int $teacherId
     * @return array
     */
    function get_teacher_subjects(int $teacherId): array
    {
        $db = \Config\Database::connect();
        
        $subjects = $db->table('teaching_assignments ta')
            ->select('s.id, s.name')
            ->join('subjects s', 's.id = ta.subject_id')
            ->where('ta.teacher_id', $teacherId)
            ->groupBy('s.id')
            ->get()
            ->getResultArray();
        
        return $subjects;
    }
}

if (!function_exists('can_convert_subject_score')) {
    /**
     * Check if user can convert score for a specific subject
     * 
     * @param int $subjectId
     * @return bool
     */
    function can_convert_subject_score(int $subjectId): bool
    {
        $context = get_cbt_user_context();
        
        // Admin can convert all
        if ($context['is_admin']) {
            return true;
        }
        
        // Teacher can only convert their subjects
        if ($context['is_teacher'] && $context['teacher_id']) {
            $subjects = get_teacher_subjects($context['teacher_id']);
            $subjectIds = array_column($subjects, 'id');
            
            return in_array($subjectId, $subjectIds);
        }
        
        return false;
    }
}

if (!function_exists('update_last_activity_throttled')) {
    /**
     * Update last_activity on cbt_sessions with throttling.
     * Only writes to DB if the last update was more than $intervalSeconds ago,
     * to avoid hammering the database on every keystroke.
     *
     * @param int $studentId
     * @param int $testId
     * @param int $intervalSeconds  Minimum seconds between DB writes (default: 30)
     */
    function update_last_activity_throttled(int $studentId, int $testId, int $intervalSeconds = 30): void
    {
        try {
            $db = \Config\Database::connect();

            // Read current last_activity to decide whether to update
            $session = $db->table('cbt_sessions')
                ->select('last_activity')
                ->where('student_id', $studentId)
                ->where('test_id', $testId)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();

            if (!$session) {
                return;
            }

            $rawLast = $session['last_activity'] ?? null;
            if ($rawLast === null || $rawLast === '') {
                $lastActivity = 0;
            } elseif (is_numeric($rawLast)) {
                $lastActivity = ((int) $rawLast > 1000000000) ? (int) $rawLast : 0;
            } else {
                $lastActivity = strtotime((string) $rawLast) ?: 0;
            }
            $now = time();

            if (($now - $lastActivity) >= $intervalSeconds) {
                $db->table('cbt_sessions')
                    ->where('student_id', $studentId)
                    ->where('test_id', $testId)
                    ->set(['last_activity' => $now])
                    ->update();

                log_message('debug', "[update_last_activity_throttled] Updated for student=$studentId, test=$testId");
            }
        } catch (\Throwable $e) {
            log_message('error', '[update_last_activity_throttled] ' . $e->getMessage());
        }
    }
}

if (!function_exists('cbt_normalize_religion')) {
    /**
     * Normalisasi nama agama untuk pencocokan toleran dan case-insensitive
     *
     * @param string|null $religion
     * @return string
     */
    function cbt_normalize_religion(?string $religion): string
    {
        $r = strtolower(trim((string)$religion));
        if ($r === '') return '';
        if (strpos($r, 'islam') !== false) return 'islam';
        if (strpos($r, 'kristen') !== false || strpos($r, 'protestan') !== false) return 'kristen';
        if (strpos($r, 'katolik') !== false || strpos($r, 'katholik') !== false) return 'katolik';
        if (strpos($r, 'hindu') !== false) return 'hindu';
        if (strpos($r, 'budha') !== false || strpos($r, 'buddha') !== false) return 'buddha';
        if (strpos($r, 'konghucu') !== false || strpos($r, 'khonghucu') !== false) return 'konghucu';
        return $r;
    }
}

if (!function_exists('cbt_detect_subject_religion')) {
    /**
     * Deteksi agama dari nama mata pelajaran jika kolom religion belum diset
     *
     * @param string|null $subjectName
     * @return string
     */
    function cbt_detect_subject_religion(?string $subjectName): string
    {
        $name = strtolower(trim((string)$subjectName));
        if ($name === '') return '';

        if (preg_match('/\b(islam|pai\b)/i', $name) || strpos($name, 'agama islam') !== false) {
            return 'islam';
        }
        if (preg_match('/\b(kristen|protestan|pak\b|pakdb)/i', $name) || strpos($name, 'agama kristen') !== false) {
            return 'kristen';
        }
        if (preg_match('/\b(katolik|katholik)/i', $name) || strpos($name, 'agama katolik') !== false || strpos($name, 'agama katholik') !== false) {
            return 'katolik';
        }
        if (preg_match('/\bhindu/i', $name) || strpos($name, 'agama hindu') !== false) {
            return 'hindu';
        }
        if (preg_match('/\b(budha|buddha)/i', $name) || strpos($name, 'agama budha') !== false || strpos($name, 'agama buddha') !== false) {
            return 'buddha';
        }
        if (preg_match('/\b(konghucu|khonghucu)/i', $name) || strpos($name, 'agama konghucu') !== false || strpos($name, 'agama khonghucu') !== false) {
            return 'konghucu';
        }
        return '';
    }
}

if (!function_exists('subject_target_religion')) {
    /**
     * Tentukan target agama yang dinormalisasi dari data mata pelajaran.
     * Memprioritaskan kolom subjects.religion, dengan fallback deteksi nama mapel.
     *
     * @param array $subject
     * @return string Nilai agama ternormalisasi (mis. 'islam', 'kristen', 'katolik', ...) atau '' jika mapel umum
     */
    function subject_target_religion(array $subject): string
    {
        $rawRel = trim((string) ($subject['religion'] ?? $subject['subject_religion'] ?? ''));
        if ($rawRel !== '' && !in_array(strtolower($rawRel), ['umum', 'semua', '-'], true)) {
            $norm = cbt_normalize_religion($rawRel);
            if ($norm !== '') {
                return $norm;
            }
        }

        $subjName = trim((string) ($subject['name'] ?? $subject['subject_name'] ?? ''));
        if ($subjName !== '') {
            return cbt_detect_subject_religion($subjName);
        }

        return '';
    }
}

if (!function_exists('student_matches_religion')) {
    /**
     * Cek apakah agama siswa cocok dengan target agama mata pelajaran.
     *
     * @param string|null $studentReligion
     * @param string      $targetReligion
     * @return bool
     */
    function student_matches_religion(?string $studentReligion, string $targetReligion): bool
    {
        if ($targetReligion === '') {
            return true;
        }

        return cbt_normalize_religion($studentReligion) === $targetReligion;
    }
}

if (!function_exists('filter_students_by_subject_religion')) {
    /**
     * Saring daftar siswa berdasarkan target agama mata pelajaran.
     * Mengembalikan array berindeks ulang (0, 1, 2, ...).
     *
     * @param array $students
     * @param array $subject
     * @return array
     */
    function filter_students_by_subject_religion(array $students, array $subject): array
    {
        $targetReligion = subject_target_religion($subject);
        if ($targetReligion === '') {
            return array_values($students);
        }

        return array_values(array_filter($students, static function ($stu) use ($targetReligion) {
            return student_matches_religion($stu['religion'] ?? null, $targetReligion);
        }));
    }
}

if (!function_exists('cbt_get_test_target_religion')) {
    /**
     * Dapatkan target agama untuk ujian CBT dari cbt_test_status, subjects, atau nama mapel
     *
     * @param array $test
     * @return string
     */
    function cbt_get_test_target_religion(array $test): string
    {
        // 1. Cek dari cbt_test_status.religion jika subject_type = 'agama' (atau jika religion terisi)
        $testRel = $test['test_religion'] ?? $test['religion'] ?? '';
        $subjectType = $test['subject_type'] ?? '';
        if (!empty($testRel) && (empty($subjectType) || strtolower(trim($subjectType)) === 'agama')) {
            $norm = cbt_normalize_religion($testRel);
            if ($norm !== '') return $norm;
        }

        // 2. Cek dari subjects.religion
        $subjRel = $test['subject_religion'] ?? '';
        if (!empty($subjRel)) {
            $norm = cbt_normalize_religion($subjRel);
            if ($norm !== '') return $norm;
        }

        // 3. Fallback: deteksi dari nama mata pelajaran
        $subjName = $test['subject_name'] ?? '';
        if (!empty($subjName)) {
            $norm = cbt_detect_subject_religion($subjName);
            if ($norm !== '') return $norm;
        }

        return '';
    }
}

if (!function_exists('subject_target_religion')) {
    /**
     * Tentukan target agama yang dinormalisasi dari data mata pelajaran.
     * Memprioritaskan kolom subjects.religion, dengan fallback deteksi nama mapel.
     *
     * @param array $subject
     * @return string Nilai agama ternormalisasi (mis. 'islam', 'kristen', 'katolik', ...) atau '' jika mapel umum
     */
    function subject_target_religion(array $subject): string
    {
        $rawRel = trim((string) ($subject['religion'] ?? $subject['subject_religion'] ?? ''));
        if ($rawRel !== '' && !in_array(strtolower($rawRel), ['umum', 'semua', '-'], true)) {
            $norm = cbt_normalize_religion($rawRel);
            if ($norm !== '') {
                return $norm;
            }
        }

        $subjName = trim((string) ($subject['name'] ?? $subject['subject_name'] ?? ''));
        if ($subjName !== '') {
            return cbt_detect_subject_religion($subjName);
        }

        return '';
    }
}

if (!function_exists('student_matches_religion')) {
    /**
     * Cek apakah agama siswa cocok dengan target agama mata pelajaran.
     *
     * @param string|null $studentReligion
     * @param string      $targetReligion
     * @return bool
     */
    function student_matches_religion(?string $studentReligion, string $targetReligion): bool
    {
        if ($targetReligion === '') {
            return true;
        }

        return cbt_normalize_religion($studentReligion) === $targetReligion;
    }
}

if (!function_exists('filter_students_by_subject_religion')) {
    /**
     * Saring daftar siswa berdasarkan target agama mata pelajaran.
     * Mengembalikan array berindeks ulang (0, 1, 2, ...).
     *
     * @param array $students
     * @param array $subject
     * @return array
     */
    function filter_students_by_subject_religion(array $students, array $subject): array
    {
        $targetReligion = subject_target_religion($subject);
        if ($targetReligion === '') {
            return array_values($students);
        }

        return array_values(array_filter($students, static function ($stu) use ($targetReligion) {
            return student_matches_religion($stu['religion'] ?? null, $targetReligion);
        }));
    }
}
