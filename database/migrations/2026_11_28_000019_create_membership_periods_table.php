<?php

declare(strict_types=1);

use App\Core\Database\Connection;
use App\Core\Database\Migration;

return new class implements Migration {
    public function up(Connection $db): void
    {
        $db->statement(<<<'SQL'
            CREATE TABLE `membership_periods` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `membership_id` BIGINT UNSIGNED NOT NULL,
                `payment_id` BIGINT UNSIGNED NOT NULL,
                `period_number` TINYINT UNSIGNED NOT NULL,
                `starts_on` DATE NOT NULL,
                `ends_on` DATE NOT NULL,
                `amount` INT UNSIGNED NOT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `membership_periods_membership_id_starts_on_unique` (`membership_id`, `starts_on`),
                UNIQUE KEY `membership_periods_payment_id_period_number_unique` (`payment_id`, `period_number`),
                KEY `membership_periods_membership_id_starts_on_ends_on_index` (`membership_id`, `starts_on`, `ends_on`),
                KEY `membership_periods_starts_on_index` (`starts_on`),
                CONSTRAINT `membership_periods_membership_id_foreign` FOREIGN KEY (`membership_id`) REFERENCES `memberships` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `membership_periods_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `membership_periods_date_range_check` CHECK (`ends_on` >= `starts_on`),
                CONSTRAINT `membership_periods_period_number_check` CHECK (`period_number` BETWEEN 1 AND 12)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(Connection $db): void
    {
        $db->statement('DROP TABLE IF EXISTS `membership_periods`');
    }
};
