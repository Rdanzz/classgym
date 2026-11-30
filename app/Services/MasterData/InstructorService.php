<?php

declare(strict_types=1);

namespace App\Services\MasterData;

use App\Core\Database\Connection;
use App\Core\Database\Model;
use App\Core\Http\UploadedFile;
use App\Models\InstructorModel;
use App\Services\Storage\FileUploadService;
use App\Services\Storage\StoredFile;
use App\Services\System\ActivityLogger;

final class InstructorService extends MasterDataService
{
    public function __construct(
        Connection $db,
        ActivityLogger $activity,
        FileUploadService $uploads,
        private readonly InstructorModel $instructors,
    ) {
        parent::__construct($db, $activity, $uploads);
    }

    public function create(array $data, ?UploadedFile $photo): int
    {
        return $this->persistWithImage($photo, 'instructor_photo', 'photo', function (?StoredFile $stored) use ($data): int {
            $attributes = $this->attributes($data, null);
            $attributes['photo_path'] = $stored?->path;
            $id = $this->instructors->insert($attributes);
            $this->logChange('created', $id, $attributes);

            return $id;
        });
    }

    public function update(int $id, array $data, ?UploadedFile $photo, bool $removePhoto): void
    {
        $this->persistWithImage($photo, 'instructor_photo', 'photo', function (?StoredFile $stored) use ($id, $data, $removePhoto): void {
            $current = $this->lock($id);
            $attributes = $this->attributes($data, $id);
            $attributes['photo_path'] = $this->nextImagePath($stored, $current['photo_path'], $removePhoto);
            $this->instructors->update($id, $attributes);
            $this->logChange('updated', $id, $attributes);
        });
    }

    protected function model(): Model
    {
        return $this->instructors;
    }

    protected function subjectType(): string
    {
        return 'instructor';
    }

    protected function references(): array
    {
        return [
            ['gym_classes', 'default_instructor_id'],
            ['class_schedules', 'instructor_id'],
            ['class_sessions', 'instructor_id'],
        ];
    }

    protected function describe(array $record): string
    {
        return 'instruktur ' . $record['name'];
    }

    protected function imageColumn(): ?string
    {
        return 'photo_path';
    }

    private function attributes(array $data, ?int $id): array
    {
        return [
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['slug'] ?? $data['name'], $id),
            'specialization' => $data['specialization'],
            'bio' => $data['bio'] ?? null,
            'is_active' => ($data['is_active'] ?? false) ? 1 : 0,
        ];
    }
}
