<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold text-ink mb-1">Data e-ticket</h2>
        <p class="small text-ink-muted mb-0">Daftar seluruh tiket elektronik yang diterbitkan beserta status validasinya.</p>
    </div>
    <a href="<?= site_url('officer/scanner') ?>" class="btn btn-hanko btn-sm px-3 align-self-start align-self-sm-center">
        <i class="bi bi-qr-code-scan me-1"></i> Buka QR scanner
    </a>
</div>

<div class="surface-panel p-3 mb-4">
    <form method="get" action="<?= site_url('admin/etickets') ?>" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold text-ink mb-1">Status tiket</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua status</option>
                <?php foreach (['Valid', 'Used', 'Cancelled'] as $st): ?>
                    <option value="<?= esc($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-ink btn-sm flex-grow-1">Filter</button>
            <a href="<?= site_url('admin/etickets') ?>" class="btn btn-ink-outline btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="surface-panel p-3">
    <div class="table-responsive">
        <table id="eticketsTable" class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode tiket</th>
                    <th>Peserta</th>
                    <th>Acara dan kategori</th>
                    <th>Booking</th>
                    <th>Status</th>
                    <th>Diterbitkan</th>
                    <th class="text-end">PDF</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tickets as $t): ?>
                    <?php
                    $tChip = match ($t['status']) {
                        'Valid'     => 'badge-chip-gate',
                        'Cancelled' => 'badge-chip-hanko',
                        default     => '',
                    };
                    ?>
                    <tr>
                        <td class="small fw-bold tabular-nums"><code class="text-ink"><?= esc($t['ticket_code']) ?></code></td>
                        <td class="small">
                            <div class="fw-semibold text-ink"><?= esc($t['attendee_name']) ?></div>
                            <div class="text-ink-muted" style="font-size: 0.76rem;"><?= esc($t['attendee_email']) ?></div>
                        </td>
                        <td class="small">
                            <div class="fw-semibold text-ink"><?= esc($t['event_name']) ?></div>
                            <div class="text-ink-muted" style="font-size: 0.76rem;"><?= esc($t['ticket_name']) ?></div>
                        </td>
                        <td class="small tabular-nums"><code class="text-ink"><?= esc($t['booking_code']) ?></code></td>
                        <td>
                            <span class="badge-chip <?= $tChip ?>">
                                <?= esc($t['status']) ?>
                            </span>
                        </td>
                        <td class="small text-ink-muted tabular-nums"><?= esc((string) $t['issued_at']) ?></td>
                        <td class="text-end">
                            <a href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>" class="btn btn-ink-outline btn-sm" title="Unduh PDF">
                                <i class="bi bi-file-earmark-pdf"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    if (window.jQuery && $.fn.DataTable) {
        $('#eticketsTable').DataTable({ pageLength: 10 });
    }
</script>
<?= $this->endSection() ?>
