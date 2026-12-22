<?php
ob_start();
include __DIR__ . '/../pdf_templates/_isi_cuti_kki.php';
$kkiBody = ob_get_clean();
?>
const kkiBody = <?= json_encode($kkiBody, JSON_HEX_TAG) ?>;
const kkiValues = {
  hari: issuedAt ? new Date(issuedAt + 'T00:00:00').toLocaleDateString('id-ID', {weekday: 'long'}) : '-',
  tanggal: tanggalSurat
};
$('#kki-fields input, #kki-fields select').each(function() {
  const key = this.name.slice(4);
  kkiValues[key] = this.type === 'date' ? formatIndoDate(this.value) : this.value;
});
headerHtml = `<div style="text-align:center;margin-bottom:18px">
  <strong><u>BERITA ACARA SERAH TERIMA PEKERJAAN SELAMA CUTI</u></strong><br>
  Nomor: ${escHtml(displayLetterNo)}</div>`;
bodyHtml = `<style>
  #preview-body-area .cuti-kki td { border:none !important; padding:1px 0 !important; text-align:left; }
  #preview-body-area .cuti-kki td:first-child { width:24%; }
  #preview-body-area .cuti-kki table:last-child td:first-child { width:60%; }
  #preview-body-area .cuti-kki p { margin:6px 0; line-height:1.3; }
</style><div class="cuti-kki">${kkiBody.replace(/\{(\w+)\}/g, (_, key) => escHtml(kkiValues[key] || '-'))}</div>`;
ttdHtml = `<div style="position:relative;text-align:center;margin-top:12px">
  <span style="position:absolute;left:0;top:40px">[QR Verifikasi]</span>
  <strong>MENGETAHUI,<br>KEPALA SEKOLAH</strong>
  <div style="height:65px"></div>
  <strong>${escHtml(PRINCIPAL_NAME)}</strong><br>NIP ${escHtml(PRINCIPAL_NIP)}
</div>`;
