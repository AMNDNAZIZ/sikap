<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<h2>➕ Tambah User</h2>

<div class="card shadow-sm">
  <div class="card-body">
    <form action="<?= base_url('admin/users/store') ?>" method="post">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label for="username" class="form-label">Username</label>
        <input type="text" class="form-control" name="username" id="username" required>
      </div>

      <div class="mb-3">
        <label for="fullname" class="form-label">Nama Lengkap</label>
        <input type="text" class="form-control" name="fullname" id="fullname" required>
      </div>

      <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email" class="form-control" name="email" id="email" required>
      </div>

      <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <input type="password" class="form-control" name="password" id="password" required>
      </div>

      <div class="mb-3">
        <label for="role_id" class="form-label">Role</label>
        <select class="form-select" name="role_id" id="role_id" required>
          <?php foreach ($roles as $id => $roleName): ?>
            <option value="<?= $id ?>"><?= $roleName ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <?php if (function_exists('is_school_swasta') && is_school_swasta()): ?>
      <?php 
        helper('finance');
        $canManageFinanceCreds = is_super_admin() || can_manage_finance_all();
      ?>
      <?php if ($canManageFinanceCreds): ?>
      <div class="mb-3 p-3 bg-light rounded-3 border" id="group_finance_role">
        <label for="finance_role" class="form-label fw-bold text-dark">
          <i class="bi bi-wallet2 text-success me-1"></i> Kewenangan Keuangan (Khusus Sekolah Swasta)
        </label>
        <select class="form-select" name="finance_role" id="finance_role">
          <option value="none" selected>Bukan Pengelola Keuangan (Tidak Ada Akses Keuangan - Default Admin Teknis & Staf Reguler)</option>
          <option value="full">1. Staf Utama / Admin Keuangan (Akses Penuh Seluruh Modul Keuangan)</option>
          <option value="bulanan">2. Staf Kedua (Kasir Khusus Pembayaran Bulanan / SPP)</option>
          <option value="bebas">3. Staf Ketiga (Kasir Khusus Pembayaran Bebas / Non-SPP)</option>
          <option value="readonly">4. Staf Yayasan / Auditor (Hanya Lihat - Read Only)</option>
        </select>
        <div class="form-text text-muted small mt-2">
          <i class="bi bi-shield-exclamation text-warning me-1"></i><strong>Perlindungan Admin Ganda:</strong> Jika membuat akun role <strong>Administrator</strong> untuk staf teknis/akademik/IT, pastikan pilih <em>"Bukan Pengelola Keuangan"</em> agar akun tersebut <strong>tidak dapat mengakses</strong> modul atau transaksi keuangan sekolah. Hanya Super Admin atau Admin yang ditunjuk mengelola keuangan yang boleh diberi akses.
        </div>
      </div>
      <?php endif; ?>
      <?php endif; ?>


      <button type="submit" class="btn btn-success">💾 Simpan</button>
      <a href="<?= base_url('admin/users') ?>" class="btn btn-secondary">↩️ Kembali</a>
    </form>
  </div>
</div>

<?= $this->endSection() ?>
