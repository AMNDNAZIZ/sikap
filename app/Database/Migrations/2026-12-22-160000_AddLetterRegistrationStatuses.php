<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddLetterRegistrationStatuses extends Migration
{
    public function up(): void
    {
        $this->setStatuses(['registered', 'cancelled']);
    }

    public function down(): void
    {
        foreach (['outgoing_letters' => 'status', 'qr_verifications' => 'result'] as $table => $column) {
            if ($this->db->table($table)->whereIn($column, ['registered', 'cancelled'])->countAllResults()) {
                throw new \RuntimeException('Rollback ditolak karena status registrasi masih digunakan.');
            }
        }
        $this->setStatuses([]);
    }

    private function setStatuses(array $extra): void
    {
        $this->forge->modifyColumn('qr_verifications', [
            'result' => ['type' => 'ENUM', 'constraint' => array_merge(['valid', 'revoked', 'not_found'], $extra), 'null' => false],
        ]);
        $this->forge->modifyColumn('outgoing_letters', [
            'status' => ['type' => 'ENUM', 'constraint' => array_merge(['active', 'revoked', 'expired'], $extra), 'default' => 'active'],
        ]);
    }
}
