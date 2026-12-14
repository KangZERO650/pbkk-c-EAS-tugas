<?php

namespace App\Services;

use App\Models\PaymentModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DateTimeImmutable;
use DateTimeInterface;
use RuntimeException;

class PaymentService
{
    private BaseConnection $db;
    private BookingService $bookingService;
    private string $webhookSecret;

    public function __construct(
        ?BaseConnection $db = null,
        ?BookingService $bookingService = null,
        ?string $webhookSecret = null
    ) {
        $this->db             = $db ?? Database::connect();
        $this->bookingService = $bookingService ?? new BookingService($this->db);
        $this->webhookSecret  = $webhookSecret ?? (string) env('PAYMENT_WEBHOOK_SECRET', 'tiketin-dev-webhook-secret-2026');
    }

    /**
     * Menghasilkan signature HMAC-SHA256 atas raw payload webhook.
     */
    public function computeSignature(string $rawPayload, ?string $secret = null): string
    {
        return hash_hmac('sha256', $rawPayload, $secret ?? $this->webhookSecret);
    }

    /**
     * Memverifikasi signature webhook secara constant-time (mendukung prefix opsional "sha256=").
     */
    public function verifySignature(string $rawPayload, string $providedSignature, ?string $secret = null): bool
    {
        $clean = trim($providedSignature);
        if ($clean === '') {
            return false;
        }

        if (str_starts_with(strtolower($clean), 'sha256=')) {
            $clean = substr($clean, 7);
        }

        $expected = $this->computeSignature($rawPayload, $secret);

        return hash_equals($expected, $clean);
    }

    /**
     * Memvalidasi aturan transisi status pembayaran (PRD 11.5).
     */
    public function isValidStatusTransition(string $currentStatus, string $nextStatus): bool
    {
        return match ($currentStatus) {
            'Pending' => in_array($nextStatus, ['Paid', 'Failed', 'Expired'], true),
            'Paid'    => $nextStatus === 'Refunded',
            default   => false,
        };
    }

    /**
     * Menghasilkan payment reference unik: PAY-YYYYMMDD-XXXXXXXX.
     */
    public function generatePaymentReference(?DateTimeInterface $now = null): string
    {
        $date   = ($now ?? new DateTimeImmutable('now'))->format('Ymd');
        $suffix = strtoupper(bin2hex(random_bytes(4)));

        return "PAY-{$date}-{$suffix}";
    }

    /**
     * Membuat transaksi pembayaran baru untuk booking berstatus Pending.
     * Satu booking boleh memiliki beberapa percobaan pembayaran (PRD 8.3).
     */
    public function createPayment(int $bookingId, string $paymentMethod, int $actorUserId): array
    {
        if (! in_array($paymentMethod, PaymentModel::METHODS, true)) {
            throw new RuntimeException('Metode pembayaran tidak didukung.');
        }

        // Pastikan booking belum kedaluwarsa sebelum membuat tagihan baru
        $this->bookingService->releaseExpiredBookings($bookingId);

        $booking = $this->db->table('bookings')->where('id', $bookingId)->get()->getRowArray();
        if ($booking === null) {
            throw new RuntimeException('Booking tidak ditemukan.');
        }

        if ((int) $booking['user_id'] !== $actorUserId) {
            throw new RuntimeException('Anda tidak berwenang membayar booking ini.');
        }

        if ($booking['status'] !== 'Pending') {
            throw new RuntimeException("Booking berstatus {$booking['status']} dan tidak dapat dibayar.");
        }

        $nowStr = date('Y-m-d H:i:s');
        $ref    = $this->generateUniquePaymentReference();

        $this->db->table('payments')->insert([
            'booking_id'        => $bookingId,
            'payment_reference' => $ref,
            'payment_method'    => $paymentMethod,
            'amount'            => (float) $booking['total_amount'],
            'payment_status'    => 'Pending',
            'paid_at'           => null,
            'created_at'        => $nowStr,
            'updated_at'        => $nowStr,
        ]);
        $paymentId = (int) $this->db->insertID();

        $this->db->table('activity_logs')->insert([
            'user_id'     => $actorUserId,
            'activity'    => 'payment.created',
            'description' => "Transaksi pembayaran {$ref} ({$paymentMethod}) dibuat untuk booking {$booking['booking_code']}.",
            'ip_address'  => '127.0.0.1',
            'created_at'  => $nowStr,
        ]);

        return $this->db->table('payments')->where('id', $paymentId)->get()->getRowArray();
    }

    /**
     * Menangani callback/webhook payment gateway:
     * - Verifikasi signature HMAC-SHA256
     * - Audit ke payment_logs (termasuk saat signature invalid!)
     * - Idempotency via gateway_event_id
     * - Validasi nominal & transisi status
     * - Perpindahan stok atomik reserved_qty -> sold_qty & hook e-ticket
     *
     * @return array{http_code: int, status: string, message: string, booking_id?: int}
     */
    public function handleWebhook(string $rawPayload, string $signatureHeader): array
    {
        $nowStr         = date('Y-m-d H:i:s');
        $signatureValid = $this->verifySignature($rawPayload, $signatureHeader);
        $decoded        = json_decode($rawPayload, true);
        $isValidJson    = is_array($decoded);

        $paymentRef     = $isValidJson ? trim((string) ($decoded['payment_reference'] ?? '')) : '';
        $gatewayEventId = $isValidJson ? trim((string) ($decoded['gateway_event_id'] ?? '')) : '';
        $targetStatus   = $isValidJson ? trim((string) ($decoded['status'] ?? '')) : '';
        $reportedAmount = $isValidJson && isset($decoded['amount']) ? (float) $decoded['amount'] : null;

        $payment = $paymentRef !== ''
            ? $this->db->table('payments')->where('payment_reference', $paymentRef)->get()->getRowArray()
            : null;
        $paymentId = $payment !== null ? (int) $payment['id'] : null;

        // 1. Tolak signature tidak valid, tetap catat audit di payment_logs (tanpa meracuni gateway_event_id)
        if (! $signatureValid) {
            $this->db->table('payment_logs')->insert([
                'payment_id'       => $paymentId,
                'gateway_event_id' => null,
                'payload'          => $rawPayload,
                'signature_valid'  => false,
                'processed_at'     => $nowStr,
            ]);

            return [
                'http_code' => 401,
                'status'    => 'invalid_signature',
                'message'   => 'Signature webhook tidak valid.',
            ];
        }

        if (! $isValidJson || $paymentRef === '' || $targetStatus === '') {
            $this->db->table('payment_logs')->insert([
                'payment_id'       => $paymentId,
                'gateway_event_id' => null,
                'payload'          => $rawPayload,
                'signature_valid'  => true,
                'processed_at'     => $nowStr,
            ]);

            return [
                'http_code' => 422,
                'status'    => 'invalid_payload',
                'message'   => 'Payload webhook tidak lengkap.',
            ];
        }

        // 2. Cek idempotency berdasarkan gateway_event_id yang sudah diproses sebelumnya
        if ($gatewayEventId !== '') {
            $alreadyProcessed = $this->db->table('payment_logs')
                ->where('gateway_event_id', $gatewayEventId)
                ->get()
                ->getRowArray();

            if ($alreadyProcessed !== null) {
                return [
                    'http_code' => 200,
                    'status'    => 'already_processed',
                    'message'   => 'Webhook sudah pernah diproses sebelumnya (idempotent).',
                ];
            }
        }

        if ($payment === null) {
            $this->db->table('payment_logs')->insert([
                'payment_id'       => null,
                'gateway_event_id' => $gatewayEventId !== '' ? $gatewayEventId : null,
                'payload'          => $rawPayload,
                'signature_valid'  => true,
                'processed_at'     => $nowStr,
            ]);

            return [
                'http_code' => 404,
                'status'    => 'not_found',
                'message'   => 'Referensi pembayaran tidak ditemukan.',
            ];
        }

        // 3. Proses transisi pembayaran + perpindahan stok secara atomik
        $this->db->transBegin();

        try {
            // Re-check idempotency & simpan log dalam transaksi agar aman dari concurrent replay
            $this->db->table('payment_logs')->insert([
                'payment_id'       => $paymentId,
                'gateway_event_id' => $gatewayEventId !== '' ? $gatewayEventId : null,
                'payload'          => $rawPayload,
                'signature_valid'  => true,
                'processed_at'     => $nowStr,
            ]);

            $lockedPayment = $this->db->query(
                'SELECT * FROM payments WHERE id = ? FOR UPDATE',
                [$paymentId]
            )->getRowArray();

            $lockedBooking = $this->db->query(
                'SELECT * FROM bookings WHERE id = ? FOR UPDATE',
                [(int) $lockedPayment['booking_id']]
            )->getRowArray();

            if ($lockedBooking === null) {
                throw new RuntimeException('Booking terkait pembayaran tidak ditemukan.');
            }

            // Cocokkan nominal dengan tagihan booking
            if ($reportedAmount !== null && abs($reportedAmount - (float) $lockedBooking['total_amount']) >= 0.01) {
                $this->db->transCommit();

                return [
                    'http_code' => 422,
                    'status'    => 'amount_mismatch',
                    'message'   => 'Nominal pembayaran tidak cocok dengan total booking.',
                ];
            }

            // PRD 8.3: Hanya satu pembayaran sukses yang boleh menyelesaikan booking
            if ($targetStatus === 'Paid' && $lockedBooking['status'] === 'Paid') {
                $this->db->transCommit();

                return [
                    'http_code'  => 200,
                    'status'     => 'already_paid',
                    'message'    => 'Booking sudah berstatus Paid sebelumnya.',
                    'booking_id' => (int) $lockedBooking['id'],
                ];
            }

            if (! $this->isValidStatusTransition((string) $lockedPayment['payment_status'], $targetStatus)) {
                $this->db->transCommit();

                return [
                    'http_code' => 409,
                    'status'    => 'invalid_transition',
                    'message'   => "Transisi status {$lockedPayment['payment_status']} ke {$targetStatus} tidak diizinkan.",
                ];
            }

            if ($targetStatus === 'Paid') {
                if ($lockedBooking['status'] !== 'Pending') {
                    $this->db->transCommit();

                    return [
                        'http_code' => 409,
                        'status'    => 'booking_not_pending',
                        'message'   => "Booking sudah berstatus {$lockedBooking['status']}.",
                    ];
                }

                $this->completePaymentAtomic((int) $lockedPayment['id'], (int) $lockedBooking['id'], $nowStr);
                $this->db->transCommit();
                $this->triggerETicketIssuance((int) $lockedBooking['id']);

                return [
                    'http_code'  => 200,
                    'status'     => 'paid',
                    'message'    => 'Pembayaran terverifikasi dan stok dipindahkan ke terjual.',
                    'booking_id' => (int) $lockedBooking['id'],
                ];
            }

            // Status Failed / Expired / Refunded
            $this->db->table('payments')->where('id', $paymentId)->update([
                'payment_status' => $targetStatus,
                'updated_at'     => $nowStr,
            ]);

            if ($targetStatus === 'Expired' && $lockedBooking['status'] === 'Pending') {
                $this->releaseBookingItemsOnExpiry((int) $lockedBooking['id'], $nowStr);
                $this->db->table('bookings')->where('id', $lockedBooking['id'])->update([
                    'status'     => 'Expired',
                    'updated_at' => $nowStr,
                ]);
            }

            $this->db->transCommit();

            return [
                'http_code'  => 200,
                'status'     => strtolower($targetStatus),
                'message'    => "Status pembayaran diperbarui menjadi {$targetStatus}.",
                'booking_id' => (int) $lockedBooking['id'],
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Verifikasi pembayaran manual oleh Admin / Organizer (opsional PRD 4.5).
     */
    public function manualVerifyPayment(int $paymentId, int $adminUserId): array
    {
        $nowStr = date('Y-m-d H:i:s');
        $this->db->transBegin();

        try {
            $lockedPayment = $this->db->query(
                'SELECT * FROM payments WHERE id = ? FOR UPDATE',
                [$paymentId]
            )->getRowArray();

            if ($lockedPayment === null) {
                throw new RuntimeException('Data pembayaran tidak ditemukan.');
            }

            $lockedBooking = $this->db->query(
                'SELECT * FROM bookings WHERE id = ? FOR UPDATE',
                [(int) $lockedPayment['booking_id']]
            )->getRowArray();

            if ($lockedBooking === null) {
                throw new RuntimeException('Booking tidak ditemukan.');
            }

            if ($lockedBooking['status'] === 'Paid') {
                throw new RuntimeException('Booking sudah berstatus Paid.');
            }

            if ($lockedBooking['status'] !== 'Pending' || $lockedPayment['payment_status'] !== 'Pending') {
                throw new RuntimeException('Hanya pembayaran & booking berstatus Pending yang dapat diverifikasi manual.');
            }

            $this->completePaymentAtomic($paymentId, (int) $lockedBooking['id'], $nowStr);

            $this->db->table('payment_logs')->insert([
                'payment_id'       => $paymentId,
                'gateway_event_id' => 'manual_' . $paymentId . '_' . bin2hex(random_bytes(4)),
                'payload'          => json_encode([
                    'source'            => 'manual_verification',
                    'verified_by'       => $adminUserId,
                    'payment_reference' => $lockedPayment['payment_reference'],
                    'amount'            => (float) $lockedPayment['amount'],
                    'status'            => 'Paid',
                ], JSON_UNESCAPED_UNICODE),
                'signature_valid'  => true,
                'processed_at'     => $nowStr,
            ]);

            $this->db->table('activity_logs')->insert([
                'user_id'     => $adminUserId,
                'activity'    => 'payment.manual_verified',
                'description' => "Verifikasi manual pembayaran {$lockedPayment['payment_reference']} untuk booking {$lockedBooking['booking_code']}.",
                'ip_address'  => '127.0.0.1',
                'created_at'  => $nowStr,
            ]);

            $this->db->transCommit();
            $this->triggerETicketIssuance((int) $lockedBooking['id']);

            return $this->db->table('payments')->where('id', $paymentId)->get()->getRowArray();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Memindahkan reserved_qty -> sold_qty dan mengubah booking & payment ke Paid dalam transaksi aktif.
     */
    private function completePaymentAtomic(int $paymentId, int $bookingId, string $nowStr): void
    {
        $items = $this->db->table('booking_items')
            ->where('booking_id', $bookingId)
            ->orderBy('ticket_category_id', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($items as $item) {
            $tcId = (int) $item['ticket_category_id'];
            $qty  = (int) $item['quantity'];

            $this->db->query('SELECT id FROM ticket_categories WHERE id = ? FOR UPDATE', [$tcId]);
            $this->db->query(
                'UPDATE ticket_categories SET reserved_qty = CASE WHEN reserved_qty >= ? THEN reserved_qty - ? ELSE 0 END, sold_qty = sold_qty + ?, updated_at = ? WHERE id = ?',
                [$qty, $qty, $qty, $nowStr, $tcId]
            );
        }

        $this->db->table('payments')->where('id', $paymentId)->update([
            'payment_status' => 'Paid',
            'paid_at'        => $nowStr,
            'updated_at'     => $nowStr,
        ]);

        // Tandai percobaan pembayaran lain pada booking yang sama sebagai Expired agar bersih
        $this->db->table('payments')
            ->where('booking_id', $bookingId)
            ->where('id !=', $paymentId)
            ->where('payment_status', 'Pending')
            ->update([
                'payment_status' => 'Expired',
                'updated_at'     => $nowStr,
            ]);

        $this->db->table('bookings')->where('id', $bookingId)->update([
            'status'     => 'Paid',
            'updated_at' => $nowStr,
        ]);
    }

    private function releaseBookingItemsOnExpiry(int $bookingId, string $nowStr): void
    {
        $items = $this->db->table('booking_items')
            ->where('booking_id', $bookingId)
            ->orderBy('ticket_category_id', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($items as $item) {
            $tcId = (int) $item['ticket_category_id'];
            $qty  = (int) $item['quantity'];

            $this->db->query('SELECT id FROM ticket_categories WHERE id = ? FOR UPDATE', [$tcId]);
            $this->db->query(
                'UPDATE ticket_categories SET reserved_qty = CASE WHEN reserved_qty >= ? THEN reserved_qty - ? ELSE 0 END, updated_at = ? WHERE id = ?',
                [$qty, $qty, $nowStr, $tcId]
            );
        }
    }

    /**
     * Hook penerbitan E-Ticket otomatis setelah pembayaran Paid (terhubung penuh pada Ticket06).
     */
    private function triggerETicketIssuance(int $bookingId): void
    {
        if (class_exists(QRCodeService::class)) {
            try {
                (new QRCodeService($this->db))->issueTicketsForBooking($bookingId);
            } catch (\Throwable $e) {
                log_message('error', 'Gagal menerbitkan e-ticket otomatis untuk booking #' . $bookingId . ': ' . $e->getMessage());
            }
        }
    }

    private function generateUniquePaymentReference(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $ref    = $this->generatePaymentReference();
            $exists = $this->db->table('payments')->where('payment_reference', $ref)->get()->getRowArray();
            if ($exists === null) {
                return $ref;
            }
        }

        throw new RuntimeException('Gagal menghasilkan payment reference unik.');
    }
}
