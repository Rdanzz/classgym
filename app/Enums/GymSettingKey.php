<?php

declare(strict_types=1);

namespace App\Enums;

enum GymSettingKey: string
{
    case GymName = 'gym.name';
    case GymTagline = 'gym.tagline';
    case GymDescription = 'gym.description';
    case GymVision = 'gym.vision';
    case GymMission = 'gym.mission';
    case GymLogoPath = 'gym.logo_path';
    case HeroTitle = 'hero.title';
    case HeroSubtitle = 'hero.subtitle';
    case AboutContent = 'about.content';
    case AboutFacilities = 'about.facilities';
    case ContactAddress = 'contact.address';
    case ContactPhone = 'contact.phone';
    case ContactWhatsapp = 'contact.whatsapp';
    case ContactEmail = 'contact.email';
    case ContactMapsEmbedUrl = 'contact.maps_embed_url';
    case HoursWeekdays = 'hours.weekdays';
    case HoursWeekend = 'hours.weekend';
    case SocialInstagram = 'social.instagram';
    case SocialTiktok = 'social.tiktok';
    case SocialFacebook = 'social.facebook';
    case SystemSessionsGeneratedAt = 'system.sessions_generated_at';

    public function isEditableByAdmin(): bool
    {
        return $this !== self::SystemSessionsGeneratedAt;
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
