<?php

namespace App\Controllers;

use App\Models\EventModel;
use App\Models\TicketCategoryModel;
use App\Services\TicketService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class TicketController extends BaseController
{
    public function index(): string
    {
        $eventModel    = new EventModel();
        $ticketModel   = new TicketCategoryModel();
        $ticketService = new TicketService();
        $currentUser   = $this->currentUser();

        $eventFilter = trim((string) $this->request->getGet('event_id'));

        $eventsBuilder = $eventModel->orderBy('event_date', 'DESC');
        if (! $this->isAdmin()) {
            $eventsBuilder->where('organizer_id', (int) $currentUser['id']);
        }
        $managedEvents = $eventsBuilder->findAll();

        $builder = $ticketModel->select('ticket_categories.*, events.event_name, events.organizer_id')
            ->join('events', 'events.id = ticket_categories.event_id')
            ->where('events.deleted_at', null);

        if (! $this->isAdmin()) {
            $builder->where('events.organizer_id', (int) $currentUser['id']);
        }

        if ($eventFilter !== '' && ctype_digit($eventFilter)) {
            $builder->where('ticket_categories.event_id', (int) $eventFilter);
        }

        $tickets = $builder->orderBy('ticket_categories.id', 'DESC')->findAll();
        foreach ($tickets as &$tc) {
            $info            = $ticketService->getAvailabilityInfo($tc);
            $tc['available'] = $info['available'];
            $tc['reason']    = $info['reason'];
        }
        unset($tc);

        return view('admin/tickets/index', [
            'pageTitle'     => 'Kategori Tiket — TIKETIN',
            'heading'       => 'Kategori Tiket & Kuota',
            'activeMenu'    => 'tickets',
            'tickets'       => $tickets,
            'managedEvents' => $managedEvents,
            'eventFilter'   => $eventFilter,
        ]);
    }

    public function create(): string
    {
        $eventModel  = new EventModel();
        $currentUser = $this->currentUser();

        $eventsBuilder = $eventModel->orderBy('event_date', 'ASC');
        if (! $this->isAdmin()) {
            $eventsBuilder->where('organizer_id', (int) $currentUser['id']);
        }

        return view('admin/tickets/form', [
            'pageTitle'       => 'Tambah Kategori Tiket — TIKETIN',
            'heading'         => 'Tambah Kategori Tiket',
            'activeMenu'      => 'tickets',
            'mode'            => 'create',
            'ticket'          => null,
            'events'          => $eventsBuilder->findAll(),
            'preselectedEvent' => (string) $this->request->getGet('event_id'),
        ]);
    }

    public function store(): RedirectResponse|ResponseInterface
    {
        $rules = [
            'event_id'      => 'required|is_natural_no_zero|is_not_unique[events.id]',
            'ticket_name'   => 'required|min_length[2]|max_length[100]',
            'price'         => 'required|numeric|greater_than_equal_to[0]',
            'quota'         => 'required|integer|greater_than_equal_to[0]',
            'max_per_order' => 'required|integer|greater_than[0]',
            'status'        => 'required|in_list[active,inactive]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $eventId = (int) $this->request->getPost('event_id');
        $event   = (new EventModel())->find($eventId);
        if ($event === null) {
            throw PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
        }

        if (! $this->canManageEvent($event)) {
            return $this->forbiddenResponse();
        }

        $saleStart = $this->normalizeDatetimeInput((string) $this->request->getPost('sale_start'));
        $saleEnd   = $this->normalizeDatetimeInput((string) $this->request->getPost('sale_end'));
        if ($saleStart !== null && $saleEnd !== null && strtotime($saleEnd) < strtotime($saleStart)) {
            return redirect()->back()->withInput()->with('error', 'Waktu akhir penjualan harus setelah waktu mulai penjualan.');
        }

        $ticketModel = new TicketCategoryModel();
        $newId       = $ticketModel->insert([
            'event_id'      => $eventId,
            'ticket_name'   => trim((string) $this->request->getPost('ticket_name')),
            'price'         => (float) $this->request->getPost('price'),
            'quota'         => (int) $this->request->getPost('quota'),
            'reserved_qty'  => 0,
            'sold_qty'      => 0,
            'max_per_order' => (int) $this->request->getPost('max_per_order'),
            'sale_start'    => $saleStart,
            'sale_end'      => $saleEnd,
            'status'        => (string) $this->request->getPost('status'),
        ], true);

        if ($newId === false) {
            return redirect()->back()->withInput()->with('errors', $ticketModel->errors());
        }

        $this->logActivity('ticket.created', "Menambahkan kategori tiket #{$newId} untuk event #{$eventId}.");

        return redirect()->to(site_url('admin/tickets?event_id=' . $eventId))
            ->with('success', 'Kategori tiket berhasil ditambahkan.');
    }

    public function edit(int $id): string|ResponseInterface
    {
        $ticketModel = new TicketCategoryModel();
        $ticket      = $ticketModel->find($id);
        if ($ticket === null) {
            throw PageNotFoundException::forPageNotFound('Kategori tiket tidak ditemukan.');
        }

        $event = (new EventModel())->find((int) $ticket['event_id']);
        if ($event === null || ! $this->canManageEvent($event)) {
            return $this->forbiddenResponse();
        }

        $eventsBuilder = (new EventModel())->orderBy('event_date', 'ASC');
        if (! $this->isAdmin()) {
            $eventsBuilder->where('organizer_id', (int) $this->currentUser()['id']);
        }

        return view('admin/tickets/form', [
            'pageTitle'        => 'Edit Kategori Tiket — TIKETIN',
            'heading'          => 'Edit Kategori Tiket',
            'activeMenu'       => 'tickets',
            'mode'             => 'edit',
            'ticket'           => $ticket,
            'events'           => $eventsBuilder->findAll(),
            'preselectedEvent' => (string) $ticket['event_id'],
        ]);
    }

    public function update(int $id): RedirectResponse|ResponseInterface
    {
        $ticketModel = new TicketCategoryModel();
        $ticket      = $ticketModel->find($id);
        if ($ticket === null) {
            throw PageNotFoundException::forPageNotFound('Kategori tiket tidak ditemukan.');
        }

        $currentEvent = (new EventModel())->find((int) $ticket['event_id']);
        if ($currentEvent === null || ! $this->canManageEvent($currentEvent)) {
            return $this->forbiddenResponse();
        }

        $rules = [
            'event_id'      => 'required|is_natural_no_zero|is_not_unique[events.id]',
            'ticket_name'   => 'required|min_length[2]|max_length[100]',
            'price'         => 'required|numeric|greater_than_equal_to[0]',
            'quota'         => 'required|integer|greater_than_equal_to[0]',
            'max_per_order' => 'required|integer|greater_than[0]',
            'status'        => 'required|in_list[active,inactive]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $targetEventId = (int) $this->request->getPost('event_id');
        $targetEvent   = (new EventModel())->find($targetEventId);
        if ($targetEvent === null || ! $this->canManageEvent($targetEvent)) {
            return $this->forbiddenResponse();
        }

        $minQuota = (int) $ticket['reserved_qty'] + (int) $ticket['sold_qty'];
        $newQuota = (int) $this->request->getPost('quota');
        if ($newQuota < $minQuota) {
            return redirect()->back()->withInput()
                ->with('error', "Kuota tidak boleh kurang dari jumlah tiket yang sudah direservasi/terjual ({$minQuota}).");
        }

        $saleStart = $this->normalizeDatetimeInput((string) $this->request->getPost('sale_start'));
        $saleEnd   = $this->normalizeDatetimeInput((string) $this->request->getPost('sale_end'));
        if ($saleStart !== null && $saleEnd !== null && strtotime($saleEnd) < strtotime($saleStart)) {
            return redirect()->back()->withInput()->with('error', 'Waktu akhir penjualan harus setelah waktu mulai penjualan.');
        }

        $ticketModel->skipValidation(true)->update($id, [
            'event_id'      => $targetEventId,
            'ticket_name'   => trim((string) $this->request->getPost('ticket_name')),
            'price'         => (float) $this->request->getPost('price'),
            'quota'         => $newQuota,
            'max_per_order' => (int) $this->request->getPost('max_per_order'),
            'sale_start'    => $saleStart,
            'sale_end'      => $saleEnd,
            'status'        => (string) $this->request->getPost('status'),
        ]);

        $this->logActivity('ticket.updated', "Memperbarui kategori tiket #{$id}.");

        return redirect()->to(site_url('admin/tickets?event_id=' . $targetEventId))
            ->with('success', 'Kategori tiket berhasil diperbarui.');
    }

    public function toggleStatus(int $id): RedirectResponse|ResponseInterface
    {
        $ticketModel = new TicketCategoryModel();
        $ticket      = $ticketModel->find($id);
        if ($ticket === null) {
            throw PageNotFoundException::forPageNotFound('Kategori tiket tidak ditemukan.');
        }

        $event = (new EventModel())->find((int) $ticket['event_id']);
        if ($event === null || ! $this->canManageEvent($event)) {
            return $this->forbiddenResponse();
        }

        $next = $ticket['status'] === 'active' ? 'inactive' : 'active';
        $ticketModel->skipValidation(true)->update($id, ['status' => $next]);
        $this->logActivity('ticket.status_toggled', "Status kategori tiket #{$id} diubah menjadi {$next}.");

        return redirect()->back()->with('success', "Status kategori tiket diubah menjadi {$next}.");
    }

    public function delete(int $id): RedirectResponse|ResponseInterface
    {
        $ticketModel = new TicketCategoryModel();
        $ticket      = $ticketModel->find($id);
        if ($ticket === null) {
            throw PageNotFoundException::forPageNotFound('Kategori tiket tidak ditemukan.');
        }

        $event = (new EventModel())->find((int) $ticket['event_id']);
        if ($event === null || ! $this->canManageEvent($event)) {
            return $this->forbiddenResponse();
        }

        $ticketModel->delete($id);
        $this->logActivity('ticket.deleted', "Menghapus (soft delete) kategori tiket #{$id}.");

        return redirect()->to(site_url('admin/tickets'))
            ->with('success', 'Kategori tiket berhasil dihapus.');
    }

    private function canManageEvent(array $event): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $currentUser = $this->currentUser();

        return $currentUser !== null && (int) $event['organizer_id'] === (int) $currentUser['id'];
    }

    private function forbiddenResponse(): ResponseInterface
    {
        return $this->response->setStatusCode(403)->setBody(view('errors/html/error_403', [
            'message' => 'Anda hanya dapat mengelola kategori tiket pada acara milik Anda.',
        ]));
    }

    private function normalizeDatetimeInput(string $value): ?string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        // Mendukung input HTML datetime-local ("2026-12-20T09:00") maupun format SQL standar
        $normalized = str_replace('T', ' ', $trimmed);
        if (strlen($normalized) === 16) {
            $normalized .= ':00';
        }

        return $normalized;
    }
}
