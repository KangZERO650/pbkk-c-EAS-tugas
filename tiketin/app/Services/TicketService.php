<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeInterface;

class TicketService
{
    /**
     * Menghitung sisa stok tersedia sesuai PRD 8.4:
     * Available = Quota - Reserved Qty - Sold Qty
     */
    public function calculateAvailable(array $ticketCategory): int
    {
        $quota    = (int) ($ticketCategory['quota'] ?? 0);
        $reserved = (int) ($ticketCategory['reserved_qty'] ?? 0);
        $sold     = (int) ($ticketCategory['sold_qty'] ?? 0);

        return max(0, $quota - $reserved - $sold);
    }

    /**
     * Memeriksa apakah waktu saat ini berada dalam periode penjualan (sale_start..sale_end).
     */
    public function isWithinSalePeriod(array $ticketCategory, ?DateTimeInterface $now = null): bool
    {
        $current = $now ?? new DateTimeImmutable('now');

        $saleStart = $ticketCategory['sale_start'] ?? null;
        if (is_string($saleStart) && trim($saleStart) !== '') {
            $startDt = new DateTimeImmutable($saleStart);
            if ($current < $startDt) {
                return false;
            }
        }

        $saleEnd = $ticketCategory['sale_end'] ?? null;
        if (is_string($saleEnd) && trim($saleEnd) !== '') {
            $endDt = new DateTimeImmutable($saleEnd);
            if ($current > $endDt) {
                return false;
            }
        }

        return true;
    }

    /**
     * Menentukan apakah kategori tiket aktif, dalam periode penjualan, dan masih memiliki kuota.
     */
    public function isOnSale(array $ticketCategory, ?DateTimeInterface $now = null): bool
    {
        if (($ticketCategory['status'] ?? 'inactive') !== 'active') {
            return false;
        }

        if ($this->calculateAvailable($ticketCategory) <= 0) {
            return false;
        }

        return $this->isWithinSalePeriod($ticketCategory, $now);
    }

    /**
     * Memberikan status ketersediaan lengkap untuk tampilan publik maupun validasi transaksi.
     *
     * @return array{available: int, on_sale: bool, reason: string}
     */
    public function getAvailabilityInfo(array $ticketCategory, ?DateTimeInterface $now = null): array
    {
        $current   = $now ?? new DateTimeImmutable('now');
        $available = $this->calculateAvailable($ticketCategory);

        if (($ticketCategory['status'] ?? 'inactive') !== 'active') {
            return ['available' => $available, 'on_sale' => false, 'reason' => 'Nonaktif'];
        }

        $saleStart = $ticketCategory['sale_start'] ?? null;
        if (is_string($saleStart) && trim($saleStart) !== '' && $current < new DateTimeImmutable($saleStart)) {
            return ['available' => $available, 'on_sale' => false, 'reason' => 'Belum Dibuka'];
        }

        $saleEnd = $ticketCategory['sale_end'] ?? null;
        if (is_string($saleEnd) && trim($saleEnd) !== '' && $current > new DateTimeImmutable($saleEnd)) {
            return ['available' => $available, 'on_sale' => false, 'reason' => 'Penjualan Berakhir'];
        }

        if ($available <= 0) {
            return ['available' => 0, 'on_sale' => false, 'reason' => 'Kuota Habis'];
        }

        return ['available' => $available, 'on_sale' => true, 'reason' => 'Tersedia'];
    }

    /**
     * Memvalidasi kuantitas pembelian tiket terhadap stok, batas max_per_order, dan periode jual.
     *
     * @return array{valid: bool, error: ?string}
     */
    public function validatePurchaseQuantity(array $ticketCategory, int $quantity, ?DateTimeInterface $now = null): array
    {
        if ($quantity < 1) {
            return ['valid' => false, 'error' => 'Jumlah tiket minimal 1.'];
        }

        $info = $this->getAvailabilityInfo($ticketCategory, $now);
        if (! $info['on_sale']) {
            return ['valid' => false, 'error' => 'Kategori tiket tidak dapat dibeli (' . $info['reason'] . ').'];
        }

        $maxPerOrder = max(1, (int) ($ticketCategory['max_per_order'] ?? 5));
        if ($quantity > $maxPerOrder) {
            return ['valid' => false, 'error' => "Maksimal pembelian adalah {$maxPerOrder} tiket per transaksi."];
        }

        if ($quantity > $info['available']) {
            return ['valid' => false, 'error' => "Stok tidak mencukupi. Tersisa {$info['available']} tiket."];
        }

        return ['valid' => true, 'error' => null];
    }

    /**
     * Ringkasan harga minimum, total kuota, terjual, dan sisa tiket dari daftar kategori tiket suatu acara.
     *
     * @param list<array<string, mixed>> $ticketCategories
     *
     * @return array{min_price: float, total_quota: int, total_sold: int, total_available: int, has_on_sale: bool}
     */
    public function summarizeEventTickets(array $ticketCategories, ?DateTimeInterface $now = null): array
    {
        $minPrice       = null;
        $totalQuota     = 0;
        $totalSold      = 0;
        $totalAvailable = 0;
        $hasOnSale      = false;

        foreach ($ticketCategories as $tc) {
            $price = (float) ($tc['price'] ?? 0);
            if ($minPrice === null || $price < $minPrice) {
                $minPrice = $price;
            }
            $totalQuota     += (int) ($tc['quota'] ?? 0);
            $totalSold      += (int) ($tc['sold_qty'] ?? 0);
            $totalAvailable += $this->calculateAvailable($tc);
            if ($this->isOnSale($tc, $now)) {
                $hasOnSale = true;
            }
        }

        return [
            'min_price'       => $minPrice ?? 0.0,
            'total_quota'     => $totalQuota,
            'total_sold'      => $totalSold,
            'total_available' => $totalAvailable,
            'has_on_sale'     => $hasOnSale,
        ];
    }
}
