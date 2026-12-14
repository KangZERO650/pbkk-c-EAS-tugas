<?php

namespace App\Services;

use App\Filters\RoleFilter;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DateTimeImmutable;
use DateTimeInterface;
use RuntimeException;

class QRCodeService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Menghasilkan kode tiket unik: TKT-YYYYMMDD-XXXXXX.
     */
    public function generateTicketCode(?DateTimeInterface $now = null): string
    {
        $date   = ($now ?? new DateTimeImmutable('now'))->format('Ymd');
        $suffix = strtoupper(bin2hex(random_bytes(3)));

        return "TKT-{$date}-{$suffix}";
    }

    /**
     * Menghasilkan token QR kriptografis acak (48 karakter hex) yang sulit ditebak (PRD 11.4).
     */
    public function generateQrToken(): string
    {
        return bin2hex(random_bytes(24));
    }

    /**
     * Merender token QR Code menjadi Data URI PNG (kompatibel HTML & Dompdf offline).
     */
    public function renderQrDataUri(string $qrToken): string
    {
        $options = new QROptions([
            'outputType'   => QROutputInterface::GDIMAGE_PNG,
            'eccLevel'     => EccLevel::M,
            'scale'        => 6,
            'outputBase64' => true,
        ]);

        return (string) (new QRCode($options))->render($qrToken);
    }

    /**
     * Menerbitkan e-ticket secara otomatis & idempoten untuk booking yang sudah Paid.
     * 1 quantity pada booking_items = 1 record e_tickets dengan ticket_code & qr_token unik.
     *
     * @return list<array<string, mixed>>
     */
    public function issueTicketsForBooking(int $bookingId): array
    {
        $booking = $this->db->table('bookings')->where('id', $bookingId)->get()->getRowArray();
        if ($booking === null || $booking['status'] !== 'Paid') {
            return [];
        }

        $items = $this->db->table('booking_items')
            ->where('booking_id', $bookingId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $customer = $this->db->table('users')->where('id', $booking['user_id'])->get()->getRowArray();
        $now      = new DateTimeImmutable('now');
        $nowStr   = $now->format('Y-m-d H:i:s');
        $created  = [];

        $this->db->transBegin();

        try {
            foreach ($items as $item) {
                $itemId        = (int) $item['id'];
                $expectedCount = (int) $item['quantity'];
                $existingCount = (int) $this->db->table('e_tickets')
                    ->where('booking_item_id', $itemId)
                    ->countAllResults();

                $missing = $expectedCount - $existingCount;
                if ($missing <= 0) {
                    continue;
                }

                $attendeeName  = trim((string) ($item['attendee_name'] ?? '')) ?: (string) ($customer['name'] ?? 'Peserta');
                $attendeeEmail = trim((string) ($item['attendee_email'] ?? '')) ?: (string) ($customer['email'] ?? 'peserta@tiketin.local');

                for ($i = 0; $i < $missing; $i++) {
                    $ticketCode = $this->generateUniqueTicketCode($now);
                    $qrToken    = $this->generateUniqueQrToken();

                    $row = [
                        'booking_item_id' => $itemId,
                        'ticket_code'     => $ticketCode,
                        'attendee_name'   => $attendeeName,
                        'attendee_email'  => $attendeeEmail,
                        'qr_token'        => $qrToken,
                        'status'          => 'Valid',
                        'issued_at'       => $nowStr,
                        'created_at'      => $nowStr,
                        'updated_at'      => $nowStr,
                    ];

                    $this->db->table('e_tickets')->insert($row);
                    $row['id'] = (int) $this->db->insertID();
                    $created[] = $row;
                }
            }

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Gagal menerbitkan e-ticket.');
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        if ($created !== []) {
            $this->tryNotifyTicketsByEmail($booking, $created);
        }

        return $this->db->table('e_tickets')
            ->select('e_tickets.*')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->where('booking_items.booking_id', $bookingId)
            ->orderBy('e_tickets.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Memvalidasi QR Code / kode tiket dan mencatat check-in secara atomik
     * menggunakan SELECT ... FOR UPDATE untuk mencegah double check-in (PRD 11.4).
     *
     * @return array{
     *     valid: bool,
     *     code: string,
     *     message: string,
     *     ticket?: array<string, mixed>,
     *     event?: array<string, mixed>,
     *     checkin_time?: string
     * }
     */
    public function validateAndCheckIn(
        string $tokenOrCode,
        int $officerId,
        string $officerRole,
        ?int $selectedEventId = null
    ): array {
        $needle = trim($tokenOrCode);
        if ($needle === '') {
            return [
                'valid'   => false,
                'code'    => 'empty_code',
                'message' => 'Token QR atau kode tiket wajib diisi.',
            ];
        }

        $roleSlug = RoleFilter::normalizeRole($officerRole);
        $nowStr   = date('Y-m-d H:i:s');

        $this->db->transBegin();

        try {
            // Row lock atomik pada e_tickets (kompatibel PostgreSQL & MySQL/InnoDB)
            $ticket = $this->db->query(
                'SELECT * FROM e_tickets WHERE qr_token = ? OR ticket_code = ? FOR UPDATE',
                [$needle, $needle]
            )->getRowArray();

            if ($ticket === null) {
                $this->db->transCommit();

                return [
                    'valid'   => false,
                    'code'    => 'invalid_ticket',
                    'message' => 'Tiket tidak ditemukan atau QR Code tidak valid.',
                ];
            }

            $context = $this->db->table('booking_items')
                ->select('booking_items.booking_id, ticket_categories.ticket_name, bookings.booking_code, bookings.status AS booking_status, bookings.event_id, events.event_name, events.event_date, events.venue, events.organizer_id')
                ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
                ->join('bookings', 'bookings.id = booking_items.booking_id')
                ->join('events', 'events.id = bookings.event_id')
                ->where('booking_items.id', (int) $ticket['booking_item_id'])
                ->get()
                ->getRowArray();

            if ($context === null) {
                $this->db->transCommit();

                return [
                    'valid'   => false,
                    'code'    => 'invalid_context',
                    'message' => 'Data acara untuk tiket ini tidak valid.',
                ];
            }

            $eventId = (int) $context['event_id'];

            // Cek hak akses Officer / Organizer terhadap acara tiket ini
            if ($roleSlug === 'officer') {
                $assigned = $this->db->table('event_officers')
                    ->where('event_id', $eventId)
                    ->where('officer_id', $officerId)
                    ->countAllResults() > 0;

                if (! $assigned) {
                    $this->db->transCommit();

                    return [
                        'valid'   => false,
                        'code'    => 'unauthorized_event',
                        'message' => 'Anda tidak ditugaskan sebagai petugas pada acara tiket ini.',
                    ];
                }
            } elseif ($roleSlug === 'organizer' && (int) $context['organizer_id'] !== $officerId) {
                $this->db->transCommit();

                return [
                    'valid'   => false,
                    'code'    => 'unauthorized_event',
                    'message' => 'Tiket ini bukan milik acara yang Anda kelola.',
                ];
            }

            if ($selectedEventId !== null && $selectedEventId > 0 && $eventId !== $selectedEventId) {
                $this->db->transCommit();

                return [
                    'valid'   => false,
                    'code'    => 'wrong_event',
                    'message' => 'Tiket ini terdaftar untuk acara lain (' . $context['event_name'] . ').',
                ];
            }

            if ($context['booking_status'] !== 'Paid') {
                $this->db->transCommit();

                return [
                    'valid'   => false,
                    'code'    => 'unpaid',
                    'message' => 'Pembayaran untuk tiket ini belum terverifikasi (Status: ' . $context['booking_status'] . ').',
                ];
            }

            if ($ticket['status'] === 'Used') {
                $prevCheckIn = $this->db->table('check_ins')
                    ->where('e_ticket_id', (int) $ticket['id'])
                    ->where('status', 'success')
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getRowArray();

                $this->db->table('check_ins')->insert([
                    'e_ticket_id'  => (int) $ticket['id'],
                    'officer_id'   => $officerId,
                    'checkin_time' => $nowStr,
                    'status'       => 'rejected',
                ]);
                $this->db->transCommit();

                $prevTime = $prevCheckIn['checkin_time'] ?? '-';

                return [
                    'valid'   => false,
                    'code'    => 'already_used',
                    'message' => "Tiket sudah digunakan sebelumnya pada {$prevTime}.",
                    'ticket'  => array_merge($ticket, ['ticket_name' => $context['ticket_name'], 'booking_code' => $context['booking_code']]),
                    'event'   => ['id' => $eventId, 'event_name' => $context['event_name'], 'event_date' => $context['event_date'], 'venue' => $context['venue']],
                ];
            }

            if ($ticket['status'] !== 'Valid') {
                $this->db->transCommit();

                return [
                    'valid'   => false,
                    'code'    => 'cancelled',
                    'message' => 'Tiket berstatus ' . $ticket['status'] . ' dan tidak dapat digunakan.',
                ];
            }

            // Atomik ubah status Valid -> Used dan catat check-in
            $this->db->table('e_tickets')->where('id', (int) $ticket['id'])->update([
                'status'     => 'Used',
                'updated_at' => $nowStr,
            ]);

            $this->db->table('check_ins')->insert([
                'e_ticket_id'  => (int) $ticket['id'],
                'officer_id'   => $officerId,
                'checkin_time' => $nowStr,
                'status'       => 'success',
            ]);

            $this->db->table('activity_logs')->insert([
                'user_id'     => $officerId,
                'activity'    => 'checkin.success',
                'description' => "Check-in berhasil untuk tiket {$ticket['ticket_code']} ({$ticket['attendee_name']}) di acara {$context['event_name']}.",
                'ip_address'  => '127.0.0.1',
                'created_at'  => $nowStr,
            ]);

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Gagal menyimpan status check-in.');
            }

            $this->db->transCommit();

            $ticket['status']       = 'Used';
            $ticket['ticket_name']  = $context['ticket_name'];
            $ticket['booking_code'] = $context['booking_code'];

            return [
                'valid'        => true,
                'code'         => 'checked_in',
                'message'      => 'Tiket VALID — Check-in berhasil dicatat.',
                'ticket'       => $ticket,
                'event'        => [
                    'id'         => $eventId,
                    'event_name' => $context['event_name'],
                    'event_date' => $context['event_date'],
                    'venue'      => $context['venue'],
                ],
                'checkin_time' => $nowStr,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function generateUniqueTicketCode(DateTimeInterface $now): string
    {
        for ($i = 0; $i < 10; $i++) {
            $code   = $this->generateTicketCode($now);
            $exists = $this->db->table('e_tickets')->where('ticket_code', $code)->get()->getRowArray();
            if ($exists === null) {
                return $code;
            }
        }

        throw new RuntimeException('Gagal menghasilkan ticket_code unik.');
    }

    private function generateUniqueQrToken(): string
    {
        for ($i = 0; $i < 10; $i++) {
            $token  = $this->generateQrToken();
            $exists = $this->db->table('e_tickets')->where('qr_token', $token)->get()->getRowArray();
            if ($exists === null) {
                return $token;
            }
        }

        throw new RuntimeException('Gagal menghasilkan qr_token unik.');
    }

    /**
     * FR-050: Pengiriman notifikasi e-ticket via email (graceful fallback di lokal tanpa SMTP).
     *
     * @param array<string, mixed>       $booking
     * @param list<array<string, mixed>> $tickets
     */
    private function tryNotifyTicketsByEmail(array $booking, array $tickets): void
    {
        $recipient = (string) ($tickets[0]['attendee_email'] ?? '');
        $codes     = implode(', ', array_column($tickets, 'ticket_code'));
        $smtpHost  = env('email.SMTPHost', '');

        if ($smtpHost === '' || $recipient === '') {
            log_message('info', '[TIKETIN Dev] E-Ticket issued for booking {code} ({email}): {tickets}', [
                'code'    => $booking['booking_code'] ?? '-',
                'email'   => $recipient,
                'tickets' => $codes,
            ]);

            return;
        }

        try {
            $email = service('email');
            $email->setTo($recipient);
            $email->setSubject('E-Ticket TIKETIN — ' . ($booking['booking_code'] ?? ''));
            $email->setMessage("Pembayaran Anda telah terverifikasi.\nKode Tiket: {$codes}\nUnduh E-Ticket PDF di: " . site_url('customer/tickets'));
            $email->send();
        } catch (\Throwable $e) {
            log_message('warning', 'Gagal mengirim email e-ticket: ' . $e->getMessage());
        }
    }
}
