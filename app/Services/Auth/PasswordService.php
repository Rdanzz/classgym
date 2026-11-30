<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Core\Database\Connection;
use App\Core\Exceptions\ValidationException;
use App\Core\Support\Clock;
use App\Models\UserModel;
use App\Services\Notification\MailMessage;
use App\Services\Notification\MailService;
use App\Services\System\ActivityLogger;

final class PasswordService
{
    public function __construct(
        private readonly UserModel $users,
        private readonly MailService $mail,
        private readonly Connection $db,
        private readonly Clock $clock,
        private readonly ActivityLogger $activity,
    ) {
    }

    public function assertCurrentPassword(int $userId, string $password, string $field = 'current_password'): void
    {
        $hash = (string) ($this->users->find($userId)['password_hash'] ?? '');

        if ($hash === '' || !password_verify($password, $hash)) {
            throw ValidationException::withMessages([$field => __('validation.current_password')]);
        }
    }

    public function change(int $userId, string $currentPassword, string $newPassword): array
    {
        $this->assertCurrentPassword($userId, $currentPassword);

        return $this->db->transaction(function () use ($userId, $newPassword): array {
            $now = $this->clock->now();
            $this->users->changePassword($userId, password_hash($newPassword, PASSWORD_DEFAULT));
            $user = (array) $this->users->find($userId);

            $this->activity->log('auth.password_changed', 'Password diubah dari halaman profil.', 'user', $userId);
            $this->db->afterCommit(fn (): bool => $this->mail->send(new MailMessage(
                (string) $user['email'],
                (string) $user['name'],
                __('mail.password_changed.subject'),
                'emails/password-changed',
                ['changedAt' => $now],
            )));

            return $user;
        });
    }
}
