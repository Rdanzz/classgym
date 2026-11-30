<?php

declare(strict_types=1);

namespace App\Services\Member;

use App\Core\Database\Connection;
use App\Core\Http\UploadedFile;
use App\Core\Support\Clock;
use App\Models\MemberProfileModel;
use App\Models\UserModel;
use App\Services\Storage\FileUploadService;
use App\Services\Storage\StoragePathResolver;
use App\Services\System\ActivityLogger;
use RuntimeException;
use Throwable;

final class ProfileService
{
    public const COMPLETION_REDIRECT_KEY = '_profile_redirect';

    public const CHECKOUT_REQUIRED_FIELDS = ['birth_date', 'address', 'emergency_contact_name', 'emergency_contact_phone'];

    private const EDITABLE_PROFILE_FIELDS = [
        'phone',
        'birth_date',
        'address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'health_notes',
    ];

    public function __construct(
        private readonly UserModel $users,
        private readonly MemberProfileModel $profiles,
        private readonly FileUploadService $uploads,
        private readonly StoragePathResolver $paths,
        private readonly Connection $db,
        private readonly Clock $clock,
        private readonly ActivityLogger $activity,
    ) {
    }

    public function profileOf(int $userId): array
    {
        $user = $this->users->find($userId);
        $profile = $this->profiles->findForUser($userId);

        if ($user === null || $profile === null) {
            throw new RuntimeException('Member profile was not found.');
        }

        return array_merge($profile, [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'email_verified_at' => $user['email_verified_at'],
        ]);
    }

    public function isComplete(int $userId): bool
    {
        return ($this->profiles->findForUser($userId)['profile_completed_at'] ?? null) !== null;
    }

    public function update(int $userId, array $data): void
    {
        $this->db->transaction(function () use ($userId, $data): void {
            if (array_key_exists('name', $data)) {
                $this->users->update($userId, ['name' => $data['name']]);
            }

            $current = $this->profiles->findForUser($userId) ?? throw new RuntimeException('Member profile was not found.');
            $changes = array_intersect_key($data, array_flip(self::EDITABLE_PROFILE_FIELDS));
            $merged = array_merge($current, $changes);
            $changes['profile_completed_at'] = $this->completionTimestamp($merged, $current['profile_completed_at']);

            $this->profiles->update($userId, $changes);
            $this->activity->log('profile.updated', 'Profil member diperbarui.', 'user', $userId, [
                'fields' => array_values(array_diff(array_keys($data), ['health_notes'])),
            ]);
        });
    }

    public function updatePhoto(int $userId, UploadedFile $photo): void
    {
        $stored = $this->uploads->store($photo, 'profile_photo', 'photo');
        $previousPath = $this->profiles->findForUser($userId)['photo_path'] ?? null;

        try {
            $this->db->transaction(function () use ($userId, $stored, $previousPath): void {
                $this->profiles->update($userId, ['photo_path' => $stored->path]);
                $this->activity->log('profile.photo_updated', 'Foto profil diperbarui.', 'user', $userId);
                $this->db->afterCommit(fn () => $this->uploads->delete(StoragePathResolver::VISIBILITY_PRIVATE, $previousPath));
            });
        } catch (Throwable $exception) {
            $this->uploads->delete($stored->visibility, $stored->path);

            throw $exception;
        }
    }

    public function photoFile(int $userId): ?array
    {
        $path = $this->profiles->findForUser($userId)['photo_path'] ?? null;

        if ($path === null || !$this->paths->exists(StoragePathResolver::VISIBILITY_PRIVATE, $path)) {
            return null;
        }

        $absolute = $this->paths->absolute(StoragePathResolver::VISIBILITY_PRIVATE, $path);

        return ['path' => $absolute, 'mime' => (string) mime_content_type($absolute)];
    }

    private function completionTimestamp(array $profile, mixed $currentTimestamp): mixed
    {
        foreach (self::CHECKOUT_REQUIRED_FIELDS as $field) {
            if (($profile[$field] ?? null) === null || $profile[$field] === '') {
                return null;
            }
        }

        return $currentTimestamp ?? $this->clock->now();
    }
}
