<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<?php
$methodLabels = [
    'virtual_account' => 'Virtual Account (BCA / BNI / BRI / Mandiri)',
    'qris'            => 'QRIS (Scan Instan)',
    'e_wallet'        => 'E-Wallet (GoPay / OVO / DANA / ShopeePay)',
    'bank_transfer'   => 'Transfer Bank',
    'manual'          => 'Konfirmasi Manual (Admin/Organizer)',
];
?>
<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <span class="section-eyebrow">Booking &amp; Checkout</span>
                <h2 class="section-title mb-0"><?= esc($event['event_name']) ?></h2>
            </div>
            <a href="<?= site_url('events/' . $event['slug']) ?>" class="btn btn-outline-primary-custom btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Detail Acara
            </a>
        </div>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger"><?= esc((string) session()->getFlashdata('error')) ?></div>
        <?php endif; ?>
        <?php if (is_array(session()->getFlashdata('errors'))): ?>
            <div class="alert alert-danger small">
                <ul class="mb-0 ps-3">
                    <?php foreach (session()->getFlashdata('errors') as $err): ?>
                        <li><?= esc((string) $err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= site_url('customer/bookings') ?>" id="checkoutForm">
            <?= csrf_field() ?>
            <input type="hidden" name="event_id" value="<?= esc((string) $event['id']) ?>">

            <div class="row g-4">
                <div class="col-lg-7">
                    <!-- 1. Pilih Kategori Tiket -->
                    <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 16px;">
                        <h5 class="fw-bold mb-3" style="color: #123B72;">1. Pilih Kategori &amp; Jumlah Tiket</h5>

                        <?php
                        $firstOnSale = null;
                        foreach ($tickets as $tc) {
                            if ($tc['on_sale']) {
                                $firstOnSale = $tc;
                                break;
                            }
                        }
                        ?>

                        <?php if ($firstOnSale === null): ?>
                            <div class="alert alert-warning mb-0">Tidak ada kategori tiket yang sedang dibuka untuk acara ini.</div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-2 mb-3">
                                <?php foreach ($tickets as $tc): ?>
                                    <?php
                                    $checked = (string) old('ticket_category_id', (string) $firstOnSale['id']) === (string) $tc['id'];
                                    ?>
                                    <label class="ticket-tier-option d-flex justify-content-between align-items-center <?= ! $tc['on_sale'] ? 'opacity-50' : '' ?>">
                                        <div class="d-flex align-items-center gap-2">
                                            <input class="form-check-input mt-0 checkout-tier-radio"
                                                   type="radio"
                                                   name="ticket_category_id"
                                                   value="<?= esc((string) $tc['id']) ?>"
                                                   data-price="<?= esc((string) $tc['price']) ?>"
                                                   data-max="<?= esc((string) min((int) $tc['max_per_order'], (int) $tc['available'])) ?>"
                                                   data-name="<?= esc($tc['ticket_name']) ?>"
                                                   <?= $checked && $tc['on_sale'] ? 'checked' : '' ?>
                                                   <?= ! $tc['on_sale'] ? 'disabled' : '' ?>>
                                            <div>
                                                <div class="fw-semibold small"><?= esc($tc['ticket_name']) ?></div>
                                                <div class="text-muted" style="font-size: 0.78rem;">
                                                    Sisa <?= esc((string) $tc['available']) ?> tiket • Maks. <?= esc((string) $tc['max_per_order']) ?>/transaksi
                                                    <?php if (! $tc['on_sale']): ?>
                                                        • <span class="text-danger"><?= esc($tc['reason']) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="fw-bold text-primary small">Rp<?= number_format((float) $tc['price'], 0, ',', '.') ?></div>
                                    </label>
                                <?php endforeach; ?>
                            </div>

                            <div class="row g-3 align-items-center">
                                <div class="col-sm-4">
                                    <label for="checkoutQty" class="form-label small fw-semibold">Jumlah Tiket</label>
                                    <input type="number" id="checkoutQty" name="quantity" class="form-control" min="1" max="<?= esc((string) min((int) $firstOnSale['max_per_order'], (int) $firstOnSale['available'])) ?>" value="<?= esc((string) old('quantity', '1')) ?>" required>
                                </div>
                                <div class="col-sm-8 small text-muted pt-sm-4">
                                    <i class="bi bi-clock-history text-warning me-1"></i>
                                    Stok akan direservasi selama <strong><?= esc((string) $expiryMinutes) ?> menit</strong> setelah booking dibuat.
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- 2. Data Pemesan / Peserta -->
                    <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 16px;">
                        <h5 class="fw-bold mb-3" style="color: #123B72;">2. Data Peserta / Pemesan</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nama Peserta</label>
                                <input type="text" name="attendee_name" value="<?= esc((string) old('attendee_name', $currentUser['name'] ?? '')) ?>" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Email Penerima E-Ticket</label>
                                <input type="email" name="attendee_email" value="<?= esc((string) old('attendee_email', $currentUser['email'] ?? '')) ?>" class="form-control" required>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Metode Pembayaran -->
                    <div class="card border-0 shadow-sm p-4" style="border-radius: 16px;">
                        <h5 class="fw-bold mb-3" style="color: #123B72;">3. Pilih Metode Pembayaran</h5>
                        <div class="d-flex flex-column gap-2">
                            <?php $selMethod = (string) old('payment_method', 'qris'); ?>
                            <?php foreach ($paymentMethods as $method): ?>
                                <label class="ticket-tier-option d-flex align-items-center gap-2">
                                    <input class="form-check-input mt-0" type="radio" name="payment_method" value="<?= esc($method) ?>" <?= $selMethod === $method ? 'checked' : '' ?> required>
                                    <span class="small fw-semibold"><?= esc($methodLabels[$method] ?? $method) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Ringkasan Tagihan -->
                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm p-4 sticky-top" style="top: 88px; border-radius: 16px;">
                        <h5 class="fw-bold mb-3" style="color: #123B72;">Ringkasan Pembayaran</h5>
                        <div class="small text-muted mb-3">
                            <div class="fw-semibold text-dark"><?= esc($event['event_name']) ?></div>
                            <div><i class="bi bi-calendar-event me-1"></i><?= esc($event['event_date']) ?> • <?= esc(substr((string) $event['start_time'], 0, 5)) ?> WIB</div>
                            <div><i class="bi bi-geo-alt me-1"></i><?= esc($event['venue']) ?></div>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Tiket (<span id="sumTierName">-</span> × <span id="sumQty">1</span>)</span>
                            <span id="sumSubtotal" class="fw-semibold">Rp0</span>
                        </div>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Biaya Admin</span>
                            <span id="sumAdminFee" data-fee="<?= esc((string) $adminFee) ?>">Rp<?= number_format($adminFee, 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between small mb-3">
                            <span class="text-muted">Diskon</span>
                            <span>Rp0</span>
                        </div>
                        <div class="d-flex justify-content-between fw-bold fs-5 pt-2 border-top mb-4">
                            <span>Total</span>
                            <span id="sumTotal" class="text-primary">Rp0</span>
                        </div>

                        <button type="submit" class="btn btn-secondary-custom w-100 py-2" <?= $firstOnSale === null ? 'disabled' : '' ?>>
                            <i class="bi bi-lock-fill me-1"></i> Buat Booking &amp; Lanjut Bayar
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>

<script>
(() => {
    const radios = document.querySelectorAll('.checkout-tier-radio');
    const qtyInput = document.getElementById('checkoutQty');
    const feeEl = document.getElementById('sumAdminFee');
    const adminFee = feeEl ? Number(feeEl.dataset.fee || 5000) : 5000;
    const fmt = (n) => 'Rp' + Number(n || 0).toLocaleString('id-ID');

    const recalc = () => {
        const active = document.querySelector('.checkout-tier-radio:checked');
        if (!active || !qtyInput) return;
        const price = Number(active.dataset.price || 0);
        const maxQty = Math.max(1, Number(active.dataset.max || 1));
        qtyInput.max = String(maxQty);
        let qty = Math.max(1, Math.min(maxQty, Number(qtyInput.value || 1)));
        qtyInput.value = String(qty);

        const subtotal = price * qty;
        document.getElementById('sumTierName').textContent = active.dataset.name || '-';
        document.getElementById('sumQty').textContent = String(qty);
        document.getElementById('sumSubtotal').textContent = fmt(subtotal);
        document.getElementById('sumTotal').textContent = fmt(subtotal + adminFee);
    };

    radios.forEach((r) => r.addEventListener('change', recalc));
    if (qtyInput) qtyInput.addEventListener('input', recalc);
    recalc();
})();
</script>
<?= $this->endSection() ?>
