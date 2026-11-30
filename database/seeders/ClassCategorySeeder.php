<?php

declare(strict_types=1);

namespace Database\Seeders;

final class ClassCategorySeeder extends BaseSeeder
{
    public const CATEGORIES = [
        'yoga' => ['Yoga', 'Kelas kelenturan, keseimbangan, dan pernapasan untuk tubuh dan pikiran yang lebih tenang.'],
        'pilates' => ['Pilates', 'Latihan core terkontrol untuk postur, kekuatan inti, dan stabilitas tubuh.'],
        'zumba' => ['Zumba', 'Latihan kardio berbasis tarian dengan musik energik.'],
        'strength-training' => ['Strength Training', 'Latihan beban terprogram untuk membangun kekuatan dan massa otot.'],
        'hiit' => ['HIIT', 'Interval intensitas tinggi untuk membakar kalori dan meningkatkan stamina.'],
        'cardio' => ['Cardio', 'Latihan kardiovaskular untuk daya tahan jantung dan paru-paru.'],
        'gym-workout' => ['Gym Workout', 'Akses latihan mandiri dan kelas dasar di area gym.'],
    ];

    public function run(): void
    {
        $order = 0;

        foreach (self::CATEGORIES as $slug => [$name, $description]) {
            $this->insertIfMissing('class_categories', ['slug' => $slug], [
                'name' => $name,
                'description' => $description,
                'sort_order' => ++$order,
            ]);
        }
    }
}
