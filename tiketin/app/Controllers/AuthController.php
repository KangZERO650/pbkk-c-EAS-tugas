<?php

namespace App\Controllers;

use App\Filters\RoleFilter;
use App\Models\RoleModel;
use App\Models\UserModel;
use App\Validation\PhoneRules;
use CodeIgniter\HTTP\RedirectResponse;

class AuthController extends BaseController
{
    /**
     * Menghasilkan raw token acak beserta SHA-256 hash dan batas kedaluwarsa.
     *
     * @return array{raw: string, hash: string, expires_at: string}
     */
    public static function generateResetToken(int $ttlMinutes = 30): array
    {
        $raw = bin2hex(random_bytes(32));

        return [
            'raw'        => $raw,
            'hash'       => hash('sha256', $raw),
            'expires_at' => date('Y-m-d H:i:s', time() + ($ttlMinutes * 60)),
        ];
    }

    /**
     * Memverifikasi kecocokan token reset password (constant-time) dan masa berlakunya.
     */
    public static function isResetTokenValid(
        ?string $storedHash,
        ?string $expiresAt,
        string $providedToken,
        ?int $nowTs = null
    ): bool {
        if ($storedHash === null || $storedHash === '' || $expiresAt === null || $expiresAt === '' || $providedToken === '') {
            return false;
        }

        $providedHash = hash('sha256', $providedToken);
        if (! hash_equals($storedHash, $providedHash)) {
            return false;
        }

        $expiryTs = strtotime($expiresAt);
        if ($expiryTs === false) {
            return false;
        }

        return $expiryTs >= ($nowTs ?? time());
    }

    public function login(): string|RedirectResponse
    {
        $user = $this->currentUser();
        if ($user !== null) {
            return redirect()->to($this->dashboardUrlForRole($user['role_name']));
        }

        return view('auth/login', [
            'pageTitle' => 'Masuk — TIKETIN',
        ]);
    }

    public function processLogin(): RedirectResponse
    {
        $rules = [
            'email'    => 'required|valid_email',
            'password' => 'required',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');

        $userModel = new UserModel();
        $user      = $userModel->findWithRoleByEmail($email);

        if ($user === null || ! password_verify($password, (string) $user['password'])) {
            $this->logActivity('auth.login_failed', 'Percobaan login gagal untuk email: ' . $email, $user ? (int) $user['id'] : null);

            return redirect()->back()->withInput()->with('error', 'Email atau password tidak sesuai.');
        }

        if ($user['status'] !== 'active') {
            $this->logActivity('auth.login_blocked', 'Login ditolak karena akun nonaktif: ' . $email, (int) $user['id']);

            return redirect()->back()->withInput()->with('error', 'Akun Anda sedang dinonaktifkan. Hubungi administrator.');
        }

        $session     = session();
        $redirectUrl = $session->get('redirect_url');
        $session->regenerate(true);
        $session->set([
            'isLoggedIn' => true,
            'user_id'    => (int) $user['id'],
            'user_name'  => (string) $user['name'],
            'user_email' => (string) $user['email'],
            'role_id'    => (int) $user['role_id'],
            'role_name'  => (string) $user['role_name'],
            'role_slug'  => RoleFilter::normalizeRole((string) $user['role_name']),
        ]);
        $session->remove('redirect_url');

        $this->logActivity('auth.login', 'Pengguna berhasil masuk sebagai ' . $user['role_name'], (int) $user['id']);

        if (is_string($redirectUrl) && $redirectUrl !== '' && str_starts_with($redirectUrl, base_url())) {
            return redirect()->to($redirectUrl)->with('success', 'Selamat datang kembali, ' . $user['name'] . '!');
        }

        return redirect()->to($this->dashboardUrlForRole((string) $user['role_name']))
            ->with('success', 'Selamat datang kembali, ' . $user['name'] . '!');
    }

    public function register(): string|RedirectResponse
    {
        $user = $this->currentUser();
        if ($user !== null) {
            return redirect()->to($this->dashboardUrlForRole($user['role_name']));
        }

        return view('auth/register', [
            'pageTitle' => 'Daftar Akun — TIKETIN',
        ]);
    }

    public function processRegister(): RedirectResponse
    {
        $rules = [
            'name'             => 'required|min_length[2]|max_length[120]',
            'email'            => 'required|valid_email|max_length[150]|is_unique[users.email]',
            'phone'            => 'permit_empty|max_length[30]|valid_phone',
            'password'         => 'required|min_length[8]|max_length[100]',
            'password_confirm' => 'required|matches[password]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $roleModel    = new RoleModel();
        $customerRole = $roleModel->findByName('Customer');
        if ($customerRole === null) {
            return redirect()->back()->withInput()->with('error', 'Role Customer belum tersedia di sistem.');
        }

        $email     = strtolower(trim((string) $this->request->getPost('email')));
        $userModel = new UserModel();
        $userId    = $userModel->insert([
            'role_id'  => (int) $customerRole['id'],
            'name'     => trim((string) $this->request->getPost('name')),
            'email'    => $email,
            'phone'    => PhoneRules::normalize((string) $this->request->getPost('phone')),
            'password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'status'   => 'active',
        ], true);

        if ($userId === false) {
            return redirect()->back()->withInput()->with('errors', $userModel->errors());
        }

        $this->logActivity('auth.register', 'Registrasi akun customer baru: ' . $email, (int) $userId);

        return redirect()->to(site_url('login'))
            ->with('success', 'Registrasi berhasil! Silakan masuk menggunakan email dan password Anda.');
    }

    public function logout(): RedirectResponse
    {
        $user = $this->currentUser();
        if ($user !== null) {
            $this->logActivity('auth.logout', 'Pengguna keluar dari sesi.', $user['id']);
        }

        $session = session();
        $session->remove(['isLoggedIn', 'user_id', 'user_name', 'user_email', 'role_id', 'role_name', 'role_slug', 'redirect_url']);
        $session->destroy();

        return redirect()->to(site_url('login'))
            ->with('success', 'Anda telah berhasil keluar.');
    }

    public function forgotPassword(): string
    {
        return view('auth/forgot_password', [
            'pageTitle' => 'Lupa Password — TIKETIN',
        ]);
    }

    public function sendResetLink(): RedirectResponse
    {
        if (! $this->validate(['email' => 'required|valid_email'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email     = strtolower(trim((string) $this->request->getPost('email')));
        $userModel = new UserModel();
        $user      = $userModel->findWithRoleByEmail($email);

        $redirect = redirect()->to(site_url('forgot-password'))
            ->with('success', 'Jika email terdaftar dan aktif, tautan reset password telah dikirim.');

        if ($user !== null && $user['status'] === 'active') {
            $tokenData = self::generateResetToken(30);

            $userModel->skipValidation(true)->update((int) $user['id'], [
                'reset_token_hash'       => $tokenData['hash'],
                'reset_token_expires_at' => $tokenData['expires_at'],
            ]);

            $resetUrl = site_url('reset-password/' . $tokenData['raw']);
            $this->logActivity('auth.forgot_password', 'Permintaan reset password dibuat.', (int) $user['id']);

            // Upaya kirim email via SMTP jika dikonfigurasi; fallback aman di dev/testing
            $this->trySendResetEmail($email, (string) $user['name'], $resetUrl);

            if (ENVIRONMENT !== 'production') {
                $redirect->with('dev_reset_url', $resetUrl);
            }
        }

        return $redirect;
    }

    public function resetPassword(string $token): string|RedirectResponse
    {
        $user = $this->findUserByValidResetToken($token);
        if ($user === null) {
            return redirect()->to(site_url('forgot-password'))
                ->with('error', 'Tautan reset password tidak valid atau sudah kedaluwarsa.');
        }

        return view('auth/reset_password', [
            'pageTitle' => 'Reset Password — TIKETIN',
            'token'     => $token,
            'email'     => $user['email'],
        ]);
    }

    public function processResetPassword(): RedirectResponse
    {
        $rules = [
            'token'            => 'required|min_length[32]',
            'password'         => 'required|min_length[8]|max_length[100]',
            'password_confirm' => 'required|matches[password]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $token = (string) $this->request->getPost('token');
        $user  = $this->findUserByValidResetToken($token);

        if ($user === null) {
            return redirect()->to(site_url('forgot-password'))
                ->with('error', 'Token reset password tidak valid atau sudah kedaluwarsa.');
        }

        $userModel = new UserModel();
        $userModel->skipValidation(true)->update((int) $user['id'], [
            'password'               => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'reset_token_hash'       => null,
            'reset_token_expires_at' => null,
        ]);

        $this->logActivity('auth.password_reset', 'Password berhasil diperbarui melalui tautan reset.', (int) $user['id']);

        return redirect()->to(site_url('login'))
            ->with('success', 'Password berhasil diperbarui. Silakan masuk dengan password baru Anda.');
    }

    private function findUserByValidResetToken(string $rawToken): ?array
    {
        $hash      = hash('sha256', $rawToken);
        $userModel = new UserModel();
        $user      = $userModel->where('reset_token_hash', $hash)
            ->where('status', 'active')
            ->first();

        if ($user === null) {
            return null;
        }

        if (! self::isResetTokenValid($user['reset_token_hash'], $user['reset_token_expires_at'], $rawToken)) {
            return null;
        }

        return $user;
    }

    private function trySendResetEmail(string $toEmail, string $name, string $resetUrl): void
    {
        $smtpHost = env('email.SMTPHost', '');
        if ($smtpHost === '') {
            log_message('info', '[TIKETIN Dev] Password reset link for {email}: {url}', [
                'email' => $toEmail,
                'url'   => $resetUrl,
            ]);

            return;
        }

        try {
            $email = service('email');
            $email->setTo($toEmail);
            $email->setSubject('Reset Password Akun TIKETIN');
            $email->setMessage("Halo {$name},\n\nGunakan tautan berikut untuk mengatur ulang password akun TIKETIN Anda (berlaku 30 menit):\n{$resetUrl}\n\nAbaikan email ini jika Anda tidak meminta reset password.");
            $email->send();
        } catch (\Throwable $e) {
            log_message('warning', 'Gagal mengirim email reset password: ' . $e->getMessage());
        }
    }
}
