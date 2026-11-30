<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;
use App\Core\Database\QueryBuilder;

final class BankAccountModel extends Model
{
    protected string $table = 'bank_accounts';

    protected array $fillable = ['bank_name', 'account_number', 'account_holder', 'sort_order', 'is_active'];

    public function listQuery(?bool $active): QueryBuilder
    {
        $query = $this->query()->orderBy('sort_order')->orderBy('bank_name');

        if ($active !== null) {
            $query->where('is_active', '=', $active ? 1 : 0);
        }

        return $query;
    }

    public function existsWithNumber(string $bankName, string $accountNumber, ?int $ignoreId = null): bool
    {
        $query = $this->query()->where('bank_name', '=', $bankName)->where('account_number', '=', $accountNumber);

        if ($ignoreId !== null) {
            $query->where('id', '<>', $ignoreId);
        }

        return $query->exists();
    }
}
