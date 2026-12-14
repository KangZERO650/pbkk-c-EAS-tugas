<?php

namespace App\Services;

use App\Models\ActivityLogModel;
use App\Models\BookingItemModel;
use App\Models\BookingModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DateTimeImmutable;
use DateTimeInterface;
use RuntimeException;

class BookingService
{
    private BaseConnection $db;
    private TicketService $ticketService;

    public function __construct(?BaseConnection $db = null, ?TicketService $ticketService = null)
    {
        $this->db            = $db ?? Database::connect();
        $this->ticketService = $ticketService ?? new TicketService();
    }

    /**
     * Menghitung harga transaksi sesuai PRD 11.1:
     * Total = (Harga x Quantity) + Admin Fee - Discount
     *
     * @param list<array{unit_price: float|int, quantity: int}> $lineItems
     *
     * @return array{subtotal: float, admin_fee: float, discount: float, total_amount: float}
     */
    public function calculatePricing(array $lineItems, float $adminFee = 5000.0, float $discount = 0.0): array
    {
        $subtotal = 0.0;
        foreach ($lineItems as $item) {
            $subtotal += ((float) $item['unit_price']) * ((int) $item['quantity']);
        }

        $safeAdminFee = max(0.0, $adminFee);
        $safeDiscount = max(0.0, $discount);
        $total        = max(0.0, $subtotal + $safeAdminFee - $safeDiscount);

        return [
            'subtotal'     => round($subtotal, 2),
            'admin_fee'    => round($safeAdminFee, 2),
            'discount'     => round($safeDiscount, 2),
            'total_amount' => round($total, 2),
        ];
    }

    /**
     * Menghasilkan kode booking unik: BKG-YYYYMMDD-XXXXXX.
     */
    public function generateBookingCode(?DateTimeInterface $now = null): string
    {
        $date   = ($now ?? new DateTimeImmutable('now'))->format('Ymd');
        $suffix = strtoupper(bin2hex(random_bytes(3)));

        return "BKG-{$date}-{$suffix}";
    }

    /**
     * Membuat booking secara atomik dengan pessimistic row locking (SELECT ... FOR UPDATE)
     * pada ticket_categories untuk mencegah overselling (PRD 8.4).
     *
     * @param list<array{ticket_category_id: int, quantity: int}> $requestedItems
     * @param array{name: string, email: string}                  $attendeeInfo
     *
     * @return array{booking: array<string, mixed>, items: list<array<string, mixed>>}
     */
    public function createBooking(
        int $userId,
        int $eventId,
        array $requestedItems,
        array $attendeeInfo,
        ?float $adminFee = null,
        float $discount = 0.0,
        ?int $expiryMinutes = null
    ): array {
        // Gabungkan item yang memilih ticket_category_id sama lalu urutkan ASC agar bebas deadlock
        $grouped = [];
        foreach ($requestedItems as $row) {
            $tcId = (int) ($row['ticket_category_id'] ?? 0);
            $qty  = (int) ($row['quantity'] ?? 0);
            if ($tcId > 0 && $qty > 0) {
                $grouped[$tcId] = ($grouped[$tcId] ?? 0) + $qty;
            }
        }

        if ($grouped === []) {
            throw new RuntimeException('Pilih minimal 1 kategori tiket dengan jumlah minimal 1.');
        }
        ksort($grouped);

        $now        = new DateTimeImmutable('now');
        $nowStr     = $now->format('Y-m-d H:i:s');
        $ttlMinutes = $expiryMinutes ?? max(1, (int) env('BOOKING_EXPIRY_MINUTES', 15));
        $expiredStr = $now->modify("+{$ttlMinutes} minutes")->format('Y-m-d H:i:s');
        $fee        = $adminFee ?? (float) env('BOOKING_ADMIN_FEE', 5000);

        $this->db->transBegin();

        try {
            $event = $this->db->table('events')
                ->where('id', $eventId)
                ->where('deleted_at', null)
                ->where('status', 'published')
                ->get()
                ->getRowArray();

            if ($event === null) {
                throw new RuntimeException('Acara tidak ditemukan atau belum dipublikasikan.');
            }

            $preparedItems = [];
            foreach ($grouped as $tcId => $qty) {
                // Pessimistic row lock (kompatibel native PostgreSQL & MySQL/InnoDB)
                $tc = $this->db->query(
                    'SELECT * FROM ticket_categories WHERE id = ? AND event_id = ? AND deleted_at IS NULL FOR UPDATE',
                    [$tcId, $eventId]
                )->getRowArray();

                if ($tc === null) {
                    throw new RuntimeException('Kategori tiket tidak valid untuk acara ini.');
                }

                $check = $this->ticketService->validatePurchaseQuantity($tc, $qty, $now);
                if (! $check['valid']) {
                    throw new RuntimeException((string) $check['error']);
                }

                // Reservasi stok secara atomik
                $this->db->query(
                    'UPDATE ticket_categories SET reserved_qty = reserved_qty + ?, updated_at = ? WHERE id = ?',
                    [$qty, $nowStr, $tcId]
                );

                $unitPrice       = (float) $tc['price'];
                $preparedItems[] = [
                    'ticket_category_id' => $tcId,
                    'ticket_name'        => (string) $tc['ticket_name'],
                    'quantity'           => $qty,
                    'unit_price'         => $unitPrice,
                    'subtotal'           => round($unitPrice * $qty, 2),
                ];
            }

            $pricing     = $this->calculatePricing($preparedItems, $fee, $discount);
            $bookingCode = $this->generateUniqueBookingCode($now);

            $this->db->table('bookings')->insert([
                'booking_code' => $bookingCode,
                'user_id'      => $userId,
                'event_id'     => $eventId,
                'booking_date' => $nowStr,
                'subtotal'     => $pricing['subtotal'],
                'admin_fee'    => $pricing['admin_fee'],
                'discount'     => $pricing['discount'],
                'total_amount' => $pricing['total_amount'],
                'status'       => 'Pending',
                'expired_at'   => $expiredStr,
                'created_at'   => $nowStr,
                'updated_at'   => $nowStr,
            ]);
            $bookingId = (int) $this->db->insertID();

            $savedItems = [];
            foreach ($preparedItems as $item) {
                $rowData = [
                    'booking_id'         => $bookingId,
                    'ticket_category_id' => $item['ticket_category_id'],
                    'quantity'           => $item['quantity'],
                    'unit_price'         => $item['unit_price'],
                    'subtotal'           => $item['subtotal'],
                    'attendee_name'      => trim($attendeeInfo['name']),
                    'attendee_email'     => strtolower(trim($attendeeInfo['email'])),
                    'created_at'         => $nowStr,
                    'updated_at'         => $nowStr,
                ];
                $this->db->table('booking_items')->insert($rowData);
                $rowData['id']          = (int) $this->db->insertID();
                $rowData['ticket_name'] = $item['ticket_name'];
                $savedItems[]           = $rowData;
            }

            $this->db->table('activity_logs')->insert([
                'user_id'     => $userId,
                'activity'    => 'booking.created',
                'description' => "Booking {$bookingCode} dibuat untuk event #{$eventId} (total Rp" . number_format($pricing['total_amount'], 0, ',', '.') . ').',
                'ip_address'  => '127.0.0.1',
                'created_at'  => $nowStr,
            ]);

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Transaksi database gagal saat membuat booking.');
            }

            $this->db->transCommit();

            $booking = $this->db->table('bookings')->where('id', $bookingId)->get()->getRowArray();

            return [
                'booking' => $booking,
                'items'   => $savedItems,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Membatalkan booking Pending yang melewati expired_at dan melepas reserved_qty secara atomik.
     */
    public function releaseExpiredBookings(?int $bookingId = null, ?string $nowStr = null): int
    {
        $cutoff = $nowStr ?? date('Y-m-d H:i:s');
        $count  = 0;

        $this->db->transBegin();

        try {
            if ($bookingId !== null) {
                $expiredBookings = $this->db->query(
                    'SELECT * FROM bookings WHERE id = ? AND status = ? AND expired_at <= ? FOR UPDATE',
                    [$bookingId, 'Pending', $cutoff]
                )->getResultArray();
            } else {
                $expiredBookings = $this->db->query(
                    'SELECT * FROM bookings WHERE status = ? AND expired_at <= ? FOR UPDATE',
                    ['Pending', $cutoff]
                )->getResultArray();
            }

            foreach ($expiredBookings as $booking) {
                $this->releaseReservedStockForBooking((int) $booking['id'], $cutoff);

                $this->db->table('bookings')->where('id', $booking['id'])->update([
                    'status'     => 'Expired',
                    'updated_at' => $cutoff,
                ]);

                $this->db->table('payments')
                    ->where('booking_id', $booking['id'])
                    ->where('payment_status', 'Pending')
                    ->update([
                        'payment_status' => 'Expired',
                        'updated_at'     => $cutoff,
                    ]);

                $count++;
            }

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Gagal melepas stok booking kedaluwarsa.');
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        return $count;
    }

    /**
     * Membatalkan booking berstatus Pending secara manual oleh pemilik atau Admin/Organizer.
     */
    public function cancelBooking(int $bookingId, int $actorUserId, bool $bypassOwnerCheck = false): array
    {
        $nowStr = date('Y-m-d H:i:s');
        $this->db->transBegin();

        try {
            $booking = $this->db->query(
                'SELECT * FROM bookings WHERE id = ? FOR UPDATE',
                [$bookingId]
            )->getRowArray();

            if ($booking === null) {
                throw new RuntimeException('Data booking tidak ditemukan.');
            }

            if (! $bypassOwnerCheck && (int) $booking['user_id'] !== $actorUserId) {
                throw new RuntimeException('Anda tidak berwenang membatalkan booking ini.');
            }

            if ($booking['status'] !== 'Pending') {
                throw new RuntimeException('Hanya booking berstatus Pending yang dapat dibatalkan.');
            }

            $this->releaseReservedStockForBooking($bookingId, $nowStr);

            $this->db->table('bookings')->where('id', $bookingId)->update([
                'status'     => 'Cancelled',
                'updated_at' => $nowStr,
            ]);

            $this->db->table('payments')
                ->where('booking_id', $bookingId)
                ->where('payment_status', 'Pending')
                ->update([
                    'payment_status' => 'Failed',
                    'updated_at'     => $nowStr,
                ]);

            (new ActivityLogModel($this->db))->record(
                $actorUserId,
                'booking.cancelled',
                "Booking {$booking['booking_code']} dibatalkan dan stok dilepas."
            );

            $this->db->transCommit();

            return $this->db->table('bookings')->where('id', $bookingId)->get()->getRowArray();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function releaseReservedStockForBooking(int $bookingId, string $nowStr): void
    {
        $items = $this->db->table('booking_items')
            ->where('booking_id', $bookingId)
            ->orderBy('ticket_category_id', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($items as $item) {
            $tcId = (int) $item['ticket_category_id'];
            $qty  = (int) $item['quantity'];

            // Lock baris kategori tiket lalu kurangi reserved_qty secara aman (ANSI SQL portabel)
            $this->db->query('SELECT id FROM ticket_categories WHERE id = ? FOR UPDATE', [$tcId]);
            $this->db->query(
                'UPDATE ticket_categories SET reserved_qty = CASE WHEN reserved_qty >= ? THEN reserved_qty - ? ELSE 0 END, updated_at = ? WHERE id = ?',
                [$qty, $qty, $nowStr, $tcId]
            );
        }
    }

    private function generateUniqueBookingCode(DateTimeInterface $now): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $code   = $this->generateBookingCode($now);
            $exists = $this->db->table('bookings')->where('booking_code', $code)->get()->getRowArray();
            if ($exists === null) {
                return $code;
            }
        }

        throw new RuntimeException('Gagal menghasilkan kode booking unik.');
    }
}
