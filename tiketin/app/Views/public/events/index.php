<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="py-4" style="background: linear-gradient(135deg, #0C2A54 0%, #123B72 55%, #1E4FA8 100%);">
    <div class="container py-3">
        <div class="row align-items-center g-3">
            <div class="col-lg-5 text-white">
                <h1 class="h3 fw-bold mb-1">Katalog Acara TIKETIN</h1>
                <p class="small text-white-50 mb-0">Temukan seminar, konser, workshop, festival, dan kegiatan komunitas terbaru.</p>
            </div>
            <div class="col-lg-7">
                <form method="get" action="<?= site_url('events') ?>" class="hero-search-card p-2">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <input type="text" name="q" value="<?= esc($filters['q']) ?>" class="form-control border-0 shadow-none" placeholder="Cari acara atau lokasi...">
                        </div>
                        <div class="col-md-4 border-start-md">
                            <select name="category" class="form-select border-0 shadow-none">
                                <option value="">Semua Kategori</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= esc($cat['slug']) ?>" <?= $filters['category'] === $cat['slug'] ? 'selected' : '' ?>>
                                        <?= esc($cat['category_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 d-grid">
                            <button type="submit" class="btn btn-accent-custom fw-semibold btn-sm py-2">
                                <i class="bi bi-search me-1"></i> Cari
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <!-- Category Pills -->
        <div class="d-flex flex-wrap gap-2 mb-4">
            <a href="<?= site_url('events' . ($filters['q'] !== '' ? '?q=' . urlencode($filters['q']) : '')) ?>"
               class="btn btn-sm <?= $filters['category'] === '' || $filters['category'] === 'all' ? 'btn-secondary-custom' : 'btn-outline-primary-custom' ?>">
                Semua Kategori
            </a>
            <?php foreach ($categories as $cat): ?>
                <a href="<?= site_url('events?category=' . urlencode($cat['slug']) . ($filters['q'] !== '' ? '&q=' . urlencode($filters['q']) : '')) ?>"
                   class="btn btn-sm <?= $filters['category'] === $cat['slug'] ? 'btn-secondary-custom' : 'btn-outline-primary-custom' ?>">
                    <?= esc($cat['category_name']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($events === []): ?>
            <div class="empty-filter-state text-center py-5">
                <i class="bi bi-calendar-x fs-1 text-muted d-block mb-2"></i>
                <h5 class="fw-bold mb-1" style="color: #123B72;">Belum Ada Acara Ditemukan</h5>
                <p class="small text-muted mb-3">Coba ubah kata kunci pencarian atau pilih kategori lain.</p>
                <a href="<?= site_url('events') ?>" class="btn btn-outline-primary-custom btn-sm">Reset Pencarian</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($events as $ev): ?>
                    <div class="col-md-6 col-lg-3">
                        <article class="card event-card h-100 border-0">
                            <?php if (! empty($ev['poster'])): ?>
                                <div class="event-poster p-0" style="background: #123B72;">
                                    <img src="<?= base_url('uploads/posters/' . rawurlencode((string) $ev['poster'])) ?>" alt="<?= esc($ev['event_name']) ?>" class="w-100 h-100" style="object-fit: cover;">
                                    <span class="badge event-cat-badge position-absolute top-0 start-0 m-2"><?= esc($ev['category_name']) ?></span>
                                    <span class="event-date-pill position-absolute bottom-0 start-0 m-2">
                                        <i class="bi bi-calendar-event me-1"></i> <?= esc($ev['event_date']) ?>
                                    </span>
                                </div>
                            <?php else: ?>
                                <div class="event-poster" style="background: linear-gradient(135deg, #123B72 0%, #2563EB 100%);">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <span class="badge event-cat-badge"><?= esc($ev['category_name']) ?></span>
                                        <span class="badge <?= $ev['has_on_sale'] ? 'event-accent-badge' : 'bg-secondary' ?>">
                                            <?= $ev['has_on_sale'] ? 'Tersedia' : 'Habis / Tutup' ?>
                                        </span>
                                    </div>
                                    <div class="event-poster-icon" aria-hidden="true"><i class="bi bi-calendar2-event"></i></div>
                                    <div class="event-date-pill">
                                        <i class="bi bi-calendar-event me-1"></i> <?= esc($ev['event_date']) ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="card-body d-flex flex-column p-3">
                                <h5 class="event-title mb-2"><?= esc($ev['event_name']) ?></h5>
                                <div class="small text-muted mb-3">
                                    <div class="mb-1 text-truncate">
                                        <i class="bi bi-clock me-1 text-primary"></i>
                                        <?= esc(substr((string) $ev['start_time'], 0, 5)) ?> – <?= esc(substr((string) $ev['end_time'], 0, 5)) ?> WIB
                                    </div>
                                    <div class="text-truncate">
                                        <i class="bi bi-geo-alt me-1 text-primary"></i>
                                        <?= esc($ev['venue']) ?>
                                    </div>
                                </div>

                                <div class="mt-auto pt-2 border-top d-flex align-items-center justify-content-between gap-2">
                                    <div>
                                        <div class="price-label">Mulai dari</div>
                                        <div class="price-value">Rp<?= number_format((float) $ev['min_price'], 0, ',', '.') ?></div>
                                    </div>
                                    <a href="<?= site_url('events/' . $ev['slug']) ?>" class="btn btn-secondary-custom btn-sm px-3">
                                        Detail
                                    </a>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($pager !== null): ?>
                <div class="mt-5 d-flex justify-content-center">
                    <?= $pager->links() ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
<?= $this->endSection() ?>
