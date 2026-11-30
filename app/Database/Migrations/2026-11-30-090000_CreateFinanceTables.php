<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateFinanceTables extends Migration
{
    public function up()
    {
        // 1. fin_pos_bayar
        if (!$this->db->tableExists('fin_pos_bayar')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'nama_pos'   => ['type' => 'VARCHAR', 'constraint' => 100],
                'keterangan' => ['type' => 'TEXT', 'null' => true],
                'aktif'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('fin_pos_bayar', true, ['ENGINE' => 'InnoDB']);
        }

        // 2. fin_jenis_bayar
        if (!$this->db->tableExists('fin_jenis_bayar')) {
            $this->forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'pos_bayar_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'academic_year_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'nama_jenis_bayar' => ['type' => 'VARCHAR', 'constraint' => 100],
                'tipe'             => ['type' => 'ENUM', 'constraint' => ['bulanan', 'bebas']],
                'tarif_default'    => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
                'wajib'            => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['academic_year_id', 'tipe']);
            $this->forge->addForeignKey('pos_bayar_id', 'fin_pos_bayar', 'id', 'RESTRICT', 'CASCADE', 'fk_fin_jb_pos');
            $this->forge->addForeignKey('academic_year_id', 'academic_years', 'id', 'RESTRICT', 'CASCADE', 'fk_fin_jb_ay');
            $this->forge->createTable('fin_jenis_bayar', true, ['ENGINE' => 'InnoDB']);
        }

        // 3. fin_tagihan_siswa
        if (!$this->db->tableExists('fin_tagihan_siswa')) {
            $this->forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'student_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'jenis_bayar_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'academic_year_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'tipe'             => ['type' => 'ENUM', 'constraint' => ['bulanan', 'bebas']],
                'bulan'            => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'null' => true, 'comment' => 'Kalender 1..12 untuk bulanan, NULL untuk bebas'],
                'jumlah'           => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
                'terbayar'         => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
                'status'           => ['type' => 'ENUM', 'constraint' => ['belum', 'lunas'], 'default' => 'belum'],
                'cara_bayar'       => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['student_id', 'jenis_bayar_id', 'academic_year_id', 'bulan'], false, false, 'idx_fin_tagihan_lookup');
            $this->forge->addKey(['status', 'academic_year_id']);
            $this->forge->addForeignKey('student_id', 'students', 'id', 'CASCADE', 'CASCADE', 'fk_fin_tagihan_student');
            $this->forge->addForeignKey('jenis_bayar_id', 'fin_jenis_bayar', 'id', 'CASCADE', 'CASCADE', 'fk_fin_tagihan_jb');
            $this->forge->addForeignKey('academic_year_id', 'academic_years', 'id', 'CASCADE', 'CASCADE', 'fk_fin_tagihan_ay');
            $this->forge->createTable('fin_tagihan_siswa', true, ['ENGINE' => 'InnoDB']);
        }

        // 4. fin_pembayaran
        if (!$this->db->tableExists('fin_pembayaran')) {
            $this->forge->addField([
                'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'tagihan_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'tanggal'         => ['type' => 'DATE'],
                'jumlah_bayar'    => ['type' => 'DECIMAL', 'constraint' => '12,2'],
                'angsuran_ke'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'cara_bayar'      => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'Tunai'],
                'keterangan'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'sinkronisasi_pos'=> ['type' => 'DATETIME', 'null' => true],
                'sinkron_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
                'updated_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('tanggal');
            $this->forge->addKey('sinkron_id');
            $this->forge->addForeignKey('tagihan_id', 'fin_tagihan_siswa', 'id', 'RESTRICT', 'CASCADE', 'fk_fin_bayar_tagihan');
            $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_fin_bayar_user');
            $this->forge->createTable('fin_pembayaran', true, ['ENGINE' => 'InnoDB']);
        }

        // 5. fin_transaksi_pos
        if (!$this->db->tableExists('fin_transaksi_pos')) {
            $this->forge->addField([
                'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'pos_bayar_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'tanggal'      => ['type' => 'DATE'],
                'tipe'         => ['type' => 'ENUM', 'constraint' => ['masuk', 'keluar']],
                'jumlah'       => ['type' => 'DECIMAL', 'constraint' => '14,2'],
                'keterangan'   => ['type' => 'TEXT', 'null' => true],
                'sinkron_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'   => ['type' => 'DATETIME', 'null' => true],
                'updated_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['pos_bayar_id', 'tanggal']);
            $this->forge->addForeignKey('pos_bayar_id', 'fin_pos_bayar', 'id', 'CASCADE', 'CASCADE', 'fk_fin_trx_pos');
            $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_fin_trx_user');
            $this->forge->createTable('fin_transaksi_pos', true, ['ENGINE' => 'InnoDB']);
        }

        // 6. fin_user_pos_bayar
        if (!$this->db->tableExists('fin_user_pos_bayar')) {
            $this->forge->addField([
                'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'user_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'pos_bayar_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['user_id', 'pos_bayar_id'], 'uq_fin_user_pos');
            $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE', 'fk_fin_upb_user');
            $this->forge->addForeignKey('pos_bayar_id', 'fin_pos_bayar', 'id', 'CASCADE', 'CASCADE', 'fk_fin_upb_pos');
            $this->forge->createTable('fin_user_pos_bayar', true, ['ENGINE' => 'InnoDB']);
        }

        // 7. fin_kasbon
        if (!$this->db->tableExists('fin_kasbon')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'teacher_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'tanggal'    => ['type' => 'DATE'],
                'nama'       => ['type' => 'VARCHAR', 'constraint' => 100],
                'jumlah'     => ['type' => 'DECIMAL', 'constraint' => '12,2'],
                'dibayar'    => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
                'status'     => ['type' => 'ENUM', 'constraint' => ['belum', 'lunas'], 'default' => 'belum'],
                'keterangan' => ['type' => 'TEXT', 'null' => true],
                'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['status', 'tanggal']);
            $this->forge->addForeignKey('teacher_id', 'teachers', 'id', 'SET NULL', 'CASCADE', 'fk_fin_kasbon_teacher');
            $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_fin_kasbon_user');
            $this->forge->createTable('fin_kasbon', true, ['ENGINE' => 'InnoDB']);
        }

        // 8. fin_kasbon_bayar
        if (!$this->db->tableExists('fin_kasbon_bayar')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'kasbon_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'tanggal'    => ['type' => 'DATE'],
                'jumlah'     => ['type' => 'DECIMAL', 'constraint' => '12,2'],
                'keterangan' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addForeignKey('kasbon_id', 'fin_kasbon', 'id', 'CASCADE', 'CASCADE', 'fk_fin_kb_kasbon');
            $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_fin_kb_user');
            $this->forge->createTable('fin_kasbon_bayar', true, ['ENGINE' => 'InnoDB']);
        }
    }

    public function down()
    {
        $this->forge->dropTable('fin_kasbon_bayar', true);
        $this->forge->dropTable('fin_kasbon', true);
        $this->forge->dropTable('fin_user_pos_bayar', true);
        $this->forge->dropTable('fin_transaksi_pos', true);
        $this->forge->dropTable('fin_pembayaran', true);
        $this->forge->dropTable('fin_tagihan_siswa', true);
        $this->forge->dropTable('fin_jenis_bayar', true);
        $this->forge->dropTable('fin_pos_bayar', true);
    }
}
