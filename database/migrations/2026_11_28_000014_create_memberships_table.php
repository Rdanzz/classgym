<?php

declare(strict_types=1);

use App\Core\Database\Connection;
use App\Core\Database\Migration;

return new class implements Migration {
    public function up(Connection $db): void
    {
        $db->statement(<<<'SQL'
            CREATE TABLE `memberships` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` BIGINT UNSIGNED NOT NULL,
                `category_id` INT UNSIGNED NOT NULL,
                `starts_on` DATE NOT NULL,
                `ends_on` DATE NOT NULL,
                `suspended_at` DATETIME NULL DEFAULT NULL,
                `suspended_by` BIGINT UNSIGNED NULL DEFAULT NULL,
                `suspension_reason` VARCHAR(255) NULL DEFAULT NULL,
                `reminder_h7_sent_for` DATE NULL DEFAULT NULL,
                `reminder_h1_sent_for` DATE NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `memberships_user_id_category_id_unique` (`user_id`, `category_id`),
                KEY `memberships_ends_on_index` (`ends_on`),
                CONSTRAINT `memberships_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `memberships_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `class_categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `memberships_suspended_by_foreign` FOREIGN KEY (`suspended_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
                CONSTRAINT `memberships_date_range_check` CHECK (`ends_on` >= `starts_on`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(Connection $db): void
    {
        $db->statement('DROP TABLE IF EXISTS `memberships`');
    }
};
