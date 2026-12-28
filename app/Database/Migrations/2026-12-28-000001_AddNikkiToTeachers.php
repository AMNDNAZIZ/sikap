<?php
// Standar skill database-design-quality-review.

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddNikkiToTeachers extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();
        if (!$this->db->fieldExists('nikki', 'teachers')) {
            $this->forge->addColumn('teachers', [
                'nikki' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            ]);
        }
    }

    public function down()
    {
        $this->db->resetDataCache();
        if ($this->db->fieldExists('nikki', 'teachers')) {
            $this->forge->dropColumn('teachers', 'nikki');
        }
    }
}
