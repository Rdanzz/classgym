<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Database\Connection;
use App\Core\Database\QueryBuilder;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;

final class QueryBuilderTest extends TestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->connection = new Connection([]);
    }

    public function testCompilesSelectWithBindings(): void
    {
        $query = (new QueryBuilder($this->connection, 'payments'))
            ->select('id', 'invoice_number')
            ->where('user_id', '=', 5)
            ->whereIn('status', ['pending', 'rejected'])
            ->whereNull('approved_at')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->offset(20);

        $this->assertSame(
            'SELECT `id`, `invoice_number` FROM `payments` WHERE `user_id` = ? AND `status` IN (?, ?) AND `approved_at` IS NULL ORDER BY `created_at` DESC LIMIT 10 OFFSET 20',
            $query->toSql(),
        );
        $this->assertSame([5, 'pending', 'rejected'], $query->bindings());
    }

    public function testCompilesRowLock(): void
    {
        $query = (new QueryBuilder($this->connection, 'class_sessions'))->where('id', '=', 1)->lockForUpdate();

        $this->assertSame('SELECT * FROM `class_sessions` WHERE `id` = ? FOR UPDATE', $query->toSql());
    }

    public function testEmptyWhereInMatchesNothing(): void
    {
        $query = (new QueryBuilder($this->connection, 'users'))->whereIn('id', []);

        $this->assertSame('SELECT * FROM `users` WHERE 0 = 1', $query->toSql());
    }

    public function testRejectsInjectedIdentifiers(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new QueryBuilder($this->connection, 'users'))->where('id = 1 OR 1', '=', 1);
    }

    public function testRejectsInjectedTableName(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new QueryBuilder($this->connection, 'users; DROP TABLE users');
    }

    public function testRejectsUnknownOperator(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new QueryBuilder($this->connection, 'users'))->where('id', '= 1 OR 1 =', 1);
    }

    public function testRejectsInvalidOrderDirection(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new QueryBuilder($this->connection, 'users'))->orderBy('id', 'desc; DROP TABLE users');
    }

    public function testRefusesUnconditionalDelete(): void
    {
        $this->expectException(LogicException::class);

        (new QueryBuilder($this->connection, 'users'))->delete();
    }

    public function testRefusesUnconditionalUpdate(): void
    {
        $this->expectException(LogicException::class);

        (new QueryBuilder($this->connection, 'users'))->update(['is_active' => 0]);
    }
}
