<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <span class="section-eyebrow">Customer Portal</span>
                <h2 class="section-title mb-0">Riwayat Pemesanan</h2>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= site_url('events') ?>" class="btn btn-secondary-custom btn-sm px-3">Pesan Tiket Baru</a>
                <a href="<?= site_url('customer/dashboard') ?>" class="btn btn-outline-primary-custom btn-sm px-3">Dashboard</a>
            </div>
        </div>

        <?php if ($bookings === []): ?>
            <div class="card border-0 shadow-sm p-5 text-center" style="border-radius: 16px;">
                <i class="bi bi-receipt fs-1 text-muted d-block mb-2"></i>
                <h5 class="fw-bold mb-1" style="color: #123B72;">Belum Ada Pemesanan</h5>
                <p class="small text-muted mb-3">Cari acara menarik dan pesan tiket Anda sekarang.</p>
                <a href="<?= site_url('events') ?>" class="btn btn-secondary-custom btn-sm px-4">Lihat Katalog Acara</a>
            </div>
        <?php else: ?>
            <div class="card border-0 shadow-sm p-3" style="border-radius: 16px;">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Kode Booking</th>
                                <th>Acara</th>
                                <th>Tanggal Pesan</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $b): ?>
                                <?php
                                $badge = match ($b['status']) {
                                    'Paid'      => 'bg-success',
                                    'Pending'   => 'bg-warning text-dark',
                                    'Expired'   => 'bg-secondary',
                                    'Cancelled' => 'bg-danger',
                                    default     => 'bg-info',
                                };
                                ?>
                                <tr>
                                    <td class="fw-bold small"><?= esc($b['booking_code']) ?></td>
                                    <td class="small">
                                        <div class="fw-semibold"><?= esc($b['event_name']) ?></div>
                                        <div class="text-muted" style="font-size: 0.78rem;"><?= esc($b['event_date']) ?> • <?= esc($b['venue']) ?></div>
                                    </td>
                                    <td class="small text-muted"><?= esc((string) $b['booking_date']) ?></td>
                                    <td class="small fw-semibold">Rp<?= number_format((float) $b['total_amount'], 0, ',', '.') ?></td>
                                    <td><span class="badge <?= $badge ?>"><?= esc($b['status']) ?></span></td>
                                    <td class="text-end">
                                        <a href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>" class="btn btn-outline-primary-custom btn-sm">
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
