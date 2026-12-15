<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\EventOfficerModel;
use App\Models\RoleModel;
use App\Models\TicketCategoryModel;
use App\Models\UserModel;
use App\Services\TicketService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class EventController extends BaseController
{
    private const ALLOWED_POSTER_MIMES = ['image/jpeg', 'image/png', 'image/webp'];
    private const ALLOWED_POSTER_EXTS  = ['jpg', 'jpeg', 'png', 'webp'];
    private const MAX_POSTER_BYTES     = 2097152; // 2 MB

    /**
     * Katalog publik daftar acara (GET /events) dengan pencarian & filter portabel.
     */
    public function index(): string
    {
        $eventModel    = new EventModel();
        $categoryModel = new EventCategoryModel();
        $ticketModel   = new TicketCategoryModel();
        $ticketService = new TicketService();

        $q            = trim((string) $this->request->getGet('q'));
        $categorySlug = trim((string) $this->request->getGet('category'));

        $builder = $eventModel->select('events.*, event_categories.category_name, event_categories.slug AS category_slug, users.name AS organizer_name')
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join('users', 'users.id = events.organizer_id')
            ->where('events.status', 'published');

        if ($categorySlug !== '' && $categorySlug !== 'all') {
            $builder->where('event_categories.slug', $categorySlug);
        }

        if ($q !== '') {
            $lower = strtolower($q);
            $builder->groupStart()
                ->where('LOWER(events.event_name) LIKE', '%' . $lower . '%')
                ->orWhere('LOWER(events.venue) LIKE', '%' . $lower . '%')
                ->orWhere('LOWER(event_categories.category_name) LIKE', '%' . $lower . '%')
                ->groupEnd();
        }

        $events = $builder->orderBy('events.event_date', 'ASC')->paginate(8);
        $pager  = $eventModel->pager;

        $eventIds     = array_map(static fn (array $e): int => (int) $e['id'], $events);
        $ticketsByEvt = [];
        if ($eventIds !== []) {
            foreach ($ticketModel->whereIn('event_id', $eventIds)->where('status', 'active')->findAll() as $t) {
                $ticketsByEvt[(int) $t['event_id']][] = $t;
            }
        }

        foreach ($events as &$ev) {
            $summary            = $ticketService->summarizeEventTickets($ticketsByEvt[(int) $ev['id']] ?? []);
            $ev['min_price']    = $summary['min_price'];
            $ev['quota']        = $summary['total_quota'];
            $ev['sold_qty']     = $summary['total_sold'];
            $ev['available_qty'] = $summary['total_available'];
            $ev['has_on_sale']  = $summary['has_on_sale'];
        }
        unset($ev);

        return view('public/events/index', [
            'pageTitle'  => 'Daftar Acara — TIKETIN',
            'events'     => $events,
            'pager'      => $pager,
            'categories' => $categoryModel->orderBy('id', 'ASC')->findAll(),
            'filters'    => [
                'q'        => $q,
                'category' => $categorySlug,
            ],
        ]);
    }

    /**
     * Halaman detail acara publik (GET /events/{slug}).
     */
    public function show(string $slug): string
    {
        $eventModel    = new EventModel();
        $ticketModel   = new TicketCategoryModel();
        $ticketService = new TicketService();

        $event = $eventModel->findPublishedBySlug($slug);
        if ($event === null) {
            throw PageNotFoundException::forPageNotFound('Acara tidak ditemukan atau belum dipublikasikan.');
        }

        $rawTickets = $ticketModel->findByEvent((int) $event['id'], false);
        $tickets    = [];
        foreach ($rawTickets as $tc) {
            $info            = $ticketService->getAvailabilityInfo($tc);
            $tc['available'] = $info['available'];
            $tc['on_sale']   = $info['on_sale'];
            $tc['reason']    = $info['reason'];
            $tickets[]       = $tc;
        }

        $summary = $ticketService->summarizeEventTickets($rawTickets);

        return view('public/events/detail', [
            'pageTitle' => $event['event_name'] . ' — TIKETIN',
            'event'     => $event,
            'tickets'   => $tickets,
            'summary'   => $summary,
        ]);
    }

    /**
     * Daftar acara panel Admin / Organizer (GET /admin/events).
     */
    public function adminIndex(): string
    {
        $eventModel  = new EventModel();
        $currentUser = $this->currentUser();
        $q           = trim((string) $this->request->getGet('q'));
        $status      = trim((string) $this->request->getGet('status'));

        $builder = $eventModel->select('events.*, event_categories.category_name, users.name AS organizer_name')
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join('users', 'users.id = events.organizer_id');

        if (! $this->isAdmin()) {
            $builder->where('events.organizer_id', (int) $currentUser['id']);
        }

        if ($q !== '') {
            $lower = strtolower($q);
            $builder->groupStart()
                ->where('LOWER(events.event_name) LIKE', '%' . $lower . '%')
                ->orWhere('LOWER(events.venue) LIKE', '%' . $lower . '%')
                ->groupEnd();
        }

        if (in_array($status, EventModel::STATUSES, true)) {
            $builder->where('events.status', $status);
        }

        return view('admin/events/index', [
            'pageTitle'  => 'Kelola Acara — TIKETIN',
            'heading'    => 'Kelola Acara',
            'activeMenu' => 'events',
            'events'     => $builder->orderBy('events.id', 'DESC')->findAll(),
            'filters'    => ['q' => $q, 'status' => $status],
        ]);
    }

    public function create(): string
    {
        return view('admin/events/form', [
            'pageTitle'          => 'Tambah Acara — TIKETIN',
            'heading'            => 'Tambah Acara Baru',
            'activeMenu'         => 'events',
            'mode'               => 'create',
            'event'              => null,
            'categories'         => (new EventCategoryModel())->orderBy('id', 'ASC')->findAll(),
            'organizers'         => $this->isAdmin() ? $this->getUsersByRole('Event Organizer', true) : [],
            'officers'           => $this->getUsersByRole('Ticket Officer', false),
            'assignedOfficerIds' => [],
        ]);
    }

    public function store(): RedirectResponse
    {
        $rules = [
            'category_id' => 'required|is_natural_no_zero|is_not_unique[event_categories.id]',
            'event_name'  => 'required|min_length[3]|max_length[180]',
            'description' => 'permit_empty|string',
            'event_date'  => 'required|valid_date[Y-m-d]',
            'start_time'  => 'required',
            'end_time'    => 'required',
            'venue'       => 'required|min_length[2]|max_length[180]',
            'address'     => 'permit_empty|string',
            'status'      => 'required|in_list[draft,published,archived]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // Validasi & simpan poster jika diunggah
        $posterResult = $this->handlePosterUpload();
        if ($posterResult['error'] !== null) {
            return redirect()->back()->withInput()->with('error', $posterResult['error']);
        }

        $currentUser = $this->currentUser();
        $organizerId = (int) $currentUser['id'];
        if ($this->isAdmin()) {
            $postedOrg = (int) $this->request->getPost('organizer_id');
            if ($postedOrg > 0) {
                $organizerId = $postedOrg;
            }
        }

        $eventModel = new EventModel();
        $name       = trim((string) $this->request->getPost('event_name'));
        $slugInput  = trim((string) $this->request->getPost('slug'));
        $slug       = $this->generateUniqueSlug($eventModel, $slugInput !== '' ? $slugInput : $name);

        $eventId = $eventModel->insert([
            'organizer_id' => $organizerId,
            'category_id'  => (int) $this->request->getPost('category_id'),
            'event_name'   => $name,
            'slug'         => $slug,
            'description'  => trim((string) $this->request->getPost('description')) ?: null,
            'poster'       => $posterResult['filename'],
            'event_date'   => (string) $this->request->getPost('event_date'),
            'start_time'   => (string) $this->request->getPost('start_time'),
            'end_time'     => (string) $this->request->getPost('end_time'),
            'venue'        => trim((string) $this->request->getPost('venue')),
            'address'      => trim((string) $this->request->getPost('address')) ?: null,
            'status'       => (string) $this->request->getPost('status'),
        ], true);

        if ($eventId === false) {
            return redirect()->back()->withInput()->with('errors', $eventModel->errors());
        }

        $this->syncEventOfficers((int) $eventId, (array) $this->request->getPost('officer_ids'));
        $this->logActivity('event.created', "Menambahkan acara #{$eventId} ({$name}).");

        return redirect()->to(site_url('admin/events'))
            ->with('success', 'Acara berhasil ditambahkan.');
    }

    public function edit(int $id): string|ResponseInterface
    {
        $eventModel = new EventModel();
        $event      = $eventModel->find($id);

        if ($event === null) {
            throw PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
        }

        if (! $this->canManageEvent($event)) {
            return $this->forbiddenResponse();
        }

        $officerRows = (new EventOfficerModel())->where('event_id', $id)->findAll();
        $assignedIds = array_map(static fn (array $r): int => (int) $r['officer_id'], $officerRows);

        return view('admin/events/form', [
            'pageTitle'          => 'Edit Acara — TIKETIN',
            'heading'            => 'Edit Acara',
            'activeMenu'         => 'events',
            'mode'               => 'edit',
            'event'              => $event,
            'categories'         => (new EventCategoryModel())->orderBy('id', 'ASC')->findAll(),
            'organizers'         => $this->isAdmin() ? $this->getUsersByRole('Event Organizer', true) : [],
            'officers'           => $this->getUsersByRole('Ticket Officer', false),
            'assignedOfficerIds' => $assignedIds,
        ]);
    }

    public function update(int $id): RedirectResponse|ResponseInterface
    {
        $eventModel = new EventModel();
        $event      = $eventModel->find($id);

        if ($event === null) {
            throw PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
        }

        if (! $this->canManageEvent($event)) {
            return $this->forbiddenResponse();
        }

        $rules = [
            'category_id' => 'required|is_natural_no_zero|is_not_unique[event_categories.id]',
            'event_name'  => 'required|min_length[3]|max_length[180]',
            'description' => 'permit_empty|string',
            'event_date'  => 'required|valid_date[Y-m-d]',
            'start_time'  => 'required',
            'end_time'    => 'required',
            'venue'       => 'required|min_length[2]|max_length[180]',
            'address'     => 'permit_empty|string',
            'status'      => 'required|in_list[draft,published,archived]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $posterResult = $this->handlePosterUpload();
        if ($posterResult['error'] !== null) {
            return redirect()->back()->withInput()->with('error', $posterResult['error']);
        }

        $name      = trim((string) $this->request->getPost('event_name'));
        $slugInput = trim((string) $this->request->getPost('slug'));
        $slug      = $this->generateUniqueSlug($eventModel, $slugInput !== '' ? $slugInput : $name, $id);

        $payload = [
            'category_id' => (int) $this->request->getPost('category_id'),
            'event_name'  => $name,
            'slug'        => $slug,
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'event_date'  => (string) $this->request->getPost('event_date'),
            'start_time'  => (string) $this->request->getPost('start_time'),
            'end_time'    => (string) $this->request->getPost('end_time'),
            'venue'       => trim((string) $this->request->getPost('venue')),
            'address'     => trim((string) $this->request->getPost('address')) ?: null,
            'status'      => (string) $this->request->getPost('status'),
        ];

        if ($this->isAdmin()) {
            $postedOrg = (int) $this->request->getPost('organizer_id');
            if ($postedOrg > 0) {
                $payload['organizer_id'] = $postedOrg;
            }
        }

        if ($posterResult['filename'] !== null) {
            $payload['poster'] = $posterResult['filename'];
            if (! empty($event['poster'])) {
                $oldPath = FCPATH . 'uploads/posters/' . basename((string) $event['poster']);
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
        } elseif ((string) $this->request->getPost('remove_poster') === '1' && ! empty($event['poster'])) {
            $payload['poster'] = null;
            $oldPath           = FCPATH . 'uploads/posters/' . basename((string) $event['poster']);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        $eventModel->skipValidation(true)->update($id, $payload);
        $this->syncEventOfficers($id, (array) $this->request->getPost('officer_ids'));
        $this->logActivity('event.updated', "Memperbarui acara #{$id} ({$name}).");

        return redirect()->to(site_url('admin/events'))
            ->with('success', 'Data acara berhasil diperbarui.');
    }

    public function delete(int $id): RedirectResponse|ResponseInterface
    {
        $eventModel = new EventModel();
        $event      = $eventModel->find($id);

        if ($event === null) {
            throw PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
        }

        if (! $this->canManageEvent($event)) {
            return $this->forbiddenResponse();
        }

        $eventModel->skipValidation(true)->update($id, ['status' => 'archived']);
        $eventModel->delete($id);
        $this->logActivity('event.deleted', "Mengarsipkan/menghapus acara #{$id} ({$event['event_name']}).");

        return redirect()->to(site_url('admin/events'))
            ->with('success', 'Acara berhasil diarsipkan dan dihapus.');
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
            'message' => 'Anda hanya dapat mengelola acara yang menjadi tanggung jawab Anda.',
        ]));
    }

    /**
     * Validasi ketat MIME & ekstensi poster, simpan dengan nama acak di public/uploads/posters/.
     *
     * @return array{filename: ?string, error: ?string}
     */
    private function handlePosterUpload(): array
    {
        $file = $this->request->getFile('poster');
        if (! $file instanceof UploadedFile || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['filename' => null, 'error' => null];
        }

        if (! $file->isValid() || $file->hasMoved()) {
            return ['filename' => null, 'error' => 'Gagal mengunggah file poster.'];
        }

        if ($file->getSize() > self::MAX_POSTER_BYTES) {
            return ['filename' => null, 'error' => 'Ukuran file poster maksimal 2 MB.'];
        }

        $mime = (string) $file->getMimeType();
        $ext  = strtolower((string) $file->guessExtension());
        $clientExt = strtolower((string) pathinfo($file->getClientName(), PATHINFO_EXTENSION));

        if (
            ! in_array($mime, self::ALLOWED_POSTER_MIMES, true)
            || ! in_array($ext, self::ALLOWED_POSTER_EXTS, true)
            || ($clientExt !== '' && ! in_array($clientExt, self::ALLOWED_POSTER_EXTS, true))
        ) {
            return ['filename' => null, 'error' => 'Format poster tidak valid. Hanya JPG, PNG, atau WEBP yang diperbolehkan.'];
        }

        $targetDir = FCPATH . 'uploads/posters';
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $newName = $file->getRandomName();
        $file->move($targetDir, $newName);

        return ['filename' => $newName, 'error' => null];
    }

    /**
     * @param list<mixed> $officerIds
     */
    private function syncEventOfficers(int $eventId, array $officerIds): void
    {
        $officerModel = new EventOfficerModel();
        $officerModel->where('event_id', $eventId)->delete();

        $cleanIds = array_values(array_unique(array_filter(
            array_map(static fn ($v): int => (int) $v, $officerIds),
            static fn (int $id): bool => $id > 0
        )));

        if ($cleanIds === []) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        foreach ($cleanIds as $oid) {
            $officerModel->insert([
                'event_id'    => $eventId,
                'officer_id'  => $oid,
                'assigned_at' => $now,
            ]);
        }
    }

    private function getUsersByRole(string $roleName, bool $includeAdmin): array
    {
        $roleModel = new RoleModel();
        $roleNames = [$roleName];
        if ($includeAdmin) {
            $roleNames[] = 'Super Admin';
        }

        $roles = $roleModel->whereIn('role_name', $roleNames)->findAll();
        $rids  = array_map(static fn (array $r): int => (int) $r['id'], $roles);
        if ($rids === []) {
            return [];
        }

        return (new UserModel())
            ->select('users.id, users.name, users.email, roles.role_name')
            ->join('roles', 'roles.id = users.role_id')
            ->whereIn('users.role_id', $rids)
            ->where('users.status', 'active')
            ->orderBy('users.name', 'ASC')
            ->findAll();
    }

    private function generateUniqueSlug(EventModel $model, string $baseSlug, ?int $ignoreId = null): string
    {
        $clean = url_title($baseSlug, '-', true) ?: 'event';
        $slug  = $clean;
        $i     = 2;

        while (true) {
            $query = $model->withDeleted()->where('slug', $slug);
            if ($ignoreId !== null) {
                $query->where('id !=', $ignoreId);
            }
            if ($query->first() === null) {
                return $slug;
            }
            $slug = $clean . '-' . $i;
            $i++;
        }
    }
}
