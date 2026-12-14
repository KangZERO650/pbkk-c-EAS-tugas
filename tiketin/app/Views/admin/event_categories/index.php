<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: #123B72;">Master Kategori Acara</h4>
        <p class="small text-muted mb-0">Kelola kategori jenis tiket acara di platform TIKETIN.</p>
    </div>
    <a href="<?= site_url('admin/event-categories/new') ?>" class="btn btn-secondary-custom btn-sm px-3">
        <i class="bi bi-plus-lg me-1"></i> Tambah Kategori
    </a>
</div>

<div class="card border-0 shadow-sm p-3" style="border-radius: 14px;">
    <div class="table-responsive">
        <table id="categoriesTable" class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Nama Kategori</th>
                    <th>Slug</th>
                    <th>Deskripsi</th>
                    <th>Jumlah Acara</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td class="small text-muted">#<?= esc((string) $cat['id']) ?></td>
                        <td class="fw-semibold small"><?= esc($cat['category_name']) ?></td>
                        <td class="small"><code><?= esc($cat['slug']) ?></code></td>
                        <td class="small text-muted"><?= esc((string) ($cat['description'] ?? '-')) ?></td>
                        <td><span class="badge bg-primary-subtle text-primary"><?= esc((string) $cat['event_count']) ?></span></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= site_url('admin/event-categories/' . $cat['id'] . '/edit') ?>" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form method="post" action="<?= site_url('admin/event-categories/' . $cat['id'] . '/delete') ?>" class="d-inline" onsubmit="return confirm('Hapus kategori acara ini?')">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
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
