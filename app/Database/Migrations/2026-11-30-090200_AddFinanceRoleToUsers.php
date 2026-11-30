<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFinanceRoleToUsers extends Migration
{
    public function up()
    {
        if (!$this->db->fieldExists('finance_role', 'users')) {
            $this->forge->addColumn('users', [
                'finance_role' => [
                    'type'       => 'ENUM',
                    'constraint' => ['none', 'full', 'bulanan', 'bebas', 'readonly'],
                    'default'    => 'none',
                    'null'       => false,
                    'after'      => 'role_id',
                ],
            ]);

            $this->db->query("CREATE INDEX `idx_users_finance_role` ON `users` (`finance_role`)");
        }

        // Set wewenang default awal sesuai role
        // Admin (role 1) -> full
        $this->db->query("UPDATE `users` SET `finance_role` = 'full' WHERE `role_id` = 1");
        // Kepala Sekolah (role 2) -> readonly
        $this->db->query("UPDATE `users` SET `finance_role` = 'readonly' WHERE `role_id` = 2");
    }

    public function down()
    {
        if ($this->db->fieldExists('finance_role', 'users')) {
            $this->forge->dropColumn('users', 'finance_role');
        }
    }
}
