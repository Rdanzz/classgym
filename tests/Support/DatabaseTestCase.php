<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Database\Connection;
use App\Core\Database\Migrator;
use RuntimeException;

abstract class DatabaseTestCase extends HttpTestCase
{
    private static bool $schemaReady = false;

    protected Connection $db;

    protected function setUp(): void
    {
        parent::setUp();

        $this->db = $this->container->make(Connection::class);
        $this->guardAgainstNonTestingDatabase();

        if (!self::$schemaReady) {
            $this->container->make(Migrator::class)->fresh();
            self::$schemaReady = true;
        }

        if ($this->usesTransactions()) {
            $this->db->beginTransaction();
        }
    }

    protected function tearDown(): void
    {
        if ($this->usesTransactions()) {
            $this->db->rollBack();
        }

        parent::tearDown();
    }

    protected function usesTransactions(): bool
    {
        return true;
    }

    protected static function markSchemaReady(bool $ready): void
    {
        self::$schemaReady = $ready;
    }

    private function guardAgainstNonTestingDatabase(): void
    {
        if (!str_ends_with($this->db->databaseName(), '_testing')) {
            throw new RuntimeException('Database tests must run against a database whose name ends with _testing.');
        }
    }
}
