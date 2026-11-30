<?php

declare(strict_types=1);

namespace Tests\Integration\Auth;

final class RegistrationTest extends AuthTestCase
{
    private const VALID_INPUT = [
        'name' => 'Siti Aminah',
        'email' => 'Siti@Example.test',
        'phone' => '0812-3456-7890',
        'gender' => 'female',
        'password' => 'strong-password',
        'password_confirmation' => 'strong-password',
    ];

    public function testRegisterPageRenders(): void
    {
        $response = $this->get('/register');

        $this->assertSame(200, $response->status());
        $this->assertStringContainsString('name="_token"', $response->content());
        $this->assertStringContainsString('name="password_confirmation"', $response->content());
    }

    public function testRegistrationCreatesMemberWithProfileAndLogsIn(): void
    {
        $response = $this->postWithToken('/register', self::VALID_INPUT);

        $this->assertRedirectsTo('/member/dashboard', $response);

        $user = $this->db->table('users')->where('email', '=', 'siti@example.test')->first();
        $profile = $this->db->table('member_profiles')->where('user_id', '=', (int) $user['id'])->first();

        $this->assertSame('member', $user['role']);
        $this->assertNull($user['email_verified_at']);
        $this->assertTrue(password_verify('strong-password', $user['password_hash']));
        $this->assertSame('+6281234567890', $profile['phone']);
        $this->assertSame('female', $profile['gender']);

        $dashboard = $this->get('/member/dashboard');

        $this->assertSame(200, $dashboard->status());
        $this->assertStringContainsString(e(__('auth.verify_banner.title')), $dashboard->content());
    }

    public function testRegistrationSendsVerificationEmail(): void
    {
        $this->postWithToken('/register', self::VALID_INPUT);

        $mails = $this->mailer()->sentTo('siti@example.test');

        $this->assertCount(1, $mails);
        $this->assertSame(__('mail.verify_email.subject'), $mails[0]['message']->subject);
        $this->assertMatchesRegularExpression('#http://localhost/email/verify/[A-Za-z0-9_-]{43}#', $mails[0]['html']);
        $this->assertSame(1, $this->db->table('email_verification_tokens')->count());
    }

    public function testRegistrationIgnoresInjectedRole(): void
    {
        $this->postWithToken('/register', array_merge(self::VALID_INPUT, ['role' => 'admin']));

        $this->assertSame('member', $this->db->table('users')->where('email', '=', 'siti@example.test')->value('role'));
    }

    public function testDuplicateEmailIsRejectedRegardlessOfCase(): void
    {
        $this->createMember('siti@example.test');

        $response = $this->postWithToken('/register', self::VALID_INPUT);

        $this->assertSame(302, $response->status());
        $this->assertSame(1, $this->db->table('users')->where('email', '=', 'siti@example.test')->count());
        $this->assertNotNull($this->flashError());
    }

    public function testInvalidInputIsRejectedServerSide(): void
    {
        $this->postWithToken('/register', [
            'name' => '<script>alert(1)</script>',
            'email' => 'not-an-email',
            'phone' => '12345',
            'gender' => 'other',
            'password' => 'short',
            'password_confirmation' => 'different',
        ]);

        $session = $this->session();
        $session->start();
        $errors = $session->getFlash('_errors');

        $this->assertSame(['name', 'email', 'phone', 'gender', 'password'], array_keys($errors));
        $this->assertSame(0, $this->db->table('users')->count());
        $this->assertArrayNotHasKey('password', $session->getFlash('_old_input'));
    }

    public function testRegistrationIsRateLimitedPerIp(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postWithToken('/register', ['email' => 'x']);
        }

        $this->assertSame(429, $this->postWithToken('/register', self::VALID_INPUT)->status());
    }

    public function testAuthenticatedUserIsRedirectedAwayFromRegister(): void
    {
        $this->createMember();
        $this->login('member@example.test');

        $this->assertRedirectsTo('/member/dashboard', $this->get('/register'));
    }
}
