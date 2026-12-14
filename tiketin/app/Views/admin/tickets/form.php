<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
$isEdit = $mode === 'edit' && $ticket !== null;
$action = $isEdit ? site_url('admin/tickets/' . $ticket['id']) : site_url('admin/tickets');

$toDatetimeLocal = static function (?string $val): string {
    if ($val === null || trim($val) === '') {
        return '';
    }

    return str_replace(' ', 'T', substr(trim($val), 0, 16));
};
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0" style="color: #123B72;"><?= $isEdit ? 'Edit Kategori Tiket' : 'Tambah Kategori Tiket' ?></h4>
    <a href="<?= site_url('admin/tickets') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
</div>

<div class="card border-0 shadow-sm p-4" style="max-width: 720px; border-radius: 16px;">
    <form method="post" action="<?= $action ?>">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-7">
                <label class="form-label small fw-semibold">Acara</label>
                <?php $selEvt = (string) old('event_id', $preselectedEvent); ?>
                <select name="event_id" class="form-select" required>
                    <option value="">-- Pilih Acara --</option>
                    <?php foreach ($events as $ev): ?>
                        <option value="<?= esc((string) $ev['id']) ?>" <?= $selEvt === (string) $ev['id'] ? 'selected' : '' ?>>
                            <?= esc($ev['event_name']) ?> (<?= esc($ev['event_date']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Nama Kategori Tiket</label>
                <input type="text" name="ticket_name" value="<?= esc((string) old('ticket_name', $ticket['ticket_name'] ?? '')) ?>" class="form-control" placeholder="Early Bird / Regular / VIP" required>
            </div>

            <div class="col-md-4">
                <label class="form-label small fw-semibold">Harga (Rp)</label>
                <input type="number" step="1000" min="0" name="price" value="<?= esc((string) old('price', (string) ($ticket['price'] ?? '0'))) ?>" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Kuota Total</label>
                <input type="number" min="0" name="quota" value="<?= esc((string) old('quota', (string) ($ticket['quota'] ?? '100'))) ?>" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Maks. per Transaksi</label>
                <input type="number" min="1" name="max_per_order" value="<?= esc((string) old('max_per_order', (string) ($ticket['max_per_order'] ?? '5'))) ?>" class="form-control" required>
            </div>

            <div class="col-md-4">
                <label class="form-label small fw-semibold">Mulai Penjualan</label>
                <input type="datetime-local" name="sale_start" value="<?= esc((string) old('sale_start', $toDatetimeLocal($ticket['sale_start'] ?? null))) ?>" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Akhir Penjualan</label>
                <input type="datetime-local" name="sale_end" value="<?= esc((string) old('sale_end', $toDatetimeLocal($ticket['sale_end'] ?? null))) ?>" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Status</label>
                <?php $selStatus = (string) old('status', $ticket['status'] ?? 'active'); ?>
                <select name="status" class="form-select" required>
                    <option value="active" <?= $selStatus === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $selStatus === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-secondary-custom px-4">Simpan</button>
            <a href="<?= site_url('admin/tickets') ?>" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
