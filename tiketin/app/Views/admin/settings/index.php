<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="mb-4">
    <h2 class="h4 fw-bold text-ink mb-1">Pengaturan dan profil admin</h2>
    <p class="small text-ink-muted mb-0">Kelola profil Super Admin dan tinjau konfigurasi sistem TIKETIN.</p>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="surface-panel p-4">
            <h3 class="h6 fw-bold text-ink mb-3">Profil Super Admin</h3>
            <form method="post" action="<?= site_url('admin/settings') ?>">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-ink">Nama</label>
                    <input type="text" name="name" value="<?= esc((string) old('name', $adminUser['name'] ?? '')) ?>" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-ink">Email</label>
                    <input type="email" name="email" value="<?= esc((string) old('email', $adminUser['email'] ?? '')) ?>" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-ink">Nomor HP</label>
                    <input type="tel"
                           name="phone"
                           inputmode="tel"
                           maxlength="20"
                           pattern="<?= esc(\App\Validation\PhoneRules::HTML_PATTERN) ?>"
                           title="Gunakan format internasional (+62 81234567890) atau format Indonesia (081234567890)"
                           value="<?= esc((string) old('phone', $adminUser['phone'] ?? '')) ?>"
                           class="form-control tabular-nums"
                           placeholder="081234567890 atau +62 81234567890">
                    <div class="form-text text-ink-muted">Format: 08xxxxxxxxxx atau +62 8xxxxxxxxxx</div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-ink">Password baru <span class="text-ink-muted fw-normal">(opsional)</span></label>
                    <input type="password" name="new_password" class="form-control" placeholder="Minimal 8 karakter jika ingin ganti">
                </div>
                <button type="submit" class="btn btn-hanko px-4">Simpan pengaturan</button>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="surface-panel p-4">
            <h3 class="h6 fw-bold text-ink mb-3">Ringkasan konfigurasi sistem</h3>
            <dl class="row small mb-0">
                <dt class="col-5 text-ink-muted">Environment</dt>
                <dd class="col-7 fw-semibold text-ink"><?= esc($appConfig['environment']) ?></dd>
                <dt class="col-5 text-ink-muted">Base URL</dt>
                <dd class="col-7 text-break text-ink"><?= esc($appConfig['base_url']) ?></dd>
                <dt class="col-5 text-ink-muted">Timezone</dt>
                <dd class="col-7 text-ink"><?= esc($appConfig['timezone']) ?></dd>
                <dt class="col-5 text-ink-muted">Database driver</dt>
                <dd class="col-7"><span class="badge-chip"><?= esc($appConfig['db_driver']) ?></span></dd>
                <dt class="col-5 text-ink-muted">Batas bayar</dt>
                <dd class="col-7 tabular-nums text-ink"><?= esc((string) $appConfig['booking_expiry']) ?> menit</dd>
                <dt class="col-5 text-ink-muted">Biaya admin</dt>
                <dd class="col-7 tabular-nums text-ink">Rp<?= number_format((int) $appConfig['admin_fee'], 0, ',', '.') ?></dd>
            </dl>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
