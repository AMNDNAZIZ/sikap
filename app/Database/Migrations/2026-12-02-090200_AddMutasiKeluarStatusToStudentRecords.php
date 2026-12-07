<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddMutasiKeluarStatusToStudentRecords extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('student_records', [
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['aktif', 'nonaktif', 'dropout', 'lulus', 'mutasi_keluar'],
                'null'       => true,
                'default'    => 'aktif',
            ],
        ]);
    }

    public function down()
    {
        // Ubah kembali status mutasi_keluar menjadi nonaktif sebelum menyempitkan ENUM
        $this->db->table('student_records')
            ->where('status', 'mutasi_keluar')
            ->update(['status' => 'nonaktif']);

        $this->forge->modifyColumn('student_records', [
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['aktif', 'nonaktif', 'dropout', 'lulus'],
                'null'       => true,
                'default'    => 'aktif',
            ],
        ]);
    }
}
