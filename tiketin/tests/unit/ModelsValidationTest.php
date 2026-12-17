<?php

namespace Tests\Unit;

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
 * Lapis 1: Unit Test konfigurasi dan aturan validasi pada seluruh 13 Model.
 */
final class ModelsValidationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $refresh     = false;
    protected $namespace   = 'App';
    public function testAllThirteenModelsHaveExpectedTablesAndSoftDeletePolicies(): void
    {
        $expected = [
            RoleModel::class           => ['table' => 'roles', 'softDeletes' => false],
            UserModel::class           => ['table' => 'users', 'softDeletes' => true],
            EventCategoryModel::class  => ['table' => 'event_categories', 'softDeletes' => true],
            EventModel::class          => ['table' => 'events', 'softDeletes' => true],
            TicketCategoryModel::class => ['table' => 'ticket_categories', 'softDeletes' => true],
            BookingModel::class        => ['table' => 'bookings', 'softDeletes' => false],
            BookingItemModel::class    => ['table' => 'booking_items', 'softDeletes' => false],
            PaymentModel::class        => ['table' => 'payments', 'softDeletes' => false],
            ETicketModel::class        => ['table' => 'e_tickets', 'softDeletes' => false],
            CheckInModel::class        => ['table' => 'check_ins', 'softDeletes' => false],
            PaymentLogModel::class     => ['table' => 'payment_logs', 'softDeletes' => false],
            ActivityLogModel::class    => ['table' => 'activity_logs', 'softDeletes' => false],
            EventOfficerModel::class   => ['table' => 'event_officers', 'softDeletes' => false],
        ];

        $this->assertCount(13, $expected);

        foreach ($expected as $class => $config) {
            $model = new $class();
            $this->assertSame($config['table'], $this->getPrivateProperty($model, 'table'), "Table mismatch for {$class}");
            $this->assertSame('id', $this->getPrivateProperty($model, 'primaryKey'), "PK mismatch for {$class}");
            $this->assertSame($config['softDeletes'], $this->getPrivateProperty($model, 'useSoftDeletes'), "SoftDeletes mismatch for {$class}");
        }
    }

    public function testUserModelRejectsInvalidEmailAndInvalidStatus(): void
    {
        $model = new UserModel();
        $valid = $model->validate([
            'role_id'  => 1,
            'name'     => 'Tester',
            'email'    => 'bukan-email',
            'password' => 'short',
            'status'   => 'banned',
        ]);

        $this->assertFalse($valid);
        $errors = $model->errors();
        $this->assertArrayHasKey('email', $errors);
        $this->assertArrayHasKey('password', $errors);
        $this->assertArrayHasKey('status', $errors);
    }

    public function testEventAndTicketModelsRejectInvalidStatusAndNegativeValues(): void
    {
        $eventModel = new EventModel();
        $this->assertFalse($eventModel->validate([
            'organizer_id' => 1,
            'category_id'  => 1,
            'event_name'   => 'Event Uji',
            'slug'         => 'event uji spasi',
            'event_date'   => '31-12-2026',
            'start_time'   => '09:00:00',
            'end_time'     => '12:00:00',
            'venue'        => 'Gedung A',
            'status'       => 'unknown_status',
        ]));
        $this->assertArrayHasKey('slug', $eventModel->errors());
        $this->assertArrayHasKey('event_date', $eventModel->errors());
        $this->assertArrayHasKey('status', $eventModel->errors());

        $ticketModel = new TicketCategoryModel();
        $this->assertFalse($ticketModel->validate([
            'event_id'      => 1,
            'ticket_name'   => 'VIP',
            'price'         => -5000,
            'quota'         => -10,
            'max_per_order' => 0,
            'status'        => 'deleted',
        ]));
        $this->assertArrayHasKey('price', $ticketModel->errors());
        $this->assertArrayHasKey('quota', $ticketModel->errors());
        $this->assertArrayHasKey('max_per_order', $ticketModel->errors());
        $this->assertArrayHasKey('status', $ticketModel->errors());
    }

    public function testBookingPaymentAndETicketModelsRejectInvalidStatuses(): void
    {
        $bookingModel = new BookingModel();
        $this->assertFalse($bookingModel->validate([
            'booking_code' => 'BKG-TEST-001',
            'user_id'      => 1,
            'event_id'     => 1,
            'booking_date' => '2026-12-14 10:00:00',
            'subtotal'     => 100000,
            'admin_fee'    => 5000,
            'total_amount' => 105000,
            'status'       => 'UnknownState',
            'expired_at'   => '2026-12-14 10:15:00',
        ]));
        $this->assertArrayHasKey('status', $bookingModel->errors());

        $paymentModel = new PaymentModel();
        $this->assertFalse($paymentModel->validate([
            'booking_id'        => 1,
            'payment_reference' => 'PAY-TEST-001',
            'payment_method'    => 'crypto_coin',
            'amount'            => 105000,
            'payment_status'    => 'Settled',
        ]));
        $this->assertArrayHasKey('payment_method', $paymentModel->errors());
        $this->assertArrayHasKey('payment_status', $paymentModel->errors());

        $eTicketModel = new ETicketModel();
        $this->assertFalse($eTicketModel->validate([
            'booking_item_id' => 1,
            'ticket_code'     => 'TKT-TEST-001',
            'attendee_name'   => 'A',
            'attendee_email'  => 'invalid',
            'qr_token'        => 'token-123',
            'status'          => 'Expired',
        ]));
        $this->assertArrayHasKey('attendee_name', $eTicketModel->errors());
        $this->assertArrayHasKey('attendee_email', $eTicketModel->errors());
        $this->assertArrayHasKey('status', $eTicketModel->errors());

        $checkInModel = new CheckInModel();
        $this->assertFalse($checkInModel->validate([
            'e_ticket_id'  => 1,
            'officer_id'   => 1,
            'checkin_time' => '2026-12-14 10:00:00',
            'status'       => 'pending',
        ]));
        $this->assertArrayHasKey('status', $checkInModel->errors());
    }

    public function testUserModelValidatesPhoneFormat(): void
    {
        $base = [
            'role_id'  => 1,
            'name'     => 'Tester Telepon',
            'email'    => 'phone.tester@tiketin.local',
            'password' => 'Password123!',
            'status'   => 'active',
        ];

        foreach (['0215551234', '628123456789', 'abc12345'] as $invalidPhone) {
            $model = new UserModel();
            $this->assertFalse(
                $model->validate(array_merge($base, ['phone' => $invalidPhone])),
                "UserModel harus menolak phone invalid: {$invalidPhone}"
            );
            $this->assertArrayHasKey('phone', $model->errors());
        }

        foreach (['081234567890', '+62 81234567890', null, ''] as $validPhone) {
            $model = new UserModel();
            $this->assertTrue(
                $model->validate(array_merge($base, ['phone' => $validPhone])),
                'UserModel harus menerima phone valid/kosong: ' . var_export($validPhone, true)
            );
        }
    }
}
