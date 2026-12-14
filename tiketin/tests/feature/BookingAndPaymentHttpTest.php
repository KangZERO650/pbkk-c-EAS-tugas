<?php

namespace Tests\Feature;

use App\Database\Seeds\DemoSeeder;
use App\Models\BookingModel;
use App\Models\EventModel;
use App\Models\PaymentLogModel;
use App\Models\PaymentModel;
use App\Models\RoleModel;
use App\Models\TicketCategoryModel;
use App\Models\UserModel;
use App\Services\PaymentService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Lapis 3 (Ticket05): Feature / HTTP Integration Test untuk checkout,
 * kepemilikan booking customer, endpoint POST /webhooks/payment bebas CSRF + validasi HMAC,
 * replay idempotency, dan verifikasi manual Admin/Organizer.
 */
final class BookingAndPaymentHttpTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DemoSeeder::class;

    private function makeSession(array $user, string $slug): array
    {
        return [
            'isLoggedIn' => true,
            'user_id'    => (int) $user['id'],
            'user_name'  => $user['name'],
            'user_email' => $user['email'],
            'role_id'    => (int) $user['role_id'],
            'role_name'  => $user['role_name'],
            'role_slug'  => $slug,
        ];
    }

    private function postWithCsrf(string $path, array $params = [], array $session = []): \CodeIgniter\Test\TestResponse
    {
        $security = service('security');
        $params[$security->getTokenName()] = $security->getHash();

        return $this->withHeaders([
            $security->getHeaderName() => $security->getHash(),
        ])->withSession($session)->post($path, $params);
    }

    public function testCheckoutOwnershipAndSignedWebhookEndpointWithoutCsrf(): void
    {
        $userModel   = new UserModel();
        $roleModel   = new RoleModel();
        $eventModel  = new EventModel();
        $ticketModel = new TicketCategoryModel();

        $customer1   = $userModel->findWithRoleByEmail('customer@tiketin.local');
        $custRole    = $roleModel->findByName('Customer');
        $cust2Id     = (int) $userModel->insert([
            'role_id'  => $custRole['id'],
            'name'     => 'Customer Lain',
            'email'    => 'cust2@tiketin.local',
            'password' => password_hash('CustTwo123!', PASSWORD_DEFAULT),
            'status'   => 'active',
        ], true);
        $customer2 = $userModel->findWithRoleById($cust2Id);

        $cust1Session = $this->makeSession($customer1, 'customer');
        $cust2Session = $this->makeSession($customer2, 'customer');

        $event   = $eventModel->findPublishedBySlug('indonesia-tech-ai-summit-2026');
        $tickets = $ticketModel->findByEvent((int) $event['id'], true);
        $tier    = $tickets[0];

        // 1. Halaman checkout tampil (200)
        $this->withSession($cust1Session)->get('customer/bookings/checkout/' . $event['slug'])->assertStatus(200);

        // 2. Customer 1 membuat booking + payment awal
        $storeRes = $this->postWithCsrf('customer/bookings', [
            'event_id'           => $event['id'],
            'ticket_category_id' => $tier['id'],
            'quantity'           => 2,
            'attendee_name'      => 'Budi Santoso',
            'attendee_email'     => 'customer@tiketin.local',
            'payment_method'     => 'virtual_account',
        ], $cust1Session);
        $storeRes->assertRedirect();

        $booking = (new BookingModel())->where('user_id', $customer1['id'])->orderBy('id', 'DESC')->first();
        $this->assertNotNull($booking);
        $payment = (new PaymentModel())->findLatestByBooking((int) $booking['id']);
        $this->assertNotNull($payment);

        // 3. Customer 1 bisa melihat detail bookingnya; Customer 2 DITOLAK (403)
        $this->withSession($cust1Session)->get('customer/bookings/' . $booking['booking_code'])->assertStatus(200);
        $this->withSession($cust2Session)->get('customer/bookings/' . $booking['booking_code'])->assertStatus(403);

        // 4. POST /webhooks/payment tanpa CSRF + signature palsu -> 401 & dicatat di payment_logs
        $badPayload = json_encode([
            'gateway_event_id'  => 'http_evt_invalid',
            'payment_reference' => $payment['payment_reference'],
            'amount'            => (float) $booking['total_amount'],
            'status'            => 'Paid',
        ]);
        $badWebhook = $this->withBody((string) $badPayload)
            ->withHeaders([
                'Content-Type'        => 'application/json',
                'X-Tiketin-Signature' => 'bad-sig',
            ])
            ->withSession([])
            ->post('webhooks/payment');
        $badWebhook->assertStatus(401);
        $this->assertGreaterThanOrEqual(1, (new PaymentLogModel())->where('signature_valid', false)->countAllResults());

        // 5. POST /webhooks/payment tanpa CSRF + signature HMAC valid -> 200 Paid & stok berpindah
        $validPayload = json_encode([
            'gateway_event_id'  => 'http_evt_paid_001',
            'payment_reference' => $payment['payment_reference'],
            'amount'            => (float) $booking['total_amount'],
            'status'            => 'Paid',
        ]);
        $sig = (new PaymentService())->computeSignature((string) $validPayload);

        $okWebhook = $this->withBody((string) $validPayload)
            ->withHeaders([
                'Content-Type'        => 'application/json',
                'X-Tiketin-Signature' => $sig,
            ])
            ->withSession([])
            ->post('webhooks/payment');
        $okWebhook->assertStatus(200);
        $this->assertSame('Paid', (new BookingModel())->find((int) $booking['id'])['status']);
        $this->assertSame(2, (int) $ticketModel->find((int) $tier['id'])['sold_qty']);
        $this->assertSame(0, (int) $ticketModel->find((int) $tier['id'])['reserved_qty']);

        // 6. Replay HTTP webhook yang sama -> 200 already_processed, sold_qty tetap 2
        $replay = $this->withBody((string) $validPayload)
            ->withHeaders([
                'Content-Type'        => 'application/json',
                'X-Tiketin-Signature' => $sig,
            ])
            ->withSession([])
            ->post('webhooks/payment');
        $replay->assertStatus(200);
        $this->assertSame(2, (int) $ticketModel->find((int) $tier['id'])['sold_qty']);
    }

    public function testAdminManualVerificationMarksPaymentAndBookingPaid(): void
    {
        $userModel   = new UserModel();
        $eventModel  = new EventModel();
        $ticketModel = new TicketCategoryModel();

        $customer = $userModel->findWithRoleByEmail('customer@tiketin.local');
        $admin    = $userModel->findWithRoleByEmail('admin@tiketin.local');
        $event    = $eventModel->findPublishedBySlug('senja-nusantara-live-concert');
        $tier     = $ticketModel->findByEvent((int) $event['id'], true)[0];

        $custSession  = $this->makeSession($customer, 'customer');
        $adminSession = $this->makeSession($admin, 'admin');

        $this->postWithCsrf('customer/bookings', [
            'event_id'           => $event['id'],
            'ticket_category_id' => $tier['id'],
            'quantity'           => 1,
            'attendee_name'      => 'Budi Santoso',
            'attendee_email'     => 'customer@tiketin.local',
            'payment_method'     => 'manual',
        ], $custSession)->assertRedirect();

        $booking = (new BookingModel())->where('user_id', $customer['id'])->orderBy('id', 'DESC')->first();
        $payment = (new PaymentModel())->findLatestByBooking((int) $booking['id']);

        $this->withSession($adminSession)->get('admin/bookings')->assertStatus(200);
        $this->withSession($adminSession)->get('admin/payments')->assertStatus(200);

        $verify = $this->postWithCsrf('admin/payments/' . $payment['id'] . '/verify', [], $adminSession);
        $verify->assertRedirectTo(site_url('admin/payments'));

        $this->assertSame('Paid', (new BookingModel())->find((int) $booking['id'])['status']);
        $this->assertSame(1, (int) $ticketModel->find((int) $tier['id'])['sold_qty']);
    }
}
