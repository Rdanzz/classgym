<?php

declare(strict_types=1);

namespace App\Services\System;

use App\Core\Container;
use App\Core\Http\Request;
use App\Core\Support\Clock;
use App\Enums\ActorRole;
use App\Models\ActivityLogModel;
use App\Services\Auth\AuthService;

final class ActivityLogger
{
    private const MAX_DESCRIPTION_LENGTH = 255;

    public function __construct(
        private readonly ActivityLogModel $logs,
        private readonly Clock $clock,
        private readonly Container $container,
    ) {
    }

    public function log(
        string $action,
        string $description,
        ?string $subjectType = null,
        ?int $subjectId = null,
        array $metadata = [],
        ?int $actorId = null,
        ?ActorRole $actorRole = null,
    ): void {
        if ($actorRole === null) {
            [$actorId, $actorRole] = $this->currentActor();
        }

        $request = $this->container->has(Request::class) ? $this->container->make(Request::class) : null;

        $this->logs->insert([
            'actor_id' => $actorId,
            'actor_role' => $actorRole->value,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'description' => mb_substr($description, 0, self::MAX_DESCRIPTION_LENGTH),
            'metadata' => $metadata === [] ? null : json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'created_at' => $this->clock->now(),
        ]);
    }

    private function currentActor(): array
    {
        if (PHP_SAPI === 'cli' && !$this->container->has(Request::class)) {
            return [null, ActorRole::System];
        }

        $user = $this->container->make(AuthService::class)->user();

        if ($user === null) {
            return [null, ActorRole::Guest];
        }

        return [(int) $user['id'], ActorRole::from((string) $user['role'])];
    }
}
