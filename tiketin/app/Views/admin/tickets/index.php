<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: #123B72;">Kategori Tiket &amp; Kuota</h4>
        <p class="small text-muted mb-0">Atur harga, kuota, batas pembelian, dan periode penjualan tiket per acara.</p>
    </div>
    <a href="<?= site_url('admin/tickets/new' . ($eventFilter !== '' ? '?event_id=' . urlencode($eventFilter) : '')) ?>" class="btn btn-secondary-custom btn-sm px-3">
        <i class="bi bi-plus-lg me-1"></i> Tambah Kategori Tiket
    </a>
</div>

<div class="card border-0 shadow-sm p-3 mb-4" style="border-radius: 14px;">
    <form method="get" action="<?= site_url('admin/tickets') ?>" class="row g-2 align-items-end">
        <div class="col-md-8">
            <label class="form-label small fw-semibold mb-1">Filter Berdasarkan Acara</label>
            <select name="event_id" class="form-select form-select-sm">
                <option value="">Semua Acara</option>
                <?php foreach ($managedEvents as $ev): ?>
                    <option value="<?= esc((string) $ev['id']) ?>" <?= (string) $eventFilter === (string) $ev['id'] ? 'selected' : '' ?>>
                        <?= esc($ev['event_name']) ?> (<?= esc($ev['event_date']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Terapkan</button>
            <a href="<?= site_url('admin/tickets') ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm p-3" style="border-radius: 14px;">
    <div class="table-responsive">
        <table id="ticketsTable" class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Acara</th>
                    <th>Kategori Tiket</th>
                    <th>Harga</th>
                    <th>Stok (Sisa / Kuota)</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tickets as $tc): ?>
                    <tr>
                        <td class="small fw-semibold"><?= esc($tc['event_name']) ?></td>
                        <td class="small">
                            <div class="fw-semibold"><?= esc($tc['ticket_name']) ?></div>
                            <div class="text-muted" style="font-size: 0.76rem;">Maks. <?= esc((string) $tc['max_per_order']) ?>/transaksi</div>
                        </td>
                        <td class="small fw-semibold">Rp<?= number_format((float) $tc['price'], 0, ',', '.') ?></td>
                        <td class="small">
                            <span class="fw-bold text-primary"><?= esc((string) $tc['available']) ?></span> / <?= esc((string) $tc['quota']) ?>
                            <div class="text-muted" style="font-size: 0.75rem;">
                                Reserved: <?= esc((string) $tc['reserved_qty']) ?> • Sold: <?= esc((string) $tc['sold_qty']) ?>
                            </div>
                        </td>
                        <td>
                            <span class="badge <?= $tc['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>"><?= esc(ucfirst($tc['status'])) ?></span>
                            <div class="text-muted" style="font-size: 0.74rem;"><?= esc($tc['reason']) ?></div>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="<?= site_url('admin/tickets/' . $tc['id'] . '/edit') ?>" class="btn btn-outline-primary btn-sm" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form method="post" action="<?= site_url('admin/tickets/' . $tc['id'] . '/toggle-status') ?>" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline-warning btn-sm" title="Aktif / Nonaktif">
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
