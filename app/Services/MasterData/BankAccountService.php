<?php

declare(strict_types=1);

namespace App\Services\MasterData;

use App\Core\Database\Connection;
use App\Core\Database\Model;
use App\Core\Exceptions\ValidationException;
use App\Models\BankAccountModel;
use App\Services\Storage\FileUploadService;
use App\Services\System\ActivityLogger;

final class BankAccountService extends MasterDataService
{
    public function __construct(
        Connection $db,
        ActivityLogger $activity,
        FileUploadService $uploads,
        private readonly BankAccountModel $accounts,
    ) {
        parent::__construct($db, $activity, $uploads);
    }

    public function create(array $data): int
    {
        return $this->db->transaction(function () use ($data): int {
            $this->assertUnique($data, null);
            $attributes = $this->attributes($data);
            $id = $this->accounts->insert($attributes);
            $this->logChange('created', $id, $attributes);

            return $id;
        });
    }

    public function update(int $id, array $data): void
    {
        $this->db->transaction(function () use ($id, $data): void {
            $this->lock($id);
            $this->assertUnique($data, $id);
            $attributes = $this->attributes($data);
            $this->accounts->update($id, $attributes);
            $this->logChange('updated', $id, $attributes);
        });
    }

    protected function model(): Model
    {
        return $this->accounts;
    }

    protected function subjectType(): string
    {
        return 'bank_account';
    }

    protected function references(): array
    {
        return [['payments', 'bank_account_id']];
    }

    protected function describe(array $record): string
    {
        return 'rekening ' . $record['bank_name'] . ' ' . $record['account_number'];
    }

    private function assertUnique(array $data, ?int $ignoreId): void
    {
        if ($this->accounts->existsWithNumber($data['bank_name'], $data['account_number'], $ignoreId)) {
            throw ValidationException::withMessages(['account_number' => __('admin.bank_accounts.duplicate')]);
        }
    }

    private function attributes(array $data): array
    {
        return [
            'bank_name' => $data['bank_name'],
            'account_number' => $data['account_number'],
            'account_holder' => $data['account_holder'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => ($data['is_active'] ?? false) ? 1 : 0,
        ];
    }
}
