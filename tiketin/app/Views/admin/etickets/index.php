<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: #123B72;">Data E-Tickets</h4>
        <p class="small text-muted mb-0">Daftar seluruh tiket elektronik yang diterbitkan beserta status validasinya.</p>
    </div>
    <a href="<?= site_url('officer/scanner') ?>" class="btn btn-secondary-custom btn-sm px-3">
        <i class="bi bi-qr-code-scan me-1"></i> Buka QR Scanner
    </a>
</div>

<div class="card border-0 shadow-sm p-3 mb-4" style="border-radius: 14px;">
    <form method="get" action="<?= site_url('admin/etickets') ?>" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Status Tiket</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <?php foreach (['Valid', 'Used', 'Cancelled'] as $st): ?>
                    <option value="<?= esc($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="<?= site_url('admin/etickets') ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm p-3" style="border-radius: 14px;">
    <div class="table-responsive">
        <table id="eticketsTable" class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Kode Tiket</th>
                    <th>Peserta</th>
                    <th>Acara &amp; Kategori</th>
                    <th>Booking</th>
                    <th>Status</th>
                    <th>Diterbitkan</th>
                    <th class="text-end">PDF</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tickets as $t): ?>
                    <tr>
                        <td class="small fw-bold"><code><?= esc($t['ticket_code']) ?></code></td>
                        <td class="small">
                            <div class="fw-semibold"><?= esc($t['attendee_name']) ?></div>
                            <div class="text-muted" style="font-size: 0.76rem;"><?= esc($t['attendee_email']) ?></div>
                        </td>
                        <td class="small">
                            <div class="fw-semibold"><?= esc($t['event_name']) ?></div>
                            <div class="text-muted" style="font-size: 0.76rem;"><?= esc($t['ticket_name']) ?></div>
                        </td>
                        <td class="small"><code><?= esc($t['booking_code']) ?></code></td>
                        <td>
                            <span class="badge <?= $t['status'] === 'Valid' ? 'bg-success' : ($t['status'] === 'Used' ? 'bg-secondary' : 'bg-danger') ?>">
                                <?= esc($t['status']) ?>
                            </span>
                        </td>
                        <td class="small text-muted"><?= esc((string) $t['issued_at']) ?></td>
                        <td class="text-end">
                            <a href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>" class="btn btn-outline-primary btn-sm">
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
