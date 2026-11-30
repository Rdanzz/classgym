<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Connection;
use App\Core\Database\QueryBuilder;
use App\Enums\RegistrationStatus;
use App\Enums\SessionStatus;
use App\Enums\TestimonialStatus;
use DateTimeImmutable;

final class PublicCatalogModel
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function categories(): array
    {
        return $this->db->select(
            'SELECT `c`.`id`, `c`.`name`, `c`.`slug`, `c`.`description`, `c`.`image_path` FROM `class_categories` `c` '
            . 'WHERE `c`.`is_active` = 1 AND EXISTS (SELECT 1 FROM `gym_classes` `g` WHERE `g`.`category_id` = `c`.`id` AND `g`.`is_active` = 1) '
            . 'ORDER BY `c`.`sort_order`, `c`.`name`',
        );
    }

    public function classesQuery(?int $categoryId): QueryBuilder
    {
        $query = $this->classBaseQuery()->orderBy('class_categories.sort_order')->orderBy('gym_classes.name');

        if ($categoryId !== null) {
            $query->where('gym_classes.category_id', '=', $categoryId);
        }

        return $query;
    }

    public function featuredClasses(int $limit): array
    {
        return $this->classBaseQuery()
            ->where('gym_classes.is_featured', '=', 1)
            ->orderBy('gym_classes.name')
            ->limit($limit)
            ->get();
    }

    public function classBySlug(string $slug): ?array
    {
        return $this->classBaseQuery()->where('gym_classes.slug', '=', $slug)->first();
    }

    public function popularClasses(DateTimeImmutable $since, int $limit): array
    {
        return $this->db->select(
            'SELECT `g`.`id`, `g`.`name`, `g`.`slug`, `g`.`summary`, `g`.`image_path`, `g`.`difficulty`, `g`.`duration_minutes`, `g`.`is_women_only`, '
            . '`c`.`name` AS `category_name`, `i`.`name` AS `instructor_name`, COUNT(`r`.`id`) AS `registrations_count` '
            . 'FROM `class_registrations` `r` '
            . 'INNER JOIN `class_sessions` `s` ON `s`.`id` = `r`.`session_id` '
            . 'INNER JOIN `gym_classes` `g` ON `g`.`id` = `s`.`class_id` '
            . 'INNER JOIN `class_categories` `c` ON `c`.`id` = `g`.`category_id` '
            . 'LEFT JOIN `instructors` `i` ON `i`.`id` = `g`.`default_instructor_id` '
            . 'WHERE `r`.`status` = ? AND `r`.`registered_at` >= ? AND `g`.`is_active` = 1 AND `c`.`is_active` = 1 '
            . 'GROUP BY `g`.`id`, `g`.`name`, `g`.`slug`, `g`.`summary`, `g`.`image_path`, `g`.`difficulty`, `g`.`duration_minutes`, `g`.`is_women_only`, `c`.`name`, `i`.`name` '
            . 'ORDER BY `registrations_count` DESC, `g`.`name` ASC LIMIT ' . max(1, $limit),
            [RegistrationStatus::Registered->value, $since],
        );
    }

    public function upcomingSessions(DateTimeImmutable $from, DateTimeImmutable $until, ?int $categoryId = null, ?int $classId = null, ?int $limit = null): array
    {
        $sql = 'SELECT `s`.`id`, `s`.`session_date`, `s`.`starts_at`, `s`.`ends_at`, `s`.`capacity`, `s`.`registered_count`, '
            . '`g`.`id` AS `class_id`, `g`.`name` AS `class_name`, `g`.`slug` AS `class_slug`, `g`.`is_women_only`, '
            . '`c`.`name` AS `category_name`, `c`.`slug` AS `category_slug`, `i`.`name` AS `instructor_name` '
            . 'FROM `class_sessions` `s` '
            . 'INNER JOIN `gym_classes` `g` ON `g`.`id` = `s`.`class_id` '
            . 'INNER JOIN `class_categories` `c` ON `c`.`id` = `g`.`category_id` '
            . 'INNER JOIN `instructors` `i` ON `i`.`id` = `s`.`instructor_id` '
            . 'WHERE `s`.`status` = ? AND `s`.`starts_at` > ? AND `s`.`session_date` <= ? AND `g`.`is_active` = 1 AND `c`.`is_active` = 1';
        $bindings = [SessionStatus::Scheduled->value, $from, $until->format('Y-m-d')];

        if ($categoryId !== null) {
            $sql .= ' AND `g`.`category_id` = ?';
            $bindings[] = $categoryId;
        }

        if ($classId !== null) {
            $sql .= ' AND `g`.`id` = ?';
            $bindings[] = $classId;
        }

        $sql .= ' ORDER BY `s`.`starts_at`, `g`.`name`';

        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, $limit);
        }

        return $this->db->select($sql, $bindings);
    }

    public function weeklySchedulesForClass(int $classId): array
    {
        return $this->db->select(
            'SELECT `sc`.`day_of_week`, `sc`.`start_time`, `sc`.`end_time`, `i`.`name` AS `instructor_name` FROM `class_schedules` `sc` '
            . 'INNER JOIN `instructors` `i` ON `i`.`id` = `sc`.`instructor_id` '
            . 'WHERE `sc`.`class_id` = ? AND `sc`.`is_active` = 1 ORDER BY `sc`.`day_of_week`, `sc`.`start_time`',
            [$classId],
        );
    }

    public function instructors(?int $limit = null): array
    {
        $sql = 'SELECT `i`.`id`, `i`.`name`, `i`.`specialization`, `i`.`bio`, `i`.`photo_path`, '
            . '(SELECT GROUP_CONCAT(`g`.`name` ORDER BY `g`.`name` SEPARATOR \'|\') FROM `gym_classes` `g` '
            . 'WHERE `g`.`default_instructor_id` = `i`.`id` AND `g`.`is_active` = 1) AS `class_names` '
            . 'FROM `instructors` `i` WHERE `i`.`is_active` = 1 ORDER BY `i`.`name`';

        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, $limit);
        }

        return $this->db->select($sql);
    }

    public function pricing(?int $categoryId = null): array
    {
        $sql = 'SELECT `p`.`id`, `p`.`duration_months`, `p`.`price`, `c`.`id` AS `category_id`, `c`.`name` AS `category_name`, '
            . '`c`.`slug` AS `category_slug`, `c`.`description` AS `category_description` '
            . 'FROM `membership_plans` `p` INNER JOIN `class_categories` `c` ON `c`.`id` = `p`.`category_id` '
            . 'WHERE `p`.`is_active` = 1 AND `c`.`is_active` = 1';
        $bindings = [];

        if ($categoryId !== null) {
            $sql .= ' AND `c`.`id` = ?';
            $bindings[] = $categoryId;
        }

        return $this->db->select($sql . ' ORDER BY `c`.`sort_order`, `c`.`name`, `p`.`duration_months`', $bindings);
    }

    public function featuredTestimonials(int $limit): array
    {
        return $this->db->select(
            'SELECT `t`.`id`, `t`.`rating`, `t`.`content`, `u`.`name` AS `member_name`, `p`.`photo_path` IS NOT NULL AS `has_photo` FROM `testimonials` `t` '
            . 'INNER JOIN `users` `u` ON `u`.`id` = `t`.`user_id` '
            . 'LEFT JOIN `member_profiles` `p` ON `p`.`user_id` = `t`.`user_id` '
            . 'WHERE `t`.`status` = ? AND `t`.`is_featured` = 1 AND `u`.`is_active` = 1 ORDER BY `t`.`reviewed_at` DESC, `t`.`id` DESC LIMIT ' . max(1, $limit),
            [TestimonialStatus::Approved->value],
        );
    }

    public function statistics(): array
    {
        return (array) $this->db->selectOne(
            'SELECT (SELECT COUNT(*) FROM `class_categories` WHERE `is_active` = 1) AS `categories`, '
            . '(SELECT COUNT(*) FROM `class_schedules` `sc` INNER JOIN `gym_classes` `g` ON `g`.`id` = `sc`.`class_id` WHERE `sc`.`is_active` = 1 AND `g`.`is_active` = 1) AS `weekly_sessions`, '
            . '(SELECT COUNT(*) FROM `instructors` WHERE `is_active` = 1) AS `instructors`',
        );
    }

    private function classBaseQuery(): QueryBuilder
    {
        return $this->db->table('gym_classes')
            ->select('gym_classes.*')
            ->selectRaw('`class_categories`.`name` AS `category_name`, `class_categories`.`slug` AS `category_slug`, `instructors`.`name` AS `instructor_name`')
            ->join('class_categories', 'class_categories.id', 'gym_classes.category_id')
            ->leftJoin('instructors', 'instructors.id', 'gym_classes.default_instructor_id')
            ->where('gym_classes.is_active', '=', 1)
            ->where('class_categories.is_active', '=', 1);
    }
}
