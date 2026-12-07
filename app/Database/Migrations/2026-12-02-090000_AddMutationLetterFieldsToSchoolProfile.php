<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddMutationLetterFieldsToSchoolProfile extends Migration
{
    public function up()
    {
        $fields = [
            'postal_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 15,
                'null'       => true,
                'default'    => null,
                'after'      => 'province',
            ],
            'dinas_level' => [
                'type'       => 'ENUM',
                'constraint' => ['kota', 'provinsi'],
                'null'       => false,
                'default'    => 'provinsi',
                'after'      => 'postal_code',
            ],
            'sudin_region' => [
                'type'       => 'VARCHAR',
                'constraint' => 200,
                'null'       => true,
                'default'    => null,
                'after'      => 'dinas_level',
            ],
            'kasatpel_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'default'    => null,
                'after'      => 'sudin_region',
            ],
            'kasatpel_nip' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
                'default'    => null,
                'after'      => 'kasatpel_name',
            ],
            'kepala_sudin_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'default'    => null,
                'after'      => 'kasatpel_nip',
            ],
            'kepala_sudin_nip' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
                'default'    => null,
                'after'      => 'kepala_sudin_name',
            ],
        ];

        $toAdd = [];
        foreach ($fields as $name => $def) {
            if (! $this->db->fieldExists($name, 'school_profile')) {
                $toAdd[$name] = $def;
            }
        }

        if (! empty($toAdd)) {
            $this->forge->addColumn('school_profile', $toAdd);
        }
    }

    public function down()
    {
        $cols = [
            'kepala_sudin_nip',
            'kepala_sudin_name',
            'kasatpel_nip',
            'kasatpel_name',
            'sudin_region',
            'dinas_level',
            'postal_code',
        ];

        foreach ($cols as $col) {
            if ($this->db->fieldExists($col, 'school_profile')) {
                $this->forge->dropColumn('school_profile', $col);
            }
        }
    }
}
