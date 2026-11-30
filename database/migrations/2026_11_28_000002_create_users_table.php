<?php

declare(strict_types=1);

use App\Core\Database\Connection;
use App\Core\Database\Migration;

return new class implements Migration {
    public function up(Connection $db): void
    {
        $db->statement(<<<'SQL'
            CREATE TABLE `users` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `role` ENUM('member','admin') NOT NULL DEFAULT 'member',
                `name` VARCHAR(100) NOT NULL,
                `email` VARCHAR(150) NOT NULL,
                `password_hash` VARCHAR(255) NOT NULL,
                `email_verified_at` DATETIME NULL DEFAULT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `deactivated_at` DATETIME NULL DEFAULT NULL,
                `deactivation_reason` VARCHAR(255) NULL DEFAULT NULL,
                `auth_version` INT UNSIGNED NOT NULL DEFAULT 1,
                `failed_login_count` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `locked_until` DATETIME NULL DEFAULT NULL,
                `last_login_at` DATETIME NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `users_email_unique` (`email`),
                KEY `users_role_is_active_index` (`role`, `is_active`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(Connection $db): void
    {
        $db->statement('DROP TABLE IF EXISTS `users`');
    }
};
