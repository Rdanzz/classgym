<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;
use App\Core\Database\QueryBuilder;

final class GymClassModel extends Model
{
    protected string $table = 'gym_classes';

    protected array $fillable = [
        'category_id',
        'default_instructor_id',
        'name',
        'slug',
        'summary',
        'description',
        'image_path',
        'difficulty',
        'duration_minutes',
        'default_capacity',
        'is_women_only',
        'is_featured',
        'is_active',
    ];

    public function listQuery(?string $search, ?bool $active, ?int $categoryId): QueryBuilder
    {
        $query = $this->db->table('gym_classes')
            ->select('gym_classes.*')
            ->selectRaw('`class_categories`.`name` AS `category_name`, `instructors`.`name` AS `instructor_name`')
            ->orderBy('gym_classes.name');

        $query = $this->withJoins($query);

        if ($search !== null && $search !== '') {
            $query->where('gym_classes.name', 'LIKE', '%' . $search . '%');
        }

        if ($active !== null) {
            $query->where('gym_classes.is_active', '=', $active ? 1 : 0);
        }

        if ($categoryId !== null) {
            $query->where('gym_classes.category_id', '=', $categoryId);
        }

        return $query;
    }

    private function withJoins(QueryBuilder $query): QueryBuilder
    {
        return $query->join('class_categories', 'class_categories.id', 'gym_classes.category_id')
            ->leftJoin('instructors', 'instructors.id', 'gym_classes.default_instructor_id');
    }
}
