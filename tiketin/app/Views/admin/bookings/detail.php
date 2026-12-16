<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
$bChip = match ($booking['status']) {
    'Paid'      => 'badge-chip-gate',
    'Pending'   => 'badge-chip-amber',
    'Cancelled' => 'badge-chip-hanko',
    default     => '',
};
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <h2 class="h4 fw-bold text-ink tabular-nums mb-0">Detail booking <?= esc($booking['booking_code']) ?></h2>
        <span class="badge-chip <?= $bChip ?>"><?= esc($booking['status']) ?></span>
    </div>
    <a href="<?= site_url('admin/bookings') ?>" class="btn btn-ink-outline btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="surface-panel p-4 h-100">
            <h3 class="h6 fw-bold text-ink mb-3">Informasi pelanggan dan acara</h3>
            <dl class="row small mb-0">
                <dt class="col-4 text-ink-muted">Pelanggan</dt>
                <dd class="col-8 fw-semibold text-ink"><?= esc($booking['customer_name']) ?> (<?= esc($booking['customer_email']) ?>)</dd>
                <dt class="col-4 text-ink-muted">Acara</dt>
                <dd class="col-8 fw-semibold text-ink"><?= esc($booking['event_name']) ?></dd>
                <dt class="col-4 text-ink-muted">Jadwal dan lokasi</dt>
                <dd class="col-8 text-ink tabular-nums"><?= esc($booking['event_date']) ?> | <?= esc($booking['venue']) ?></dd>
                <dt class="col-4 text-ink-muted">Waktu booking</dt>
                <dd class="col-8 text-ink tabular-nums"><?= esc((string) $booking['booking_date']) ?></dd>
                <dt class="col-4 text-ink-muted">Kedaluwarsa</dt>
                <dd class="col-8 text-ink tabular-nums"><?= esc((string) $booking['expired_at']) ?></dd>
                <dt class="col-4 text-ink-muted">Total</dt>
                <dd class="col-8 fw-bold text-ink tabular-nums">Rp<?= number_format((float) $booking['total_amount'], 0, ',', '.') ?></dd>
            </dl>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="surface-panel p-4 h-100">
            <h3 class="h6 fw-bold text-ink mb-3">Item tiket dipesan</h3>
            <div class="table-responsive">
                <table class="table table-sm small mb-0">
                    <thead>
                        <tr><th>Kategori</th><th>Peserta</th><th>Qty</th><th class="text-end">Subtotal</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $it): ?>
                            <tr>
                                <td class="fw-semibold text-ink"><?= esc($it['ticket_name']) ?></td>
                                <td class="text-ink"><?= esc((string) $it['attendee_name']) ?></td>
                                <td class="tabular-nums"><?= esc((string) $it['quantity']) ?></td>
                                <td class="text-end tabular-nums fw-semibold text-ink">Rp<?= number_format((float) $it['subtotal'], 0, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="surface-panel p-4">
            <h3 class="h6 fw-bold text-ink mb-3">Percobaan pembayaran</h3>
            <?php if ($payments === []): ?>
                <p class="small text-ink-muted mb-0">Belum ada data pembayaran.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm small align-middle mb-0">
                        <thead>
                            <tr><th>Referensi</th><th>Metode</th><th>Nominal</th><th>Status</th><th>Waktu bayar</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $p): ?>
                                <?php
                                $pChip = match ($p['payment_status']) {
                                    'Paid'    => 'badge-chip-gate',
                                    'Pending' => 'badge-chip-amber',
                                    'Failed'  => 'badge-chip-hanko',
                                    default   => '',
                                };
                                ?>
                                <tr>
                                    <td class="tabular-nums"><code class="text-ink"><?= esc($p['payment_reference']) ?></code></td>
                                    <td><?= esc(strtoupper(str_replace('_', ' ', $p['payment_method']))) ?></td>
                                    <td class="tabular-nums">Rp<?= number_format((float) $p['amount'], 0, ',', '.') ?></td>
                                    <td><span class="badge-chip <?= $pChip ?>"><?= esc($p['payment_status']) ?></span></td>
                                    <td class="text-ink-muted tabular-nums"><?= esc((string) ($p['paid_at'] ?? '-')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
