<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Akses ditolak | TIKETIN</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/tiketin.css') ?>" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="surface-panel p-4 p-md-5 text-center" style="max-width: 460px; width: 100%;">
        <div class="display-4 text-hanko mb-2"><i class="bi bi-shield-lock"></i></div>
        <h1 class="h3 fw-bold text-ink mb-2">403 Akses ditolak</h1>
        <p class="small text-ink-muted mb-4"><?= esc($message ?? 'Anda tidak memiliki izin untuk mengakses halaman ini.') ?></p>
        <div class="d-flex justify-content-center gap-2">
            <a href="<?= site_url('/') ?>" class="btn btn-ink px-4 btn-sm">Kembali ke beranda</a>
            <a href="<?= site_url('customer/dashboard') ?>" class="btn btn-ink-outline px-4 btn-sm">Dashboard</a>
        </div>
    </div>
</body>
</html>
