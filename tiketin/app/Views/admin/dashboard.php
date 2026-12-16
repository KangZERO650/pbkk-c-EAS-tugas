<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<!-- KPI Summary Cards (Hairline 1px) -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <div class="kpi-label">Total acara</div>
                <span class="kpi-icon-box" aria-hidden="true"><i class="bi bi-calendar-event"></i></span>
            </div>
            <div class="kpi-value"><?= esc((string) $stats['total_events']) ?></div>
            <div class="small text-ink-muted tabular-nums mt-1">Kuota tersedia: <?= esc((string) $stats['total_available']) ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <div class="kpi-label">Tiket terjual</div>
                <span class="kpi-icon-box" aria-hidden="true"><i class="bi bi-ticket-perforated"></i></span>
            </div>
            <div class="kpi-value"><?= esc((string) $stats['total_sold']) ?></div>
            <div class="small text-ink-muted tabular-nums mt-1">Dari <?= esc((string) $stats['total_quota']) ?> total kuota</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <div class="kpi-label">Pendapatan terverifikasi</div>
                <span class="kpi-icon-box is-gate" aria-hidden="true"><i class="bi bi-cash-stack"></i></span>
            </div>
            <div class="kpi-value text-gate" style="font-size: 1.35rem;">Rp<?= number_format((float) $stats['total_revenue'], 0, ',', '.') ?></div>
            <div class="small text-ink-muted tabular-nums mt-1"><?= esc((string) $stats['total_bookings']) ?> total booking</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <div class="kpi-label">Kehadiran check-in</div>
                <span class="kpi-icon-box is-hanko" aria-hidden="true"><i class="bi bi-qr-code-scan"></i></span>
            </div>
            <div class="kpi-value"><?= esc((string) $stats['total_checkins']) ?> / <?= esc((string) $stats['total_etickets']) ?></div>
            <div class="small text-ink-muted tabular-nums mt-1">Tingkat hadir: <?= esc((string) $stats['checkin_rate']) ?>%</div>
        </div>
    </div>
</div>

<!-- Chart Penjualan + Acara Populer -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="surface-panel p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 fw-bold text-ink mb-0">Grafik pendapatan 7 hari terakhir</h2>
                    <div class="small text-ink-muted">Puncak transaksi harian ditandai Hanko Vermilion</div>
                </div>
                <a href="<?= site_url('admin/reports') ?>" class="btn btn-ink-outline btn-sm">Buka laporan</a>
            </div>
            <canvas id="salesTrendChart" height="110"></canvas>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="surface-panel p-4 h-100">
            <h2 class="h6 fw-bold text-ink mb-3">Acara terpopuler</h2>
            <?php if ($stats['popular_events'] === []): ?>
                <p class="small text-ink-muted mb-0">Belum ada data acara.</p>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($stats['popular_events'] as $ev): ?>
                        <li class="list-group-item px-0 py-2 bg-transparent">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="small fw-semibold text-ink"><?= esc($ev['event_name']) ?></div>
                                <span class="badge-chip tabular-nums"><?= esc((string) $ev['sold_qty']) ?> terjual</span>
                            </div>
                            <div class="small text-ink-muted tabular-nums mt-1">
                                <?= esc($ev['event_date']) ?> | Rp<?= number_format((float) $ev['revenue'], 0, ',', '.') ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Transaksi Terbaru -->
<div class="surface-panel p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold text-ink mb-0">Transaksi booking terbaru</h2>
        <a href="<?= site_url('admin/bookings') ?>" class="link-action small">Lihat semua</a>
    </div>
    <?php if ($stats['recent_bookings'] === []): ?>
        <p class="small text-ink-muted mb-0">Belum ada transaksi booking.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr><th>Kode</th><th>Pelanggan</th><th>Acara</th><th>Total</th><th>Status</th><th>Tanggal</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($stats['recent_bookings'] as $b): ?>
                        <?php
                        $bChip = match ($b['status']) {
                            'Paid'      => 'badge-chip-gate',
                            'Pending'   => 'badge-chip-amber',
                            'Cancelled' => 'badge-chip-hanko',
                            default     => '',
                        };
                        ?>
                        <tr>
                            <td class="small fw-semibold tabular-nums">
                                <a href="<?= site_url('admin/bookings/' . $b['id']) ?>" class="link-action small"><?= esc($b['booking_code']) ?></a>
                            </td>
                            <td class="small text-ink"><?= esc($b['customer_name']) ?></td>
                            <td class="small text-ink"><?= esc($b['event_name']) ?></td>
                            <td class="small fw-semibold tabular-nums text-ink">Rp<?= number_format((float) $b['total_amount'], 0, ',', '.') ?></td>
                            <td><span class="badge-chip <?= $bChip ?>"><?= esc($b['status']) ?></span></td>
                            <td class="small text-ink-muted tabular-nums"><?= esc((string) $b['booking_date']) ?></td>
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
    const values = <?= json_encode($stats['trend']['revenues']) ?>;
    const maxVal = Math.max(0, ...values.map((v) => Number(v) || 0));
    const barColors = values.map((v) => (maxVal > 0 && Number(v) === maxVal ? '#D9381E' : '#1C1F24'));

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($stats['trend']['labels']) ?>,
            datasets: [{
                label: 'Pendapatan (Rp)',
                data: values,
                backgroundColor: barColors,
                borderRadius: 4,
                maxBarThickness: 42
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: '#5A6270' }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: '#ECEEF0' },
                    ticks: { color: '#5A6270' }
                }
            }
        }
    });
})();
</script>
<?= $this->endSection() ?>
