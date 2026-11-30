<?php

declare(strict_types=1);

namespace App\Core\Database;

use DateTimeInterface;
use LogicException;
use PDO;
use PDOException;
use PDOStatement;
use Throwable;

final class Connection
{
    private const DEADLOCK_ERROR_CODE = 1213;

    private const SERIALIZATION_FAILURE_STATE = '40001';

    private ?PDO $pdo = null;

    private int $transactionLevel = 0;

    private int $commitBoundaryLevel = 0;

    private array $afterCommitCallbacks = [];

    public function __construct(private readonly array $config)
    {
    }

    public function pdo(): PDO
    {
        return $this->pdo ??= $this->connect();
    }

    public function databaseName(): string
    {
        return (string) $this->config['database'];
    }

    public function table(string $table): QueryBuilder
    {
        return new QueryBuilder($this, $table);
    }

    public function select(string $sql, array $bindings = []): array
    {
        return $this->run($sql, $bindings)->fetchAll();
    }

    public function selectOne(string $sql, array $bindings = []): ?array
    {
        $row = $this->run($sql, $bindings)->fetch();

        return is_array($row) ? $row : null;
    }

    public function scalar(string $sql, array $bindings = []): mixed
    {
        $value = $this->run($sql, $bindings)->fetchColumn();

        return $value === false ? null : $value;
    }

    public function insert(string $sql, array $bindings = []): int
    {
        $this->run($sql, $bindings);

        return (int) $this->pdo()->lastInsertId();
    }

    public function execute(string $sql, array $bindings = []): int
    {
        return $this->run($sql, $bindings)->rowCount();
    }

    public function statement(string $sql): void
    {
        $this->pdo()->exec($sql);
    }

    public function transaction(callable $callback, int $attempts = 3): mixed
    {
        if ($this->transactionLevel > 0) {
            return $this->runNested($callback);
        }

        for ($attempt = 1; ; $attempt++) {
            $this->pdo()->beginTransaction();
            $this->transactionLevel = 1;

            try {
                $result = $callback($this);
                $this->pdo()->commit();
                $this->transactionLevel = 0;
                $this->runAfterCommitCallbacks();

                return $result;
            } catch (Throwable $exception) {
                $this->rollBackQuietly();

                if ($attempt < $attempts && $this->isDeadlock($exception)) {
                    continue;
                }

                throw $exception;
            }
        }
    }

    public function beginTransaction(): void
    {
        if ($this->transactionLevel > 0) {
            throw new LogicException('A transaction is already active.');
        }

        $this->pdo()->beginTransaction();
        $this->transactionLevel = 1;
        $this->commitBoundaryLevel = 1;
    }

    public function rollBack(): void
    {
        $this->rollBackQuietly();
    }

    public function afterCommit(callable $callback): void
    {
        if ($this->transactionLevel <= $this->commitBoundaryLevel) {
            $callback();

            return;
        }

        $this->afterCommitCallbacks[] = $callback;
    }

    public function inTransaction(): bool
    {
        return $this->transactionLevel > 0;
    }

    private function connect(): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $this->config['host'],
            $this->config['port'],
            $this->config['database'],
            $this->config['charset'],
        );

        $initCommand = sprintf(
            "SET NAMES %s COLLATE %s, time_zone = '%s', sql_mode = '%s'",
            $this->config['charset'],
            $this->config['collation'],
            $this->config['timezone'],
            $this->config['sql_mode'],
        );

        return new PDO($dsn, (string) $this->config['username'], (string) $this->config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => $initCommand,
        ]);
    }

    private function run(string $sql, array $bindings): PDOStatement
    {
        $statement = $this->pdo()->prepare($sql);

        foreach (array_values($bindings) as $index => $value) {
            $statement->bindValue($index + 1, $this->castBinding($value), $this->bindingType($value));
        }

        $statement->execute();

        return $statement;
    }

    private function castBinding(mixed $value): mixed
    {
        return match (true) {
            is_bool($value) => (int) $value,
            $value instanceof DateTimeInterface => $value->format('Y-m-d H:i:s'),
            default => $value,
        };
    }

    private function bindingType(mixed $value): int
    {
        return match (true) {
            $value === null => PDO::PARAM_NULL,
            is_int($value), is_bool($value) => PDO::PARAM_INT,
            default => PDO::PARAM_STR,
        };
    }

    private function runNested(callable $callback): mixed
    {
        $queuedBefore = count($this->afterCommitCallbacks);
        $this->transactionLevel++;

        try {
            $result = $callback($this);
        } catch (Throwable $exception) {
            $this->transactionLevel--;
            array_splice($this->afterCommitCallbacks, $queuedBefore);

            throw $exception;
        }

        $this->transactionLevel--;

        if ($this->transactionLevel <= $this->commitBoundaryLevel && $this->commitBoundaryLevel > 0) {
            $this->runAfterCommitCallbacks();
        }

        return $result;
    }

    private function rollBackQuietly(): void
    {
        $this->transactionLevel = 0;
        $this->commitBoundaryLevel = 0;
        $this->afterCommitCallbacks = [];

        if ($this->pdo !== null && $this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    private function isDeadlock(Throwable $exception): bool
    {
        if (!$exception instanceof PDOException) {
            return false;
        }

        return ($exception->errorInfo[1] ?? null) === self::DEADLOCK_ERROR_CODE
            || ($exception->errorInfo[0] ?? null) === self::SERIALIZATION_FAILURE_STATE;
    }

    private function runAfterCommitCallbacks(): void
    {
        $callbacks = $this->afterCommitCallbacks;
        $this->afterCommitCallbacks = [];

        foreach ($callbacks as $callback) {
            $callback();
        }
    }
}
