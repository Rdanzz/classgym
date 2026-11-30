<?php

declare(strict_types=1);

namespace App\Services\Classes;

use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Models\ClassRegistrationModel;
use LogicException;

final class RegistrationCancellationService
{
    public function __construct(
        private readonly ClassRegistrationModel $registrations,
        private readonly Connection $db,
        private readonly Clock $clock,
    ) {
    }

    public function cancelFutureByGym(int $userId, ?int $categoryId, string $reason): array
    {
        if (!$this->db->inTransaction()) {
            throw new LogicException('Cancelling registrations requires an active transaction.');
        }

        $now = $this->clock->now();
        $registrations = $this->registrations->futureActiveForUser($userId, $categoryId, $now);

        if ($registrations === []) {
            return [];
        }

        $sessionIds = array_values(array_unique(array_map('intval', array_column($registrations, 'session_id'))));
        sort($sessionIds);
        $placeholders = implode(', ', array_fill(0, count($sessionIds), '?'));

        $this->db->select("SELECT `id` FROM `class_sessions` WHERE `id` IN ({$placeholders}) ORDER BY `id` FOR UPDATE", $sessionIds);
        $this->registrations->cancelByGym(array_map('intval', array_column($registrations, 'id')), $reason, $now);

        $countsBySession = array_count_values(array_map('intval', array_column($registrations, 'session_id')));

        foreach ($countsBySession as $sessionId => $count) {
            $this->db->execute(
                'UPDATE `class_sessions` SET `registered_count` = GREATEST(CAST(`registered_count` AS SIGNED) - ?, 0) WHERE `id` = ?',
                [$count, $sessionId],
            );
        }

        return $registrations;
    }
}
