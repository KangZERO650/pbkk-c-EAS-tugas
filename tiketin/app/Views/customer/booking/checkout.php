<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<?php
$methodLabels = [
    'virtual_account' => 'Virtual Account (BCA / BNI / BRI / Mandiri)',
    'qris'            => 'QRIS (Scan instan)',
    'e_wallet'        => 'E-Wallet (GoPay / OVO / DANA / ShopeePay)',
    'bank_transfer'   => 'Transfer Bank',
    'manual'          => 'Konfirmasi Manual (Admin/Organizer)',
];
?>
<section class="py-5">
    <div class="container">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
            <div>
                <h1 class="section-title mb-1"><?= esc($event['event_name']) ?></h1>
                <p class="section-lead mb-0">Pilih kategori tiket, lengkapi data peserta, dan kunci kuota pemesanan Anda.</p>
            </div>
            <a href="<?= site_url('events/' . $event['slug']) ?>" class="btn btn-ink-outline btn-sm px-3 align-self-start align-self-sm-center">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke detail acara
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
                    <div class="surface-panel p-4 mb-4">
                        <h2 class="h5 fw-bold text-ink mb-3">1. Pilih kategori dan jumlah tiket</h2>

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
                            <div class="surface-panel-muted p-3 small text-ink-muted mb-0">
                                Tidak ada kategori tiket yang sedang dibuka untuk acara ini.
                            </div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-2 mb-3">
                                <?php foreach ($tickets as $tc): ?>
                                    <?php
                                    $checked = (string) old('ticket_category_id', (string) $firstOnSale['id']) === (string) $tc['id'];
                                    ?>
                                    <label class="ticket-tier-option d-flex justify-content-between align-items-center <?= $checked && $tc['on_sale'] ? 'selected' : '' ?> <?= ! $tc['on_sale'] ? 'opacity-50' : '' ?>">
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
                                                <div class="fw-semibold small text-ink"><?= esc($tc['ticket_name']) ?></div>
                                                <div class="text-ink-muted tabular-nums" style="font-size: 0.78rem;">
                                                    Sisa <?= esc((string) $tc['available']) ?> tiket, maks. <?= esc((string) $tc['max_per_order']) ?> per transaksi
                                                    <?php if (! $tc['on_sale']): ?>
                                                        <span class="text-hanko fw-semibold ms-1">(<?= esc($tc['reason']) ?>)</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="fw-bold text-ink small tabular-nums">Rp<?= number_format((float) $tc['price'], 0, ',', '.') ?></div>
                                    </label>
                                <?php endforeach; ?>
                            </div>

                            <div class="row g-3 align-items-center">
                                <div class="col-sm-4">
                                    <label for="checkoutQty" class="form-label small fw-semibold text-ink">Jumlah tiket</label>
                                    <input type="number" id="checkoutQty" name="quantity" class="form-control tabular-nums" min="1" max="<?= esc((string) min((int) $firstOnSale['max_per_order'], (int) $firstOnSale['available'])) ?>" value="<?= esc((string) old('quantity', '1')) ?>" required>
                                </div>
                                <div class="col-sm-8 small text-ink-muted pt-sm-4">
                                    <i class="bi bi-clock-history text-ink me-1"></i>
                                    Stok akan direservasi selama <strong class="text-ink tabular-nums"><?= esc((string) $expiryMinutes) ?> menit</strong> setelah booking dibuat.
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- 2. Data Pemesan / Peserta -->
                    <div class="surface-panel p-4 mb-4">
                        <h2 class="h5 fw-bold text-ink mb-3">2. Data peserta</h2>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-ink">Nama peserta</label>
                                <input type="text" name="attendee_name" value="<?= esc((string) old('attendee_name', $currentUser['name'] ?? '')) ?>" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-ink">Email penerima e-ticket</label>
                                <input type="email" name="attendee_email" value="<?= esc((string) old('attendee_email', $currentUser['email'] ?? '')) ?>" class="form-control" required>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Metode Pembayaran -->
                    <div class="surface-panel p-4">
                        <h2 class="h5 fw-bold text-ink mb-3">3. Pilih metode pembayaran</h2>
                        <div class="d-flex flex-column gap-2">
                            <?php $selMethod = (string) old('payment_method', 'qris'); ?>
                            <?php foreach ($paymentMethods as $method): ?>
                                <label class="ticket-tier-option d-flex align-items-center gap-2 <?= $selMethod === $method ? 'selected' : '' ?>">
                                    <input class="form-check-input mt-0 checkout-method-radio" type="radio" name="payment_method" value="<?= esc($method) ?>" <?= $selMethod === $method ? 'checked' : '' ?> required>
                                    <span class="small fw-semibold text-ink"><?= esc($methodLabels[$method] ?? $method) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Ringkasan Tagihan (Die-Cut Ticket Stub Summary) -->
                <div class="col-lg-5">
                    <div class="detail-summary-card sticky-top" style="top: 88px;">
                        <div class="p-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h2 class="h5 fw-bold text-ink mb-0">Ringkasan pembayaran</h2>
                                <span class="badge-chip">Checkout</span>
                            </div>
                            <div class="small text-ink-muted mb-3 d-flex flex-column gap-1">
                                <div class="fw-semibold text-ink"><?= esc($event['event_name']) ?></div>
                                <div class="tabular-nums">
                                    <i class="bi bi-calendar-event me-1"></i><?= esc($event['event_date']) ?>, <?= esc(substr((string) $event['start_time'], 0, 5)) ?> WIB
                                </div>
                                <div><i class="bi bi-geo-alt me-1"></i><?= esc($event['venue']) ?></div>
                            </div>

                            <div class="pt-3 border-top d-flex flex-column gap-2 small">
                                <div class="d-flex justify-content-between">
                                    <span class="text-ink-muted">Tiket (<span id="sumTierName">-</span> x <span id="sumQty" class="tabular-nums">1</span>)</span>
                                    <span id="sumSubtotal" class="fw-semibold text-ink tabular-nums">Rp0</span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-ink-muted">Biaya admin</span>
                                    <span id="sumAdminFee" class="tabular-nums text-ink" data-fee="<?= esc((string) $adminFee) ?>">Rp<?= number_format($adminFee, 0, ',', '.') ?></span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-ink-muted">Diskon</span>
                                    <span class="tabular-nums text-ink">Rp0</span>
                                </div>
                            </div>
                        </div>

                        <div class="stub-seam" aria-hidden="true"></div>

                        <div class="p-4" style="background: #FAFAFA;">
                            <div class="d-flex justify-content-between align-items-baseline fw-bold mb-3">
                                <span class="text-ink">Total pembayaran</span>
                                <span id="sumTotal" class="h5 fw-bold text-ink tabular-nums mb-0">Rp0</span>
                            </div>
                            <button type="submit" class="btn btn-hanko w-100 py-2" <?= $firstOnSale === null ? 'disabled' : '' ?>>
                                <i class="bi bi-lock-fill me-1"></i> Buat booking dan lanjut bayar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>

<script>
(() => {
    const radios = document.querySelectorAll('.checkout-tier-radio');
    const methodRadios = document.querySelectorAll('.checkout-method-radio');
    const qtyInput = document.getElementById('checkoutQty');
    const feeEl = document.getElementById('sumAdminFee');
    const adminFee = feeEl ? Number(feeEl.dataset.fee || 5000) : 5000;
    const fmt = (n) => 'Rp' + Number(n || 0).toLocaleString('id-ID');

    const syncOptionState = (list) => {
        list.forEach((r) => {
            const box = r.closest('.ticket-tier-option');
            if (box) box.classList.toggle('selected', r.checked);
        });
    };

    const recalc = () => {
        syncOptionState(radios);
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
    methodRadios.forEach((r) => r.addEventListener('change', () => syncOptionState(methodRadios)));
    if (qtyInput) qtyInput.addEventListener('input', recalc);
    recalc();
})();
</script>
<?= $this->endSection() ?>
