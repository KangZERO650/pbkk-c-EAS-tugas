<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <div class="auth-card p-4 p-md-5">
                    <div class="text-center mb-4">
                        <span class="brand-mark d-inline-flex align-items-center justify-content-center mb-3" style="width: 44px; height: 44px; font-size: 1.25rem;" aria-hidden="true">
                            <i class="bi bi-shield-lock-fill"></i>
                        </span>
                        <h1 class="h3 fw-bold text-ink mb-1">Atur Password Baru</h1>
                        <p class="small text-ink-muted mb-0">Akun: <strong class="text-ink"><?= esc((string) ($email ?? '')) ?></strong></p>
                    </div>

                    <?php if (is_array(session()->getFlashdata('errors'))): ?>
                        <div class="alert alert-danger small">
                            <ul class="mb-0 ps-3">
                                <?php foreach (session()->getFlashdata('errors') as $err): ?>
                                    <li><?= esc((string) $err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= site_url('reset-password') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="token" value="<?= esc((string) ($token ?? '')) ?>">
                        <div class="mb-3">
                            <label for="password" class="form-label small fw-semibold text-ink">Password baru</label>
                            <input type="password" id="password" name="password" class="form-control" placeholder="Minimal 8 karakter" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label for="password_confirm" class="form-label small fw-semibold text-ink">Konfirmasi password baru</label>
                            <input type="password" id="password_confirm" name="password_confirm" class="form-control" placeholder="Ulangi password baru" required>
                        </div>
                        <button type="submit" class="btn btn-hanko w-100 py-2">
                            Simpan password baru
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
