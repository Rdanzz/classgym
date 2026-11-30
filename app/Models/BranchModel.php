<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;

final class BranchModel extends Model
{
    protected string $table = 'branches';

    protected array $fillable = ['name', 'slug', 'address', 'phone', 'is_active'];

    public function primary(): ?array
    {
        return $this->query()->where('is_active', '=', 1)->orderBy('id')->first();
    }
}
