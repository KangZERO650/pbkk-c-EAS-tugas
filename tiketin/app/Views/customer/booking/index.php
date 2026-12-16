<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
            <div>
                <h1 class="section-title mb-1">Riwayat pemesanan</h1>
                <p class="section-lead mb-0">Daftar transaksi pemesanan tiket beserta status pembayaran Anda.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= site_url('events') ?>" class="btn btn-hanko btn-sm px-3">Pesan tiket baru</a>
                <a href="<?= site_url('customer/dashboard') ?>" class="btn btn-ink-outline btn-sm px-3">Dashboard</a>
            </div>
        </div>

        <?php if ($bookings === []): ?>
            <div class="empty-state-box p-5 text-center">
                <i class="bi bi-receipt fs-1 text-ink-muted d-block mb-2"></i>
                <h2 class="h5 fw-bold text-ink mb-1">Belum ada pemesanan</h2>
                <p class="small text-ink-muted mb-3">Cari acara menarik dan pesan tiket Anda sekarang.</p>
                <a href="<?= site_url('events') ?>" class="btn btn-hanko btn-sm px-4">Lihat katalog acara</a>
            </div>
        <?php else: ?>
            <div class="surface-panel p-3">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Kode booking</th>
                                <th>Acara</th>
                                <th>Tanggal pesan</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $b): ?>
                                <?php
                                $badge = match ($b['status']) {
                                    'Paid'      => 'badge-chip-gate',
                                    'Pending'   => 'badge-chip-amber',
                                    'Cancelled' => 'badge-chip-hanko',
                                    default     => '',
                                };
                                ?>
                                <tr>
                                    <td class="fw-bold small tabular-nums text-ink"><?= esc($b['booking_code']) ?></td>
                                    <td class="small">
                                        <div class="fw-semibold text-ink"><?= esc($b['event_name']) ?></div>
                                        <div class="text-ink-muted tabular-nums" style="font-size: 0.78rem;"><?= esc($b['event_date']) ?>, <?= esc($b['venue']) ?></div>
                                    </td>
                                    <td class="small text-ink-muted tabular-nums"><?= esc((string) $b['booking_date']) ?></td>
                                    <td class="small fw-semibold tabular-nums text-ink">Rp<?= number_format((float) $b['total_amount'], 0, ',', '.') ?></td>
                                    <td><span class="badge-chip <?= $badge ?>"><?= esc($b['status']) ?></span></td>
                                    <td class="text-end">
                                        <a href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>" class="btn btn-ink-outline btn-sm">
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
<?= $this->endSection() ?>
