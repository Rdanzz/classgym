<?php

declare(strict_types=1);

namespace Tests\Integration\Auth;

use App\Services\Auth\EmailVerificationService;

final class EmailVerificationTest extends AuthTestCase
{
    public function testVerificationLinkVerifiesEmailOnce(): void
    {
        $userId = $this->createMember('member@example.test', ['email_verified_at' => null]);
        $this->container->make(EmailVerificationService::class)->issue($userId, 'member@example.test', 'Member');
        $token = $this->linkTokenFromLastMail('member@example.test', '/email/verify/');

        $this->assertRedirectsTo('/login', $this->get('/email/verify/' . $token));
        $this->assertNotNull($this->db->table('users')->where('id', '=', $userId)->value('email_verified_at'));

        $this->get('/email/verify/' . $token);

        $session = $this->session();
        $session->start();
        $this->assertSame(__('auth.verification_invalid'), $session->getFlash('error'));
    }

    public function testTokenIsStoredOnlyAsHash(): void
    {
        $userId = $this->createMember('member@example.test', ['email_verified_at' => null]);
        $this->container->make(EmailVerificationService::class)->issue($userId, 'member@example.test', 'Member');
        $token = $this->linkTokenFromLastMail('member@example.test', '/email/verify/');

        $stored = (string) $this->db->table('email_verification_tokens')->where('user_id', '=', $userId)->value('token_hash');

        $this->assertNotSame($token, $stored);
        $this->assertSame(hash('sha256', $token), $stored);
    }

    public function testVerificationLinkExpiresAfterTwentyFourHours(): void
    {
        $clock = $this->freezeTime('2026-11-28 10:00:00');
        $userId = $this->createMember('member@example.test', ['email_verified_at' => null]);
        $this->container->make(EmailVerificationService::class)->issue($userId, 'member@example.test', 'Member');
        $token = $this->linkTokenFromLastMail('member@example.test', '/email/verify/');

        $clock->advance('+24 hours 1 minute');
        $this->get('/email/verify/' . $token);

        $this->assertNull($this->db->table('users')->where('id', '=', $userId)->value('email_verified_at'));
    }

    public function testResendInvalidatesPreviousToken(): void
    {
        $userId = $this->createMember('member@example.test', ['email_verified_at' => null]);
        $service = $this->container->make(EmailVerificationService::class);
        $service->issue($userId, 'member@example.test', 'Member');
        $firstToken = $this->linkTokenFromLastMail('member@example.test', '/email/verify/');

        $this->login('member@example.test');
        $this->postWithToken('/email/verification-notification');
        $secondToken = $this->linkTokenFromLastMail('member@example.test', '/email/verify/');

        $this->assertNotSame($firstToken, $secondToken);

        $this->get('/email/verify/' . $firstToken);
        $this->assertNull($this->db->table('users')->where('id', '=', $userId)->value('email_verified_at'));

        $this->assertRedirectsTo('/member/dashboard', $this->get('/email/verify/' . $secondToken));
        $this->assertNotNull($this->db->table('users')->where('id', '=', $userId)->value('email_verified_at'));
    }

    public function testResendIsRateLimited(): void
    {
        $this->createMember('member@example.test', ['email_verified_at' => null]);
        $this->login('member@example.test');

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postWithToken('/email/verification-notification');
        }

        $this->assertSame(429, $this->postWithToken('/email/verification-notification')->status());
    }

    public function testMalformedTokenIsNotFound(): void
    {
        $this->assertSame(404, $this->get('/email/verify/not-a-real-token')->status());
    }
}
