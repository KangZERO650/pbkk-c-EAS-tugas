<?php
/**
 * Shared Engineered Tear-Out Sold component.
 *
 * @var string $variant 'grid' | 'hero' | 'detail'
 */
$variant  = $variant ?? 'grid';
$iconSize = $variant === 'hero' ? 20 : 18;
$tearPath = 'M0,8 L7,7.5 L12,8.7 L19,7.6 L25,8.4 L32,7.3 L39,8.8 L45,7.8 L53,8.5 L59,7.4 L67,8.6 L74,7.7 L82,8.9 L89,7.5 L97,8.4 L104,7.3 L112,8.7 L119,7.8 L127,8.5 L134,7.4 L142,8.8 L149,7.6 L157,8.5 L164,7.3 L172,8.6 L179,7.7 L187,8.9 L194,7.5 L202,8.4 L210,7.4 L218,8.7 L225,7.8 L233,8.5 L240,7.3 L248,8.8 L255,7.6 L263,8.5 L270,7.4 L278,8.7 L285,7.7 L293,8.8 L300,7.5 L308,8.4 L314,7.6 L320,8';
?>
<div class="ticket-stub-void" aria-label="Tiket habis terjual">
    <div class="stub-tear-edge" aria-hidden="true">
        <svg viewBox="0 0 320 16" preserveAspectRatio="none" aria-hidden="true">
            <path d="M320,0 L0,0 <?= str_replace('M0,8', 'L0,8', $tearPath) ?> Z" fill="#FFFFFF"/>
            <path d="<?= $tearPath ?>" fill="none" stroke="#DCDFE4" stroke-width="0.75"/>
        </svg>
    </div>
    <div class="ticket-stub-soldout">
        <span class="sold-wordmark">Sold</span>
        <span class="sold-void-rule" aria-hidden="true"></span>
        <span class="sold-void-mark" aria-hidden="true">
            <?php if ($iconSize === 20): ?>
                <svg viewBox="0 0 20 20" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round">
                    <circle cx="10" cy="10" r="8"/>
                    <line x1="4.5" y1="15.5" x2="15.5" y2="4.5"/>
                </svg>
            <?php else: ?>
                <svg viewBox="0 0 18 18" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round">
                    <circle cx="9" cy="9" r="7.25"/>
                    <line x1="4" y1="14" x2="14" y2="4"/>
                </svg>
            <?php endif; ?>
        </span>
    </div>
</div>
