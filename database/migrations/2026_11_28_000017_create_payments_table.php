<?php

declare(strict_types=1);

use App\Core\Database\Connection;
use App\Core\Database\Migration;

return new class implements Migration {
    public function up(Connection $db): void
    {
        $db->statement(<<<'SQL'
            CREATE TABLE `payments` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `invoice_number` VARCHAR(30) NOT NULL,
                `user_id` BIGINT UNSIGNED NOT NULL,
                `plan_id` INT UNSIGNED NOT NULL,
                `category_id` INT UNSIGNED NOT NULL,
                `membership_id` BIGINT UNSIGNED NULL DEFAULT NULL,
                `bank_account_id` INT UNSIGNED NOT NULL,
                `bank_name` VARCHAR(50) NOT NULL,
                `bank_account_number` VARCHAR(30) NOT NULL,
                `bank_account_holder` VARCHAR(100) NOT NULL,
                `duration_months` TINYINT UNSIGNED NOT NULL,
                `amount` INT UNSIGNED NOT NULL,
                `status` ENUM('awaiting_upload','pending','approved','rejected','rejected_final','expired','cancelled') NOT NULL DEFAULT 'awaiting_upload',
                `running_marker` TINYINT UNSIGNED GENERATED ALWAYS AS (IF(`status` IN ('awaiting_upload','pending','rejected'), 1, NULL)) STORED,
                `upload_count` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `upload_deadline_at` DATETIME NULL DEFAULT NULL,
                `approved_at` DATETIME NULL DEFAULT NULL,
                `approved_by` BIGINT UNSIGNED NULL DEFAULT NULL,
                `finalized_at` DATETIME NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `payments_invoice_number_unique` (`invoice_number`),
                UNIQUE KEY `payments_running_unique` (`user_id`, `category_id`, `running_marker`),
                KEY `payments_status_created_at_index` (`status`, `created_at`),
                KEY `payments_user_id_created_at_index` (`user_id`, `created_at`),
                KEY `payments_approved_at_index` (`approved_at`),
                KEY `payments_status_upload_deadline_at_index` (`status`, `upload_deadline_at`),
                CONSTRAINT `payments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `payments_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `membership_plans` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `payments_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `class_categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `payments_membership_id_foreign` FOREIGN KEY (`membership_id`) REFERENCES `memberships` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `payments_bank_account_id_foreign` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `payments_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
                CONSTRAINT `payments_duration_months_check` CHECK (`duration_months` IN (1, 3, 6, 12)),
                CONSTRAINT `payments_amount_check` CHECK (`amount` > 0),
                CONSTRAINT `payments_upload_count_check` CHECK (`upload_count` <= 3)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(Connection $db): void
    {
        $db->statement('DROP TABLE IF EXISTS `payments`');
    }
};
