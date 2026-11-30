<?php

declare(strict_types=1);

use App\Core\Database\Connection;
use App\Core\Database\Migration;

return new class implements Migration {
    public function up(Connection $db): void
    {
        $db->statement(<<<'SQL'
            CREATE TABLE `rate_limits` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `limiter_key` CHAR(64) NOT NULL,
                `hits` INT UNSIGNED NOT NULL DEFAULT 0,
                `window_started_at` DATETIME NOT NULL,
                `blocked_until` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `rate_limits_limiter_key_unique` (`limiter_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(Connection $db): void
    {
        $db->statement('DROP TABLE IF EXISTS `rate_limits`');
    }
};
