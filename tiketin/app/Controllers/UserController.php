<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\UserModel;
use App\Validation\PhoneRules;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class UserController extends BaseController
{
    public function index(): string
    {
        $userModel = new UserModel();
        $roleModel = new RoleModel();

        $q      = trim((string) $this->request->getGet('q'));
        $roleId = trim((string) $this->request->getGet('role_id'));
        $status = trim((string) $this->request->getGet('status'));

        $builder = $userModel->select('users.*, roles.role_name')
            ->join('roles', 'roles.id = users.role_id');

        if ($q !== '') {
            $lower = strtolower($q);
            $builder->groupStart()
                ->where('LOWER(users.name) LIKE', '%' . $lower . '%')
                ->orWhere('LOWER(users.email) LIKE', '%' . $lower . '%')
                ->groupEnd();
        }

        if ($roleId !== '' && ctype_digit($roleId)) {
            $builder->where('users.role_id', (int) $roleId);
        }

        if (in_array($status, UserModel::STATUSES, true)) {
            $builder->where('users.status', $status);
        }

        return view('admin/users/index', [
            'pageTitle'  => 'Kelola Pengguna — TIKETIN Admin',
            'activeMenu' => 'users',
            'users'      => $builder->orderBy('users.id', 'DESC')->findAll(),
            'roles'      => $roleModel->orderBy('id', 'ASC')->findAll(),
            'filters'    => [
                'q'       => $q,
                'role_id' => $roleId,
                'status'  => $status,
            ],
        ]);
    }

    public function create(): string
    {
        $roleModel = new RoleModel();

        return view('admin/users/form', [
            'pageTitle'  => 'Tambah Pengguna — TIKETIN Admin',
            'activeMenu' => 'users',
            'mode'       => 'create',
            'userRecord' => null,
            'roles'      => $roleModel->orderBy('id', 'ASC')->findAll(),
        ]);
    }

    public function store(): RedirectResponse
    {
        $rules = [
            'role_id'  => 'required|is_natural_no_zero|is_not_unique[roles.id]',
            'name'     => 'required|min_length[2]|max_length[120]',
            'email'    => 'required|valid_email|max_length[150]|is_unique[users.email]',
            'phone'    => 'permit_empty|max_length[30]|valid_phone',
            'status'   => 'required|in_list[active,inactive]',
            'password' => 'required|min_length[8]|max_length[100]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email     = strtolower(trim((string) $this->request->getPost('email')));
        $userModel = new UserModel();
        $newId     = $userModel->insert([
            'role_id'  => (int) $this->request->getPost('role_id'),
            'name'     => trim((string) $this->request->getPost('name')),
            'email'    => $email,
            'phone'    => PhoneRules::normalize((string) $this->request->getPost('phone')),
            'status'   => (string) $this->request->getPost('status'),
            'password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
        ], true);

        if ($newId === false) {
            return redirect()->back()->withInput()->with('errors', $userModel->errors());
        }

        $this->logActivity('admin.user.created', "Admin menambahkan pengguna #{$newId} ({$email}).");

        return redirect()->to(site_url('admin/users'))
            ->with('success', 'Akun pengguna berhasil ditambahkan.');
    }

    public function edit(int $id): string
    {
        $userModel  = new UserModel();
        $roleModel  = new RoleModel();
        $userRecord = $userModel->find($id);

        if ($userRecord === null) {
            throw PageNotFoundException::forPageNotFound('Pengguna tidak ditemukan.');
        }

        return view('admin/users/form', [
            'pageTitle'  => 'Edit Pengguna — TIKETIN Admin',
            'activeMenu' => 'users',
            'mode'       => 'edit',
            'userRecord' => $userRecord,
            'roles'      => $roleModel->orderBy('id', 'ASC')->findAll(),
        ]);
    }

    public function update(int $id): RedirectResponse
    {
        $userModel  = new UserModel();
        $userRecord = $userModel->find($id);

        if ($userRecord === null) {
            throw PageNotFoundException::forPageNotFound('Pengguna tidak ditemukan.');
        }

        $rules = [
            'role_id'  => 'required|is_natural_no_zero|is_not_unique[roles.id]',
            'name'     => 'required|min_length[2]|max_length[120]',
            'email'    => "required|valid_email|max_length[150]|is_unique[users.email,id,{$id}]",
            'phone'    => 'permit_empty|max_length[30]|valid_phone',
            'status'   => 'required|in_list[active,inactive]',
            'password' => 'permit_empty|min_length[8]|max_length[100]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $currentUser = $this->currentUser();
        $newStatus   = (string) $this->request->getPost('status');
        if ($currentUser !== null && $currentUser['id'] === $id && $newStatus !== 'active') {
            return redirect()->back()->withInput()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $payload = [
            'role_id' => (int) $this->request->getPost('role_id'),
            'name'    => trim((string) $this->request->getPost('name')),
            'email'   => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'   => PhoneRules::normalize((string) $this->request->getPost('phone')),
            'status'  => $newStatus,
        ];

        $newPassword = (string) $this->request->getPost('password');
        if ($newPassword !== '') {
            $payload['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $userModel->skipValidation(true)->update($id, $payload);

        $this->logActivity('admin.user.updated', "Admin memperbarui pengguna #{$id} ({$payload['email']}).");

        return redirect()->to(site_url('admin/users'))
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function toggleStatus(int $id): RedirectResponse
    {
        $userModel  = new UserModel();
        $userRecord = $userModel->find($id);

        if ($userRecord === null) {
            throw PageNotFoundException::forPageNotFound('Pengguna tidak ditemukan.');
        }

        $currentUser = $this->currentUser();
        if ($currentUser !== null && $currentUser['id'] === $id) {
            return redirect()->to(site_url('admin/users'))
                ->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $nextStatus = $userRecord['status'] === 'active' ? 'inactive' : 'active';
        $userModel->skipValidation(true)->update($id, ['status' => $nextStatus]);

        $this->logActivity('admin.user.status_toggled', "Status pengguna #{$id} diubah menjadi {$nextStatus}.");

        return redirect()->to(site_url('admin/users'))
            ->with('success', 'Status akun ' . $userRecord['name'] . ' berhasil diubah menjadi ' . $nextStatus . '.');
    }

    public function delete(int $id): RedirectResponse
    {
        $userModel  = new UserModel();
        $userRecord = $userModel->find($id);

        if ($userRecord === null) {
            throw PageNotFoundException::forPageNotFound('Pengguna tidak ditemukan.');
        }

        $currentUser = $this->currentUser();
        if ($currentUser !== null && $currentUser['id'] === $id) {
            return redirect()->to(site_url('admin/users'))
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $userModel->delete($id);
        $this->logActivity('admin.user.deleted', "Admin menghapus (soft delete) pengguna #{$id} ({$userRecord['email']}).");

        return redirect()->to(site_url('admin/users'))
            ->with('success', 'Pengguna berhasil dihapus.');
    }

    public function settings(): string
    {
        $currentUser = $this->currentUser();
        $userModel   = new UserModel();

        return view('admin/settings/index', [
            'pageTitle'  => 'Pengaturan Aplikasi — TIKETIN Admin',
            'activeMenu' => 'settings',
            'adminUser'  => $userModel->findWithRoleById((int) $currentUser['id']),
            'appConfig'  => [
                'environment'    => ENVIRONMENT,
                'base_url'       => base_url(),
                'timezone'       => app_timezone(),
                'db_driver'      => env('database.default.DBDriver', 'Postgre'),
                'booking_expiry' => (int) env('BOOKING_EXPIRY_MINUTES', 15),
                'admin_fee'      => (int) env('BOOKING_ADMIN_FEE', 5000),
            ],
        ]);
    }

    public function updateSettings(): RedirectResponse
    {
        $currentUser = $this->currentUser();
        $userId      = (int) $currentUser['id'];

        $rules = [
            'name'         => 'required|min_length[2]|max_length[120]',
            'email'        => "required|valid_email|max_length[150]|is_unique[users.email,id,{$userId}]",
            'phone'        => 'permit_empty|max_length[30]|valid_phone',
            'new_password' => 'permit_empty|min_length[8]|max_length[100]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $payload = [
            'name'  => trim((string) $this->request->getPost('name')),
            'email' => strtolower(trim((string) $this->request->getPost('email'))),
            'phone' => PhoneRules::normalize((string) $this->request->getPost('phone')),
        ];

        $newPassword = (string) $this->request->getPost('new_password');
        if ($newPassword !== '') {
            $payload['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $userModel = new UserModel();
        $userModel->skipValidation(true)->update($userId, $payload);

        session()->set([
            'user_name'  => $payload['name'],
            'user_email' => $payload['email'],
        ]);

        $this->logActivity('admin.settings.updated', 'Super Admin memperbarui profil pengaturan.');

        return redirect()->to(site_url('admin/settings'))
            ->with('success', 'Profil & pengaturan admin berhasil disimpan.');
    }
}
