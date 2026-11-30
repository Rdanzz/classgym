<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;
use App\Core\Database\QueryBuilder;

final class MembershipPlanModel extends Model
{
    protected string $table = 'membership_plans';

    protected array $fillable = ['category_id', 'duration_months', 'price', 'is_active'];

    public function listQuery(?int $categoryId, ?bool $active): QueryBuilder
    {
        $query = $this->db->table('membership_plans')
            ->select('membership_plans.*')
            ->selectRaw('`class_categories`.`name` AS `category_name`')
            ->join('class_categories', 'class_categories.id', 'membership_plans.category_id')
            ->orderBy('class_categories.sort_order')
            ->orderBy('class_categories.name')
            ->orderBy('membership_plans.duration_months');

        if ($categoryId !== null) {
            $query->where('membership_plans.category_id', '=', $categoryId);
        }

        if ($active !== null) {
            $query->where('membership_plans.is_active', '=', $active ? 1 : 0);
        }

        return $query;
    }

    public function existsForCategoryAndDuration(int $categoryId, int $months, ?int $ignoreId = null): bool
    {
        $query = $this->query()->where('category_id', '=', $categoryId)->where('duration_months', '=', $months);

        if ($ignoreId !== null) {
            $query->where('id', '<>', $ignoreId);
        }

        return $query->exists();
    }
}
