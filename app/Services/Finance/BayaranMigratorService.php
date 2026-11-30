<?php

namespace App\Services\Finance;

use Config\Database;

class BayaranMigratorService
{
    protected $targetDb;

    public function __construct()
    {
        $this->targetDb = Database::connect();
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
        $targetPass = ($pass !== '') ? (string)$pass : ($defaultDb['password'] ?? '');
        $targetPort = ($port > 0) ? (int)$port : (int)($defaultDb['port'] ?? 3306);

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
            // Test connection
            $sourceDb->initialize();
            return $sourceDb;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Preview migrasi: hitung jumlah record dan pemetaan
     */
    public function getPreview(string $dbName = 'bayaran', array $config = []): array
    {
        $sourceDb = $this->getSourceConnection(
            $dbName,
            $config['host'] ?? '',
            $config['user'] ?? '',
            $config['pass'] ?? '',
            (int)($config['port'] ?? 0)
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

        $countPos       = $sourceDb->table('pos_bayar')->countAllResults();
        $countJenis     = $sourceDb->table('jenis_bayar')->countAllResults();
        $countTagihan   = $sourceDb->table('tagihan_siswa')->countAllResults();
        $countBayar     = $sourceDb->table('pembayaran')->countAllResults();
        $countTxPos     = $sourceDb->table('transaksi_pos')->countAllResults();
        $countKasbon    = $sourceDb->table('kasbon')->countAllResults();
        $countKasbonByr = $sourceDb->table('kasbon_bayar')->countAllResults();
        $countKelasSiswa = $sourceDb->tableExists('kelas_siswa') ? $sourceDb->table('kelas_siswa')->countAllResults() : 0;

        // Cek pemetaan siswa berdasarkan NIS
        $sourceStudents = $sourceDb->table('siswa')->select('id, nis, nama')->get()->getResultArray();
        $matchedStudents = 0;
        $unmatchedStudents = 0;
        foreach ($sourceStudents as $s) {
            $exist = $this->targetDb->table('students')->where('nis', $s['nis'])->countAllResults();
            if ($exist > 0) {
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
            $exist = $this->targetDb->table('academic_years')->where('year', $ta['nama'])->countAllResults();
            if ($exist > 0) {
                $matchedTAs++;
            } else {
                $unmatchedTAs++;
            }
        }

        return [
            'success'            => true,
            'source_db'          => $dbName,
            'count_pos'          => $countPos,
            'count_jenis'        => $countJenis,
            'count_tagihan'      => $countTagihan,
            'count_bayar'        => $countBayar,
            'count_tx_pos'       => $countTxPos,
            'count_kasbon'       => $countKasbon,
            'count_kasbon_bayar' => $countKasbonByr,
            'count_kelas_siswa'  => $countKelasSiswa,
            'total_students'     => count($sourceStudents),
            'matched_students'   => $matchedStudents,
            'unmatched_students' => $unmatchedStudents,
            'total_tas'          => count($sourceTAs),
            'matched_tas'        => $matchedTAs,
            'unmatched_tas'      => $unmatchedTAs,
        ];
    }

    /**
     * Eksekusi migrasi menyeluruh secara transaksional
     */
    public function executeMigration(string $dbName = 'bayaran', bool $truncateFirst = false, array $config = []): array
    {
        $sourceDb = $this->getSourceConnection(
            $dbName,
            $config['host'] ?? '',
            $config['user'] ?? '',
            $config['pass'] ?? '',
            (int)($config['port'] ?? 0)
        );
        if (!$sourceDb) {
            return ['success' => false, 'message' => "Koneksi database '{$dbName}' gagal. Pastikan database dan kredensial valid."];
        }

        // Ambil peta tahun ajaran: old_ta_id => new_ta_id
        $taMap = [];
        $sourceTAs = $sourceDb->table('tahun_ajaran')->get()->getResultArray();
        foreach ($sourceTAs as $ta) {
            $targetTA = $this->targetDb->table('academic_years')->where('year', $ta['nama'])->get()->getRowArray();
            if ($targetTA) {
                $taMap[$ta['id']] = $targetTA['id'];
            } else {
                // Buat tahun ajaran baru jika belum ada
                $this->targetDb->table('academic_years')->insert([
                    'year'       => $ta['nama'],
                    'is_active'  => $ta['aktif'] ?? 0,
                    'start_date' => date('Y-07-01'),
                    'end_date'   => date('Y-06-30', strtotime('+1 year')),
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
                $taMap[$ta['id']] = $this->targetDb->insertID();
            }
        }

        // Ambil peta siswa: old_siswa_id => new_student_id (berdasarkan NIS)
        $studentMap = [];
        $sourceStudents = $sourceDb->table('siswa')->get()->getResultArray();
        foreach ($sourceStudents as $s) {
            $targetStudent = $this->targetDb->table('students')->where('nis', $s['nis'])->get()->getRowArray();
            if ($targetStudent) {
                $studentMap[$s['id']] = $targetStudent['id'];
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

            // 1. Migrasi Pos Bayar
            $posMap = [];
            $oldPosList = $sourceDb->table('pos_bayar')->get()->getResultArray();
            foreach ($oldPosList as $p) {
                $existPos = $this->targetDb->table('fin_pos_bayar')->where('nama_pos', $p['nama_pos'])->get()->getRowArray();
                if ($existPos) {
                    $posMap[$p['id']] = $existPos['id'];
                } else {
                    $this->targetDb->table('fin_pos_bayar')->insert([
                        'nama_pos'   => $p['nama_pos'],
                        'keterangan' => $p['keterangan'] ?? null,
                        'aktif'      => $p['aktif'] ?? 1,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                    $posMap[$p['id']] = $this->targetDb->insertID();
                }
            }

            // 2. Migrasi Jenis Bayar
            $jenisMap = [];
            $oldJenisList = $sourceDb->table('jenis_bayar')->get()->getResultArray();
            foreach ($oldJenisList as $j) {
                $newPosId = $posMap[$j['pos_bayar_id']] ?? null;
                $newTaId  = $taMap[$j['tahun_ajaran_id']] ?? null;
                if (!$newPosId || !$newTaId) continue;

                $existJenis = $this->targetDb->table('fin_jenis_bayar')
                    ->where('pos_bayar_id', $newPosId)
                    ->where('academic_year_id', $newTaId)
                    ->where('nama_jenis_bayar', $j['nama_jenis_bayar'])
                    ->get()->getRowArray();

                if ($existJenis) {
                    $jenisMap[$j['id']] = $existJenis['id'];
                } else {
                    $this->targetDb->table('fin_jenis_bayar')->insert([
                        'pos_bayar_id'     => $newPosId,
                        'academic_year_id' => $newTaId,
                        'nama_jenis_bayar' => $j['nama_jenis_bayar'],
                        'tipe'             => $j['tipe'],
                        'tarif_default'    => $j['tarif_default'] ?? 0,
                        'created_at'       => date('Y-m-d H:i:s'),
                    ]);
                    $jenisMap[$j['id']] = $this->targetDb->insertID();
                }
            }

            // 3. Migrasi Tagihan Siswa (Idempotent / Anti-Duplikasi Cerdas)
            $tagihanMap = [];
            $insertedTagihan = 0;
            $updatedTagihan  = 0;
            $reusedTagihan   = 0;
            $oldTagihanList = $sourceDb->table('tagihan_siswa')->get()->getResultArray();
            foreach ($oldTagihanList as $t) {
                $newSiswaId = $studentMap[$t['siswa_id']] ?? null;
                $newJenisId = $jenisMap[$t['jenis_bayar_id']] ?? null;
                $newTaId    = $taMap[$t['tahun_ajaran_id']] ?? null;
                if (!$newSiswaId || !$newJenisId || !$newTaId) continue;

                $bulanVal = !empty($t['bulan']) ? (int)$t['bulan'] : null;

                // Cari apakah tagihan untuk siswa, pos/jenis bayar, tahun ajaran, dan bulan ini sudah ada di ESPATA
                $tagihanQuery = $this->targetDb->table('fin_tagihan_siswa')
                    ->where('student_id', $newSiswaId)
                    ->where('jenis_bayar_id', $newJenisId)
                    ->where('academic_year_id', $newTaId);

                if ($bulanVal !== null) {
                    $tagihanQuery->where('bulan', $bulanVal);
                } else {
                    $tagihanQuery->where('bulan IS NULL', null, false);
                }

                $existTagihan = $tagihanQuery->get()->getRowArray();

                if ($existTagihan) {
                    $tagihanMap[$t['id']] = $existTagihan['id'];

                    // Sinkronisasi pembaruan jika status / pembayaran berubah di database sumber
                    $updateTagihan = [];
                    if ((float)$existTagihan['terbayar'] != (float)($t['terbayar'] ?? 0)) {
                        $updateTagihan['terbayar'] = (float)($t['terbayar'] ?? 0);
                    }
                    if ($existTagihan['status'] !== ($t['status'] ?? 'belum')) {
                        $updateTagihan['status'] = $t['status'] ?? 'belum';
                    }
                    if ((float)$existTagihan['jumlah'] != (float)$t['jumlah']) {
                        $updateTagihan['jumlah'] = (float)$t['jumlah'];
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
                    $this->targetDb->table('fin_tagihan_siswa')->insert([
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
                    ]);
                    $tagihanMap[$t['id']] = $this->targetDb->insertID();
                    $insertedTagihan++;
                }
            }

            // 4. Migrasi Transaksi Pos (Arus Kas - Anti-Duplikasi & Pemetaan Sinkron)
            $txPosMap = [];
            $insertedTxPos = 0;
            $reusedTxPos   = 0;
            $oldTxPosList = $sourceDb->table('transaksi_pos')->get()->getResultArray();
            foreach ($oldTxPosList as $tp) {
                $newPosId = $posMap[$tp['pos_bayar_id']] ?? null;
                if (!$newPosId) continue;

                $existTxPos = $this->targetDb->table('fin_transaksi_pos')
                    ->where('pos_bayar_id', $newPosId)
                    ->where('tanggal', $tp['tanggal'])
                    ->where('tipe', $tp['tipe'])
                    ->where('jumlah', (float)$tp['jumlah'])
                    ->where('keterangan', $tp['keterangan'] ?? null)
                    ->get()->getRowArray();

                if ($existTxPos) {
                    $txPosMap[$tp['id']] = $existTxPos['id'];
                    $reusedTxPos++;
                } else {
                    $this->targetDb->table('fin_transaksi_pos')->insert([
                        'pos_bayar_id' => $newPosId,
                        'tanggal'      => $tp['tanggal'],
                        'tipe'         => $tp['tipe'],
                        'jumlah'       => $tp['jumlah'],
                        'keterangan'   => $tp['keterangan'] ?? null,
                        'sinkron_id'   => null,
                        'created_by'   => session('user.id') ?? 1,
                        'created_at'   => $tp['created_at'] ?? date('Y-m-d H:i:s'),
                    ]);
                    $newTrxId = $this->targetDb->insertID();
                    if (!empty($tp['sinkron_id'])) {
                        $this->targetDb->table('fin_transaksi_pos')->where('id', $newTrxId)->update(['sinkron_id' => $newTrxId]);
                    }
                    $txPosMap[$tp['id']] = $newTrxId;
                    $insertedTxPos++;
                }
            }

            // 5. Migrasi Pembayaran (Idempotent / Anti-Duplikasi Kuitansi & Kaitkan Sinkron Id)
            $insertedBayar = 0;
            $reusedBayar   = 0;
            $oldBayarList = $sourceDb->table('pembayaran')->get()->getResultArray();
            foreach ($oldBayarList as $b) {
                $newTagihanId = $tagihanMap[$b['tagihan_id']] ?? null;
                if (!$newTagihanId) continue;

                $mappedSinkronId = !empty($b['sinkron_id']) ? ($txPosMap[$b['sinkron_id']] ?? null) : null;

                // Cek apakah transaksi pembayaran ini sudah pernah dicatat di ESPATA
                $existBayar = $this->targetDb->table('fin_pembayaran')
                    ->where('tagihan_id', $newTagihanId)
                    ->where('tanggal', $b['tanggal'])
                    ->where('jumlah_bayar', (float)$b['jumlah_bayar'])
                    ->get()->getRowArray();

                if ($existBayar) {
                    if (empty($existBayar['sinkron_id']) && $mappedSinkronId) {
                        $this->targetDb->table('fin_pembayaran')->where('id', $existBayar['id'])->update([
                            'sinkron_id'       => $mappedSinkronId,
                            'sinkronisasi_pos' => $b['sinkronisasi_pos'] ?? date('Y-m-d H:i:s'),
                        ]);
                    }
                    $reusedBayar++;
                } else {
                    $this->targetDb->table('fin_pembayaran')->insert([
                        'tagihan_id'       => $newTagihanId,
                        'tanggal'          => $b['tanggal'],
                        'jumlah_bayar'     => $b['jumlah_bayar'],
                        'cara_bayar'       => $b['metode'] ?? ($b['cara_bayar'] ?? 'Tunai'),
                        'keterangan'       => $b['keterangan'] ?? null,
                        'sinkron_id'       => $mappedSinkronId,
                        'sinkronisasi_pos' => $b['sinkronisasi_pos'] ?? ($mappedSinkronId ? date('Y-m-d H:i:s') : null),
                        'created_by'       => session('user.id') ?? 1,
                        'created_at'       => $b['created_at'] ?? date('Y-m-d H:i:s'),
                    ]);
                    $insertedBayar++;
                }
            }

            // 6. Migrasi Kasbon & Angsuran (Idempotent / Anti-Duplikasi)
            $insertedKasbon = 0;
            $updatedKasbon  = 0;
            $reusedKasbon   = 0;
            $kasbonMap = [];
            $oldKasbonList = $sourceDb->table('kasbon')->get()->getResultArray();
            foreach ($oldKasbonList as $k) {
                $existKasbon = $this->targetDb->table('fin_kasbon')
                    ->where('tanggal', $k['tanggal'])
                    ->where('nama', trim($k['nama']))
                    ->where('jumlah', (float)$k['jumlah'])
                    ->get()->getRowArray();

                if ($existKasbon) {
                    $kasbonMap[$k['id']] = $existKasbon['id'];

                    $updateKasbon = [];
                    if ((float)$existKasbon['dibayar'] != (float)($k['dibayar'] ?? 0)) {
                        $updateKasbon['dibayar'] = (float)($k['dibayar'] ?? 0);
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
                    $this->targetDb->table('fin_kasbon')->insert([
                        'tanggal'    => $k['tanggal'],
                        'nama'       => trim($k['nama']),
                        'jumlah'     => $k['jumlah'],
                        'dibayar'    => $k['dibayar'] ?? 0,
                        'status'     => $k['status'] ?? 'belum',
                        'created_at' => $k['created_at'] ?? date('Y-m-d H:i:s'),
                    ]);
                    $kasbonMap[$k['id']] = $this->targetDb->insertID();
                    $insertedKasbon++;
                }
            }

            $insertedAngsuran = 0;
            $reusedAngsuran   = 0;
            $oldAngsuranList = $sourceDb->table('kasbon_bayar')->get()->getResultArray();
            foreach ($oldAngsuranList as $kb) {
                $newKasbonId = $kasbonMap[$kb['kasbon_id']] ?? null;
                if (!$newKasbonId) continue;

                $existAngsuran = $this->targetDb->table('fin_kasbon_bayar')
                    ->where('kasbon_id', $newKasbonId)
                    ->where('tanggal', $kb['tanggal'])
                    ->where('jumlah', (float)$kb['jumlah'])
                    ->get()->getRowArray();

                if ($existAngsuran) {
                    $reusedAngsuran++;
                } else {
                    $this->targetDb->table('fin_kasbon_bayar')->insert([
                        'kasbon_id'  => $newKasbonId,
                        'tanggal'    => $kb['tanggal'],
                        'jumlah'     => $kb['jumlah'],
                        'keterangan' => $kb['keterangan'] ?? null,
                        'created_at' => $kb['created_at'] ?? date('Y-m-d H:i:s'),
                    ]);
                    $insertedAngsuran++;
                }
            }

            // 7. Migrasi Riwayat Kelas Siswa Lampau (Penempatan Kelas Historis)
            $migratedStudentRecords = 0;
            if ($sourceDb->tableExists('kelas_siswa') && $sourceDb->tableExists('kelas')) {
                // Buat class map: old_kelas_id => new_class_id
                $classMap = [];
                $oldKelasList = $sourceDb->table('kelas')->get()->getResultArray();
                foreach ($oldKelasList as $ok) {
                    $namaKelas = trim($ok['nama_kelas']);
                    $existClass = $this->targetDb->table('classes')
                        ->groupStart()
                            ->where('name', $namaKelas)
                            ->orWhere('name', 'Kelas ' . $namaKelas)
                        ->groupEnd()
                        ->get()->getRowArray();
                    
                    if ($existClass) {
                        $classMap[$ok['id']] = $existClass['id'];
                    } else {
                        // Parse level otomatis (misal '7A' -> level 7, '8B' -> level 8)
                        preg_match('/\d+/', $namaKelas, $levelMatches);
                        $level = !empty($levelMatches[0]) ? (int) $levelMatches[0] : 1;
                        $this->targetDb->table('classes')->insert([
                            'name'       => $namaKelas,
                            'level'      => $level,
                            'is_active'  => 1,
                            'created_at' => date('Y-m-d H:i:s'),
                        ]);
                        $classMap[$ok['id']] = $this->targetDb->insertID();
                    }
                }

                $oldKelasSiswa = $sourceDb->table('kelas_siswa')->get()->getResultArray();
                foreach ($oldKelasSiswa as $ks) {
                    $newSiswaId = $studentMap[$ks['siswa_id']] ?? null;
                    $newClassId = $classMap[$ks['kelas_id']] ?? null;
                    $newTaId    = $taMap[$ks['tahun_ajaran_id']] ?? null;

                    if (!$newSiswaId || !$newClassId || !$newTaId) continue;

                    // Periksa apakah student_records untuk siswa & tahun ajaran ini sudah ada
                    $existSR = $this->targetDb->table('student_records')
                        ->where('student_id', $newSiswaId)
                        ->where('academic_year_id', $newTaId)
                        ->get()->getRowArray();

                    if (!$existSR) {
                        $this->targetDb->table('student_records')->insert([
                            'student_id'       => $newSiswaId,
                            'academic_year_id' => $newTaId,
                            'class_id'         => $newClassId,
                            'status'           => 'aktif',
                            'note'             => 'Riwayat kelas lampau hasil migrasi aplikasi bayaran',
                            'created_at'       => date('Y-m-d H:i:s'),
                        ]);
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
                'migrated_tagihan'         => ($insertedTagihan + $updatedTagihan),
                'inserted_bayar'           => $insertedBayar,
                'reused_bayar'             => $reusedBayar,
                'migrated_bayar'           => $insertedBayar,
                'inserted_tx_pos'          => $insertedTxPos,
                'reused_tx_pos'            => $reusedTxPos,
                'migrated_tx_pos'          => $insertedTxPos,
                'inserted_kasbon'          => $insertedKasbon,
                'updated_kasbon'           => $updatedKasbon,
                'reused_kasbon'            => $reusedKasbon,
                'migrated_kasbon'          => ($insertedKasbon + $updatedKasbon),
                'inserted_angsuran'        => $insertedAngsuran,
                'reused_angsuran'          => $reusedAngsuran,
                'migrated_angsuran'        => $insertedAngsuran,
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
