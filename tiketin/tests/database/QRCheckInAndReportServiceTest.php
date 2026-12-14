<?php

namespace Tests\Database;

use App\Database\Seeds\DemoSeeder;
use App\Models\CheckInModel;
use App\Models\ETicketModel;
use App\Models\EventModel;
use App\Models\RoleModel;
use App\Models\TicketCategoryModel;
use App\Models\UserModel;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\QRCodeService;
use App\Services\ReportService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * Lapis 2 (Ticket06): Service & DB Integration Test pada PostgreSQL (tiketin_test)
 * untuk penerbitan e-ticket idempoten, validasi QR atomik anti-double check-in,
 * pembatasan event_officers, statistik dashboard, serta 7 laporan PRD + ekspor PDF/Excel.
 */
final class QRCheckInAndReportServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DemoSeeder::class;

    private function createPaidBooking(int $qty = 2): array
    {
        $customer       = (new UserModel())->findWithRoleByEmail('customer@tiketin.local');
        $event          = (new EventModel())->findPublishedBySlug('indonesia-tech-ai-summit-2026');
        $tier           = (new TicketCategoryModel())->findByEvent((int) $event['id'], true)[0];
        $bookingService = new BookingService($this->db);
        $paymentService = new PaymentService($this->db, $bookingService, 'test-t06-secret');

        $created   = $bookingService->createBooking(
            (int) $customer['id'],
            (int) $event['id'],
            [['ticket_category_id' => (int) $tier['id'], 'quantity' => $qty]],
            ['name' => 'Budi Santoso', 'email' => 'customer@tiketin.local']
        );
        $bookingId = (int) $created['booking']['id'];
        $payment   = $paymentService->createPayment($bookingId, 'qris', (int) $customer['id']);

        $payload = json_encode([
            'gateway_event_id'  => 'evt_t06_' . $bookingId,
            'payment_reference' => $payment['payment_reference'],
            'amount'            => (float) $created['booking']['total_amount'],
            'status'            => 'Paid',
        ]);
        $sig = $paymentService->computeSignature((string) $payload);
        $res = $paymentService->handleWebhook((string) $payload, $sig);
        $this->assertSame(200, $res['http_code']);

        return ['booking' => $created['booking'], 'event' => $event, 'customer' => $customer];
    }

    public function testETicketIdempotentIssuanceAtomicCheckInAndOfficerScoping(): void
    {
        $userModel    = new UserModel();
        $roleModel    = new RoleModel();
        $eTicketModel = new ETicketModel();
        $checkInModel = new CheckInModel();
        $qrService    = new QRCodeService($this->db);

        $ctx       = $this->createPaidBooking(2);
        $bookingId = (int) $ctx['booking']['id'];

        // 1. Webhook Paid otomatis menerbitkan 2 e-ticket unik
        $tickets = $eTicketModel->orderBy('id', 'ASC')->findAll();
        $this->assertCount(2, $tickets);
        $this->assertNotSame($tickets[0]['ticket_code'], $tickets[1]['ticket_code']);
        $this->assertNotSame($tickets[0]['qr_token'], $tickets[1]['qr_token']);
        $this->assertSame('Valid', $tickets[0]['status']);

        // 2. Panggil ulang issueTicketsForBooking -> harus idempoten (tetap 2 tiket)
        $reissued = $qrService->issueTicketsForBooking($bookingId);
        $this->assertCount(2, $reissued);
        $this->assertSame(2, $eTicketModel->countAllResults());

        // 3. Petugas yang ditugaskan (DemoSeeder menugaskan officer@tiketin.local ke acara ini) sukses check-in
        $assignedOfficer = $userModel->findWithRoleByEmail('officer@tiketin.local');
        $firstScan       = $qrService->validateAndCheckIn(
            (string) $tickets[0]['qr_token'],
            (int) $assignedOfficer['id'],
            (string) $assignedOfficer['role_name'],
            (int) $ctx['event']['id']
        );
        $this->assertTrue($firstScan['valid']);
        $this->assertSame('checked_in', $firstScan['code']);
        $this->assertSame('Used', $eTicketModel->find((int) $tickets[0]['id'])['status']);
        $this->assertSame(1, $checkInModel->where('e_ticket_id', $tickets[0]['id'])->where('status', 'success')->countAllResults());

        // 4. Scan kedua kalinya pada tiket yang sama -> ditolak (already_used) & dicatat rejected
        $secondScan = $qrService->validateAndCheckIn(
            (string) $tickets[0]['qr_token'],
            (int) $assignedOfficer['id'],
            (string) $assignedOfficer['role_name']
        );
        $this->assertFalse($secondScan['valid']);
        $this->assertSame('already_used', $secondScan['code']);
        $this->assertSame(1, $checkInModel->where('e_ticket_id', $tickets[0]['id'])->where('status', 'rejected')->countAllResults());

        // 5. Petugas yang TIDAK ditugaskan pada acara ini -> ditolak (unauthorized_event)
        $officerRole = $roleModel->findByName('Ticket Officer');
        $otherOffId  = (int) $userModel->insert([
            'role_id'  => $officerRole['id'],
            'name'     => 'Petugas Tidak Ditugaskan',
            'email'    => 'unassigned.officer@tiketin.local',
            'password' => password_hash('OfficerUn123!', PASSWORD_DEFAULT),
            'status'   => 'active',
        ], true);
        $unassignedScan = $qrService->validateAndCheckIn(
            (string) $tickets[1]['qr_token'],
            $otherOffId,
            'Ticket Officer'
        );
        $this->assertFalse($unassignedScan['valid']);
        $this->assertSame('unauthorized_event', $unassignedScan['code']);
        $this->assertSame('Valid', $eTicketModel->find((int) $tickets[1]['id'])['status']);

        // 6. Organizer lain yang bukan pemilik acara -> ditolak (unauthorized_event)
        $orgRole    = $roleModel->findByName('Event Organizer');
        $otherOrgId = (int) $userModel->insert([
            'role_id'  => $orgRole['id'],
            'name'     => 'Organizer Lain',
            'email'    => 'other.org@tiketin.local',
            'password' => password_hash('OtherOrg123!', PASSWORD_DEFAULT),
            'status'   => 'active',
        ], true);
        $wrongOrgScan = $qrService->validateAndCheckIn(
            (string) $tickets[1]['qr_token'],
            $otherOrgId,
            'Event Organizer'
        );
        $this->assertFalse($wrongOrgScan['valid']);
        $this->assertSame('unauthorized_event', $wrongOrgScan['code']);

        // 7. Token palsu -> ditolak (invalid_ticket)
        $fakeScan = $qrService->validateAndCheckIn('token-palsu-tidak-ada', (int) $assignedOfficer['id'], 'Ticket Officer');
        $this->assertFalse($fakeScan['valid']);
        $this->assertSame('invalid_ticket', $fakeScan['code']);
    }

    public function testDashboardStatsSevenPrdReportsOrganizerScopingAndBinaryExports(): void
    {
        $userModel     = new UserModel();
        $roleModel     = new RoleModel();
        $eTicketModel  = new ETicketModel();
        $qrService     = new QRCodeService($this->db);
        $reportService = new ReportService($this->db);

        $this->createPaidBooking(2);
        $ticket  = $eTicketModel->orderBy('id', 'ASC')->first();
        $officer = $userModel->findWithRoleByEmail('officer@tiketin.local');
        $qrService->validateAndCheckIn((string) $ticket['qr_token'], (int) $officer['id'], 'Ticket Officer');

        $admin   = $userModel->findWithRoleByEmail('admin@tiketin.local');
        $orgRole = $roleModel->findByName('Event Organizer');
        $org2Id  = (int) $userModel->insert([
            'role_id'  => $orgRole['id'],
            'name'     => 'Organizer Kosong',
            'email'    => 'empty.org@tiketin.local',
            'password' => password_hash('EmptyOrg123!', PASSWORD_DEFAULT),
            'status'   => 'active',
        ], true);

        // 1. Dashboard Admin menampilkan metrik penuh termasuk total_etickets & checkin_rate
        $adminStats = $reportService->getDashboardStats('admin', (int) $admin['id']);
        $this->assertGreaterThanOrEqual(5, $adminStats['total_events']);
        $this->assertSame(2, $adminStats['total_etickets']);
        $this->assertSame(1, $adminStats['total_checkins']);
        $this->assertSame(50.0, $adminStats['checkin_rate']);
        $this->assertGreaterThan(0.0, $adminStats['total_revenue']);
        $this->assertCount(7, $adminStats['trend']['labels']);

        // 2. Organizer tanpa acara hanya melihat metrik 0 (isolasi ketat)
        $org2Stats = $reportService->getDashboardStats('organizer', $org2Id);
        $this->assertSame(0, $org2Stats['total_events']);
        $this->assertSame(0, $org2Stats['total_etickets']);
        $this->assertSame(0.0, $org2Stats['checkin_rate']);
        $this->assertSame(0.0, $org2Stats['total_revenue']);

        // 3. Semua 7 jenis laporan PRD (FR-061 s.d. FR-067) mengembalikan struktur valid & terisolasi per role
        foreach (array_keys(ReportService::REPORT_LABELS) as $type) {
            $adminReport = $reportService->getReportData($type, [], 'admin', (int) $admin['id']);
            $this->assertSame($type, $adminReport['type']);
            $this->assertNotEmpty($adminReport['columns']);
            $this->assertNotEmpty($adminReport['rows'], "Laporan {$type} untuk Admin seharusnya memiliki baris data.");

            $org2Report = $reportService->getReportData($type, [], 'organizer', $org2Id);
            $this->assertSame([], $org2Report['rows'], "Laporan {$type} untuk Organizer kosong harus 0 baris.");
        }

        // 4. Ekspor PDF & Excel menghasilkan biner valid (%PDF- dan PK ZIP/XLSX)
        $pdfBinary = $reportService->exportPdfBinary('ticket_sales', [], 'admin', (int) $admin['id']);
        $this->assertStringStartsWith('%PDF-', $pdfBinary);

        $xlsxBinary = $reportService->exportExcelBinary('ticket_sales', [], 'admin', (int) $admin['id']);
        $this->assertStringStartsWith('PK', $xlsxBinary);
    }
}
