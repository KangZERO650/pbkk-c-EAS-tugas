<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
$isEdit = $mode === 'edit' && $category !== null;
$action = $isEdit ? site_url('admin/event-categories/' . $category['id']) : site_url('admin/event-categories');
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="h4 fw-bold text-ink mb-0"><?= $isEdit ? 'Edit kategori acara' : 'Tambah kategori acara' ?></h2>
    <a href="<?= site_url('admin/event-categories') ?>" class="btn btn-ink-outline btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
</div>

<div class="surface-panel p-4" style="max-width: 600px;">
    <form method="post" action="<?= $action ?>">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label small fw-semibold text-ink">Nama kategori</label>
            <input type="text" name="category_name" value="<?= esc((string) old('category_name', $category['category_name'] ?? '')) ?>" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold text-ink">Slug <span class="text-ink-muted fw-normal">(opsional, otomatis dari nama)</span></label>
            <input type="text" name="slug" value="<?= esc((string) old('slug', $category['slug'] ?? '')) ?>" class="form-control" placeholder="seminar-workshop">
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold text-ink">Deskripsi</label>
            <textarea name="description" rows="3" class="form-control"><?= esc((string) old('description', $category['description'] ?? '')) ?></textarea>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-hanko px-4">Simpan</button>
            <a href="<?= site_url('admin/event-categories') ?>" class="btn btn-ink-outline">Batal</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
