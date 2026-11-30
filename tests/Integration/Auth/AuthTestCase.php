<?php

declare(strict_types=1);

namespace Tests\Integration\Auth;

use App\Core\Http\Response;
use App\Services\Notification\ArrayMailTransport;
use App\Services\Notification\MailTransport;
use Tests\Support\DatabaseTestCase;
use Tests\Support\Factory;

abstract class AuthTestCase extends DatabaseTestCase
{
    protected const PASSWORD = 'correct-horse-battery';

    protected Factory $factory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->factory = new Factory($this->db);
    }

    protected function createMember(string $email = 'member@example.test', array $overrides = []): int
    {
        $userId = $this->factory->user(array_merge([
            'email' => $email,
            'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
            'email_verified_at' => '2026-11-01 10:00:00',
        ], $overrides));

        $this->db->table('member_profiles')->insert([
            'user_id' => $userId,
            'phone' => '+6281200000000',
            'gender' => 'female',
        ]);

        return $userId;
    }

    protected function createAdmin(string $email = 'admin@example.test'): int
    {
        return $this->factory->user([
            'role' => 'admin',
            'email' => $email,
            'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
            'email_verified_at' => '2026-11-01 10:00:00',
        ]);
    }

    protected function login(string $email, string $password = self::PASSWORD): Response
    {
        return $this->postWithToken('/login', ['email' => $email, 'password' => $password]);
    }

    protected function mailer(): ArrayMailTransport
    {
        return $this->container->make(MailTransport::class);
    }

    protected function linkTokenFromLastMail(string $address, string $pathPrefix): string
    {
        $mails = $this->mailer()->sentTo($address);
        $this->assertNotEmpty($mails, 'No email was sent to ' . $address);

        $html = end($mails)['html'];
        $this->assertSame(1, preg_match('#' . preg_quote($pathPrefix, '#') . '([A-Za-z0-9_-]{43})#', $html, $matches));

        return $matches[1];
    }

    protected function flashError(): ?string
    {
        $session = $this->session();
        $session->start();
        $errors = $session->getFlash('_errors', []);
        $session->save();

        return $errors['email'][0] ?? null;
    }

    protected function assertRedirectsTo(string $path, Response $response): void
    {
        $this->assertTrue($response->isRedirect(), 'Expected a redirect, got HTTP ' . $response->status());
        $this->assertSame($path, $response->header('Location'));
    }
}
