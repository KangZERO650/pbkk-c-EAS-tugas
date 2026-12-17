<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
$isEdit = $mode === 'edit' && $userRecord !== null;
$action = $isEdit ? site_url('admin/users/' . $userRecord['id']) : site_url('admin/users');
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold text-ink mb-1"><?= $isEdit ? 'Edit pengguna' : 'Tambah pengguna baru' ?></h2>
        <p class="small text-ink-muted mb-0">Lengkapi informasi akun dan hak akses role RBAC.</p>
    </div>
    <a href="<?= site_url('admin/users') ?>" class="btn btn-ink-outline btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="surface-panel p-4" style="max-width: 680px;">
    <form method="post" action="<?= $action ?>">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-semibold text-ink">Nama lengkap</label>
                <input type="text" name="name" value="<?= esc((string) old('name', $userRecord['name'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold text-ink">Email</label>
                <input type="email" name="email" value="<?= esc((string) old('email', $userRecord['email'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold text-ink">Nomor HP</label>
                <input type="tel"
                       name="phone"
                       inputmode="tel"
                       maxlength="20"
                       pattern="<?= esc(\App\Validation\PhoneRules::HTML_PATTERN) ?>"
                       title="Gunakan format internasional (+62 81234567890) atau format Indonesia (081234567890)"
                       value="<?= esc((string) old('phone', $userRecord['phone'] ?? '')) ?>"
                       class="form-control tabular-nums"
                       placeholder="081234567890 atau +62 81234567890">
                <div class="form-text text-ink-muted">Format: 08xxxxxxxxxx atau +62 8xxxxxxxxxx</div>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold text-ink">Role</label>
                <select name="role_id" class="form-select" required>
                    <option value="">-- Pilih role --</option>
                    <?php $selectedRole = (string) old('role_id', (string) ($userRecord['role_id'] ?? '')); ?>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= esc((string) $r['id']) ?>" <?= $selectedRole === (string) $r['id'] ? 'selected' : '' ?>>
                            <?= esc($r['role_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold text-ink">Status akun</label>
                <?php $selectedStatus = (string) old('status', $userRecord['status'] ?? 'active'); ?>
                <select name="status" class="form-select" required>
                    <option value="active" <?= $selectedStatus === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $selectedStatus === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold text-ink">
                    Password <?= $isEdit ? '<span class="text-ink-muted fw-normal">(kosongkan jika tidak diubah)</span>' : '' ?>
                </label>
                <input type="password" name="password" class="form-control" placeholder="Minimal 8 karakter" <?= $isEdit ? '' : 'required' ?>>
            </div>
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-hanko px-4">
                <i class="bi bi-save me-1"></i> <?= $isEdit ? 'Simpan perubahan' : 'Buat akun' ?>
            </button>
            <a href="<?= site_url('admin/users') ?>" class="btn btn-ink-outline">Batal</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
