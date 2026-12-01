<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSourceIdToFinanceTables extends Migration
{
    private array $tables = [
        'fin_pos_bayar',
        'fin_jenis_bayar',
        'fin_tagihan_siswa',
        'fin_pembayaran',
        'fin_transaksi_pos',
        'fin_kasbon',
        'fin_kasbon_bayar',
    ];

    public function up()
    {
        foreach ($this->tables as $table) {
            if ($this->db->tableExists($table) && !$this->db->fieldExists('source_id', $table)) {
                $this->forge->addColumn($table, [
                    'source_id' => [
                        'type'       => 'INT',
                        'constraint' => 11,
                        'unsigned'   => true,
                        'null'       => true,
                        'after'      => 'id',
                        'comment'    => 'ID baris asli dari database sumber aplikasi bayaran untuk mencegah duplikasi migrasi berulang',
                    ],
                ]);

                $idxName = 'idx_' . $table . '_source_id';
                $this->db->query("ALTER TABLE `{$table}` ADD INDEX `{$idxName}` (`source_id`)");
            }
        }
    }

    public function down()
    {
        foreach ($this->tables as $table) {
            if ($this->db->tableExists($table) && $this->db->fieldExists('source_id', $table)) {
                $idxName = 'idx_' . $table . '_source_id';
                try {
                    $this->db->query("ALTER TABLE `{$table}` DROP INDEX `{$idxName}`");
                } catch (\Throwable $e) {
                    // Index mungkin sudah tidak ada
                }
                $this->forge->dropColumn($table, 'source_id');
            }
        }
    }
}
