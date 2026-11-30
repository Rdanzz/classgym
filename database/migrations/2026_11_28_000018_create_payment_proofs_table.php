<?php

declare(strict_types=1);

use App\Core\Database\Connection;
use App\Core\Database\Migration;

return new class implements Migration {
    public function up(Connection $db): void
    {
        $db->statement(<<<'SQL'
            CREATE TABLE `payment_proofs` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `payment_id` BIGINT UNSIGNED NOT NULL,
                `attempt_number` TINYINT UNSIGNED NOT NULL,
                `file_path` VARCHAR(255) NOT NULL,
                `file_mime` VARCHAR(50) NOT NULL,
                `file_size` INT UNSIGNED NOT NULL,
                `sender_name` VARCHAR(100) NOT NULL,
                `sender_bank` VARCHAR(50) NOT NULL,
                `transfer_date` DATE NOT NULL,
                `transfer_amount` INT UNSIGNED NOT NULL,
                `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
                `reviewed_by` BIGINT UNSIGNED NULL DEFAULT NULL,
                `reviewed_at` DATETIME NULL DEFAULT NULL,
                `rejection_reason` VARCHAR(255) NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `payment_proofs_payment_id_attempt_number_unique` (`payment_id`, `attempt_number`),
                KEY `payment_proofs_payment_id_status_index` (`payment_id`, `status`),
                CONSTRAINT `payment_proofs_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `payment_proofs_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
                CONSTRAINT `payment_proofs_attempt_number_check` CHECK (`attempt_number` BETWEEN 1 AND 3),
                CONSTRAINT `payment_proofs_file_size_check` CHECK (`file_size` > 0)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(Connection $db): void
    {
        $db->statement('DROP TABLE IF EXISTS `payment_proofs`');
    }
};
