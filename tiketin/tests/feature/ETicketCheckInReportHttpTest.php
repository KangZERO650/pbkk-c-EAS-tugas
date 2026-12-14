<?php

namespace Tests\Feature;

use App\Database\Seeds\DemoSeeder;
use App\Models\BookingModel;
use App\Models\ETicketModel;
use App\Models\EventModel;
use App\Models\PaymentModel;
use App\Models\RoleModel;
use App\Models\TicketCategoryModel;
use App\Models\UserModel;
use App\Services\PaymentService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Lapis 3 (Ticket06): Feature / HTTP Integration Test end-to-end:
 * Webhook Paid -> auto-issue E-Ticket -> unduh PDF (dengan proteksi 403 customer lain)
 * -> validasi QR Officer (sukses + tolak double scan) -> Dashboard & Export PDF/Excel Admin/Organizer.
 */
final class ETicketCheckInReportHttpTest extends CIUnitTestCase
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

    public function testEndToEndETicketPdfOwnershipAndOfficerQrValidation(): void
    {
        $userModel   = new UserModel();
        $roleModel   = new RoleModel();
        $eventModel  = new EventModel();
        $ticketModel = new TicketCategoryModel();

        $customer1 = $userModel->findWithRoleByEmail('customer@tiketin.local');
        $officer   = $userModel->findWithRoleByEmail('officer@tiketin.local');

        $custRole  = $roleModel->findByName('Customer');
        $cust2Id   = (int) $userModel->insert([
            'role_id'  => $custRole['id'],
            'name'     => 'Customer Lain T06',
            'email'    => 'cust2.t06@tiketin.local',
            'password' => password_hash('CustTwo123!', PASSWORD_DEFAULT),
            'status'   => 'active',
        ], true);
        $customer2 = $userModel->findWithRoleById($cust2Id);

        $cust1Session   = $this->makeSession($customer1, 'customer');
        $cust2Session   = $this->makeSession($customer2, 'customer');
        $officerSession = $this->makeSession($officer, 'officer');

        $event = $eventModel->findPublishedBySlug('indonesia-tech-ai-summit-2026');
        $tier  = $ticketModel->findByEvent((int) $event['id'], true)[0];

        // 1. Customer 1 checkout 1 tiket & bayar melalui signed webhook
        $this->postWithCsrf('customer/bookings', [
            'event_id'           => $event['id'],
            'ticket_category_id' => $tier['id'],
            'quantity'           => 1,
            'attendee_name'      => 'Budi Santoso',
            'attendee_email'     => 'customer@tiketin.local',
            'payment_method'     => 'qris',
        ], $cust1Session)->assertRedirect();

        $booking = (new BookingModel())->where('user_id', $customer1['id'])->orderBy('id', 'DESC')->first();
        $payment = (new PaymentModel())->findLatestByBooking((int) $booking['id']);

        $payload = json_encode([
            'gateway_event_id'  => 'http_t06_paid_001',
            'payment_reference' => $payment['payment_reference'],
            'amount'            => (float) $booking['total_amount'],
            'status'            => 'Paid',
        ]);
        $sig = (new PaymentService())->computeSignature((string) $payload);

        $this->withBody((string) $payload)
            ->withHeaders([
                'Content-Type'        => 'application/json',
                'X-Tiketin-Signature' => $sig,
            ])
            ->withSession([])
            ->post('webhooks/payment')
            ->assertStatus(200);

        // 2. E-Ticket otomatis terbit dan dapat dilihat serta diunduh PDF oleh pemiliknya
        $ticket = (new ETicketModel())->orderBy('id', 'DESC')->first();
        $this->assertNotNull($ticket);

        $listRes = $this->withSession($cust1Session)->get('customer/tickets');
        $listRes->assertStatus(200);
        $listRes->assertSee($ticket['ticket_code']);

        $pdfRes = $this->withSession($cust1Session)->get('customer/tickets/' . $ticket['ticket_code'] . '/pdf');
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $pdfRes->response()->getHeaderLine('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->response()->getBody());

        // 3. Customer lain DITOLAK (403) mengunduh PDF e-ticket milik Customer 1
        $this->withSession($cust2Session)
            ->get('customer/tickets/' . $ticket['ticket_code'] . '/pdf')
            ->assertStatus(403);

        // 4. Customer DITOLAK (403) membuka scanner petugas
        $this->withSession($cust1Session)->get('officer/scanner')->assertStatus(403);

        // 5. Officer yang ditugaskan membuka scanner (200) & memvalidasi QR (valid -> Used)
        $this->withSession($officerSession)->get('officer/scanner')->assertStatus(200);

        $scan1 = $this->postWithCsrf('officer/validate', [
            'qr_code'  => $ticket['qr_token'],
            'event_id' => $event['id'],
        ], $officerSession);
        $scan1->assertStatus(200);
        $json1 = json_decode((string) $scan1->response()->getBody(), true);
        $this->assertTrue($json1['valid']);
        $this->assertSame('checked_in', $json1['code']);
        $this->assertNotEmpty($json1['csrf_hash']);

        // 6. Scan kedua kali pada QR yang sama -> ditolak (already_used)
        $scan2 = $this->postWithCsrf('officer/validate', [
            'qr_code'  => $ticket['qr_token'],
            'event_id' => $event['id'],
        ], $officerSession);
        $scan2->assertStatus(200);
        $json2 = json_decode((string) $scan2->response()->getBody(), true);
        $this->assertFalse($json2['valid']);
        $this->assertSame('already_used', $json2['code']);
    }

    public function testAdminOrganizerDashboardETicketsReportsAndExports(): void
    {
        $userModel = new UserModel();
        $admin     = $userModel->findWithRoleByEmail('admin@tiketin.local');
        $organizer = $userModel->findWithRoleByEmail('organizer@tiketin.local');
        $officer   = $userModel->findWithRoleByEmail('officer@tiketin.local');

        $adminSession     = $this->makeSession($admin, 'admin');
        $organizerSession = $this->makeSession($organizer, 'organizer');
        $officerSession   = $this->makeSession($officer, 'officer');

        // Admin akses Dashboard, E-Tickets, Laporan, dan Ekspor PDF/Excel
        $this->withSession($adminSession)->get('admin/dashboard')->assertStatus(200);
        $this->withSession($adminSession)->get('admin/etickets')->assertStatus(200);
        $this->withSession($adminSession)->get('admin/reports?type=revenue_per_event')->assertStatus(200);

        $pdfRes = $this->withSession($adminSession)->get('admin/reports/export/pdf?type=ticket_sales');
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $pdfRes->response()->getHeaderLine('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->response()->getBody());

        $xlsxRes = $this->withSession($adminSession)->get('admin/reports/export/excel?type=ticket_sales');
        $xlsxRes->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml.sheet', $xlsxRes->response()->getHeaderLine('Content-Type'));
        $this->assertStringStartsWith('PK', (string) $xlsxRes->response()->getBody());

        // Event Organizer akses Dashboard & Laporan
        $this->withSession($organizerSession)->get('admin/dashboard')->assertStatus(200);
        $this->withSession($organizerSession)->get('admin/reports?type=attendance')->assertStatus(200);

        // Ticket Officer DITOLAK (403) mengakses Dashboard & Reports
        $this->withSession($officerSession)->get('admin/dashboard')->assertStatus(403);
        $this->withSession($officerSession)->get('admin/reports')->assertStatus(403);
    }
}
