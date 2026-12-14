<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: #123B72;">Manajemen Pengguna</h4>
        <p class="small text-muted mb-0">Kelola akun Super Admin, Event Organizer, Ticket Officer, dan Customer.</p>
    </div>
    <a href="<?= site_url('admin/users/new') ?>" class="btn btn-secondary-custom btn-sm px-3">
        <i class="bi bi-person-plus-fill me-1"></i> Tambah Pengguna
    </a>
</div>

<!-- Filter Bar -->
<div class="card border-0 shadow-sm p-3 mb-4" style="border-radius: 14px;">
    <form method="get" action="<?= site_url('admin/users') ?>" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Cari Nama / Email</label>
            <input type="text" name="q" value="<?= esc($filters['q']) ?>" class="form-control form-control-sm" placeholder="Ketik kata kunci...">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Role</label>
            <select name="role_id" class="form-select form-select-sm">
                <option value="">Semua Role</option>
                <?php foreach ($roles as $r): ?>
                    <option value="<?= esc((string) $r['id']) ?>" <?= (string) $filters['role_id'] === (string) $r['id'] ? 'selected' : '' ?>>
                        <?= esc($r['role_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="<?= site_url('admin/users') ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<!-- Users Table -->
<div class="card border-0 shadow-sm p-3" style="border-radius: 14px;">
    <div class="table-responsive">
        <table id="usersTable" class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="small text-muted">#<?= esc((string) $u['id']) ?></td>
                        <td class="fw-semibold small"><?= esc($u['name']) ?></td>
                        <td class="small"><?= esc($u['email']) ?></td>
                        <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= esc($u['role_name']) ?></span></td>
                        <td>
                            <?php if ($u['status'] === 'active'): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="<?= site_url('admin/users/' . $u['id'] . '/edit') ?>" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <?php if ((int) $u['id'] !== (int) session()->get('user_id')): ?>
                                <form method="post" action="<?= site_url('admin/users/' . $u['id'] . '/toggle-status') ?>" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline-warning btn-sm" title="Aktifkan / Nonaktifkan">
                                        <i class="bi <?= $u['status'] === 'active' ? 'bi-person-slash' : 'bi-person-check' ?>"></i>
                                    </button>
                                </form>
                                <form method="post" action="<?= site_url('admin/users/' . $u['id'] . '/delete') ?>" class="d-inline" onsubmit="return confirm('Hapus akun pengguna ini?')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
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
        $('#usersTable').DataTable({
            pageLength: 10,
            order: [[0, 'desc']],
            language: { search: 'Cari di tabel:' }
        });
    }
</script>
<?= $this->endSection() ?>
