<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>

<?php
$formatRupiah = static fn (float $amount): string => 'Rp' . number_format($amount, 0, ',', '.');
$monthsId     = [
    1 => 'JAN', 2 => 'FEB', 3 => 'MAR', 4 => 'APR',
    5 => 'MEI', 6 => 'JUN', 7 => 'JUL', 8 => 'AGU',
    9 => 'SEP', 10 => 'OKT', 11 => 'NOV', 12 => 'DES',
];

$featuredEvent   = $popularEvents[0] ?? ($latestEvents[0] ?? null);
$featuredSoldOut = $featuredEvent !== null
    && ((int) ($featuredEvent['quota'] ?? 0) > 0 && (int) ($featuredEvent['available_qty'] ?? 0) <= 0);
$featuredStamp   = 'Jadwal aktif';
if ($featuredEvent !== null && ! empty($featuredEvent['event_date'])) {
    $fTs = strtotime((string) $featuredEvent['event_date']);
    if ($fTs !== false) {
        $featuredStamp = date('d', $fTs) . ' ' . ($monthsId[(int) date('n', $fTs)] ?? strtoupper(date('M', $fTs)));
    }
}

$sections = [
    [
        'id'       => 'populer',
        'title'    => 'Event populer',
        'subtitle' => 'Acara dengan pemesanan tercepat yang sedang dibuka.',
        'ctaLabel' => 'Lihat semua acara',
        'events'   => $popularEvents,
        'empty'    => 'Belum ada acara yang dipublikasikan.',
    ],
    [
        'id'       => 'terbaru',
        'title'    => 'Jadwal terbaru',
        'subtitle' => 'Acara yang baru saja membuka penjualan tiket di TIKETIN.',
        'ctaLabel' => 'Buka katalog lengkap',
        'events'   => $latestEvents,
        'empty'    => 'Belum ada jadwal acara terbaru.',
    ],
];
?>

<!-- HERO SECTION: Asymmetric Box-Office Stub Hero -->
<section id="beranda" class="hero-section tiketin-photo-banner">
    <div class="container">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-7 hero-reveal">
                <h1 class="hero-title mb-3">
                    Pesan tiket acara lebih cepat dengan QR siap pindai.
                </h1>
                <p class="hero-subtitle mb-4">
                    Dari seminar teknologi, konser musik, hingga festival kreatif. Bandingkan kategori tiket dengan kuota real-time dan terima e-ticket PDF segera setelah pembayaran selesai.
                </p>

                <form method="get" action="<?= site_url('events') ?>" class="hero-search-card p-2 mb-4">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-0 text-ink-muted">
                                    <i class="bi bi-search"></i>
                                </span>
                                <input type="text" name="q" class="form-control border-0 bg-transparent" placeholder="Cari nama acara atau lokasi...">
                            </div>
                        </div>
                        <div class="col-md-4 border-start-md">
                            <select name="category" class="form-select border-0 bg-transparent" aria-label="Pilih kategori acara">
                                <option value="">Semua kategori</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= esc($cat['slug']) ?>"><?= esc($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 d-grid">
                            <button type="submit" class="btn btn-hanko py-2">
                                Cari acara
                            </button>
                        </div>
                    </div>
                </form>

                <div class="d-flex flex-wrap gap-4 hero-assurances">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-qr-code-scan"></i>
                        <span>Validasi QR anti-duplikat</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-file-earmark-pdf"></i>
                        <span>E-Ticket PDF instan</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-shield-check"></i>
                        <span>Stok terkunci saat checkout</span>
                    </div>
                </div>
            </div>

            <!-- Sobekan Tiket Fisik Unggulan di Sisi Kanan -->
            <div class="col-lg-5 d-none d-lg-block hero-reveal-stub">
                <div class="hero-stub-card <?= $featuredSoldOut ? 'is-sold-out' : '' ?>">
                    <div class="hero-stub-head">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="hanko-stamp">Acara unggulan</span>
                            <span class="small fw-semibold tabular-nums text-ink-muted">
                                <?= esc($featuredStamp) ?>
                            </span>
                        </div>
                        <h2 class="hero-stub-title mb-2">
                            <?= esc($featuredEvent['event_name'] ?? 'TIKETIN Digital Event Pass') ?>
                        </h2>
                        <div class="hero-stub-meta d-flex flex-column gap-1 mb-3">
                            <div>
                                <i class="bi bi-geo-alt me-1"></i>
                                <?= esc($featuredEvent['venue'] ?? 'Berbagai venue pilihan di Indonesia') ?>
                            </div>
                            <div class="tabular-nums">
                                <i class="bi bi-clock me-1"></i>
                                <?php if ($featuredEvent !== null): ?>
                                    <?= esc(substr((string) $featuredEvent['start_time'], 0, 5)) ?> - <?= esc(substr((string) $featuredEvent['end_time'], 0, 5)) ?> WIB
                                <?php else: ?>
                                    Jadwal real-time
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                            <div>
                                <div class="price-label">Mulai dari</div>
                                <div class="price-value tabular-nums <?= $featuredSoldOut ? 'text-ink-muted' : '' ?>">
                                    <?= esc($formatRupiah((float) ($featuredEvent['min_price'] ?? 0))) ?>
                                </div>
                            </div>
                            <div class="text-end">
                                <div class="price-label">Sisa kuota</div>
                                <div class="small fw-bold tabular-nums <?= $featuredSoldOut ? 'text-ink-muted' : 'text-ink' ?>">
                                    <?= esc((string) ($featuredEvent['available_qty'] ?? 0)) ?> tiket
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ($featuredSoldOut): ?>
                        <?= view('partials/sold_tear_out', ['variant' => 'hero']) ?>
                    <?php else: ?>
                        <div class="stub-seam" aria-hidden="true"></div>
                        <div class="hero-stub-foot d-flex align-items-center justify-content-between gap-3">
                            <div>
                                <div class="qr-gate-badge mb-1">
                                    <i class="bi bi-patch-check-fill"></i> Siap dipindai
                                </div>
                                <div class="small text-ink-muted">1 tiket berlaku 1 peserta</div>
                            </div>
                            <a href="<?= site_url($featuredEvent !== null ? 'events/' . $featuredEvent['slug'] : 'events') ?>" class="btn btn-hanko btn-sm px-3 py-2">
                                Beli tiket
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- BOX-OFFICE CATEGORY INDEX STRIP -->
<section id="kategori" class="category-strip-section category-index-strip py-3">
    <div class="container">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="small fw-bold me-2 text-ink-muted">Kategori</span>
            <a href="<?= site_url('events') ?>" class="category-chip active">
                <span>Semua acara</span>
                <span class="category-chip-count tabular-nums"><?= esc((string) $totalPublished) ?></span>
            </a>
            <?php foreach ($categories as $cat): ?>
                <a href="<?= site_url('events?category=' . urlencode($cat['slug'])) ?>" class="category-chip">
                    <i class="bi <?= esc($cat['icon']) ?>"></i>
                    <span><?= esc($cat['name']) ?></span>
                    <span class="category-chip-count tabular-nums"><?= esc((string) $cat['count']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- EVENT POPULER & JADWAL TERBARU (Uniform Ticket-Stub Cards) -->
<?php foreach ($sections as $idx => $sec): ?>
    <section id="<?= esc($sec['id']) ?>" class="<?= $idx === 0 ? 'pt-5 pb-4' : 'pt-4 pb-5' ?>">
        <div class="container">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-2">
                <div>
                    <h2 class="section-title mb-1"><?= esc($sec['title']) ?></h2>
                    <p class="section-lead mb-0"><?= esc($sec['subtitle']) ?></p>
                </div>
                <a href="<?= site_url('events') ?>" class="link-action align-self-start align-self-md-end">
                    <?= esc($sec['ctaLabel']) ?>
                </a>
            </div>

            <?php if ($sec['events'] === []): ?>
                <div class="empty-state-box text-center py-5 px-3">
                    <i class="bi bi-calendar-event fs-2 d-block mb-2 text-ink-muted"></i>
                    <p class="small text-ink-muted mb-3"><?= esc($sec['empty']) ?></p>
                    <a href="<?= site_url('login') ?>" class="btn btn-ink-outline btn-sm px-3">Masuk sebagai pengelola</a>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($sec['events'] as $event): ?>
                        <div class="col-md-6 col-lg-3">
                            <?= view('partials/event_stub_card', ['event' => $event, 'headingTag' => 'h3']) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endforeach; ?>

<!-- ALUR PEMESANAN (Horizontal Architectural Rail) -->
<section id="cara-pesan" class="step-rail-section step-rail py-5">
    <div class="container">
        <div class="mb-4">
            <h2 class="section-title mb-1">Cara pemesanan tiket</h2>
            <p class="section-lead mb-0">Empat tahap dari memilih kategori hingga pemindaian QR Code di pintu masuk.</p>
        </div>

        <div class="row g-4 step-rail-row">
            <?php
            $steps = [
                ['num' => '1', 'title' => 'Pilih acara dan tiket', 'desc' => 'Cari jadwal yang cocok lalu tentukan kategori tiket serta jumlah kursi.'],
                ['num' => '2', 'title' => 'Kunci kuota dan bayar', 'desc' => 'Stok otomatis direservasi selama batas waktu pembayaran lewat QRIS atau virtual account.'],
                ['num' => '3', 'title' => 'Unduh e-ticket PDF', 'desc' => 'Setelah lunas, tiap tiket menerbitkan dokumen PDF dengan token QR unik.'],
                ['num' => '4', 'title' => 'Pindai saat check-in', 'desc' => 'Petugas memvalidasi QR Code secara atomik untuk mencegah pemakaian ganda.'],
            ];
            ?>
            <?php foreach ($steps as $st): ?>
                <div class="col-md-6 col-lg-3 step-rail-item">
                    <div class="step-rail-head d-flex align-items-center mb-3">
                        <span class="step-badge tabular-nums"><?= esc($st['num']) ?></span>
                    </div>
                    <h3 class="h6 fw-bold mb-1 text-ink"><?= esc($st['title']) ?></h3>
                    <p class="small text-ink-muted mb-0" style="max-width: 34ch; line-height: 1.6;"><?= esc($st['desc']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- CTA PENYELENGGARA (Graphite Solid Architectural Block) -->
<section class="py-5">
    <div class="container">
        <div class="organizer-cta-block p-4 p-lg-5">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <h2 class="h3 fw-bold text-white mb-2">Kelola penjualan tiket dan validasi gerbang dalam satu portal.</h2>
                    <p class="small mb-0" style="color: rgba(255,255,255,0.75); max-width: 56ch; line-height: 1.65;">
                        Pantau kuota per kategori, verifikasi transaksi, validasi QR Code petugas di lokasi, dan ekspor laporan kehadiran ke PDF atau Excel.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="<?= site_url(in_array((string) session()->get('role_slug'), ['admin', 'organizer'], true) ? 'admin/events/new' : 'login') ?>" class="btn btn-hanko px-4 py-2">
                        Mulai kelola acara
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
