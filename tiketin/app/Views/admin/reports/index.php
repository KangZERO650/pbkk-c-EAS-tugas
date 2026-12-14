<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
$queryStr = http_build_query([
    'type'      => $report['type'],
    'event_id'  => $filters['event_id'],
    'date_from' => $filters['date_from'],
    'date_to'   => $filters['date_to'],
]);
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: #123B72;">Laporan &amp; Rekapitulasi</h4>
        <p class="small text-muted mb-0">Pilih jenis laporan PRD (FR-061 s.d. FR-067), saring periode/acara, dan ekspor ke PDF atau Excel.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= site_url('admin/reports/export/pdf?' . $queryStr) ?>" class="btn btn-danger btn-sm px-3">
            <i class="bi bi-file-earmark-pdf me-1"></i> Ekspor PDF
        </a>
        <a href="<?= site_url('admin/reports/export/excel?' . $queryStr) ?>" class="btn btn-success btn-sm px-3">
            <i class="bi bi-file-earmark-excel me-1"></i> Ekspor Excel (.xlsx)
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm p-3 mb-4" style="border-radius: 14px;">
    <form method="get" action="<?= site_url('admin/reports') ?>" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Jenis Laporan</label>
            <select name="type" class="form-select form-select-sm">
                <?php foreach ($reportTypes as $key => $label): ?>
                    <option value="<?= esc($key) ?>" <?= $report['type'] === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Acara</label>
            <select name="event_id" class="form-select form-select-sm">
                <option value="">Semua Acara</option>
                <?php foreach ($events as $ev): ?>
                    <option value="<?= esc((string) $ev['id']) ?>" <?= (string) $filters['event_id'] === (string) $ev['id'] ? 'selected' : '' ?>>
                        <?= esc($ev['event_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
            <input type="date" name="date_from" value="<?= esc($filters['date_from']) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Sampai</label>
            <input type="date" name="date_to" value="<?= esc($filters['date_to']) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-primary btn-sm">Tampilkan</button>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm p-4" style="border-radius: 14px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h6 class="fw-bold mb-0" style="color: #123B72;"><?= esc($report['title']) ?></h6>
        <div class="d-flex flex-wrap gap-2">
            <?php foreach ($report['summary'] as $k => $v): ?>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                    <?= esc($k) ?>: <?= is_float($v) ? number_format($v, 0, ',', '.') : esc((string) $v) ?>
                </span>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <?php foreach ($report['columns'] as $col): ?>
                        <th class="small"><?= esc($col) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($report['rows'] === []): ?>
                    <tr><td colspan="<?= count($report['columns']) ?>" class="text-center small text-muted py-4">Tidak ada data untuk filter ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($report['rows'] as $row): ?>
                        <tr>
                            <?php foreach ($row as $cell): ?>
                                <td class="small"><?= is_float($cell) ? number_format($cell, 0, ',', '.') : esc((string) $cell) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
