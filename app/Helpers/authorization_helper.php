<?php

/**
 * Authorization Helper
 * 
 * Helper functions untuk role-based access control (Dynamic RBAC)
 * Permission disimpan di tabel `permissions` dan `role_permissions`.
 * Admin bisa mengatur permission setiap role melalui halaman pengaturan.
 */

if (!function_exists('has_permission')) {
    /**
     * Check if current user has permission
     * 
     * @param string $permission Permission name (e.g., 'students.view', 'cbt.manage')
     * @return bool
     */
    function has_permission(string $permission): bool
    {
        $user = session()->get('user');
        if (!$user) {
            return false;
        }

        $roleId = (int) ($user['role_id'] ?? 0);
        if ($roleId === 0) {
            return false;
        }

        // Khusus permission keuangan (finance.* / payment.*):
        // Jangan bypass otomatis untuk Admin jika akun tersebut adalah Admin Teknis (bukan Super Admin / Pengelola Keuangan)
        if (str_starts_with($permission, 'finance.') || str_starts_with($permission, 'payment.')) {
            if (function_exists('helper')) {
                helper('finance');
            }
            if (function_exists('can_access_finance') && !can_access_finance()) {
                return false;
            }
        }

        // Admin (role 1) always has full access as a safety net
        if ($roleId === 1) {
            return true;
        }

        try {
            $rolePerms = \App\Models\PermissionModel::getCachedRolePermissions();
            $permsForRole = $rolePerms[$roleId] ?? [];

            // Exact match
            if (in_array($permission, $permsForRole)) {
                return true;
            }

            // Check if role has 'module.manage' which grants all actions in that module
            $parts = explode('.', $permission, 2);
            if (count($parts) === 2) {
                $module = $parts[0];
                if (in_array($module . '.manage', $permsForRole)) {
                    return true;
                }
            }

            return false;
        } catch (\Exception $e) {
            // Fallback jika tabel belum ada (misal saat migration belum jalan)
            log_message('warning', 'has_permission fallback: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('require_permission')) {
    /**
     * Require permission or redirect with error
     * 
     * @param string $permission Permission name
     * @param string $redirectUrl Redirect URL if no permission (default: back)
     * @return void
     */
    function require_permission(string $permission, string $redirectUrl = null): void
    {
        if (!has_permission($permission)) {
            $message = 'Anda tidak memiliki akses untuk melakukan aksi ini.';
            
            if ($redirectUrl) {
                redirect()->to($redirectUrl)->with('error', $message)->send();
            } else {
                redirect()->back()->with('error', $message)->send();
            }
            exit;
        }
    }
}

if (!function_exists('is_admin')) {
    /**
     * Check if current user is admin
     * 
     * @return bool
     */
    function is_admin(): bool
    {
        $user = session()->get('user');
        return ($user['role_id'] ?? null) == 1;
    }
}

if (!function_exists('is_teacher')) {
    /**
     * Check if current user is teacher
     * 
     * @return bool
     */
    function is_teacher(): bool
    {
        $user = session()->get('user');
        return ($user['role_id'] ?? null) == 3;
    }
}

if (!function_exists('is_student')) {
    /**
     * Check if current user is student
     * 
     * @return bool
     */
    function is_student(): bool
    {
        $user = session()->get('user');
        return ($user['role_id'] ?? null) == 5;
    }
}

if (!function_exists('is_parent')) {
    /**
     * Check if current user is parent
     * 
     * @return bool
     */
    function is_parent(): bool
    {
        $user = session()->get('user');
        return ($user['role_id'] ?? null) == 4;
    }
}

if (!function_exists('is_kepsek')) {
    /**
     * Check if current user is kepala sekolah
     * 
     * @return bool
     */
    function is_kepsek(): bool
    {
        $user = session()->get('user');
        return ($user['role_id'] ?? null) == 2;
    }
}

if (!function_exists('can_access_student')) {
    /**
     * Check if current user can access specific student data
     * 
     * @param int $studentId Student ID to check
     * @return bool
     */
    function can_access_student(int $studentId): bool
    {
        $user = session()->get('user');
        if (!$user) {
            return false;
        }

        $roleId = $user['role_id'] ?? null;
        
        // Admin and Kepsek can access all students
        if ($roleId == 1 || $roleId == 2) {
            return true;
        }
        
        // Teacher can access students in their class
        if ($roleId == 3) {
            $teacherId = $user['teacher_id'] ?? $user['related_id'] ?? null;
            if (!$teacherId) {
                return false;
            }
            
            // Check if student is in teacher's class
            $db = \Config\Database::connect();
            $class = $db->table('classes')
                ->where('teacher_id', $teacherId)
                ->get()
                ->getRowArray();
            
            if (!$class) {
                return false;
            }
            
            $studentRecord = $db->table('student_records')
                ->where('student_id', $studentId)
                ->where('class_id', $class['id'])
                ->where('status', 'aktif')
                ->get()
                ->getRowArray();
            
            return !empty($studentRecord);
        }
        
        // Parent can only access their own child
        if ($roleId == 4) {
            return ($user['related_id'] ?? null) == $studentId;
        }
        
        // Student can only access their own data
        if ($roleId == 5) {
            return ($user['related_id'] ?? null) == $studentId;
        }
        
        return false;
    }
}

if (!function_exists('is_school_swasta')) {
    /**
     * Check if the school status is "swasta" (private)
     * Useful to conditionally enable/disable modules exclusive to private schools.
     * 
     * @return bool
     */
    function is_school_swasta(): bool
    {
        $cache = cache();
        $cached = $cache->get('school_status');
        
        if ($cached !== null) {
            return $cached === 'swasta';
        }

        try {
            $db = \Config\Database::connect();
            if (!$db->fieldExists('status', 'school_profile')) {
                return false;
            }
            $school = $db->table('school_profile')
                ->select('status')
                ->get()
                ->getRowArray();

            $status = $school['status'] ?? null;
            $cache->save('school_status', $status, 3600); // cache 1 hour

            return $status === 'swasta';
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('is_school_negeri')) {
    /**
     * Check if the school status is "negeri" (public)
     * 
     * @return bool
     */
    function is_school_negeri(): bool
    {
        $cache = cache();
        $cached = $cache->get('school_status');
        
        if ($cached !== null) {
            return $cached === 'negeri';
        }

        try {
            $db = \Config\Database::connect();
            if (!$db->fieldExists('status', 'school_profile')) {
                return false;
            }
            $school = $db->table('school_profile')
                ->select('status')
                ->get()
                ->getRowArray();

            $status = $school['status'] ?? null;
            $cache->save('school_status', $status, 3600);

            return $status === 'negeri';
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('is_landing_page_enabled')) {
    /**
     * Periksa apakah halaman depan (web publik sekolah) diaktifkan di Identitas Sekolah.
     * Jika false (0), pengunjung utama langsung diarahkan ke halaman login / dashboard.
     */
    function is_landing_page_enabled(): bool
    {
        $cache  = cache();
        $cached = $cache->get('school_show_landing_page');

        if ($cached !== null) {
            return (string) $cached === '1';
        }

        try {
            $db = \Config\Database::connect();
            if (!$db->fieldExists('show_landing_page', 'school_profile')) {
                return true;
            }

            $school = $db->table('school_profile')
                ->select('show_landing_page')
                ->get()
                ->getRowArray();

            $enabled = ($school && isset($school['show_landing_page']))
                ? ((int) $school['show_landing_page'] === 1)
                : true;

            $cache->save('school_show_landing_page', $enabled ? '1' : '0', 3600);
            return $enabled;
        } catch (\Throwable $e) {
            return true;
        }
    }
}

if (!function_exists('redirect_if_landing_page_disabled')) {
    /**
     * Kembalikan RedirectResponse ke /login (atau /dashboard jika sudah login)
     * apabila halaman depan web sekolah dinonaktifkan di pengaturan sekolah.
     */
    function redirect_if_landing_page_disabled(): ?\CodeIgniter\HTTP\RedirectResponse
    {
        if (is_landing_page_enabled()) {
            return null;
        }

        return redirect()->to(session()->get('logged_in') ? '/dashboard' : '/login');
    }
}

if (!function_exists('can_access_class')) {
    /**
     * Check if current user can access specific class data
     * 
     * @param int $classId Class ID to check
     * @return bool
     */
    function can_access_class(int $classId): bool
    {
        $user = session()->get('user');
        if (!$user) {
            return false;
        }

        $roleId = $user['role_id'] ?? null;
        
        // Admin and Kepsek can access all classes
        if ($roleId == 1 || $roleId == 2) {
            return true;
        }
        
        // Teacher can access their own class
        if ($roleId == 3) {
            $teacherId = $user['teacher_id'] ?? $user['related_id'] ?? null;
            if (!$teacherId) {
                return false;
            }
            
            $db = \Config\Database::connect();
            $class = $db->table('classes')
                ->where('id', $classId)
                ->where('teacher_id', $teacherId)
                ->get()
                ->getRowArray();
            
            return !empty($class);
        }
        
        return false;
    }
}

if (!function_exists('get_school_level')) {
    /**
     * Get the school level from db (1=SD, 2=SMP, 3=SMA)
     *
     * @return int e.g. 1, 2, or 3
     */
    function get_school_level(): int
    {
        $cache = cache();
        $cached = $cache->get('school_level_int');

        if ($cached !== null) {
            return (int)$cached;
        }

        try {
            $db = \Config\Database::connect();
            if (!$db->fieldExists('level', 'school_profile')) {
                return 3; // default fallback SMA
            }
            $school = $db->table('school_profile')
                ->select('level')
                ->get()
                ->getRowArray();

            $level = (int)($school['level'] ?? 3);
            $cache->save('school_level_int', $level, 3600);

            return $level;
        } catch (\Throwable $e) {
            return 3;
        }
    }
}

if (!function_exists('is_school_sd')) {
    /** Returns true jika sekolah adalah SD/MI */
    function is_school_sd(): bool
    {
        return get_school_level() === 1;
    }
}

if (!function_exists('is_school_smp')) {
    /** Returns true jika sekolah adalah SMP/MTs */
    function is_school_smp(): bool
    {
        return get_school_level() === 2;
    }
}

if (!function_exists('is_school_sma')) {
    /** Returns true jika sekolah adalah SMA/MA/SMK */
    function is_school_sma(): bool
    {
        return get_school_level() === 3;
    }
}

if (!function_exists('bk_counseling_types')) {
    /**
     * Kembalikan array jenis bimbingan yang sesuai dengan jenjang sekolah.
     * SD: hanya Pribadi, Sosial, Belajar
     * SMP: tambah Karir dasar
     * SMA/K: semua termasuk Karir lanjut dan Akademik
     */
    function bk_counseling_types(): array
    {
        if (is_school_sd()) {
            return [
                'Pribadi' => 'Bimbingan Pribadi',
                'Sosial'  => 'Bimbingan Sosial',
                'Belajar' => 'Bimbingan Belajar',
            ];
        } elseif (is_school_smp()) {
            return [
                'Pribadi'  => 'Bimbingan Pribadi',
                'Sosial'   => 'Bimbingan Sosial',
                'Belajar'  => 'Bimbingan Belajar',
                'Karir'    => 'Bimbingan Karir & Minat',
            ];
        } else {
            // SMA/K/MA
            return [
                'Pribadi'   => 'Bimbingan Pribadi',
                'Sosial'    => 'Bimbingan Sosial',
                'Belajar'   => 'Bimbingan Belajar',
                'Karir'     => 'Bimbingan Karir & Studi Lanjut',
                'Akademik'  => 'Bimbingan Akademik',
            ];
        }
    }
}

if (!function_exists('get_subject_level_class_scope')) {
    /**
     * Tentukan cakupan class_id yang berbagi ATP/TP/KKTP/Modul untuk kombinasi
     * mata pelajaran + level + kelas terpilih pada tahun ajaran berjalan.
     *
     * - Single-guru di level tsb (<= 1 guru): seluruh kelas se-level berbagi dokumen.
     * - Multi-guru di level tsb (> 1 guru): hanya kelas-kelas se-level yang diampu oleh
     *   guru pengampu kelas terpilih (mis. Guru A -> [7A,7B], Guru B -> [7C,7D,7E]).
     *
     * @return array{is_multi_guru: bool, teacher_id: ?int, class_ids: int[], all_level_class_ids: int[]}
     */
    function get_subject_level_class_scope(
        int $subjectId,
        int $classLevel,
        int $classId,
        ?int $academicYearId = null,
        ?int $explicitTeacherId = null
    ): array {
        $db = \Config\Database::connect();

        if (empty($academicYearId)) {
            $activeYear = $db->table('academic_years')
                ->select('id')
                ->where('is_active', 1)
                ->get()
                ->getRowArray();
            $academicYearId = (int) ($activeYear['id'] ?? 0);
        }

        $allLevelClassIds = [];
        if ($classLevel > 0) {
            $lvlRows = $db->table('classes')
                ->select('id')
                ->where('level', $classLevel)
                ->get()
                ->getResultArray();
            $allLevelClassIds = array_map('intval', array_column($lvlRows, 'id'));
        }
        if ($classId > 0 && !in_array($classId, $allLevelClassIds, true)) {
            $allLevelClassIds[] = $classId;
        }
        $allLevelClassIds = array_values(array_unique(array_filter($allLevelClassIds)));

        $taQuery = $db->table('teaching_assignments ta')
            ->select('ta.class_id, ta.teacher_id')
            ->join('classes c', 'c.id = ta.class_id')
            ->where('ta.subject_id', $subjectId)
            ->where('c.level', $classLevel);

        if ($academicYearId > 0) {
            $taQuery->where('ta.academic_year_id', $academicYearId);
        }

        $taRows = $taQuery->get()->getResultArray();

        $distinctTeachers = [];
        $classTeacherMap  = [];
        $teacherClasses   = [];

        foreach ($taRows as $r) {
            $cid = (int) ($r['class_id'] ?? 0);
            $tid = (int) ($r['teacher_id'] ?? 0);
            if ($tid > 0) {
                $distinctTeachers[$tid] = true;
                if ($cid > 0) {
                    $classTeacherMap[$cid]  = $tid;
                    $teacherClasses[$tid][] = $cid;
                }
            }
        }

        $isMultiGuru = count($distinctTeachers) > 1;
        $ownerTeacherId = $classTeacherMap[$classId] ?? ($explicitTeacherId ?: null);

        if (!$isMultiGuru) {
            if ($ownerTeacherId === null && !empty($distinctTeachers)) {
                $ownerTeacherId = (int) array_key_first($distinctTeachers);
            }
            return [
                'is_multi_guru'       => false,
                'teacher_id'          => $ownerTeacherId,
                'class_ids'           => $allLevelClassIds ?: ($classId > 0 ? [$classId] : [0]),
                'all_level_class_ids' => $allLevelClassIds,
            ];
        }

        if ($ownerTeacherId && !empty($teacherClasses[$ownerTeacherId])) {
            $peerIds = $teacherClasses[$ownerTeacherId];
            if ($classId > 0 && !in_array($classId, $peerIds, true)) {
                $peerIds[] = $classId;
            }
            $peerIds = array_values(array_unique(array_map('intval', $peerIds)));

            return [
                'is_multi_guru'       => true,
                'teacher_id'          => $ownerTeacherId,
                'class_ids'           => $peerIds,
                'all_level_class_ids' => $allLevelClassIds,
            ];
        }

        return [
            'is_multi_guru'       => true,
            'teacher_id'          => $ownerTeacherId,
            'class_ids'           => $classId > 0 ? [$classId] : [0],
            'all_level_class_ids' => $allLevelClassIds,
        ];
    }
}
