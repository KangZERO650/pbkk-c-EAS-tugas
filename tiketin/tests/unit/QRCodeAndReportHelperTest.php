<?php

namespace Tests\Unit;

use App\Services\QRCodeService;
use App\Services\ReportService;
use CodeIgniter\Test\CIUnitTestCase;
use DateTimeImmutable;

/**
 * Lapis 1 (Ticket06): Unit test per-function untuk generator kode tiket,
 * token QR acak kriptografis, render PNG Data URI QR Code, dan agregasi tren harian DB-agnostic.
 */
final class QRCodeAndReportHelperTest extends CIUnitTestCase
{
    public function testGenerateTicketCodeAndUniqueQrToken(): void
    {
        $service = new QRCodeService();
        $code    = $service->generateTicketCode(new DateTimeImmutable('2026-12-15'));

        $this->assertMatchesRegularExpression('/^TKT-20261215-[A-F0-9]{6}$/', $code);

        $token1 = $service->generateQrToken();
        $token2 = $service->generateQrToken();

        $this->assertMatchesRegularExpression('/^[a-f0-9]{48}$/', $token1);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{48}$/', $token2);
        $this->assertNotSame($token1, $token2);
    }

    public function testRenderQrDataUriProducesValidBase64Png(): void
    {
        $service = new QRCodeService();
        $dataUri = $service->renderQrDataUri('tiketin-sample-qr-token-0123456789abcdef');

        $this->assertStringStartsWith('data:image/png;base64,', $dataUri);

        $rawPng = base64_decode(substr($dataUri, strlen('data:image/png;base64,')), true);
        $this->assertIsString($rawPng);
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $rawPng);
    }

    public function testAggregateDailyTrendSevenDaysAccurately(): void
    {
        $service = new ReportService();
        $anchor  = new DateTimeImmutable('2026-12-15');

        $trend = $service->aggregateDailyTrend([
            ['booking_date' => '2026-12-15 10:00:00', 'total_amount' => 150000],
            ['booking_date' => '2026-12-15 14:30:00', 'total_amount' => 255000],
            ['booking_date' => '2026-12-13 09:00:00', 'total_amount' => 500000],
            ['booking_date' => '2026-12-01 08:00:00', 'total_amount' => 999999], // di luar 7 hari
        ], 7, $anchor);

        $this->assertCount(7, $trend['labels']);
        $this->assertCount(7, $trend['revenues']);
        $this->assertCount(7, $trend['counts']);

        // Index 6 = 2026-12-15, Index 4 = 2026-12-13
        $this->assertSame(405000.0, $trend['revenues'][6]);
        $this->assertSame(2, $trend['counts'][6]);
        $this->assertSame(500000.0, $trend['revenues'][4]);
        $this->assertSame(1, $trend['counts'][4]);
        $this->assertSame(905000.0, array_sum($trend['revenues']));
    }
}
