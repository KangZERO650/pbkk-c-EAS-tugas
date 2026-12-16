<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold text-ink mb-1">Master kategori acara</h2>
        <p class="small text-ink-muted mb-0">Kelola kategori jenis tiket acara di platform TIKETIN.</p>
    </div>
    <a href="<?= site_url('admin/event-categories/new') ?>" class="btn btn-hanko btn-sm px-3 align-self-start align-self-sm-center">
        <i class="bi bi-plus-lg me-1"></i> Tambah kategori
    </a>
</div>

<div class="surface-panel p-3">
    <div class="table-responsive">
        <table id="categoriesTable" class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama kategori</th>
                    <th>Slug</th>
                    <th>Deskripsi</th>
                    <th>Jumlah acara</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td class="small text-ink-muted tabular-nums">#<?= esc((string) $cat['id']) ?></td>
                        <td class="fw-semibold small text-ink"><?= esc($cat['category_name']) ?></td>
                        <td class="small"><code class="text-ink"><?= esc($cat['slug']) ?></code></td>
                        <td class="small text-ink-muted"><?= esc((string) ($cat['description'] ?? '-')) ?></td>
                        <td><span class="badge-chip tabular-nums"><?= esc((string) $cat['event_count']) ?></span></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= site_url('admin/event-categories/' . $cat['id'] . '/edit') ?>" class="btn btn-ink-outline btn-sm" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form method="post" action="<?= site_url('admin/event-categories/' . $cat['id'] . '/delete') ?>" class="d-inline" onsubmit="return confirm('Hapus kategori acara ini?')">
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
        $('#categoriesTable').DataTable({ pageLength: 10 });
    }
</script>
<?= $this->endSection() ?>
