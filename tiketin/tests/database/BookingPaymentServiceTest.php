<?php

namespace Tests\Database;

use App\Database\Seeds\DemoSeeder;
use App\Models\BookingModel;
use App\Models\EventModel;
use App\Models\PaymentLogModel;
use App\Models\PaymentModel;
use App\Models\TicketCategoryModel;
use App\Models\UserModel;
use App\Services\BookingService;
use App\Services\PaymentService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use RuntimeException;

/**
 * Lapis 2 (Ticket05): Service & DB Integration Test pada PostgreSQL (tiketin_test)
 * untuk reservasi stok atomik (SELECT ... FOR UPDATE), anti-overselling,
 * releaseExpiredBookings(), validasi signature + audit payment_logs, dan idempotency webhook.
 */
final class BookingPaymentServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DemoSeeder::class;

    public function testAtomicReservationOversellingRejectionAndExpiryRelease(): void
    {
        $customer    = (new UserModel())->findWithRoleByEmail('customer@tiketin.local');
        $event       = (new EventModel())->findPublishedBySlug('indonesia-tech-ai-summit-2026');
        $ticketModel = new TicketCategoryModel();
        $tickets     = $ticketModel->findByEvent((int) $event['id'], true);
        $vip         = $tickets[count($tickets) - 1]; // VIP Access (quota=30, max_per_order=2)

        // Set kuota kecil untuk menguji batas stok persis
        $ticketModel->skipValidation(true)->update((int) $vip['id'], ['quota' => 3, 'max_per_order' => 2]);

        $bookingService = new BookingService($this->db);

        // 1. Booking 2 tiket -> reserved_qty menjadi 2, sisa 1
        $res1 = $bookingService->createBooking(
            (int) $customer['id'],
            (int) $event['id'],
            [['ticket_category_id' => (int) $vip['id'], 'quantity' => 2]],
            ['name' => 'Budi Santoso', 'email' => 'customer@tiketin.local']
        );
        $this->assertSame('Pending', $res1['booking']['status']);
        $this->assertSame(2, (int) $ticketModel->find((int) $vip['id'])['reserved_qty']);
        $this->assertSame(905000.0, (float) $res1['booking']['total_amount']); // 2*450000 + 5000

        // 2. Booking 2 tiket lagi melebihi sisa 1 -> HARUS DITOLAK & stok tidak berubah!
        $thrown = false;
        try {
            $bookingService->createBooking(
                (int) $customer['id'],
                (int) $event['id'],
                [['ticket_category_id' => (int) $vip['id'], 'quantity' => 2]],
                ['name' => 'Budi Santoso', 'email' => 'customer@tiketin.local']
            );
        } catch (RuntimeException $e) {
            $thrown = true;
            $this->assertStringContainsString('Stok tidak mencukupi', $e->getMessage());
        }
        $this->assertTrue($thrown);
        $this->assertSame(2, (int) $ticketModel->find((int) $vip['id'])['reserved_qty']);

        // 3. Simulasikan booking melewati expired_at -> releaseExpiredBookings() melepas stok
        $this->db->table('bookings')
            ->where('id', $res1['booking']['id'])
            ->update(['expired_at' => '2020-01-01 00:00:00']);

        $released = $bookingService->releaseExpiredBookings();
        $this->assertSame(1, $released);
        $this->assertSame('Expired', (new BookingModel())->find((int) $res1['booking']['id'])['status']);
        $this->assertSame(0, (int) $ticketModel->find((int) $vip['id'])['reserved_qty']);
    }

    public function testWebhookInvalidSignatureAmountMismatchAtomicPaidAndIdempotentReplay(): void
    {
        $customer       = (new UserModel())->findWithRoleByEmail('customer@tiketin.local');
        $event          = (new EventModel())->findPublishedBySlug('indonesia-tech-ai-summit-2026');
        $ticketModel    = new TicketCategoryModel();
        $tickets        = $ticketModel->findByEvent((int) $event['id'], true);
        $earlyBird      = $tickets[0]; // Rp150.000
        $bookingService = new BookingService($this->db);
        $paymentService = new PaymentService($this->db, $bookingService, 'test-webhook-secret');

        $created = $bookingService->createBooking(
            (int) $customer['id'],
            (int) $event['id'],
            [['ticket_category_id' => (int) $earlyBird['id'], 'quantity' => 2]],
            ['name' => 'Budi Santoso', 'email' => 'customer@tiketin.local']
        );
        $bookingId = (int) $created['booking']['id'];
        $payment   = $paymentService->createPayment($bookingId, 'qris', (int) $customer['id']);

        // 1. Signature tidak valid -> 401 & tetap tercatat di payment_logs
        $badPayload = json_encode([
            'gateway_event_id'  => 'evt_tampered_1',
            'payment_reference' => $payment['payment_reference'],
            'amount'            => 305000,
            'status'            => 'Paid',
        ]);
        $badRes = $paymentService->handleWebhook((string) $badPayload, 'forged-signature');
        $this->assertSame(401, $badRes['http_code']);
        $this->assertSame(1, (new PaymentLogModel())->where('signature_valid', false)->countAllResults());
        $this->assertSame('Pending', (new BookingModel())->find($bookingId)['status']);

        // 2. Nominal salah walau signature valid -> 422
        $wrongAmtPayload = json_encode([
            'gateway_event_id'  => 'evt_wrong_amt',
            'payment_reference' => $payment['payment_reference'],
            'amount'            => 1000,
            'status'            => 'Paid',
        ]);
        $wrongAmtRes = $paymentService->handleWebhook(
            (string) $wrongAmtPayload,
            $paymentService->computeSignature((string) $wrongAmtPayload)
        );
        $this->assertSame(422, $wrongAmtRes['http_code']);
        $this->assertSame('Pending', (new BookingModel())->find($bookingId)['status']);

        // 3. Callback valid Paid -> reserved_qty (2 -> 0), sold_qty (0 -> 2), status Paid
        $paidPayload = json_encode([
            'gateway_event_id'  => 'evt_valid_paid_001',
            'payment_reference' => $payment['payment_reference'],
            'amount'            => 305000,
            'status'            => 'Paid',
        ]);
        $validSig = $paymentService->computeSignature((string) $paidPayload);
        $paidRes  = $paymentService->handleWebhook((string) $paidPayload, $validSig);
        $this->assertSame(200, $paidRes['http_code']);
        $this->assertSame('paid', $paidRes['status']);

        $afterTicket = $ticketModel->find((int) $earlyBird['id']);
        $this->assertSame(0, (int) $afterTicket['reserved_qty']);
        $this->assertSame(2, (int) $afterTicket['sold_qty']);
        $this->assertSame('Paid', (new BookingModel())->find($bookingId)['status']);
        $this->assertSame('Paid', (new PaymentModel())->find((int) $payment['id'])['payment_status']);

        // 4. Replay callback yang sama persis -> idempoten (200 already_processed, sold_qty tetap 2!)
        $replayRes = $paymentService->handleWebhook((string) $paidPayload, $validSig);
        $this->assertSame(200, $replayRes['http_code']);
        $this->assertSame('already_processed', $replayRes['status']);
        $this->assertSame(2, (int) $ticketModel->find((int) $earlyBird['id'])['sold_qty']);
    }
}
