<?php

namespace App\Services\Finance;

use Config\Database;

class BayaranMigratorService
{
    protected $targetDb;

    public function __construct()
    {
        $this->targetDb = Database::connect();
        helper(['finance']);
    }

    /**
     * Memastikan kolom `source_id` sudah tersedia di seluruh tabel keuangan ESPATA
     * melalui sistem migrasi resmi CodeIgniter 4.
     */
    public function ensureSourceIdColumns(): void
    {
        if (
            $this->targetDb->tableExists('fin_pos_bayar')
            && !$this->targetDb->fieldExists('source_id', 'fin_pos_bayar')
        ) {
            try {
                $migrations = \Config\Services::migrations();
                $migrations->latest();
            } catch (\Throwable $e) {
                log_message('error', '[BayaranMigratorService::ensureSourceIdColumns] ' . $e->getMessage());
            }
        }
    }

    /**
     * Buat koneksi ke database sumber (default: 'bayaran' pada host yang ditentukan)
     */
    public function getSourceConnection(
        string $dbName = 'bayaran',
        string $host = '',
        string $user = '',
        string $pass = '',
        int $port = 0
    ) {
        $defaultDb = config('Database')->default ?? [];

        $targetHost = ($host !== '') ? trim($host) : ($defaultDb['hostname'] ?? 'localhost');
        $targetUser = ($user !== '') ? trim($user) : ($defaultDb['username'] ?? 'root');
        $targetPass = ($pass !== '') ? (string) $pass : ($defaultDb['password'] ?? '');
        $targetPort = ($port > 0) ? (int) $port : (int) ($defaultDb['port'] ?? 3306);

        $customConfig = [
            'DSN'      => '',
            'hostname' => $targetHost,
            'username' => $targetUser,
            'password' => $targetPass,
            'database' => $dbName,
            'DBDriver' => 'MySQLi',
            'DBPrefix' => '',
            'pConnect' => false,
            'DBDebug'  => false,
            'charset'  => 'utf8mb4',
            'DBCollat' => 'utf8mb4_general_ci',
            'port'     => $targetPort,
        ];

        try {
            $sourceDb = Database::connect($customConfig);
            $sourceDb->initialize();
            return $sourceDb;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Preview migrasi: hitung jumlah record, nominal perbandingan Sumber vs Target ESPATA, dan pemetaan
     */
    public function getPreview(string $dbName = 'bayaran', array $config = []): array
    {
        $sourceDb = $this->getSourceConnection(
            $dbName,
            $config['host'] ?? '',
            $config['user'] ?? '',
            $config['pass'] ?? '',
            (int) ($config['port'] ?? 0)
        );
        if (!$sourceDb) {
            $hostText = !empty($config['host']) ? " pada host '" . esc($config['host']) . "'" : "";
            return [
                'success' => false,
                'message' => "Database sumber '{$dbName}'{$hostText} tidak dapat diakses atau gagal terhubung. Pastikan kredensial benar dan izin akses database telah diberikan.",
            ];
        }

        // Cek tabel-tabel sumber
        $tables = $sourceDb->listTables();
        $requiredTables = ['pos_bayar', 'jenis_bayar', 'tagihan_siswa', 'pembayaran', 'transaksi_pos', 'kasbon', 'kasbon_bayar'];
        $missing = array_diff($requiredTables, $tables);

        if (!empty($missing)) {
            return [
                'success' => false,
                'message' => "Tabel berikut tidak ditemukan di database {$dbName}: " . implode(', ', $missing),
            ];
        }

        // Statistik Database Sumber (bayaran)
        $countPos        = $sourceDb->table('pos_bayar')->countAllResults();
        $countJenis      = $sourceDb->table('jenis_bayar')->countAllResults();
        $countTagihan    = $sourceDb->table('tagihan_siswa')->countAllResults();
        $countBayar      = $sourceDb->table('pembayaran')->countAllResults();
        $countTxPos      = $sourceDb->table('transaksi_pos')->countAllResults();
        $countKasbon     = $sourceDb->table('kasbon')->countAllResults();
        $countKasbonByr  = $sourceDb->table('kasbon_bayar')->countAllResults();
        $countKelasSiswa = $sourceDb->tableExists('kelas_siswa') ? $sourceDb->table('kelas_siswa')->countAllResults() : 0;

        $sumTagihan = (float) ($sourceDb->table('tagihan_siswa')->selectSum('jumlah')->get()->getRowArray()['jumlah'] ?? 0);
        $sumBayar   = (float) ($sourceDb->table('pembayaran')->selectSum('jumlah_bayar')->get()->getRowArray()['jumlah_bayar'] ?? 0);
        $sumTxMasuk = (float) ($sourceDb->table('transaksi_pos')->where('tipe', 'masuk')->selectSum('jumlah')->get()->getRowArray()['jumlah'] ?? 0);
        $sumTxKeluar= (float) ($sourceDb->table('transaksi_pos')->where('tipe', 'keluar')->selectSum('jumlah')->get()->getRowArray()['jumlah'] ?? 0);
        $sumKasbon  = (float) ($sourceDb->table('kasbon')->selectSum('jumlah')->get()->getRowArray()['jumlah'] ?? 0);

        // Statistik Database Target (ESPATA) saat ini
        $targetCountPos       = $this->targetDb->table('fin_pos_bayar')->countAllResults();
        $targetCountJenis     = $this->targetDb->table('fin_jenis_bayar')->countAllResults();
        $targetCountTagihan   = $this->targetDb->table('fin_tagihan_siswa')->countAllResults();
        $targetCountBayar     = $this->targetDb->table('fin_pembayaran')->countAllResults();
        $targetCountTxPos     = $this->targetDb->table('fin_transaksi_pos')->countAllResults();
        $targetCountKasbon    = $this->targetDb->table('fin_kasbon')->countAllResults();
        $targetCountKasbonByr = $this->targetDb->table('fin_kasbon_bayar')->countAllResults();

        $targetSumTagihan  = (float) ($this->targetDb->table('fin_tagihan_siswa')->selectSum('jumlah')->get()->getRowArray()['jumlah'] ?? 0);
        $targetSumBayar    = (float) ($this->targetDb->table('fin_pembayaran')->selectSum('jumlah_bayar')->get()->getRowArray()['jumlah_bayar'] ?? 0);
        $targetSumTxMasuk  = (float) ($this->targetDb->table('fin_transaksi_pos')->where('tipe', 'masuk')->selectSum('jumlah')->get()->getRowArray()['jumlah'] ?? 0);
        $targetSumTxKeluar = (float) ($this->targetDb->table('fin_transaksi_pos')->where('tipe', 'keluar')->selectSum('jumlah')->get()->getRowArray()['jumlah'] ?? 0);
        $targetSumKasbon   = (float) ($this->targetDb->table('fin_kasbon')->selectSum('jumlah')->get()->getRowArray()['jumlah'] ?? 0);

        $hasExcessDuplicates = (
            $targetCountTagihan > $countTagihan
            || $targetCountBayar > $countBayar
            || $targetCountTxPos > $countTxPos
            || $targetCountKasbon > $countKasbon
            || $targetCountKasbonByr > $countKasbonByr
        );

        // Cek pemetaan siswa berdasarkan NIS
        $sourceStudents = $sourceDb->table('siswa')->select('id, nis, nama')->get()->getResultArray();
        $existingNisRows = $this->targetDb->table('students')->select('nis')->get()->getResultArray();
        $existingNisSet = [];
        foreach ($existingNisRows as $er) {
            $nisKey = trim((string) ($er['nis'] ?? ''));
            if ($nisKey !== '') {
                $existingNisSet[$nisKey] = true;
            }
        }

        $matchedStudents = 0;
        $unmatchedStudents = 0;
        foreach ($sourceStudents as $s) {
            $nis = trim((string) ($s['nis'] ?? ''));
            if ($nis !== '' && isset($existingNisSet[$nis])) {
                $matchedStudents++;
            } else {
                $unmatchedStudents++;
            }
        }

        // Cek pemetaan tahun ajaran berdasarkan nama
        $sourceTAs = $sourceDb->table('tahun_ajaran')->select('id, nama')->get()->getResultArray();
        $matchedTAs = 0;
        $unmatchedTAs = 0;
        foreach ($sourceTAs as $ta) {
            $exist = $this->targetDb->table('academic_years')->where('year', trim((string) $ta['nama']))->countAllResults();
            if ($exist > 0) {
                $matchedTAs++;
            } else {
                $unmatchedTAs++;
            }
        }

        $hasSourceIdColumn = $this->targetDb->fieldExists('source_id', 'fin_pembayaran');
        $needsCleanReimport = false;
        if ($hasSourceIdColumn && $targetCountTagihan > 0 && $countTagihan > 0) {
            $linkedBulanan = $this->targetDb->table('fin_tagihan_siswa')
                ->where('tipe', 'bulanan')
                ->where('source_id IS NOT NULL', null, false)
                ->countAllResults();
            $totalBulananTarget = $this->targetDb->table('fin_tagihan_siswa')
                ->where('tipe', 'bulanan')
                ->countAllResults();
            if ($totalBulananTarget > 0 && $linkedBulanan === 0) {
                $needsCleanReimport = true;
            }
        }

        return [
            'success'               => true,
            'source_db'             => $dbName,
            'has_source_id_column'  => $hasSourceIdColumn,
            'has_excess_duplicates' => $hasExcessDuplicates,
            'needs_clean_reimport'  => $needsCleanReimport,
            'count_pos'             => $countPos,
            'count_jenis'           => $countJenis,
            'count_tagihan'         => $countTagihan,
            'count_bayar'           => $countBayar,
            'count_tx_pos'          => $countTxPos,
            'count_kasbon'          => $countKasbon,
            'count_kasbon_bayar'    => $countKasbonByr,
            'count_kelas_siswa'     => $countKelasSiswa,
            'sum_tagihan'           => $sumTagihan,
            'sum_bayar'             => $sumBayar,
            'sum_tx_masuk'          => $sumTxMasuk,
            'sum_tx_keluar'         => $sumTxKeluar,
            'sum_tx_saldo'          => $sumTxMasuk - $sumTxKeluar,
            'sum_kasbon'            => $sumKasbon,
            'target_count_pos'      => $targetCountPos,
            'target_count_jenis'    => $targetCountJenis,
            'target_count_tagihan'  => $targetCountTagihan,
            'target_count_bayar'    => $targetCountBayar,
            'target_count_tx_pos'   => $targetCountTxPos,
            'target_count_kasbon'   => $targetCountKasbon,
            'target_count_kasbon_bayar' => $targetCountKasbonByr,
            'target_sum_tagihan'    => $targetSumTagihan,
            'target_sum_bayar'      => $targetSumBayar,
            'target_sum_tx_masuk'   => $targetSumTxMasuk,
            'target_sum_tx_keluar'  => $targetSumTxKeluar,
            'target_sum_tx_saldo'   => $targetSumTxMasuk - $targetSumTxKeluar,
            'target_sum_kasbon'     => $targetSumKasbon,
            'total_students'        => count($sourceStudents),
            'matched_students'      => $matchedStudents,
            'unmatched_students'    => $unmatchedStudents,
            'total_tas'             => count($sourceTAs),
            'matched_tas'           => $matchedTAs,
            'unmatched_tas'         => $unmatchedTAs,
        ];
    }

    /**
     * Eksekusi migrasi menyeluruh secara transaksional & 100% idempoten berbasis `source_id`
     */
    public function executeMigration(string $dbName = 'bayaran', bool $truncateFirst = false, array $config = []): array
    {
        $this->ensureSourceIdColumns();

        $sourceDb = $this->getSourceConnection(
            $dbName,
            $config['host'] ?? '',
            $config['user'] ?? '',
            $config['pass'] ?? '',
            (int) ($config['port'] ?? 0)
        );
        if (!$sourceDb) {
            return ['success' => false, 'message' => "Koneksi database '{$dbName}' gagal. Pastikan database dan kredensial valid."];
        }

        // Ambil peta tahun ajaran: old_ta_id => new_ta_id
        $taMap = [];
        $sourceTAs = $sourceDb->table('tahun_ajaran')->get()->getResultArray();
        foreach ($sourceTAs as $ta) {
            $taName = trim((string) $ta['nama']);
            $targetTA = $this->targetDb->table('academic_years')->where('year', $taName)->get()->getRowArray();
            if ($targetTA) {
                $taMap[$ta['id']] = (int) $targetTA['id'];
            } else {
                $parts = explode('/', $taName);
                $y1 = (count($parts) === 2) ? (int) trim($parts[0]) : (int) date('Y');
                $y2 = (count($parts) === 2) ? (int) trim($parts[1]) : ($y1 + 1);

                $this->targetDb->table('academic_years')->insert([
                    'year'       => $taName,
                    'is_active'  => $ta['aktif'] ?? 0,
                    'start_date' => sprintf('%04d-07-01', $y1),
                    'end_date'   => sprintf('%04d-06-30', $y2),
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
                $taMap[$ta['id']] = (int) $this->targetDb->insertID();
            }
        }

        // Ambil peta siswa: old_siswa_id => new_student_id (berdasarkan NIS)
        $studentRows = $this->targetDb->table('students')->select('id, nis')->get()->getResultArray();
        $nisToStudentId = [];
        foreach ($studentRows as $sr) {
            $nisKey = trim((string) ($sr['nis'] ?? ''));
            if ($nisKey !== '' && !isset($nisToStudentId[$nisKey])) {
                $nisToStudentId[$nisKey] = (int) $sr['id'];
            }
        }

        $studentMap = [];
        $sourceStudents = $sourceDb->table('siswa')->select('id, nis')->get()->getResultArray();
        foreach ($sourceStudents as $s) {
            $nis = trim((string) ($s['nis'] ?? ''));
            if ($nis !== '' && isset($nisToStudentId[$nis])) {
                $studentMap[$s['id']] = $nisToStudentId[$nis];
            }
        }

        $hasSourceIdCol = $this->targetDb->fieldExists('source_id', 'fin_pembayaran');

        // Pengaman: cegah sinkronisasi parsial pada database yang masih berisi data migrasi versi lama
        // (belum memiliki source_id dan bulan belum terkonversi kalender Juli-Juni)
        if (!$truncateFirst && $hasSourceIdCol) {
            $totalBulananTarget = $this->targetDb->table('fin_tagihan_siswa')->where('tipe', 'bulanan')->countAllResults();
            $linkedBulananTarget = $this->targetDb->table('fin_tagihan_siswa')->where('tipe', 'bulanan')->where('source_id IS NOT NULL', null, false)->countAllResults();
            if ($totalBulananTarget > 0 && $linkedBulananTarget === 0) {
                return [
                    'success' => false,
                    'message' => 'Ditemukan data tagihan bulanan hasil migrasi terdahulu yang belum memiliki penanda ID Sumber (source_id) dan bulan kalendernya masih bergeser. Mohon centang opsi "Kosongkan Data Keuangan ESPATA Terlebih Dahulu (Fresh Import)" satu kali untuk membersihkan & meluruskan seluruh susunan bulan (Juli–Juni).',
                ];
            }
        }

        $this->targetDb->transBegin();

        try {
            if ($truncateFirst) {
                $this->targetDb->query('SET FOREIGN_KEY_CHECKS=0');
                $this->targetDb->table('fin_kasbon_bayar')->truncate();
                $this->targetDb->table('fin_kasbon')->truncate();
                $this->targetDb->table('fin_transaksi_pos')->truncate();
                $this->targetDb->table('fin_pembayaran')->truncate();
                $this->targetDb->table('fin_tagihan_siswa')->truncate();
                $this->targetDb->table('fin_jenis_bayar')->truncate();
                $this->targetDb->table('fin_pos_bayar')->truncate();
                $this->targetDb->query('SET FOREIGN_KEY_CHECKS=1');
            }

            // =========================================================================
            // 1. Migrasi Pos Bayar (Berbasis source_id + fallback nama_pos)
            // =========================================================================
            $posMap = [];
            $oldPosList = $sourceDb->table('pos_bayar')->get()->getResultArray();
            $existingPosRows = $this->targetDb->table('fin_pos_bayar')->get()->getResultArray();

            $posBySource = [];
            $posByName   = [];
            foreach ($existingPosRows as $ep) {
                if (!empty($ep['source_id'])) {
                    $posBySource[(int) $ep['source_id']] = $ep;
                }
                $keyName = strtolower(trim((string) $ep['nama_pos']));
                if (!isset($posByName[$keyName])) {
                    $posByName[$keyName] = $ep;
                }
            }

            foreach ($oldPosList as $p) {
                $oldPosId = (int) $p['id'];
                $namaPos  = trim((string) $p['nama_pos']);
                $existPos = $posBySource[$oldPosId] ?? ($posByName[strtolower($namaPos)] ?? null);

                if ($existPos) {
                    $posMap[$oldPosId] = (int) $existPos['id'];
                    $updPos = [];
                    if ($hasSourceIdCol && (int) ($existPos['source_id'] ?? 0) !== $oldPosId) {
                        $updPos['source_id'] = $oldPosId;
                    }
                    if (trim((string) $existPos['nama_pos']) !== $namaPos) {
                        $updPos['nama_pos'] = $namaPos;
                    }
                    if (($existPos['keterangan'] ?? null) !== ($p['keterangan'] ?? null)) {
                        $updPos['keterangan'] = $p['keterangan'] ?? null;
                    }
                    if ((int) ($existPos['aktif'] ?? 1) !== (int) ($p['aktif'] ?? 1)) {
                        $updPos['aktif'] = $p['aktif'] ?? 1;
                    }
                    if (!empty($updPos)) {
                        $updPos['updated_at'] = date('Y-m-d H:i:s');
                        $this->targetDb->table('fin_pos_bayar')->where('id', $existPos['id'])->update($updPos);
                    }
                } else {
                    $insertPos = [
                        'nama_pos'   => $namaPos,
                        'keterangan' => $p['keterangan'] ?? null,
                        'aktif'      => $p['aktif'] ?? 1,
                        'created_at' => date('Y-m-d H:i:s'),
                    ];
                    if ($hasSourceIdCol) {
                        $insertPos['source_id'] = $oldPosId;
                    }
                    $this->targetDb->table('fin_pos_bayar')->insert($insertPos);
                    $posMap[$oldPosId] = (int) $this->targetDb->insertID();
                }
            }

            // =========================================================================
            // 2. Migrasi Jenis Bayar (Berbasis source_id + fallback pos+TA+nama)
            // =========================================================================
            $jenisMap = [];
            $oldJenisList = $sourceDb->table('jenis_bayar')->get()->getResultArray();
            $existingJenisRows = $this->targetDb->table('fin_jenis_bayar')->get()->getResultArray();

            $jenisBySource = [];
            $jenisByKey    = [];
            foreach ($existingJenisRows as $ej) {
                if (!empty($ej['source_id'])) {
                    $jenisBySource[(int) $ej['source_id']] = $ej;
                }
                $k = ((int) $ej['pos_bayar_id']) . '|' . ((int) $ej['academic_year_id']) . '|' . strtolower(trim((string) $ej['nama_jenis_bayar']));
                if (!isset($jenisByKey[$k])) {
                    $jenisByKey[$k] = $ej;
                }
            }

            foreach ($oldJenisList as $j) {
                $oldJenisId = (int) $j['id'];
                $newPosId   = $posMap[$j['pos_bayar_id']] ?? null;
                $newTaId    = $taMap[$j['tahun_ajaran_id']] ?? null;
                if (!$newPosId || !$newTaId) {
                    continue;
                }

                $namaJenis = trim((string) $j['nama_jenis_bayar']);
                $lookupKey = "{$newPosId}|{$newTaId}|" . strtolower($namaJenis);
                $existJenis = $jenisBySource[$oldJenisId] ?? ($jenisByKey[$lookupKey] ?? null);

                if ($existJenis) {
                    $jenisMap[$oldJenisId] = (int) $existJenis['id'];
                    $updJenis = [];
                    if ($hasSourceIdCol && (int) ($existJenis['source_id'] ?? 0) !== $oldJenisId) {
                        $updJenis['source_id'] = $oldJenisId;
                    }
                    if ((int) $existJenis['pos_bayar_id'] !== $newPosId) {
                        $updJenis['pos_bayar_id'] = $newPosId;
                    }
                    if ((int) $existJenis['academic_year_id'] !== $newTaId) {
                        $updJenis['academic_year_id'] = $newTaId;
                    }
                    if (trim((string) $existJenis['nama_jenis_bayar']) !== $namaJenis) {
                        $updJenis['nama_jenis_bayar'] = $namaJenis;
                    }
                    if ((float) $existJenis['tarif_default'] !== (float) ($j['tarif_default'] ?? 0)) {
                        $updJenis['tarif_default'] = $j['tarif_default'] ?? 0;
                    }
                    if (!empty($updJenis)) {
                        $updJenis['updated_at'] = date('Y-m-d H:i:s');
                        $this->targetDb->table('fin_jenis_bayar')->where('id', $existJenis['id'])->update($updJenis);
                    }
                } else {
                    $insertJenis = [
                        'pos_bayar_id'     => $newPosId,
                        'academic_year_id' => $newTaId,
                        'nama_jenis_bayar' => $namaJenis,
                        'tipe'             => $j['tipe'],
                        'tarif_default'    => $j['tarif_default'] ?? 0,
                        'wajib'            => $j['wajib'] ?? 1,
                        'created_at'       => date('Y-m-d H:i:s'),
                    ];
                    if ($hasSourceIdCol) {
                        $insertJenis['source_id'] = $oldJenisId;
                    }
                    $this->targetDb->table('fin_jenis_bayar')->insert($insertJenis);
                    $jenisMap[$oldJenisId] = (int) $this->targetDb->insertID();
                }
            }

            // =========================================================================
            // 3. Migrasi Tagihan Siswa (Idempotent Berbasis source_id & In-Memory Index)
            // =========================================================================
            $tagihanMap = [];
            $insertedTagihan = 0;
            $updatedTagihan  = 0;
            $reusedTagihan   = 0;
            $deletedTagihan  = 0;

            $existingTagihanRows = $this->targetDb->table('fin_tagihan_siswa')->get()->getResultArray();
            $tagihanBySource = [];
            $tagihanByKey    = [];
            foreach ($existingTagihanRows as $et) {
                if (!empty($et['source_id'])) {
                    $tagihanBySource[(int) $et['source_id']] = $et;
                }
                $bKey = !empty($et['bulan']) ? (string) ((int) $et['bulan']) : 'null';
                $k = ((int) $et['student_id']) . '|' . ((int) $et['jenis_bayar_id']) . '|' . ((int) $et['academic_year_id']) . '|' . $bKey;
                if (!isset($tagihanByKey[$k])) {
                    $tagihanByKey[$k] = $et;
                }
            }

            $oldTagihanList = $sourceDb->table('tagihan_siswa')->get()->getResultArray();
            $sourceTagihanIdSet = [];

            foreach ($oldTagihanList as $t) {
                $oldTagihanId = (int) $t['id'];
                $newSiswaId   = $studentMap[$t['siswa_id']] ?? null;
                $newJenisId   = $jenisMap[$t['jenis_bayar_id']] ?? null;
                $newTaId      = $taMap[$t['tahun_ajaran_id']] ?? null;
                if (!$newSiswaId || !$newJenisId || !$newTaId) {
                    continue;
                }

                $sourceTagihanIdSet[$oldTagihanId] = true;
                $rawBulan = !empty($t['bulan']) ? (int) $t['bulan'] : null;
                // Konversi indeks bulan akademik bayaran (1=Juli..12=Juni) -> bulan kalender ESPATA (7=Juli..6=Juni)
                $bulanVal = ($rawBulan !== null) ? finance_academic_to_calendar_month($rawBulan) : null;
                $bKey     = ($bulanVal !== null) ? (string) $bulanVal : 'null';
                $compKey  = "{$newSiswaId}|{$newJenisId}|{$newTaId}|{$bKey}";

                $existTagihan = $tagihanBySource[$oldTagihanId] ?? null;
                if (!$existTagihan && isset($tagihanByKey[$compKey])) {
                    $candidate = $tagihanByKey[$compKey];
                    if (empty($candidate['source_id']) || (int) $candidate['source_id'] === $oldTagihanId) {
                        $existTagihan = $candidate;
                    }
                }

                if ($existTagihan) {
                    $tagihanMap[$oldTagihanId] = (int) $existTagihan['id'];

                    $updateTagihan = [];
                    if ($hasSourceIdCol && (int) ($existTagihan['source_id'] ?? 0) !== $oldTagihanId) {
                        $updateTagihan['source_id'] = $oldTagihanId;
                    }
                    if ((int) ($existTagihan['bulan'] ?? 0) !== (int) ($bulanVal ?? 0)) {
                        $updateTagihan['bulan'] = $bulanVal;
                    }
                    if ((float) $existTagihan['terbayar'] !== (float) ($t['terbayar'] ?? 0)) {
                        $updateTagihan['terbayar'] = (float) ($t['terbayar'] ?? 0);
                    }
                    if ($existTagihan['status'] !== ($t['status'] ?? 'belum')) {
                        $updateTagihan['status'] = $t['status'] ?? 'belum';
                    }
                    if ((float) $existTagihan['jumlah'] !== (float) $t['jumlah']) {
                        $updateTagihan['jumlah'] = (float) $t['jumlah'];
                    }
                    if (!empty($t['cara_bayar']) && $existTagihan['cara_bayar'] !== $t['cara_bayar']) {
                        $updateTagihan['cara_bayar'] = $t['cara_bayar'];
                    }

                    if (!empty($updateTagihan)) {
                        $updateTagihan['updated_at'] = date('Y-m-d H:i:s');
                        $this->targetDb->table('fin_tagihan_siswa')->where('id', $existTagihan['id'])->update($updateTagihan);
                        $updatedTagihan++;
                    } else {
                        $reusedTagihan++;
                    }
                } else {
                    $insertTagihan = [
                        'student_id'       => $newSiswaId,
                        'jenis_bayar_id'   => $newJenisId,
                        'academic_year_id' => $newTaId,
                        'tipe'             => $t['tipe'] ?? 'bulanan',
                        'bulan'            => $bulanVal,
                        'jumlah'           => $t['jumlah'],
                        'terbayar'         => $t['terbayar'] ?? 0,
                        'status'           => $t['status'] ?? 'belum',
                        'cara_bayar'       => $t['cara_bayar'] ?? 'Tunai',
                        'created_at'       => date('Y-m-d H:i:s'),
                    ];
                    if ($hasSourceIdCol) {
                        $insertTagihan['source_id'] = $oldTagihanId;
                    }
                    $this->targetDb->table('fin_tagihan_siswa')->insert($insertTagihan);
                    $tagihanMap[$oldTagihanId] = (int) $this->targetDb->insertID();
                    $insertedTagihan++;
                }
            }

            // =========================================================================
            // 4. Migrasi Transaksi Pos (Arus Kas - Berbasis source_id & Anti-Duplikasi Sinkron)
            // =========================================================================
            $txPosMap = [];
            $insertedTxPos = 0;
            $updatedTxPos  = 0;
            $reusedTxPos   = 0;
            $deletedTxPos  = 0;

            $existingTxPosRows = $this->targetDb->table('fin_transaksi_pos')->get()->getResultArray();
            $txPosBySource = [];
            $txPosUnlinked = [];
            foreach ($existingTxPosRows as $etp) {
                if (!empty($etp['source_id'])) {
                    $txPosBySource[(int) $etp['source_id']] = $etp;
                } else {
                    $txPosUnlinked[] = $etp;
                }
            }

            $usedUnlinkedTxIds = [];
            $sourceTxPosIdSet  = [];
            $oldTxPosList = $sourceDb->table('transaksi_pos')->get()->getResultArray();

            foreach ($oldTxPosList as $tp) {
                $oldTxId  = (int) $tp['id'];
                $newPosId = $posMap[$tp['pos_bayar_id']] ?? null;
                if (!$newPosId) {
                    continue;
                }

                $sourceTxPosIdSet[$oldTxId] = true;
                $tpKet = trim((string) ($tp['keterangan'] ?? ''));
                $isSyncTrx = !empty($tp['sinkron_id']) || (stripos($tpKet, 'Sinkronisasi otomatis') === 0);

                $existTxPos = $txPosBySource[$oldTxId] ?? null;
                if (!$existTxPos) {
                    foreach ($txPosUnlinked as $cand) {
                        if (isset($usedUnlinkedTxIds[$cand['id']])) {
                            continue;
                        }
                        $candKet = trim((string) ($cand['keterangan'] ?? ''));
                        if (
                            (int) $cand['pos_bayar_id'] === $newPosId
                            && $cand['tanggal'] === $tp['tanggal']
                            && $cand['tipe'] === $tp['tipe']
                            && abs((float) $cand['jumlah'] - (float) $tp['jumlah']) < 0.01
                            && ($candKet === $tpKet || ($isSyncTrx && stripos($candKet, 'Sinkronisasi otomatis') === 0))
                        ) {
                            $existTxPos = $cand;
                            $usedUnlinkedTxIds[$cand['id']] = true;
                            break;
                        }
                    }
                }

                if ($existTxPos) {
                    $txId = (int) $existTxPos['id'];
                    $txPosMap[$oldTxId] = $txId;

                    $updTx = [];
                    if ($hasSourceIdCol && (int) ($existTxPos['source_id'] ?? 0) !== $oldTxId) {
                        $updTx['source_id'] = $oldTxId;
                    }
                    if ((int) $existTxPos['pos_bayar_id'] !== $newPosId) {
                        $updTx['pos_bayar_id'] = $newPosId;
                    }
                    if ($existTxPos['tanggal'] !== $tp['tanggal']) {
                        $updTx['tanggal'] = $tp['tanggal'];
                    }
                    if ($existTxPos['tipe'] !== $tp['tipe']) {
                        $updTx['tipe'] = $tp['tipe'];
                    }
                    if (abs((float) $existTxPos['jumlah'] - (float) $tp['jumlah']) >= 0.01) {
                        $updTx['jumlah'] = $tp['jumlah'];
                    }
                    if (trim((string) ($existTxPos['keterangan'] ?? '')) !== $tpKet) {
                        $updTx['keterangan'] = $tp['keterangan'] ?? null;
                    }
                    if ($isSyncTrx && (int) ($existTxPos['sinkron_id'] ?? 0) !== $txId) {
                        $updTx['sinkron_id'] = $txId;
                    }

                    if (!empty($updTx)) {
                        $updTx['updated_at'] = date('Y-m-d H:i:s');
                        $this->targetDb->table('fin_transaksi_pos')->where('id', $txId)->update($updTx);
                        $updatedTxPos++;
                    } else {
                        $reusedTxPos++;
                    }
                } else {
                    $insertTx = [
                        'pos_bayar_id' => $newPosId,
                        'tanggal'      => $tp['tanggal'],
                        'tipe'         => $tp['tipe'],
                        'jumlah'       => $tp['jumlah'],
                        'keterangan'   => $tp['keterangan'] ?? null,
                        'sinkron_id'   => null,
                        'created_by'   => session('user.id') ?? 1,
                        'created_at'   => $tp['created_at'] ?? date('Y-m-d H:i:s'),
                    ];
                    if ($hasSourceIdCol) {
                        $insertTx['source_id'] = $oldTxId;
                    }
                    $this->targetDb->table('fin_transaksi_pos')->insert($insertTx);
                    $newTrxId = (int) $this->targetDb->insertID();

                    if ($isSyncTrx) {
                        $this->targetDb->table('fin_transaksi_pos')->where('id', $newTrxId)->update(['sinkron_id' => $newTrxId]);
                    }
                    $txPosMap[$oldTxId] = $newTrxId;
                    $insertedTxPos++;
                }
            }

            // Mirror sync: hapus transaksi pos asal bayaran yang sudah dihapus di database sumber
            if (!$truncateFirst && $hasSourceIdCol) {
                foreach ($txPosBySource as $srcId => $rowTx) {
                    if (!isset($sourceTxPosIdSet[$srcId])) {
                        $this->targetDb->table('fin_transaksi_pos')->where('id', $rowTx['id'])->delete();
                        $deletedTxPos++;
                    }
                }
            }

            // =========================================================================
            // 5. Migrasi Pembayaran (Berbasis source_id + Support Angsuran Kembar)
            // =========================================================================
            $insertedBayar = 0;
            $updatedBayar  = 0;
            $reusedBayar   = 0;
            $deletedBayar  = 0;

            $existingPayRows = $this->targetDb->table('fin_pembayaran')->get()->getResultArray();
            $payBySource = [];
            $payUnlinkedByTagihan = [];
            foreach ($existingPayRows as $ep) {
                if (!empty($ep['source_id'])) {
                    $payBySource[(int) $ep['source_id']] = $ep;
                } else {
                    $payUnlinkedByTagihan[(int) $ep['tagihan_id']][] = $ep;
                }
            }

            $usedUnlinkedPayIds = [];
            $sourceBayarIdSet   = [];
            $oldBayarList = $sourceDb->table('pembayaran')->get()->getResultArray();

            foreach ($oldBayarList as $b) {
                $oldBayarId   = (int) $b['id'];
                $newTagihanId = $tagihanMap[$b['tagihan_id']] ?? null;
                if (!$newTagihanId) {
                    continue;
                }

                $sourceBayarIdSet[$oldBayarId] = true;
                $mappedSinkronId = !empty($b['sinkron_id']) ? ($txPosMap[(int) $b['sinkron_id']] ?? null) : null;
                $angsuranKe = (isset($b['angsuran_ke']) && $b['angsuran_ke'] !== '' && $b['angsuran_ke'] !== null) ? (int) $b['angsuran_ke'] : null;
                $caraBayar  = $b['cara_bayar'] ?? ($b['metode'] ?? 'Tunai');

                $existBayar = $payBySource[$oldBayarId] ?? null;
                if (!$existBayar && isset($payUnlinkedByTagihan[$newTagihanId])) {
                    foreach ($payUnlinkedByTagihan[$newTagihanId] as $cand) {
                        if (isset($usedUnlinkedPayIds[$cand['id']])) {
                            continue;
                        }
                        $sameAngsuran = ($angsuranKe === null || $cand['angsuran_ke'] === null || (int) $cand['angsuran_ke'] === $angsuranKe);
                        if (
                            $cand['tanggal'] === $b['tanggal']
                            && abs((float) $cand['jumlah_bayar'] - (float) $b['jumlah_bayar']) < 0.01
                            && $sameAngsuran
                        ) {
                            $existBayar = $cand;
                            $usedUnlinkedPayIds[$cand['id']] = true;
                            break;
                        }
                    }
                }

                if ($existBayar) {
                    $updBayar = [];
                    if ($hasSourceIdCol && (int) ($existBayar['source_id'] ?? 0) !== $oldBayarId) {
                        $updBayar['source_id'] = $oldBayarId;
                    }
                    if ((int) $existBayar['tagihan_id'] !== $newTagihanId) {
                        $updBayar['tagihan_id'] = $newTagihanId;
                    }
                    if ($existBayar['tanggal'] !== $b['tanggal']) {
                        $updBayar['tanggal'] = $b['tanggal'];
                    }
                    if (abs((float) $existBayar['jumlah_bayar'] - (float) $b['jumlah_bayar']) >= 0.01) {
                        $updBayar['jumlah_bayar'] = $b['jumlah_bayar'];
                    }
                    if ($angsuranKe !== null && (int) ($existBayar['angsuran_ke'] ?? 0) !== $angsuranKe) {
                        $updBayar['angsuran_ke'] = $angsuranKe;
                    }
                    if (($existBayar['keterangan'] ?? null) !== ($b['keterangan'] ?? null)) {
                        $updBayar['keterangan'] = $b['keterangan'] ?? null;
                    }
                    if ($mappedSinkronId !== null && (int) ($existBayar['sinkron_id'] ?? 0) !== $mappedSinkronId) {
                        $updBayar['sinkron_id'] = $mappedSinkronId;
                        $updBayar['sinkronisasi_pos'] = $b['sinkronisasi_pos'] ?? date('Y-m-d H:i:s');
                    }

                    if (!empty($updBayar)) {
                        $updBayar['updated_at'] = date('Y-m-d H:i:s');
                        $this->targetDb->table('fin_pembayaran')->where('id', $existBayar['id'])->update($updBayar);
                        $updatedBayar++;
                    } else {
                        $reusedBayar++;
                    }
                } else {
                    $insertBayar = [
                        'tagihan_id'       => $newTagihanId,
                        'tanggal'          => $b['tanggal'],
                        'jumlah_bayar'     => $b['jumlah_bayar'],
                        'angsuran_ke'      => $angsuranKe,
                        'cara_bayar'       => $caraBayar,
                        'keterangan'       => $b['keterangan'] ?? null,
                        'sinkron_id'       => $mappedSinkronId,
                        'sinkronisasi_pos' => $b['sinkronisasi_pos'] ?? ($mappedSinkronId ? date('Y-m-d H:i:s') : null),
                        'created_by'       => session('user.id') ?? 1,
                        'created_at'       => $b['created_at'] ?? date('Y-m-d H:i:s'),
                    ];
                    if ($hasSourceIdCol) {
                        $insertBayar['source_id'] = $oldBayarId;
                    }
                    $this->targetDb->table('fin_pembayaran')->insert($insertBayar);
                    $insertedBayar++;
                }
            }

            // Mirror sync pembayaran & tagihan yang dihapus di bayaran
            if (!$truncateFirst && $hasSourceIdCol) {
                foreach ($payBySource as $srcId => $rowPay) {
                    if (!isset($sourceBayarIdSet[$srcId])) {
                        $this->targetDb->table('fin_pembayaran')->where('id', $rowPay['id'])->delete();
                        $deletedBayar++;
                    }
                }

                // Hapus tagihan asal bayaran yang telah dihapus di sumber (jika tidak punya pembayaran lokal ESPATA)
                foreach ($tagihanBySource as $srcId => $rowTag) {
                    if (!isset($sourceTagihanIdSet[$srcId])) {
                        $localPayCnt = $this->targetDb->table('fin_pembayaran')
                            ->where('tagihan_id', $rowTag['id'])
                            ->countAllResults();
                        if ($localPayCnt === 0) {
                            $this->targetDb->table('fin_tagihan_siswa')->where('id', $rowTag['id'])->delete();
                            $deletedTagihan++;
                        }
                    }
                }

                // Bersihkan transaksi sinkronisasi buatan ESPATA (source_id IS NULL & sinkron_id IS NOT NULL)
                // yang tidak lagi dirujuk oleh fin_pembayaran manapun agar tidak menyebabkan saldo dobel
                $orphanSyncs = $this->targetDb->table('fin_transaksi_pos')
                    ->where('source_id IS NULL', null, false)
                    ->where('sinkron_id IS NOT NULL', null, false)
                    ->where('tipe', 'masuk')
                    ->like('keterangan', 'Sinkronisasi otomatis', 'after')
                    ->get()->getResultArray();
                foreach ($orphanSyncs as $os) {
                    $refCount = $this->targetDb->table('fin_pembayaran')
                        ->where('sinkron_id', $os['id'])
                        ->countAllResults();
                    if ($refCount === 0) {
                        $this->targetDb->table('fin_transaksi_pos')->where('id', $os['id'])->delete();
                        $deletedTxPos++;
                    }
                }
            }

            // =========================================================================
            // 6. Migrasi Kasbon & Angsuran (Berbasis source_id + Anti-Duplikasi)
            // =========================================================================
            $insertedKasbon = 0;
            $updatedKasbon  = 0;
            $reusedKasbon   = 0;
            $kasbonMap = [];

            $existingKasbonRows = $this->targetDb->table('fin_kasbon')->get()->getResultArray();
            $kasbonBySource = [];
            $kasbonUnlinked = [];
            foreach ($existingKasbonRows as $ek) {
                if (!empty($ek['source_id'])) {
                    $kasbonBySource[(int) $ek['source_id']] = $ek;
                } else {
                    $kasbonUnlinked[] = $ek;
                }
            }

            $usedUnlinkedKasbonIds = [];
            $sourceKasbonIdSet     = [];
            $oldKasbonList = $sourceDb->table('kasbon')->get()->getResultArray();

            foreach ($oldKasbonList as $k) {
                $oldKasbonId = (int) $k['id'];
                $sourceKasbonIdSet[$oldKasbonId] = true;
                $namaKasbon = trim((string) $k['nama']);

                $existKasbon = $kasbonBySource[$oldKasbonId] ?? null;
                if (!$existKasbon) {
                    foreach ($kasbonUnlinked as $cand) {
                        if (isset($usedUnlinkedKasbonIds[$cand['id']])) {
                            continue;
                        }
                        if (
                            $cand['tanggal'] === $k['tanggal']
                            && trim((string) $cand['nama']) === $namaKasbon
                            && abs((float) $cand['jumlah'] - (float) $k['jumlah']) < 0.01
                        ) {
                            $existKasbon = $cand;
                            $usedUnlinkedKasbonIds[$cand['id']] = true;
                            break;
                        }
                    }
                }

                if ($existKasbon) {
                    $kasbonMap[$oldKasbonId] = (int) $existKasbon['id'];

                    $updateKasbon = [];
                    if ($hasSourceIdCol && (int) ($existKasbon['source_id'] ?? 0) !== $oldKasbonId) {
                        $updateKasbon['source_id'] = $oldKasbonId;
                    }
                    if ($existKasbon['tanggal'] !== $k['tanggal']) {
                        $updateKasbon['tanggal'] = $k['tanggal'];
                    }
                    if (trim((string) $existKasbon['nama']) !== $namaKasbon) {
                        $updateKasbon['nama'] = $namaKasbon;
                    }
                    if (abs((float) $existKasbon['jumlah'] - (float) $k['jumlah']) >= 0.01) {
                        $updateKasbon['jumlah'] = (float) $k['jumlah'];
                    }
                    if (abs((float) $existKasbon['dibayar'] - (float) ($k['dibayar'] ?? 0)) >= 0.01) {
                        $updateKasbon['dibayar'] = (float) ($k['dibayar'] ?? 0);
                    }
                    if ($existKasbon['status'] !== ($k['status'] ?? 'belum')) {
                        $updateKasbon['status'] = $k['status'] ?? 'belum';
                    }

                    if (!empty($updateKasbon)) {
                        $updateKasbon['updated_at'] = date('Y-m-d H:i:s');
                        $this->targetDb->table('fin_kasbon')->where('id', $existKasbon['id'])->update($updateKasbon);
                        $updatedKasbon++;
                    } else {
                        $reusedKasbon++;
                    }
                } else {
                    $insertKasbon = [
                        'tanggal'    => $k['tanggal'],
                        'nama'       => $namaKasbon,
                        'jumlah'     => $k['jumlah'],
                        'dibayar'    => $k['dibayar'] ?? 0,
                        'status'     => $k['status'] ?? 'belum',
                        'created_at' => $k['created_at'] ?? date('Y-m-d H:i:s'),
                    ];
                    if ($hasSourceIdCol) {
                        $insertKasbon['source_id'] = $oldKasbonId;
                    }
                    $this->targetDb->table('fin_kasbon')->insert($insertKasbon);
                    $kasbonMap[$oldKasbonId] = (int) $this->targetDb->insertID();
                    $insertedKasbon++;
                }
            }

            $insertedAngsuran = 0;
            $updatedAngsuran  = 0;
            $reusedAngsuran   = 0;

            $existingAngsuranRows = $this->targetDb->table('fin_kasbon_bayar')->get()->getResultArray();
            $angsuranBySource = [];
            $angsuranUnlinked = [];
            foreach ($existingAngsuranRows as $ea) {
                if (!empty($ea['source_id'])) {
                    $angsuranBySource[(int) $ea['source_id']] = $ea;
                } else {
                    $angsuranUnlinked[(int) $ea['kasbon_id']][] = $ea;
                }
            }

            $usedUnlinkedAngsuranIds = [];
            $sourceAngsuranIdSet     = [];
            $oldAngsuranList = $sourceDb->table('kasbon_bayar')->get()->getResultArray();

            foreach ($oldAngsuranList as $kb) {
                $oldKbId     = (int) $kb['id'];
                $newKasbonId = $kasbonMap[$kb['kasbon_id']] ?? null;
                if (!$newKasbonId) {
                    continue;
                }

                $sourceAngsuranIdSet[$oldKbId] = true;
                $existAngsuran = $angsuranBySource[$oldKbId] ?? null;

                if (!$existAngsuran && isset($angsuranUnlinked[$newKasbonId])) {
                    foreach ($angsuranUnlinked[$newKasbonId] as $cand) {
                        if (isset($usedUnlinkedAngsuranIds[$cand['id']])) {
                            continue;
                        }
                        if (
                            $cand['tanggal'] === $kb['tanggal']
                            && abs((float) $cand['jumlah'] - (float) $kb['jumlah']) < 0.01
                        ) {
                            $existAngsuran = $cand;
                            $usedUnlinkedAngsuranIds[$cand['id']] = true;
                            break;
                        }
                    }
                }

                if ($existAngsuran) {
                    $updKb = [];
                    if ($hasSourceIdCol && (int) ($existAngsuran['source_id'] ?? 0) !== $oldKbId) {
                        $updKb['source_id'] = $oldKbId;
                    }
                    if ($existAngsuran['tanggal'] !== $kb['tanggal']) {
                        $updKb['tanggal'] = $kb['tanggal'];
                    }
                    if (abs((float) $existAngsuran['jumlah'] - (float) $kb['jumlah']) >= 0.01) {
                        $updKb['jumlah'] = (float) $kb['jumlah'];
                    }
                    if (($existAngsuran['keterangan'] ?? null) !== ($kb['keterangan'] ?? null)) {
                        $updKb['keterangan'] = $kb['keterangan'] ?? null;
                    }

                    if (!empty($updKb)) {
                        $updKb['updated_at'] = date('Y-m-d H:i:s');
                        $this->targetDb->table('fin_kasbon_bayar')->where('id', $existAngsuran['id'])->update($updKb);
                        $updatedAngsuran++;
                    } else {
                        $reusedAngsuran++;
                    }
                } else {
                    $insertKb = [
                        'kasbon_id'  => $newKasbonId,
                        'tanggal'    => $kb['tanggal'],
                        'jumlah'     => $kb['jumlah'],
                        'keterangan' => $kb['keterangan'] ?? null,
                        'created_at' => $kb['created_at'] ?? date('Y-m-d H:i:s'),
                    ];
                    if ($hasSourceIdCol) {
                        $insertKb['source_id'] = $oldKbId;
                    }
                    $this->targetDb->table('fin_kasbon_bayar')->insert($insertKb);
                    $insertedAngsuran++;
                }
            }

            if (!$truncateFirst && $hasSourceIdCol) {
                foreach ($angsuranBySource as $srcId => $rowAng) {
                    if (!isset($sourceAngsuranIdSet[$srcId])) {
                        $this->targetDb->table('fin_kasbon_bayar')->where('id', $rowAng['id'])->delete();
                    }
                }
                foreach ($kasbonBySource as $srcId => $rowKas) {
                    if (!isset($sourceKasbonIdSet[$srcId])) {
                        $this->targetDb->table('fin_kasbon_bayar')->where('kasbon_id', $rowKas['id'])->delete();
                        $this->targetDb->table('fin_kasbon')->where('id', $rowKas['id'])->delete();
                    }
                }
            }

            // =========================================================================
            // 7. Migrasi Riwayat Kelas Siswa Lampau (Penempatan Kelas Historis)
            // =========================================================================
            $migratedStudentRecords = 0;
            if ($sourceDb->tableExists('kelas_siswa') && $sourceDb->tableExists('kelas')) {
                $classMap = [];
                $existingClasses = $this->targetDb->table('classes')->get()->getResultArray();
                $classByName = [];
                foreach ($existingClasses as $ec) {
                    $classByName[strtolower(trim((string) $ec['name']))] = (int) $ec['id'];
                }

                $oldKelasList = $sourceDb->table('kelas')->get()->getResultArray();
                foreach ($oldKelasList as $ok) {
                    $namaKelas = trim((string) $ok['nama_kelas']);
                    $kLower    = strtolower($namaKelas);
                    $kPrefixed = strtolower('Kelas ' . $namaKelas);

                    if (isset($classByName[$kLower])) {
                        $classMap[$ok['id']] = $classByName[$kLower];
                    } elseif (isset($classByName[$kPrefixed])) {
                        $classMap[$ok['id']] = $classByName[$kPrefixed];
                    } else {
                        preg_match('/\d+/', $namaKelas, $levelMatches);
                        $level = !empty($levelMatches[0]) ? (int) $levelMatches[0] : 1;
                        $this->targetDb->table('classes')->insert([
                            'name'       => $namaKelas,
                            'level'      => $level,
                            'is_active'  => 1,
                            'created_at' => date('Y-m-d H:i:s'),
                        ]);
                        $newClsId = (int) $this->targetDb->insertID();
                        $classMap[$ok['id']] = $newClsId;
                        $classByName[$kLower] = $newClsId;
                    }
                }

                $existingSRs = $this->targetDb->table('student_records')->select('student_id, academic_year_id')->get()->getResultArray();
                $srSet = [];
                foreach ($existingSRs as $esr) {
                    $srSet[((int) $esr['student_id']) . '|' . ((int) $esr['academic_year_id'])] = true;
                }

                $oldKelasSiswa = $sourceDb->table('kelas_siswa')->get()->getResultArray();
                foreach ($oldKelasSiswa as $ks) {
                    $newSiswaId = $studentMap[$ks['siswa_id']] ?? null;
                    $newClassId = $classMap[$ks['kelas_id']] ?? null;
                    $newTaId    = $taMap[$ks['tahun_ajaran_id']] ?? null;

                    if (!$newSiswaId || !$newClassId || !$newTaId) {
                        continue;
                    }

                    $srKey = "{$newSiswaId}|{$newTaId}";
                    if (!isset($srSet[$srKey])) {
                        $this->targetDb->table('student_records')->insert([
                            'student_id'       => $newSiswaId,
                            'academic_year_id' => $newTaId,
                            'class_id'         => $newClassId,
                            'status'           => 'aktif',
                            'note'             => 'Riwayat kelas lampau hasil migrasi aplikasi bayaran',
                            'created_at'       => date('Y-m-d H:i:s'),
                        ]);
                        $srSet[$srKey] = true;
                        $migratedStudentRecords++;
                    }
                }
            }

            $this->targetDb->transCommit();

            return [
                'success'                  => true,
                'truncate'                 => $truncateFirst,
                'migrated_pos'             => count($posMap),
                'migrated_jenis'           => count($jenisMap),
                'inserted_tagihan'         => $insertedTagihan,
                'updated_tagihan'          => $updatedTagihan,
                'reused_tagihan'           => $reusedTagihan,
                'deleted_tagihan'          => $deletedTagihan,
                'migrated_tagihan'         => ($insertedTagihan + $updatedTagihan),
                'inserted_bayar'           => $insertedBayar,
                'updated_bayar'            => $updatedBayar,
                'reused_bayar'             => $reusedBayar,
                'deleted_bayar'            => $deletedBayar,
                'migrated_bayar'           => ($insertedBayar + $updatedBayar),
                'inserted_tx_pos'          => $insertedTxPos,
                'updated_tx_pos'           => $updatedTxPos,
                'reused_tx_pos'            => $reusedTxPos,
                'deleted_tx_pos'           => $deletedTxPos,
                'migrated_tx_pos'          => ($insertedTxPos + $updatedTxPos),
                'inserted_kasbon'          => $insertedKasbon,
                'updated_kasbon'           => $updatedKasbon,
                'reused_kasbon'            => $reusedKasbon,
                'migrated_kasbon'          => ($insertedKasbon + $updatedKasbon),
                'inserted_angsuran'        => $insertedAngsuran,
                'updated_angsuran'         => $updatedAngsuran,
                'reused_angsuran'          => $reusedAngsuran,
                'migrated_angsuran'        => ($insertedAngsuran + $updatedAngsuran),
                'migrated_student_records' => $migratedStudentRecords,
            ];
        } catch (\Throwable $e) {
            $this->targetDb->transRollback();
            return [
                'success' => false,
                'message' => 'Migrasi dibatalkan karena terjadi kesalahan: ' . $e->getMessage(),
            ];
        }
    }
}
