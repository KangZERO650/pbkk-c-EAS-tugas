<?php

namespace App\Controllers;

use App\Services\QRCodeService;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class ValidationController extends BaseController
{
    /**
     * Halaman QR Code Scanner & riwayat check-in bagi Ticket Officer, Organizer, dan Super Admin.
     */
    public function scanner(): string
    {
        $user     = $this->currentUser();
        $roleSlug = $this->currentRoleSlug();
        $db       = Database::connect();

        $eventBuilder = $db->table('events')
            ->select('events.id, events.event_name, events.event_date, events.venue, events.status')
            ->where('events.deleted_at', null);

        if ($roleSlug === 'officer') {
            $eventBuilder
                ->join('event_officers', 'event_officers.event_id = events.id')
                ->where('event_officers.officer_id', (int) $user['id']);
        } elseif ($roleSlug === 'organizer') {
            $eventBuilder->where('events.organizer_id', (int) $user['id']);
        }

        $events = $eventBuilder->orderBy('events.event_date', 'ASC')->get()->getResultArray();

        $checkInBuilder = $db->table('check_ins')
            ->select('check_ins.id, check_ins.checkin_time, check_ins.status, e_tickets.ticket_code, e_tickets.attendee_name, events.event_name')
            ->join('e_tickets', 'e_tickets.id = check_ins.e_ticket_id')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id');

        if ($roleSlug === 'officer') {
            $checkInBuilder->where('check_ins.officer_id', (int) $user['id']);
        } elseif ($roleSlug === 'organizer') {
            $checkInBuilder->where('events.organizer_id', (int) $user['id']);
        }

        $recentCheckIns = $checkInBuilder
            ->orderBy('check_ins.id', 'DESC')
            ->limit(15)
            ->get()
            ->getResultArray();

        return view('officer/scanner', [
            'pageTitle'      => 'QR Check-in Scanner — TIKETIN',
            'events'         => $events,
            'recentCheckIns' => $recentCheckIns,
        ]);
    }

    /**
     * Endpoint AJAX validasi QR Code / kode tiket secara atomik (FR-052 s.d. FR-056).
     */
    public function validateQr(): ResponseInterface
    {
        $user   = $this->currentUser();
        $qrCode = trim((string) (
            $this->request->getPost('qr_code')
            ?? $this->request->getPost('qr_token')
            ?? $this->request->getPost('ticket_code')
            ?? ''
        ));

        $rawEventId      = trim((string) ($this->request->getPost('event_id') ?? ''));
        $selectedEventId = ctype_digit($rawEventId) && (int) $rawEventId > 0 ? (int) $rawEventId : null;

        $result = (new QRCodeService())->validateAndCheckIn(
            $qrCode,
            (int) $user['id'],
            (string) $user['role_name'],
            $selectedEventId
        );

        $result['csrf_token'] = csrf_token();
        $result['csrf_hash']  = csrf_hash();

        return $this->response->setJSON($result);
    }
}
