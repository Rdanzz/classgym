<?php

declare(strict_types=1);

use App\Core\Database\Connection;
use App\Core\Database\Migration;

return new class implements Migration {
    public function up(Connection $db): void
    {
        $db->statement(<<<'SQL'
            CREATE TABLE `member_profiles` (
                `user_id` BIGINT UNSIGNED NOT NULL,
                `phone` VARCHAR(20) NOT NULL,
                `gender` ENUM('female','male') NOT NULL,
                `birth_date` DATE NULL DEFAULT NULL,
                `address` VARCHAR(255) NULL DEFAULT NULL,
                `emergency_contact_name` VARCHAR(100) NULL DEFAULT NULL,
                `emergency_contact_phone` VARCHAR(20) NULL DEFAULT NULL,
                `photo_path` VARCHAR(255) NULL DEFAULT NULL,
                `health_notes` TEXT NULL,
                `profile_completed_at` DATETIME NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`user_id`),
                CONSTRAINT `member_profiles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(Connection $db): void
    {
        $db->statement('DROP TABLE IF EXISTS `member_profiles`');
    }
};
