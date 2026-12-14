<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public static function normalizeRole(string $roleName): string
    {
        $normalized = strtolower(trim($roleName));

        return match ($normalized) {
            'super admin', 'superadmin', 'admin' => 'admin',
            'event organizer', 'organizer'       => 'organizer',
            'ticket officer', 'officer'          => 'officer',
            'customer'                           => 'customer',
            default                              => $normalized,
        };
    }

    /**
     * @param list<string> $allowedRoles
     */
    public static function isAuthorized(string $userRoleName, array $allowedRoles): bool
    {
        if ($allowedRoles === []) {
            return true;
        }

        $userSlug = self::normalizeRole($userRoleName);

        foreach ($allowedRoles as $role) {
            if ($userSlug === self::normalizeRole($role)) {
                return true;
            }
        }

        return false;
    }

    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (! $session->get('isLoggedIn')) {
            return redirect()->to(site_url('login'))
                ->with('error', 'Silakan masuk terlebih dahulu.');
        }

        $allowedRoles = is_array($arguments) ? $arguments : [];
        $userRoleName = (string) ($session->get('role_name') ?? $session->get('role_slug') ?? '');

        if (! self::isAuthorized($userRoleName, $allowedRoles)) {
            $response = service('response');
            $response->setStatusCode(403);

            if ($request->isAJAX()) {
                return $response->setJSON([
                    'status'  => 'error',
                    'message' => 'Akses ditolak. Anda tidak memiliki hak akses untuk fitur ini.',
                ]);
            }

            return $response->setBody(view('errors/html/error_403', [
                'message' => 'Anda tidak memiliki hak akses untuk membuka halaman ini.',
            ]));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
