<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($pageTitle ?? 'TIKETIN — Online Ticket Booking & Management System') ?></title>
    <meta name="description" content="TIKETIN adalah platform pemesanan tiket online berbasis web dengan penerbitan e-ticket instan dan validasi QR Code.">

    <!-- Google Fonts: Poppins (Heading) & Inter (Body) sesuai PRD 9.1 -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 & Bootstrap Icons sesuai PRD 7.2 & 9.1 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- TIKETIN Design System -->
    <link href="<?= base_url('assets/css/tiketin.css') ?>" rel="stylesheet">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg sticky-top tiketin-navbar">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="<?= site_url('/') ?>">
                <span class="brand-mark d-inline-flex align-items-center justify-content-center">
                    <i class="bi bi-ticket-perforated-fill"></i>
                </span>
                <span class="brand-wordmark">TIKETIN</span>
            </a>

            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#tiketinNav" aria-controls="tiketinNav" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="tiketinNav">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-2">
                    <li class="nav-item"><a class="nav-link" href="<?= site_url('/') ?>">Beranda</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= site_url('events') ?>">Katalog Acara</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= site_url('/') ?>#kategori">Kategori</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= site_url('/') ?>#cara-pesan">Cara Pesan</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2 pt-2 pt-lg-0">
                    <?php if (session()->get('isLoggedIn')): ?>
                        <?php $navRoleSlug = (string) session()->get('role_slug'); ?>
                        <?php if (in_array($navRoleSlug, ['admin', 'organizer'], true)): ?>
                            <a href="<?= site_url('admin/dashboard') ?>" class="btn btn-outline-primary-custom btn-sm px-3">
                                <i class="bi bi-speedometer2 me-1"></i> Dashboard
                            </a>
                        <?php elseif ($navRoleSlug === 'officer'): ?>
                            <a href="<?= site_url('officer/scanner') ?>" class="btn btn-outline-primary-custom btn-sm px-3">
                                <i class="bi bi-qr-code-scan me-1"></i> Scanner QR
                            </a>
                        <?php else: ?>
                            <a href="<?= site_url('customer/tickets') ?>" class="btn btn-outline-primary-custom btn-sm px-3">
                                <i class="bi bi-qr-code me-1"></i> Tiket Saya
                            </a>
                            <a href="<?= site_url('customer/dashboard') ?>" class="btn btn-outline-primary-custom btn-sm px-3">
                                <i class="bi bi-person-circle me-1"></i> <?= esc((string) session()->get('user_name')) ?>
                            </a>
                        <?php endif; ?>
                        <form method="post" action="<?= site_url('logout') ?>" class="m-0">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-secondary-custom btn-sm px-3">Keluar</button>
                        </form>
                    <?php else: ?>
                        <a href="<?= site_url('login') ?>" class="btn btn-outline-primary-custom btn-sm px-3">Masuk</a>
                        <a href="<?= site_url('register') ?>" class="btn btn-secondary-custom btn-sm px-3">Daftar</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main>
        <?= $this->renderSection('content') ?>
    </main>

    <!-- Footer -->
    <footer class="tiketin-footer mt-5">
        <div class="container py-5">
            <div class="row g-4">
                <div class="col-lg-4">
                    <a class="d-inline-flex align-items-center gap-2 text-decoration-none mb-3" href="<?= site_url('/') ?>">
                        <span class="brand-mark brand-mark-light d-inline-flex align-items-center justify-content-center">
                            <i class="bi bi-ticket-perforated-fill"></i>
                        </span>
                        <span class="brand-wordmark text-white">TIKETIN</span>
                    </a>
                    <p class="footer-desc mb-3">
                        Platform pemesanan dan pengelolaan tiket digital yang mudah digunakan, aman, transparan, dan efisien bagi penyelenggara maupun pelanggan.
                    </p>
                    <span class="badge prototype-badge">
                        <i class="bi bi-layers me-1"></i> CodeIgniter 4 • PostgreSQL 16
                    </span>
                </div>

                <div class="col-6 col-lg-2 offset-lg-1">
                    <h6 class="footer-heading">Navigasi</h6>
                    <ul class="list-unstyled footer-links">
                        <li><a href="<?= site_url('/') ?>">Beranda</a></li>
                        <li><a href="<?= site_url('events') ?>">Katalog Acara</a></li>
                        <li><a href="<?= site_url('/') ?>#kategori">Kategori Acara</a></li>
                        <li><a href="<?= site_url('/') ?>#populer">Event Populer</a></li>
                        <li><a href="<?= site_url('/') ?>#cara-pesan">Cara Pesan</a></li>
                    </ul>
                </div>

                <div class="col-6 col-lg-3">
                    <h6 class="footer-heading">Jenis Tiket</h6>
                    <ul class="list-unstyled footer-links">
                        <li><a href="<?= site_url('events?category=seminar-workshop') ?>">Seminar &amp; Workshop</a></li>
                        <li><a href="<?= site_url('events?category=konser-pertunjukan') ?>">Konser &amp; Pertunjukan</a></li>
                        <li><a href="<?= site_url('events?category=kegiatan-pendidikan') ?>">Kegiatan Pendidikan</a></li>
                        <li><a href="<?= site_url('events?category=festival-pameran') ?>">Festival &amp; Pameran</a></li>
                        <li><a href="<?= site_url('events?category=kegiatan-komunitas') ?>">Kegiatan Komunitas</a></li>
                    </ul>
                </div>

                <div class="col-lg-2">
                    <h6 class="footer-heading">Portal</h6>
                    <ul class="list-unstyled footer-links">
                        <li><a href="<?= site_url('customer/dashboard') ?>">Customer Portal</a></li>
                        <li><a href="<?= site_url('admin/dashboard') ?>">Event Organizer</a></li>
                        <li><a href="<?= site_url('officer/scanner') ?>">Ticket Officer</a></li>
                        <li><a href="<?= site_url('admin/dashboard') ?>">Super Admin</a></li>
                    </ul>
                </div>
            </div>

            <hr class="footer-divider my-4">

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 small text-white-50">
                <span>&copy; <?= date('Y') ?> TIKETIN — Online Ticket Booking &amp; Management System.</span>
                <span>Dibangun dengan CodeIgniter 4, PostgreSQL 16 &amp; Bootstrap 5</span>
            </div>
        </div>
    </footer>

    <!-- Toast Container untuk feedback tombol placeholder/prototype -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1090;">
        <div id="prototypeToast" class="toast align-items-center border-0 tiketin-toast" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body d-flex align-items-start gap-2">
                    <i class="bi bi-info-circle-fill text-warning mt-1"></i>
                    <span id="prototypeToastMessage">Fitur ini masih dalam mode prototype.</span>
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= base_url('assets/js/landing.js') ?>"></script>
</body>
</html>
