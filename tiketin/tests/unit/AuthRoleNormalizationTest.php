<?php

namespace Tests\Unit;

use App\Controllers\AuthController;
use App\Filters\RoleFilter;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Lapis 1 (Ticket03): Unit test per-function untuk normalisasi role,
 * otorisasi RBAC, dan pembuatan/validasi token reset password.
 */
final class AuthRoleNormalizationTest extends CIUnitTestCase
{
    public function testRoleNormalizationMapsAllPrdRoles(): void
    {
        $this->assertSame('admin', RoleFilter::normalizeRole('Super Admin'));
        $this->assertSame('admin', RoleFilter::normalizeRole('  admin '));
        $this->assertSame('organizer', RoleFilter::normalizeRole('Event Organizer'));
        $this->assertSame('organizer', RoleFilter::normalizeRole('organizer'));
        $this->assertSame('officer', RoleFilter::normalizeRole('Ticket Officer'));
        $this->assertSame('customer', RoleFilter::normalizeRole('Customer'));
    }

    public function testIsAuthorizedRespectsSingleAndMultipleRoles(): void
    {
        $this->assertTrue(RoleFilter::isAuthorized('Super Admin', ['admin']));
        $this->assertTrue(RoleFilter::isAuthorized('Event Organizer', ['admin', 'organizer']));
        $this->assertFalse(RoleFilter::isAuthorized('Customer', ['admin']));
        $this->assertFalse(RoleFilter::isAuthorized('Ticket Officer', ['admin', 'organizer']));
        $this->assertTrue(RoleFilter::isAuthorized('Customer', []));
    }

    public function testResetTokenGenerationAndValidation(): void
    {
        $token = AuthController::generateResetToken(30);

        $this->assertSame(64, strlen($token['raw']));
        $this->assertSame(hash('sha256', $token['raw']), $token['hash']);

        $now = time();
        $this->assertTrue(AuthController::isResetTokenValid($token['hash'], $token['expires_at'], $token['raw'], $now));
        $this->assertFalse(AuthController::isResetTokenValid($token['hash'], $token['expires_at'], 'token-salah', $now));
        $this->assertFalse(AuthController::isResetTokenValid($token['hash'], $token['expires_at'], $token['raw'], $now + 3600));
        $this->assertFalse(AuthController::isResetTokenValid(null, $token['expires_at'], $token['raw'], $now));
    }
}
