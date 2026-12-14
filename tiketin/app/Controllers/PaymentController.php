<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\EventModel;
use App\Models\PaymentModel;
use App\Services\PaymentService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class PaymentController extends BaseController
{
    public function create(): RedirectResponse
    {
        $rules = [
            'booking_id'     => 'required|is_natural_no_zero',
            'payment_method' => 'required|in_list[virtual_account,qris,e_wallet,bank_transfer,manual]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $bookingId = (int) $this->request->getPost('booking_id');
        $booking   = (new BookingModel())->find($bookingId);
        if ($booking === null) {
            return redirect()->back()->with('error', 'Data booking tidak ditemukan.');
        }

        try {
            $payment = (new PaymentService())->createPayment(
                $bookingId,
                (string) $this->request->getPost('payment_method'),
                (int) $this->currentUser()['id']
            );

            return redirect()->to(site_url('customer/bookings/' . $booking['booking_code']))
                ->with('success', 'Tagihan pembayaran ' . $payment['payment_reference'] . ' berhasil dibuat.');
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer/bookings/' . $booking['booking_code']))
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Simulasi callback payment gateway sandbox (khusus non-production untuk UAT & demo).
     */
    public function simulateSandbox(string $paymentReference): RedirectResponse|ResponseInterface
    {
        if (ENVIRONMENT === 'production') {
            return $this->response->setStatusCode(403)->setBody('Sandbox simulator dinonaktifkan di production.');
        }

        $payment = (new PaymentModel())->findByReference($paymentReference);
        if ($payment === null) {
            throw PageNotFoundException::forPageNotFound('Transaksi pembayaran tidak ditemukan.');
        }

        $booking     = (new BookingModel())->find((int) $payment['booking_id']);
        $currentUser = $this->currentUser();
        if ($booking === null || ((int) $booking['user_id'] !== (int) $currentUser['id'] && ! $this->isAdmin())) {
            return $this->response->setStatusCode(403)->setBody(view('errors/html/error_403', [
                'message' => 'Anda tidak berwenang menyimulasikan pembayaran ini.',
            ]));
        }

        $simStatus = (string) ($this->request->getPost('status') ?: 'Paid');
        if (! in_array($simStatus, ['Paid', 'Failed', 'Expired'], true)) {
            $simStatus = 'Paid';
        }

        $payload = json_encode([
            'gateway_event_id'  => 'sandbox_' . $paymentReference . '_' . bin2hex(random_bytes(4)),
            'payment_reference' => $paymentReference,
            'amount'            => (float) $payment['amount'],
            'status'            => $simStatus,
        ], JSON_UNESCAPED_UNICODE);

        $service   = new PaymentService();
        $signature = $service->computeSignature((string) $payload);
        $result    = $service->handleWebhook((string) $payload, $signature);

        $flashType = $result['http_code'] === 200 ? 'success' : 'error';

        return redirect()->to(site_url('customer/bookings/' . $booking['booking_code']))
            ->with($flashType, '[Sandbox Callback] ' . $result['message']);
    }

    /**
     * Endpoint webhook payment gateway publik (POST /webhooks/payment).
     * Bebas auth & CSRF, wajib validasi signature HMAC-SHA256 dan idempotency.
     */
    public function webhook(): ResponseInterface
    {
        $rawPayload = (string) $this->request->getBody();
        $signature  = $this->request->getHeaderLine('X-Tiketin-Signature');
        if ($signature === '') {
            $signature = $this->request->getHeaderLine('X-Callback-Signature');
        }

        $result = (new PaymentService())->handleWebhook($rawPayload, $signature);

        return $this->response
            ->setStatusCode($result['http_code'])
            ->setJSON([
                'status'  => $result['status'],
                'message' => $result['message'],
            ]);
    }

    public function index(): string
    {
        $currentUser = $this->currentUser();
        $status      = trim((string) $this->request->getGet('status'));

        $builder = (new PaymentModel())
            ->select('payments.*, bookings.booking_code, bookings.status AS booking_status, events.event_name, events.organizer_id, users.name AS customer_name')
            ->join('bookings', 'bookings.id = payments.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->join('users', 'users.id = bookings.user_id');

        if (! $this->isAdmin()) {
            $builder->where('events.organizer_id', (int) $currentUser['id']);
        }

        if (in_array($status, PaymentModel::STATUSES, true)) {
            $builder->where('payments.payment_status', $status);
        }

        return view('admin/payments/index', [
            'pageTitle'  => 'Data Pembayaran — TIKETIN',
            'heading'    => 'Data Pembayaran (Payments)',
            'activeMenu' => 'payments',
            'payments'   => $builder->orderBy('payments.id', 'DESC')->findAll(),
            'status'     => $status,
        ]);
    }

    public function verifyManual(int $id): RedirectResponse|ResponseInterface
    {
        $payment = (new PaymentModel())->find($id);
        if ($payment === null) {
            throw PageNotFoundException::forPageNotFound('Data pembayaran tidak ditemukan.');
        }

        $booking = (new BookingModel())->find((int) $payment['booking_id']);
        $event   = $booking !== null ? (new EventModel())->withDeleted()->find((int) $booking['event_id']) : null;

        $currentUser = $this->currentUser();
        if (! $this->isAdmin() && ($event === null || (int) $event['organizer_id'] !== (int) $currentUser['id'])) {
            return $this->response->setStatusCode(403)->setBody(view('errors/html/error_403', [
                'message' => 'Anda hanya dapat memverifikasi pembayaran untuk acara milik Anda.',
            ]));
        }

        try {
            (new PaymentService())->manualVerifyPayment($id, (int) $currentUser['id']);

            return redirect()->to(site_url('admin/payments'))
                ->with('success', 'Pembayaran ' . $payment['payment_reference'] . ' berhasil diverifikasi (Paid).');
        } catch (\Throwable $e) {
            return redirect()->to(site_url('admin/payments'))
                ->with('error', $e->getMessage());
        }
    }
}
