<?php

declare(strict_types=1);

namespace Tests\Integration\Admin;

use App\Exceptions\BusinessRuleException;
use App\Services\Auth\AdminUserService;

final class AdminUserTest extends AdminTestCase
{
    public function testAdminCanCreateAnotherAdmin(): void
    {
        $response = $this->postWithToken('/admin/admins', [
            'name' => 'Dewi Pratiwi',
            'email' => 'Dewi@HihuGym.test',
            'password' => 'very-strong-pass',
            'password_confirmation' => 'very-strong-pass',
        ]);

        $this->assertRedirectsTo('/admin/admins', $response);
        $admin = $this->db->table('users')->where('email', '=', 'dewi@hihugym.test')->first();

        $this->assertSame('admin', $admin['role']);
        $this->assertNotNull($admin['email_verified_at']);
        $this->assertTrue(password_verify('very-strong-pass', $admin['password_hash']));
    }

    public function testAdminPasswordNeedsTwelveCharacters(): void
    {
        $this->postWithToken('/admin/admins', ['name' => 'Short Pass', 'email' => 'short@hihugym.test', 'password' => 'elevenchars', 'password_confirmation' => 'elevenchars']);

        $this->assertArrayHasKey('password', $this->flashErrors());
    }

    public function testAdminCannotDeactivateSelf(): void
    {
        $this->get('/admin/admins');
        $this->postWithToken('/admin/admins/' . $this->adminId . '/deactivate', ['reason' => 'Mencoba menonaktifkan diri sendiri.']);

        $this->assertSame(__('admin.admins.cannot_deactivate_self'), $this->flashMessage('error'));
        $this->assertSame(1, (int) $this->db->table('users')->where('id', '=', $this->adminId)->value('is_active'));
    }

    public function testDeactivationRequiresReason(): void
    {
        $otherId = $this->createAdmin('other@example.test');

        $this->postWithToken('/admin/admins/' . $otherId . '/deactivate', ['reason' => 'pendek']);

        $this->assertArrayHasKey('reason', $this->flashErrors());
        $this->assertSame(1, (int) $this->db->table('users')->where('id', '=', $otherId)->value('is_active'));
    }

    public function testDeactivatedAdminLosesAccessImmediately(): void
    {
        $otherId = $this->createAdmin('other@example.test');

        $this->postWithToken('/admin/admins/' . $otherId . '/deactivate', ['reason' => 'Tidak lagi bertugas sebagai staf.']);

        $other = $this->db->table('users')->where('id', '=', $otherId)->first();
        $this->assertSame(0, (int) $other['is_active']);
        $this->assertSame('Tidak lagi bertugas sebagai staf.', $other['deactivation_reason']);
        $this->assertSame(2, (int) $other['auth_version']);

        $this->postWithToken('/logout');
        $this->login('other@example.test');
        $this->assertSame(__('auth.failed'), $this->flashError());

        $this->login('admin@example.test');
        $this->postWithToken('/admin/admins/' . $otherId . '/activate');
        $this->assertSame(1, (int) $this->db->table('users')->where('id', '=', $otherId)->value('is_active'));
    }

    public function testLastActiveAdminCannotBeDeactivated(): void
    {
        $memberId = $this->createMember();

        $this->expectException(BusinessRuleException::class);

        $this->container->make(AdminUserService::class)->deactivate($this->adminId, $memberId, 'Tidak boleh tanpa admin aktif.');
    }

    public function testResettingAnotherAdminPasswordEndsTheirSessions(): void
    {
        $otherId = $this->createAdmin('other@example.test');

        $this->postWithToken('/admin/admins/' . $otherId . '/reset-password', ['password' => 'brand-new-admin-pass', 'password_confirmation' => 'brand-new-admin-pass']);

        $other = $this->db->table('users')->where('id', '=', $otherId)->first();
        $this->assertTrue(password_verify('brand-new-admin-pass', $other['password_hash']));
        $this->assertSame(2, (int) $other['auth_version']);
        $this->assertCount(1, $this->mailer()->sentTo('other@example.test'));
    }

    public function testAdminCannotResetOwnPasswordThroughAdminList(): void
    {
        $this->get('/admin/admins');
        $this->postWithToken('/admin/admins/' . $this->adminId . '/reset-password', ['password' => 'brand-new-admin-pass', 'password_confirmation' => 'brand-new-admin-pass']);

        $this->assertSame(__('admin.admins.use_account_page'), $this->flashMessage('error'));
    }

    public function testAdminActionsCannotTargetMembers(): void
    {
        $memberId = $this->createMember();

        $this->assertSame(404, $this->postWithToken('/admin/admins/' . $memberId . '/reset-password', ['password' => 'brand-new-admin-pass', 'password_confirmation' => 'brand-new-admin-pass'])->status());
    }

    public function testAdminCanChangeOwnPasswordAndStayLoggedIn(): void
    {
        $this->postWithToken('/admin/account/password', ['current_password' => self::PASSWORD, 'password' => 'another-admin-pass', 'password_confirmation' => 'another-admin-pass']);

        $this->assertSame(200, $this->get('/admin/dashboard')->status());
        $this->assertTrue(password_verify('another-admin-pass', (string) $this->db->table('users')->where('id', '=', $this->adminId)->value('password_hash')));
    }
}
