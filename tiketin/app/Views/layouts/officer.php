<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <meta name="csrf-header" content="<?= csrf_header() ?>">
    <title><?= esc($pageTitle ?? 'Check-in QR Petugas — TIKETIN') ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/tiketin.css') ?>" rel="stylesheet">
    <?= $this->renderSection('styles') ?>
</head>
<body class="d-flex flex-column min-vh-100">
    <nav class="navbar navbar-dark sticky-top officer-navbar py-2">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 text-decoration-none" href="<?= site_url('officer/scanner') ?>">
                <span class="brand-mark brand-mark-dark d-inline-flex align-items-center justify-content-center" style="border: 1px solid rgba(255,255,255,0.22);" aria-hidden="true">
                    <i class="bi bi-qr-code-scan"></i>
                </span>
                <div>
                    <span class="brand-wordmark text-white d-block lh-1" style="font-size: 1.05rem;">TIKETIN</span>
                    <span style="font-size: 0.7rem; color: rgba(255,255,255,0.68);">Gerbang check-in</span>
                </div>
            </a>
            <div class="d-flex align-items-center gap-2">
                <span class="small d-none d-sm-inline px-2 py-1 rounded" style="background: rgba(255,255,255,0.10); color: #FFFFFF;">
                    <?= esc((string) session()->get('user_name')) ?>
                </span>
                <?php if (in_array((string) session()->get('role_slug'), ['admin', 'organizer'], true)): ?>
                    <a href="<?= site_url('admin/dashboard') ?>" class="btn btn-outline-light btn-sm">Panel admin</a>
                <?php endif; ?>
                <form method="post" action="<?= site_url('logout') ?>" class="m-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-hanko btn-sm">Keluar</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="container py-4 flex-grow-1">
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

        <?= $this->renderSection('content') ?>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
