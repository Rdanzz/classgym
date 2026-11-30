<?php

declare(strict_types=1);

namespace App\Core\Database;

use RuntimeException;

final class Migrator
{
    private const REPOSITORY_TABLE = 'schema_migrations';

    private const MINIMUM_MYSQL_VERSION = '8.0.16';

    private const MINIMUM_MARIADB_VERSION = '10.6.0';

    public function __construct(
        private readonly Connection $db,
        private readonly string $migrationsPath,
    ) {
    }

    public function migrate(): array
    {
        $this->assertSupportedServer();
        $this->ensureRepository();

        $pending = array_diff(array_keys($this->migrationFiles()), $this->ranMigrations());

        if ($pending === []) {
            return [];
        }

        $batch = $this->nextBatchNumber();

        foreach ($pending as $name) {
            $this->resolve($name)->up($this->db);
            $this->db->execute(
                'INSERT INTO `' . self::REPOSITORY_TABLE . '` (`migration`, `batch`) VALUES (?, ?)',
                [$name, $batch],
            );
        }

        return array_values($pending);
    }

    public function rollback(): array
    {
        $this->ensureRepository();

        $lastBatch = (int) $this->db->scalar('SELECT MAX(`batch`) FROM `' . self::REPOSITORY_TABLE . '`');

        if ($lastBatch === 0) {
            return [];
        }

        $names = array_column($this->db->select(
            'SELECT `migration` FROM `' . self::REPOSITORY_TABLE . '` WHERE `batch` = ? ORDER BY `migration` DESC',
            [$lastBatch],
        ), 'migration');

        foreach ($names as $name) {
            $this->resolve($name)->down($this->db);
            $this->db->execute('DELETE FROM `' . self::REPOSITORY_TABLE . '` WHERE `migration` = ?', [$name]);
        }

        return $names;
    }

    public function reset(): array
    {
        $rolledBack = [];

        do {
            $batch = $this->rollback();
            $rolledBack = array_merge($rolledBack, $batch);
        } while ($batch !== []);

        return $rolledBack;
    }

    public function fresh(): array
    {
        $this->dropAllTables();

        return $this->migrate();
    }

    public function dropAllTables(): void
    {
        $tables = array_column($this->db->select(
            'SELECT `TABLE_NAME` AS `name` FROM `information_schema`.`TABLES` WHERE `TABLE_SCHEMA` = ? AND `TABLE_TYPE` = ?',
            [$this->db->databaseName(), 'BASE TABLE'],
        ), 'name');

        $this->db->statement('SET FOREIGN_KEY_CHECKS = 0');

        try {
            foreach ($tables as $table) {
                $this->db->statement('DROP TABLE `' . str_replace('`', '', (string) $table) . '`');
            }
        } finally {
            $this->db->statement('SET FOREIGN_KEY_CHECKS = 1');
        }
    }

    public function status(): array
    {
        $this->ensureRepository();
        $ran = $this->ranMigrations();

        return array_map(
            static fn (string $name): array => ['migration' => $name, 'ran' => in_array($name, $ran, true)],
            array_keys($this->migrationFiles()),
        );
    }

    public function assertSupportedServer(): void
    {
        $version = (string) $this->db->scalar('SELECT VERSION()');
        $isMariaDb = stripos($version, 'mariadb') !== false;
        $numericVersion = preg_match('/^\d+\.\d+\.\d+/', $version, $matches) === 1 ? $matches[0] : '0.0.0';
        $minimum = $isMariaDb ? self::MINIMUM_MARIADB_VERSION : self::MINIMUM_MYSQL_VERSION;

        if (version_compare($numericVersion, $minimum, '<')) {
            throw new RuntimeException(sprintf(
                'Database server %s is not supported. Minimum version is %s %s.',
                $version,
                $isMariaDb ? 'MariaDB' : 'MySQL',
                $minimum,
            ));
        }
    }

    private function ensureRepository(): void
    {
        $this->db->statement(
            'CREATE TABLE IF NOT EXISTS `' . self::REPOSITORY_TABLE . '` ('
            . '`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,'
            . '`migration` VARCHAR(150) NOT NULL,'
            . '`batch` INT UNSIGNED NOT NULL,'
            . '`executed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,'
            . 'PRIMARY KEY (`id`),'
            . 'UNIQUE KEY `schema_migrations_migration_unique` (`migration`)'
            . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        );
    }

    private function ranMigrations(): array
    {
        return array_column(
            $this->db->select('SELECT `migration` FROM `' . self::REPOSITORY_TABLE . '` ORDER BY `migration`'),
            'migration',
        );
    }

    private function nextBatchNumber(): int
    {
        return (int) $this->db->scalar('SELECT COALESCE(MAX(`batch`), 0) FROM `' . self::REPOSITORY_TABLE . '`') + 1;
    }

    private function migrationFiles(): array
    {
        $files = [];

        foreach (glob($this->migrationsPath . DIRECTORY_SEPARATOR . '*.php') ?: [] as $path) {
            $files[basename($path, '.php')] = $path;
        }

        ksort($files);

        return $files;
    }

    private function resolve(string $name): Migration
    {
        $path = $this->migrationFiles()[$name] ?? throw new RuntimeException("Migration file [{$name}] was not found.");
        $migration = require $path;

        if (!$migration instanceof Migration) {
            throw new RuntimeException("Migration [{$name}] must return an instance of " . Migration::class . '.');
        }

        return $migration;
    }
}
