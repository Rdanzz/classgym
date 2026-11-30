<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Console\Commands\MigrateFreshCommand;
use App\Console\Input;
use App\Console\Output;
use App\Core\Database\Migrator;
use App\Core\Support\Config;
use Tests\Support\DatabaseTestCase;

final class MigrationTest extends DatabaseTestCase
{
    private const EXPECTED_TABLE_COUNT = 23;

    protected function usesTransactions(): bool
    {
        return false;
    }

    public function testFreshCreatesEveryTable(): void
    {
        $this->container->make(Migrator::class)->fresh();

        $this->assertSame(self::EXPECTED_TABLE_COUNT, count($this->applicationTables()));
        $this->assertTrue($this->allMigrationsRan());
    }

    public function testResetRemovesEveryTableAndMigrateRestoresThem(): void
    {
        $migrator = $this->container->make(Migrator::class);
        $migrator->fresh();

        $rolledBack = $migrator->reset();

        $this->assertCount(self::EXPECTED_TABLE_COUNT, $rolledBack);
        $this->assertSame([], $this->applicationTables());

        $migrator->migrate();

        $this->assertSame(self::EXPECTED_TABLE_COUNT, count($this->applicationTables()));
        self::markSchemaReady(true);
    }

    public function testMigrateIsIdempotent(): void
    {
        $this->assertSame([], $this->container->make(Migrator::class)->migrate());
    }

    public function testFreshIsRefusedInProduction(): void
    {
        $this->container->make(Config::class)->set('app.env', 'production');

        $exitCode = $this->container->make(MigrateFreshCommand::class)->handle(new Input([]), new Output());

        $this->assertSame(1, $exitCode);
        $this->assertSame(self::EXPECTED_TABLE_COUNT, count($this->applicationTables()));
    }

    public function testDatabaseServerIsSupported(): void
    {
        $this->container->make(Migrator::class)->assertSupportedServer();

        $this->addToAssertionCount(1);
    }

    private function applicationTables(): array
    {
        return array_values(array_filter(
            array_column($this->db->select(
                'SELECT `TABLE_NAME` AS `name` FROM `information_schema`.`TABLES` WHERE `TABLE_SCHEMA` = ?',
                [$this->db->databaseName()],
            ), 'name'),
            static fn (string $table): bool => $table !== 'schema_migrations',
        ));
    }

    private function allMigrationsRan(): bool
    {
        foreach ($this->container->make(Migrator::class)->status() as $row) {
            if (!$row['ran']) {
                return false;
            }
        }

        return true;
    }
}
