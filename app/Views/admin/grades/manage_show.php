<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="mb-0">DAFTAR NILAI</h4>
  <a href="<?= site_url('admin/grades') ?>" class="btn btn-sm btn-secondary">
    ⬅ Kembali
  </a>
</div>
<table class="mb-3">
  <tr>
    <td style="width:150px;">Tahun Ajaran</td>
    <td>: <?= esc($yearName) ?></td>
  </tr>
  <tr>
    <td>Kelas</td>
    <td>: <?= esc($class['name']) ?></td>
  </tr>
  <tr>
    <td>Mata Pelajaran</td>
    <td>: <?= esc($subject['name']) ?>
      <?php if (!empty($targetReligion)): ?>
        <span class="badge bg-info-subtle text-info-emphasis ms-1">Khusus Agama <?= esc(ucfirst($targetReligion)) ?></span>
      <?php endif; ?>
    </td>
  </tr>
</table>

<?php
$totalStudentsShow = count($students ?? []);
$eScoreCnt = (int) ($eraporScoreCount ?? 0);
$eDescCnt  = (int) ($eraporDescCount ?? 0);
?>
<div class="d-flex flex-wrap gap-2 mb-3">
  <span class="badge <?= ($totalStudentsShow > 0 && $eScoreCnt >= $totalStudentsShow) ? 'bg-success' : ($eScoreCnt > 0 ? 'bg-warning text-dark' : 'bg-secondary') ?> px-3 py-2">
    <i class="bi bi-123 me-1"></i> Progres Nilai eRapor: <?= $eScoreCnt ?>/<?= $totalStudentsShow ?> Siswa
  </span>
  <span class="badge <?= ($totalStudentsShow > 0 && $eDescCnt >= $totalStudentsShow) ? 'bg-success' : ($eDescCnt > 0 ? 'bg-warning text-dark' : 'bg-secondary') ?> px-3 py-2">
    <i class="bi bi-card-text me-1"></i> Progres Deskripsi eRapor: <?= $eDescCnt ?>/<?= $totalStudentsShow ?> Siswa
  </span>
</div>


<!-- Tabs & Action Buttons -->
<?php $yearQuery = !empty($yearId) ? ('?year_id=' . (int) $yearId) : ''; ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <ul class="nav nav-tabs mb-0 border-bottom-0">
    <li class="nav-item">
      <a class="nav-link <?= $semester == 1 ? 'active' : '' ?>"
         href="<?= site_url("admin/grades/show/$class[id]/$subject[id]/1" . $yearQuery) ?>">
         Semester 1
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $semester == 2 ? 'active' : '' ?>"
         href="<?= site_url("admin/grades/show/$class[id]/$subject[id]/2" . $yearQuery) ?>">
         Semester 2
      </a>
    </li>
  </ul>
  <div class="d-flex gap-1 flex-wrap">
    <a class="btn btn-sm btn-outline-primary"
       href="<?= site_url("admin/grades/$class[id]/$subject[id]/$semester/pdf" . $yearQuery) ?>">
       📄 Cetak PDF
    </a>
    <a class="btn btn-sm btn-outline-success"
       href="<?= site_url("admin/grades/$class[id]/$subject[id]/$semester/excel" . $yearQuery) ?>">
       📊 Export Excel
    </a>
    <a class="btn btn-sm btn-success"
       href="<?= site_url("admin/erapor/input/$class[id]/$subject[id]/$semester?year_id=" . ($yearId ?? '')) ?>">
       ✏️ Input Erapor
    </a>
  </div>
</div>

<!-- Tabel Nilai -->
<div class="table-responsive shadow-sm rounded-3">
  <table class="table table-bordered table-striped align-middle text-center grades-manage-table mb-0">
    <thead class="table-light">
      <tr>
        <th rowspan="2">No</th>
        <th rowspan="2">Nama Siswa</th>

        <?php
        $totalFormCols = 0;
        foreach ($visibleMaterials as $m) {
          $totalFormCols += count($formatifMethods[$m['id']] ?? []);
        }
        if ($totalFormCols > 0) {
          echo '<th colspan="' . ($totalFormCols + 1) . '">Formatif</th>';
        }

        $totalSumCols = count($sumatifMethods);
        if ($totalSumCols > 0) {
          echo '<th colspan="' . ($totalSumCols + 1) . '">Sumatif</th>';
        }
        ?>
        <th rowspan="2">Nilai Rapor<br><small class="fw-normal text-muted">(Acuan Sistem)</small></th>
        <?php if ($semester == 2 && $hasFinal): ?>
          <th rowspan="2">Nilai Final</th>
        <?php endif; ?>
        <th rowspan="2" class="table-success">Nilai Erapor<br><small class="fw-normal">(Input Guru)</small></th>
        <th rowspan="2" class="table-success" style="min-width: 240px;">Deskripsi Erapor<br><small class="fw-normal">(Capaian Kompetensi)</small></th>
      </tr>

      <tr>
        <!-- Formatif sub-columns -->
        <?php foreach ($visibleMaterials as $idx => $m): ?>
          <?php foreach ($formatifMethods[$m['id']] as $method): ?>
            <th>M<?= $idx + 1 ?> (<?= esc($method) ?>)</th>
          <?php endforeach; ?>
        <?php endforeach; ?>
        <?php if ($totalFormCols > 0): ?>
          <th>Rerata</th>
        <?php endif; ?>

        <!-- Sumatif sub-columns -->
        <?php foreach ($sumatifMethods as $method): ?>
          <th><?= ucfirst(esc($method)) ?></th>
        <?php endforeach; ?>
        <?php if ($totalSumCols > 0): ?>
          <th>Rerata</th>
        <?php endif; ?>
      </tr>
    </thead>

    <tbody>
      <?php if (empty($students)): ?>
        <?php
          $emptyColspan = 2
            + ($totalFormCols > 0 ? $totalFormCols + 1 : 0)
            + ($totalSumCols > 0 ? $totalSumCols + 1 : 0)
            + 1
            + ($semester == 2 && $hasFinal ? 1 : 0)
            + 2;
        ?>
        <tr>
          <td colspan="<?= $emptyColspan ?>" class="text-center text-muted py-4">
            <?php if (!empty($targetReligion)): ?>
              Tidak ada siswa beragama <strong><?= esc(ucfirst($targetReligion)) ?></strong> di kelas ini pada tahun ajaran terpilih.
            <?php else: ?>
              Belum ada data siswa di kelas ini pada tahun ajaran terpilih.
            <?php endif; ?>
          </td>
        </tr>
      <?php endif; ?>
      <?php foreach ($students as $i => $stu): ?>
        <?php $sid = $stu['id']; ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td class="text-start"><?= esc($stu['name']) ?></td>

          <!-- Formatif -->
          <?php foreach ($visibleMaterials as $m): ?>
            <?php foreach ($formatifMethods[$m['id']] as $method): ?>
              <?php $val = $scores[$sid][$semester]['formatif'][$m['id']][$method] ?? ''; ?>
              <td><?= $val !== '' ? esc(number_format((float)$val, 2)) : '' ?></td>
            <?php endforeach; ?>
          <?php endforeach; ?>
          <?php if ($totalFormCols > 0): ?>
            <?php $favg = $scores[$sid][$semester]['formatif_avg'] ?? ''; ?>
            <td class="bg-success-subtle fw-bold">
              <?= $favg !== '' ? esc(number_format((float)$favg, 2)) : '' ?>
            </td>
          <?php endif; ?>

          <!-- Sumatif -->
          <?php foreach ($sumatifMethods as $method): ?>
            <?php $val = $scores[$sid][$semester]['sumatif'][ucfirst($method)] ?? ''; ?>
            <td><?= $val !== '' ? esc(number_format((float)$val, 2)) : '' ?></td>
          <?php endforeach; ?>
          <?php if ($totalSumCols > 0): ?>
            <?php $savg = $scores[$sid][$semester]['sumatif_avg'] ?? ''; ?>
            <td class="bg-warning-subtle fw-bold">
              <?= $savg !== '' ? esc(number_format((float)$savg, 2)) : '' ?>
            </td>
          <?php endif; ?>

          <!-- Rapor -->
          <td class="bg-info-subtle fw-bold">
            <?= $scores[$sid][$semester]['rapor'] !== null ? number_format((float)$scores[$sid][$semester]['rapor'], 2) : '' ?>
          </td>

          <!-- Final -->
          <?php if ($semester == 2 && $hasFinal): ?>
            <td class="bg-danger-subtle fw-bold">
              <?= $scores[$sid][$semester]['final'] ?? '' ?>
            </td>
          <?php endif; ?>

          <!-- Erapor -->
          <?php $erapor = $scores[$sid][$semester]['erapor'] ?? null; ?>
          <?php $eraporDesc = trim((string) ($scores[$sid][$semester]['erapor_desc'] ?? '')); ?>
          <td class="table-success fw-bold text-center">
            <?php if ($erapor !== null): ?>
              <?= number_format((float)$erapor, 2) ?>
            <?php else: ?>
              <span class="text-muted small fst-italic">belum</span>
            <?php endif; ?>
          </td>
          <td class="table-success text-start" style="min-width: 240px; max-width: 380px; white-space: normal; font-size: 0.85rem;">
            <?php if ($eraporDesc !== ''): ?>
              <?= nl2br(esc($eraporDesc)) ?>
            <?php else: ?>
              <span class="text-muted small fst-italic">belum</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<style>
.grades-manage-table th:nth-child(1),
.grades-manage-table td:nth-child(1),
.grades-manage-table th:nth-child(2),
.grades-manage-table td:nth-child(2) {
  position: sticky;
  background: #fff;
  z-index: 2;
}
.grades-manage-table th:nth-child(1),
.grades-manage-table td:nth-child(1) { left: 0; min-width: 35px; }
.grades-manage-table th:nth-child(2),
.grades-manage-table td:nth-child(2) { left: 35px; min-width: 140px; text-align: left !important; border-right: 2px solid #dee2e6; }
.grades-manage-table thead th { background: #f8f9fa; z-index: 3; }
@media (max-width: 576px) {
  .grades-manage-table { font-size: 0.75rem; }
  .grades-manage-table th, .grades-manage-table td { padding: 0.35rem 0.4rem; }
}
</style>

<?= $this->endSection() ?>
