<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <div class="auth-card p-4 p-md-5">
                    <div class="text-center mb-4">
                        <span class="brand-mark d-inline-flex align-items-center justify-content-center mb-3" style="width: 44px; height: 44px; font-size: 1.25rem;" aria-hidden="true">
                            <i class="bi bi-person-plus-fill"></i>
                        </span>
                        <h1 class="h3 fw-bold text-ink mb-1">Daftar akun pelanggan</h1>
                        <p class="small text-ink-muted mb-0">Buat akun untuk memesan tiket acara dan mengunduh e-ticket QR.</p>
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
                            <label for="name" class="form-label small fw-semibold text-ink">Nama lengkap</label>
                            <input type="text" id="name" name="name" value="<?= esc((string) old('name')) ?>" class="form-control" placeholder="Nama lengkap Anda" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold text-ink">Email</label>
                            <input type="email" id="email" name="email" value="<?= esc((string) old('email')) ?>" class="form-control" placeholder="nama@email.com" required>
                        </div>
                        <div class="mb-3">
                            <label for="phone" class="form-label small fw-semibold text-ink">Nomor HP <span class="text-ink-muted fw-normal">(opsional)</span></label>
                            <input type="tel"
                                   id="phone"
                                   name="phone"
                                   inputmode="tel"
                                   maxlength="20"
                                   pattern="<?= esc(\App\Validation\PhoneRules::HTML_PATTERN) ?>"
                                   title="Gunakan format internasional (+62 81234567890) atau format Indonesia (081234567890)"
                                   value="<?= esc((string) old('phone')) ?>"
                                   class="form-control tabular-nums"
                                   placeholder="081234567890 atau +62 81234567890">
                            <div class="form-text text-ink-muted">Format: 08xxxxxxxxxx atau +62 8xxxxxxxxxx</div>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label small fw-semibold text-ink">Password</label>
                            <input type="password" id="password" name="password" class="form-control" placeholder="Minimal 8 karakter" required>
                        </div>
                        <div class="mb-3">
                            <label for="password_confirm" class="form-label small fw-semibold text-ink">Konfirmasi password</label>
                            <input type="password" id="password_confirm" name="password_confirm" class="form-control" placeholder="Ulangi password" required>
                        </div>
                        <button type="submit" class="btn btn-hanko w-100 py-2 mt-2">
                            Daftar sekarang
                        </button>
                    </form>

                    <div class="text-center mt-4 small text-ink-muted">
                        Sudah punya akun?
                        <a href="<?= site_url('login') ?>" class="link-action">Masuk di sini</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
