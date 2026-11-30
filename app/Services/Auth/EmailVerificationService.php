<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Core\Database\Connection;
use App\Core\Exceptions\ValidationException;
use App\Core\Routing\UrlGenerator;
use App\Core\Support\Clock;
use App\Core\Support\Config;
use App\Enums\ActorRole;
use App\Models\EmailVerificationTokenModel;
use App\Models\UserModel;
use App\Services\Notification\MailMessage;
use App\Services\Notification\MailService;
use App\Services\System\ActivityLogger;
use RuntimeException;

final class EmailVerificationService
{
    public function __construct(
        private readonly EmailVerificationTokenModel $tokens,
        private readonly UserModel $users,
        private readonly TokenGenerator $tokenGenerator,
        private readonly MailService $mail,
        private readonly UrlGenerator $urls,
        private readonly Connection $db,
        private readonly Clock $clock,
        private readonly Config $config,
        private readonly ActivityLogger $activity,
        private readonly PasswordService $passwords,
    ) {
    }

    public function issue(int $userId, string $email, string $name): void
    {
        $this->db->transaction(function () use ($userId, $email, $name): void {
            $now = $this->clock->now();
            $token = $this->tokenGenerator->generate();

            $this->tokens->invalidateForUser($userId, $now);
            $this->tokens->insert([
                'user_id' => $userId,
                'email' => mb_strtolower($email),
                'token_hash' => $this->tokenGenerator->hash($token),
                'expires_at' => $now->modify('+' . (int) $this->config->get('security.tokens.email_verification_minutes') . ' minutes'),
                'created_at' => $now,
            ]);

            $verificationUrl = $this->urls->route('verification.verify', ['token' => $token], true);

            $this->db->afterCommit(fn (): bool => $this->mail->send(new MailMessage(
                $email,
                $name,
                __('mail.verify_email.subject'),
                'emails/verify-email',
                ['url' => $verificationUrl],
            )));
        });
    }

    public function requestEmailChange(int $userId, string $newEmail, string $currentPassword): void
    {
        $this->passwords->assertCurrentPassword($userId, $currentPassword, 'email_password');

        $user = $this->users->find($userId) ?? throw new RuntimeException('User was not found.');
        $newEmail = mb_strtolower($newEmail);

        if ($newEmail === $user['email']) {
            throw ValidationException::withMessages(['new_email' => __('validation.email_unchanged')]);
        }

        $this->db->transaction(function () use ($userId, $newEmail, $user): void {
            $this->issue($userId, $newEmail, (string) $user['name']);
            $this->activity->log('auth.email_change_requested', 'Permintaan ganti email.', 'user', $userId);
        });
    }

    public function pendingEmailChange(int $userId): ?string
    {
        $user = $this->users->find($userId);

        return $user !== null ? $this->tokens->latestPendingEmail($userId, (string) $user['email'], $this->clock->now()) : null;
    }

    public function resend(int $userId): bool
    {
        $user = $this->users->find($userId);

        if ($user === null || $user['email_verified_at'] !== null) {
            return false;
        }

        $this->issue($userId, (string) $user['email'], (string) $user['name']);

        return true;
    }

    public function verify(string $token): ?int
    {
        return $this->db->transaction(function () use ($token): ?int {
            $now = $this->clock->now();
            $record = $this->tokens->lockValidByHash($this->tokenGenerator->hash($token), $now);

            if ($record === null) {
                return null;
            }

            $userId = (int) $record['user_id'];
            $user = $this->users->lockById($userId);

            if ($user === null) {
                return null;
            }

            $this->tokens->markUsed((int) $record['id'], $now);

            if ($record['email'] !== $user['email']) {
                $owner = $this->users->findByEmail((string) $record['email']);

                if ($owner !== null && (int) $owner['id'] !== $userId) {
                    return null;
                }

                $this->users->changeEmail($userId, (string) $record['email'], $now);
                $this->activity->log('auth.email_changed', 'Email akun diganti setelah verifikasi.', 'user', $userId, [], $userId, ActorRole::from((string) $user['role']));

                return $userId;
            }

            if ($user['email_verified_at'] === null) {
                $this->users->markEmailVerified($userId, $now);
                $this->activity->log('auth.email_verified', 'Email berhasil diverifikasi.', 'user', $userId, [], $userId, ActorRole::from((string) $user['role']));
            }

            return $userId;
        });
    }
}
