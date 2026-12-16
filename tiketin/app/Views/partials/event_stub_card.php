<?php
/**
 * Uniform Ticket-Stub Event Card (Home & Catalog).
 *
 * @var array<string, mixed> $event
 * @var string               $headingTag 'h2' | 'h3'
 */
$headingTag = $headingTag ?? 'h3';

$monthsId = [
    1 => 'JAN', 2 => 'FEB', 3 => 'MAR', 4 => 'APR',
    5 => 'MEI', 6 => 'JUN', 7 => 'JUL', 8 => 'AGU',
    9 => 'SEP', 10 => 'OKT', 11 => 'NOV', 12 => 'DES',
];

$rawDate  = (string) ($event['event_date'] ?? '');
$ts       = $rawDate !== '' ? strtotime($rawDate) : false;
$stampDay = $ts !== false ? date('d', $ts) : '--';
$stampMon = $ts !== false ? ($monthsId[(int) date('n', $ts)] ?? strtoupper(date('M', $ts))) : '---';

$categoryStyles = [
    'seminar-workshop'    => ['icon' => 'bi-easel2', 'tone' => '#232730'],
    'konser-pertunjukan'  => ['icon' => 'bi-music-note-beamed', 'tone' => '#2C2224'],
    'kegiatan-pendidikan' => ['icon' => 'bi-mortarboard', 'tone' => '#1F2928'],
    'festival-pameran'    => ['icon' => 'bi-stars', 'tone' => '#1C1F24'],
    'kegiatan-komunitas'  => ['icon' => 'bi-people', 'tone' => '#27292E'],
];
$catSlug   = (string) ($event['category_slug'] ?? '');
$fallback  = $categoryStyles[$catSlug] ?? ['icon' => 'bi-calendar2-event', 'tone' => '#232730'];
$posterBg  = (string) ($event['gradient'] ?? $fallback['tone']);
$posterIco = (string) ($event['icon'] ?? $fallback['icon']);

$quota     = (int) ($event['quota'] ?? 0);
$soldQty   = (int) ($event['sold_qty'] ?? 0);
$availQty  = (int) ($event['available_qty'] ?? 0);
$isSoldOut = ($quota > 0 && $availQty <= 0);
$soldPct   = $quota > 0 ? min(100, max(0, (int) round(($soldQty / $quota) * 100))) : 0;
$isTight   = ! $isSoldOut && $quota > 0 && $availQty <= 20;
$minPrice  = (float) ($event['min_price'] ?? 0);
?>
<article class="ticket-stub-card <?= $isSoldOut ? 'is-sold-out' : '' ?>">
    <?php if (! empty($event['poster'])): ?>
        <div class="event-poster event-poster-has-img">
            <img src="<?= base_url('uploads/posters/' . rawurlencode((string) $event['poster'])) ?>" alt="<?= esc($event['event_name']) ?>" class="event-poster-img">
            <span class="event-cat-chip"><?= esc($event['category_name']) ?></span>
            <div class="stamp-date-box">
                <span class="stamp-day tabular-nums"><?= esc($stampDay) ?></span>
                <span class="stamp-month"><?= esc($stampMon) ?></span>
            </div>
        </div>
    <?php else: ?>
        <div class="event-poster" style="background-color: <?= esc($posterBg) ?>;">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <span class="event-cat-chip"><?= esc($event['category_name']) ?></span>
                <div class="stamp-date-box">
                    <span class="stamp-day tabular-nums"><?= esc($stampDay) ?></span>
                    <span class="stamp-month"><?= esc($stampMon) ?></span>
                </div>
            </div>
            <div class="event-poster-icon" aria-hidden="true">
                <i class="bi <?= esc($posterIco) ?>"></i>
            </div>
        </div>
    <?php endif; ?>

    <div class="ticket-stub-body">
        <<?= $headingTag ?> class="event-title mb-2"><?= esc($event['event_name']) ?></<?= $headingTag ?>>
        <div class="event-meta-list mb-3">
            <div class="text-truncate tabular-nums">
                <i class="bi bi-clock me-1"></i> <?= esc(substr((string) $event['start_time'], 0, 5)) ?> - <?= esc(substr((string) $event['end_time'], 0, 5)) ?> WIB
            </div>
            <div class="text-truncate">
                <i class="bi bi-geo-alt me-1"></i> <?= esc($event['venue']) ?>
            </div>
        </div>

        <div class="mt-auto">
            <div class="d-flex justify-content-between small mb-1 tabular-nums">
                <span class="text-ink-muted">Sisa kuota</span>
                <span class="fw-semibold" style="color: <?= $isSoldOut ? 'var(--ink-muted)' : ($isTight ? 'var(--hanko)' : 'var(--ink)') ?>;">
                    <?= esc((string) $availQty) ?> tiket
                </span>
            </div>
            <div class="quota-track">
                <div class="quota-fill <?= $isSoldOut ? 'is-soldout' : ($isTight ? 'is-tight' : '') ?>" style="width: <?= $isSoldOut ? 100 : $soldPct ?>%;"></div>
            </div>
        </div>
    </div>

    <?php if ($isSoldOut): ?>
        <?= view('partials/sold_tear_out', ['variant' => 'grid']) ?>
    <?php else: ?>
        <div class="stub-seam" aria-hidden="true"></div>
        <div class="ticket-stub-footer">
            <div>
                <div class="price-label">Mulai dari</div>
                <div class="price-value tabular-nums">Rp<?= number_format($minPrice, 0, ',', '.') ?></div>
            </div>
            <a href="<?= site_url('events/' . $event['slug']) ?>" class="btn btn-ink-outline btn-sm px-3">
                Pesan tiket
            </a>
        </div>
    <?php endif; ?>
</article>
