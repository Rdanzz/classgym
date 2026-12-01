<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;
use App\Core\Database\QueryBuilder;

final class ActivityLogModel extends Model
{
    protected string $table = 'activity_logs';

    protected array $fillable = [
        'actor_id',
        'actor_role',
        'action',
        'subject_type',
        'subject_id',
        'description',
        'metadata',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    public function distinctActions(): array
    {
        return array_column($this->db->select('SELECT DISTINCT `action` FROM `activity_logs` ORDER BY `action`'), 'action');
    }

    public function adminListQuery(?string $role, ?string $action, ?string $actor, ?string $from, ?string $to): QueryBuilder
    {
        $query = $this->db->table('activity_logs')
            ->select('activity_logs.id', 'activity_logs.actor_id', 'activity_logs.actor_role', 'activity_logs.action', 'activity_logs.subject_type', 'activity_logs.subject_id', 'activity_logs.description', 'activity_logs.ip_address', 'activity_logs.created_at')
            ->selectRaw('`users`.`name` AS `actor_name`, `users`.`email` AS `actor_email`')
            ->leftJoin('users', 'users.id', 'activity_logs.actor_id')
            ->orderBy('activity_logs.created_at', 'desc')
            ->orderBy('activity_logs.id', 'desc');

        if ($role !== null) {
            $query->where('activity_logs.actor_role', '=', $role);
        }

        if ($action !== null) {
            $query->where('activity_logs.action', '=', $action);
        }

        if ($actor !== null && $actor !== '') {
            $like = '%' . addcslashes($actor, '%_\\') . '%';
            $query->whereRaw('(`users`.`name` LIKE ? OR `users`.`email` LIKE ?)', [$like, $like]);
        }

        if ($from !== null) {
            $query->where('activity_logs.created_at', '>=', $from . ' 00:00:00');
        }

        if ($to !== null) {
            $query->where('activity_logs.created_at', '<=', $to . ' 23:59:59');
        }

        return $query;
    }

    public function recentForActor(int $actorId, array $actions, int $limit): array
    {
        if ($actions === []) {
            return [];
        }

        return $this->query()
            ->select('id', 'action', 'description', 'created_at')
            ->where('actor_id', '=', $actorId)
            ->whereIn('action', $actions)
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->limit($limit)
            ->get();
    }
}
