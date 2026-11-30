<?php

declare(strict_types=1);

use App\Core\Database\Connection;
use App\Core\Database\Migration;

return new class implements Migration {
    public function up(Connection $db): void
    {
        $db->statement(<<<'SQL'
            CREATE TABLE `activity_logs` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `actor_id` BIGINT UNSIGNED NULL DEFAULT NULL,
                `actor_role` ENUM('member','admin','system','guest') NOT NULL,
                `action` VARCHAR(60) NOT NULL,
                `subject_type` VARCHAR(60) NULL DEFAULT NULL,
                `subject_id` BIGINT UNSIGNED NULL DEFAULT NULL,
                `description` VARCHAR(255) NOT NULL,
                `metadata` JSON NULL,
                `ip_address` VARCHAR(45) NULL DEFAULT NULL,
                `user_agent` VARCHAR(255) NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `activity_logs_created_at_index` (`created_at`),
                KEY `activity_logs_actor_id_created_at_index` (`actor_id`, `created_at`),
                KEY `activity_logs_subject_type_subject_id_index` (`subject_type`, `subject_id`),
                KEY `activity_logs_action_created_at_index` (`action`, `created_at`),
                CONSTRAINT `activity_logs_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(Connection $db): void
    {
        $db->statement('DROP TABLE IF EXISTS `activity_logs`');
    }
};
