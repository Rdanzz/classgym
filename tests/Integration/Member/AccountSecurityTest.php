<?php

declare(strict_types=1);

namespace Tests\Integration\Member;

use Tests\Integration\Auth\AuthTestCase;

final class AccountSecurityTest extends AuthTestCase
{
    private int $memberId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->memberId = $this->createMember();
        $this->login('member@example.test');
    }

    public function testPasswordChangeRequiresCorrectCurrentPassword(): void
    {
        $hashBefore = $this->db->table('users')->where('id', '=', $this->memberId)->value('password_hash');

        $this->postWithToken('/member/password', [
            'current_password' => 'not-my-password',
            'password' => 'another-password',
            'password_confirmation' => 'another-password',
        ]);

        $this->assertArrayHasKey('current_password', $this->flashErrors());
        $this->assertSame($hashBefore, $this->db->table('users')->where('id', '=', $this->memberId)->value('password_hash'));
    }

    public function testPasswordChangeKeepsCurrentSessionAndEndsOthers(): void
    {
        $versionBefore = (int) $this->db->table('users')->where('id', '=', $this->memberId)->value('auth_version');

        $response = $this->postWithToken('/member/password', [
            'current_password' => self::PASSWORD,
            'password' => 'another-password',
            'password_confirmation' => 'another-password',
        ]);

        $this->assertRedirectsTo('/member/profile', $response);
        $this->assertSame($versionBefore + 1, (int) $this->db->table('users')->where('id', '=', $this->memberId)->value('auth_version'));
        $this->assertSame(200, $this->get('/member/dashboard')->status());
        $this->assertCount(1, $this->mailer()->sentTo('member@example.test'));

        $this->postWithToken('/logout');
        $this->login('member@example.test', self::PASSWORD);
        $this->assertSame(__('auth.failed'), $this->flashError());
        $this->assertRedirectsTo('/member/dashboard', $this->login('member@example.test', 'another-password'));
    }

    public function testEmailChangeKeepsOldEmailUntilVerified(): void
    {
        $this->postWithToken('/member/email', ['new_email' => 'New.Address@example.test', 'email_password' => self::PASSWORD]);

        $this->assertSame('member@example.test', $this->db->table('users')->where('id', '=', $this->memberId)->value('email'));
        $this->assertStringContainsString(
            e(__('profile.email.pending', ['email' => 'new.address@example.test'])),
            $this->get('/member/profile')->content(),
        );

        $token = $this->linkTokenFromLastMail('new.address@example.test', '/email/verify/');
        $this->get('/email/verify/' . $token);

        $this->assertSame('new.address@example.test', $this->db->table('users')->where('id', '=', $this->memberId)->value('email'));

        $this->postWithToken('/logout');
        $this->assertRedirectsTo('/member/dashboard', $this->login('new.address@example.test'));
    }

    public function testEmailChangeRequiresPassword(): void
    {
        $this->postWithToken('/member/email', ['new_email' => 'new@example.test', 'email_password' => 'wrong']);

        $this->assertArrayHasKey('email_password', $this->flashErrors());
        $this->assertCount(0, $this->mailer()->sentTo('new@example.test'));
    }

    public function testEmailChangeRejectsAddressOfAnotherAccount(): void
    {
        $this->createMember('taken@example.test');

        $this->postWithToken('/member/email', ['new_email' => 'TAKEN@example.test', 'email_password' => self::PASSWORD]);

        $this->assertArrayHasKey('new_email', $this->flashErrors());
    }

    public function testVerificationFailsIfAddressWasTakenMeanwhile(): void
    {
        $this->postWithToken('/member/email', ['new_email' => 'race@example.test', 'email_password' => self::PASSWORD]);
        $token = $this->linkTokenFromLastMail('race@example.test', '/email/verify/');

        $this->createMember('race@example.test');
        $this->get('/email/verify/' . $token);

        $this->assertSame('member@example.test', $this->db->table('users')->where('id', '=', $this->memberId)->value('email'));
    }

    private function flashErrors(): array
    {
        $session = $this->session();
        $session->start();
        $errors = (array) $session->getFlash('_errors', []);
        $session->save();

        return $errors;
    }
}
