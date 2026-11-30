<?php

declare(strict_types=1);

namespace Tests\Integration\Auth;

use App\Core\Session\SessionStore;

final class LoginTest extends AuthTestCase
{
    public function testLoginPageRenders(): void
    {
        $response = $this->get('/login');

        $this->assertSame(200, $response->status());
        $this->assertStringContainsString('name="_token"', $response->content());
        $this->assertSame('no-store, private, max-age=0', $response->header('Cache-Control'));
    }

    public function testMemberLoginRegeneratesSessionAndRedirectsToMemberDashboard(): void
    {
        $this->createMember();
        $this->csrfToken();
        $sessionIdBefore = $this->container->make(SessionStore::class)->id();

        $response = $this->login('MEMBER@example.test');

        $this->assertRedirectsTo('/member/dashboard', $response);
        $this->assertNotSame($sessionIdBefore, $this->container->make(SessionStore::class)->id());
        $this->assertSame(200, $this->get('/member/dashboard')->status());
    }

    public function testAdminLoginRedirectsToAdminDashboard(): void
    {
        $this->createAdmin();

        $this->assertRedirectsTo('/admin/dashboard', $this->login('admin@example.test'));
        $this->assertSame(200, $this->get('/admin/dashboard')->status());
    }

    public function testFailureMessageIsIdenticalForUnknownEmailAndWrongPassword(): void
    {
        $this->createMember();

        $this->login('member@example.test', 'wrong-password');
        $wrongPasswordMessage = $this->flashError();

        $this->login('nobody@example.test', 'wrong-password');
        $unknownEmailMessage = $this->flashError();

        $this->assertSame(__('auth.failed'), $wrongPasswordMessage);
        $this->assertSame($wrongPasswordMessage, $unknownEmailMessage);
    }

    public function testThreeFailuresTriggerCooldownAndLoginWorksAfterThreeMinutes(): void
    {
        $clock = $this->freezeTime('2026-11-28 10:00:00');
        $this->createMember();

        $this->login('member@example.test', 'wrong-1');
        $this->login('member@example.test', 'wrong-2');
        $this->login('member@example.test', 'wrong-3');

        $this->assertSame(__('auth.account_cooldown', ['seconds' => 180]), $this->flashError());

        $this->login('member@example.test');
        $this->assertStringContainsString('detik', (string) $this->flashError());
        $this->assertSame(401, $this->get('/member/dashboard', ['Accept' => 'application/json'])->status());

        $clock->advance('+181 seconds');

        $this->assertRedirectsTo('/member/dashboard', $this->login('member@example.test'));
    }

    public function testUnknownEmailGetsTheSameCooldownAsExistingAccount(): void
    {
        $this->freezeTime('2026-11-28 10:00:00');

        $this->login('ghost@example.test', 'wrong-1');
        $this->login('ghost@example.test', 'wrong-2');
        $this->login('ghost@example.test', 'wrong-3');

        $this->assertSame(__('auth.account_cooldown', ['seconds' => 180]), $this->flashError());
    }

    public function testTenFailuresFromOneIpBlockEveryAccount(): void
    {
        $this->freezeTime('2026-11-28 10:00:00');
        $this->createMember();

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->login('target' . $attempt . '@example.test', 'wrong');
        }

        $response = $this->login('member@example.test');

        $this->assertSame(429, $response->status());
        $this->assertSame('900', $response->header('Retry-After'));
    }

    public function testDeactivatedAccountCannotLoginAndGetsGenericMessage(): void
    {
        $this->createMember('member@example.test', ['is_active' => 0]);

        $this->login('member@example.test');

        $this->assertSame(__('auth.failed'), $this->flashError());
        $this->assertSame(401, $this->get('/member/dashboard', ['Accept' => 'application/json'])->status());
    }

    public function testSuccessfulLoginResetsFailureCounter(): void
    {
        $userId = $this->createMember();

        $this->login('member@example.test', 'wrong');
        $this->login('member@example.test');

        $this->assertSame(0, (int) $this->db->table('users')->where('id', '=', $userId)->value('failed_login_count'));
        $this->assertNotNull($this->db->table('users')->where('id', '=', $userId)->value('last_login_at'));
    }

    public function testLoginAttemptsAreRecorded(): void
    {
        $this->createMember();

        $this->login('member@example.test', 'wrong');
        $this->login('member@example.test');

        $this->assertSame(2, $this->db->table('login_attempts')->where('email', '=', 'member@example.test')->count());
        $this->assertSame(1, $this->db->table('activity_logs')->where('action', '=', 'auth.login_failed')->count());
        $this->assertSame(1, $this->db->table('activity_logs')->where('action', '=', 'auth.login')->count());
    }

    public function testLoginRedirectsToIntendedPageOfTheRightArea(): void
    {
        $this->createMember();

        $this->get('/member/dashboard?from=email');

        $this->assertRedirectsTo('/member/dashboard?from=email', $this->login('member@example.test'));
    }

    public function testMemberIsNotRedirectedToIntendedAdminPage(): void
    {
        $this->createMember();

        $this->get('/admin/dashboard');

        $this->assertRedirectsTo('/member/dashboard', $this->login('member@example.test'));
    }
}
