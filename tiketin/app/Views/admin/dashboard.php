<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<!-- KPI Summary Cards (PRD 9.4) -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm p-3 h-100" style="border-radius: 14px;">
            <div class="small text-muted mb-1">Total Acara</div>
            <div class="h3 fw-bold mb-0" style="color: #123B72;"><?= esc((string) $stats['total_events']) ?></div>
            <div class="small text-muted mt-1">Kuota tersedia: <?= esc((string) $stats['total_available']) ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm p-3 h-100" style="border-radius: 14px;">
            <div class="small text-muted mb-1">Tiket Terjual</div>
            <div class="h3 fw-bold mb-0 text-primary"><?= esc((string) $stats['total_sold']) ?></div>
            <div class="small text-muted mt-1">Dari <?= esc((string) $stats['total_quota']) ?> total kuota</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm p-3 h-100" style="border-radius: 14px;">
            <div class="small text-muted mb-1">Pendapatan Terverifikasi</div>
            <div class="h4 fw-bold mb-0 text-success">Rp<?= number_format((float) $stats['total_revenue'], 0, ',', '.') ?></div>
            <div class="small text-muted mt-1"><?= esc((string) $stats['total_bookings']) ?> total booking</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm p-3 h-100" style="border-radius: 14px;">
            <div class="small text-muted mb-1">Kehadiran Check-in</div>
            <div class="h3 fw-bold mb-0 text-warning"><?= esc((string) $stats['total_checkins']) ?> / <?= esc((string) $stats['total_etickets']) ?></div>
            <div class="small text-muted mt-1">Tingkat hadir: <?= esc((string) $stats['checkin_rate']) ?>%</div>
        </div>
    </div>
</div>

<!-- Chart Penjualan + Acara Populer -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: 16px;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0" style="color: #123B72;">Grafik Pendapatan 7 Hari Terakhir</h6>
                <a href="<?= site_url('admin/reports') ?>" class="btn btn-outline-primary-custom btn-sm">Buka Laporan</a>
            </div>
            <canvas id="salesTrendChart" height="110"></canvas>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: 16px;">
            <h6 class="fw-bold mb-3" style="color: #123B72;">Acara Terpopuler</h6>
            <?php if ($stats['popular_events'] === []): ?>
                <p class="small text-muted mb-0">Belum ada data acara.</p>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($stats['popular_events'] as $ev): ?>
                        <li class="list-group-item px-0 py-2">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="small fw-semibold"><?= esc($ev['event_name']) ?></div>
                                <span class="badge bg-primary-subtle text-primary"><?= esc((string) $ev['sold_qty']) ?> terjual</span>
                            </div>
                            <div class="small text-muted">
                                <?= esc($ev['event_date']) ?> • Rp<?= number_format((float) $ev['revenue'], 0, ',', '.') ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Transaksi Terbaru -->
<div class="card border-0 shadow-sm p-4" style="border-radius: 16px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0" style="color: #123B72;">Transaksi Booking Terbaru</h6>
        <a href="<?= site_url('admin/bookings') ?>" class="small text-decoration-none">Lihat Semua</a>
    </div>
    <?php if ($stats['recent_bookings'] === []): ?>
        <p class="small text-muted mb-0">Belum ada transaksi booking.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Kode</th><th>Customer</th><th>Acara</th><th>Total</th><th>Status</th><th>Tanggal</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($stats['recent_bookings'] as $b): ?>
                        <tr>
                            <td class="small fw-semibold"><a href="<?= site_url('admin/bookings/' . $b['id']) ?>"><?= esc($b['booking_code']) ?></a></td>
                            <td class="small"><?= esc($b['customer_name']) ?></td>
                            <td class="small"><?= esc($b['event_name']) ?></td>
                            <td class="small fw-semibold">Rp<?= number_format((float) $b['total_amount'], 0, ',', '.') ?></td>
                            <td><span class="badge bg-secondary"><?= esc($b['status']) ?></span></td>
                            <td class="small text-muted"><?= esc((string) $b['booking_date']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(() => {
    const ctx = document.getElementById('salesTrendChart');
    if (!ctx || !window.Chart) return;
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($stats['trend']['labels']) ?>,
            datasets: [{
                label: 'Pendapatan (Rp)',
                data: <?= json_encode($stats['trend']['revenues']) ?>,
                backgroundColor: '#2563EB',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true } }
        }
    });
})();
</script>
<?= $this->endSection() ?>
