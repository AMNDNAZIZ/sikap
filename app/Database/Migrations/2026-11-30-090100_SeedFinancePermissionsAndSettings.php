<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class SeedFinancePermissionsAndSettings extends Migration
{
    public function up()
    {
        $permissions = [
            ['module' => 'finance', 'action' => 'manage',   'label' => 'Kelola Seluruh Modul Keuangan',                     'group_name' => 'Keuangan', 'sort_order' => 80],
            ['module' => 'finance', 'action' => 'view',     'label' => 'Lihat Dashboard & Ringkasan Keuangan',              'group_name' => 'Keuangan', 'sort_order' => 81],
            ['module' => 'finance', 'action' => 'billing',  'label' => 'Atur Pos Bayar, Jenis Bayar & Generate Tagihan',    'group_name' => 'Keuangan', 'sort_order' => 82],
            ['module' => 'finance', 'action' => 'payment',  'label' => 'Loket Pembayaran Siswa & Cetak Kuitansi',           'group_name' => 'Keuangan', 'sort_order' => 83],
            ['module' => 'finance', 'action' => 'void',     'label' => 'Batalkan / Hapus Transaksi Pembayaran',             'group_name' => 'Keuangan', 'sort_order' => 84],
            ['module' => 'finance', 'action' => 'cashflow', 'label' => 'Kelola Arus Kas Pos Bayar & Sinkronisasi',          'group_name' => 'Keuangan', 'sort_order' => 85],
            ['module' => 'finance', 'action' => 'kasbon',   'label' => 'Kelola Utang Piutang / Kasbon Pegawai',             'group_name' => 'Keuangan', 'sort_order' => 86],
            ['module' => 'finance', 'action' => 'reports',  'label' => 'Lihat & Ekspor Laporan Keuangan / Yayasan / WA',    'group_name' => 'Keuangan', 'sort_order' => 87],
            ['module' => 'finance', 'action' => 'settings', 'label' => 'Pengaturan Keuangan, API Eksternal & Migrasi Data', 'group_name' => 'Keuangan', 'sort_order' => 88],
        ];

        $permIdsByAction = [];
        foreach ($permissions as $perm) {
            $existing = $this->db->table('permissions')
                ->where('module', $perm['module'])
                ->where('action', $perm['action'])
                ->get()
                ->getRowArray();

            if ($existing) {
                $this->db->table('permissions')->where('id', $existing['id'])->update($perm);
                $permIdsByAction[$perm['action']] = (int) $existing['id'];
            } else {
                $this->db->table('permissions')->insert($perm);
                $permIdsByAction[$perm['action']] = (int) $this->db->insertID();
            }
        }

        // Role 1 (Admin) -> finance.manage
        if (!empty($permIdsByAction['manage'])) {
            $this->assignRolePermIfMissing(1, $permIdsByAction['manage']);
        }

        // Role 2 (Kepala Sekolah) -> finance.view & finance.reports
        foreach (['view', 'reports'] as $act) {
            if (!empty($permIdsByAction[$act])) {
                $this->assignRolePermIfMissing(2, $permIdsByAction[$act]);
            }
        }

        // Seed pengaturan default keuangan di tabel settings (tanpa menimpa pengaturan existing)
        $now = date('Y-m-d H:i:s');
        $defaultSettings = [
            'payment_source_mode'        => 'internal',
            'finance_inbound_api_key'    => '',
            'finance_persentase_yayasan' => '0',
            'finance_prakata'            => 'Selamat datang di Layanan Informasi Tagihan & Pembayaran Sekolah.',
            'finance_info_rekening'      => '',
            'finance_info_call_center'   => '',
            'finance_wa_token'           => '',
            'finance_wa_sender'          => '',
            'finance_wa_template'        => "Yth. Bapak/Ibu Wali Murid *{nama}* (NIS: {nis} / Kelas: {kelas}).\nKami informasikan rincian tagihan sekolah saat ini:\n{rincian}\nTotal Tunggakan: *{total_tunggakan}*\nTerima kasih.",
        ];

        foreach ($defaultSettings as $key => $val) {
            $exists = $this->db->table('settings')->where('setting_key', $key)->get()->getRowArray();
            if (!$exists) {
                $this->db->table('settings')->insert([
                    'setting_key'   => $key,
                    'setting_value' => $val,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }
        }

        cache()->delete('role_permissions_1');
        cache()->delete('role_permissions_2');
        cache()->delete('all_role_permissions');
    }

    public function down()
    {
        $permRows = $this->db->table('permissions')->where('module', 'finance')->get()->getResultArray();
        $ids = array_column($permRows, 'id');
        if (!empty($ids)) {
            $this->db->table('role_permissions')->whereIn('permission_id', $ids)->delete();
            $this->db->table('permissions')->where('module', 'finance')->delete();
        }
        cache()->delete('role_permissions_1');
        cache()->delete('role_permissions_2');
        cache()->delete('all_role_permissions');
    }

    private function assignRolePermIfMissing(int $roleId, int $permissionId): void
    {
        $roleExists = $this->db->table('roles')->where('id', $roleId)->get()->getRowArray();
        if (!$roleExists) {
            return;
        }

        $exists = $this->db->table('role_permissions')
            ->where('role_id', $roleId)
            ->where('permission_id', $permissionId)
            ->get()
            ->getRowArray();

        if (!$exists) {
            $this->db->table('role_permissions')->insert([
                'role_id'       => $roleId,
                'permission_id' => $permissionId,
            ]);
        }
    }
}
