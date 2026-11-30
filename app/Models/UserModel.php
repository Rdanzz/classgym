<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;
use DateTimeImmutable;

final class UserModel extends Model
{
    protected string $table = 'users';

    protected array $fillable = [
        'role',
        'name',
        'email',
        'password_hash',
        'email_verified_at',
        'is_active',
        'deactivated_at',
        'deactivation_reason',
        'failed_login_count',
        'locked_until',
        'last_login_at',
    ];

    public function findByEmail(string $email): ?array
    {
        return $this->query()->where('email', '=', mb_strtolower($email))->first();
    }

    public function lockById(int $id): ?array
    {
        return $this->query()->where('id', '=', $id)->lockForUpdate()->first();
    }

    public function findAuthState(int $id): ?array
    {
        return $this->query()
            ->select('id', 'role', 'name', 'email', 'email_verified_at', 'is_active', 'auth_version')
            ->where('id', '=', $id)
            ->first();
    }

    public function markEmailVerified(int $id, DateTimeImmutable $verifiedAt): void
    {
        $this->query()->where('id', '=', $id)->update(['email_verified_at' => $verifiedAt]);
    }

    public function changeEmail(int $id, string $email, DateTimeImmutable $verifiedAt): void
    {
        $this->query()->where('id', '=', $id)->update([
            'email' => mb_strtolower($email),
            'email_verified_at' => $verifiedAt,
        ]);
    }

    public function changePassword(int $id, string $passwordHash): void
    {
        $this->db->execute(
            'UPDATE `users` SET `password_hash` = ?, `auth_version` = `auth_version` + 1, `failed_login_count` = 0, `locked_until` = NULL WHERE `id` = ?',
            [$passwordHash, $id],
        );
    }

    public function updatePasswordHash(int $id, string $passwordHash): void
    {
        $this->query()->where('id', '=', $id)->update(['password_hash' => $passwordHash]);
    }

    public function registerFailedLogin(int $id, int $maxAttempts, DateTimeImmutable $lockUntil): ?DateTimeImmutable
    {
        $user = $this->lockById($id);

        if ($user === null) {
            return null;
        }

        $failures = (int) $user['failed_login_count'] + 1;

        if ($failures >= $maxAttempts) {
            $this->query()->where('id', '=', $id)->update(['failed_login_count' => 0, 'locked_until' => $lockUntil]);

            return $lockUntil;
        }

        $this->query()->where('id', '=', $id)->update(['failed_login_count' => $failures]);

        return null;
    }

    public function registerSuccessfulLogin(int $id, DateTimeImmutable $loggedInAt): void
    {
        $this->query()->where('id', '=', $id)->update([
            'failed_login_count' => 0,
            'locked_until' => null,
            'last_login_at' => $loggedInAt,
        ]);
    }
}
