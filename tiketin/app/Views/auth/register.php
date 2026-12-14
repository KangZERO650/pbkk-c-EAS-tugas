<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <div class="card border-0 shadow-sm p-4 p-md-5" style="border-radius: 18px;">
                    <div class="text-center mb-4">
                        <span class="brand-mark d-inline-flex align-items-center justify-content-center mb-3" style="width: 48px; height: 48px; font-size: 1.4rem;">
                            <i class="bi bi-person-plus-fill"></i>
                        </span>
                        <h3 class="fw-bold mb-1" style="color: #123B72;">Daftar Akun Customer</h3>
                        <p class="small text-muted mb-0">Buat akun untuk memesan tiket acara dan mengunduh e-ticket QR.</p>
                    </div>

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

                    <form method="post" action="<?= site_url('auth/register') ?>">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label for="name" class="form-label small fw-semibold">Nama Lengkap</label>
                            <input type="text" id="name" name="name" value="<?= esc((string) old('name')) ?>" class="form-control" placeholder="Nama lengkap Anda" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">Email</label>
                            <input type="email" id="email" name="email" value="<?= esc((string) old('email')) ?>" class="form-control" placeholder="nama@email.com" required>
                        </div>
                        <div class="mb-3">
                            <label for="phone" class="form-label small fw-semibold">Nomor HP <span class="text-muted fw-normal">(opsional)</span></label>
                            <input type="text" id="phone" name="phone" value="<?= esc((string) old('phone')) ?>" class="form-control" placeholder="08xxxxxxxxxx">
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label small fw-semibold">Password</label>
                            <input type="password" id="password" name="password" class="form-control" placeholder="Minimal 8 karakter" required>
                        </div>
                        <div class="mb-3">
                            <label for="password_confirm" class="form-label small fw-semibold">Konfirmasi Password</label>
                            <input type="password" id="password_confirm" name="password_confirm" class="form-control" placeholder="Ulangi password" required>
                        </div>
                        <button type="submit" class="btn btn-secondary-custom w-100 py-2 mt-2">
                            <i class="bi bi-check2-circle me-1"></i> Daftar Sekarang
                        </button>
                    </form>

                    <div class="text-center mt-4 small text-muted">
                        Sudah punya akun?
                        <a href="<?= site_url('login') ?>" class="fw-semibold text-decoration-none link-secondary-custom">Masuk di sini</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
