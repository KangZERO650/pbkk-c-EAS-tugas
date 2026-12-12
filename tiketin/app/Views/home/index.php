<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<?php
$formatRupiah = static fn (int $amount): string => 'Rp' . number_format($amount, 0, ',', '.');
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

                <!-- Form Pencarian Acara (PRD 9.2) -->
                <form id="heroSearchForm" class="hero-search-card p-2 p-md-3 mb-4" autocomplete="off">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-0 text-muted">
                                    <i class="bi bi-search"></i>
                                </span>
                                <input type="text" id="searchKeyword" class="form-control border-0 shadow-none" placeholder="Cari nama acara atau kota...">
                            </div>
                        </div>
                        <div class="col-md-4 border-start-md">
                            <select id="searchCategory" class="form-select border-0 shadow-none" aria-label="Pilih kategori acara">
                                <option value="all">Semua Kategori</option>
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
                            <span class="small text-white-50">#TKT-2026-0842</span>
                        </div>
                        <h5 class="text-white fw-bold mb-1">Indonesia Tech &amp; AI Summit 2026</h5>
                        <p class="small text-white-50 mb-3">Dyandra Convention Center • Surabaya</p>
                        <div class="row g-2 small text-white">
                            <div class="col-6">
                                <div class="text-white-50">Tanggal</div>
                                <div class="fw-semibold">19 Des 2026</div>
                            </div>
                            <div class="col-6">
                                <div class="text-white-50">Kategori</div>
                                <div class="fw-semibold">VIP Access</div>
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

<!-- FILTER STATUS BANNER (muncul saat search/filter aktif) -->
<div id="activeFilterBar" class="container mt-4 d-none">
    <div class="active-filter-banner d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2">
        <div class="d-flex align-items-center gap-2 small">
            <i class="bi bi-funnel-fill text-primary"></i>
            <span id="activeFilterSummary">Menampilkan hasil filter</span>
        </div>
        <button type="button" id="resetFilterBtn" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-x-lg me-1"></i> Reset Filter
        </button>
    </div>
</div>

<!-- KATEGORI ACARA (PRD 1.3 & 9.2) -->
<section id="kategori" class="py-5">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-2">
            <div>
                <span class="section-eyebrow">Eksplorasi Jenis Tiket</span>
                <h2 class="section-title mb-1">Kategori Acara</h2>
                <p class="section-subtitle mb-0">Pilih kategori sesuai minat Anda untuk menyaring daftar acara.</p>
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary-custom align-self-start align-self-md-end category-chip active" data-category="all">
                Semua Kategori (<?= count($allEvents) ?>)
            </button>
        </div>

        <div class="row g-3 row-cols-2 row-cols-md-3 row-cols-lg-5">
            <?php foreach ($categories as $cat): ?>
                <div class="col">
                    <button type="button" class="category-card w-100 text-start category-chip" data-category="<?= esc($cat['slug']) ?>">
                        <div class="category-icon mb-3">
                            <i class="bi <?= esc($cat['icon']) ?>"></i>
                        </div>
                        <h6 class="category-name mb-1"><?= esc($cat['name']) ?></h6>
                        <p class="category-meta mb-0"><?= esc((string) $cat['count']) ?> acara tersedia</p>
                    </button>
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
                <p class="section-subtitle mb-0">Acara pilihan dengan pemesanan tinggi—amankan kuota sebelum habis.</p>
            </div>
            <a href="#" class="text-decoration-none fw-semibold link-secondary-custom prototype-action" data-action-label="Halaman Daftar Semua Event (/events)">
                Lihat Semua Acara <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row g-4" id="popularEventsGrid">
            <?php foreach ($popularEvents as $event): ?>
                <?php
                $minPrice     = min(array_column($event['tickets'], 'price'));
                $soldPercent  = (int) round(($event['sold_qty'] / max(1, $event['quota'])) * 100);
                $eventPayload = htmlspecialchars(json_encode($event, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                ?>
                <div class="col-md-6 col-lg-3 event-item"
                     data-section="popular"
                     data-category="<?= esc($event['category_slug']) ?>"
                     data-search="<?= esc(strtolower($event['event_name'] . ' ' . $event['category_name'] . ' ' . $event['city'] . ' ' . $event['venue'])) ?>">
                    <article class="card event-card h-100 border-0">
                        <div class="event-poster" style="background: <?= esc($event['gradient']) ?>;">
                            <div class="d-flex justify-content-between align-items-start">
                                <span class="badge event-cat-badge"><?= esc($event['category_name']) ?></span>
                                <span class="badge event-accent-badge"><?= esc($event['badge']) ?></span>
                            </div>
                            <div class="event-poster-icon" aria-hidden="true">
                                <i class="bi <?= esc($event['icon']) ?>"></i>
                            </div>
                            <div class="event-date-pill">
                                <i class="bi bi-calendar-event me-1"></i> <?= esc($event['event_date']) ?>
                            </div>
                        </div>

                        <div class="card-body d-flex flex-column p-3">
                            <h5 class="event-title mb-2"><?= esc($event['event_name']) ?></h5>

                            <div class="event-meta small text-muted mb-2">
                                <div class="mb-1 text-truncate">
                                    <i class="bi bi-clock me-1 text-primary"></i>
                                    <?= esc($event['start_time']) ?> – <?= esc($event['end_time']) ?> WIB
                                </div>
                                <div class="text-truncate">
                                    <i class="bi bi-geo-alt me-1 text-primary"></i>
                                    <?= esc($event['venue']) ?>, <?= esc($event['city']) ?>
                                </div>
                            </div>

                            <div class="mt-auto pt-2">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="text-muted">Sisa kuota</span>
                                    <span class="fw-semibold <?= $event['available_qty'] <= 50 ? 'text-danger' : 'text-dark' ?>">
                                        <?= esc((string) $event['available_qty']) ?> tiket
                                    </span>
                                </div>
                                <div class="progress mb-3" style="height: 5px;">
                                    <div class="progress-bar <?= $soldPercent >= 85 ? 'bg-warning' : 'bg-primary' ?>" role="progressbar" style="width: <?= $soldPercent ?>%;" aria-valuenow="<?= $soldPercent ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>

                                <div class="d-flex align-items-center justify-content-between gap-2 pt-2 border-top">
                                    <div>
                                        <div class="price-label">Mulai dari</div>
                                        <div class="price-value"><?= esc($formatRupiah($minPrice)) ?></div>
                                    </div>
                                    <button type="button" class="btn btn-secondary-custom btn-sm px-3 open-event-modal" data-event="<?= $eventPayload ?>">
                                        Detail &amp; Pesan
                                    </button>
                                </div>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>

        <div id="popularEmptyState" class="empty-filter-state text-center py-4 d-none">
            <i class="bi bi-calendar-x fs-3 text-muted d-block mb-2"></i>
            <p class="text-muted mb-0">Tidak ada event populer yang cocok dengan pencarian Anda.</p>
        </div>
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
            <span class="small text-muted">Menampilkan <?= count($latestEvents) ?> jadwal terbaru</span>
        </div>

        <div class="row g-4" id="latestEventsGrid">
            <?php foreach ($latestEvents as $event): ?>
                <?php
                $minPrice     = min(array_column($event['tickets'], 'price'));
                $eventPayload = htmlspecialchars(json_encode($event, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                ?>
                <div class="col-md-6 col-lg-3 event-item"
                     data-section="latest"
                     data-category="<?= esc($event['category_slug']) ?>"
                     data-search="<?= esc(strtolower($event['event_name'] . ' ' . $event['category_name'] . ' ' . $event['city'] . ' ' . $event['venue'])) ?>">
                    <article class="card event-card h-100 border-0">
                        <div class="event-poster" style="background: <?= esc($event['gradient']) ?>;">
                            <div class="d-flex justify-content-between align-items-start">
                                <span class="badge event-cat-badge"><?= esc($event['category_name']) ?></span>
                                <span class="badge bg-white text-primary fw-semibold"><?= esc($event['badge']) ?></span>
                            </div>
                            <div class="event-poster-icon" aria-hidden="true">
                                <i class="bi <?= esc($event['icon']) ?>"></i>
                            </div>
                            <div class="event-date-pill">
                                <i class="bi bi-calendar-event me-1"></i> <?= esc($event['event_date']) ?>
                            </div>
                        </div>

                        <div class="card-body d-flex flex-column p-3">
                            <h5 class="event-title mb-2"><?= esc($event['event_name']) ?></h5>

                            <div class="event-meta small text-muted mb-3">
                                <div class="mb-1 text-truncate">
                                    <i class="bi bi-clock me-1 text-primary"></i>
                                    <?= esc($event['start_time']) ?> – <?= esc($event['end_time']) ?> WIB
                                </div>
                                <div class="text-truncate">
                                    <i class="bi bi-geo-alt me-1 text-primary"></i>
                                    <?= esc($event['venue']) ?>, <?= esc($event['city']) ?>
                                </div>
                            </div>

                            <div class="mt-auto pt-2 border-top d-flex align-items-center justify-content-between gap-2">
                                <div>
                                    <div class="price-label">Mulai dari</div>
                                    <div class="price-value"><?= esc($formatRupiah($minPrice)) ?></div>
                                </div>
                                <button type="button" class="btn btn-outline-primary-custom btn-sm px-3 open-event-modal" data-event="<?= $eventPayload ?>">
                                    Pesan Tiket
                                </button>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>

        <div id="latestEmptyState" class="empty-filter-state text-center py-4 d-none">
            <i class="bi bi-search fs-3 text-muted d-block mb-2"></i>
            <p class="text-muted mb-0">Tidak ada event terbaru yang cocok dengan pencarian Anda.</p>
        </div>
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
                    <button type="button" class="btn btn-accent-custom btn-lg fw-semibold px-4 prototype-action" data-action-label="Pendaftaran Event Organizer">
                        <i class="bi bi-calendar-plus me-2"></i> Buat Acara Sekarang
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- MODAL DETAIL ACARA & SIMULASI PILIH TIKET (PROTOTYPE) -->
<div class="modal fade" id="eventDetailModal" tabindex="-1" aria-labelledby="eventDetailModalLabel" aria-hidden="true" data-admin-fee="<?= esc((string) $adminFee) ?>">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg overflow-hidden">
            <div id="modalPosterBanner" class="modal-poster-header p-4 text-white">
                <div class="d-flex justify-content-between align-items-start gap-3">
                    <div>
                        <span id="modalEventCategory" class="badge event-cat-badge mb-2">Kategori</span>
                        <h4 id="eventDetailModalLabel" class="fw-bold mb-1">Nama Acara</h4>
                        <div id="modalEventOrganizer" class="small text-white-50">Penyelenggara</div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
            </div>

            <div class="modal-body p-4">
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="info-tile p-3 h-100">
                            <div class="small text-muted mb-1"><i class="bi bi-calendar-event text-primary me-1"></i> Tanggal &amp; Waktu</div>
                            <div id="modalEventSchedule" class="fw-semibold small">-</div>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div class="info-tile p-3 h-100">
                            <div class="small text-muted mb-1"><i class="bi bi-geo-alt text-primary me-1"></i> Lokasi</div>
                            <div id="modalEventVenue" class="fw-semibold small">-</div>
                            <div id="modalEventAddress" class="text-muted" style="font-size: 0.78rem;">-</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-tile p-3 h-100">
                            <div class="small text-muted mb-1"><i class="bi bi-ticket-detailed text-primary me-1"></i> Sisa Kuota</div>
                            <div id="modalEventQuota" class="fw-bold text-primary">-</div>
                        </div>
                    </div>
                </div>

                <p id="modalEventDescription" class="text-muted small mb-4"></p>

                <!-- Simulasi Pilihan Kategori Tiket & Perhitungan Harga (PRD 11.1) -->
                <div class="booking-sim-box p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0">Pilih Kategori Tiket</h6>
                        <span class="badge bg-light text-secondary border">Mode Prototype</span>
                    </div>

                    <div id="modalTicketList" class="d-flex flex-column gap-2 mb-3"></div>

                    <div class="row g-3 align-items-center pt-3 border-top">
                        <div class="col-sm-5">
                            <label for="ticketQtyInput" class="form-label small fw-semibold mb-1">Jumlah Tiket</label>
                            <div class="input-group input-group-sm" style="max-width: 140px;">
                                <button class="btn btn-outline-secondary" type="button" id="qtyMinusBtn" aria-label="Kurangi jumlah">&minus;</button>
                                <input type="number" id="ticketQtyInput" class="form-control text-center fw-semibold" value="1" min="1" max="5" readonly>
                                <button class="btn btn-outline-secondary" type="button" id="qtyPlusBtn" aria-label="Tambah jumlah">&plus;</button>
                            </div>
                        </div>
                        <div class="col-sm-7">
                            <div class="d-flex justify-content-between small text-muted mb-1">
                                <span>Subtotal</span>
                                <span id="calcSubtotal">Rp0</span>
                            </div>
                            <div class="d-flex justify-content-between small text-muted mb-1">
                                <span>Biaya Admin</span>
                                <span id="calcAdminFee"><?= esc($formatRupiah($adminFee)) ?></span>
                            </div>
                            <div class="d-flex justify-content-between fw-bold pt-1 border-top">
                                <span>Total Pembayaran</span>
                                <span id="calcTotal" class="text-primary">Rp0</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light px-4 py-3">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                <button type="button" id="modalCheckoutBtn" class="btn btn-secondary-custom px-4">
                    <i class="bi bi-bag-check me-1"></i> Lanjut ke Pembayaran (Prototype)
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL MASUK / DAFTAR (PROTOTYPE) -->
<div class="modal fade" id="authModal" tabindex="-1" aria-labelledby="authModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0 pb-0">
                <div>
                    <h5 class="modal-title fw-bold" id="authModalLabel">Akun TIKETIN</h5>
                    <p class="small text-muted mb-0">Preview antarmuka autentikasi (belum terhubung ke database).</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <ul class="nav nav-pills nav-fill mb-4 bg-light p-1 rounded-3" id="authTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-semibold" id="login-tab" data-bs-toggle="pill" data-bs-target="#login-pane" type="button" role="tab">Masuk</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-semibold" id="register-tab" data-bs-toggle="pill" data-bs-target="#register-pane" type="button" role="tab">Daftar</button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="login-pane" role="tabpanel">
                        <form class="prototype-auth-form" data-auth-action="Login Customer">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Email</label>
                                <input type="email" class="form-control" placeholder="nama@email.com" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Password</label>
                                <input type="password" class="form-control" placeholder="••••••••" required>
                            </div>
                            <button type="submit" class="btn btn-secondary-custom w-100 fw-semibold py-2">
                                Masuk (Prototype)
                            </button>
                        </form>
                    </div>

                    <div class="tab-pane fade" id="register-pane" role="tabpanel">
                        <form class="prototype-auth-form" data-auth-action="Registrasi Akun Baru">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nama Lengkap</label>
                                <input type="text" class="form-control" placeholder="Nama lengkap Anda" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Email</label>
                                <input type="email" class="form-control" placeholder="nama@email.com" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Password</label>
                                <input type="password" class="form-control" placeholder="Minimal 8 karakter" required>
                            </div>
                            <button type="submit" class="btn btn-secondary-custom w-100 fw-semibold py-2">
                                Daftar Sekarang (Prototype)
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
