<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddLetterAndSignedFieldsToStudentMutations extends Migration
{
    public function up()
    {
        // Perluas ENUM status untuk mendukung pembatalan mutasi keluar
        $this->forge->modifyColumn('student_mutations', [
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['pending', 'approved', 'rejected', 'dibatalkan'],
                'null'       => false,
                'default'    => 'pending',
            ],
        ]);

        $fields = [
            'to_school_address' => [
                'type'    => 'TEXT',
                'null'    => true,
                'default' => null,
                'after'   => 'to_school',
            ],
            'semester' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'null'       => true,
                'default'    => null,
                'after'      => 'to_class_id',
            ],
            'letter_priority' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
                'default'    => 'Penting',
                'after'      => 'letter_number',
            ],
            'attachment_count_text' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'default'    => '1 (satu) berkas',
                'after'      => 'letter_priority',
            ],
            'enclosures' => [
                'type'    => 'TEXT',
                'null'    => true,
                'default' => null,
                'after'   => 'attachment_count_text',
            ],
            'parent_name_used' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'default'    => null,
                'after'      => 'enclosures',
            ],
            'parent_job_used' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'default'    => null,
                'after'      => 'parent_name_used',
            ],
            'parent_address_used' => [
                'type'    => 'TEXT',
                'null'    => true,
                'default' => null,
                'after'   => 'parent_job_used',
            ],
            'letter_snapshot' => [
                'type'    => 'LONGTEXT',
                'null'    => true,
                'default' => null,
                'after'   => 'parent_address_used',
            ],
            'outgoing_letter_id' => [
                'type'       => 'INT',
                'unsigned'   => true,
                'null'       => true,
                'default'    => null,
                'after'      => 'letter_snapshot',
            ],
            'signed_file' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'default'    => null,
                'after'      => 'outgoing_letter_id',
            ],
            'signed_file_history' => [
                'type'    => 'TEXT',
                'null'    => true,
                'default' => null,
                'after'   => 'signed_file',
            ],
            'signed_at' => [
                'type'    => 'DATETIME',
                'null'    => true,
                'default' => null,
                'after'   => 'signed_file_history',
            ],
            'signed_by' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
                'default'  => null,
                'after'    => 'signed_at',
            ],
            'cancelled_at' => [
                'type'    => 'DATETIME',
                'null'    => true,
                'default' => null,
                'after'   => 'signed_by',
            ],
            'cancelled_by' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
                'default'  => null,
                'after'    => 'cancelled_at',
            ],
            'cancel_reason' => [
                'type'    => 'TEXT',
                'null'    => true,
                'default' => null,
                'after'   => 'cancelled_by',
            ],
            'prev_user_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'null'       => true,
                'default'    => null,
                'after'      => 'cancel_reason',
            ],
            'bk_confirmed' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'null'       => false,
                'default'    => 0,
                'after'      => 'prev_user_active',
            ],
        ];

        $toAdd = [];
        foreach ($fields as $name => $def) {
            if (! $this->db->fieldExists($name, 'student_mutations')) {
                $toAdd[$name] = $def;
            }
        }

        if (! empty($toAdd)) {
            $this->forge->addColumn('student_mutations', $toAdd);
        }
    }

    public function down()
    {
        $cols = [
            'bk_confirmed',
            'prev_user_active',
            'cancel_reason',
            'cancelled_by',
            'cancelled_at',
            'signed_by',
            'signed_at',
            'signed_file_history',
            'signed_file',
            'outgoing_letter_id',
            'letter_snapshot',
            'parent_address_used',
            'parent_job_used',
            'parent_name_used',
            'enclosures',
            'attachment_count_text',
            'letter_priority',
            'semester',
            'to_school_address',
        ];

        foreach ($cols as $col) {
            if ($this->db->fieldExists($col, 'student_mutations')) {
                $this->forge->dropColumn('student_mutations', $col);
            }
        }

        // Pastikan tidak ada baris berstatus 'dibatalkan' sebelum menyempitkan ENUM
        $this->db->table('student_mutations')
            ->where('status', 'dibatalkan')
            ->update(['status' => 'rejected']);

        $this->forge->modifyColumn('student_mutations', [
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['pending', 'approved', 'rejected'],
                'null'       => false,
                'default'    => 'pending',
            ],
        ]);
    }
}
