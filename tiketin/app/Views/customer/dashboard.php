<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?= esc((string) session()->getFlashdata('success')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <h1 class="section-title mb-1">Halo, <?= esc($user['name']) ?></h1>
                <p class="section-lead mb-0 d-flex align-items-center gap-2">
                    <span>Portal pelanggan</span>
                    <span class="badge-chip"><?= esc($user['role_name']) ?></span>
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= site_url('events') ?>" class="btn btn-ink-outline btn-sm px-3">
                    <i class="bi bi-search me-1"></i> Cari acara
                </a>
                <a href="<?= site_url('customer/bookings') ?>" class="btn btn-ink-outline btn-sm px-3">
                    <i class="bi bi-receipt me-1"></i> Riwayat booking
                </a>
                <a href="<?= site_url('customer/tickets') ?>" class="btn btn-ink-outline btn-sm px-3">
                    <i class="bi bi-qr-code me-1"></i> E-Ticket saya
                </a>
                <a href="<?= site_url('customer/profile') ?>" class="btn btn-ink btn-sm px-3">
                    <i class="bi bi-person-gear me-1"></i> Kelola profil
                </a>
            </div>
        </div>

        <!-- Ringkasan Statistik -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="kpi-card">
                    <div class="kpi-label mb-1">Total pesanan</div>
                    <div class="kpi-value"><?= esc((string) $stats['total_bookings']) ?></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="kpi-card">
                    <div class="kpi-label mb-1">Menunggu bayar</div>
                    <div class="kpi-value <?= (int) $stats['pending_bookings'] > 0 ? 'text-hanko' : '' ?>"><?= esc((string) $stats['pending_bookings']) ?></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="kpi-card">
                    <div class="kpi-label mb-1">Pembayaran lunas</div>
                    <div class="kpi-value text-gate"><?= esc((string) $stats['paid_bookings']) ?></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="kpi-card">
                    <div class="kpi-label mb-1">E-Ticket aktif</div>
                    <div class="kpi-value"><?= esc((string) $stats['valid_tickets']) ?></div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="surface-panel p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 fw-bold text-ink mb-0">Pesanan terbaru</h2>
                        <a href="<?= site_url('customer/bookings') ?>" class="link-action small">Lihat semua</a>
                    </div>
                    <?php if ($recentBookings === []): ?>
                        <div class="empty-state-box text-center py-4 px-3">
                            <i class="bi bi-ticket-perforated fs-2 d-block mb-2 text-ink-muted"></i>
                            <p class="small text-ink-muted mb-3">Belum ada transaksi pemesanan tiket.</p>
                            <a href="<?= site_url('/') ?>#populer" class="btn btn-hanko btn-sm px-3">Jelajahi acara</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Kode booking</th>
                                        <th>Acara</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentBookings as $b): ?>
                                        <?php
                                        $bChip = match ($b['status']) {
                                            'Paid'      => 'badge-chip-gate',
                                            'Pending'   => 'badge-chip-amber',
                                            'Cancelled' => 'badge-chip-hanko',
                                            default     => '',
                                        };
                                        ?>
                                        <tr>
                                            <td class="fw-semibold small tabular-nums">
                                                <a href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>" class="link-action small"><?= esc($b['booking_code']) ?></a>
                                            </td>
                                            <td class="small text-ink"><?= esc($b['event_name']) ?></td>
                                            <td class="small tabular-nums text-ink">Rp<?= number_format((float) $b['total_amount'], 0, ',', '.') ?></td>
                                            <td><span class="badge-chip <?= $bChip ?>"><?= esc($b['status']) ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="surface-panel p-4 h-100">
                    <h2 class="h5 fw-bold text-ink mb-3">Aktivitas terakhir</h2>
                    <?php if ($recentActivities === []): ?>
                        <p class="small text-ink-muted mb-0">Belum ada aktivitas tercatat.</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($recentActivities as $act): ?>
                                <li class="list-group-item px-0 py-2 bg-transparent">
                                    <div class="d-flex justify-content-between gap-2 small">
                                        <span class="fw-semibold text-ink"><?= esc($act['activity']) ?></span>
                                        <span class="text-ink-muted tabular-nums text-nowrap"><?= esc((string) $act['created_at']) ?></span>
                                    </div>
                                    <div class="small text-ink-muted"><?= esc((string) $act['description']) ?></div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
