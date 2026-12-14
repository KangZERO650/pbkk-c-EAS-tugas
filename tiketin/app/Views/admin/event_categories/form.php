<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
$isEdit = $mode === 'edit' && $category !== null;
$action = $isEdit ? site_url('admin/event-categories/' . $category['id']) : site_url('admin/event-categories');
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0" style="color: #123B72;"><?= $isEdit ? 'Edit Kategori Acara' : 'Tambah Kategori Acara' ?></h4>
    <a href="<?= site_url('admin/event-categories') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
</div>

<div class="card border-0 shadow-sm p-4" style="max-width: 600px; border-radius: 16px;">
    <form method="post" action="<?= $action ?>">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Nama Kategori</label>
            <input type="text" name="category_name" value="<?= esc((string) old('category_name', $category['category_name'] ?? '')) ?>" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Slug <span class="text-muted fw-normal">(opsional, otomatis dari nama)</span></label>
            <input type="text" name="slug" value="<?= esc((string) old('slug', $category['slug'] ?? '')) ?>" class="form-control" placeholder="seminar-workshop">
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Deskripsi</label>
            <textarea name="description" rows="3" class="form-control"><?= esc((string) old('description', $category['description'] ?? '')) ?></textarea>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-secondary-custom px-4">Simpan</button>
            <a href="<?= site_url('admin/event-categories') ?>" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
