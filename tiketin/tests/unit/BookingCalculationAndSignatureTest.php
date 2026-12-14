<?php

namespace Tests\Unit;

use App\Services\BookingService;
use App\Services\PaymentService;
use CodeIgniter\Test\CIUnitTestCase;
use DateTimeImmutable;

/**
 * Lapis 1 (Ticket05): Unit test per-function untuk perhitungan harga PRD 11.1,
 * generator kode booking, verifikasi signature HMAC-SHA256, dan transisi status pembayaran.
 */
final class BookingCalculationAndSignatureTest extends CIUnitTestCase
{
    public function testCalculatePricingMatchesPrdExampleAndHandlesDiscount(): void
    {
        $service = new BookingService();

        // Contoh persis PRD 11.1: VIP Rp250.000 x 2 + Rp5.000 admin - Rp0 diskon = Rp505.000
        $res = $service->calculatePricing([
            ['unit_price' => 250000, 'quantity' => 2],
        ], 5000.0, 0.0);

        $this->assertSame(500000.0, $res['subtotal']);
        $this->assertSame(5000.0, $res['admin_fee']);
        $this->assertSame(0.0, $res['discount']);
        $this->assertSame(505000.0, $res['total_amount']);

        // Diskon tidak membuat total negatif
        $resZero = $service->calculatePricing([
            ['unit_price' => 50000, 'quantity' => 1],
        ], 5000.0, 999999.0);
        $this->assertSame(0.0, $resZero['total_amount']);
    }

    public function testGenerateBookingCodeMatchesExpectedPattern(): void
    {
        $service = new BookingService();
        $code    = $service->generateBookingCode(new DateTimeImmutable('2026-12-14'));

        $this->assertMatchesRegularExpression('/^BKG-20261214-[A-F0-9]{6}$/', $code);
    }

    public function testHmacWebhookSignatureVerificationAndStatusTransitions(): void
    {
        $service = new PaymentService(null, null, 'unit-secret-key');
        $payload = '{"gateway_event_id":"evt_1","payment_reference":"PAY-001","status":"Paid","amount":505000}';
        $sig     = $service->computeSignature($payload);

        $this->assertTrue($service->verifySignature($payload, $sig));
        $this->assertTrue($service->verifySignature($payload, 'sha256=' . $sig));
        $this->assertFalse($service->verifySignature($payload, 'invalid-sig'));
        $this->assertFalse($service->verifySignature($payload, ''));
        $this->assertFalse($service->verifySignature($payload . ' ', $sig));

        // Status transitions
        $this->assertTrue($service->isValidStatusTransition('Pending', 'Paid'));
        $this->assertTrue($service->isValidStatusTransition('Pending', 'Failed'));
        $this->assertTrue($service->isValidStatusTransition('Pending', 'Expired'));
        $this->assertTrue($service->isValidStatusTransition('Paid', 'Refunded'));
        $this->assertFalse($service->isValidStatusTransition('Paid', 'Pending'));
        $this->assertFalse($service->isValidStatusTransition('Failed', 'Paid'));
        $this->assertFalse($service->isValidStatusTransition('Expired', 'Paid'));
    }
}
