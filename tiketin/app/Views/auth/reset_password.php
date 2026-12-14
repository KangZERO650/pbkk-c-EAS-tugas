<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <div class="card border-0 shadow-sm p-4 p-md-5" style="border-radius: 18px;">
                    <div class="text-center mb-4">
                        <span class="brand-mark d-inline-flex align-items-center justify-content-center mb-3" style="width: 48px; height: 48px; font-size: 1.4rem;">
                            <i class="bi bi-shield-lock-fill"></i>
                        </span>
                        <h3 class="fw-bold mb-1" style="color: #123B72;">Atur Password Baru</h3>
                        <p class="small text-muted mb-0">Akun: <strong><?= esc((string) ($email ?? '')) ?></strong></p>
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
                            <label for="password" class="form-label small fw-semibold">Password Baru</label>
                            <input type="password" id="password" name="password" class="form-control" placeholder="Minimal 8 karakter" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label for="password_confirm" class="form-label small fw-semibold">Konfirmasi Password Baru</label>
                            <input type="password" id="password_confirm" name="password_confirm" class="form-control" placeholder="Ulangi password baru" required>
                        </div>
                        <button type="submit" class="btn btn-secondary-custom w-100 py-2">
                            Simpan Password Baru
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
