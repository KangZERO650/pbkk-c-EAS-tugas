<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<!-- SYNCED PHOTO BANNER HEADER -->
<section class="py-4 tiketin-photo-banner catalog-hero-banner">
    <div class="container py-2">
        <div class="row align-items-center g-3">
            <div class="col-lg-5">
                <h1 class="h3 fw-bold text-white mb-1">Katalog acara TIKETIN</h1>
                <p class="small mb-0" style="color: rgba(255,255,255,0.82); max-width: 46ch;">
                    Temukan seminar, konser, workshop, festival, dan pertemuan komunitas terbaru.
                </p>
            </div>
            <div class="col-lg-7">
                <form method="get" action="<?= site_url('events') ?>" class="hero-search-card p-2">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <input type="text" name="q" value="<?= esc($filters['q']) ?>" class="form-control border-0 bg-transparent" placeholder="Cari acara atau lokasi...">
                        </div>
                        <div class="col-md-4 border-start-md">
                            <select name="category" class="form-select border-0 bg-transparent" aria-label="Filter kategori">
                                <option value="">Semua kategori</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= esc($cat['slug']) ?>" <?= $filters['category'] === $cat['slug'] ? 'selected' : '' ?>>
                                        <?= esc($cat['category_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 d-grid">
                            <button type="submit" class="btn btn-hanko btn-sm py-2">Cari acara</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<!-- CATEGORY FILTER STRIP -->
<section class="category-strip-section category-index-strip py-3">
    <div class="container">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="<?= site_url('events' . ($filters['q'] !== '' ? '?q=' . urlencode($filters['q']) : '')) ?>"
               class="category-chip <?= $filters['category'] === '' || $filters['category'] === 'all' ? 'active' : '' ?>">
                Semua kategori
            </a>
            <?php foreach ($categories as $cat): ?>
                <a href="<?= site_url('events?category=' . urlencode($cat['slug']) . ($filters['q'] !== '' ? '&q=' . urlencode($filters['q']) : '')) ?>"
                   class="category-chip <?= $filters['category'] === $cat['slug'] ? 'active' : '' ?>">
                    <?= esc($cat['category_name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- HASIL KATALOG -->
<section class="py-5">
    <div class="container">
        <?php if ($events === []): ?>
            <div class="empty-state-box text-center py-5 px-3">
                <i class="bi bi-calendar-x fs-2 d-block mb-2 text-ink-muted"></i>
                <h2 class="h5 fw-bold mb-1 text-ink">Tidak ada acara yang cocok</h2>
                <p class="small text-ink-muted mb-3 mx-auto" style="max-width: 44ch;">
                    Ubah kata kunci pencarian atau pilih kategori lain untuk melihat jadwal yang tersedia.
                </p>
                <a href="<?= site_url('events') ?>" class="btn btn-ink-outline btn-sm px-3">Reset filter</a>
            </div>
        <?php else: ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="small text-ink-muted">
                    Menampilkan <strong class="tabular-nums text-ink"><?= esc((string) count($events)) ?></strong> acara di halaman ini
                </div>
                <?php if ($filters['q'] !== '' || $filters['category'] !== ''): ?>
                    <a href="<?= site_url('events') ?>" class="link-action small">Tampilkan semua</a>
                <?php endif; ?>
            </div>

            <div class="row g-4">
                <?php foreach ($events as $ev): ?>
                    <div class="col-md-6 col-lg-3">
                        <?= view('partials/event_stub_card', ['event' => $ev, 'headingTag' => 'h2']) ?>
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
