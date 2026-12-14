<?php

namespace Tests\Database;

use App\Controllers\AuthController;
use App\Database\Seeds\DatabaseSeeder;
use App\Models\ActivityLogModel;
use App\Models\RoleModel;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * Lapis 2 (Ticket03): Database integration test untuk autentikasi user,
 * token reset password, status aktif/nonaktif, soft delete, dan audit activity_logs.
 */
final class AuthUserFlowTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    public function testUserPasswordHashResetTokenAndActivityLogPersistence(): void
    {
        $roleModel     = new RoleModel();
        $userModel     = new UserModel();
        $activityModel = new ActivityLogModel();

        $customerRole = $roleModel->findByName('Customer');
        $this->assertNotNull($customerRole);

        $userId = (int) $userModel->insert([
            'role_id'  => $customerRole['id'],
            'name'     => 'Dina Rahma',
            'email'    => 'dina@tiketin.local',
            'password' => password_hash('InitialPass123!', PASSWORD_DEFAULT),
            'status'   => 'active',
        ], true);

        $fetched = $userModel->findWithRoleByEmail('DINA@TIKETIN.LOCAL');
        $this->assertNotNull($fetched);
        $this->assertSame('Customer', $fetched['role_name']);
        $this->assertTrue(password_verify('InitialPass123!', $fetched['password']));

        // Simpan token reset password ter-hash
        $token = AuthController::generateResetToken(30);
        $userModel->skipValidation(true)->update($userId, [
            'reset_token_hash'       => $token['hash'],
            'reset_token_expires_at' => $token['expires_at'],
        ]);

        $withToken = $userModel->find($userId);
        $this->assertTrue(AuthController::isResetTokenValid(
            $withToken['reset_token_hash'],
            $withToken['reset_token_expires_at'],
            $token['raw']
        ));

        // Reset password dan invalidasi token
        $userModel->skipValidation(true)->update($userId, [
            'password'               => password_hash('NewSecurePass456!', PASSWORD_DEFAULT),
            'reset_token_hash'       => null,
            'reset_token_expires_at' => null,
        ]);

        $updated = $userModel->find($userId);
        $this->assertTrue(password_verify('NewSecurePass456!', $updated['password']));
        $this->assertNull($updated['reset_token_hash']);

        // Deaktivasi & audit log
        $userModel->skipValidation(true)->update($userId, ['status' => 'inactive']);
        $this->assertSame('inactive', $userModel->find($userId)['status']);

        $logId = $activityModel->record($userId, 'admin.user.status_toggled', 'Nonaktifkan akun Dina', '127.0.0.1');
        $this->assertGreaterThan(0, $logId);

        // Soft delete menyembunyikan dari query aktif
        $userModel->delete($userId);
        $this->assertNull($userModel->find($userId));
        $this->assertNotNull($userModel->withDeleted()->find($userId));
    }
}
