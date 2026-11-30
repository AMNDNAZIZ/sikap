<?= $this->extend('layouts/print') ?>
<?= $this->section('content') ?>

<div class="text-center mb-4">
    <h5 class="mb-1 text-uppercase fw-bold">Data Rinci Tunggakan (Seluruh Masa)</h5>
    <div class="text-muted">
        <div>Kelas : <?= esc($kelas) ?></div>
        <div>Sampai Bulan : <?= esc($labelBulan) ?></div>
    </div>
</div>

<table class="table table-bordered table-sm">
    <thead class="text-center align-middle small fw-bold" style="background-color: #f8f9fa;">
        <tr>
            <th style="width: 40px;">NO</th>
            <th style="width: 100px;">NIS</th>
            <th>NAMA SISWA</th>
            <?php foreach ($posList as $pos): ?>
                <th><?= esc(strtoupper($pos['nama_pos'])) ?></th>
                <?php if (!empty($pos['is_bulanan'])): ?>
                    <th style="width: 40px;">BLN</th>
                <?php endif ?>
            <?php endforeach ?>
            <th>TOTAL</th>
        </tr>
    </thead>
    <tbody class="small">
        <?php
        $no = 1;
        $totalsPerPos = [];
        foreach ($posList as $pos) {
            $totalsPerPos[$pos['id']] = 0;
        }
        $grandTotalAll = 0;
        ?>
        <?php foreach ($data as $row): ?>
            <?php $grandTotalAll += $row['total']; ?>
            <tr>
                <td class="text-center">
                    <?= $no++ ?>
                </td>
                <td class="text-center">
                    <?= esc($row['nis']) ?>
                </td>
                <td>
                    <?= esc($row['nama']) ?>
                </td>
                <?php foreach ($posList as $pos): ?>
                    <?php
                    $pId = $pos['id'];
                    $sisaPos = $row['pos'][$pId]['sisa'] ?? 0;
                    $totalsPerPos[$pId] += $sisaPos;
                    ?>
                    <td class="text-end">
                        <?= number_format($sisaPos, 0, ',', '.') ?>
                    </td>
                    <?php if (!empty($pos['is_bulanan'])): ?>
                        <td class="text-center">
                            <?= $row['pos'][$pId]['bulan_count'] ?? 0 ?>
                        </td>
                    <?php endif ?>
                <?php endforeach ?>
                <td class="text-end fw-bold">
                    <?= number_format($row['total'], 0, ',', '.') ?>
                </td>
            </tr>
        <?php endforeach ?>
        <tr class="fw-bold text-end" style="background-color: #f8f9fa;">
            <td colspan="3" class="text-center">TOTAL KESELURUHAN</td>
            <?php foreach ($posList as $pos): ?>
                <td>
                    <?= number_format($totalsPerPos[$pos['id']], 0, ',', '.') ?>
                </td>
                <?php if (!empty($pos['is_bulanan'])): ?>
                    <td></td>
                <?php endif ?>
            <?php endforeach ?>
            <td>
                <?= number_format($grandTotalAll, 0, ',', '.') ?>
            </td>
        </tr>
    </tbody>
</table>

<div class="mt-4 text-end small">
    Dicetak pada:
    <?= date('d/m/Y H:i') ?>
</div>

<?= $this->endSection() ?>

