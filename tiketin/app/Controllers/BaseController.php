<?php

namespace App\Controllers;

use App\Filters\RoleFilter;
use App\Models\ActivityLogModel;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController menyediakan helper autentikasi, RBAC, dan audit log bersama
 * bagi seluruh controller TIKETIN.
 */
abstract class BaseController extends Controller
{
    /**
     * @var list<string>
     */
    protected $helpers = ['form', 'url'];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    protected function currentUser(): ?array
    {
        $session = session();
        if (! $session->get('isLoggedIn') || ! $session->get('user_id')) {
            return null;
        }

        return [
            'id'        => (int) $session->get('user_id'),
            'name'      => (string) $session->get('user_name'),
            'email'     => (string) $session->get('user_email'),
            'role_id'   => (int) $session->get('role_id'),
            'role_name' => (string) $session->get('role_name'),
            'role_slug' => (string) $session->get('role_slug'),
        ];
    }

    protected function currentRoleSlug(): string
    {
        $user = $this->currentUser();

        return $user !== null ? RoleFilter::normalizeRole($user['role_name']) : '';
    }

    protected function isAdmin(): bool
    {
        return $this->currentRoleSlug() === 'admin';
    }

    protected function isOrganizer(): bool
    {
        return $this->currentRoleSlug() === 'organizer';
    }

    protected function dashboardUrlForRole(string $roleName): string
    {
        return match (RoleFilter::normalizeRole($roleName)) {
            'admin'     => site_url('admin/dashboard'),
            'organizer' => site_url('admin/dashboard'),
            'officer'   => site_url('officer/scanner'),
            default     => site_url('customer/dashboard'),
        };
    }

    protected function logActivity(string $activity, string $description = '', ?int $userId = null): void
    {
        try {
            $resolvedUserId = $userId ?? (session()->get('user_id') ? (int) session()->get('user_id') : null);
            $ip             = $this->request instanceof IncomingRequest ? $this->request->getIPAddress() : '127.0.0.1';
            (new ActivityLogModel())->record($resolvedUserId, $activity, $description, $ip);
        } catch (\Throwable $e) {
            log_message('error', 'Failed to record activity log: ' . $e->getMessage());
        }
    }
}
