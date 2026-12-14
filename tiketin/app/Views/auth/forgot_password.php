<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <div class="card border-0 shadow-sm p-4 p-md-5" style="border-radius: 18px;">
                    <div class="text-center mb-4">
                        <span class="brand-mark d-inline-flex align-items-center justify-content-center mb-3" style="width: 48px; height: 48px; font-size: 1.4rem;">
                            <i class="bi bi-key-fill"></i>
                        </span>
                        <h3 class="fw-bold mb-1" style="color: #123B72;">Lupa Password</h3>
                        <p class="small text-muted mb-0">Masukkan email terdaftar untuk mendapatkan tautan reset password.</p>
                    </div>

                    <?php if (session()->getFlashdata('success')): ?>
                        <div class="alert alert-success small"><?= esc((string) session()->getFlashdata('success')) ?></div>
                    <?php endif; ?>
                    <?php if (session()->getFlashdata('dev_reset_url')): ?>
                        <div class="alert alert-warning small">
                            <div class="fw-semibold mb-1"><i class="bi bi-wrench-adjustable me-1"></i> Dev Preview Tautan Reset:</div>
                            <a href="<?= esc((string) session()->getFlashdata('dev_reset_url')) ?>" class="text-break">
                                <?= esc((string) session()->getFlashdata('dev_reset_url')) ?>
                            </a>
                        </div>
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

                    <form method="post" action="<?= site_url('forgot-password') ?>">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">Email Terdaftar</label>
                            <input type="email" id="email" name="email" value="<?= esc((string) old('email')) ?>" class="form-control" placeholder="nama@email.com" required autofocus>
                        </div>
                        <button type="submit" class="btn btn-secondary-custom w-100 py-2">
                            Kirim Tautan Reset
                        </button>
                    </form>

                    <div class="text-center mt-4 small">
                        <a href="<?= site_url('login') ?>" class="text-decoration-none link-secondary-custom">
                            <i class="bi bi-arrow-left me-1"></i> Kembali ke halaman Masuk
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
