<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: #123B72;">Detail Booking <?= esc($booking['booking_code']) ?></h4>
        <span class="badge bg-primary"><?= esc($booking['status']) ?></span>
    </div>
    <a href="<?= site_url('admin/bookings') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: 14px;">
            <h6 class="fw-bold mb-3" style="color: #123B72;">Informasi Customer &amp; Acara</h6>
            <dl class="row small mb-0">
                <dt class="col-4 text-muted">Customer</dt>
                <dd class="col-8 fw-semibold"><?= esc($booking['customer_name']) ?> (<?= esc($booking['customer_email']) ?>)</dd>
                <dt class="col-4 text-muted">Acara</dt>
                <dd class="col-8 fw-semibold"><?= esc($booking['event_name']) ?></dd>
                <dt class="col-4 text-muted">Jadwal &amp; Lokasi</dt>
                <dd class="col-8"><?= esc($booking['event_date']) ?> • <?= esc($booking['venue']) ?></dd>
                <dt class="col-4 text-muted">Waktu Booking</dt>
                <dd class="col-8"><?= esc((string) $booking['booking_date']) ?></dd>
                <dt class="col-4 text-muted">Kedaluwarsa</dt>
                <dd class="col-8"><?= esc((string) $booking['expired_at']) ?></dd>
                <dt class="col-4 text-muted">Total</dt>
                <dd class="col-8 fw-bold text-primary">Rp<?= number_format((float) $booking['total_amount'], 0, ',', '.') ?></dd>
            </dl>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: 14px;">
            <h6 class="fw-bold mb-3" style="color: #123B72;">Item Tiket Dipesan</h6>
            <table class="table table-sm small mb-0">
                <thead class="table-light">
                    <tr><th>Kategori</th><th>Peserta</th><th>Qty</th><th class="text-end">Subtotal</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($it['ticket_name']) ?></td>
                            <td><?= esc((string) $it['attendee_name']) ?></td>
                            <td><?= esc((string) $it['quantity']) ?></td>
                            <td class="text-end">Rp<?= number_format((float) $it['subtotal'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-12">
        <div class="card border-0 shadow-sm p-4" style="border-radius: 14px;">
            <h6 class="fw-bold mb-3" style="color: #123B72;">Percobaan Pembayaran</h6>
            <?php if ($payments === []): ?>
                <p class="small text-muted mb-0">Belum ada data pembayaran.</p>
            <?php else: ?>
                <table class="table table-sm small align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Referensi</th><th>Metode</th><th>Nominal</th><th>Status</th><th>Paid At</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $p): ?>
                            <tr>
                                <td><code><?= esc($p['payment_reference']) ?></code></td>
                                <td><?= esc($p['payment_method']) ?></td>
                                <td>Rp<?= number_format((float) $p['amount'], 0, ',', '.') ?></td>
                                <td><span class="badge bg-secondary"><?= esc($p['payment_status']) ?></span></td>
                                <td><?= esc((string) ($p['paid_at'] ?? '-')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
