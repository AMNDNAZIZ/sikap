<?php
/**
 * Partial Kop Surat Dinas Berbasis Teks (+ Logo Daerah di kiri jika tersedia)
 * 1:1 dengan format contoh surat mutasi keluar SD.
 *
 * @var array $kop Data kop hasil KopDinasBuilder::build()
 */
$logoBase64 = $kop['regional_logo_base64'] ?? null;
?>
<div class="kop-wrap">
  <table class="kop-table" width="100%" cellpadding="0" cellspacing="0">
    <tr>
      <?php if (! empty($logoBase64)): ?>
        <td class="kop-logo-cell">
          <img src="<?= $logoBase64 ?>" alt="Logo Daerah" class="kop-logo-img">
        </td>
      <?php endif ?>
      <td class="kop-text-cell">
        <div class="kop-line-1"><?= esc($kop['line1'] ?? 'PEMERINTAH PROVINSI') ?></div>
        <div class="kop-line-2"><?= esc($kop['line2'] ?? 'DINAS PENDIDIKAN') ?></div>
        <?php if (! empty($kop['line3'])): ?>
          <div class="kop-line-3"><?= esc($kop['line3']) ?></div>
        <?php endif ?>
        <div class="kop-school-name"><?= esc($kop['school_name_upper'] ?? 'SEKOLAH DASAR') ?></div>
        <?php if (! empty($kop['address_line'])): ?>
          <div class="kop-address"><?= esc($kop['address_line']) ?></div>
        <?php endif ?>
        <?php if (! empty($kop['email_line'])): ?>
          <div class="kop-email"><?= esc($kop['email_line']) ?></div>
        <?php endif ?>
      </td>
      <?php if (! empty($logoBase64)): ?>
        <td class="kop-spacer-cell"></td>
      <?php endif ?>
    </tr>
  </table>
  <?php if (! empty($kop['postal_line'])): ?>
    <div class="kop-postal"><?= esc($kop['postal_line']) ?></div>
  <?php endif ?>
  <div class="kop-divider"></div>
</div>
