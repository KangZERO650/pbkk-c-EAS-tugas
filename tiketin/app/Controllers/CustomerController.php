<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\BookingModel;
use App\Models\ETicketModel;
use App\Models\UserModel;
use App\Validation\PhoneRules;
use CodeIgniter\HTTP\RedirectResponse;

class CustomerController extends BaseController
{
    public function index(): string
    {
        $currentUser = $this->currentUser();
        $userId      = (int) $currentUser['id'];

        $bookingModel = new BookingModel();
        $eTicketModel = new ETicketModel();
        $activityModel = new ActivityLogModel();

        $totalBookings = $bookingModel->where('user_id', $userId)->countAllResults();
        $paidBookings  = $bookingModel->where('user_id', $userId)->where('status', 'Paid')->countAllResults();
        $pendingBookings = $bookingModel->where('user_id', $userId)->where('status', 'Pending')->countAllResults();

        $validTickets = $eTicketModel->select('e_tickets.id')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->where('bookings.user_id', $userId)
            ->where('e_tickets.status', 'Valid')
            ->countAllResults();

        $recentBookings = $bookingModel->select('bookings.*, events.event_name, events.event_date')
            ->join('events', 'events.id = bookings.event_id')
            ->where('bookings.user_id', $userId)
            ->orderBy('bookings.id', 'DESC')
            ->findAll(5);

        $recentActivities = $activityModel->where('user_id', $userId)
            ->orderBy('id', 'DESC')
            ->findAll(6);

        return view('customer/dashboard', [
            'pageTitle'        => 'Dashboard Customer — TIKETIN',
            'user'             => $currentUser,
            'stats'            => [
                'total_bookings'   => $totalBookings,
                'paid_bookings'    => $paidBookings,
                'pending_bookings' => $pendingBookings,
                'valid_tickets'    => $validTickets,
            ],
            'recentBookings'   => $recentBookings,
            'recentActivities' => $recentActivities,
        ]);
    }

    public function profile(): string
    {
        $currentUser   = $this->currentUser();
        $userId        = (int) $currentUser['id'];
        $userModel     = new UserModel();
        $activityModel = new ActivityLogModel();

        return view('customer/profile', [
            'pageTitle'  => 'Profil Akun — TIKETIN',
            'profile'    => $userModel->findWithRoleById($userId),
            'activities' => $activityModel->where('user_id', $userId)->orderBy('id', 'DESC')->findAll(10),
        ]);
    }

    public function updateProfile(): RedirectResponse
    {
        $currentUser = $this->currentUser();
        $userId      = (int) $currentUser['id'];

        $rules = [
            'name'  => 'required|min_length[2]|max_length[120]',
            'email' => "required|valid_email|max_length[150]|is_unique[users.email,id,{$userId}]",
            'phone' => 'permit_empty|max_length[30]|valid_phone',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $name  = trim((string) $this->request->getPost('name'));
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $phone = PhoneRules::normalize((string) $this->request->getPost('phone'));

        $userModel = new UserModel();
        $userModel->skipValidation(true)->update($userId, [
            'name'  => $name,
            'email' => $email,
            'phone' => $phone,
        ]);

        session()->set([
            'user_name'  => $name,
            'user_email' => $email,
        ]);

        $this->logActivity('profile.updated', 'Pengguna memperbarui data profil.', $userId);

        return redirect()->to(site_url('customer/profile'))
            ->with('success', 'Data profil berhasil diperbarui.');
    }

    public function updatePassword(): RedirectResponse
    {
        $currentUser = $this->currentUser();
        $userId      = (int) $currentUser['id'];

        $rules = [
            'current_password'     => 'required',
            'new_password'         => 'required|min_length[8]|max_length[100]',
            'new_password_confirm' => 'required|matches[new_password]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $userModel = new UserModel();
        $user      = $userModel->find($userId);

        if ($user === null || ! password_verify((string) $this->request->getPost('current_password'), (string) $user['password'])) {
            return redirect()->back()->with('error', 'Password saat ini tidak sesuai.');
        }

        $userModel->skipValidation(true)->update($userId, [
            'password' => password_hash((string) $this->request->getPost('new_password'), PASSWORD_DEFAULT),
        ]);

        $this->logActivity('profile.password_changed', 'Pengguna mengubah password akun.', $userId);

        return redirect()->to(site_url('customer/profile'))
            ->with('success', 'Password berhasil diubah.');
    }
}
