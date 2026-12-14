<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="mb-4">
    <h4 class="fw-bold mb-1" style="color: #123B72;">Data Pemesanan (Bookings)</h4>
    <p class="small text-muted mb-0">Pantau transaksi pemesanan, status reservasi, dan batas kedaluwarsa.</p>
</div>

<div class="card border-0 shadow-sm p-3 mb-4" style="border-radius: 14px;">
    <form method="get" action="<?= site_url('admin/bookings') ?>" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-semibold mb-1">Cari Kode Booking / Customer / Acara</label>
            <input type="text" name="q" value="<?= esc($filters['q']) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <?php foreach (['Pending', 'Paid', 'Expired', 'Cancelled', 'Refunded'] as $st): ?>
                    <option value="<?= esc($st) ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="<?= site_url('admin/bookings') ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm p-3" style="border-radius: 14px;">
    <div class="table-responsive">
        <table id="bookingsTable" class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Kode Booking</th>
                    <th>Customer</th>
                    <th>Acara</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $b): ?>
                    <tr>
                        <td class="small fw-bold"><code><?= esc($b['booking_code']) ?></code></td>
                        <td class="small">
                            <div class="fw-semibold"><?= esc($b['customer_name']) ?></div>
                            <div class="text-muted" style="font-size: 0.76rem;"><?= esc($b['customer_email']) ?></div>
                        </td>
                        <td class="small"><?= esc($b['event_name']) ?></td>
                        <td class="small fw-semibold">Rp<?= number_format((float) $b['total_amount'], 0, ',', '.') ?></td>
                        <td><span class="badge bg-secondary"><?= esc($b['status']) ?></span></td>
                        <td class="small text-muted"><?= esc((string) $b['booking_date']) ?></td>
                        <td class="text-end">
                            <a href="<?= site_url('admin/bookings/' . $b['id']) ?>" class="btn btn-outline-primary btn-sm">Detail</a>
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
