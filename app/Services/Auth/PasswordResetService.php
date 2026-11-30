<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Core\Database\Connection;
use App\Core\Routing\UrlGenerator;
use App\Core\Support\Clock;
use App\Core\Support\Config;
use App\Enums\ActorRole;
use App\Models\PasswordResetTokenModel;
use App\Models\UserModel;
use App\Services\Notification\MailMessage;
use App\Services\Notification\MailService;
use App\Services\System\ActivityLogger;

final class PasswordResetService
{
    public function __construct(
        private readonly PasswordResetTokenModel $tokens,
        private readonly UserModel $users,
        private readonly TokenGenerator $tokenGenerator,
        private readonly MailService $mail,
        private readonly UrlGenerator $urls,
        private readonly Connection $db,
        private readonly Clock $clock,
        private readonly Config $config,
        private readonly ActivityLogger $activity,
    ) {
    }

    public function requestReset(string $email, string $ipAddress): void
    {
        $user = $this->users->findByEmail($email);

        if ($user === null || (int) $user['is_active'] !== 1) {
            return;
        }

        $this->db->transaction(function () use ($user, $ipAddress): void {
            $now = $this->clock->now();
            $token = $this->tokenGenerator->generate();
            $userId = (int) $user['id'];

            $this->tokens->invalidateForUser($userId, $now);
            $this->tokens->insert([
                'user_id' => $userId,
                'token_hash' => $this->tokenGenerator->hash($token),
                'requested_ip' => $ipAddress,
                'expires_at' => $now->modify('+' . (int) $this->config->get('security.tokens.password_reset_minutes') . ' minutes'),
                'created_at' => $now,
            ]);

            $this->activity->log('auth.password_reset_requested', 'Permintaan reset password.', 'user', $userId, [], null, ActorRole::Guest);

            $resetUrl = $this->urls->route('password.reset', ['token' => $token], true);

            $this->db->afterCommit(fn (): bool => $this->mail->send(new MailMessage(
                (string) $user['email'],
                (string) $user['name'],
                __('mail.reset_password.subject'),
                'emails/reset-password',
                ['url' => $resetUrl],
            )));
        });
    }

    public function isValidToken(string $token): bool
    {
        return $this->tokens->findValidByHash($this->tokenGenerator->hash($token), $this->clock->now()) !== null;
    }

    public function reset(string $token, string $newPassword): bool
    {
        return $this->db->transaction(function () use ($token, $newPassword): bool {
            $now = $this->clock->now();
            $record = $this->tokens->lockValidByHash($this->tokenGenerator->hash($token), $now);

            if ($record === null) {
                return false;
            }

            $userId = (int) $record['user_id'];
            $user = $this->users->lockById($userId);

            if ($user === null || (int) $user['is_active'] !== 1) {
                return false;
            }

            $this->users->changePassword($userId, password_hash($newPassword, PASSWORD_DEFAULT));
            $this->tokens->invalidateForUser($userId, $now);
            $this->activity->log('auth.password_reset', 'Password direset melalui tautan email.', 'user', $userId, [], $userId, ActorRole::from((string) $user['role']));

            $this->db->afterCommit(fn (): bool => $this->mail->send(new MailMessage(
                (string) $user['email'],
                (string) $user['name'],
                __('mail.password_changed.subject'),
                'emails/password-changed',
                ['changedAt' => $now],
            )));

            return true;
        });
    }
}
