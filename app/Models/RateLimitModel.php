<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;

final class RateLimitModel extends Model
{
    protected string $table = 'rate_limits';

    protected array $fillable = ['limiter_key', 'hits', 'window_started_at', 'blocked_until'];

    public function findByKey(string $limiterKey): ?array
    {
        return $this->query()->where('limiter_key', '=', $limiterKey)->first();
    }

    public function lockByKey(string $limiterKey): ?array
    {
        return $this->query()->where('limiter_key', '=', $limiterKey)->lockForUpdate()->first();
    }

    public function updateByKey(string $limiterKey, array $attributes): void
    {
        $this->query()->where('limiter_key', '=', $limiterKey)->update($this->onlyFillable($attributes));
    }

    public function deleteByKey(string $limiterKey): void
    {
        $this->query()->where('limiter_key', '=', $limiterKey)->delete();
    }
}
