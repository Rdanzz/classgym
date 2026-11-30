<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;
use App\Core\Database\QueryBuilder;

final class InstructorModel extends Model
{
    protected string $table = 'instructors';

    protected array $fillable = ['name', 'slug', 'specialization', 'bio', 'photo_path', 'is_active'];

    public function listQuery(?string $search, ?bool $active): QueryBuilder
    {
        $query = $this->query()->orderBy('name');

        if ($search !== null && $search !== '') {
            $query->whereRaw('(`name` LIKE ? OR `specialization` LIKE ?)', ['%' . $search . '%', '%' . $search . '%']);
        }

        if ($active !== null) {
            $query->where('is_active', '=', $active ? 1 : 0);
        }

        return $query;
    }

    public function options(?int $includeId = null): array
    {
        $query = $this->query()->select('id', 'name')->orderBy('name');

        if ($includeId !== null) {
            $query->whereRaw('`is_active` = 1 OR `id` = ?', [$includeId]);
        } else {
            $query->where('is_active', '=', 1);
        }

        return array_column($query->get(), 'name', 'id');
    }
}
