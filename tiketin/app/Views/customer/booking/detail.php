<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<?php
$badge = match ($booking['status']) {
    'Paid'      => 'badge-chip-gate',
    'Pending'   => 'badge-chip-amber',
    'Cancelled' => 'badge-chip-hanko',
    default     => '',
};
$latestPayment = $payments[0] ?? null;
?>
<section class="py-5">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <h1 class="section-title tabular-nums mb-0"><?= esc($booking['booking_code']) ?></h1>
                    <span class="badge-chip <?= $badge ?>"><?= esc($booking['status']) ?></span>
                </div>
                <p class="section-lead mb-0">Rincian transaksi pemesanan dan status verifikasi pembayaran.</p>
            </div>
            <div class="d-flex gap-2">
                <?php if ($booking['status'] === 'Paid'): ?>
                    <a href="<?= site_url('customer/tickets') ?>" class="btn btn-hanko btn-sm px-3">
                        <i class="bi bi-qr-code me-1"></i> Lihat e-ticket saya
                    </a>
                <?php endif; ?>
                <a href="<?= site_url('customer/bookings') ?>" class="btn btn-ink-outline btn-sm px-3">
                    <i class="bi bi-arrow-left me-1"></i> Riwayat pemesanan
                </a>
            </div>
        </div>

        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success"><?= esc((string) session()->getFlashdata('success')) ?></div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger"><?= esc((string) session()->getFlashdata('error')) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-7">
                <!-- Info Acara & Item Tiket -->
                <div class="surface-panel p-4 mb-4">
                    <h2 class="h5 fw-bold text-ink mb-3">Rincian tiket</h2>
                    <?php if ($event !== null): ?>
                        <div class="surface-panel-muted p-3 mb-3 small">
                            <div class="fw-bold text-ink"><?= esc($event['event_name']) ?></div>
                            <div class="text-ink-muted tabular-nums">
                                <?= esc($event['event_date']) ?>, <?= esc(substr((string) $event['start_time'], 0, 5)) ?> WIB | <?= esc($event['venue']) ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Kategori tiket</th>
                                    <th>Peserta</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Harga satuan</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td class="small fw-semibold text-ink"><?= esc($item['ticket_name']) ?></td>
                                        <td class="small">
                                            <div class="text-ink"><?= esc((string) $item['attendee_name']) ?></div>
                                            <div class="text-ink-muted" style="font-size: 0.76rem;"><?= esc((string) $item['attendee_email']) ?></div>
                                        </td>
                                        <td class="text-center small tabular-nums"><?= esc((string) $item['quantity']) ?></td>
                                        <td class="text-end small tabular-nums">Rp<?= number_format((float) $item['unit_price'], 0, ',', '.') ?></td>
                                        <td class="text-end small fw-semibold tabular-nums text-ink">Rp<?= number_format((float) $item['subtotal'], 0, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3 pt-3 border-top small">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-ink-muted">Subtotal</span>
                            <span class="tabular-nums text-ink">Rp<?= number_format((float) $booking['subtotal'], 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-ink-muted">Biaya admin</span>
                            <span class="tabular-nums text-ink">Rp<?= number_format((float) $booking['admin_fee'], 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-ink-muted">Diskon</span>
                            <span class="tabular-nums text-ink">Rp<?= number_format((float) $booking['discount'], 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between fw-bold fs-6 pt-2 border-top">
                            <span class="text-ink">Total pembayaran</span>
                            <span class="text-ink tabular-nums">Rp<?= number_format((float) $booking['total_amount'], 0, ',', '.') ?></span>
                        </div>
                    </div>
                </div>

                <!-- Histori Percobaan Pembayaran -->
                <div class="surface-panel p-4">
                    <h2 class="h5 fw-bold text-ink mb-3">Riwayat pembayaran</h2>
                    <?php if ($payments === []): ?>
                        <p class="small text-ink-muted mb-0">Belum ada transaksi pembayaran dibuat.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Referensi</th>
                                        <th>Metode</th>
                                        <th>Nominal</th>
                                        <th>Status</th>
                                        <th>Waktu bayar</th>
                                    </tr>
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
                                            <td class="small fw-semibold tabular-nums"><code class="text-ink"><?= esc($p['payment_reference']) ?></code></td>
                                            <td class="small"><?= esc(strtoupper(str_replace('_', ' ', $p['payment_method']))) ?></td>
                                            <td class="small tabular-nums">Rp<?= number_format((float) $p['amount'], 0, ',', '.') ?></td>
                                            <td><span class="badge-chip <?= $pChip ?>"><?= esc($p['payment_status']) ?></span></td>
                                            <td class="small text-ink-muted tabular-nums"><?= esc((string) ($p['paid_at'] ?? '-')) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Panel Aksi Pembayaran & Countdown -->
            <div class="col-lg-5">
                <div class="surface-panel p-4">
                    <?php if ($booking['status'] === 'Pending'): ?>
                        <div class="p-3 mb-3 rounded" style="background: #FDF6E7; border: 1px solid rgba(154, 97, 8, 0.28); color: #7C4D06;">
                            <div class="small fw-semibold mb-1"><i class="bi bi-hourglass-split me-1"></i> Batas waktu pembayaran</div>
                            <div class="fw-bold tabular-nums" id="expiryCountdown" data-expired="<?= esc((string) $booking['expired_at']) ?>">
                                <?= esc((string) $booking['expired_at']) ?>
                            </div>
                        </div>

                        <?php if ($latestPayment !== null && $latestPayment['payment_status'] === 'Pending'): ?>
                            <div class="surface-panel-muted p-3 mb-3 small">
                                <div class="text-ink-muted">Referensi tagihan aktif</div>
                                <div class="fw-bold fs-6 tabular-nums"><code class="text-ink"><?= esc($latestPayment['payment_reference']) ?></code></div>
                                <div class="text-ink-muted mt-1">Metode: <strong class="text-ink"><?= esc(strtoupper(str_replace('_', ' ', $latestPayment['payment_method']))) ?></strong></div>
                                <div class="text-ink-muted">Nominal: <strong class="text-ink tabular-nums">Rp<?= number_format((float) $latestPayment['amount'], 0, ',', '.') ?></strong></div>
                            </div>

                            <?php if (ENVIRONMENT !== 'production'): ?>
                                <div class="p-3 mb-3 rounded" style="background: var(--paper); border: 1px solid var(--ink);">
                                    <div class="small fw-bold text-ink mb-2">
                                        <i class="bi bi-cpu me-1"></i> Simulator callback payment gateway (sandbox)
                                    </div>
                                    <div class="d-flex gap-2">
                                        <form method="post" action="<?= site_url('customer/payments/' . $latestPayment['payment_reference'] . '/simulate') ?>" class="flex-grow-1">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="status" value="Paid">
                                            <button type="submit" class="btn btn-success btn-sm w-100">
                                                <i class="bi bi-check-circle me-1"></i> Simulasi bayar sukses
                                            </button>
                                        </form>
                                        <form method="post" action="<?= site_url('customer/payments/' . $latestPayment['payment_reference'] . '/simulate') ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="status" value="Failed">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Gagal</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <form method="post" action="<?= site_url('customer/payments') ?>" class="mb-3">
                            <?= csrf_field() ?>
                            <input type="hidden" name="booking_id" value="<?= esc((string) $booking['id']) ?>">
                            <label class="form-label small fw-semibold text-ink">Buat atau ganti metode pembayaran</label>
                            <div class="input-group input-group-sm">
                                <select name="payment_method" class="form-select" required>
                                    <?php foreach ($paymentMethods as $m): ?>
                                        <option value="<?= esc($m) ?>"><?= esc(strtoupper(str_replace('_', ' ', $m))) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-ink">Buat tagihan</button>
                            </div>
                        </form>

                        <form method="post" action="<?= site_url('customer/bookings/' . $booking['booking_code'] . '/cancel') ?>" onsubmit="return confirm('Batalkan booking ini dan lepas kuota tiket?')">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                                Batalkan pemesanan
                            </button>
                        </form>
                    <?php elseif ($booking['status'] === 'Paid'): ?>
                        <div class="text-center py-3">
                            <i class="bi bi-patch-check-fill text-gate display-4 d-block mb-2"></i>
                            <h2 class="h5 fw-bold text-gate mb-1">Pembayaran terverifikasi</h2>
                            <p class="small text-ink-muted mb-3">Transaksi Anda telah lunas dan e-ticket QR siap digunakan saat check-in.</p>
                            <a href="<?= site_url('customer/tickets') ?>" class="btn btn-hanko px-4">
                                <i class="bi bi-qr-code me-1"></i> Buka e-ticket saya
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-3 text-ink-muted">
                            <i class="bi bi-x-circle fs-1 d-block mb-2"></i>
                            <h2 class="h6 fw-bold text-ink">Booking berstatus <?= esc($booking['status']) ?></h2>
                            <p class="small mb-3">Stok tiket yang sebelumnya direservasi telah dilepas kembali.</p>
                            <a href="<?= site_url('events') ?>" class="btn btn-ink-outline btn-sm">Cari acara lain</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
(() => {
    const el = document.getElementById('expiryCountdown');
    if (!el) return;
    const raw = (el.dataset.expired || '').replace(' ', 'T');
    const target = new Date(raw).getTime();
    if (Number.isNaN(target)) return;

    const tick = () => {
        const diff = Math.floor((target - Date.now()) / 1000);
        if (diff <= 0) {
            el.textContent = 'Kedaluwarsa (muat ulang halaman)';
            return;
        }
        const m = Math.floor(diff / 60);
        const s = diff % 60;
        el.textContent = `${m} menit ${String(s).padStart(2, '0')} detik (s.d. ${el.dataset.expired})`;
    };
    tick();
    setInterval(tick, 1000);
})();
</script>
<?= $this->endSection() ?>
