<?php

declare(strict_types=1);

use App\Core\Database\Connection;
use App\Core\Database\Migration;

return new class implements Migration {
    public function up(Connection $db): void
    {
        $db->statement(<<<'SQL'
            CREATE TABLE `membership_plans` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `category_id` INT UNSIGNED NOT NULL,
                `duration_months` TINYINT UNSIGNED NOT NULL,
                `price` INT UNSIGNED NOT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `membership_plans_category_id_duration_months_unique` (`category_id`, `duration_months`),
                CONSTRAINT `membership_plans_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `class_categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `membership_plans_duration_months_check` CHECK (`duration_months` IN (1, 3, 6, 12)),
                CONSTRAINT `membership_plans_price_check` CHECK (`price` > 0)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(Connection $db): void
    {
        $db->statement('DROP TABLE IF EXISTS `membership_plans`');
    }
};
