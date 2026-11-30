<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\GymSettingKey;

final class GymSettingSeeder extends BaseSeeder
{
    private const DEFAULTS = [
        'gym.name' => 'Hihu Gym',
        'gym.tagline' => 'Premium fitness club untuk setiap langkah Anda.',
        'gym.description' => 'Hihu Gym adalah fitness club dengan beragam kelas, mulai dari Yoga, Pilates, Zumba, HIIT, hingga Strength Training, didampingi instruktur berpengalaman.',
        'gym.vision' => 'Menjadi fitness club pilihan yang membuat gaya hidup sehat terasa mudah dan menyenangkan.',
        'gym.mission' => 'Menyediakan kelas berkualitas, jadwal yang fleksibel, dan lingkungan latihan yang aman serta nyaman.',
        'gym.logo_path' => null,
        'hero.title' => 'Bentuk versi terkuat dirimu.',
        'hero.subtitle' => 'Yoga, Pilates, HIIT, hingga Strength Training dalam satu tempat. Atur jadwal dan pantau membership langsung dari dashboard.',
        'about.content' => 'Kami percaya latihan yang konsisten dimulai dari tempat yang membuat Anda nyaman. Hihu Gym menghadirkan kelas terarah dengan kapasitas terbatas agar setiap member mendapat perhatian yang cukup.',
        'about.facilities' => 'Studio yoga dan pilates, area strength training, ruang kelas kardio, ruang ganti, dan loker.',
        'contact.address' => null,
        'contact.phone' => null,
        'contact.whatsapp' => null,
        'contact.email' => null,
        'contact.maps_embed_url' => null,
        'hours.weekdays' => '06.00 - 22.00',
        'hours.weekend' => '07.00 - 20.00',
        'social.instagram' => null,
        'social.tiktok' => null,
        'social.facebook' => null,
        'system.sessions_generated_at' => null,
    ];

    public function run(): void
    {
        foreach (GymSettingKey::cases() as $key) {
            $this->insertIfMissing('gym_settings', ['setting_key' => $key->value], [
                'setting_value' => self::DEFAULTS[$key->value] ?? null,
            ], 'setting_key');
        }
    }
}
