<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateRaporSemesterPublicationsTable extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('rapor_semester_publications')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'academic_year_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'semester' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 10,
                ],
                'class_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'is_published' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                ],
                'published_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'published_by' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'unpublished_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);

            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['academic_year_id', 'semester', 'class_id'], 'uniq_rapor_pub');
            $this->forge->addKey(['class_id', 'is_published'], false, false, 'idx_rapor_pub_class');
            $this->forge->createTable('rapor_semester_publications', true);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('rapor_semester_publications')) {
            $this->forge->dropTable('rapor_semester_publications', true);
        }
    }
}
