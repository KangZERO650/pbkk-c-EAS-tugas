<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (! $session->get('isLoggedIn') || ! $session->get('user_id')) {
            if (strtolower($request->getMethod()) === 'get') {
                $session->set('redirect_url', current_url());
            }

            return redirect()->to(site_url('login'))
                ->with('error', 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.');
        }

        // Pastikan akun masih aktif di database (antisipasi penonaktifan oleh Super Admin)
        $userModel = new UserModel();
        $user      = $userModel->find((int) $session->get('user_id'));

        if ($user === null || $user['status'] !== 'active') {
            $session->remove(['isLoggedIn', 'user_id', 'user_name', 'user_email', 'role_id', 'role_name', 'role_slug', 'redirect_url']);
            $session->destroy();

            return redirect()->to(site_url('login'))
                ->with('error', 'Akun Anda tidak aktif atau telah dinonaktifkan. Hubungi administrator.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
