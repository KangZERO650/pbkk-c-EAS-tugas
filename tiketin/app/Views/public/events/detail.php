<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<?php
$allQuotaSoldOut = ! $summary['has_on_sale']
    && (int) ($summary['total_quota'] ?? 0) > 0
    && (int) ($summary['total_available'] ?? 0) <= 0;
?>
<section class="py-5">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="<?= site_url('/') ?>">Beranda</a></li>
                <li class="breadcrumb-item"><a href="<?= site_url('events') ?>">Katalog acara</a></li>
                <li class="breadcrumb-item active text-ink-muted" aria-current="page"><?= esc($event['event_name']) ?></li>
            </ol>
        </nav>

        <div class="row g-4">
            <!-- Kiri: Poster & Informasi Acara -->
            <div class="col-lg-8">
                <div class="surface-panel overflow-hidden mb-4">
                    <?php if (! empty($event['poster'])): ?>
                        <div style="max-height: 360px; overflow: hidden; background: var(--ink); border-bottom: 1px solid var(--rule);">
                            <img src="<?= base_url('uploads/posters/' . rawurlencode((string) $event['poster'])) ?>" alt="<?= esc($event['event_name']) ?>" class="event-detail-poster-img">
                        </div>
                    <?php else: ?>
                        <div class="p-4 p-md-5 text-white" style="background: var(--ink); border-bottom: 1px solid var(--rule);">
                            <span class="event-cat-chip d-inline-block mb-3"><?= esc($event['category_name']) ?></span>
                            <h1 class="h2 fw-bold text-white mb-2"><?= esc($event['event_name']) ?></h1>
                            <div class="small" style="color: rgba(255,255,255,0.72);">
                                Diselenggarakan oleh <?= esc($event['organizer_name']) ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="p-4">
                        <?php if (! empty($event['poster'])): ?>
                            <span class="badge-chip mb-2"><?= esc($event['category_name']) ?></span>
                            <h1 class="h3 fw-bold text-ink mb-1"><?= esc($event['event_name']) ?></h1>
                            <p class="small text-ink-muted mb-4">
                                Diselenggarakan oleh <strong class="text-ink"><?= esc($event['organizer_name']) ?></strong>
                            </p>
                        <?php endif; ?>

                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <div class="surface-panel-muted p-3 h-100">
                                    <div class="small text-ink-muted mb-1"><i class="bi bi-calendar-event me-1"></i> Tanggal</div>
                                    <div class="fw-semibold small tabular-nums text-ink"><?= esc($event['event_date']) ?></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="surface-panel-muted p-3 h-100">
                                    <div class="small text-ink-muted mb-1"><i class="bi bi-clock me-1"></i> Waktu</div>
                                    <div class="fw-semibold small tabular-nums text-ink"><?= esc(substr((string) $event['start_time'], 0, 5)) ?> - <?= esc(substr((string) $event['end_time'], 0, 5)) ?> WIB</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="surface-panel-muted p-3 h-100">
                                    <div class="small text-ink-muted mb-1"><i class="bi bi-geo-alt me-1"></i> Lokasi</div>
                                    <div class="fw-semibold small text-ink"><?= esc($event['venue']) ?></div>
                                </div>
                            </div>
                        </div>

                        <?php if (! empty($event['address'])): ?>
                            <p class="small text-ink-muted mb-4">
                                <i class="bi bi-pin-map me-1 text-ink"></i> <?= esc($event['address']) ?>
                            </p>
                        <?php endif; ?>

                        <h2 class="h5 fw-bold text-ink mb-2">Deskripsi acara</h2>
                        <div class="small text-ink-muted" style="line-height: 1.72; white-space: pre-line; max-width: 58ch;">
                            <?= esc((string) ($event['description'] ?: 'Belum ada deskripsi rinci untuk acara ini.')) ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kanan: Panel Ringkasan Kuota & Kategori Tiket (Opsi A Level 1 & Level 2) -->
            <div class="col-lg-4">
                <div class="detail-summary-card sticky-top" style="top: 88px;">
                    <div class="p-4 <?= $allQuotaSoldOut ? 'pb-3' : '' ?>">
                        <h2 class="h5 fw-bold text-ink mb-1">Kategori tiket</h2>
                        <p class="small text-ink-muted mb-3 tabular-nums">
                            Sisa total kuota: <strong class="text-ink"><?= esc((string) $summary['total_available']) ?> tiket</strong>
                        </p>

                        <?php if ($tickets === []): ?>
                            <div class="surface-panel-muted p-3 small text-ink-muted mb-0">
                                Belum ada kategori tiket yang tersedia untuk acara ini.
                            </div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-3 <?= $allQuotaSoldOut ? 'mb-2' : 'mb-0' ?>">
                                <?php foreach ($tickets as $tc): ?>
                                    <?php
                                    $tierSold = ! $tc['on_sale']
                                        && (int) ($tc['quota'] ?? 0) > 0
                                        && (int) ($tc['available'] ?? 0) <= 0;
                                    ?>
                                    <div class="detail-tier-row <?= $tc['on_sale'] ? '' : 'is-sold' ?>">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                            <div class="fw-bold small text-ink"><?= esc($tc['ticket_name']) ?></div>
                                            <?php if ($tc['on_sale']): ?>
                                                <span class="badge-chip badge-chip-gate"><?= esc($tc['reason']) ?></span>
                                            <?php elseif ($tierSold): ?>
                                                <span class="sold-inline-pill">Sold</span>
                                            <?php else: ?>
                                                <span class="badge-chip"><?= esc($tc['reason']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="fw-bold tabular-nums mb-1 <?= $tc['on_sale'] ? 'text-ink' : 'text-ink-muted' ?>">
                                            Rp<?= number_format((float) $tc['price'], 0, ',', '.') ?>
                                        </div>
                                        <div class="small text-ink-muted tabular-nums">
                                            Sisa <strong class="text-ink"><?= esc((string) $tc['available']) ?></strong> / <?= esc((string) $tc['quota']) ?> tiket, maks. <?= esc((string) $tc['max_per_order']) ?> per transaksi
                                        </div>
                                        <?php if (! empty($tc['sale_end'])): ?>
                                            <div class="text-ink-muted tabular-nums mt-1" style="font-size: 0.75rem;">
                                                Penjualan s.d. <?= esc((string) $tc['sale_end']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($tickets !== []): ?>
                        <?php if ($summary['has_on_sale']): ?>
                            <div class="stub-seam" aria-hidden="true"></div>
                            <div class="p-4" style="background: #FAFAFA;">
                                <a href="<?= site_url('customer/bookings/checkout/' . $event['slug']) ?>" class="btn btn-hanko w-100 py-2">
                                    Pesan tiket sekarang
                                </a>
                            </div>
                        <?php elseif ($allQuotaSoldOut): ?>
                            <?= view('partials/sold_tear_out', ['variant' => 'detail']) ?>
                        <?php else: ?>
                            <div class="stub-seam" aria-hidden="true"></div>
                            <div class="p-4" style="background: #FAFAFA;">
                                <button type="button" class="btn btn-ink-outline w-100 py-2" disabled>
                                    Penjualan belum dibuka atau ditutup
                                </button>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
