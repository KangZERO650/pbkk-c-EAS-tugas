<?php

namespace Tests\Database;

use App\Database\Seeds\DatabaseSeeder;
use App\Database\Seeds\DemoSeeder;
use App\Models\ActivityLogModel;
use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\CheckInModel;
use App\Models\ETicketModel;
use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\EventOfficerModel;
use App\Models\PaymentLogModel;
use App\Models\PaymentModel;
use App\Models\RoleModel;
use App\Models\TicketCategoryModel;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * Lapis 2: Integration Test penuh terhadap PostgreSQL (tiketin_test)
 * mencakup seluruh 13 tabel, 13 Model, idempotensi seeder, unique index, dan soft delete.
 */
final class ModelsIntegrationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    public function testDatabaseSeederIsIdempotentAndCreatesBaselineMasterData(): void
    {
        $roleModel = new RoleModel();
        $userModel = new UserModel();
        $catModel  = new EventCategoryModel();

        $this->assertSame(4, $roleModel->countAllResults());
        $this->assertSame(1, $userModel->countAllResults());
        $this->assertSame(5, $catModel->countAllResults());

        // Panggil ulang DatabaseSeeder untuk membuktikan tidak ada duplikasi
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(4, $roleModel->countAllResults());
        $this->assertSame(1, $userModel->countAllResults());
        $this->assertSame(5, $catModel->countAllResults());

        $admin = $userModel->findWithRoleByEmail('ADMIN@TIKETIN.LOCAL');
        $this->assertNotNull($admin);
        $this->assertSame('Super Admin', $admin['role_name']);
        $this->assertTrue(password_verify('Admin123!', $admin['password']));
    }

    public function testDemoSeederIsIdempotentAndPopulatesDemoRolesEventsAndOfficers(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $userModel    = new UserModel();
        $eventModel   = new EventModel();
        $ticketModel  = new TicketCategoryModel();
        $officerModel = new EventOfficerModel();

        $this->assertSame(4, $userModel->countAllResults()); // Admin + Organizer + Officer + Customer
        $this->assertSame(5, $eventModel->countAllResults());
        $this->assertGreaterThanOrEqual(10, $ticketModel->countAllResults());

        $officer = $userModel->findWithRoleByEmail('officer@tiketin.local');
        $this->assertNotNull($officer);
        $assignedIds = $officerModel->getAssignedEventIds((int) $officer['id']);
        $this->assertCount(3, $assignedIds);
    }

    public function testAllThirteenModelsCrudRelationsUniqueIndexesAndSoftDeletesOnPostgreSql(): void
    {
        $roleModel        = new RoleModel();
        $userModel        = new UserModel();
        $categoryModel    = new EventCategoryModel();
        $eventModel       = new EventModel();
        $ticketModel      = new TicketCategoryModel();
        $officerModel     = new EventOfficerModel();
        $bookingModel     = new BookingModel();
        $bookingItemModel = new BookingItemModel();
        $paymentModel     = new PaymentModel();
        $paymentLogModel  = new PaymentLogModel();
        $eTicketModel     = new ETicketModel();
        $checkInModel     = new CheckInModel();
        $activityLogModel = new ActivityLogModel();

        $organizerRole = $roleModel->findByName('Event Organizer');
        $officerRole   = $roleModel->findByName('Ticket Officer');
        $customerRole  = $roleModel->findByName('Customer');
        $this->assertNotNull($organizerRole);
        $this->assertNotNull($officerRole);
        $this->assertNotNull($customerRole);

        // 1. Users (Organizer, Officer, Customer)
        $organizerId = (int) $userModel->insert([
            'role_id'  => $organizerRole['id'],
            'name'     => 'Org Test',
            'email'    => 'org.test@tiketin.local',
            'password' => password_hash('Secret123!', PASSWORD_DEFAULT),
            'phone'    => '0811111111',
            'status'   => 'active',
        ], true);
        $officerId = (int) $userModel->insert([
            'role_id'  => $officerRole['id'],
            'name'     => 'Officer Test',
            'email'    => 'officer.test@tiketin.local',
            'password' => password_hash('Secret123!', PASSWORD_DEFAULT),
            'status'   => 'active',
        ], true);
        $customerId = (int) $userModel->insert([
            'role_id'  => $customerRole['id'],
            'name'     => 'Customer Test',
            'email'    => 'cust.test@tiketin.local',
            'password' => password_hash('Secret123!', PASSWORD_DEFAULT),
            'status'   => 'active',
        ], true);
        $this->assertGreaterThan(0, $organizerId);
        $this->assertSame('Event Organizer', $userModel->findWithRoleById($organizerId)['role_name']);

        // Verifikasi unique email ditolak
        $duplicateEmail = $userModel->insert([
            'role_id'  => $customerRole['id'],
            'name'     => 'Duplicate',
            'email'    => 'cust.test@tiketin.local',
            'password' => password_hash('Secret123!', PASSWORD_DEFAULT),
            'status'   => 'active',
        ]);
        $this->assertFalse($duplicateEmail);

        // 2. Event Category + Event + Ticket Category + Event Officer
        $category = $categoryModel->findBySlug('seminar-workshop');
        $this->assertNotNull($category);

        $eventId = (int) $eventModel->insert([
            'organizer_id' => $organizerId,
            'category_id'  => $category['id'],
            'event_name'   => 'PostgreSQL Conf 2026',
            'slug'         => 'postgresql-conf-2026',
            'description'  => 'Konferensi PostgreSQL & CI4',
            'event_date'   => '2026-12-28',
            'start_time'   => '09:00:00',
            'end_time'     => '17:00:00',
            'venue'        => 'Graha ITS',
            'address'      => 'Surabaya',
            'status'       => 'published',
        ], true);
        $this->assertNotNull($eventModel->findPublishedBySlug('postgresql-conf-2026'));

        $ticketCatId = (int) $ticketModel->insert([
            'event_id'      => $eventId,
            'ticket_name'   => 'VIP',
            'price'         => 250000,
            'quota'         => 50,
            'reserved_qty'  => 2,
            'sold_qty'      => 0,
            'max_per_order' => 4,
            'sale_start'    => '2026-12-01 00:00:00',
            'sale_end'      => '2026-12-28 08:00:00',
            'status'        => 'active',
        ], true);
        $this->assertCount(1, $ticketModel->findByEvent($eventId, true));

        $officerAssignId = $officerModel->insert([
            'event_id'    => $eventId,
            'officer_id'  => $officerId,
            'assigned_at' => date('Y-m-d H:i:s'),
        ], true);
        $this->assertGreaterThan(0, $officerAssignId);
        $this->assertTrue($officerModel->isOfficerAssigned($eventId, $officerId));
        $this->assertFalse($officerModel->isOfficerAssigned($eventId, $customerId));

        // 3. Booking + Booking Item (snapshot unit_price)
        $bookingId = (int) $bookingModel->insert([
            'booking_code' => 'BKG-20261214-ABC123',
            'user_id'      => $customerId,
            'event_id'     => $eventId,
            'booking_date' => '2026-12-14 10:00:00',
            'subtotal'     => 500000,
            'admin_fee'    => 5000,
            'discount'     => 0,
            'total_amount' => 505000,
            'status'       => 'Pending',
            'expired_at'   => '2026-12-14 10:15:00',
        ], true);
        $this->assertNotNull($bookingModel->findByCode('BKG-20261214-ABC123'));

        $bookingItemId = (int) $bookingItemModel->insert([
            'booking_id'         => $bookingId,
            'ticket_category_id' => $ticketCatId,
            'quantity'           => 2,
            'unit_price'         => 250000,
            'subtotal'           => 500000,
            'attendee_name'      => 'Customer Test',
            'attendee_email'     => 'cust.test@tiketin.local',
        ], true);
        $items = $bookingItemModel->findByBooking($bookingId);
        $this->assertCount(1, $items);
        $this->assertSame('VIP', $items[0]['ticket_name']);

        // 4. Payment + Payment Log (termasuk nullable payment_id untuk invalid signature)
        $paymentId = (int) $paymentModel->insert([
            'booking_id'        => $bookingId,
            'payment_reference' => 'PAY-20261214-XYZ999',
            'payment_method'    => 'qris',
            'amount'            => 505000,
            'payment_status'    => 'Paid',
            'paid_at'           => '2026-12-14 10:05:00',
        ], true);
        $this->assertNotNull($paymentModel->findByReference('PAY-20261214-XYZ999'));
        $this->assertSame($paymentId, (int) $paymentModel->findLatestByBooking($bookingId)['id']);

        $validLogId = $paymentLogModel->insert([
            'payment_id'       => $paymentId,
            'gateway_event_id' => 'evt_pg_0001',
            'payload'          => '{"status":"paid"}',
            'signature_valid'  => true,
            'processed_at'     => '2026-12-14 10:05:01',
        ], true);
        $this->assertGreaterThan(0, $validLogId);
        $this->assertTrue($paymentLogModel->hasProcessedValidEvent('evt_pg_0001'));

        // Log callback tak bertanda tangan tanpa payment_id & tanpa gateway_event_id harus tetap bisa disimpan
        $invalidLogId = $paymentLogModel->insert([
            'payment_id'       => null,
            'gateway_event_id' => null,
            'payload'          => '{"tampered":true}',
            'signature_valid'  => false,
            'processed_at'     => '2026-12-14 10:06:00',
        ], true);
        $this->assertGreaterThan(0, $invalidLogId);

        // 5. E-Ticket + Check-In + Activity Log
        $eTicketId = (int) $eTicketModel->insert([
            'booking_item_id' => $bookingItemId,
            'ticket_code'     => 'TKT-20261214-0001',
            'attendee_name'   => 'Customer Test',
            'attendee_email'  => 'cust.test@tiketin.local',
            'qr_token'        => bin2hex(random_bytes(24)),
            'status'          => 'Valid',
            'issued_at'       => '2026-12-14 10:05:02',
        ], true);
        $savedTicket = $eTicketModel->findByCode('TKT-20261214-0001');
        $this->assertNotNull($savedTicket);
        $this->assertSame($eTicketId, (int) $eTicketModel->findByQrToken($savedTicket['qr_token'])['id']);

        $checkInId = $checkInModel->insert([
            'e_ticket_id'  => $eTicketId,
            'officer_id'   => $officerId,
            'checkin_time' => '2026-12-28 08:45:00',
            'status'       => 'success',
        ], true);
        $this->assertGreaterThan(0, $checkInId);

        $actId = $activityLogModel->record($customerId, 'booking.created', 'Membuat booking BKG-20261214-ABC123', '127.0.0.1');
        $this->assertGreaterThan(0, $actId);

        // 6. Soft Delete pada Data Master (tetap menjaga histori transaksi!)
        $ticketModel->delete($ticketCatId);
        $this->assertNull($ticketModel->find($ticketCatId));
        $softDeletedTicket = $ticketModel->withDeleted()->find($ticketCatId);
        $this->assertNotNull($softDeletedTicket);
        $this->assertNotNull($softDeletedTicket['deleted_at']);
    }
}
