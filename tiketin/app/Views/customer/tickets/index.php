<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <span class="section-eyebrow">My Tickets</span>
                <h2 class="section-title mb-0">E-Ticket &amp; QR Code Saya</h2>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= site_url('customer/bookings') ?>" class="btn btn-outline-primary-custom btn-sm px-3">Riwayat Booking</a>
                <a href="<?= site_url('customer/dashboard') ?>" class="btn btn-secondary-custom btn-sm px-3">Dashboard</a>
            </div>
        </div>

        <?php if ($tickets === []): ?>
            <div class="card border-0 shadow-sm p-5 text-center" style="border-radius: 16px;">
                <i class="bi bi-qr-code fs-1 text-muted d-block mb-2"></i>
                <h5 class="fw-bold mb-1" style="color: #123B72;">Belum Ada E-Ticket Aktif</h5>
                <p class="small text-muted mb-3">E-Ticket akan otomatis diterbitkan segera setelah pembayaran Anda terverifikasi.</p>
                <a href="<?= site_url('events') ?>" class="btn btn-secondary-custom btn-sm px-4">Jelajahi Acara</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($tickets as $t): ?>
                    <?php
                    $statusBadge = match ($t['status']) {
                        'Valid'     => 'bg-success',
                        'Used'      => 'bg-secondary',
                        'Cancelled' => 'bg-danger',
                        default     => 'bg-info',
                    };
                    ?>
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm overflow-hidden h-100" style="border-radius: 18px;">
                            <div class="p-3 px-4 text-white d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #123B72 0%, #2563EB 100%);">
                                <div>
                                    <div class="small text-white-50">Kode Tiket</div>
                                    <div class="fw-bold"><?= esc($t['ticket_code']) ?></div>
                                </div>
                                <span class="badge <?= $statusBadge ?> px-3 py-2"><?= esc($t['status']) ?></span>
                            </div>

                            <div class="card-body p-4">
                                <div class="row g-3 align-items-center">
                                    <div class="col-sm-8">
                                        <span class="badge bg-primary-subtle text-primary mb-2"><?= esc($t['ticket_name']) ?></span>
                                        <h5 class="fw-bold mb-1" style="color: #123B72;"><?= esc($t['event_name']) ?></h5>
                                        <div class="small text-muted mb-2">
                                            <div><i class="bi bi-calendar-event text-primary me-1"></i> <?= esc($t['event_date']) ?> • <?= esc(substr((string) $t['start_time'], 0, 5)) ?> WIB</div>
                                            <div><i class="bi bi-geo-alt text-primary me-1"></i> <?= esc($t['venue']) ?></div>
                                        </div>
                                        <div class="small border-top pt-2 mt-2">
                                            <div><strong>Peserta:</strong> <?= esc($t['attendee_name']) ?></div>
                                            <div class="text-muted">Booking: <code><?= esc($t['booking_code']) ?></code></div>
                                        </div>
                                    </div>

                                    <div class="col-sm-4 text-center">
                                        <img src="<?= esc($t['qr_data_uri']) ?>" alt="QR <?= esc($t['ticket_code']) ?>" class="img-fluid rounded border p-1 bg-white mb-2" style="max-width: 140px;">
                                        <div class="text-muted" style="font-size: 0.7rem;">Tunjukkan ke petugas saat check-in</div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
                                    <span class="small text-muted">Diterbitkan: <?= esc((string) $t['issued_at']) ?></span>
                                    <a href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>" class="btn btn-secondary-custom btn-sm px-3">
                                        <i class="bi bi-file-earmark-pdf me-1"></i> Unduh PDF
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?= $this->endSection() ?>
