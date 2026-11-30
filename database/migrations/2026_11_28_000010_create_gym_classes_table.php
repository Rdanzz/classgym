<?php

declare(strict_types=1);

use App\Core\Database\Connection;
use App\Core\Database\Migration;

return new class implements Migration {
    public function up(Connection $db): void
    {
        $db->statement(<<<'SQL'
            CREATE TABLE `gym_classes` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `category_id` INT UNSIGNED NOT NULL,
                `default_instructor_id` INT UNSIGNED NULL DEFAULT NULL,
                `name` VARCHAR(100) NOT NULL,
                `slug` VARCHAR(120) NOT NULL,
                `summary` VARCHAR(255) NOT NULL,
                `description` TEXT NOT NULL,
                `image_path` VARCHAR(255) NULL DEFAULT NULL,
                `difficulty` ENUM('beginner','intermediate','advanced','all_levels') NOT NULL DEFAULT 'all_levels',
                `duration_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
                `default_capacity` SMALLINT UNSIGNED NOT NULL DEFAULT 20,
                `is_women_only` TINYINT(1) NOT NULL DEFAULT 0,
                `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `gym_classes_slug_unique` (`slug`),
                KEY `gym_classes_is_active_is_featured_index` (`is_active`, `is_featured`),
                KEY `gym_classes_category_id_is_active_index` (`category_id`, `is_active`),
                CONSTRAINT `gym_classes_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `class_categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `gym_classes_default_instructor_id_foreign` FOREIGN KEY (`default_instructor_id`) REFERENCES `instructors` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `gym_classes_duration_minutes_check` CHECK (`duration_minutes` BETWEEN 15 AND 240),
                CONSTRAINT `gym_classes_default_capacity_check` CHECK (`default_capacity` BETWEEN 1 AND 500)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(Connection $db): void
    {
        $db->statement('DROP TABLE IF EXISTS `gym_classes`');
    }
};
