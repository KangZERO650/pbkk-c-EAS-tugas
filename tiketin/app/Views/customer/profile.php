<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <span class="section-eyebrow">Pengaturan Akun</span>
                <h2 class="section-title mb-0">Profil Saya</h2>
            </div>
            <a href="<?= site_url('customer/dashboard') ?>" class="btn btn-outline-primary-custom btn-sm px-3">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
            </a>
        </div>

        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= esc((string) session()->getFlashdata('success')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= esc((string) session()->getFlashdata('error')) ?>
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
                <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 16px;">
                    <h5 class="fw-bold mb-3" style="color: #123B72;">Data Akun</h5>
                    <form method="post" action="<?= site_url('customer/profile') ?>">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Lengkap</label>
                            <input type="text" name="name" value="<?= esc((string) old('name', $profile['name'] ?? '')) ?>" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Email</label>
                            <input type="email" name="email" value="<?= esc((string) old('email', $profile['email'] ?? '')) ?>" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nomor HP</label>
                            <input type="text" name="phone" value="<?= esc((string) old('phone', $profile['phone'] ?? '')) ?>" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Role</label>
                            <input type="text" value="<?= esc((string) ($profile['role_name'] ?? '')) ?>" class="form-control bg-light" readonly>
                        </div>
                        <button type="submit" class="btn btn-secondary-custom px-4">Simpan Perubahan</button>
                    </form>
                </div>

                <div class="card border-0 shadow-sm p-4" style="border-radius: 16px;">
                    <h5 class="fw-bold mb-3" style="color: #123B72;">Ubah Password</h5>
                    <form method="post" action="<?= site_url('customer/profile/password') ?>">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Password Saat Ini</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Password Baru</label>
                            <input type="password" name="new_password" class="form-control" placeholder="Minimal 8 karakter" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Konfirmasi Password Baru</label>
                            <input type="password" name="new_password_confirm" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-outline-primary-custom px-4">Perbarui Password</button>
                    </form>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: 16px;">
                    <h5 class="fw-bold mb-3" style="color: #123B72;">Riwayat Aktivitas Akun</h5>
                    <?php if ($activities === []): ?>
                        <p class="small text-muted mb-0">Belum ada riwayat aktivitas.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Waktu</th>
                                        <th>Aktivitas</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($activities as $act): ?>
                                        <tr>
                                            <td class="small text-muted text-nowrap"><?= esc((string) $act['created_at']) ?></td>
                                            <td class="small fw-semibold"><?= esc($act['activity']) ?></td>
                                            <td class="small text-muted"><?= esc((string) $act['description']) ?></td>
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
