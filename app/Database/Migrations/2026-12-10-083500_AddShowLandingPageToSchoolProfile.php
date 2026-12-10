<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddShowLandingPageToSchoolProfile extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('show_landing_page', 'school_profile')) {
            $this->forge->addColumn('school_profile', [
                'show_landing_page' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'null'       => false,
                    'default'    => 1,
                    'after'      => 'status',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('show_landing_page', 'school_profile')) {
            $this->forge->dropColumn('school_profile', 'show_landing_page');
        }
    }
}
