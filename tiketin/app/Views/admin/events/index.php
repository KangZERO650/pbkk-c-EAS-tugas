<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: #123B72;">Kelola Acara</h4>
        <p class="small text-muted mb-0">
            <?= session()->get('role_slug') === 'admin' ? 'Daftar seluruh acara di platform.' : 'Daftar acara yang menjadi tanggung jawab Anda.' ?>
        </p>
    </div>
    <a href="<?= site_url('admin/events/new') ?>" class="btn btn-secondary-custom btn-sm px-3">
        <i class="bi bi-calendar-plus me-1"></i> Tambah Acara
    </a>
</div>

<div class="card border-0 shadow-sm p-3 mb-4" style="border-radius: 14px;">
    <form method="get" action="<?= site_url('admin/events') ?>" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-semibold mb-1">Cari Acara / Venue</label>
            <input type="text" name="q" value="<?= esc($filters['q']) ?>" class="form-control form-control-sm" placeholder="Ketik nama acara atau lokasi...">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Status Publikasi</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <option value="draft" <?= $filters['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                <option value="published" <?= $filters['status'] === 'published' ? 'selected' : '' ?>>Published</option>
                <option value="archived" <?= $filters['status'] === 'archived' ? 'selected' : '' ?>>Archived</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="<?= site_url('admin/events') ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm p-3" style="border-radius: 14px;">
    <div class="table-responsive">
        <table id="eventsTable" class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Acara</th>
                    <th>Kategori</th>
                    <th>Jadwal</th>
                    <th>Organizer</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($events as $ev): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <?php if (! empty($ev['poster'])): ?>
                                    <img src="<?= base_url('uploads/posters/' . rawurlencode((string) $ev['poster'])) ?>" alt="<?= esc($ev['event_name']) ?>" class="admin-event-thumb">
                                <?php else: ?>
                                    <div class="admin-event-thumb-placeholder" aria-hidden="true">
                                        <i class="bi bi-calendar-event"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="min-w-0">
                                    <div class="fw-semibold small"><?= esc($ev['event_name']) ?></div>
                                    <div class="text-muted" style="font-size: 0.78rem;"><i class="bi bi-geo-alt me-1"></i><?= esc($ev['venue']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="small"><?= esc($ev['category_name']) ?></td>
                        <td class="small text-nowrap">
                            <div><?= esc($ev['event_date']) ?></div>
                            <div class="text-muted" style="font-size: 0.78rem;"><?= esc(substr((string) $ev['start_time'], 0, 5)) ?> – <?= esc(substr((string) $ev['end_time'], 0, 5)) ?></div>
                        </td>
                        <td class="small"><?= esc($ev['organizer_name']) ?></td>
                        <td>
                            <?php
                            $badgeClass = match ($ev['status']) {
                                'published' => 'bg-success',
                                'archived'  => 'bg-secondary',
                                default     => 'bg-warning text-dark',
                            };
                            ?>
                            <span class="badge <?= $badgeClass ?>"><?= esc(ucfirst($ev['status'])) ?></span>
                        </td>
                        <td class="text-end text-nowrap">
                            <?php if ($ev['status'] === 'published'): ?>
                                <a href="<?= site_url('events/' . $ev['slug']) ?>" target="_blank" class="btn btn-outline-secondary btn-sm" title="Lihat Publik">
                                    <i class="bi bi-box-arrow-up-right"></i>
                                </a>
                            <?php endif; ?>
                            <a href="<?= site_url('admin/tickets?event_id=' . $ev['id']) ?>" class="btn btn-outline-info btn-sm" title="Kelola Tiket">
                                <i class="bi bi-ticket-detailed"></i>
                            </a>
                            <a href="<?= site_url('admin/events/' . $ev['id'] . '/edit') ?>" class="btn btn-outline-primary btn-sm" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form method="post" action="<?= site_url('admin/events/' . $ev['id'] . '/delete') ?>" class="d-inline" onsubmit="return confirm('Arsipkan & hapus acara ini?')">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Arsipkan/Hapus"><i class="bi bi-trash"></i></button>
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
        $('#eventsTable').DataTable({ pageLength: 10 });
    }
</script>
<?= $this->endSection() ?>
