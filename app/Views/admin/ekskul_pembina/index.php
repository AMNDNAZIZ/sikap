<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="container-fluid">
    <div class="row mb-3">
        <div class="col-12">
            <h1 class="h3 mb-0 text-gray-800">Dashboard Pembina Ekskul</h1>
            <p class="text-muted">Tahun Ajaran: <?= $activeYear ? esc($activeYear['year']) : '-' ?></p>
        </div>
    </div>

    <?php if (session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= session()->getFlashdata('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php
    $renderEkskulCard = static function (array $e) {
        $ekskulId = (int) ($e['ekskul_id'] ?? $e['id']);
        ?>
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                <?= esc($e['kode'] ?? '-') ?>
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= esc($e['name']) ?>
                            </div>
                            <div class="mt-3">
                                <a href="<?= base_url('admin/ekskul-pembina/members/' . $ekskulId) ?>" class="btn btn-sm btn-info mb-1">
                                    <i class="fas fa-users"></i> Anggota
                                </a>
                                <a href="<?= base_url('admin/ekskul-pembina/jurnal/' . $ekskulId) ?>" class="btn btn-sm btn-success mb-1">
                                    <i class="fas fa-book"></i> Jurnal & Absen
                                </a>
                                <a href="<?= base_url('admin/ekskul-pembina/rekap/' . $ekskulId) ?>" class="btn btn-sm btn-primary mb-1">
                                    <i class="fas fa-clipboard-check"></i> Rekap Presensi
                                </a>
                                <a href="<?= base_url('admin/ekskul-pembina/nilai/' . $ekskulId) ?>" class="btn btn-sm btn-warning mb-1">
                                    <i class="fas fa-star"></i> Penilaian Akhir
                                </a>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-futbol fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    };
    ?>

    <?php if (!empty($myEkskuls)): ?>
        <?php if (!empty($isAdmin)): ?>
            <h6 class="fw-bold text-secondary mb-3">Ekstrakurikuler Ampuan Anda</h6>
        <?php endif; ?>
        <div class="row">
            <?php foreach ($myEkskuls as $e): ?>
                <?php $renderEkskulCard($e); ?>
            <?php endforeach; ?>
        </div>
    <?php elseif (empty($isAdmin)): ?>
        <div class="row">
            <div class="col-12">
                <div class="alert alert-info">
                    Anda belum ditugaskan sebagai pembina ekstrakurikuler pada tahun ajaran ini.
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($isAdmin)): ?>
        <?php
        $assignedIds = array_flip(array_map('intval', array_column($myEkskuls ?? [], 'ekskul_id')));
        $otherEkskuls = array_values(array_filter($allEkskuls ?? [], static function ($item) use ($assignedIds) {
            return !isset($assignedIds[(int) $item['id']]);
        }));
        ?>
        <?php if (!empty($otherEkskuls)): ?>
            <h6 class="fw-bold text-secondary mt-2 mb-3">Semua Ekstrakurikuler Aktif (Akses Admin)</h6>
            <div class="row">
                <?php foreach ($otherEkskuls as $e): ?>
                    <?php $renderEkskulCard($e); ?>
                <?php endforeach; ?>
            </div>
        <?php elseif (empty($myEkskuls)): ?>
            <div class="row">
                <div class="col-12">
                    <div class="alert alert-info">
                        Belum ada data ekstrakurikuler aktif. Silakan tambahkan di menu <a href="<?= base_url('admin/ekskul') ?>">Master Ekskul</a>.
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
