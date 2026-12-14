<?php

namespace App\Controllers;

use App\Services\QRCodeService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Dompdf\Dompdf;
use Dompdf\Options;

class ETicketController extends BaseController
{
    /**
     * Daftar E-Ticket milik customer yang sedang login beserta QR Code inline (FR-047 s.d. FR-051).
     */
    public function index(): string
    {
        $user      = $this->currentUser();
        $db        = Database::connect();
        $qrService = new QRCodeService($db);

        $tickets = $db->table('e_tickets')
            ->select('e_tickets.*, ticket_categories.ticket_name, bookings.booking_code, events.event_name, events.event_date, events.start_time, events.end_time, events.venue, events.address')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->where('bookings.user_id', (int) $user['id'])
            ->orderBy('e_tickets.id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($tickets as &$ticket) {
            $ticket['qr_data_uri'] = $qrService->renderQrDataUri((string) $ticket['qr_token']);
        }
        unset($ticket);

        return view('customer/tickets/index', [
            'pageTitle' => 'E-Ticket Saya — TIKETIN',
            'tickets'   => $tickets,
        ]);
    }

    /**
     * Mengunduh E-Ticket dalam format PDF (Dompdf offline, ownership enforced).
     */
    public function downloadPdf(string $ticketCode): ResponseInterface
    {
        $user = $this->currentUser();
        $db   = Database::connect();

        $ticket = $db->table('e_tickets')
            ->select('e_tickets.*, ticket_categories.ticket_name, bookings.booking_code, bookings.user_id AS booking_user_id, events.event_name, events.event_date, events.start_time, events.end_time, events.venue, events.address, events.organizer_id')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->where('e_tickets.ticket_code', $ticketCode)
            ->get()
            ->getRowArray();

        if ($ticket === null) {
            throw PageNotFoundException::forPageNotFound('E-Ticket tidak ditemukan.');
        }

        $isOwner            = (int) $ticket['booking_user_id'] === (int) $user['id'];
        $isEventOrganizer   = $this->isOrganizer() && (int) $ticket['organizer_id'] === (int) $user['id'];
        if (! $isOwner && ! $this->isAdmin() && ! $isEventOrganizer) {
            return $this->response
                ->setStatusCode(403)
                ->setBody(view('errors/html/error_403', [
                    'message' => 'Anda tidak memiliki izin untuk mengunduh E-Ticket ini.',
                ]));
        }

        $qrDataUri = (new QRCodeService($db))->renderQrDataUri((string) $ticket['qr_token']);
        $html      = view('customer/tickets/pdf_template', [
            'ticket'    => $ticket,
            'qrDataUri' => $qrDataUri,
        ]);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A5', 'landscape');
        $dompdf->render();

        $safeCode = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $ticket['ticket_code']) ?: 'ticket';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="ETicket-' . $safeCode . '.pdf"')
            ->setBody((string) $dompdf->output());
    }

    /**
     * Daftar E-Ticket di panel Admin / Event Organizer (scoped sesuai role).
     */
    public function adminIndex(): string
    {
        $user   = $this->currentUser();
        $status = trim((string) $this->request->getGet('status'));
        $db     = Database::connect();

        $builder = $db->table('e_tickets')
            ->select('e_tickets.*, ticket_categories.ticket_name, bookings.booking_code, events.event_name')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id');

        if ($this->isOrganizer()) {
            $builder->where('events.organizer_id', (int) $user['id']);
        }

        if (in_array($status, ['Valid', 'Used', 'Cancelled'], true)) {
            $builder->where('e_tickets.status', $status);
        } else {
            $status = '';
        }

        $tickets = $builder->orderBy('e_tickets.id', 'DESC')->get()->getResultArray();

        return view('admin/etickets/index', [
            'pageTitle'  => 'Data E-Tickets — TIKETIN',
            'heading'    => 'Data E-Tickets',
            'activeMenu' => 'etickets',
            'tickets'    => $tickets,
            'status'     => $status,
        ]);
    }
}
