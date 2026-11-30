<?php

declare(strict_types=1);

namespace App\Services\MasterData;

use App\Core\Database\Connection;
use App\Core\Database\Model;
use App\Core\Exceptions\ValidationException;
use App\Models\MembershipPlanModel;
use App\Services\Storage\FileUploadService;
use App\Services\System\ActivityLogger;

final class MembershipPlanService extends MasterDataService
{
    public const DURATIONS = [1, 3, 6, 12];

    public function __construct(
        Connection $db,
        ActivityLogger $activity,
        FileUploadService $uploads,
        private readonly MembershipPlanModel $plans,
    ) {
        parent::__construct($db, $activity, $uploads);
    }

    public function create(array $data): int
    {
        return $this->db->transaction(function () use ($data): int {
            $this->assertUnique((int) $data['category_id'], (int) $data['duration_months'], null);
            $attributes = $this->attributes($data);
            $id = $this->plans->insert($attributes);
            $this->logChange('created', $id, $attributes);

            return $id;
        });
    }

    public function update(int $id, array $data): void
    {
        $this->db->transaction(function () use ($id, $data): void {
            $this->lock($id);
            $this->assertUnique((int) $data['category_id'], (int) $data['duration_months'], $id);
            $attributes = $this->attributes($data);
            $this->plans->update($id, $attributes);
            $this->logChange('updated', $id, $attributes);
        });
    }

    protected function model(): Model
    {
        return $this->plans;
    }

    protected function subjectType(): string
    {
        return 'membership_plan';
    }

    protected function references(): array
    {
        return [['payments', 'plan_id']];
    }

    protected function describe(array $record): string
    {
        return 'paket ' . $record['duration_months'] . ' bulan (kategori #' . $record['category_id'] . ')';
    }

    private function assertUnique(int $categoryId, int $months, ?int $ignoreId): void
    {
        if ($this->plans->existsForCategoryAndDuration($categoryId, $months, $ignoreId)) {
            throw ValidationException::withMessages(['duration_months' => __('admin.plans.duplicate')]);
        }
    }

    private function attributes(array $data): array
    {
        return [
            'category_id' => (int) $data['category_id'],
            'duration_months' => (int) $data['duration_months'],
            'price' => (int) $data['price'],
            'is_active' => ($data['is_active'] ?? false) ? 1 : 0,
        ];
    }
}
