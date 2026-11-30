<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<h2>✏️ Edit User</h2>

<div class="card shadow-sm">
  <div class="card-body">
    <form action="<?= base_url('admin/users/update/'.$user['id']) ?>" method="post">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label for="username" class="form-label">Username</label>
        <input type="text" class="form-control" name="username" id="username" value="<?= esc($user['username']) ?>" required>
      </div>

      <div class="mb-3">
        <label for="fullname" class="form-label">Nama Lengkap</label>
        <input type="text" class="form-control" name="fullname" id="fullname" value="<?= esc($user['fullname']) ?>" required>
      </div>

      <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email" class="form-control" name="email" id="email" value="<?= esc($user['email']) ?>" required>
      </div>

      <div class="mb-3">
        <label for="password" class="form-label">Password (kosongkan jika tidak diubah)</label>
        <input type="password" class="form-control" name="password" id="password">
      </div>

      <div class="mb-3">
        <label for="role_id" class="form-label">Role</label>
        <select class="form-select" name="role_id" id="role_id" required>
          <?php foreach ($roles as $id => $roleName): ?>
            <option value="<?= $id ?>" <?= $user['role_id'] == $id ? 'selected' : '' ?>>
              <?= $roleName ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <?php if (function_exists('is_school_swasta') && is_school_swasta()): ?>
      <?php 
        helper('finance');
        $currFRole = $user['finance_role'] ?? 'none';
        $isTargetRootAdmin = ((int)($user['id'] ?? 0) === 1);
        $canManageFinanceCreds = is_super_admin() || can_manage_finance_all();
      ?>
      <?php if ($isTargetRootAdmin): ?>
      <div class="mb-3 p-3 bg-light rounded-3 border">
        <label class="form-label fw-bold text-dark">
          <i class="bi bi-shield-lock-fill text-danger me-1"></i> Kewenangan Keuangan
        </label>
        <div>
          <span class="badge bg-danger py-2 px-3 fs-6">
            <i class="bi bi-check-circle-fill me-1"></i> Super Admin Utama (Akses Sistem & Keuangan Penuh)
          </span>
        </div>
        <input type="hidden" name="finance_role" value="full">
        <div class="form-text text-muted small mt-2">
          Akun Administrator Utama (Root) secara permanen memegang hak akses penuh ke seluruh modul sistem termasuk keuangan.
        </div>
      </div>
      <?php elseif ($canManageFinanceCreds): ?>
      <div class="mb-3 p-3 bg-light rounded-3 border" id="group_finance_role">
        <label for="finance_role" class="form-label fw-bold text-dark">
          <i class="bi bi-wallet2 text-success me-1"></i> Kewenangan Keuangan (Khusus Sekolah Swasta)
        </label>
        <select class="form-select" name="finance_role" id="finance_role">
          <option value="none" <?= $currFRole === 'none' ? 'selected' : '' ?>>Bukan Pengelola Keuangan (Tidak Ada Akses Keuangan - Default Admin Teknis & Staf Reguler)</option>
          <option value="full" <?= $currFRole === 'full' ? 'selected' : '' ?>>1. Staf Utama / Admin Keuangan (Akses Penuh Seluruh Modul Keuangan)</option>
          <option value="bulanan" <?= $currFRole === 'bulanan' ? 'selected' : '' ?>>2. Staf Kedua (Kasir Khusus Pembayaran Bulanan / SPP)</option>
          <option value="bebas" <?= $currFRole === 'bebas' ? 'selected' : '' ?>>3. Staf Ketiga (Kasir Khusus Pembayaran Bebas / Non-SPP)</option>
          <option value="readonly" <?= $currFRole === 'readonly' ? 'selected' : '' ?>>4. Staf Yayasan / Auditor (Hanya Lihat - Read Only)</option>
        </select>
        <div class="form-text text-muted small mt-2">
          <i class="bi bi-shield-exclamation text-warning me-1"></i><strong>Perlindungan Admin Ganda:</strong> Jika akun ini adalah <strong>Administrator</strong> untuk kebutuhan teknis/akademik/IT, pilih <em>"Bukan Pengelola Keuangan"</em> agar akun ini <strong>tidak dapat membuka atau memanipulasi</strong> data tagihan dan pembukuan keuangan sekolah.
        </div>
      </div>
      <?php else: ?>
      <div class="mb-3 p-3 bg-light rounded-3 border">
        <label class="form-label fw-bold text-dark">
          <i class="bi bi-wallet2 text-secondary me-1"></i> Kewenangan Keuangan
        </label>
        <div>
          <span class="badge bg-secondary py-2 px-3"><?= esc(finance_role_label($currFRole)) ?></span>
        </div>
        <div class="form-text text-muted small mt-1">
          Kewenangan keuangan hanya dapat dikonfigurasi oleh Super Admin Utama atau Staf Utama Keuangan.
        </div>
      </div>
      <?php endif; ?>
      <?php endif; ?>


      <button type="submit" class="btn btn-success">💾 Update</button>
      <a href="<?= base_url('admin/users') ?>" class="btn btn-secondary">↩️ Kembali</a>
    </form>
  </div>
</div>

<?= $this->endSection() ?>
