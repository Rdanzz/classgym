<?php

declare(strict_types=1);

namespace App\Services\MasterData;

use App\Core\Database\Connection;
use App\Core\Database\Model;
use App\Core\Http\UploadedFile;
use App\Models\GymClassModel;
use App\Services\Classes\ClassSessionGenerator;
use App\Services\Storage\FileUploadService;
use App\Services\Storage\StoredFile;
use App\Services\System\ActivityLogger;

final class GymClassService extends MasterDataService
{
    public function __construct(
        Connection $db,
        ActivityLogger $activity,
        FileUploadService $uploads,
        private readonly GymClassModel $classes,
        private readonly ClassSessionGenerator $generator,
    ) {
        parent::__construct($db, $activity, $uploads);
    }

    public function create(array $data, ?UploadedFile $image): int
    {
        return $this->persistWithImage($image, 'class_image', 'image', function (?StoredFile $stored) use ($data): int {
            $attributes = $this->attributes($data, null);
            $attributes['image_path'] = $stored?->path;
            $id = $this->classes->insert($attributes);
            $this->logChange('created', $id, $attributes);

            return $id;
        });
    }

    public function update(int $id, array $data, ?UploadedFile $image, bool $removeImage): void
    {
        $this->persistWithImage($image, 'class_image', 'image', function (?StoredFile $stored) use ($id, $data, $removeImage): void {
            $current = $this->lock($id);
            $attributes = $this->attributes($data, $id);
            $attributes['image_path'] = $this->nextImagePath($stored, $current['image_path'], $removeImage);
            $this->classes->update($id, $attributes);
            $this->logChange('updated', $id, $attributes);
            $this->generator->generate();
        });
    }

    protected function afterToggle(int $id, bool $active): void
    {
        $this->generator->generate();
    }

    protected function model(): Model
    {
        return $this->classes;
    }

    protected function subjectType(): string
    {
        return 'gym_class';
    }

    protected function references(): array
    {
        return [
            ['class_schedules', 'class_id'],
            ['class_sessions', 'class_id'],
        ];
    }

    protected function describe(array $record): string
    {
        return 'kelas ' . $record['name'];
    }

    protected function imageColumn(): ?string
    {
        return 'image_path';
    }

    private function attributes(array $data, ?int $id): array
    {
        return [
            'category_id' => (int) $data['category_id'],
            'default_instructor_id' => isset($data['default_instructor_id']) ? (int) $data['default_instructor_id'] : null,
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['slug'] ?? $data['name'], $id),
            'summary' => $data['summary'],
            'description' => $data['description'],
            'difficulty' => $data['difficulty'],
            'duration_minutes' => (int) $data['duration_minutes'],
            'default_capacity' => (int) $data['default_capacity'],
            'is_women_only' => ($data['is_women_only'] ?? false) ? 1 : 0,
            'is_featured' => ($data['is_featured'] ?? false) ? 1 : 0,
            'is_active' => ($data['is_active'] ?? false) ? 1 : 0,
        ];
    }
}
