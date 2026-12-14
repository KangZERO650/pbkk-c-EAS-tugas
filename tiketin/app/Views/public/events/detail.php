<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="<?= site_url('/') ?>">Beranda</a></li>
                <li class="breadcrumb-item"><a href="<?= site_url('events') ?>">Acara</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= esc($event['event_name']) ?></li>
            </ol>
        </nav>

        <div class="row g-4">
            <!-- Kiri: Poster & Informasi Acara -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm overflow-hidden mb-4" style="border-radius: 18px;">
                    <?php if (! empty($event['poster'])): ?>
                        <div style="max-height: 360px; overflow: hidden; background: #123B72;">
                            <img src="<?= base_url('uploads/posters/' . rawurlencode((string) $event['poster'])) ?>" alt="<?= esc($event['event_name']) ?>" class="w-100" style="max-height: 360px; object-fit: cover;">
                        </div>
                    <?php else: ?>
                        <div class="p-4 p-md-5 text-white" style="background: linear-gradient(135deg, #123B72 0%, #2563EB 100%);">
                            <span class="badge event-cat-badge mb-2"><?= esc($event['category_name']) ?></span>
                            <h1 class="h2 fw-bold mb-1"><?= esc($event['event_name']) ?></h1>
                            <div class="small text-white-50">Diselenggarakan oleh <?= esc($event['organizer_name']) ?></div>
                        </div>
                    <?php endif; ?>

                    <div class="card-body p-4">
                        <?php if (! empty($event['poster'])): ?>
                            <span class="badge bg-primary-subtle text-primary mb-2"><?= esc($event['category_name']) ?></span>
                            <h1 class="h3 fw-bold mb-1" style="color: #123B72;"><?= esc($event['event_name']) ?></h1>
                            <p class="small text-muted mb-3">Diselenggarakan oleh <strong><?= esc($event['organizer_name']) ?></strong></p>
                        <?php endif; ?>

                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <div class="info-tile p-3 h-100">
                                    <div class="small text-muted mb-1"><i class="bi bi-calendar-event text-primary me-1"></i> Tanggal</div>
                                    <div class="fw-semibold small"><?= esc($event['event_date']) ?></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-tile p-3 h-100">
                                    <div class="small text-muted mb-1"><i class="bi bi-clock text-primary me-1"></i> Waktu</div>
                                    <div class="fw-semibold small"><?= esc(substr((string) $event['start_time'], 0, 5)) ?> – <?= esc(substr((string) $event['end_time'], 0, 5)) ?> WIB</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-tile p-3 h-100">
                                    <div class="small text-muted mb-1"><i class="bi bi-geo-alt text-primary me-1"></i> Lokasi</div>
                                    <div class="fw-semibold small"><?= esc($event['venue']) ?></div>
                                </div>
                            </div>
                        </div>

                        <?php if (! empty($event['address'])): ?>
                            <p class="small text-muted mb-3"><i class="bi bi-pin-map me-1 text-primary"></i> <?= esc($event['address']) ?></p>
                        <?php endif; ?>

                        <h5 class="fw-bold mb-2" style="color: #123B72;">Deskripsi Acara</h5>
                        <div class="text-muted small" style="line-height: 1.75; white-space: pre-line;">
                            <?= esc((string) ($event['description'] ?: 'Belum ada deskripsi rinci untuk acara ini.')) ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kanan: Kategori Tiket & Aksi Pemesanan -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm p-4 sticky-top" style="top: 88px; border-radius: 18px;">
                    <h5 class="fw-bold mb-1" style="color: #123B72;">Kategori Tiket</h5>
                    <p class="small text-muted mb-3">Sisa total kuota: <strong><?= esc((string) $summary['total_available']) ?> tiket</strong></p>

                    <?php if ($tickets === []): ?>
                        <div class="alert alert-light border small text-muted mb-0">
                            Belum ada kategori tiket yang tersedia untuk acara ini.
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-3 mb-4">
                            <?php foreach ($tickets as $tc): ?>
                                <div class="p-3 rounded-3 border <?= $tc['on_sale'] ? 'bg-white' : 'bg-light opacity-75' ?>">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                        <div class="fw-bold small"><?= esc($tc['ticket_name']) ?></div>
                                        <span class="badge <?= $tc['on_sale'] ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                            <?= esc($tc['reason']) ?>
                                        </span>
                                    </div>
                                    <div class="fw-bold text-primary mb-1">Rp<?= number_format((float) $tc['price'], 0, ',', '.') ?></div>
                                    <div class="small text-muted">
                                        Sisa: <strong><?= esc((string) $tc['available']) ?></strong> / <?= esc((string) $tc['quota']) ?> • Maks. <?= esc((string) $tc['max_per_order']) ?>/transaksi
                                    </div>
                                    <?php if (! empty($tc['sale_end'])): ?>
                                        <div class="text-muted" style="font-size: 0.75rem;">
                                            Penjualan s.d. <?= esc((string) $tc['sale_end']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if ($summary['has_on_sale']): ?>
                            <a href="<?= site_url('customer/bookings/checkout/' . $event['slug']) ?>" class="btn btn-secondary-custom w-100 py-2">
                                <i class="bi bi-bag-check me-1"></i> Pesan Tiket Sekarang
                            </a>
                        <?php else: ?>
                            <button type="button" class="btn btn-secondary w-100 py-2" disabled>
                                Penjualan Ditutup / Kuota Habis
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
