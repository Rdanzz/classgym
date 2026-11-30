<?php

declare(strict_types=1);

namespace App\Core\Database;

use InvalidArgumentException;
use LogicException;

final class QueryBuilder
{
    private const OPERATORS = ['=', '<>', '!=', '<', '<=', '>', '>=', 'LIKE', 'NOT LIKE'];

    private array $columns = [];

    private array $joins = [];

    private array $wheres = [];

    private array $bindings = [];

    private array $orders = [];

    private ?int $limit = null;

    private ?int $offset = null;

    private bool $lockForUpdate = false;

    public function __construct(
        private readonly Connection $connection,
        private readonly string $table,
    ) {
        self::assertIdentifier($table);
    }

    public function select(string ...$columns): self
    {
        foreach ($columns as $column) {
            $this->columns[] = $this->compileSelectColumn($column);
        }

        return $this;
    }

    public function selectRaw(string $expression): self
    {
        $this->columns[] = $expression;

        return $this;
    }

    public function join(string $table, string $first, string $second): self
    {
        $this->joins[] = 'INNER JOIN ' . self::quoteIdentifier($table) . ' ON ' . self::quoteIdentifier($first) . ' = ' . self::quoteIdentifier($second);

        return $this;
    }

    public function leftJoin(string $table, string $first, string $second): self
    {
        $this->joins[] = 'LEFT JOIN ' . self::quoteIdentifier($table) . ' ON ' . self::quoteIdentifier($first) . ' = ' . self::quoteIdentifier($second);

        return $this;
    }

    public function where(string $column, string $operator, mixed $value): self
    {
        $operator = strtoupper($operator);

        if (!in_array($operator, self::OPERATORS, true)) {
            throw new InvalidArgumentException("Unsupported operator [{$operator}].");
        }

        $this->wheres[] = self::quoteIdentifier($column) . ' ' . $operator . ' ?';
        $this->bindings[] = $value;

        return $this;
    }

    public function whereNull(string $column): self
    {
        $this->wheres[] = self::quoteIdentifier($column) . ' IS NULL';

        return $this;
    }

    public function whereNotNull(string $column): self
    {
        $this->wheres[] = self::quoteIdentifier($column) . ' IS NOT NULL';

        return $this;
    }

    public function whereIn(string $column, array $values): self
    {
        if ($values === []) {
            $this->wheres[] = '0 = 1';

            return $this;
        }

        $this->wheres[] = self::quoteIdentifier($column) . ' IN (' . implode(', ', array_fill(0, count($values), '?')) . ')';
        array_push($this->bindings, ...array_values($values));

        return $this;
    }

    public function whereRaw(string $sql, array $bindings = []): self
    {
        $this->wheres[] = '(' . $sql . ')';
        array_push($this->bindings, ...array_values($bindings));

        return $this;
    }

    public function orderBy(string $column, string $direction = 'asc'): self
    {
        $direction = strtolower($direction);

        if ($direction !== 'asc' && $direction !== 'desc') {
            throw new InvalidArgumentException("Invalid order direction [{$direction}].");
        }

        $this->orders[] = self::quoteIdentifier($column) . ' ' . strtoupper($direction);

        return $this;
    }

    public function limit(int $limit): self
    {
        $this->limit = max(0, $limit);

        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offset = max(0, $offset);

        return $this;
    }

    public function lockForUpdate(): self
    {
        $this->lockForUpdate = true;

        return $this;
    }

    public function get(): array
    {
        return $this->connection->select($this->toSql(), $this->bindings);
    }

    public function first(): ?array
    {
        $query = clone $this;
        $query->limit = 1;

        return $this->connection->selectOne($query->toSql(), $query->bindings);
    }

    public function value(string $column): mixed
    {
        $query = clone $this;
        $query->columns = [self::quoteIdentifier($column)];
        $query->limit = 1;

        return $this->connection->scalar($query->toSql(), $query->bindings);
    }

    public function count(): int
    {
        $query = clone $this;
        $query->columns = ['COUNT(*)'];
        $query->orders = [];
        $query->limit = null;
        $query->offset = null;

        return (int) $this->connection->scalar($query->toSql(), $query->bindings);
    }

    public function exists(): bool
    {
        $query = clone $this;
        $query->columns = ['1'];
        $query->orders = [];
        $query->limit = 1;

        return $this->connection->scalar($query->toSql(), $query->bindings) !== null;
    }

    public function insert(array $values): int
    {
        if ($values === []) {
            throw new LogicException('Cannot insert an empty row.');
        }

        $columns = array_map(self::quoteIdentifier(...), array_keys($values));
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            self::quoteIdentifier($this->table),
            implode(', ', $columns),
            implode(', ', array_fill(0, count($values), '?')),
        );

        return $this->connection->insert($sql, array_values($values));
    }

    public function update(array $values): int
    {
        if ($values === []) {
            throw new LogicException('Cannot update without values.');
        }

        $this->assertHasConditions();

        $assignments = array_map(
            static fn (string $column): string => self::quoteIdentifier($column) . ' = ?',
            array_keys($values),
        );

        $sql = sprintf(
            'UPDATE %s SET %s WHERE %s',
            self::quoteIdentifier($this->table),
            implode(', ', $assignments),
            implode(' AND ', $this->wheres),
        );

        return $this->connection->execute($sql, array_merge(array_values($values), $this->bindings));
    }

    public function delete(): int
    {
        $this->assertHasConditions();

        $sql = sprintf(
            'DELETE FROM %s WHERE %s',
            self::quoteIdentifier($this->table),
            implode(' AND ', $this->wheres),
        );

        return $this->connection->execute($sql, $this->bindings);
    }

    public function toSql(): string
    {
        $sql = 'SELECT ' . ($this->columns === [] ? '*' : implode(', ', $this->columns))
            . ' FROM ' . self::quoteIdentifier($this->table);

        if ($this->joins !== []) {
            $sql .= ' ' . implode(' ', $this->joins);
        }

        if ($this->wheres !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $this->wheres);
        }

        if ($this->orders !== []) {
            $sql .= ' ORDER BY ' . implode(', ', $this->orders);
        }

        if ($this->limit !== null) {
            $sql .= ' LIMIT ' . $this->limit;
        }

        if ($this->offset !== null) {
            $sql .= ' OFFSET ' . $this->offset;
        }

        if ($this->lockForUpdate) {
            $sql .= ' FOR UPDATE';
        }

        return $sql;
    }

    public function bindings(): array
    {
        return $this->bindings;
    }

    public static function quoteIdentifier(string $identifier): string
    {
        self::assertIdentifier($identifier);

        return implode('.', array_map(
            static fn (string $part): string => '`' . $part . '`',
            explode('.', $identifier),
        ));
    }

    private static function assertIdentifier(string $identifier): void
    {
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/', $identifier) !== 1) {
            throw new InvalidArgumentException("Invalid SQL identifier [{$identifier}].");
        }
    }

    private function compileSelectColumn(string $column): string
    {
        if (preg_match('/^(\S+)\s+as\s+(\S+)$/i', $column, $matches) === 1) {
            return self::quoteIdentifier($matches[1]) . ' AS ' . self::quoteIdentifier($matches[2]);
        }

        if (str_ends_with($column, '.*')) {
            return self::quoteIdentifier(substr($column, 0, -2)) . '.*';
        }

        return self::quoteIdentifier($column);
    }

    private function assertHasConditions(): void
    {
        if ($this->wheres === []) {
            throw new LogicException('Refusing to run an unconditional update or delete.');
        }
    }
}
