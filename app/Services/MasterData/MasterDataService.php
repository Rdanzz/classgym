<?php

declare(strict_types=1);

namespace App\Services\MasterData;

use App\Core\Database\Connection;
use App\Core\Database\Model;
use App\Core\Http\UploadedFile;
use App\Core\Support\Slug;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\RecordNotFoundException;
use App\Services\Storage\FileUploadService;
use App\Services\Storage\StoragePathResolver;
use App\Services\Storage\StoredFile;
use App\Services\System\ActivityLogger;
use Throwable;

abstract class MasterDataService
{
    public function __construct(
        protected readonly Connection $db,
        protected readonly ActivityLogger $activity,
        protected readonly FileUploadService $uploads,
    ) {
    }

    abstract protected function model(): Model;

    abstract protected function subjectType(): string;

    abstract protected function references(): array;

    abstract protected function describe(array $record): string;

    protected function imageColumn(): ?string
    {
        return null;
    }

    protected function afterToggle(int $id, bool $active): void
    {
    }

    public function find(int $id): array
    {
        return $this->model()->find($id) ?? throw new RecordNotFoundException();
    }

    public function toggle(int $id): bool
    {
        return $this->db->transaction(function () use ($id): bool {
            $record = $this->lock($id);
            $activate = (int) $record['is_active'] !== 1;

            $this->model()->update($id, ['is_active' => $activate ? 1 : 0]);
            $this->activity->log(
                $this->subjectType() . ($activate ? '.activated' : '.deactivated'),
                ($activate ? 'Mengaktifkan ' : 'Menonaktifkan ') . $this->describe($record) . '.',
                $this->subjectType(),
                $id,
            );

            $this->afterToggle($id, $activate);

            return $activate;
        });
    }

    public function delete(int $id): void
    {
        $this->db->transaction(function () use ($id): void {
            $record = $this->lock($id);

            if ($this->isReferenced($id)) {
                throw new BusinessRuleException('BR-MST-01', 'master.delete_blocked', ['name' => $this->describe($record)]);
            }

            $this->model()->delete($id);
            $this->activity->log($this->subjectType() . '.deleted', 'Menghapus ' . $this->describe($record) . '.', $this->subjectType(), $id);

            $column = $this->imageColumn();

            if ($column !== null) {
                $path = $record[$column] ?? null;
                $this->db->afterCommit(fn () => $this->uploads->delete(StoragePathResolver::VISIBILITY_PUBLIC, $path));
            }
        });
    }

    public function isReferenced(int $id): bool
    {
        foreach ($this->references() as [$table, $column]) {
            if ($this->db->table($table)->where($column, '=', $id)->exists()) {
                return true;
            }
        }

        return false;
    }

    protected function lock(int $id): array
    {
        return $this->model()->query()->where('id', '=', $id)->lockForUpdate()->first()
            ?? throw new RecordNotFoundException();
    }

    protected function persistWithImage(?UploadedFile $image, string $uploadType, string $field, callable $operation): mixed
    {
        $stored = $image !== null && $image->isPresent() ? $this->uploads->store($image, $uploadType, $field) : null;

        try {
            return $this->db->transaction(fn () => $operation($stored));
        } catch (Throwable $exception) {
            if ($stored !== null) {
                $this->uploads->delete($stored->visibility, $stored->path);
            }

            throw $exception;
        }
    }

    protected function nextImagePath(?StoredFile $stored, ?string $currentPath, bool $remove): ?string
    {
        if ($stored === null && !$remove) {
            return $currentPath;
        }

        if ($currentPath !== null) {
            $this->db->afterCommit(fn () => $this->uploads->delete(StoragePathResolver::VISIBILITY_PUBLIC, $currentPath));
        }

        return $stored?->path;
    }

    protected function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Slug::from($source);
        $base = $base !== '' ? $base : $this->subjectType();
        $candidate = $base;
        $suffix = 2;

        while ($this->slugTaken($candidate, $ignoreId)) {
            $candidate = substr($base, 0, 90) . '-' . $suffix++;
        }

        return $candidate;
    }

    protected function logChange(string $event, int $id, array $record): void
    {
        $verb = $event === 'created' ? 'Menambahkan ' : 'Memperbarui ';

        $this->activity->log($this->subjectType() . '.' . $event, $verb . $this->describe($record) . '.', $this->subjectType(), $id);
    }

    private function slugTaken(string $slug, ?int $ignoreId): bool
    {
        $query = $this->model()->query()->where('slug', '=', $slug);

        if ($ignoreId !== null) {
            $query->where('id', '<>', $ignoreId);
        }

        return $query->exists();
    }
}
