<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold text-ink mb-1">Kategori tiket dan kuota</h2>
        <p class="small text-ink-muted mb-0">Atur harga, kuota, batas pembelian, dan periode penjualan tiket per acara.</p>
    </div>
    <a href="<?= site_url('admin/tickets/new' . ($eventFilter !== '' ? '?event_id=' . urlencode($eventFilter) : '')) ?>" class="btn btn-hanko btn-sm px-3">
        <i class="bi bi-plus-lg me-1"></i> Tambah kategori tiket
    </a>
</div>

<div class="surface-panel p-3 mb-4">
    <form method="get" action="<?= site_url('admin/tickets') ?>" class="row g-2 align-items-end">
        <div class="col-md-8">
            <label class="form-label small fw-semibold text-ink mb-1">Filter berdasarkan acara</label>
            <select name="event_id" class="form-select form-select-sm">
                <option value="">Semua acara</option>
                <?php foreach ($managedEvents as $ev): ?>
                    <option value="<?= esc((string) $ev['id']) ?>" <?= (string) $eventFilter === (string) $ev['id'] ? 'selected' : '' ?>>
                        <?= esc($ev['event_name']) ?> (<?= esc($ev['event_date']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-ink btn-sm flex-grow-1">Terapkan</button>
            <a href="<?= site_url('admin/tickets') ?>" class="btn btn-ink-outline btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="surface-panel p-3">
    <div class="table-responsive">
        <table id="ticketsTable" class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Acara</th>
                    <th>Kategori tiket</th>
                    <th>Harga</th>
                    <th>Stok (sisa / kuota)</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tickets as $tc): ?>
                    <tr>
                        <td class="small fw-semibold text-ink"><?= esc($tc['event_name']) ?></td>
                        <td class="small">
                            <div class="fw-semibold text-ink"><?= esc($tc['ticket_name']) ?></div>
                            <div class="text-ink-muted tabular-nums" style="font-size: 0.76rem;">Maks. <?= esc((string) $tc['max_per_order']) ?> per transaksi</div>
                        </td>
                        <td class="small fw-semibold tabular-nums text-ink">Rp<?= number_format((float) $tc['price'], 0, ',', '.') ?></td>
                        <td class="small tabular-nums">
                            <span class="fw-bold text-ink"><?= esc((string) $tc['available']) ?></span> / <?= esc((string) $tc['quota']) ?>
                            <div class="text-ink-muted" style="font-size: 0.75rem;">
                                Reserved: <?= esc((string) $tc['reserved_qty']) ?> | Sold: <?= esc((string) $tc['sold_qty']) ?>
                            </div>
                        </td>
                        <td>
                            <span class="badge-chip <?= $tc['status'] === 'active' ? 'badge-chip-gate' : '' ?>"><?= esc(ucfirst($tc['status'])) ?></span>
                            <div class="text-ink-muted mt-1" style="font-size: 0.74rem;"><?= esc($tc['reason']) ?></div>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="<?= site_url('admin/tickets/' . $tc['id'] . '/edit') ?>" class="btn btn-ink-outline btn-sm" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form method="post" action="<?= site_url('admin/tickets/' . $tc['id'] . '/toggle-status') ?>" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-ink-outline btn-sm" title="Aktif atau nonaktif">
                                    <i class="bi bi-toggle-on"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= site_url('admin/tickets/' . $tc['id'] . '/delete') ?>" class="d-inline" onsubmit="return confirm('Hapus kategori tiket ini?')">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus"><i class="bi bi-trash"></i></button>
                            </form>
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
        $('#ticketsTable').DataTable({ pageLength: 10 });
    }
</script>
<?= $this->endSection() ?>
