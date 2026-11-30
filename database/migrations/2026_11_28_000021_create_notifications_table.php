<?php

declare(strict_types=1);

use App\Core\Database\Connection;
use App\Core\Database\Migration;

return new class implements Migration {
    public function up(Connection $db): void
    {
        $db->statement(<<<'SQL'
            CREATE TABLE `notifications` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` BIGINT UNSIGNED NOT NULL,
                `type` VARCHAR(50) NOT NULL,
                `title` VARCHAR(150) NOT NULL,
                `body` VARCHAR(500) NOT NULL,
                `link_path` VARCHAR(255) NULL DEFAULT NULL,
                `dedupe_key` VARCHAR(120) NULL DEFAULT NULL,
                `read_at` DATETIME NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `notifications_dedupe_key_unique` (`dedupe_key`),
                KEY `notifications_user_id_read_at_index` (`user_id`, `read_at`),
                KEY `notifications_user_id_created_at_index` (`user_id`, `created_at`),
                CONSTRAINT `notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(Connection $db): void
    {
        $db->statement('DROP TABLE IF EXISTS `notifications`');
    }
};
