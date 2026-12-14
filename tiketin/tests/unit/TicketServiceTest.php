<?php

namespace Tests\Unit;

use App\Services\TicketService;
use CodeIgniter\Test\CIUnitTestCase;
use DateTimeImmutable;

/**
 * Lapis 1 (Ticket04): Unit test per-function untuk TicketService
 * (perhitungan stok PRD 8.4, periode penjualan, validasi pembelian, dan ringkasan tiket).
 */
final class TicketServiceTest extends CIUnitTestCase
{
    private TicketService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new TicketService();
    }

    public function testCalculateAvailableFollowsPrdFormulaAndNeverGoesNegative(): void
    {
        $this->assertSame(65, $this->service->calculateAvailable([
            'quota'        => 100,
            'reserved_qty' => 15,
            'sold_qty'     => 20,
        ]));

        $this->assertSame(0, $this->service->calculateAvailable([
            'quota'        => 10,
            'reserved_qty' => 8,
            'sold_qty'     => 5,
        ]));
    }

    public function testSalePeriodAndOnSaleStatusDetection(): void
    {
        $now = new DateTimeImmutable('2026-12-15 12:00:00');

        $activeTicket = [
            'quota'        => 50,
            'reserved_qty' => 5,
            'sold_qty'     => 10,
            'sale_start'   => '2026-12-10 00:00:00',
            'sale_end'     => '2026-12-20 23:59:59',
            'status'       => 'active',
        ];
        $this->assertTrue($this->service->isOnSale($activeTicket, $now));
        $this->assertSame('Tersedia', $this->service->getAvailabilityInfo($activeTicket, $now)['reason']);

        // Belum dibuka
        $futureTicket = array_merge($activeTicket, ['sale_start' => '2026-12-16 00:00:00']);
        $this->assertFalse($this->service->isOnSale($futureTicket, $now));
        $this->assertSame('Belum Dibuka', $this->service->getAvailabilityInfo($futureTicket, $now)['reason']);

        // Sudah berakhir
        $expiredTicket = array_merge($activeTicket, ['sale_end' => '2026-12-14 23:59:59']);
        $this->assertFalse($this->service->isOnSale($expiredTicket, $now));
        $this->assertSame('Penjualan Berakhir', $this->service->getAvailabilityInfo($expiredTicket, $now)['reason']);

        // Kuota habis
        $soldOut = array_merge($activeTicket, ['reserved_qty' => 20, 'sold_qty' => 30]);
        $this->assertFalse($this->service->isOnSale($soldOut, $now));
        $this->assertSame('Kuota Habis', $this->service->getAvailabilityInfo($soldOut, $now)['reason']);

        // Status nonaktif
        $inactive = array_merge($activeTicket, ['status' => 'inactive']);
        $this->assertFalse($this->service->isOnSale($inactive, $now));
        $this->assertSame('Nonaktif', $this->service->getAvailabilityInfo($inactive, $now)['reason']);
    }

    public function testValidatePurchaseQuantityChecksLimitsAndStock(): void
    {
        $now    = new DateTimeImmutable('2026-12-15 12:00:00');
        $ticket = [
            'quota'         => 10,
            'reserved_qty'  => 5,
            'sold_qty'      => 2, // available = 3
            'max_per_order' => 4,
            'sale_start'    => '2026-12-01 00:00:00',
            'sale_end'      => '2026-12-25 00:00:00',
            'status'        => 'active',
        ];

        $this->assertTrue($this->service->validatePurchaseQuantity($ticket, 3, $now)['valid']);
        $this->assertFalse($this->service->validatePurchaseQuantity($ticket, 0, $now)['valid']);
        $this->assertFalse($this->service->validatePurchaseQuantity($ticket, 5, $now)['valid']); // melebihi max_per_order
        $this->assertFalse($this->service->validatePurchaseQuantity($ticket, 4, $now)['valid']); // melebihi available (3)
    }

    public function testSummarizeEventTicketsAggregatesMinPriceAndTotals(): void
    {
        $now     = new DateTimeImmutable('2026-12-15 12:00:00');
        $summary = $this->service->summarizeEventTickets([
            ['price' => 250000, 'quota' => 100, 'reserved_qty' => 10, 'sold_qty' => 40, 'status' => 'active'],
            ['price' => 150000, 'quota' => 50, 'reserved_qty' => 0, 'sold_qty' => 50, 'status' => 'active'],
        ], $now);

        $this->assertSame(150000.0, $summary['min_price']);
        $this->assertSame(150, $summary['total_quota']);
        $this->assertSame(90, $summary['total_sold']);
        $this->assertSame(50, $summary['total_available']);
        $this->assertTrue($summary['has_on_sale']);
    }
}
