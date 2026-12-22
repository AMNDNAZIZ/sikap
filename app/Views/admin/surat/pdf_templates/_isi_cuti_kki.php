<p>Pada hari ini {hari}, tanggal {tanggal}, bertempat di {tempat}, kami yang bertanda tangan di bawah ini:</p>
<?php foreach ([1 => 'MENYERAHKAN', 2 => 'MENERIMA'] as $i => $action): ?>
<p><strong><?= $i ?>. PIHAK <?= $i === 1 ? 'PERTAMA' : 'KEDUA' ?> (YANG <?= $action ?>)</strong></p>
<table><tbody>
<?php foreach (['nama' => 'Nama', 'nip' => 'NIP/NIKKI', 'jabatan' => 'Jabatan', 'unit' => 'Unit Kerja'] as $key => $label): ?>
<tr><td><?= $label ?></td><td>: {<?= $key . $i ?>}</td></tr>
<?php endforeach; ?>
</tbody></table>
<?php endforeach; ?>
<p>Dengan ini menyatakan bahwa Pihak Pertama menyerahkan tugas dan tanggung jawab pekerjaan kepada Pihak Kedua selama menjalankan cuti, terhitung mulai tanggal {mulai} sampai dengan tanggal {selesai}.</p>
<p>Pihak Kedua menyatakan telah menerima tugas dan tanggung jawab tersebut untuk dilaksanakan selama Pihak Pertama menjalankan cuti.</p>
<p>Demikian Berita Acara Serah Terima Pekerjaan ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.</p>
<table style="page-break-inside:avoid"><tbody>
<tr><td></td><td>{kota}, {tanggal}</td></tr>
<tr><td><strong>PIHAK PERTAMA</strong><br>Yang Menyerahkan,</td><td><strong>PIHAK KEDUA</strong><br>Yang Menerima,</td></tr>
<tr><td style="height:62px"></td><td></td></tr>
<tr><td><strong>{nama1}</strong><br>NIP/NIKKI. {nip1}</td><td><strong>{nama2}</strong><br>NIP/NIKKI. {nip2}</td></tr>
</tbody></table>
