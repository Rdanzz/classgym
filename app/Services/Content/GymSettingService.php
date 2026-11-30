<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Core\Database\Connection;
use App\Core\Exceptions\ValidationException;
use App\Core\Http\UploadedFile;
use App\Enums\GymSettingKey;
use App\Models\BranchModel;
use App\Models\GymSettingModel;
use App\Services\Storage\FileUploadService;
use App\Services\Storage\StoragePathResolver;
use App\Services\System\ActivityLogger;
use InvalidArgumentException;
use Throwable;

final class GymSettingService
{
    public const FIELD_RULES = [
        'gym.name' => 'required|string|plain_text|between:2,100',
        'gym.tagline' => 'nullable|string|plain_text|max:150',
        'gym.description' => 'nullable|string|plain_text|max:1000',
        'gym.vision' => 'nullable|string|plain_text|max:500',
        'gym.mission' => 'nullable|string|plain_text|max:500',
        'hero.title' => 'nullable|string|plain_text|max:120',
        'hero.subtitle' => 'nullable|string|plain_text|max:255',
        'about.content' => 'nullable|string|plain_text|max:2000',
        'about.facilities' => 'nullable|string|plain_text|max:500',
        'contact.address' => 'nullable|string|plain_text|max:255',
        'contact.phone' => 'nullable|phone_id',
        'contact.whatsapp' => 'nullable|phone_id',
        'contact.email' => 'nullable|email',
        'contact.maps_embed_url' => 'nullable|https_url',
        'hours.weekdays' => 'nullable|string|plain_text|max:50',
        'hours.weekend' => 'nullable|string|plain_text|max:50',
        'social.instagram' => 'nullable|https_url',
        'social.tiktok' => 'nullable|https_url',
        'social.facebook' => 'nullable|https_url',
    ];

    public const BRANCH_RULES = [
        'branch_name' => 'required|string|plain_text|between:3,100',
        'branch_address' => 'required|string|plain_text|between:10,255',
        'branch_phone' => 'nullable|phone_id',
    ];

    private const MAPS_EMBED_PREFIX = 'https://www.google.com/maps/embed';

    public function __construct(
        private readonly GymSettingModel $settings,
        private readonly BranchModel $branches,
        private readonly FileUploadService $uploads,
        private readonly Connection $db,
        private readonly ActivityLogger $activity,
    ) {
    }

    public static function fieldName(string $key): string
    {
        return str_replace('.', '_', $key);
    }

    public function all(): array
    {
        $values = $this->settings->allValues();
        $settings = [];

        foreach (GymSettingKey::cases() as $key) {
            $settings[$key->value] = $values[$key->value] ?? null;
        }

        return $settings;
    }

    public function get(GymSettingKey $key): ?string
    {
        return $this->all()[$key->value];
    }

    public function primaryBranch(): ?array
    {
        return $this->branches->primary();
    }

    public function update(array $fields, array $branch, ?UploadedFile $logo, bool $removeLogo, int $adminId): void
    {
        $mapsUrl = $fields['contact.maps_embed_url'] ?? null;

        if ($mapsUrl !== null && !str_starts_with($mapsUrl, self::MAPS_EMBED_PREFIX)) {
            throw ValidationException::withMessages([self::fieldName('contact.maps_embed_url') => __('admin.settings.maps_invalid')]);
        }

        $stored = $logo !== null && $logo->isPresent() ? $this->uploads->store($logo, 'gym_logo', 'logo') : null;

        try {
            $this->db->transaction(function () use ($fields, $branch, $stored, $removeLogo, $adminId): void {
                foreach ($fields as $key => $value) {
                    $this->set($key, $value === null ? null : (string) $value, $adminId);
                }

                $this->updateLogo($stored?->path, $removeLogo, $adminId);
                $this->updatePrimaryBranch($branch);
                $this->activity->log('settings.updated', 'Memperbarui pengaturan gym.', 'gym_settings', null, ['keys' => array_keys($fields)]);
            });
        } catch (Throwable $exception) {
            if ($stored !== null) {
                $this->uploads->delete($stored->visibility, $stored->path);
            }

            throw $exception;
        }
    }

    public function set(string $key, ?string $value, ?int $updatedBy): void
    {
        $settingKey = GymSettingKey::tryFrom($key);

        if ($settingKey === null || ($updatedBy !== null && !$settingKey->isEditableByAdmin())) {
            throw new InvalidArgumentException("Setting key [{$key}] is not allowed.");
        }

        $this->settings->upsert($key, $value, $updatedBy);
    }

    private function updateLogo(?string $newPath, bool $remove, int $adminId): void
    {
        if ($newPath === null && !$remove) {
            return;
        }

        $currentPath = $this->all()[GymSettingKey::GymLogoPath->value];
        $this->settings->upsert(GymSettingKey::GymLogoPath->value, $newPath, $adminId);

        if ($currentPath !== null) {
            $this->db->afterCommit(fn () => $this->uploads->delete(StoragePathResolver::VISIBILITY_PUBLIC, $currentPath));
        }
    }

    private function updatePrimaryBranch(array $branch): void
    {
        $primary = $this->branches->primary();

        if ($primary === null) {
            return;
        }

        $this->branches->update((int) $primary['id'], [
            'name' => $branch['branch_name'],
            'address' => $branch['branch_address'],
            'phone' => $branch['branch_phone'] ?? null,
        ]);
    }
}
