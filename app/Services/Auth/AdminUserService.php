<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\RecordNotFoundException;
use App\Models\UserModel;
use App\Services\Notification\MailMessage;
use App\Services\Notification\MailService;
use App\Services\System\ActivityLogger;

final class AdminUserService
{
    public function __construct(
        private readonly UserModel $users,
        private readonly MailService $mail,
        private readonly Connection $db,
        private readonly Clock $clock,
        private readonly ActivityLogger $activity,
    ) {
    }

    public function list(): array
    {
        return $this->users->query()
            ->select('id', 'name', 'email', 'is_active', 'last_login_at', 'deactivation_reason', 'created_at')
            ->where('role', '=', UserRole::Admin->value)
            ->orderBy('name')
            ->get();
    }

    public function findAdmin(int $id): array
    {
        $user = $this->users->find($id);

        if ($user === null || $user['role'] !== UserRole::Admin->value) {
            throw new RecordNotFoundException();
        }

        return $user;
    }

    public function create(array $data): int
    {
        return $this->db->transaction(function () use ($data): int {
            $id = $this->users->insert([
                'role' => UserRole::Admin->value,
                'name' => $data['name'],
                'email' => mb_strtolower($data['email']),
                'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
                'email_verified_at' => $this->clock->now(),
            ]);

            $this->activity->log('admin_user.created', 'Menambahkan admin ' . $data['name'] . '.', 'user', $id);

            return $id;
        });
    }

    public function deactivate(int $targetId, int $actorId, string $reason): void
    {
        if ($targetId === $actorId) {
            throw new BusinessRuleException('R-04', 'admin.admins.cannot_deactivate_self');
        }

        $this->db->transaction(function () use ($targetId, $reason): void {
            $activeAdminIds = array_map('intval', array_column($this->db->select(
                'SELECT `id` FROM `users` WHERE `role` = ? AND `is_active` = 1 FOR UPDATE',
                [UserRole::Admin->value],
            ), 'id'));

            $target = $this->lockAdmin($targetId);

            if ((int) $target['is_active'] !== 1) {
                return;
            }

            if (count($activeAdminIds) <= 1) {
                throw new BusinessRuleException('R-05', 'admin.admins.last_active');
            }

            $this->db->execute(
                'UPDATE `users` SET `is_active` = 0, `deactivated_at` = ?, `deactivation_reason` = ?, `auth_version` = `auth_version` + 1 WHERE `id` = ?',
                [$this->clock->now(), $reason, $targetId],
            );

            $this->activity->log('admin_user.deactivated', 'Menonaktifkan admin ' . $target['name'] . '.', 'user', $targetId, ['reason' => $reason]);
        });
    }

    public function activate(int $targetId): void
    {
        $this->db->transaction(function () use ($targetId): void {
            $target = $this->lockAdmin($targetId);

            $this->users->update($targetId, ['is_active' => 1, 'deactivated_at' => null, 'deactivation_reason' => null]);
            $this->activity->log('admin_user.activated', 'Mengaktifkan admin ' . $target['name'] . '.', 'user', $targetId);
        });
    }

    public function resetPassword(int $targetId, int $actorId, string $newPassword): void
    {
        if ($targetId === $actorId) {
            throw new BusinessRuleException('R-03', 'admin.admins.use_account_page');
        }

        $this->db->transaction(function () use ($targetId, $newPassword): void {
            $target = $this->lockAdmin($targetId);
            $now = $this->clock->now();

            $this->users->changePassword($targetId, password_hash($newPassword, PASSWORD_DEFAULT));
            $this->activity->log('admin_user.password_reset', 'Mereset password admin ' . $target['name'] . '.', 'user', $targetId);
            $this->db->afterCommit(fn (): bool => $this->mail->send(new MailMessage(
                (string) $target['email'],
                (string) $target['name'],
                __('mail.password_changed.subject'),
                'emails/password-changed',
                ['changedAt' => $now],
            )));
        });
    }

    private function lockAdmin(int $id): array
    {
        $user = $this->users->lockById($id);

        if ($user === null || $user['role'] !== UserRole::Admin->value) {
            throw new RecordNotFoundException();
        }

        return $user;
    }
}
