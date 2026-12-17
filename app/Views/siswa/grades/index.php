<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="container-fluid p-0 pb-5">

  <!-- Header -->
  <div class="d-flex align-items-center gap-2 mb-3">
    <i class="bi bi-clipboard-data text-primary fs-5"></i>
    <h5 class="fw-bold mb-0">Nilai Saya</h5>
  </div>

  <?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
      <?= esc(session()->getFlashdata('error')) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <!-- Info siswa -->
  <div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2 px-3">
      <div class="d-flex flex-wrap gap-3 align-items-center">
        <div><span class="text-muted small">Siswa:</span> <span class="fw-semibold"><?= esc($student['name']) ?></span></div>
        <div><span class="text-muted small">Kelas:</span> <span class="badge bg-primary text-white fw-semibold px-2.5 py-1" style="color: #fff !important;"><?= esc($student['class_name']) ?></span></div>
        <div><span class="text-muted small">T.A.:</span> <span class="badge bg-secondary text-white fw-semibold px-2.5 py-1" style="color: #fff !important;"><?= esc($activeYear['year']) ?></span></div>
      </div>
    </div>
  </div>

  <!-- Tabs Semester -->
  <ul class="nav nav-tabs mb-3">
    <?php foreach ($semesters as $s): ?>
      <li class="nav-item">
        <a class="nav-link <?= $s == 1 ? 'active' : '' ?>" data-bs-toggle="tab" href="#sem<?= $s ?>">
          Semester <?= $s ?>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>

  <div class="tab-content">

    <?php foreach ($semesters as $s): ?>
      <?php
        $fCount = $maxFormatif[$s] ?? 0;
        $sCount = $maxSumatif[$s] ?? 0;
        $semPub = $publications[(string) $s] ?? null;
        $isRaporPublished = !empty($semPub['is_published']);
      ?>

      <div class="tab-pane fade <?= $s == 1 ? 'show active' : '' ?>" id="sem<?= $s ?>">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="<?= site_url("siswa/grades/pdf/{$student['id']}?semester={$s}") ?>"
               target="_blank"
               class="btn btn-danger btn-sm">⬇️ Download PDF Nilai Harian Sem <?= $s ?></a>

            <?php if ($isRaporPublished): ?>
              <a href="<?= site_url("siswa/grades/rapor/{$s}") ?>"
                 target="_blank"
                 class="btn btn-primary btn-sm shadow-sm">
                👁️ Lihat eRapor Semester <?= $s ?>
              </a>
              <a href="<?= site_url("siswa/grades/rapor-pdf/{$s}") ?>"
                 class="btn btn-success btn-sm shadow-sm">
                📄 Download eRapor PDF Sem <?= $s ?>
              </a>
            <?php else: ?>
              <span class="badge bg-light text-secondary border py-2 px-3">
                🔒 eRapor Resmi Semester <?= $s ?> Belum Diterbitkan Wali Kelas
              </span>
            <?php endif; ?>
          </div>

          <div class="d-flex flex-wrap align-items-center gap-3 small">
            <span class="d-inline-flex align-items-center gap-1">
              <span class="d-inline-block border rounded" style="width:16px;height:16px;background-color:#fff3cd;"></span>
              <span>Tidak ada penilaian</span>
            </span>
            <span class="d-inline-flex align-items-center gap-1">
              <span class="d-inline-block border rounded" style="width:16px;height:16px;background-color:#f8d7da;"></span>
              <span>Belum ada nilai</span>
            </span>
          </div>
        </div>

        <div class="table-responsive">
          <table class="table table-bordered align-middle grades-table">

            <!-- ===================== THEAD ======================= -->
            <thead class="table-light">

              <tr>
                <th rowspan="2" class="text-center align-middle" style="width: 40px;">#</th>
                <th rowspan="2" class="align-middle" style="min-width: 160px;">Mata Pelajaran</th>

                <?php if ($fCount > 0): ?>
                  <th colspan="<?= $fCount ?>" class="text-center">Formatif</th>
                  <th rowspan="2" class="text-center align-middle">Rerata F</th>
                <?php endif; ?>

                <?php if ($sCount > 0): ?>
                  <th colspan="<?= $sCount ?>" class="text-center">Sumatif</th>
                  <th rowspan="2" class="text-center align-middle">Rerata S</th>
                <?php endif; ?>

                <!-- NILAI AKHIR SISTEM -->
                <th rowspan="2" class="text-center align-middle" title="Nilai Akhir Acuan Sistem (Formatif + Sumatif)">Akhir</th>

                <?php if ($s == 2 && $hasFinal): ?>
                  <th rowspan="2" class="text-center align-middle">Final</th>
                <?php endif; ?>
              </tr>

              <tr>
                <?php for ($i = 1; $i <= $fCount; $i++): ?>
                  <th class="text-center" style="min-width: 38px;"><?= $i ?></th>
                <?php endfor; ?>

                <?php for ($i = 1; $i <= $sCount; $i++): ?>
                  <th class="text-center" style="min-width: 38px;"><?= $i ?></th>
                <?php endfor; ?>
              </tr>
            </thead>

            <!-- ===================== TBODY ======================= -->
            <tbody>
              <?php $no = 1; foreach ($grades[$s] ?? [] as $row): ?>
                <tr>
                  <td class="text-center"><?= $no++ ?></td>
                  <td class="fw-semibold"><?= esc($row['subject']) ?></td>

                  <!-- FORMATIF -->
                  <?php for ($i = 0; $i < $fCount; $i++): ?>
                    <?php
                      $fItem = $row['formatif'][$i] ?? null;
                      $hasScore = ($fItem !== null && $fItem['score'] !== null && $fItem['score'] !== '');
                      if ($hasScore) {
                          $typeStr = !empty($fItem['type']) ? ' (' . ucfirst($fItem['type']) . ')' : '';
                          $fTitle = esc(($fItem['material_title'] ?: 'Materi') . $typeStr);
                          $cellClass = 'text-center';
                      } elseif ($fItem !== null) {
                          $typeStr = !empty($fItem['type']) ? ' (' . ucfirst($fItem['type']) . ')' : '';
                          $fTitle = esc(($fItem['material_title'] ?: 'Materi') . $typeStr . ' - Belum ada nilai');
                          $cellClass = 'text-center cell-missing-score';
                      } else {
                          $fTitle = 'Tidak ada penilaian';
                          $cellClass = 'text-center cell-no-assessment';
                      }
                    ?>
                    <td class="<?= $cellClass ?>" title="<?= $fTitle ?>">
                      <?php if ($hasScore): ?>
                        <?= is_numeric($fItem['score']) ? ((float)$fItem['score'] == (int)$fItem['score'] ? (int)$fItem['score'] : number_format((float)$fItem['score'], 1, ',', '.')) : esc($fItem['score']) ?>
                      <?php else: ?>
                        <span>-</span>
                      <?php endif; ?>
                    </td>
                  <?php endfor; ?>

                  <!-- RATA-RATA FORMATIF -->
                  <?php if ($fCount > 0): ?>
                    <td class="text-center fw-bold">
                      <?= $row['avg_formatif'] !== null 
                            ? number_format($row['avg_formatif'], 2, ',', '.') 
                            : '-' ?>
                    </td>
                  <?php endif; ?>

                  <!-- SUMATIF -->
                  <?php for ($i = 0; $i < $sCount; $i++): ?>
                    <?php
                      $sItem = $row['sumatif'][$i] ?? null;
                      $hasScoreS = ($sItem !== null && $sItem['score'] !== null && $sItem['score'] !== '');
                      if ($hasScoreS) {
                          $typeStr = !empty($sItem['type']) ? ' (' . ucfirst($sItem['type']) . ')' : '';
                          $sTitle = esc('Sumatif' . $typeStr);
                          $sCellClass = 'text-center';
                      } elseif ($sItem !== null) {
                          $typeStr = !empty($sItem['type']) ? ' (' . ucfirst($sItem['type']) . ')' : '';
                          $sTitle = esc('Sumatif' . $typeStr . ' - Belum ada nilai');
                          $sCellClass = 'text-center cell-missing-score';
                      } else {
                          $sTitle = 'Tidak ada penilaian';
                          $sCellClass = 'text-center cell-no-assessment';
                      }
                    ?>
                    <td class="<?= $sCellClass ?>" title="<?= $sTitle ?>">
                      <?php if ($hasScoreS): ?>
                        <?= is_numeric($sItem['score']) ? ((float)$sItem['score'] == (int)$sItem['score'] ? (int)$sItem['score'] : number_format((float)$sItem['score'], 1, ',', '.')) : esc($sItem['score']) ?>
                      <?php else: ?>
                        <span>-</span>
                      <?php endif; ?>
                    </td>
                  <?php endfor; ?>

                  <!-- RATA-RATA SUMATIF -->
                  <?php if ($sCount > 0): ?>
                    <td class="text-center fw-bold">
                      <?= $row['avg_sumatif'] !== null 
                            ? number_format($row['avg_sumatif'], 2, ',', '.') 
                            : '-' ?>
                    </td>
                  <?php endif; ?>

                  <!-- NILAI AKHIR SISTEM -->
                  <td class="text-center fw-bold">
                    <?php if ($row['nilai_akhir'] !== null): ?>
                      <?= number_format($row['nilai_akhir'], 2, ',', '.') ?>
                    <?php else: ?>
                      <span class="text-muted">-</span>
                    <?php endif; ?>
                  </td>

                  <!-- FINAL (Semester 2) -->
                  <?php if ($s == 2 && $hasFinal): ?>
                    <td class="text-center">
                      <?= $row['final'] !== null ? number_format((float)$row['final'], 2, ',', '.') : '-' ?>
                    </td>
                  <?php endif; ?>
                </tr>
              <?php endforeach; ?>
            </tbody>

          </table>
        </div>

      </div>
    <?php endforeach; ?>

  </div>
</div>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<style>
/* Sticky kolom pertama (No) dan kedua (Mapel) di tabel nilai */
.grades-table th:nth-child(1),
.grades-table td:nth-child(1),
.grades-table th:nth-child(2),
.grades-table td:nth-child(2) {
  position: sticky;
  background: #fff;
  z-index: 2;
}
.grades-table th:nth-child(1),
.grades-table td:nth-child(1) { left: 0; min-width: 32px; }
.grades-table th:nth-child(2),
.grades-table td:nth-child(2) { left: 32px; min-width: 100px; border-right: 2px solid #dee2e6; }
.grades-table thead th { background: #f8f9fa; z-index: 3; }
.grades-table td.cell-no-assessment {
  background-color: #fff3cd !important;
  color: #664d03;
}
.grades-table td.cell-missing-score {
  background-color: #f8d7da !important;
  color: #842029;
  font-weight: 600;
}
@media (max-width: 576px) {
  .grades-table { font-size: 0.72rem; }
  .grades-table th, .grades-table td { padding: 0.25rem 0.35rem; }
}
</style>
<?= $this->endSection() ?>
