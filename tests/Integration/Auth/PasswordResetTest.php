<?php

declare(strict_types=1);

namespace Tests\Integration\Auth;

final class PasswordResetTest extends AuthTestCase
{
    public function testForgotPasswordGivesSameResponseForKnownAndUnknownEmail(): void
    {
        $this->createMember();

        $known = $this->postWithToken('/forgot-password', ['email' => 'member@example.test']);
        $knownFlash = $this->successFlash();
        $unknown = $this->postWithToken('/forgot-password', ['email' => 'nobody@example.test']);
        $unknownFlash = $this->successFlash();

        $this->assertSame($known->header('Location'), $unknown->header('Location'));
        $this->assertSame(__('auth.reset_link_sent'), $knownFlash);
        $this->assertSame($knownFlash, $unknownFlash);
        $this->assertCount(1, $this->mailer()->sentTo('member@example.test'));
        $this->assertCount(0, $this->mailer()->sentTo('nobody@example.test'));
    }

    public function testResetFlowChangesPasswordAndEndsOtherSessions(): void
    {
        $userId = $this->createMember();
        $authVersionBefore = (int) $this->db->table('users')->where('id', '=', $userId)->value('auth_version');

        $this->postWithToken('/forgot-password', ['email' => 'member@example.test']);
        $token = $this->linkTokenFromLastMail('member@example.test', '/reset-password/');

        $this->assertSame(200, $this->get('/reset-password/' . $token)->status());

        $response = $this->postWithToken('/reset-password', [
            'token' => $token,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ]);

        $this->assertRedirectsTo('/login', $response);
        $this->assertSame($authVersionBefore + 1, (int) $this->db->table('users')->where('id', '=', $userId)->value('auth_version'));
        $mails = $this->mailer()->sentTo('member@example.test');
        $this->assertSame(__('mail.password_changed.subject'), $mails[array_key_last($mails)]['message']->subject);

        $this->login('member@example.test', self::PASSWORD);
        $this->assertSame(__('auth.failed'), $this->flashError());

        $this->assertRedirectsTo('/member/dashboard', $this->login('member@example.test', 'brand-new-password'));
    }

    public function testResetTokenCanOnlyBeUsedOnce(): void
    {
        $this->createMember();
        $this->postWithToken('/forgot-password', ['email' => 'member@example.test']);
        $token = $this->linkTokenFromLastMail('member@example.test', '/reset-password/');
        $payload = ['token' => $token, 'password' => 'brand-new-password', 'password_confirmation' => 'brand-new-password'];

        $this->postWithToken('/reset-password', $payload);

        $this->assertRedirectsTo('/forgot-password', $this->postWithToken('/reset-password', $payload));
        $this->assertStringContainsString(e(__('auth.reset.invalid_title')), $this->get('/reset-password/' . $token)->content());
    }

    public function testResetTokenExpiresAfterSixtyMinutes(): void
    {
        $clock = $this->freezeTime('2026-11-28 10:00:00');
        $this->createMember();
        $this->postWithToken('/forgot-password', ['email' => 'member@example.test']);
        $token = $this->linkTokenFromLastMail('member@example.test', '/reset-password/');

        $clock->advance('+61 minutes');

        $this->assertStringContainsString(e(__('auth.reset.invalid_title')), $this->get('/reset-password/' . $token)->content());
    }

    public function testNewResetRequestInvalidatesPreviousToken(): void
    {
        $this->createMember();
        $this->postWithToken('/forgot-password', ['email' => 'member@example.test']);
        $firstToken = $this->linkTokenFromLastMail('member@example.test', '/reset-password/');
        $this->postWithToken('/forgot-password', ['email' => 'member@example.test']);

        $this->assertStringContainsString(e(__('auth.reset.invalid_title')), $this->get('/reset-password/' . $firstToken)->content());
    }

    public function testResetRequiresConfirmedStrongPassword(): void
    {
        $this->createMember();
        $this->postWithToken('/forgot-password', ['email' => 'member@example.test']);
        $token = $this->linkTokenFromLastMail('member@example.test', '/reset-password/');

        $this->postWithToken('/reset-password', ['token' => $token, 'password' => 'short', 'password_confirmation' => 'short']);

        $session = $this->session();
        $session->start();

        $this->assertArrayHasKey('password', $session->getFlash('_errors'));
    }

    public function testForgotPasswordIsRateLimited(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postWithToken('/forgot-password', ['email' => 'nobody@example.test']);
        }

        $this->assertSame(429, $this->postWithToken('/forgot-password', ['email' => 'nobody@example.test'])->status());
    }

    private function successFlash(): ?string
    {
        $session = $this->session();
        $session->start();
        $message = $session->getFlash('success');
        $session->save();

        return $message;
    }
}
