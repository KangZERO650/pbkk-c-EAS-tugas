<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <div class="auth-card p-4 p-md-5">
                    <div class="text-center mb-4">
                        <span class="brand-mark d-inline-flex align-items-center justify-content-center mb-3" style="width: 44px; height: 44px; font-size: 1.25rem;" aria-hidden="true">
                            <i class="bi bi-ticket-perforated-fill"></i>
                        </span>
                        <h1 class="h3 fw-bold text-ink mb-1">Masuk ke TIKETIN</h1>
                        <p class="small text-ink-muted mb-0">Akses pesanan, e-ticket QR Code, atau portal pengelola.</p>
                    </div>

                    <?php if (session()->getFlashdata('success')): ?>
                        <div class="alert alert-success small"><?= esc((string) session()->getFlashdata('success')) ?></div>
                    <?php endif; ?>
                    <?php if (session()->getFlashdata('error')): ?>
                        <div class="alert alert-danger small"><?= esc((string) session()->getFlashdata('error')) ?></div>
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

                    <form method="post" action="<?= site_url('auth/login') ?>">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold text-ink">Email</label>
                            <input type="email" id="email" name="email" value="<?= esc((string) old('email')) ?>" class="form-control" placeholder="nama@email.com" required autofocus>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <label for="password" class="form-label small fw-semibold text-ink mb-1">Password</label>
                                <a href="<?= site_url('forgot-password') ?>" class="link-action small">Lupa password?</a>
                            </div>
                            <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan password" required>
                        </div>
                        <button type="submit" class="btn btn-hanko w-100 py-2 mt-2">
                            Masuk
                        </button>
                    </form>

                    <div class="text-center mt-4 small text-ink-muted">
                        Belum punya akun?
                        <a href="<?= site_url('register') ?>" class="link-action">Daftar sekarang</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
