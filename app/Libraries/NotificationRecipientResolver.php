<?php

namespace App\Libraries;

use CodeIgniter\Database\ConnectionInterface;
use Config\Database;

/**
 * NotificationRecipientResolver
 *
 * Komponen terpusat penentu penerima notifikasi berdasarkan relasi akademik riil.
 * Memastikan notifikasi hanya dikirim kepada guru yang memiliki kewenangan dan
 * tanggung jawab sah terhadap siswa atau tugas terkait.
 *
 * Aturan Utama:
 * 1. Konseling SD: Wali/Guru Kelas (+ Guru BK yang ditugaskan di TA aktif jika ada).
 *    Konseling SMP/SMA: Guru BK yang ditugaskan di TA aktif (Wali Kelas hanya jika
 *    dipilih/disertakan secara spesifik oleh siswa, atau jika belum ada Guru BK terplot).
 *    Admin/Kepala Sekolah dan guru non-terkait DILARANG menerima notifikasi.
 * 2. Penugasan Mapel: Guru Utama & Guru Pendamping aktif; Guru Pengganti dikecualikan.
 * 3. Tugas LMS: Opsi A (berdasarkan kelas aktif siswa saat submit, publikasi materi terverifikasi).
 * 4. Tugas Reguler: Berdasarkan penugasan mengajar aktif rombel tugas.
 * 5. Larangan keras fallback created_by & broadcast ke seluruh guru.
 */
class NotificationRecipientResolver
{
    /**
     * @var ConnectionInterface
     */
    protected $db;

    /**
     * @param ConnectionInterface|null $db
     */
    public function __construct($db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Ambil level jenjang sekolah dari tabel school_profile.
     * 1 = SD/MI, 2 = SMP/MTs, 3 = SMA/MA/SMK.
     */
    public function getSchoolLevel(): int
    {
        if (!$this->db->tableExists('school_profile')) {
            return 1;
        }
        $row = $this->db->table('school_profile')
            ->select('level')
            ->limit(1)
            ->get()->getRowArray();

        $level = (int) ($row['level'] ?? 1);
        return $level > 0 ? $level : 1;
    }

    /**
     * Dapatkan daftar pembina konseling sah (Wali Kelas & Guru BK terplot TA aktif)
     * untuk kelas aktif siswa.
     *
     * @return array{class_id: int|null, school_level: int, homeroom: int[], bk: int[], all: int[]}
     */
    public function getAllowedCounselingTeacherIds(int $studentId, ?int $contextYearId = null): array
    {
        $schoolLevel = $this->getSchoolLevel();
        $empty = [
            'class_id'     => null,
            'school_level' => $schoolLevel,
            'homeroom'     => [],
            'bk'           => [],
            'all'          => [],
        ];

        if ($studentId <= 0) {
            return $empty;
        }

        $yearId  = $contextYearId ?? $this->getActiveAcademicYearId();
        $classId = $this->getActiveStudentClassId($studentId, $yearId);
        if (!$classId) {
            return $empty;
        }

        $homeroomIds = [];
        $bkIds       = [];

        // 1. Wali Kelas / Guru Kelas aktif
        $classRow = $this->db->table('classes')
            ->select('teacher_id')
            ->where('id', $classId)
            ->where('is_active', 1)
            ->get()->getRowArray();
        $homeroomTeacherId = (int) ($classRow['teacher_id'] ?? 0);
        if ($homeroomTeacherId > 0) {
            $homeroomIds[] = $homeroomTeacherId;
        }

        // 2. Guru BK yang secara resmi diplot untuk kelas ini pada tahun ajaran aktif
        if ($this->db->tableExists('bk_counselor_assignments')) {
            $bkBuilder = $this->db->table('bk_counselor_assignments')
                ->select('teacher_id')
                ->where('class_id', $classId);
            if ($yearId) {
                $bkBuilder->where('year_id', $yearId);
            }
            $bkRows = $bkBuilder->get()->getResultArray();
            foreach ($bkRows as $row) {
                $btId = (int) ($row['teacher_id'] ?? 0);
                if ($btId > 0) {
                    $bkIds[] = $btId;
                }
            }
        }

        $homeroomIds = array_values(array_unique(array_filter($homeroomIds)));
        $bkIds       = array_values(array_unique(array_filter($bkIds)));
        $allIds      = array_values(array_unique(array_merge($homeroomIds, $bkIds)));

        return [
            'class_id'     => $classId,
            'school_level' => $schoolLevel,
            'homeroom'     => $homeroomIds,
            'bk'           => $bkIds,
            'all'          => $allIds,
        ];
    }

    /**
     * Resolusi penerima notifikasi permohonan janji temu konseling BK.
     *
     * Aturan jenjang:
     * - Jika siswa memilih satu guru secara spesifik: validasi guru tsb sah untuk kelas siswa,
     *   lalu kirim HANYA ke guru tsb.
     * - SD (level = 1): default ke Wali Kelas (+ Guru BK jika diplot eksplisit untuk kelas di TA aktif).
     * - SMP/SMA (level > 1): default HANYA ke Guru BK terplot untuk kelas di TA aktif;
     *   Wali Kelas ikut menerima jika $includeHomeroom = true atau jika belum ada Guru BK terplot.
     * - DILARANG fallback ke seluruh Guru BK sekolah lintas tahun & DILARANG kirim ke Admin.
     *
     * @param int      $studentId                  ID siswa pengaju konseling
     * @param int|null $contextYearId              ID tahun ajaran konteks (opsional, default: tahun aktif)
     * @param int|null $preferredCounselorTeacherId ID guru terpilih (opsional, jika siswa memilih guru tertentu)
     * @param bool     $includeHomeroom            Jika true di SMP/SMA, sertakan juga Wali Kelas
     * @return int[]   Array of user_id penerima sah (role_id = 3 aktif)
     */
    public function resolveCounselingRecipients(
        int $studentId,
        ?int $contextYearId = null,
        ?int $preferredCounselorTeacherId = null,
        bool $includeHomeroom = false
    ): array {
        $allowed = $this->getAllowedCounselingTeacherIds($studentId, $contextYearId);
        if (empty($allowed['class_id']) || empty($allowed['all'])) {
            return [];
        }

        // Jika siswa secara spesifik memilih satu guru konselor/wali kelas tertentu
        if ($preferredCounselorTeacherId && $preferredCounselorTeacherId > 0) {
            if (!in_array($preferredCounselorTeacherId, $allowed['all'], true)) {
                return [];
            }
            return $this->mapTeachersToActiveUserIds([$preferredCounselorTeacherId]);
        }

        $targetTeacherIds = [];

        if ($allowed['school_level'] === 1) {
            // Jenjang SD/MI: utamakan Wali Kelas, tambah Guru BK hanya jika memang diplot eksplisit di kelas ini
            $targetTeacherIds = array_merge($allowed['homeroom'], $allowed['bk']);
        } else {
            // Jenjang SMP/SMA/SMK: default HANYA Guru BK terplot kelas ini
            if (!empty($allowed['bk'])) {
                $targetTeacherIds = $allowed['bk'];
                if ($includeHomeroom && !empty($allowed['homeroom'])) {
                    $targetTeacherIds = array_merge($targetTeacherIds, $allowed['homeroom']);
                }
            } else {
                // Fallback terkendali: jika kelas belum punya Guru BK terplot, teruskan ke Wali Kelas
                $targetTeacherIds = $allowed['homeroom'];
            }
        }

        $cleanTeacherIds = array_values(array_unique(array_filter($targetTeacherIds)));
        if (empty($cleanTeacherIds)) {
            return [];
        }

        return $this->mapTeachersToActiveUserIds($cleanTeacherIds);
    }

    /**
     * Dapatkan user_id aktif (role_id = 3) dari satu teacher_id.
     */
    public function resolveUserIdForTeacher(int $teacherId): ?int
    {
        $userIds = $this->mapTeachersToActiveUserIds([$teacherId]);
        return !empty($userIds) ? (int) $userIds[0] : null;
    }

    /**
     * Dapatkan teacher_id untuk user yang sedang login (khusus role Guru / role_id = 3).
     */
    public function getTeacherIdForUser(array $user): ?int
    {
        if ((int) ($user['role_id'] ?? 0) !== 3) {
            return null;
        }

        $userId = (int) ($user['id'] ?? 0);

        if (!empty($user['related_id']) && (($user['related_type'] ?? '') === 'teacher' || empty($user['related_type']))) {
            $t = $this->db->table('teachers')
                ->select('id')
                ->where('id', (int) $user['related_id'])
                ->where('is_active', 1)
                ->get()->getRowArray();
            if (!empty($t['id'])) {
                return (int) $t['id'];
            }
        }

        if (!empty($user['teacher_id'])) {
            $t = $this->db->table('teachers')
                ->select('id')
                ->where('id', (int) $user['teacher_id'])
                ->where('is_active', 1)
                ->get()->getRowArray();
            if (!empty($t['id'])) {
                return (int) $t['id'];
            }
        }

        if ($userId > 0) {
            $t = $this->db->table('teachers')
                ->select('id')
                ->where('user_id', $userId)
                ->where('is_active', 1)
                ->get()->getRowArray();
            if (!empty($t['id'])) {
                return (int) $t['id'];
            }
        }

        return null;
    }

    /**
     * Dapatkan cakupan kelas yang boleh diakses user untuk melihat/memproses janji temu konseling.
     * Hanya Wali Kelas atau Guru BK terplot yang berwenang.
     *
     * @return array{allowed: bool, user_id: int, teacher_id: int|null, school_level: int, homeroom_class_ids: int[], bk_class_ids: int[], classes_with_bk: int[]}
     */
    public function getCounselingAppointmentScope(array $user, ?int $contextYearId = null): array
    {
        $userId      = (int) ($user['id'] ?? 0);
        $schoolLevel = $this->getSchoolLevel();
        $teacherId   = $this->getTeacherIdForUser($user);

        if (!$teacherId || $userId <= 0) {
            return [
                'allowed'            => false,
                'user_id'            => $userId,
                'teacher_id'         => null,
                'school_level'       => $schoolLevel,
                'homeroom_class_ids' => [],
                'bk_class_ids'       => [],
                'classes_with_bk'    => [],
            ];
        }

        $yearId = $contextYearId ?? $this->getActiveAcademicYearId();

        // Kelas di mana guru adalah Wali Kelas aktif
        $homeroomRows = $this->db->table('classes')
            ->select('id')
            ->where('teacher_id', $teacherId)
            ->where('is_active', 1)
            ->get()->getResultArray();
        $homeroomClassIds = array_values(array_unique(array_filter(array_map('intval', array_column($homeroomRows, 'id')))));

        // Kelas di mana guru diplot sebagai Guru BK pada TA aktif
        $bkClassIds    = [];
        $classesWithBk = [];
        if ($this->db->tableExists('bk_counselor_assignments')) {
            $bkBuilder = $this->db->table('bk_counselor_assignments')
                ->select('class_id')
                ->where('teacher_id', $teacherId);
            if ($yearId) {
                $bkBuilder->where('year_id', $yearId);
            }
            $bkRows     = $bkBuilder->get()->getResultArray();
            $bkClassIds = array_values(array_unique(array_filter(array_map('intval', array_column($bkRows, 'class_id')))));

            // Daftar class_id yang sudah memiliki ploting Guru BK pada TA aktif
            // (untuk fallback Wali Kelas di SMP/SMA hanya bila kelas belum punya Guru BK)
            if (!empty($homeroomClassIds)) {
                $checkBkBuilder = $this->db->table('bk_counselor_assignments')
                    ->select('class_id')
                    ->whereIn('class_id', $homeroomClassIds);
                if ($yearId) {
                    $checkBkBuilder->where('year_id', $yearId);
                }
                $checkRows     = $checkBkBuilder->get()->getResultArray();
                $classesWithBk = array_values(array_unique(array_filter(array_map('intval', array_column($checkRows, 'class_id')))));
            }
        }

        return [
            'allowed'            => true,
            'user_id'            => $userId,
            'teacher_id'         => $teacherId,
            'school_level'       => $schoolLevel,
            'homeroom_class_ids' => $homeroomClassIds,
            'bk_class_ids'       => $bkClassIds,
            'classes_with_bk'    => $classesWithBk,
        ];
    }

    /**
     * Cek apakah user yang login berhak melihat/memproses 1 baris janji temu konseling.
     */
    public function canUserAccessAppointment(array $user, array $appointmentRow, ?int $studentClassId = null, ?int $contextYearId = null): bool
    {
        $scope = $this->getCounselingAppointmentScope($user, $contextYearId);
        if (!$scope['allowed']) {
            return false;
        }

        $counselorId = (int) ($appointmentRow['counselor_id'] ?? 0);
        if ($counselorId > 0) {
            return $counselorId === $scope['user_id'];
        }

        $classId = $studentClassId ?? $this->getActiveStudentClassId((int) ($appointmentRow['student_id'] ?? 0), $contextYearId);
        if (!$classId) {
            return false;
        }

        $isHomeroom = in_array($classId, $scope['homeroom_class_ids'], true);
        $isBk       = in_array($classId, $scope['bk_class_ids'], true);

        if ($scope['school_level'] === 1) {
            return $isHomeroom || $isBk;
        }

        // SMP/SMA: Guru BK terplot berhak; Wali Kelas hanya berhak bila kelas belum punya Guru BK terplot
        if ($isBk) {
            return true;
        }

        return $isHomeroom && !in_array($classId, $scope['classes_with_bk'], true);
    }

    /**
     * Resolusi guru pengampu mata pelajaran (Guru Utama dan Guru Pendamping).
     *
     * @param int      $classId       ID kelas
     * @param int      $subjectId     ID mata pelajaran
     * @param int|null $contextYearId ID tahun ajaran (opsional, default: tahun aktif)
     * @return int[]   Array of user_id guru pengampu sah
     */
    public function resolveSubjectTeacherRecipients(int $classId, int $subjectId, ?int $contextYearId = null): array
    {
        if ($classId <= 0 || $subjectId <= 0) {
            return [];
        }

        $yearId = $contextYearId ?? $this->getActiveAcademicYearId();
        if (!$yearId) {
            return [];
        }

        // Hanya role 'utama' dan 'pendamping' yang menjadi penerima sah.
        // Guru pengganti ('pengganti') tidak otomatis menerima.
        $rows = $this->db->table('teaching_assignments')
            ->select('teacher_id')
            ->where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->where('academic_year_id', $yearId)
            ->whereIn('role', ['utama', 'pendamping'])
            ->get()->getResultArray();

        if (empty($rows)) {
            return [];
        }

        $teacherIds = array_unique(array_filter(array_map('intval', array_column($rows, 'teacher_id'))));
        return $this->mapTeachersToActiveUserIds($teacherIds);
    }

    /**
     * Resolusi penerima tugas langkah materi LMS Belajar (Mengikuti Opsi A).
     *
     * Ketentuan Opsi A:
     * - Hak akses & penentuan kelas mengikuti kelas aktif siswa saat submit.
     * - Materi harus dipublikasikan ke kelas aktif tersebut (subject_material_publishes).
     * - Penerima adalah guru utama & pendamping kelas aktif tersebut.
     * - Guru kelas lama tidak menerima notifikasi.
     * - Tidak ada fallback created_by.
     *
     * @param int      $studentId     ID siswa pengumpul tugas
     * @param array    $taskRow       Data baris tugas (dari tabel tugas)
     * @param int|null $contextYearId ID tahun ajaran (opsional, default: tahun aktif)
     * @return int[]   Array of user_id guru pengampu sah
     */
    public function resolveLmsTaskRecipients(int $studentId, array $taskRow, ?int $contextYearId = null): array
    {
        if ($studentId <= 0 || empty($taskRow)) {
            return [];
        }

        $yearId = $contextYearId ?? $this->getActiveAcademicYearId();
        if (!$yearId) {
            return [];
        }

        // 1. Tentukan kelas aktif siswa saat pengumpulan (Opsi A)
        $activeClassId = $this->getActiveStudentClassId($studentId, $yearId);
        if (!$activeClassId) {
            return [];
        }

        // 2. Identifikasi subject_id dan material_id
        $subjectId = (int) ($taskRow['subject_id'] ?? 0);
        $subMatId  = (int) ($taskRow['material_id'] ?? 0);

        if ($subMatId <= 0 && !empty($taskRow['segment_id'])) {
            $seg = $this->db->table('material_segments')
                ->select('material_id')
                ->where('id', (int) $taskRow['segment_id'])
                ->get()->getRowArray();
            $subMatId = (int) ($seg['material_id'] ?? 0);
        }

        if ($subjectId <= 0 && $subMatId > 0) {
            $subMat = $this->db->table('subject_materials')
                ->select('subject_id')
                ->where('id', $subMatId)
                ->get()->getRowArray();
            $subjectId = (int) ($subMat['subject_id'] ?? 0);
        }

        if ($subjectId <= 0) {
            return [];
        }

        // 3. Validasi bahwa materi ini memang dipublikasikan untuk kelas aktif siswa
        if ($subMatId > 0 && $this->db->tableExists('subject_material_publishes')) {
            $isPublished = (bool) $this->db->table('subject_material_publishes')
                ->where('material_id', $subMatId)
                ->where('class_id', $activeClassId)
                ->where('is_active', 1)
                ->where('(scheduled_at IS NULL OR scheduled_at <= NOW())')
                ->countAllResults();

            if (!$isPublished) {
                // Materi belum/tidak dipublikasikan untuk kelas aktif siswa
                return [];
            }
        }

        // 4. Resolusi guru utama & pendamping kelas aktif siswa
        return $this->resolveSubjectTeacherRecipients($activeClassId, $subjectId, $yearId);
    }

    /**
     * Resolusi penerima tugas reguler kelas.
     *
     * Prioritas:
     * 1. teaching_assignments pada kelas tugas (atau kelas aktif siswa jika class_id null).
     * 2. Fallback terkendali via teacher_id jika terbukti sah mengajar mapel & TA tersebut.
     * 3. created_by DILARANG menjadi fallback.
     *
     * @param int      $studentId     ID siswa pengumpul tugas
     * @param array    $taskRow       Data baris tugas (dari tabel tugas)
     * @param int|null $contextYearId ID tahun ajaran (opsional, default: tahun aktif)
     * @return int[]   Array of user_id guru pengampu sah
     */
    public function resolveRegularTaskRecipients(int $studentId, array $taskRow, ?int $contextYearId = null): array
    {
        if (empty($taskRow)) {
            return [];
        }

        $yearId = $contextYearId ?? $this->getActiveAcademicYearId();
        if (!$yearId) {
            return [];
        }

        $subjectId = (int) ($taskRow['subject_id'] ?? 0);
        if ($subjectId <= 0) {
            return [];
        }

        // Prioritas kelas: class_id spesifik tugas jika ada, atau kelas aktif siswa
        $classId = (int) ($taskRow['class_id'] ?? 0);
        if ($classId <= 0 && $studentId > 0) {
            $classId = (int) ($this->getActiveStudentClassId($studentId, $yearId) ?? 0);
        }

        if ($classId > 0) {
            $teacherUserIds = $this->resolveSubjectTeacherRecipients($classId, $subjectId, $yearId);
            if (!empty($teacherUserIds)) {
                return $teacherUserIds;
            }
        }

        // Fallback terkendali: tugas.teacher_id HANYA jika terverifikasi sah di teaching_assignments
        $fallbackTeacherId = (int) ($taskRow['teacher_id'] ?? 0);
        if ($fallbackTeacherId > 0) {
            $isValid = (bool) $this->db->table('teaching_assignments')
                ->where('teacher_id', $fallbackTeacherId)
                ->where('subject_id', $subjectId)
                ->where('academic_year_id', $yearId)
                ->countAllResults();

            if ($isValid) {
                return $this->mapTeachersToActiveUserIds([$fallbackTeacherId]);
            }
        }

        // DILARANG keras fallback ke created_by. Kembalikan kosong jika tidak ada guru sah.
        return [];
    }

    /**
     * Dapatkan ID kelas aktif siswa pada tahun ajaran tertentu (dengan fallback otomatis).
     *
     * @param int      $studentId
     * @param int|null $yearId
     * @return int|null
     */
    public function getActiveStudentClassId(int $studentId, ?int $yearId = null): ?int
    {
        if ($yearId && $yearId > 0) {
            $row = $this->db->table('student_records')
                ->select('class_id')
                ->where('student_id', $studentId)
                ->where('academic_year_id', $yearId)
                ->where('status', 'aktif')
                ->get()->getRowArray();

            $classId = (int) ($row['class_id'] ?? 0);
            if ($classId > 0) {
                return $classId;
            }
        }

        // Fallback 1: Cari dari student_records aktif terbaru (jika data tahun aktif belum di-rollover)
        $latestRecord = $this->db->table('student_records')
            ->select('class_id')
            ->where('student_id', $studentId)
            ->where('status', 'aktif')
            ->orderBy('academic_year_id', 'DESC')
            ->get()->getRowArray();
        $classId = (int) ($latestRecord['class_id'] ?? 0);
        if ($classId > 0) {
            return $classId;
        }

        // Fallback 2: Cari langsung dari kolom students.class_id
        $studentRow = $this->db->table('students')
            ->select('class_id')
            ->where('id', $studentId)
            ->get()->getRowArray();
        $classId = (int) ($studentRow['class_id'] ?? 0);
        return $classId > 0 ? $classId : null;
    }

    /**
     * Dapatkan ID tahun ajaran yang sedang aktif.
     *
     * @return int|null
     */
    public function getActiveAcademicYearId(): ?int
    {
        $row = $this->db->table('academic_years')
            ->select('id')
            ->where('is_active', 1)
            ->get()->getRowArray();

        $id = (int) ($row['id'] ?? 0);
        return $id > 0 ? $id : null;
    }

    /**
     * Dapatkan seluruh user_id aktif dengan role Admin (role_id = 1).
     * Digunakan untuk eskalasi peringatan konfigurasi sistem tanpa identitas siswa.
     *
     * @return int[]
     */
    public function getAdminUserIds(): array
    {
        $rows = $this->db->table('users')
            ->select('id')
            ->where('role_id', 1)
            ->where('is_active', 1)
            ->get()->getResultArray();

        return array_values(array_unique(array_filter(array_map('intval', array_column($rows, 'id')))));
    }

    /**
     * Petakan daftar teacher_id ke user_id aktif akun Guru (role_id = 3).
     *
     * @param int[] $teacherIds
     * @return int[]
     */
    public function mapTeachersToActiveUserIds(array $teacherIds): array
    {
        $cleanTeacherIds = array_unique(array_filter(array_map('intval', $teacherIds)));
        if (empty($cleanTeacherIds)) {
            return [];
        }

        // 1. Relasi via teachers.user_id
        $teacherRows = $this->db->table('teachers')
            ->select('user_id')
            ->whereIn('id', $cleanTeacherIds)
            ->where('is_active', 1)
            ->get()->getResultArray();
        $userIds1 = array_filter(array_map('intval', array_column($teacherRows, 'user_id')));

        // 2. Relasi via users.related_id (role_id = 3, related_type = 'teacher')
        $userRows = $this->db->table('users')
            ->select('id')
            ->where('role_id', 3)
            ->where('related_type', 'teacher')
            ->whereIn('related_id', $cleanTeacherIds)
            ->where('is_active', 1)
            ->get()->getResultArray();
        $userIds2 = array_filter(array_map('intval', array_column($userRows, 'id')));

        $allUserIds = array_unique(array_merge($userIds1, $userIds2));
        if (empty($allUserIds)) {
            return [];
        }

        // Verifikasi akhir: harus aktif dan memiliki role_id = 3 (Guru)
        $validUsers = $this->db->table('users')
            ->select('id')
            ->whereIn('id', $allUserIds)
            ->where('role_id', 3)
            ->where('is_active', 1)
            ->get()->getResultArray();

        return array_values(array_unique(array_filter(array_map('intval', array_column($validUsers, 'id')))));
    }
}
