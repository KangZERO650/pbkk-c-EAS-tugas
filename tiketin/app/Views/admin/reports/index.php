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
        <h2 class="h4 fw-bold text-ink mb-1">Laporan dan rekapitulasi</h2>
        <p class="small text-ink-muted mb-0">Pilih jenis laporan, saring periode atau acara, lalu ekspor ke PDF atau Excel.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= site_url('admin/reports/export/pdf?' . $queryStr) ?>" class="btn btn-hanko btn-sm px-3">
            <i class="bi bi-file-earmark-pdf me-1"></i> Ekspor PDF
        </a>
        <a href="<?= site_url('admin/reports/export/excel?' . $queryStr) ?>" class="btn btn-ink-outline btn-sm px-3">
            <i class="bi bi-file-earmark-excel me-1"></i> Ekspor Excel (.xlsx)
        </a>
    </div>
</div>

<div class="surface-panel p-3 mb-4">
    <form method="get" action="<?= site_url('admin/reports') ?>" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold text-ink mb-1">Jenis laporan</label>
            <select name="type" class="form-select form-select-sm">
                <?php foreach ($reportTypes as $key => $label): ?>
                    <option value="<?= esc($key) ?>" <?= $report['type'] === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold text-ink mb-1">Acara</label>
            <select name="event_id" class="form-select form-select-sm">
                <option value="">Semua acara</option>
                <?php foreach ($events as $ev): ?>
                    <option value="<?= esc((string) $ev['id']) ?>" <?= (string) $filters['event_id'] === (string) $ev['id'] ? 'selected' : '' ?>>
                        <?= esc($ev['event_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold text-ink mb-1">Dari tanggal</label>
            <input type="date" name="date_from" value="<?= esc($filters['date_from']) ?>" class="form-control form-control-sm tabular-nums">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold text-ink mb-1">Sampai</label>
            <input type="date" name="date_to" value="<?= esc($filters['date_to']) ?>" class="form-control form-control-sm tabular-nums">
        </div>
        <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-ink btn-sm">Tampilkan</button>
        </div>
    </form>
</div>

<div class="surface-panel p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h3 class="h6 fw-bold text-ink mb-0"><?= esc($report['title']) ?></h3>
        <div class="d-flex flex-wrap gap-2">
            <?php foreach ($report['summary'] as $k => $v): ?>
                <span class="badge-chip tabular-nums">
                    <?= esc($k) ?>: <?= is_float($v) ? number_format($v, 0, ',', '.') : esc((string) $v) ?>
                </span>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead>
                <tr>
                    <?php foreach ($report['columns'] as $col): ?>
                        <th class="small"><?= esc($col) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($report['rows'] === []): ?>
                    <tr><td colspan="<?= count($report['columns']) ?>" class="text-center small text-ink-muted py-4">Tidak ada data untuk filter ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($report['rows'] as $row): ?>
                        <tr>
                            <?php foreach ($row as $cell): ?>
                                <td class="small tabular-nums"><?= is_float($cell) ? number_format($cell, 0, ',', '.') : esc((string) $cell) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
