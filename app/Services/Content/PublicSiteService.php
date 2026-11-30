<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Models\PublicCatalogModel;

final class PublicSiteService
{
    private const SOCIAL_KEYS = [
        'instagram' => 'social.instagram',
        'tiktok' => 'social.tiktok',
        'facebook' => 'social.facebook',
    ];

    private ?array $profile = null;

    public function __construct(
        private readonly GymSettingService $settings,
        private readonly PublicCatalogModel $catalog,
    ) {
    }

    public function profile(): array
    {
        if ($this->profile !== null) {
            return $this->profile;
        }

        $settings = $this->settings->all();
        $branch = $this->settings->primaryBranch();
        $whatsapp = $settings['contact.whatsapp'];
        $hours = array_values(array_filter([
            ['days' => __('public.hours.weekdays'), 'time' => $settings['hours.weekdays']],
            ['days' => __('public.hours.weekend'), 'time' => $settings['hours.weekend']],
        ], static fn (array $row): bool => !empty($row['time'])));

        $socials = [];

        foreach (self::SOCIAL_KEYS as $name => $key) {
            if (!empty($settings[$key])) {
                $socials[] = ['label' => __('public.social.' . $name), 'url' => $settings[$key]];
            }
        }

        return $this->profile = [
            'name' => $settings['gym.name'] ?? 'Hihu Gym',
            'tagline' => $settings['gym.tagline'],
            'description' => $settings['gym.description'],
            'vision' => $settings['gym.vision'],
            'mission' => $settings['gym.mission'],
            'hero_title' => $settings['hero.title'],
            'hero_subtitle' => $settings['hero.subtitle'],
            'about' => $settings['about.content'],
            'facilities' => $this->splitList($settings['about.facilities']),
            'address' => $settings['contact.address'] ?? $branch['address'] ?? null,
            'phone' => $settings['contact.phone'],
            'whatsapp' => $whatsapp,
            'whatsapp_url' => $whatsapp !== null ? 'https://wa.me/' . ltrim($whatsapp, '+') : null,
            'email' => $settings['contact.email'],
            'maps_url' => $settings['contact.maps_embed_url'],
            'hours' => $hours,
            'socials' => $socials,
            'logo_path' => $settings['gym.logo_path'],
        ];
    }

    public function pricingByCategory(?int $categoryId = null): array
    {
        $groups = [];

        foreach ($this->catalog->pricing($categoryId) as $plan) {
            $id = (int) $plan['category_id'];
            $groups[$id] ??= [
                'category_id' => $id,
                'category' => $plan['category_name'],
                'slug' => $plan['category_slug'],
                'description' => $plan['category_description'],
                'plans' => [],
            ];
            $groups[$id]['plans'][] = ['id' => (int) $plan['id'], 'months' => (int) $plan['duration_months'], 'price' => (int) $plan['price']];
        }

        return array_values($groups);
    }

    public function sessionsByDate(array $sessions): array
    {
        $grouped = [];

        foreach ($sessions as $session) {
            $grouped[$session['session_date']][] = $session;
        }

        return $grouped;
    }

    private function splitList(?string $value): array
    {
        if ($value === null || trim($value) === '') {
            return [];
        }

        $items = preg_split('/\s*(?:,|\n|;)\s*(?:dan\s+)?/u', trim($value)) ?: [];

        return array_values(array_filter(array_map(
            static fn (string $item): string => rtrim(preg_replace('/^dan\s+/u', '', $item) ?? $item, '.'),
            $items,
        ), static fn (string $item): bool => $item !== ''));
    }
}
