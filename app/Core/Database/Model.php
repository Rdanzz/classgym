<?php

declare(strict_types=1);

namespace App\Core\Database;

use LogicException;

abstract class Model
{
    private const MAX_PER_PAGE = 100;

    protected string $table;

    protected string $primaryKey = 'id';

    protected array $fillable = [];

    public function __construct(protected readonly Connection $db)
    {
    }

    public function query(): QueryBuilder
    {
        return $this->db->table($this->table);
    }

    public function find(int $id): ?array
    {
        return $this->query()->where($this->primaryKey, '=', $id)->first();
    }

    public function insert(array $attributes): int
    {
        return $this->query()->insert($this->onlyFillable($attributes));
    }

    public function update(int $id, array $attributes): int
    {
        return $this->query()->where($this->primaryKey, '=', $id)->update($this->onlyFillable($attributes));
    }

    public function delete(int $id): int
    {
        return $this->query()->where($this->primaryKey, '=', $id)->delete();
    }

    public function exists(array $conditions): bool
    {
        $query = $this->query();

        foreach ($conditions as $column => $value) {
            if ($value === null) {
                $query->whereNull($column);
                continue;
            }

            $query->where($column, '=', $value);
        }

        return $query->exists();
    }

    public function paginate(QueryBuilder $query, int $page, int $perPage = 15): array
    {
        $perPage = max(1, min(self::MAX_PER_PAGE, $perPage));
        $total = $query->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $lastPage));

        return [
            'data' => (clone $query)->limit($perPage)->offset(($page - 1) * $perPage)->get(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => $lastPage,
        ];
    }

    protected function onlyFillable(array $attributes): array
    {
        $filtered = array_intersect_key($attributes, array_flip($this->fillable));

        if ($filtered === []) {
            throw new LogicException('No fillable attributes were provided for [' . static::class . '].');
        }

        return $filtered;
    }
}
