<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Core\Database\Connection;
use App\Core\Database\Seeder;

abstract class BaseSeeder implements Seeder
{
    public function __construct(protected readonly Connection $db)
    {
    }

    protected function insertIfMissing(string $table, array $uniqueBy, array $values, string $key = 'id'): int|string
    {
        $query = $this->db->table($table);

        foreach ($uniqueBy as $column => $value) {
            $query->where($column, '=', $value);
        }

        $existing = $query->value($key);

        if ($existing !== null) {
            return $existing;
        }

        $id = $this->db->table($table)->insert(array_merge($uniqueBy, $values));

        return $id !== 0 ? $id : $uniqueBy[$key] ?? $id;
    }

    protected function idOf(string $table, string $column, mixed $value): int
    {
        return (int) $this->db->table($table)->where($column, '=', $value)->value('id');
    }
}
