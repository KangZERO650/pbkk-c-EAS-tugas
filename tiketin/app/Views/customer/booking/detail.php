<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<?php
$badge = match ($booking['status']) {
    'Paid'      => 'bg-success',
    'Pending'   => 'bg-warning text-dark',
    'Expired'   => 'bg-secondary',
    'Cancelled' => 'bg-danger',
    default     => 'bg-info',
};
$latestPayment = $payments[0] ?? null;
?>
<section class="py-5">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <span class="section-eyebrow">Detail Transaksi</span>
                <h2 class="section-title mb-1"><?= esc($booking['booking_code']) ?></h2>
                <span class="badge <?= $badge ?> fs-6"><?= esc($booking['status']) ?></span>
            </div>
            <div class="d-flex gap-2">
                <?php if ($booking['status'] === 'Paid'): ?>
                    <a href="<?= site_url('customer/tickets') ?>" class="btn btn-secondary-custom btn-sm px-3">
                        <i class="bi bi-qr-code me-1"></i> Lihat E-Ticket Saya
                    </a>
                <?php endif; ?>
                <a href="<?= site_url('customer/bookings') ?>" class="btn btn-outline-primary-custom btn-sm px-3">
                    <i class="bi bi-arrow-left me-1"></i> Riwayat Pemesanan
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
                <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 16px;">
                    <h5 class="fw-bold mb-3" style="color: #123B72;">Rincian Tiket</h5>
                    <?php if ($event !== null): ?>
                        <div class="mb-3 small">
                            <div class="fw-bold fs-6"><?= esc($event['event_name']) ?></div>
                            <div class="text-muted"><?= esc($event['event_date']) ?> • <?= esc(substr((string) $event['start_time'], 0, 5)) ?> WIB • <?= esc($event['venue']) ?></div>
                        </div>
                    <?php endif; ?>

                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Kategori Tiket</th>
                                    <th>Peserta</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Harga Satuan</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td class="small fw-semibold"><?= esc($item['ticket_name']) ?></td>
                                        <td class="small">
                                            <div><?= esc((string) $item['attendee_name']) ?></div>
                                            <div class="text-muted" style="font-size: 0.76rem;"><?= esc((string) $item['attendee_email']) ?></div>
                                        </td>
                                        <td class="text-center small"><?= esc((string) $item['quantity']) ?></td>
                                        <td class="text-end small">Rp<?= number_format((float) $item['unit_price'], 0, ',', '.') ?></td>
                                        <td class="text-end small fw-semibold">Rp<?= number_format((float) $item['subtotal'], 0, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3 pt-3 border-top small">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Subtotal</span>
                            <span>Rp<?= number_format((float) $booking['subtotal'], 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Biaya Admin</span>
                            <span>Rp<?= number_format((float) $booking['admin_fee'], 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Diskon</span>
                            <span>Rp<?= number_format((float) $booking['discount'], 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between fw-bold fs-6 pt-2 border-top">
                            <span>Total Pembayaran</span>
                            <span class="text-primary">Rp<?= number_format((float) $booking['total_amount'], 0, ',', '.') ?></span>
                        </div>
                    </div>
                </div>

                <!-- Histori Percobaan Pembayaran -->
                <div class="card border-0 shadow-sm p-4" style="border-radius: 16px;">
                    <h5 class="fw-bold mb-3" style="color: #123B72;">Riwayat Pembayaran</h5>
                    <?php if ($payments === []): ?>
                        <p class="small text-muted mb-0">Belum ada transaksi pembayaran dibuat.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Referensi</th>
                                        <th>Metode</th>
                                        <th>Nominal</th>
                                        <th>Status</th>
                                        <th>Waktu Bayar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payments as $p): ?>
                                        <tr>
                                            <td class="small fw-semibold"><code><?= esc($p['payment_reference']) ?></code></td>
                                            <td class="small"><?= esc(strtoupper(str_replace('_', ' ', $p['payment_method']))) ?></td>
                                            <td class="small">Rp<?= number_format((float) $p['amount'], 0, ',', '.') ?></td>
                                            <td><span class="badge bg-secondary"><?= esc($p['payment_status']) ?></span></td>
                                            <td class="small text-muted"><?= esc((string) ($p['paid_at'] ?? '-')) ?></td>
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
                <div class="card border-0 shadow-sm p-4" style="border-radius: 16px;">
                    <?php if ($booking['status'] === 'Pending'): ?>
                        <div class="alert alert-warning mb-3">
                            <div class="small fw-semibold mb-1"><i class="bi bi-hourglass-split me-1"></i> Batas Waktu Pembayaran</div>
                            <div class="fw-bold" id="expiryCountdown" data-expired="<?= esc((string) $booking['expired_at']) ?>">
                                <?= esc((string) $booking['expired_at']) ?>
                            </div>
                        </div>

                        <?php if ($latestPayment !== null && $latestPayment['payment_status'] === 'Pending'): ?>
                            <div class="p-3 bg-light rounded-3 border mb-3 small">
                                <div class="text-muted">Referensi Tagihan Aktif</div>
                                <div class="fw-bold fs-6"><code><?= esc($latestPayment['payment_reference']) ?></code></div>
                                <div class="text-muted mt-1">Metode: <strong><?= esc(strtoupper(str_replace('_', ' ', $latestPayment['payment_method']))) ?></strong></div>
                                <div class="text-muted">Nominal: <strong>Rp<?= number_format((float) $latestPayment['amount'], 0, ',', '.') ?></strong></div>
                            </div>

                            <?php if (ENVIRONMENT !== 'production'): ?>
                                <div class="p-3 rounded-3 border border-primary-subtle bg-primary-subtle mb-3">
                                    <div class="small fw-bold text-primary mb-2">
                                        <i class="bi bi-cpu me-1"></i> Simulator Callback Payment Gateway (Sandbox Dev)
                                    </div>
                                    <div class="d-flex gap-2">
                                        <form method="post" action="<?= site_url('customer/payments/' . $latestPayment['payment_reference'] . '/simulate') ?>" class="flex-grow-1">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="status" value="Paid">
                                            <button type="submit" class="btn btn-success btn-sm w-100 fw-semibold">
                                                <i class="bi bi-check-circle me-1"></i> Simulasi Bayar Sukses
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
                            <label class="form-label small fw-semibold">Buat / Ganti Metode Pembayaran</label>
                            <div class="input-group input-group-sm">
                                <select name="payment_method" class="form-select" required>
                                    <?php foreach ($paymentMethods as $m): ?>
                                        <option value="<?= esc($m) ?>"><?= esc(strtoupper(str_replace('_', ' ', $m))) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-secondary-custom">Buat Tagihan</button>
                            </div>
                        </form>

                        <form method="post" action="<?= site_url('customer/bookings/' . $booking['booking_code'] . '/cancel') ?>" onsubmit="return confirm('Batalkan booking ini dan lepas kuota tiket?')">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                                Batalkan Pemesanan
                            </button>
                        </form>
                    <?php elseif ($booking['status'] === 'Paid'): ?>
                        <div class="text-center py-3">
                            <i class="bi bi-patch-check-fill text-success display-4 d-block mb-2"></i>
                            <h5 class="fw-bold text-success mb-1">Pembayaran Terverifikasi</h5>
                            <p class="small text-muted mb-3">Terima kasih! Transaksi Anda telah lunas dan tercatat sebagai bukti pembayaran sah.</p>
                            <a href="<?= site_url('customer/tickets') ?>" class="btn btn-secondary-custom px-4">
                                <i class="bi bi-qr-code me-1"></i> Buka E-Ticket Saya
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-3 text-muted">
                            <i class="bi bi-x-circle fs-1 d-block mb-2"></i>
                            <h6 class="fw-bold">Booking Berstatus <?= esc($booking['status']) ?></h6>
                            <p class="small mb-3">Stok tiket yang sebelumnya direservasi telah dilepas kembali.</p>
                            <a href="<?= site_url('events') ?>" class="btn btn-outline-primary-custom btn-sm">Cari Acara Lain</a>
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
