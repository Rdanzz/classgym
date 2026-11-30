<?php

declare(strict_types=1);

use App\Core\Database\Connection;
use App\Core\Database\Migration;

return new class implements Migration {
    public function up(Connection $db): void
    {
        $db->statement(<<<'SQL'
            CREATE TABLE `class_sessions` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `schedule_id` INT UNSIGNED NOT NULL,
                `class_id` INT UNSIGNED NOT NULL,
                `branch_id` INT UNSIGNED NOT NULL,
                `instructor_id` INT UNSIGNED NOT NULL,
                `session_date` DATE NOT NULL,
                `starts_at` DATETIME NOT NULL,
                `ends_at` DATETIME NOT NULL,
                `capacity` SMALLINT UNSIGNED NOT NULL,
                `registered_count` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `status` ENUM('scheduled','cancelled') NOT NULL DEFAULT 'scheduled',
                `cancellation_reason` VARCHAR(255) NULL DEFAULT NULL,
                `cancelled_at` DATETIME NULL DEFAULT NULL,
                `cancelled_by` BIGINT UNSIGNED NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `class_sessions_schedule_id_session_date_unique` (`schedule_id`, `session_date`),
                KEY `class_sessions_starts_at_status_index` (`starts_at`, `status`),
                KEY `class_sessions_class_id_starts_at_index` (`class_id`, `starts_at`),
                CONSTRAINT `class_sessions_schedule_id_foreign` FOREIGN KEY (`schedule_id`) REFERENCES `class_schedules` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `class_sessions_class_id_foreign` FOREIGN KEY (`class_id`) REFERENCES `gym_classes` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `class_sessions_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `class_sessions_instructor_id_foreign` FOREIGN KEY (`instructor_id`) REFERENCES `instructors` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `class_sessions_cancelled_by_foreign` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
                CONSTRAINT `class_sessions_time_range_check` CHECK (`ends_at` > `starts_at`),
                CONSTRAINT `class_sessions_capacity_check` CHECK (`capacity` BETWEEN 1 AND 500),
                CONSTRAINT `class_sessions_capacity_registered_check` CHECK (`capacity` >= `registered_count`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(Connection $db): void
    {
        $db->statement('DROP TABLE IF EXISTS `class_sessions`');
    }
};
