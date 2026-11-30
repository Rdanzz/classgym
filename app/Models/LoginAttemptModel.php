<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;
use DateTimeImmutable;

final class LoginAttemptModel extends Model
{
    protected string $table = 'login_attempts';

    protected array $fillable = ['user_id', 'email', 'ip_address', 'user_agent', 'is_successful', 'attempted_at'];

    public function countFailuresByIpSince(string $ipAddress, DateTimeImmutable $since): int
    {
        return $this->query()
            ->where('ip_address', '=', $ipAddress)
            ->where('is_successful', '=', 0)
            ->where('attempted_at', '>', $since)
            ->count();
    }
}
