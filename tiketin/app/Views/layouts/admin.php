<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title><?= esc($pageTitle ?? 'Portal Manajemen — TIKETIN') ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/tiketin.css') ?>" rel="stylesheet">
    <?= $this->renderSection('styles') ?>
</head>
<body>
<?php
$roleSlug   = (string) session()->get('role_slug');
$activeMenu = $activeMenu ?? '';
$isAdmin    = $roleSlug === 'admin';
?>
<div class="admin-shell">
    <!-- Sidebar Desktop (Graphite #1C1F24 + Hanko Active Indicator) -->
    <aside class="admin-sidebar d-none d-lg-flex flex-column p-3">
        <a href="<?= site_url('/') ?>" class="d-flex align-items-center gap-2 text-decoration-none px-2 py-2 mb-3">
            <span class="brand-mark brand-mark-dark d-inline-flex align-items-center justify-content-center" style="border: 1px solid rgba(255,255,255,0.22);" aria-hidden="true">
                <i class="bi bi-ticket-perforated-fill"></i>
            </span>
            <div>
                <div class="brand-wordmark text-white lh-1">TIKETIN</div>
                <div style="font-size: 0.72rem; color: rgba(255,255,255,0.62);"><?= $isAdmin ? 'Super Admin' : 'Event Organizer' ?></div>
            </div>
        </a>

        <nav class="nav flex-column gap-1 flex-grow-1">
            <a class="nav-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>" href="<?= site_url('admin/dashboard') ?>">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>

            <?php if ($isAdmin): ?>
                <a class="nav-link <?= $activeMenu === 'users' ? 'active' : '' ?>" href="<?= site_url('admin/users') ?>">
                    <i class="bi bi-people"></i> Pengguna
                </a>
                <a class="nav-link <?= $activeMenu === 'categories' ? 'active' : '' ?>" href="<?= site_url('admin/event-categories') ?>">
                    <i class="bi bi-tags"></i> Kategori acara
                </a>
            <?php endif; ?>

            <a class="nav-link <?= $activeMenu === 'events' ? 'active' : '' ?>" href="<?= site_url('admin/events') ?>">
                <i class="bi bi-calendar-event"></i> Acara
            </a>
            <a class="nav-link <?= $activeMenu === 'tickets' ? 'active' : '' ?>" href="<?= site_url('admin/tickets') ?>">
                <i class="bi bi-ticket-detailed"></i> Kategori tiket
            </a>
            <a class="nav-link <?= $activeMenu === 'bookings' ? 'active' : '' ?>" href="<?= site_url('admin/bookings') ?>">
                <i class="bi bi-receipt"></i> Booking
            </a>
            <a class="nav-link <?= $activeMenu === 'payments' ? 'active' : '' ?>" href="<?= site_url('admin/payments') ?>">
                <i class="bi bi-credit-card"></i> Pembayaran
            </a>
            <a class="nav-link <?= $activeMenu === 'etickets' ? 'active' : '' ?>" href="<?= site_url('admin/etickets') ?>">
                <i class="bi bi-qr-code"></i> E-Ticket
            </a>
            <a class="nav-link <?= $activeMenu === 'checkin' ? 'active' : '' ?>" href="<?= site_url('officer/scanner') ?>">
                <i class="bi bi-qr-code-scan"></i> Check-in QR
            </a>
            <a class="nav-link <?= $activeMenu === 'reports' ? 'active' : '' ?>" href="<?= site_url('admin/reports') ?>">
                <i class="bi bi-file-earmark-bar-graph"></i> Laporan
            </a>

            <?php if ($isAdmin): ?>
                <a class="nav-link <?= $activeMenu === 'settings' ? 'active' : '' ?>" href="<?= site_url('admin/settings') ?>">
                    <i class="bi bi-gear"></i> Pengaturan
                </a>
            <?php endif; ?>
        </nav>

        <div class="pt-3 mt-3" style="border-top: 1px solid rgba(255,255,255,0.10);">
            <a href="<?= site_url('/') ?>" class="nav-link mb-1">
                <i class="bi bi-globe"></i> Lihat portal publik
            </a>
            <form method="post" action="<?= site_url('logout') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="nav-link w-100 border-0 bg-transparent text-start" style="color: #F48F7E;">
                    <i class="bi bi-box-arrow-right"></i> Keluar
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Workspace (Light Gallery Paper #F6F6F5) -->
    <div class="admin-main">
        <header class="admin-topbar px-3 px-md-4 py-3 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-ink-outline btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminMobileSidebar" aria-label="Menu">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="h5 fw-bold mb-0 text-ink"><?= esc($heading ?? $pageTitle ?? 'Portal Manajemen') ?></h1>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="badge-chip">
                    <?= esc((string) session()->get('role_name')) ?>
                </span>
                <span class="small fw-semibold d-none d-sm-inline text-ink"><?= esc((string) session()->get('user_name')) ?></span>
            </div>
        </header>

        <div class="p-3 p-md-4 flex-grow-1">
            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i><?= esc((string) session()->getFlashdata('success')) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc((string) session()->getFlashdata('error')) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>

            <?php if (is_array(session()->getFlashdata('errors')) && session()->getFlashdata('errors') !== []): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <ul class="mb-0 ps-3">
                        <?php foreach (session()->getFlashdata('errors') as $err): ?>
                            <li><?= esc((string) $err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>

            <?= $this->renderSection('content') ?>
        </div>
    </div>
</div>

<!-- Offcanvas Mobile Sidebar -->
<div class="offcanvas offcanvas-start text-bg-dark admin-mobile-offcanvas" tabindex="-1" id="adminMobileSidebar">
    <div class="offcanvas-header" style="border-bottom: 1px solid rgba(255,255,255,0.10);">
        <h5 class="offcanvas-title fw-bold">Menu TIKETIN</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column gap-2">
        <a class="btn btn-outline-light text-start btn-sm" href="<?= site_url('admin/dashboard') ?>"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
        <?php if ($isAdmin): ?>
            <a class="btn btn-outline-light text-start btn-sm" href="<?= site_url('admin/users') ?>"><i class="bi bi-people me-2"></i>Pengguna</a>
            <a class="btn btn-outline-light text-start btn-sm" href="<?= site_url('admin/event-categories') ?>"><i class="bi bi-tags me-2"></i>Kategori acara</a>
        <?php endif; ?>
        <a class="btn btn-outline-light text-start btn-sm" href="<?= site_url('admin/events') ?>"><i class="bi bi-calendar-event me-2"></i>Acara</a>
        <a class="btn btn-outline-light text-start btn-sm" href="<?= site_url('admin/tickets') ?>"><i class="bi bi-ticket-detailed me-2"></i>Kategori tiket</a>
        <a class="btn btn-outline-light text-start btn-sm" href="<?= site_url('admin/bookings') ?>"><i class="bi bi-receipt me-2"></i>Booking</a>
        <a class="btn btn-outline-light text-start btn-sm" href="<?= site_url('admin/payments') ?>"><i class="bi bi-credit-card me-2"></i>Pembayaran</a>
        <a class="btn btn-outline-light text-start btn-sm" href="<?= site_url('admin/etickets') ?>"><i class="bi bi-qr-code me-2"></i>E-Ticket</a>
        <a class="btn btn-outline-light text-start btn-sm" href="<?= site_url('officer/scanner') ?>"><i class="bi bi-qr-code-scan me-2"></i>Check-in QR</a>
        <a class="btn btn-outline-light text-start btn-sm" href="<?= site_url('admin/reports') ?>"><i class="bi bi-file-earmark-bar-graph me-2"></i>Laporan</a>
        <?php if ($isAdmin): ?>
            <a class="btn btn-outline-light text-start btn-sm" href="<?= site_url('admin/settings') ?>"><i class="bi bi-gear me-2"></i>Pengaturan</a>
        <?php endif; ?>
        <form method="post" action="<?= site_url('logout') ?>" class="mt-3">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-hanko w-100 btn-sm">Keluar</button>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
