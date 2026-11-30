<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;
use DateTimeImmutable;

final class EmailVerificationTokenModel extends Model
{
    protected string $table = 'email_verification_tokens';

    protected array $fillable = ['user_id', 'email', 'token_hash', 'expires_at', 'used_at', 'created_at'];

    public function invalidateForUser(int $userId, DateTimeImmutable $now): void
    {
        $this->query()->where('user_id', '=', $userId)->whereNull('used_at')->update(['used_at' => $now]);
    }

    public function lockValidByHash(string $tokenHash, DateTimeImmutable $now): ?array
    {
        return $this->query()
            ->where('token_hash', '=', $tokenHash)
            ->whereNull('used_at')
            ->where('expires_at', '>', $now)
            ->lockForUpdate()
            ->first();
    }

    public function latestPendingEmail(int $userId, string $currentEmail, DateTimeImmutable $now): ?string
    {
        $email = $this->query()
            ->where('user_id', '=', $userId)
            ->where('email', '<>', $currentEmail)
            ->whereNull('used_at')
            ->where('expires_at', '>', $now)
            ->orderBy('id', 'desc')
            ->value('email');

        return $email !== null ? (string) $email : null;
    }

    public function markUsed(int $id, DateTimeImmutable $now): void
    {
        $this->query()->where('id', '=', $id)->update(['used_at' => $now]);
    }
}
