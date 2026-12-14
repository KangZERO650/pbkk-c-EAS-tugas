<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="mb-4">
    <h4 class="fw-bold mb-1" style="color: #123B72;">Pengaturan &amp; Profil Admin</h4>
    <p class="small text-muted mb-0">Kelola profil Super Admin dan tinjau konfigurasi sistem TIKETIN.</p>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm p-4" style="border-radius: 16px;">
            <h6 class="fw-bold mb-3" style="color: #123B72;">Profil Super Admin</h6>
            <form method="post" action="<?= site_url('admin/settings') ?>">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama</label>
                    <input type="text" name="name" value="<?= esc((string) old('name', $adminUser['name'] ?? '')) ?>" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" value="<?= esc((string) old('email', $adminUser['email'] ?? '')) ?>" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nomor HP</label>
                    <input type="text" name="phone" value="<?= esc((string) old('phone', $adminUser['phone'] ?? '')) ?>" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Password Baru <span class="text-muted fw-normal">(opsional)</span></label>
                    <input type="password" name="new_password" class="form-control" placeholder="Minimal 8 karakter jika ingin ganti">
                </div>
                <button type="submit" class="btn btn-secondary-custom px-4">Simpan Pengaturan</button>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm p-4" style="border-radius: 16px;">
            <h6 class="fw-bold mb-3" style="color: #123B72;">Ringkasan Konfigurasi Sistem</h6>
            <dl class="row small mb-0">
                <dt class="col-5 text-muted">Environment</dt>
                <dd class="col-7 fw-semibold"><?= esc($appConfig['environment']) ?></dd>
                <dt class="col-5 text-muted">Base URL</dt>
                <dd class="col-7 text-break"><?= esc($appConfig['base_url']) ?></dd>
                <dt class="col-5 text-muted">Timezone</dt>
                <dd class="col-7"><?= esc($appConfig['timezone']) ?></dd>
                <dt class="col-5 text-muted">Database Driver</dt>
                <dd class="col-7"><span class="badge bg-primary-subtle text-primary"><?= esc($appConfig['db_driver']) ?></span></dd>
                <dt class="col-5 text-muted">Batas Bayar</dt>
                <dd class="col-7"><?= esc((string) $appConfig['booking_expiry']) ?> menit</dd>
                <dt class="col-5 text-muted">Biaya Admin</dt>
                <dd class="col-7">Rp<?= number_format((int) $appConfig['admin_fee'], 0, ',', '.') ?></dd>
            </dl>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
