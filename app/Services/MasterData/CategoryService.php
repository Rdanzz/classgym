<?php

declare(strict_types=1);

namespace App\Services\MasterData;

use App\Core\Database\Connection;
use App\Core\Database\Model;
use App\Core\Http\UploadedFile;
use App\Models\ClassCategoryModel;
use App\Services\Storage\FileUploadService;
use App\Services\Storage\StoredFile;
use App\Services\System\ActivityLogger;

final class CategoryService extends MasterDataService
{
    public function __construct(
        Connection $db,
        ActivityLogger $activity,
        FileUploadService $uploads,
        private readonly ClassCategoryModel $categories,
    ) {
        parent::__construct($db, $activity, $uploads);
    }

    public function create(array $data, ?UploadedFile $image): int
    {
        return $this->persistWithImage($image, 'category_image', 'image', function (?StoredFile $stored) use ($data): int {
            $attributes = $this->attributes($data, null);
            $attributes['image_path'] = $stored?->path;
            $id = $this->categories->insert($attributes);
            $this->logChange('created', $id, $attributes);

            return $id;
        });
    }

    public function update(int $id, array $data, ?UploadedFile $image, bool $removeImage): void
    {
        $this->persistWithImage($image, 'category_image', 'image', function (?StoredFile $stored) use ($id, $data, $removeImage): void {
            $current = $this->lock($id);
            $attributes = $this->attributes($data, $id);
            $attributes['image_path'] = $this->nextImagePath($stored, $current['image_path'], $removeImage);
            $this->categories->update($id, $attributes);
            $this->logChange('updated', $id, $attributes);
        });
    }

    protected function model(): Model
    {
        return $this->categories;
    }

    protected function subjectType(): string
    {
        return 'class_category';
    }

    protected function references(): array
    {
        return [
            ['gym_classes', 'category_id'],
            ['membership_plans', 'category_id'],
            ['memberships', 'category_id'],
            ['payments', 'category_id'],
        ];
    }

    protected function describe(array $record): string
    {
        return 'kategori ' . $record['name'];
    }

    protected function imageColumn(): ?string
    {
        return 'image_path';
    }

    private function attributes(array $data, ?int $id): array
    {
        return [
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['slug'] ?? $data['name'], $id),
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => ($data['is_active'] ?? false) ? 1 : 0,
        ];
    }
}
