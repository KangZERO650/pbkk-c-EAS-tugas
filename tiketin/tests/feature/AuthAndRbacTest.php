<?php

namespace Tests\Feature;

use App\Database\Seeds\DatabaseSeeder;
use App\Database\Seeds\DemoSeeder;
use App\Models\RoleModel;
use App\Models\UserModel;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Lapis 3 (Ticket03): Feature / HTTP integration test untuk alur registrasi,
 * login, logout, reset password, CSRF enforcement, RBAC 4 role, dan CRUD user Admin.
 */
final class AuthAndRbacTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    private function postWithCsrf(string $path, array $params = [], array $session = []): \CodeIgniter\Test\TestResponse
    {
        $security = service('security');
        $params[$security->getTokenName()] = $security->getHash();

        return $this->withHeaders([
            $security->getHeaderName() => $security->getHash(),
        ])->withSession($session)->post($path, $params);
    }

    public function testGuestIsRedirectedFromProtectedRoutes(): void
    {
        $resCustomer = $this->get('customer/dashboard');
        $resCustomer->assertRedirectTo(site_url('login'));

        $resAdmin = $this->get('admin/users');
        $resAdmin->assertRedirectTo(site_url('login'));
    }

    public function testPostWithoutCsrfTokenIsRejected(): void
    {
        $this->expectException(SecurityException::class);
        $this->post('auth/login', [
            'email'    => 'admin@tiketin.local',
            'password' => 'Admin123!',
        ]);
    }

    public function testCustomerRegisterLoginProfileAndRbacDenial(): void
    {
        // 1. Registrasi customer baru
        $reg = $this->postWithCsrf('auth/register', [
            'name'             => 'Rina Kusuma',
            'email'            => 'rina@tiketin.local',
            'phone'            => '081234567890',
            'password'         => 'Password123!',
            'password_confirm' => 'Password123!',
        ]);
        $reg->assertRedirectTo(site_url('login'));

        $userModel = new UserModel();
        $rina      = $userModel->findWithRoleByEmail('rina@tiketin.local');
        $this->assertNotNull($rina);
        $this->assertSame('Customer', $rina['role_name']);
        $this->assertTrue(password_verify('Password123!', $rina['password']));

        // 2. Login password salah ditolak
        $badLogin = $this->postWithCsrf('auth/login', [
            'email'    => 'rina@tiketin.local',
            'password' => 'SalahPassword!',
        ]);
        $badLogin->assertRedirect();
        $this->assertNull(session()->get('isLoggedIn'));

        // 3. Login valid berhasil masuk dashboard customer
        $goodLogin = $this->postWithCsrf('auth/login', [
            'email'    => 'rina@tiketin.local',
            'password' => 'Password123!',
        ]);
        $goodLogin->assertRedirectTo(site_url('customer/dashboard'));

        $customerSession = [
            'isLoggedIn' => true,
            'user_id'    => (int) $rina['id'],
            'user_name'  => $rina['name'],
            'user_email' => $rina['email'],
            'role_id'    => (int) $rina['role_id'],
            'role_name'  => 'Customer',
            'role_slug'  => 'customer',
        ];

        $dash = $this->withSession($customerSession)->get('customer/dashboard');
        $dash->assertStatus(200);
        $dash->assertSee('Rina Kusuma');

        // 4. Customer ditolak (403) saat mencoba akses panel Super Admin
        $forbidden = $this->withSession($customerSession)->get('admin/users');
        $forbidden->assertStatus(403);
    }

    public function testOrganizerAndOfficerAreBlockedFromAdminUsers(): void
    {
        $this->seed(DemoSeeder::class);
        $userModel = new UserModel();

        foreach (['organizer@tiketin.local' => 'organizer', 'officer@tiketin.local' => 'officer'] as $email => $slug) {
            $u = $userModel->findWithRoleByEmail($email);
            $res = $this->withSession([
                'isLoggedIn' => true,
                'user_id'    => (int) $u['id'],
                'user_name'  => $u['name'],
                'user_email' => $u['email'],
                'role_id'    => (int) $u['role_id'],
                'role_name'  => $u['role_name'],
                'role_slug'  => $slug,
            ])->get('admin/users');

            $res->assertStatus(403);
        }
    }

    public function testSuperAdminManagesUsersDeactivatesAccountAndBlocksLogin(): void
    {
        $userModel = new UserModel();
        $roleModel = new RoleModel();
        $admin     = $userModel->findWithRoleByEmail('admin@tiketin.local');
        $orgRole   = $roleModel->findByName('Event Organizer');

        $adminSession = [
            'isLoggedIn' => true,
            'user_id'    => (int) $admin['id'],
            'user_name'  => $admin['name'],
            'user_email' => $admin['email'],
            'role_id'    => (int) $admin['role_id'],
            'role_name'  => 'Super Admin',
            'role_slug'  => 'admin',
        ];

        // 1. Admin akses daftar pengguna
        $list = $this->withSession($adminSession)->get('admin/users');
        $list->assertStatus(200);
        $list->assertSee('admin@tiketin.local');

        // 2. Admin tambah user Organizer baru
        $create = $this->postWithCsrf('admin/users', [
            'role_id'  => $orgRole['id'],
            'name'     => 'Panitia Baru',
            'email'    => 'panitia@tiketin.local',
            'phone'    => '0819999999',
            'status'   => 'active',
            'password' => 'Panitia123!',
        ], $adminSession);
        $create->assertRedirectTo(site_url('admin/users'));

        $created = $userModel->findWithRoleByEmail('panitia@tiketin.local');
        $this->assertNotNull($created);
        $this->assertSame('active', $created['status']);

        // 3. Admin nonaktifkan akun tersebut
        $toggle = $this->postWithCsrf('admin/users/' . $created['id'] . '/toggle-status', [], $adminSession);
        $toggle->assertRedirectTo(site_url('admin/users'));
        $this->assertSame('inactive', $userModel->find((int) $created['id'])['status']);

        // 4. Admin logout terlebih dahulu untuk membersihkan sesi
        $logout = $this->postWithCsrf('logout', [], $adminSession);
        $logout->assertRedirectTo(site_url('login'));
        $this->assertNull(session()->get('isLoggedIn'));

        // 5. Akun nonaktif tidak dapat login
        $loginInactive = $this->postWithCsrf('auth/login', [
            'email'    => 'panitia@tiketin.local',
            'password' => 'Panitia123!',
        ]);
        $loginInactive->assertRedirect();
        $this->assertNull(session()->get('isLoggedIn'));
        $this->assertStringContainsString('dinonaktifkan', (string) session()->getFlashdata('error'));
    }

    public function testForgotAndResetPasswordEndToEndFlow(): void
    {
        $userModel = new UserModel();
        $admin     = $userModel->findWithRoleByEmail('admin@tiketin.local');

        $forgot = $this->postWithCsrf('forgot-password', [
            'email' => 'admin@tiketin.local',
        ]);
        $forgot->assertRedirectTo(site_url('forgot-password'));

        $devUrl = (string) session()->getFlashdata('dev_reset_url');
        $this->assertNotEmpty($devUrl);
        $token = basename($devUrl);

        $form = $this->get('reset-password/' . $token);
        $form->assertStatus(200);
        $form->assertSee('Atur Password Baru');

        $reset = $this->postWithCsrf('reset-password', [
            'token'            => $token,
            'password'         => 'NewAdminPass789!',
            'password_confirm' => 'NewAdminPass789!',
        ]);
        $reset->assertRedirectTo(site_url('login'));

        $updatedAdmin = $userModel->find((int) $admin['id']);
        $this->assertTrue(password_verify('NewAdminPass789!', $updatedAdmin['password']));
        $this->assertNull($updatedAdmin['reset_token_hash']);
    }

    public function testPhoneValidationAcrossRegisterProfileAndAdminEndpoints(): void
    {
        $userModel = new UserModel();
        $roleModel = new RoleModel();
        $admin     = $userModel->findWithRoleByEmail('admin@tiketin.local');
        $orgRole   = $roleModel->findByName('Event Organizer');

        // 1. POST /auth/register menolak nomor telepon tidak valid
        $badReg = $this->postWithCsrf('auth/register', [
            'name'             => 'Dina Invalid',
            'email'            => 'dina.invalid@tiketin.local',
            'phone'            => '02112345678',
            'password'         => 'Password123!',
            'password_confirm' => 'Password123!',
        ]);
        $badReg->assertRedirect();
        $this->assertArrayHasKey('phone', (array) session()->getFlashdata('errors'));
        $this->assertNull($userModel->findWithRoleByEmail('dina.invalid@tiketin.local'));

        // 2. POST /auth/register menerima format internasional valid (+62 81234567890)
        $goodReg = $this->postWithCsrf('auth/register', [
            'name'             => 'Dina Valid',
            'email'            => 'dina.valid@tiketin.local',
            'phone'            => '+62 81234567890',
            'password'         => 'Password123!',
            'password_confirm' => 'Password123!',
        ]);
        $goodReg->assertRedirectTo(site_url('login'));

        $dina = $userModel->findWithRoleByEmail('dina.valid@tiketin.local');
        $this->assertNotNull($dina);
        $this->assertSame('+62 81234567890', $dina['phone']);

        $customerSession = [
            'isLoggedIn' => true,
            'user_id'    => (int) $dina['id'],
            'user_name'  => $dina['name'],
            'user_email' => $dina['email'],
            'role_id'    => (int) $dina['role_id'],
            'role_name'  => 'Customer',
            'role_slug'  => 'customer',
        ];

        // 3. POST /customer/profile menolak format salah & menerima format 08yyyy valid
        $badProf = $this->postWithCsrf('customer/profile', [
            'name'  => 'Dina Valid',
            'email' => 'dina.valid@tiketin.local',
            'phone' => '628123456789',
        ], $customerSession);
        $badProf->assertRedirect();
        $this->assertArrayHasKey('phone', (array) session()->getFlashdata('errors'));
        $this->assertSame('+62 81234567890', $userModel->find((int) $dina['id'])['phone']);

        $goodProf = $this->postWithCsrf('customer/profile', [
            'name'  => 'Dina Valid',
            'email' => 'dina.valid@tiketin.local',
            'phone' => '081298765432',
        ], $customerSession);
        $goodProf->assertRedirectTo(site_url('customer/profile'));
        $this->assertSame('081298765432', $userModel->find((int) $dina['id'])['phone']);

        $adminSession = [
            'isLoggedIn' => true,
            'user_id'    => (int) $admin['id'],
            'user_name'  => $admin['name'],
            'user_email' => $admin['email'],
            'role_id'    => (int) $admin['role_id'],
            'role_name'  => 'Super Admin',
            'role_slug'  => 'admin',
        ];

        // 4. POST /admin/users menolak format tanpa spasi & menerima format internasional valid
        $badAdminCreate = $this->postWithCsrf('admin/users', [
            'role_id'  => $orgRole['id'],
            'name'     => 'Panitia Telepon',
            'email'    => 'panitia.phone@tiketin.local',
            'phone'    => '+628123456789',
            'status'   => 'active',
            'password' => 'Panitia123!',
        ], $adminSession);
        $badAdminCreate->assertRedirect();
        $this->assertArrayHasKey('phone', (array) session()->getFlashdata('errors'));
        $this->assertNull($userModel->findWithRoleByEmail('panitia.phone@tiketin.local'));

        $goodAdminCreate = $this->postWithCsrf('admin/users', [
            'role_id'  => $orgRole['id'],
            'name'     => 'Panitia Telepon',
            'email'    => 'panitia.phone@tiketin.local',
            'phone'    => '+81 9012345678',
            'status'   => 'active',
            'password' => 'Panitia123!',
        ], $adminSession);
        $goodAdminCreate->assertRedirectTo(site_url('admin/users'));

        $panitia = $userModel->findWithRoleByEmail('panitia.phone@tiketin.local');
        $this->assertNotNull($panitia);
        $this->assertSame('+81 9012345678', $panitia['phone']);

        // 5. POST /admin/users/{id} menolak 0 pasca kode negara & menerima format +1 valid
        $badAdminUpdate = $this->postWithCsrf('admin/users/' . $panitia['id'], [
            'role_id' => $orgRole['id'],
            'name'    => 'Panitia Telepon',
            'email'   => 'panitia.phone@tiketin.local',
            'phone'   => '+62 08123456789',
            'status'  => 'active',
        ], $adminSession);
        $badAdminUpdate->assertRedirect();
        $this->assertArrayHasKey('phone', (array) session()->getFlashdata('errors'));
        $this->assertSame('+81 9012345678', $userModel->find((int) $panitia['id'])['phone']);

        $goodAdminUpdate = $this->postWithCsrf('admin/users/' . $panitia['id'], [
            'role_id' => $orgRole['id'],
            'name'    => 'Panitia Telepon',
            'email'   => 'panitia.phone@tiketin.local',
            'phone'   => '+1 4155550132',
            'status'  => 'active',
        ], $adminSession);
        $goodAdminUpdate->assertRedirectTo(site_url('admin/users'));
        $this->assertSame('+1 4155550132', $userModel->find((int) $panitia['id'])['phone']);

        // 6. POST /admin/settings menolak format salah & menerima format valid
        $badSettings = $this->postWithCsrf('admin/settings', [
            'name'  => $admin['name'],
            'email' => $admin['email'],
            'phone' => '0812-3456-7890',
        ], $adminSession);
        $badSettings->assertRedirect();
        $this->assertArrayHasKey('phone', (array) session()->getFlashdata('errors'));

        $goodSettings = $this->postWithCsrf('admin/settings', [
            'name'  => $admin['name'],
            'email' => $admin['email'],
            'phone' => '+62 81122334455',
        ], $adminSession);
        $goodSettings->assertRedirectTo(site_url('admin/settings'));
        $this->assertSame('+62 81122334455', $userModel->find((int) $admin['id'])['phone']);
    }
}
