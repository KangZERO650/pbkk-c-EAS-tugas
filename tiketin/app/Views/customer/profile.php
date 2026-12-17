<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
            <div>
                <h1 class="section-title mb-1">Profil saya</h1>
                <p class="section-lead mb-0">Kelola informasi akun, keamanan password, dan pantau log aktivitas.</p>
            </div>
            <a href="<?= site_url('customer/dashboard') ?>" class="btn btn-ink-outline btn-sm px-3 align-self-start align-self-sm-center">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke dashboard
            </a>
        </div>

        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?= esc((string) session()->getFlashdata('success')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc((string) session()->getFlashdata('error')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>
        <?php if (is_array(session()->getFlashdata('errors'))): ?>
            <div class="alert alert-danger small">
                <ul class="mb-0 ps-3">
                    <?php foreach (session()->getFlashdata('errors') as $err): ?>
                        <li><?= esc((string) $err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="surface-panel p-4 mb-4">
                    <h2 class="h5 fw-bold text-ink mb-3">Data akun</h2>
                    <form method="post" action="<?= site_url('customer/profile') ?>">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-ink">Nama lengkap</label>
                            <input type="text" name="name" value="<?= esc((string) old('name', $profile['name'] ?? '')) ?>" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-ink">Email</label>
                            <input type="email" name="email" value="<?= esc((string) old('email', $profile['email'] ?? '')) ?>" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-ink">Nomor HP</label>
                            <input type="tel"
                                   name="phone"
                                   inputmode="tel"
                                   maxlength="20"
                                   pattern="<?= esc(\App\Validation\PhoneRules::HTML_PATTERN) ?>"
                                   title="Gunakan format internasional (+62 81234567890) atau format Indonesia (081234567890)"
                                   value="<?= esc((string) old('phone', $profile['phone'] ?? '')) ?>"
                                   class="form-control tabular-nums"
                                   placeholder="081234567890 atau +62 81234567890">
                            <div class="form-text text-ink-muted">Format: 08xxxxxxxxxx atau +62 8xxxxxxxxxx</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-ink">Peran akun</label>
                            <input type="text" value="<?= esc((string) ($profile['role_name'] ?? '')) ?>" class="form-control" style="background: var(--paper);" readonly>
                        </div>
                        <button type="submit" class="btn btn-hanko px-4">Simpan perubahan</button>
                    </form>
                </div>

                <div class="surface-panel p-4">
                    <h2 class="h5 fw-bold text-ink mb-3">Ubah password</h2>
                    <form method="post" action="<?= site_url('customer/profile/password') ?>">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-ink">Password saat ini</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-ink">Password baru</label>
                            <input type="password" name="new_password" class="form-control" placeholder="Minimal 8 karakter" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-ink">Konfirmasi password baru</label>
                            <input type="password" name="new_password_confirm" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-ink-outline px-4">Perbarui password</button>
                    </form>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="surface-panel p-4 h-100">
                    <h2 class="h5 fw-bold text-ink mb-3">Riwayat aktivitas akun</h2>
                    <?php if ($activities === []): ?>
                        <p class="small text-ink-muted mb-0">Belum ada riwayat aktivitas.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Waktu</th>
                                        <th>Aktivitas</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($activities as $act): ?>
                                        <tr>
                                            <td class="small text-ink-muted text-nowrap tabular-nums"><?= esc((string) $act['created_at']) ?></td>
                                            <td class="small fw-semibold text-ink"><?= esc($act['activity']) ?></td>
                                            <td class="small text-ink-muted"><?= esc((string) $act['description']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
