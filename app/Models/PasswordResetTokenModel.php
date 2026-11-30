<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;
use App\Core\Database\QueryBuilder;
use DateTimeImmutable;

final class PasswordResetTokenModel extends Model
{
    protected string $table = 'password_reset_tokens';

    protected array $fillable = ['user_id', 'token_hash', 'requested_ip', 'expires_at', 'used_at', 'created_at'];

    public function invalidateForUser(int $userId, DateTimeImmutable $now): void
    {
        $this->query()->where('user_id', '=', $userId)->whereNull('used_at')->update(['used_at' => $now]);
    }

    public function findValidByHash(string $tokenHash, DateTimeImmutable $now): ?array
    {
        return $this->validQuery($tokenHash, $now)->first();
    }

    public function lockValidByHash(string $tokenHash, DateTimeImmutable $now): ?array
    {
        return $this->validQuery($tokenHash, $now)->lockForUpdate()->first();
    }

    private function validQuery(string $tokenHash, DateTimeImmutable $now): QueryBuilder
    {
        return $this->query()
            ->where('token_hash', '=', $tokenHash)
            ->whereNull('used_at')
            ->where('expires_at', '>', $now);
    }
}
