<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>

<?php
$formatRupiah = static fn (float $amount): string => 'Rp' . number_format($amount, 0, ',', '.');
?>

<!-- HERO SECTION -->
<section id="beranda" class="hero-section">
    <div class="container position-relative">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-7">
                <span class="hero-pill d-inline-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-qr-code-scan text-warning"></i>
                    <span>Pemesanan Tiket Online &amp; E-Ticket QR Instan</span>
                </span>
                <h1 class="hero-title mb-3">
                    Temukan &amp; Pesan Tiket Acara Favorit Anda Lebih Cepat
                </h1>
                <p class="hero-subtitle mb-4">
                    Dari seminar, konser, hingga festival komunitas—cari acara, pilih kategori tiket secara transparan, dan terima e-ticket ber-QR Code langsung tanpa antre fisik.
                </p>

                <!-- Form Pencarian Acara diarahkan ke Katalog Publik GET /events (PRD 9.2) -->
                <form method="get" action="<?= site_url('events') ?>" class="hero-search-card p-2 p-md-3 mb-4">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-0 text-muted">
                                    <i class="bi bi-search"></i>
                                </span>
                                <input type="text" name="q" class="form-control border-0 shadow-none" placeholder="Cari nama acara atau lokasi...">
                            </div>
                        </div>
                        <div class="col-md-4 border-start-md">
                            <select name="category" class="form-select border-0 shadow-none" aria-label="Pilih kategori acara">
                                <option value="">Semua Kategori</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= esc($cat['slug']) ?>"><?= esc($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 d-grid">
                            <button type="submit" class="btn btn-accent-custom fw-semibold py-2">
                                <i class="bi bi-search me-1"></i> Cari Acara
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Highlight Keunggulan -->
                <div class="d-flex flex-wrap gap-3 gap-md-4 hero-highlights">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-lightning-charge-fill text-warning"></i>
                        <span>E-Ticket Terbit Cepat</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-shield-check text-warning"></i>
                        <span>Validasi QR Anti-Duplikat</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-check2-circle text-warning"></i>
                        <span>Stok Kuota Transparan</span>
                    </div>
                </div>
            </div>

            <!-- Visual Preview E-Ticket Card di Sisi Kanan Hero -->
            <div class="col-lg-5 d-none d-lg-block">
                <div class="hero-ticket-preview">
                    <div class="ticket-preview-top p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="badge bg-warning text-dark fw-semibold">E-TICKET VALID</span>
                            <span class="small text-white-50">#TKT-QR-READY</span>
                        </div>
                        <h5 class="text-white fw-bold mb-1">
                            <?= esc($popularEvents[0]['event_name'] ?? 'TIKETIN Digital Event Pass') ?>
                        </h5>
                        <p class="small text-white-50 mb-3">
                            <?= esc($popularEvents[0]['venue'] ?? 'Berbagai Venue Pilihan di Indonesia') ?>
                        </p>
                        <div class="row g-2 small text-white">
                            <div class="col-6">
                                <div class="text-white-50">Tanggal</div>
                                <div class="fw-semibold"><?= esc($popularEvents[0]['event_date'] ?? 'Jadwal Real-time') ?></div>
                            </div>
                            <div class="col-6">
                                <div class="text-white-50">Mulai Dari</div>
                                <div class="fw-semibold"><?= esc($formatRupiah((float) ($popularEvents[0]['min_price'] ?? 0))) ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="ticket-perforation"></div>
                    <div class="ticket-preview-bottom p-4 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="small text-muted">Status Check-in</div>
                            <div class="fw-bold text-success d-flex align-items-center gap-1">
                                <i class="bi bi-patch-check-fill"></i> Siap Dipindai
                            </div>
                            <div class="small text-muted mt-1">1 Tiket = 1 Peserta</div>
                        </div>
                        <div class="qr-mock-box d-flex align-items-center justify-content-center" aria-hidden="true">
                            <i class="bi bi-qr-code"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- KATEGORI ACARA (PRD 1.3 & 9.2) -->
<section id="kategori" class="py-5">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-2">
            <div>
                <span class="section-eyebrow">Eksplorasi Jenis Tiket</span>
                <h2 class="section-title mb-1">Kategori Acara</h2>
                <p class="section-subtitle mb-0">Pilih kategori sesuai minat Anda untuk melihat acara yang tersedia.</p>
            </div>
            <a href="<?= site_url('events') ?>" class="btn btn-sm btn-outline-primary-custom align-self-start align-self-md-end">
                Semua Acara (<?= esc((string) $totalPublished) ?>)
            </a>
        </div>

        <div class="row g-3 row-cols-2 row-cols-md-3 row-cols-lg-5">
            <?php foreach ($categories as $cat): ?>
                <div class="col">
                    <a href="<?= site_url('events?category=' . urlencode($cat['slug'])) ?>" class="category-card d-block w-100 text-start text-decoration-none h-100">
                        <div class="category-icon mb-3">
                            <i class="bi <?= esc($cat['icon']) ?>"></i>
                        </div>
                        <h6 class="category-name mb-1"><?= esc($cat['name']) ?></h6>
                        <p class="category-meta mb-0"><?= esc((string) $cat['count']) ?> acara tersedia</p>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- EVENT POPULER (PRD 9.2) -->
<section id="populer" class="py-4">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-2">
            <div>
                <span class="section-eyebrow">Paling Diminati</span>
                <h2 class="section-title mb-1">Event Populer</h2>
                <p class="section-subtitle mb-0">Acara pilihan yang sedang dibuka—amankan kuota sebelum habis.</p>
            </div>
            <a href="<?= site_url('events') ?>" class="text-decoration-none fw-semibold link-secondary-custom">
                Lihat Semua Acara <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <?php if ($popularEvents === []): ?>
            <div class="empty-filter-state text-center py-5">
                <i class="bi bi-calendar-event fs-2 text-muted d-block mb-2"></i>
                <p class="text-muted mb-2">Belum ada acara yang dipublikasikan.</p>
                <a href="<?= site_url('login') ?>" class="btn btn-outline-primary-custom btn-sm">Masuk sebagai Admin / Organizer</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($popularEvents as $event): ?>
                    <?php
                    $soldPercent = $event['quota'] > 0 ? (int) round(($event['sold_qty'] / $event['quota']) * 100) : 0;
                    ?>
                    <div class="col-md-6 col-lg-3">
                        <article class="card event-card h-100 border-0">
                            <?php if (! empty($event['poster'])): ?>
                                <div class="event-poster p-0" style="background: #123B72;">
                                    <img src="<?= base_url('uploads/posters/' . rawurlencode((string) $event['poster'])) ?>" alt="<?= esc($event['event_name']) ?>" class="w-100 h-100" style="object-fit: cover;">
                                    <span class="badge event-cat-badge position-absolute top-0 start-0 m-2"><?= esc($event['category_name']) ?></span>
                                    <span class="event-date-pill position-absolute bottom-0 start-0 m-2">
                                        <i class="bi bi-calendar-event me-1"></i> <?= esc($event['event_date']) ?>
                                    </span>
                                </div>
                            <?php else: ?>
                                <div class="event-poster" style="background: <?= esc($event['gradient']) ?>;">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <span class="badge event-cat-badge"><?= esc($event['category_name']) ?></span>
                                        <span class="badge event-accent-badge">Populer</span>
                                    </div>
                                    <div class="event-poster-icon" aria-hidden="true">
                                        <i class="bi <?= esc($event['icon']) ?>"></i>
                                    </div>
                                    <div class="event-date-pill">
                                        <i class="bi bi-calendar-event me-1"></i> <?= esc($event['event_date']) ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="card-body d-flex flex-column p-3">
                                <h5 class="event-title mb-2"><?= esc($event['event_name']) ?></h5>

                                <div class="event-meta small text-muted mb-2">
                                    <div class="mb-1 text-truncate">
                                        <i class="bi bi-clock me-1 text-primary"></i>
                                        <?= esc(substr((string) $event['start_time'], 0, 5)) ?> – <?= esc(substr((string) $event['end_time'], 0, 5)) ?> WIB
                                    </div>
                                    <div class="text-truncate">
                                        <i class="bi bi-geo-alt me-1 text-primary"></i>
                                        <?= esc($event['venue']) ?>
                                    </div>
                                </div>

                                <div class="mt-auto pt-2">
                                    <div class="d-flex justify-content-between small mb-1">
                                        <span class="text-muted">Sisa kuota</span>
                                        <span class="fw-semibold <?= $event['available_qty'] <= 20 ? 'text-danger' : 'text-dark' ?>">
                                            <?= esc((string) $event['available_qty']) ?> tiket
                                        </span>
                                    </div>
                                    <div class="progress mb-3" style="height: 5px;">
                                        <div class="progress-bar <?= $soldPercent >= 85 ? 'bg-warning' : 'bg-primary' ?>" role="progressbar" style="width: <?= $soldPercent ?>%;"></div>
                                    </div>

                                    <div class="d-flex align-items-center justify-content-between gap-2 pt-2 border-top">
                                        <div>
                                            <div class="price-label">Mulai dari</div>
                                            <div class="price-value"><?= esc($formatRupiah((float) $event['min_price'])) ?></div>
                                        </div>
                                        <a href="<?= site_url('events/' . $event['slug']) ?>" class="btn btn-secondary-custom btn-sm px-3">
                                            Detail &amp; Pesan
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- EVENT TERBARU (PRD 9.2) -->
<section id="terbaru" class="py-5">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-2">
            <div>
                <span class="section-eyebrow">Baru Dipublikasikan</span>
                <h2 class="section-title mb-1">Event Terbaru</h2>
                <p class="section-subtitle mb-0">Jadwal acara terbaru yang baru saja dibuka penjualannya di TIKETIN.</p>
            </div>
            <a href="<?= site_url('events') ?>" class="small text-decoration-none link-secondary-custom fw-semibold">
                Jelajahi Katalog Lengkap <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <?php if ($latestEvents === []): ?>
            <div class="empty-filter-state text-center py-4">
                <p class="text-muted small mb-0">Belum ada jadwal acara terbaru.</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($latestEvents as $event): ?>
                    <div class="col-md-6 col-lg-3">
                        <article class="card event-card h-100 border-0">
                            <?php if (! empty($event['poster'])): ?>
                                <div class="event-poster p-0" style="background: #123B72;">
                                    <img src="<?= base_url('uploads/posters/' . rawurlencode((string) $event['poster'])) ?>" alt="<?= esc($event['event_name']) ?>" class="w-100 h-100" style="object-fit: cover;">
                                    <span class="badge event-cat-badge position-absolute top-0 start-0 m-2"><?= esc($event['category_name']) ?></span>
                                    <span class="event-date-pill position-absolute bottom-0 start-0 m-2">
                                        <i class="bi bi-calendar-event me-1"></i> <?= esc($event['event_date']) ?>
                                    </span>
                                </div>
                            <?php else: ?>
                                <div class="event-poster" style="background: <?= esc($event['gradient']) ?>;">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <span class="badge event-cat-badge"><?= esc($event['category_name']) ?></span>
                                        <span class="badge bg-white text-primary fw-semibold">Terbaru</span>
                                    </div>
                                    <div class="event-poster-icon" aria-hidden="true">
                                        <i class="bi <?= esc($event['icon']) ?>"></i>
                                    </div>
                                    <div class="event-date-pill">
                                        <i class="bi bi-calendar-event me-1"></i> <?= esc($event['event_date']) ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="card-body d-flex flex-column p-3">
                                <h5 class="event-title mb-2"><?= esc($event['event_name']) ?></h5>

                                <div class="event-meta small text-muted mb-3">
                                    <div class="mb-1 text-truncate">
                                        <i class="bi bi-clock me-1 text-primary"></i>
                                        <?= esc(substr((string) $event['start_time'], 0, 5)) ?> – <?= esc(substr((string) $event['end_time'], 0, 5)) ?> WIB
                                    </div>
                                    <div class="text-truncate">
                                        <i class="bi bi-geo-alt me-1 text-primary"></i>
                                        <?= esc($event['venue']) ?>
                                    </div>
                                </div>

                                <div class="mt-auto pt-2 border-top d-flex align-items-center justify-content-between gap-2">
                                    <div>
                                        <div class="price-label">Mulai dari</div>
                                        <div class="price-value"><?= esc($formatRupiah((float) $event['min_price'])) ?></div>
                                    </div>
                                    <a href="<?= site_url('events/' . $event['slug']) ?>" class="btn btn-outline-primary-custom btn-sm px-3">
                                        Pesan Tiket
                                    </a>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- CARA PESAN / ALUR END-TO-END (PRD 5.1) -->
<section id="cara-pesan" class="py-5 bg-white border-top border-bottom">
    <div class="container">
        <div class="text-center max-w-640 mx-auto mb-5">
            <span class="section-eyebrow">Mudah &amp; Transparan</span>
            <h2 class="section-title mb-2">Cara Pemesanan Tiket di TIKETIN</h2>
            <p class="section-subtitle mb-0">Empat langkah praktis dari memilih acara hingga check-in di lokasi tanpa tiket fisik.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="step-card h-100 p-4">
                    <div class="step-number mb-3">01</div>
                    <h6 class="fw-bold mb-2">Pilih Acara &amp; Tiket</h6>
                    <p class="small text-muted mb-0">Cari acara favorit, cek kuota real-time, lalu pilih kategori tiket (Early Bird, Regular, atau VIP).</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="step-card h-100 p-4">
                    <div class="step-number mb-3">02</div>
                    <h6 class="fw-bold mb-2">Booking &amp; Pembayaran</h6>
                    <p class="small text-muted mb-0">Stok otomatis direservasi selama batas waktu bayar dengan pilihan Virtual Account, QRIS, maupun e-wallet.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="step-card h-100 p-4">
                    <div class="step-number mb-3">03</div>
                    <h6 class="fw-bold mb-2">Terima E-Ticket QR</h6>
                    <p class="small text-muted mb-0">Begitu pembayaran terverifikasi, e-ticket PDF lengkap dengan token QR Code unik langsung tersedia.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="step-card h-100 p-4">
                    <div class="step-number mb-3">04</div>
                    <h6 class="fw-bold mb-2">Scan &amp; Check-in</h6>
                    <p class="small text-muted mb-0">Tunjukkan QR Code ke petugas di pintu masuk untuk validasi instan dan pencegahan tiket ganda.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA PENYELENGGARA ACARA (EVENT ORGANIZER) -->
<section class="py-5">
    <div class="container">
        <div class="organizer-cta p-4 p-lg-5">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="badge bg-warning text-dark fw-semibold mb-2">Untuk Penyelenggara Acara</span>
                    <h3 class="text-white fw-bold mb-2">Kelola Acara, Kuota Tiket, &amp; Check-in dalam Satu Dashboard</h3>
                    <p class="text-white-50 mb-0">
                        Pantau penjualan per kategori, verifikasi pembayaran, validasi QR Code di lokasi, dan unduh laporan kehadiran dalam format PDF atau Excel.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="<?= site_url(in_array((string) session()->get('role_slug'), ['admin', 'organizer'], true) ? 'admin/events/new' : 'login') ?>" class="btn btn-accent-custom btn-lg fw-semibold px-4">
                        <i class="bi bi-calendar-plus me-2"></i> Buat Acara Sekarang
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
