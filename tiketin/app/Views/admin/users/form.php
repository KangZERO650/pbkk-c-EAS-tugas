<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
$isEdit = $mode === 'edit' && $userRecord !== null;
$action = $isEdit ? site_url('admin/users/' . $userRecord['id']) : site_url('admin/users');
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: #123B72;"><?= $isEdit ? 'Edit Pengguna' : 'Tambah Pengguna Baru' ?></h4>
        <p class="small text-muted mb-0">Lengkapi informasi akun dan hak akses role RBAC.</p>
    </div>
    <a href="<?= site_url('admin/users') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="card border-0 shadow-sm p-4" style="max-width: 680px; border-radius: 16px;">
    <form method="post" action="<?= $action ?>">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Nama Lengkap</label>
                <input type="text" name="name" value="<?= esc((string) old('name', $userRecord['name'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Email</label>
                <input type="email" name="email" value="<?= esc((string) old('email', $userRecord['email'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Nomor HP</label>
                <input type="text" name="phone" value="<?= esc((string) old('phone', $userRecord['phone'] ?? '')) ?>" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Role</label>
                <select name="role_id" class="form-select" required>
                    <option value="">-- Pilih Role --</option>
                    <?php $selectedRole = (string) old('role_id', (string) ($userRecord['role_id'] ?? '')); ?>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= esc((string) $r['id']) ?>" <?= $selectedRole === (string) $r['id'] ? 'selected' : '' ?>>
                            <?= esc($r['role_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Status Akun</label>
                <?php $selectedStatus = (string) old('status', $userRecord['status'] ?? 'active'); ?>
                <select name="status" class="form-select" required>
                    <option value="active" <?= $selectedStatus === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $selectedStatus === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">
                    Password <?= $isEdit ? '<span class="text-muted fw-normal">(kosongkan jika tidak diubah)</span>' : '' ?>
                </label>
                <input type="password" name="password" class="form-control" placeholder="Minimal 8 karakter" <?= $isEdit ? '' : 'required' ?>>
            </div>
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-secondary-custom px-4">
                <i class="bi bi-save me-1"></i> <?= $isEdit ? 'Simpan Perubahan' : 'Buat Akun' ?>
            </button>
            <a href="<?= site_url('admin/users') ?>" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
