<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
$isEdit = $mode === 'edit' && $event !== null;
$action = $isEdit ? site_url('admin/events/' . $event['id']) : site_url('admin/events');
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0" style="color: #123B72;"><?= $isEdit ? 'Edit Acara' : 'Tambah Acara Baru' ?></h4>
    <a href="<?= site_url('admin/events') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
</div>

<div class="card border-0 shadow-sm p-4" style="border-radius: 16px;">
    <form method="post" action="<?= $action ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label small fw-semibold">Nama Acara</label>
                <input type="text" name="event_name" value="<?= esc((string) old('event_name', $event['event_name'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Kategori Acara</label>
                <?php $selCat = (string) old('category_id', (string) ($event['category_id'] ?? '')); ?>
                <select name="category_id" class="form-select" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= esc((string) $cat['id']) ?>" <?= $selCat === (string) $cat['id'] ? 'selected' : '' ?>>
                            <?= esc($cat['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-semibold">Slug URL <span class="text-muted fw-normal">(opsional, otomatis)</span></label>
                <input type="text" name="slug" value="<?= esc((string) old('slug', $event['slug'] ?? '')) ?>" class="form-control" placeholder="konferensi-teknologi-2026">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Status Publikasi</label>
                <?php $selStatus = (string) old('status', $event['status'] ?? 'draft'); ?>
                <select name="status" class="form-select" required>
                    <option value="draft" <?= $selStatus === 'draft' ? 'selected' : '' ?>>Draft</option>
                    <option value="published" <?= $selStatus === 'published' ? 'selected' : '' ?>>Published</option>
                    <option value="archived" <?= $selStatus === 'archived' ? 'selected' : '' ?>>Archived</option>
                </select>
            </div>
            <?php if ($organizers !== []): ?>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Organizer</label>
                    <?php $selOrg = (string) old('organizer_id', (string) ($event['organizer_id'] ?? session()->get('user_id'))); ?>
                    <select name="organizer_id" class="form-select">
                        <?php foreach ($organizers as $org): ?>
                            <option value="<?= esc((string) $org['id']) ?>" <?= $selOrg === (string) $org['id'] ? 'selected' : '' ?>>
                                <?= esc($org['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="col-md-4">
                <label class="form-label small fw-semibold">Tanggal Acara</label>
                <input type="date" name="event_date" value="<?= esc((string) old('event_date', $event['event_date'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Jam Mulai</label>
                <input type="time" name="start_time" value="<?= esc(substr((string) old('start_time', $event['start_time'] ?? '09:00'), 0, 5)) ?>" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Jam Selesai</label>
                <input type="time" name="end_time" value="<?= esc(substr((string) old('end_time', $event['end_time'] ?? '17:00'), 0, 5)) ?>" class="form-control" required>
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-semibold">Lokasi / Venue</label>
                <input type="text" name="venue" value="<?= esc((string) old('venue', $event['venue'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Alamat Lengkap</label>
                <input type="text" name="address" value="<?= esc((string) old('address', $event['address'] ?? '')) ?>" class="form-control">
            </div>

            <div class="col-12">
                <label class="form-label small fw-semibold">Deskripsi Acara</label>
                <textarea name="description" rows="4" class="form-control"><?= esc((string) old('description', $event['description'] ?? '')) ?></textarea>
            </div>

            <div class="col-md-6">
                <label for="posterInput" class="form-label small fw-semibold">
                    Thumbnail / Poster Acara <span class="text-muted fw-normal">(JPG/PNG/WEBP, maks. 2 MB, ideal 16:10)</span>
                </label>
                <input type="file" id="posterInput" name="poster" accept="image/jpeg,image/png,image/webp" class="form-control">
                <?php $hasExistingPoster = $isEdit && ! empty($event['poster']); ?>
                <div id="posterPreviewWrapper" class="mt-2 <?= $hasExistingPoster ? '' : 'd-none' ?>">
                    <div class="event-thumb-preview-box">
                        <img id="posterPreviewImg"
                             src="<?= $hasExistingPoster ? base_url('uploads/posters/' . rawurlencode((string) $event['poster'])) : '' ?>"
                             alt="Preview Thumbnail Acara">
                    </div>
                </div>
                <?php if ($hasExistingPoster): ?>
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="remove_poster" value="1" id="removePosterCheck">
                        <label class="form-check-label small text-danger" for="removePosterCheck">
                            Hapus thumbnail saat ini (kembali ke tampilan default)
                        </label>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-semibold">Penugasan Ticket Officer (Check-in QR)</label>
                <?php if ($officers === []): ?>
                    <div class="small text-muted border rounded p-2 bg-light">Belum ada akun dengan role Ticket Officer.</div>
                <?php else: ?>
                    <div class="border rounded p-2 bg-light" style="max-height: 130px; overflow-y: auto;">
                        <?php foreach ($officers as $off): ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="officer_ids[]" value="<?= esc((string) $off['id']) ?>" id="off_<?= esc((string) $off['id']) ?>"
                                    <?= in_array((int) $off['id'], $assignedOfficerIds, true) ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="off_<?= esc((string) $off['id']) ?>">
                                    <?= esc($off['name']) ?> <span class="text-muted">(<?= esc($off['email']) ?>)</span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-secondary-custom px-4">
                <i class="bi bi-save me-1"></i> <?= $isEdit ? 'Simpan Perubahan' : 'Buat Acara' ?>
            </button>
            <a href="<?= site_url('admin/events') ?>" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(() => {
    const input = document.getElementById('posterInput');
    const wrapper = document.getElementById('posterPreviewWrapper');
    const img = document.getElementById('posterPreviewImg');
    const removeCheck = document.getElementById('removePosterCheck');
    if (!input || !wrapper || !img) return;

    const initialSrc = img.getAttribute('src') || '';
    let activeObjectUrl = null;

    input.addEventListener('change', () => {
        if (activeObjectUrl) {
            URL.revokeObjectURL(activeObjectUrl);
            activeObjectUrl = null;
        }
        const file = input.files && input.files[0];
        if (file) {
            activeObjectUrl = URL.createObjectURL(file);
            img.src = activeObjectUrl;
            img.style.opacity = '1';
            wrapper.classList.remove('d-none');
            if (removeCheck) removeCheck.checked = false;
        } else if (initialSrc) {
            img.src = initialSrc;
            wrapper.classList.remove('d-none');
        } else {
            img.removeAttribute('src');
            wrapper.classList.add('d-none');
        }
    });

    if (removeCheck) {
        removeCheck.addEventListener('change', () => {
            if (removeCheck.checked) {
                input.value = '';
                if (activeObjectUrl) {
                    URL.revokeObjectURL(activeObjectUrl);
                    activeObjectUrl = null;
                }
                if (initialSrc) img.src = initialSrc;
                img.style.opacity = '0.3';
            } else {
                img.style.opacity = '1';
            }
        });
    }
})();
</script>
<?= $this->endSection() ?>
