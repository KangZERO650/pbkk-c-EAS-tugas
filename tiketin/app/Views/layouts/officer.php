<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <meta name="csrf-header" content="<?= csrf_header() ?>">
    <title><?= esc($pageTitle ?? 'QR Check-in Petugas — TIKETIN') ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/tiketin.css') ?>" rel="stylesheet">
    <?= $this->renderSection('styles') ?>
</head>
<body class="d-flex flex-column min-vh-100" style="background: #F1F5F9;">
    <nav class="navbar navbar-dark sticky-top" style="background: #123B72;">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="<?= site_url('officer/scanner') ?>">
                <i class="bi bi-qr-code-scan text-warning"></i>
                <span>TIKETIN Check-in</span>
            </a>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-warning text-dark d-none d-sm-inline"><?= esc((string) session()->get('user_name')) ?></span>
                <?php if (in_array((string) session()->get('role_slug'), ['admin', 'organizer'], true)): ?>
                    <a href="<?= site_url('admin/dashboard') ?>" class="btn btn-outline-light btn-sm">Panel Admin</a>
                <?php endif; ?>
                <form method="post" action="<?= site_url('logout') ?>" class="m-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-warning fw-semibold">Keluar</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="container py-4 flex-grow-1">
        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= esc((string) session()->getFlashdata('success')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= esc((string) session()->getFlashdata('error')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>

        <?= $this->renderSection('content') ?>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
