<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;
use App\Core\Database\QueryBuilder;

final class ClassCategoryModel extends Model
{
    protected string $table = 'class_categories';

    protected array $fillable = ['name', 'slug', 'description', 'image_path', 'sort_order', 'is_active'];

    public function listQuery(?string $search, ?bool $active): QueryBuilder
    {
        $query = $this->db->table('class_categories')
            ->select('class_categories.*')
            ->selectRaw('(SELECT COUNT(*) FROM `gym_classes` WHERE `gym_classes`.`category_id` = `class_categories`.`id`) AS `classes_count`')
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($search !== null && $search !== '') {
            $query->where('name', 'LIKE', '%' . $search . '%');
        }

        if ($active !== null) {
            $query->where('is_active', '=', $active ? 1 : 0);
        }

        return $query;
    }

    public function options(?int $includeId = null): array
    {
        $query = $this->query()->select('id', 'name')->orderBy('sort_order')->orderBy('name');

        if ($includeId !== null) {
            $query->whereRaw('`is_active` = 1 OR `id` = ?', [$includeId]);
        } else {
            $query->where('is_active', '=', 1);
        }

        return array_column($query->get(), 'name', 'id');
    }
}
