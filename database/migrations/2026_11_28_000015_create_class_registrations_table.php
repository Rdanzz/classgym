<?php

declare(strict_types=1);

use App\Core\Database\Connection;
use App\Core\Database\Migration;

return new class implements Migration {
    public function up(Connection $db): void
    {
        $db->statement(<<<'SQL'
            CREATE TABLE `class_registrations` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `session_id` BIGINT UNSIGNED NOT NULL,
                `user_id` BIGINT UNSIGNED NOT NULL,
                `membership_id` BIGINT UNSIGNED NOT NULL,
                `status` ENUM('registered','cancelled_by_member','cancelled_by_gym') NOT NULL DEFAULT 'registered',
                `active_marker` TINYINT UNSIGNED GENERATED ALWAYS AS (IF(`status` = 'registered', 1, NULL)) STORED,
                `registered_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `cancelled_at` DATETIME NULL DEFAULT NULL,
                `cancellation_reason` VARCHAR(255) NULL DEFAULT NULL,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `class_registrations_active_unique` (`session_id`, `user_id`, `active_marker`),
                KEY `class_registrations_user_id_status_index` (`user_id`, `status`),
                KEY `class_registrations_session_id_status_index` (`session_id`, `status`),
                KEY `class_registrations_registered_at_index` (`registered_at`),
                CONSTRAINT `class_registrations_session_id_foreign` FOREIGN KEY (`session_id`) REFERENCES `class_sessions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `class_registrations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `class_registrations_membership_id_foreign` FOREIGN KEY (`membership_id`) REFERENCES `memberships` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(Connection $db): void
    {
        $db->statement('DROP TABLE IF EXISTS `class_registrations`');
    }
};
