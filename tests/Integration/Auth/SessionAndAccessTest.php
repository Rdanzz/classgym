<?php

declare(strict_types=1);

namespace Tests\Integration\Auth;

final class SessionAndAccessTest extends AuthTestCase
{
    public function testGuestIsRedirectedToLogin(): void
    {
        $this->assertRedirectsTo('/login', $this->get('/member/dashboard'));
        $this->assertRedirectsTo('/login', $this->get('/admin/dashboard'));
    }

    public function testMemberCannotOpenAdminArea(): void
    {
        $this->createMember();
        $this->login('member@example.test');

        $this->assertSame(403, $this->get('/admin/dashboard')->status());
    }

    public function testAdminCannotOpenMemberArea(): void
    {
        $this->createAdmin();
        $this->login('admin@example.test');

        $this->assertSame(403, $this->get('/member/dashboard')->status());
    }

    public function testLogoutIsNotAvailableThroughGet(): void
    {
        $this->createMember();
        $this->login('member@example.test');

        $this->assertSame(405, $this->get('/logout')->status());
        $this->assertSame(200, $this->get('/member/dashboard')->status());
    }

    public function testLogoutEndsTheSession(): void
    {
        $this->createMember();
        $this->login('member@example.test');

        $this->assertRedirectsTo('/', $this->postWithToken('/logout'));
        $this->assertRedirectsTo('/login', $this->get('/member/dashboard'));
    }

    public function testMemberSessionExpiresAfterSixtyIdleMinutes(): void
    {
        $clock = $this->freezeTime('2026-11-28 10:00:00');
        $this->createMember();
        $this->login('member@example.test');

        $clock->advance('+59 minutes');
        $this->assertSame(200, $this->get('/member/dashboard')->status());

        $clock->advance('+61 minutes');
        $this->assertRedirectsTo('/login', $this->get('/member/dashboard'));
    }

    public function testAdminSessionExpiresAfterThirtyIdleMinutes(): void
    {
        $clock = $this->freezeTime('2026-11-28 10:00:00');
        $this->createAdmin();
        $this->login('admin@example.test');

        $clock->advance('+29 minutes');
        $this->assertSame(200, $this->get('/admin/dashboard')->status());

        $clock->advance('+31 minutes');
        $this->assertRedirectsTo('/login', $this->get('/admin/dashboard'));
    }

    public function testSessionExpiresAfterTwelveHoursEvenWhenActive(): void
    {
        $clock = $this->freezeTime('2026-11-28 06:00:00');
        $this->createMember();
        $this->login('member@example.test');

        for ($hour = 1; $hour <= 13; $hour++) {
            $clock->advance('+55 minutes');
            $this->assertSame(200, $this->get('/member/dashboard')->status(), 'Request ' . $hour);
        }

        $clock->advance('+50 minutes');
        $this->assertRedirectsTo('/login', $this->get('/member/dashboard'));
    }

    public function testChangingAuthVersionEndsExistingSessions(): void
    {
        $userId = $this->createMember();
        $this->login('member@example.test');

        $this->db->execute('UPDATE users SET auth_version = auth_version + 1 WHERE id = ?', [$userId]);

        $this->assertRedirectsTo('/login', $this->get('/member/dashboard'));
    }

    public function testDeactivatingAccountEndsExistingSessions(): void
    {
        $userId = $this->createMember();
        $this->login('member@example.test');

        $this->db->table('users')->where('id', '=', $userId)->update(['is_active' => 0]);

        $this->assertRedirectsTo('/login', $this->get('/member/dashboard'));
    }

    public function testVerifiedMiddlewareBlocksUnverifiedMembers(): void
    {
        $this->router()->get('/verified-only', static fn (): string => 'secret')->middleware(['auth', 'verified']);
        $this->createMember('member@example.test', ['email_verified_at' => null]);
        $this->login('member@example.test');

        $this->assertRedirectsTo('/member/dashboard', $this->get('/verified-only'));
    }

    public function testVerifiedMiddlewareAllowsVerifiedMembers(): void
    {
        $this->router()->get('/verified-only', static fn (): string => 'secret')->middleware(['auth', 'verified']);
        $this->createMember();
        $this->login('member@example.test');

        $this->assertSame('secret', $this->get('/verified-only')->content());
    }
}
