<?php

declare(strict_types=1);

use App\Core\Database\Connection;
use App\Core\Database\Migration;

return new class implements Migration {
    public function up(Connection $db): void
    {
        $db->statement(<<<'SQL'
            CREATE TABLE `class_schedules` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `class_id` INT UNSIGNED NOT NULL,
                `branch_id` INT UNSIGNED NOT NULL,
                `instructor_id` INT UNSIGNED NOT NULL,
                `day_of_week` TINYINT UNSIGNED NOT NULL,
                `start_time` TIME NOT NULL,
                `end_time` TIME NOT NULL,
                `capacity` SMALLINT UNSIGNED NOT NULL,
                `effective_from` DATE NOT NULL,
                `effective_until` DATE NULL DEFAULT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `class_schedules_is_active_day_of_week_index` (`is_active`, `day_of_week`),
                CONSTRAINT `class_schedules_class_id_foreign` FOREIGN KEY (`class_id`) REFERENCES `gym_classes` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `class_schedules_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `class_schedules_instructor_id_foreign` FOREIGN KEY (`instructor_id`) REFERENCES `instructors` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `class_schedules_day_of_week_check` CHECK (`day_of_week` BETWEEN 1 AND 7),
                CONSTRAINT `class_schedules_time_range_check` CHECK (`end_time` > `start_time`),
                CONSTRAINT `class_schedules_capacity_check` CHECK (`capacity` BETWEEN 1 AND 500),
                CONSTRAINT `class_schedules_effective_range_check` CHECK (`effective_until` IS NULL OR `effective_until` >= `effective_from`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(Connection $db): void
    {
        $db->statement('DROP TABLE IF EXISTS `class_schedules`');
    }
};
