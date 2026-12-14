<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="mb-4">
    <h4 class="fw-bold mb-1" style="color: #123B72;">Data Pembayaran (Payments)</h4>
    <p class="small text-muted mb-0">Monitor status pembayaran gateway dan verifikasi pembayaran manual.</p>
</div>

<div class="card border-0 shadow-sm p-3 mb-4" style="border-radius: 14px;">
    <form method="get" action="<?= site_url('admin/payments') ?>" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-semibold mb-1">Filter Status Pembayaran</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <?php foreach (['Pending', 'Paid', 'Failed', 'Expired', 'Refunded'] as $st): ?>
                    <option value="<?= esc($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Terapkan</button>
            <a href="<?= site_url('admin/payments') ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm p-3" style="border-radius: 14px;">
    <div class="table-responsive">
        <table id="paymentsTable" class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Referensi</th>
                    <th>Booking &amp; Acara</th>
                    <th>Customer</th>
                    <th>Metode</th>
                    <th>Nominal</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($payments as $p): ?>
                    <tr>
                        <td class="small fw-bold"><code><?= esc($p['payment_reference']) ?></code></td>
                        <td class="small">
                            <div class="fw-semibold"><?= esc($p['booking_code']) ?></div>
                            <div class="text-muted" style="font-size: 0.76rem;"><?= esc($p['event_name']) ?></div>
                        </td>
                        <td class="small"><?= esc($p['customer_name']) ?></td>
                        <td class="small"><?= esc(strtoupper(str_replace('_', ' ', $p['payment_method']))) ?></td>
                        <td class="small fw-semibold">Rp<?= number_format((float) $p['amount'], 0, ',', '.') ?></td>
                        <td>
                            <?php
                            $badge = match ($p['payment_status']) {
                                'Paid'    => 'bg-success',
                                'Pending' => 'bg-warning text-dark',
                                'Failed'  => 'bg-danger',
                                default   => 'bg-secondary',
                            };
                            ?>
                            <span class="badge <?= $badge ?>"><?= esc($p['payment_status']) ?></span>
                        </td>
                        <td class="text-end text-nowrap">
                            <?php if ($p['payment_status'] === 'Pending' && $p['booking_status'] === 'Pending'): ?>
                                <form method="post" action="<?= site_url('admin/payments/' . $p['id'] . '/verify') ?>" class="d-inline" onsubmit="return confirm('Verifikasi manual pembayaran ini menjadi Paid?')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-success btn-sm">
                                        <i class="bi bi-check2-circle me-1"></i> Verifikasi
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="small text-muted"><?= esc((string) ($p['paid_at'] ?? '-')) ?></span>
                            <?php endif; ?>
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
        $('#paymentsTable').DataTable({ pageLength: 10 });
    }
</script>
<?= $this->endSection() ?>
