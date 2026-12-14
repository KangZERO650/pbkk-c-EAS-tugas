<?php

namespace App\Controllers;

use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\EventModel;
use App\Models\PaymentModel;
use App\Models\TicketCategoryModel;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\TicketService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class BookingController extends BaseController
{
    public function checkout(string $slug): string
    {
        $eventModel    = new EventModel();
        $ticketModel   = new TicketCategoryModel();
        $ticketService = new TicketService();

        // Lepas stok booking kedaluwarsa agar kuota yang tampil akurat
        (new BookingService())->releaseExpiredBookings();

        $event = $eventModel->findPublishedBySlug($slug);
        if ($event === null) {
            throw PageNotFoundException::forPageNotFound('Acara tidak ditemukan atau belum dipublikasikan.');
        }

        $rawTickets = $ticketModel->findByEvent((int) $event['id'], true);
        $tickets    = [];
        foreach ($rawTickets as $tc) {
            $info            = $ticketService->getAvailabilityInfo($tc);
            $tc['available'] = $info['available'];
            $tc['on_sale']   = $info['on_sale'];
            $tc['reason']    = $info['reason'];
            $tickets[]       = $tc;
        }

        return view('customer/booking/checkout', [
            'pageTitle'      => 'Checkout — ' . $event['event_name'],
            'event'          => $event,
            'tickets'        => $tickets,
            'currentUser'    => $this->currentUser(),
            'adminFee'       => (float) env('BOOKING_ADMIN_FEE', 5000),
            'expiryMinutes'  => (int) env('BOOKING_EXPIRY_MINUTES', 15),
            'paymentMethods' => PaymentModel::METHODS,
        ]);
    }

    public function store(): RedirectResponse
    {
        $rules = [
            'event_id'           => 'required|is_natural_no_zero',
            'ticket_category_id' => 'required|is_natural_no_zero',
            'quantity'           => 'required|integer|greater_than[0]',
            'attendee_name'      => 'required|min_length[2]|max_length[120]',
            'attendee_email'     => 'required|valid_email|max_length[150]',
            'payment_method'     => 'permit_empty|in_list[virtual_account,qris,e_wallet,bank_transfer,manual]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $currentUser    = $this->currentUser();
        $bookingService = new BookingService();

        try {
            $result = $bookingService->createBooking(
                (int) $currentUser['id'],
                (int) $this->request->getPost('event_id'),
                [
                    [
                        'ticket_category_id' => (int) $this->request->getPost('ticket_category_id'),
                        'quantity'           => (int) $this->request->getPost('quantity'),
                    ],
                ],
                [
                    'name'  => (string) $this->request->getPost('attendee_name'),
                    'email' => (string) $this->request->getPost('attendee_email'),
                ]
            );

            $booking       = $result['booking'];
            $paymentMethod = trim((string) $this->request->getPost('payment_method'));
            if ($paymentMethod !== '') {
                (new PaymentService())->createPayment((int) $booking['id'], $paymentMethod, (int) $currentUser['id']);
            }

            return redirect()->to(site_url('customer/bookings/' . $booking['booking_code']))
                ->with('success', 'Booking ' . $booking['booking_code'] . ' berhasil dibuat! Selesaikan pembayaran sebelum batas waktu.');
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function index(): string
    {
        $currentUser = $this->currentUser();
        (new BookingService())->releaseExpiredBookings();

        $bookings = (new BookingModel())
            ->select('bookings.*, events.event_name, events.event_date, events.venue, events.slug AS event_slug')
            ->join('events', 'events.id = bookings.event_id')
            ->where('bookings.user_id', (int) $currentUser['id'])
            ->orderBy('bookings.id', 'DESC')
            ->findAll();

        return view('customer/booking/index', [
            'pageTitle' => 'Riwayat Pemesanan — TIKETIN',
            'bookings'  => $bookings,
        ]);
    }

    public function detail(string $code): string|ResponseInterface
    {
        $bookingModel = new BookingModel();
        $booking      = $bookingModel->findByCode($code);

        if ($booking === null) {
            throw PageNotFoundException::forPageNotFound('Booking tidak ditemukan.');
        }

        $currentUser = $this->currentUser();
        if ((int) $booking['user_id'] !== (int) $currentUser['id'] && ! $this->isAdmin()) {
            return $this->response->setStatusCode(403)->setBody(view('errors/html/error_403', [
                'message' => 'Anda tidak memiliki akses ke detail booking ini.',
            ]));
        }

        // Cek expiry on-read
        (new BookingService())->releaseExpiredBookings((int) $booking['id']);
        $booking  = $bookingModel->find((int) $booking['id']);
        $event    = (new EventModel())->withDeleted()->find((int) $booking['event_id']);
        $items    = (new BookingItemModel())->findByBooking((int) $booking['id']);
        $payments = (new PaymentModel())->where('booking_id', (int) $booking['id'])->orderBy('id', 'DESC')->findAll();

        return view('customer/booking/detail', [
            'pageTitle'      => 'Detail Booking ' . $booking['booking_code'] . ' — TIKETIN',
            'booking'        => $booking,
            'event'          => $event,
            'items'          => $items,
            'payments'       => $payments,
            'paymentMethods' => PaymentModel::METHODS,
        ]);
    }

    public function cancel(string $code): RedirectResponse|ResponseInterface
    {
        $booking = (new BookingModel())->findByCode($code);
        if ($booking === null) {
            throw PageNotFoundException::forPageNotFound('Booking tidak ditemukan.');
        }

        $currentUser = $this->currentUser();
        if ((int) $booking['user_id'] !== (int) $currentUser['id'] && ! $this->isAdmin()) {
            return $this->response->setStatusCode(403)->setBody(view('errors/html/error_403', [
                'message' => 'Anda tidak berwenang membatalkan booking ini.',
            ]));
        }

        try {
            (new BookingService())->cancelBooking((int) $booking['id'], (int) $currentUser['id'], $this->isAdmin());

            return redirect()->to(site_url('customer/bookings/' . $code))
                ->with('success', 'Booking berhasil dibatalkan dan kuota tiket telah dilepas.');
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer/bookings/' . $code))
                ->with('error', $e->getMessage());
        }
    }

    public function adminIndex(): string
    {
        (new BookingService())->releaseExpiredBookings();

        $currentUser = $this->currentUser();
        $q           = trim((string) $this->request->getGet('q'));
        $status      = trim((string) $this->request->getGet('status'));

        $builder = (new BookingModel())
            ->select('bookings.*, events.event_name, events.organizer_id, users.name AS customer_name, users.email AS customer_email')
            ->join('events', 'events.id = bookings.event_id')
            ->join('users', 'users.id = bookings.user_id');

        if (! $this->isAdmin()) {
            $builder->where('events.organizer_id', (int) $currentUser['id']);
        }

        if ($q !== '') {
            $lower = strtolower($q);
            $builder->groupStart()
                ->where('LOWER(bookings.booking_code) LIKE', '%' . $lower . '%')
                ->orWhere('LOWER(users.name) LIKE', '%' . $lower . '%')
                ->orWhere('LOWER(events.event_name) LIKE', '%' . $lower . '%')
                ->groupEnd();
        }

        if (in_array($status, BookingModel::STATUSES, true)) {
            $builder->where('bookings.status', $status);
        }

        return view('admin/bookings/index', [
            'pageTitle'  => 'Data Bookings — TIKETIN',
            'heading'    => 'Data Pemesanan (Bookings)',
            'activeMenu' => 'bookings',
            'bookings'   => $builder->orderBy('bookings.id', 'DESC')->findAll(),
            'filters'    => ['q' => $q, 'status' => $status],
        ]);
    }

    public function adminDetail(int $id): string|ResponseInterface
    {
        $booking = (new BookingModel())
            ->select('bookings.*, events.event_name, events.event_date, events.venue, events.organizer_id, users.name AS customer_name, users.email AS customer_email, users.phone AS customer_phone')
            ->join('events', 'events.id = bookings.event_id')
            ->join('users', 'users.id = bookings.user_id')
            ->where('bookings.id', $id)
            ->first();

        if ($booking === null) {
            throw PageNotFoundException::forPageNotFound('Booking tidak ditemukan.');
        }

        $currentUser = $this->currentUser();
        if (! $this->isAdmin() && (int) $booking['organizer_id'] !== (int) $currentUser['id']) {
            return $this->response->setStatusCode(403)->setBody(view('errors/html/error_403', [
                'message' => 'Anda hanya dapat melihat pemesanan pada acara milik Anda.',
            ]));
        }

        return view('admin/bookings/detail', [
            'pageTitle'  => 'Detail Booking ' . $booking['booking_code'] . ' — TIKETIN',
            'heading'    => 'Detail Pemesanan',
            'activeMenu' => 'bookings',
            'booking'    => $booking,
            'items'      => (new BookingItemModel())->findByBooking($id),
            'payments'   => (new PaymentModel())->where('booking_id', $id)->orderBy('id', 'DESC')->findAll(),
        ]);
    }
}
