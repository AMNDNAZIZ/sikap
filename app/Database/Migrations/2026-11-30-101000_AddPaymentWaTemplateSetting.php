<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPaymentWaTemplateSetting extends Migration
{
    public function up()
    {
        $now = date('Y-m-d H:i:s');

        $defaultTemplateTagihan = "*PEMBERITAHUAN TAGIHAN / TUNGGAKAN*\n"
            . "{nama_sekolah}\n\n"
            . "Yth. Orang Tua / Wali Murid dari:\n"
            . "Nama  : {nama}\n"
            . "NIS   : {nis}\n"
            . "Kelas : {kelas}\n"
            . "Batas : s.d. {bulan}\n\n"
            . "Rincian Tagihan:\n"
            . "{rincian}\n\n"
            . "*Total Tagihan: {total}*\n\n"
            . "Mohon untuk segera melakukan penyelesaian pembayaran melalui loket kasir sekolah atau transfer rekening.\n"
            . "Info & Konfirmasi: {no_hp_sekolah}";

        $defaultTemplatePembayaran = "*BUKTI PEMBAYARAN - {nama_sekolah}*\n\n"
            . "Alhamdulillah, terima kasih pembayaran telah berhasil kami terima:\n"
            . "Nama    : {nama}\n"
            . "NIS     : {nis}\n"
            . "Kelas   : {kelas}\n"
            . "Tanggal : {tanggal_bayar}\n\n"
            . "Rincian Pembayaran:\n"
            . "{rincian_bayar}\n\n"
            . "*Total Dibayar : {total_bayar}*\n"
            . "Sisa Tagihan   : {sisa_tagihan}\n"
            . "Kasir/Petugas  : {nama_kasir}\n\n"
            . "_Simpan pesan digital ini sebagai bukti tanda terima pembayaran sah._\n"
            . "Info/Konfirmasi: {no_hp_sekolah}";

        $settings = [
            'finance_wa_template'            => $defaultTemplateTagihan,
            'finance_wa_template_pembayaran' => $defaultTemplatePembayaran,
        ];

        foreach ($settings as $key => $val) {
            $existing = $this->db->table('settings')->where('setting_key', $key)->get()->getRowArray();
            if (!$existing) {
                $this->db->table('settings')->insert([
                    'setting_key'   => $key,
                    'setting_value' => $val,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }
        }
    }

    public function down()
    {
        $this->db->table('settings')->where('setting_key', 'finance_wa_template_pembayaran')->delete();
    }
}
