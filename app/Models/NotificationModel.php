<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;
use App\Core\Database\QueryBuilder;
use DateTimeImmutable;

final class NotificationModel extends Model
{
    protected string $table = 'notifications';

    protected array $fillable = ['user_id', 'type', 'title', 'body', 'link_path', 'dedupe_key', 'read_at', 'created_at'];

    public function unreadCount(int $userId): int
    {
        return $this->query()->where('user_id', '=', $userId)->whereNull('read_at')->count();
    }

    public function forUserQuery(int $userId, bool $unreadOnly): QueryBuilder
    {
        $query = $this->query()->where('user_id', '=', $userId)->orderBy('created_at', 'desc')->orderBy('id', 'desc');

        return $unreadOnly ? $query->whereNull('read_at') : $query;
    }

    public function findForUser(int $id, int $userId): ?array
    {
        return $this->query()->where('id', '=', $id)->where('user_id', '=', $userId)->first();
    }

    public function markRead(int $id, int $userId, DateTimeImmutable $readAt): void
    {
        $this->query()->where('id', '=', $id)->where('user_id', '=', $userId)->whereNull('read_at')->update(['read_at' => $readAt]);
    }

    public function markAllRead(int $userId, DateTimeImmutable $readAt): int
    {
        return $this->query()->where('user_id', '=', $userId)->whereNull('read_at')->update(['read_at' => $readAt]);
    }

    public function insertIgnoringDuplicate(array $attributes): bool
    {
        $attributes = $this->onlyFillable($attributes);
        $columns = array_keys($attributes);

        return $this->db->execute(
            'INSERT IGNORE INTO `notifications` (`' . implode('`, `', $columns) . '`) VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')',
            array_values($attributes),
        ) > 0;
    }
}
