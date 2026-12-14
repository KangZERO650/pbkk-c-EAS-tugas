<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= esc((string) session()->getFlashdata('success')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <span class="section-eyebrow">Customer Portal</span>
                <h2 class="section-title mb-1">Halo, <?= esc($user['name']) ?></h2>
                <p class="section-subtitle mb-0">
                    Role: <span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= esc($user['role_name']) ?></span>
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= site_url('events') ?>" class="btn btn-outline-primary-custom btn-sm px-3">
                    <i class="bi bi-search me-1"></i> Cari Acara
                </a>
                <a href="<?= site_url('customer/bookings') ?>" class="btn btn-outline-primary-custom btn-sm px-3">
                    <i class="bi bi-receipt me-1"></i> Riwayat Booking
                </a>
                <a href="<?= site_url('customer/tickets') ?>" class="btn btn-outline-primary-custom btn-sm px-3">
                    <i class="bi bi-qr-code me-1"></i> E-Ticket Saya
                </a>
                <a href="<?= site_url('customer/profile') ?>" class="btn btn-secondary-custom btn-sm px-3">
                    <i class="bi bi-person-gear me-1"></i> Kelola Profil
                </a>
            </div>
        </div>

        <!-- Ringkasan Statistik -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm p-3 h-100" style="border-radius: 14px;">
                    <div class="small text-muted mb-1">Total Pesanan</div>
                    <div class="h3 fw-bold mb-0" style="color: #123B72;"><?= esc((string) $stats['total_bookings']) ?></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm p-3 h-100" style="border-radius: 14px;">
                    <div class="small text-muted mb-1">Menunggu Bayar</div>
                    <div class="h3 fw-bold mb-0 text-warning"><?= esc((string) $stats['pending_bookings']) ?></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm p-3 h-100" style="border-radius: 14px;">
                    <div class="small text-muted mb-1">Pembayaran Lunas</div>
                    <div class="h3 fw-bold mb-0 text-success"><?= esc((string) $stats['paid_bookings']) ?></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm p-3 h-100" style="border-radius: 14px;">
                    <div class="small text-muted mb-1">E-Ticket Aktif</div>
                    <div class="h3 fw-bold mb-0 text-primary"><?= esc((string) $stats['valid_tickets']) ?></div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: 16px;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0" style="color: #123B72;">Pesanan Terbaru</h5>
                        <span class="badge bg-light text-muted border">Riwayat Pribadi</span>
                    </div>
                    <?php if ($recentBookings === []): ?>
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-ticket-perforated fs-2 d-block mb-2"></i>
                            <p class="small mb-3">Belum ada transaksi pemesanan tiket.</p>
                            <a href="<?= site_url('/') ?>#populer" class="btn btn-secondary-custom btn-sm">Jelajahi Acara</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Kode Booking</th>
                                        <th>Acara</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentBookings as $b): ?>
                                        <tr>
                                            <td class="fw-semibold small"><a href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>" class="text-decoration-none"><?= esc($b['booking_code']) ?></a></td>
                                            <td class="small"><?= esc($b['event_name']) ?></td>
                                            <td class="small">Rp<?= number_format((float) $b['total_amount'], 0, ',', '.') ?></td>
                                            <td><span class="badge bg-secondary"><?= esc($b['status']) ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: 16px;">
                    <h5 class="fw-bold mb-3" style="color: #123B72;">Aktivitas Terakhir</h5>
                    <?php if ($recentActivities === []): ?>
                        <p class="small text-muted mb-0">Belum ada aktivitas tercatat.</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($recentActivities as $act): ?>
                                <li class="list-group-item px-0 py-2">
                                    <div class="d-flex justify-content-between small">
                                        <span class="fw-semibold"><?= esc($act['activity']) ?></span>
                                        <span class="text-muted"><?= esc((string) $act['created_at']) ?></span>
                                    </div>
                                    <div class="small text-muted"><?= esc((string) $act['description']) ?></div>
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
