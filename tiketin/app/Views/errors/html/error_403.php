<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 — Akses Ditolak | TIKETIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
    <div class="card border-0 shadow-sm p-4 p-md-5 text-center" style="max-width: 480px; border-radius: 16px;">
        <div class="display-4 text-danger mb-2"><i class="bi bi-shield-lock"></i></div>
        <h2 class="fw-bold mb-2" style="color: #123B72;">403 — Akses Ditolak</h2>
        <p class="text-muted mb-4"><?= esc($message ?? 'Anda tidak memiliki izin untuk mengakses halaman ini.') ?></p>
        <div class="d-flex justify-content-center gap-2">
            <a href="<?= site_url('/') ?>" class="btn btn-primary px-4">Kembali ke Beranda</a>
            <a href="<?= site_url('customer/dashboard') ?>" class="btn btn-outline-secondary px-4">Dashboard</a>
        </div>
    </div>
</body>
</html>
