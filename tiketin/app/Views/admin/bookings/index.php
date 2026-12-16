<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="mb-4">
    <h2 class="h4 fw-bold text-ink mb-1">Data pemesanan</h2>
    <p class="small text-ink-muted mb-0">Pantau transaksi pemesanan, status reservasi, dan batas kedaluwarsa.</p>
</div>

<div class="surface-panel p-3 mb-4">
    <form method="get" action="<?= site_url('admin/bookings') ?>" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-semibold text-ink mb-1">Cari kode booking, pelanggan, atau acara</label>
            <input type="text" name="q" value="<?= esc($filters['q']) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold text-ink mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua status</option>
                <?php foreach (['Pending', 'Paid', 'Expired', 'Cancelled', 'Refunded'] as $st): ?>
                    <option value="<?= esc($st) ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-ink btn-sm flex-grow-1">Filter</button>
            <a href="<?= site_url('admin/bookings') ?>" class="btn btn-ink-outline btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="surface-panel p-3">
    <div class="table-responsive">
        <table id="bookingsTable" class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode booking</th>
                    <th>Pelanggan</th>
                    <th>Acara</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $b): ?>
                    <?php
                    $bChip = match ($b['status']) {
                        'Paid'      => 'badge-chip-gate',
                        'Pending'   => 'badge-chip-amber',
                        'Cancelled' => 'badge-chip-hanko',
                        default     => '',
                    };
                    ?>
                    <tr>
                        <td class="small fw-bold tabular-nums"><code class="text-ink"><?= esc($b['booking_code']) ?></code></td>
                        <td class="small">
                            <div class="fw-semibold text-ink"><?= esc($b['customer_name']) ?></div>
                            <div class="text-ink-muted" style="font-size: 0.76rem;"><?= esc($b['customer_email']) ?></div>
                        </td>
                        <td class="small text-ink"><?= esc($b['event_name']) ?></td>
                        <td class="small fw-semibold tabular-nums text-ink">Rp<?= number_format((float) $b['total_amount'], 0, ',', '.') ?></td>
                        <td><span class="badge-chip <?= $bChip ?>"><?= esc($b['status']) ?></span></td>
                        <td class="small text-ink-muted tabular-nums"><?= esc((string) $b['booking_date']) ?></td>
                        <td class="text-end">
                            <a href="<?= site_url('admin/bookings/' . $b['id']) ?>" class="btn btn-ink-outline btn-sm">Detail</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    if (window.jQuery && $.fn.DataTable) {
        $('#bookingsTable').DataTable({ pageLength: 10, order: [[5, 'desc']] });
    }
</script>
<?= $this->endSection() ?>
