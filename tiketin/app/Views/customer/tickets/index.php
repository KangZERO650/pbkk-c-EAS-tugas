<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <h1 class="section-title mb-1">E-Ticket dan QR Code saya</h1>
                <p class="section-lead mb-0">Tunjukkan kode QR ke petugas gerbang check-in atau unduh versi PDF resmi.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= site_url('customer/bookings') ?>" class="btn btn-ink-outline btn-sm px-3">Riwayat booking</a>
                <a href="<?= site_url('customer/dashboard') ?>" class="btn btn-ink btn-sm px-3">Dashboard</a>
            </div>
        </div>

        <?php if ($tickets === []): ?>
            <div class="empty-state-box p-5 text-center">
                <i class="bi bi-qr-code fs-1 text-ink-muted d-block mb-2"></i>
                <h2 class="h5 fw-bold text-ink mb-1">Belum ada e-ticket aktif</h2>
                <p class="small text-ink-muted mb-3">E-Ticket akan otomatis diterbitkan segera setelah pembayaran Anda terverifikasi.</p>
                <a href="<?= site_url('events') ?>" class="btn btn-hanko btn-sm px-4">Jelajahi acara</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($tickets as $t): ?>
                    <?php
                    $statusChip = match ($t['status']) {
                        'Valid'     => 'badge-chip-gate',
                        'Cancelled' => 'badge-chip-hanko',
                        default     => '',
                    };
                    ?>
                    <div class="col-lg-6">
                        <article class="eticket-stub-card">
                            <div class="eticket-stub-head d-flex justify-content-between align-items-center gap-2" style="border-bottom: 3px solid var(--hanko);">
                                <div>
                                    <div style="font-size: 0.72rem; color: rgba(255,255,255,0.68);">Kode tiket</div>
                                    <div class="fw-bold tabular-nums"><?= esc($t['ticket_code']) ?></div>
                                </div>
                                <span class="badge-chip <?= $statusChip ?>"><?= esc($t['status']) ?></span>
                            </div>

                            <div class="p-4 flex-grow-1">
                                <div class="row g-3 align-items-center">
                                    <div class="col-sm-8">
                                        <span class="badge-chip mb-2"><?= esc($t['ticket_name']) ?></span>
                                        <h2 class="h5 fw-bold text-ink mb-2"><?= esc($t['event_name']) ?></h2>
                                        <div class="small text-ink-muted mb-3 d-flex flex-column gap-1">
                                            <div class="tabular-nums">
                                                <i class="bi bi-calendar-event text-ink me-1"></i> <?= esc($t['event_date']) ?>, <?= esc(substr((string) $t['start_time'], 0, 5)) ?> WIB
                                            </div>
                                            <div>
                                                <i class="bi bi-geo-alt text-ink me-1"></i> <?= esc($t['venue']) ?>
                                            </div>
                                        </div>
                                        <div class="small border-top pt-2">
                                            <div class="text-ink"><strong>Peserta:</strong> <?= esc($t['attendee_name']) ?></div>
                                            <div class="text-ink-muted tabular-nums">Booking: <code class="text-ink"><?= esc($t['booking_code']) ?></code></div>
                                        </div>
                                    </div>

                                    <div class="col-sm-4 text-center">
                                        <div class="eticket-stub-qr mb-2">
                                            <img src="<?= esc($t['qr_data_uri']) ?>" alt="QR <?= esc($t['ticket_code']) ?>" class="img-fluid" style="max-width: 126px;">
                                        </div>
                                        <div class="text-ink-muted" style="font-size: 0.72rem;">Pindai di gerbang masuk</div>
                                    </div>
                                </div>
                            </div>

                            <div class="stub-seam" aria-hidden="true"></div>

                            <div class="px-4 py-3 d-flex justify-content-between align-items-center gap-2" style="background: #FAFAFA;">
                                <span class="small text-ink-muted tabular-nums">Terbit: <?= esc((string) $t['issued_at']) ?></span>
                                <a href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>" class="btn btn-hanko btn-sm px-3">
                                    <i class="bi bi-file-earmark-pdf me-1"></i> Unduh PDF
                                </a>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?= $this->endSection() ?>
