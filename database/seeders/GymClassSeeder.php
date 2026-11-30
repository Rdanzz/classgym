<?php

declare(strict_types=1);

namespace Database\Seeders;

final class GymClassSeeder extends BaseSeeder
{
    private const WOMEN_ONLY_CATEGORIES = ['yoga', 'pilates'];

    public const CLASSES = [
        'hatha-yoga-flow' => ['yoga', 'nadia-putri', 'Hatha Yoga Flow', 'Rangkaian asana dasar untuk kelenturan, napas, dan keseimbangan.', 'beginner', 60, 20, true],
        'vinyasa-yoga' => ['yoga', 'nadia-putri', 'Vinyasa Yoga', 'Gerakan mengalir yang selaras dengan napas untuk kekuatan dan fokus.', 'intermediate', 60, 18, false],
        'mat-pilates' => ['pilates', 'clara-wijaya', 'Mat Pilates', 'Pilates di atas matras untuk memperkuat core dan memperbaiki postur.', 'all_levels', 50, 16, true],
        'reformer-pilates' => ['pilates', 'clara-wijaya', 'Reformer Pilates', 'Latihan terkontrol dengan alat reformer untuk stabilitas dan kekuatan.', 'intermediate', 50, 8, false],
        'zumba-party' => ['zumba', 'sinta-maharani', 'Zumba Party', 'Tarian kardio dengan musik Latin yang menyenangkan.', 'all_levels', 60, 30, true],
        'zumba-toning' => ['zumba', 'sinta-maharani', 'Zumba Toning', 'Kombinasi tarian kardio dan beban ringan untuk membentuk otot.', 'beginner', 45, 25, false],
        'strength-foundations' => ['strength-training', 'dimas-aditya', 'Strength Foundations', 'Teknik dasar squat, deadlift, dan press dengan pendampingan.', 'beginner', 60, 12, false],
        'power-lifting-club' => ['strength-training', 'dimas-aditya', 'Power Lifting Club', 'Program kekuatan progresif untuk member berpengalaman.', 'advanced', 75, 10, false],
        'hiit-burn-45' => ['hiit', 'raka-pratama', 'HIIT Burn 45', 'Interval intensitas tinggi untuk membakar kalori dalam 45 menit.', 'advanced', 45, 16, true],
        'tabata-express' => ['hiit', 'raka-pratama', 'Tabata Express', 'Sesi tabata singkat dan padat untuk jadwal yang sibuk.', 'intermediate', 30, 16, false],
        'indoor-cycling' => ['cardio', 'laras-anjani', 'Indoor Cycling', 'Bersepeda statis dengan musik dan interval terarah.', 'all_levels', 45, 20, true],
        'cardio-step' => ['cardio', 'laras-anjani', 'Cardio Step', 'Latihan step aerobik untuk daya tahan dan koordinasi.', 'beginner', 45, 20, false],
        'gym-orientation' => ['gym-workout', 'laras-anjani', 'Gym Orientation', 'Pengenalan alat dan program latihan mandiri untuk member baru.', 'beginner', 60, 10, false],
        'functional-circuit' => ['gym-workout', 'raka-pratama', 'Functional Circuit', 'Sirkuit latihan fungsional di area gym dengan pendampingan.', 'all_levels', 50, 14, true],
    ];

    public function run(): void
    {
        foreach (self::CLASSES as $slug => [$categorySlug, $instructorSlug, $name, $summary, $difficulty, $duration, $capacity, $featured]) {
            $this->insertIfMissing('gym_classes', ['slug' => $slug], [
                'category_id' => $this->idOf('class_categories', 'slug', $categorySlug),
                'default_instructor_id' => $this->idOf('instructors', 'slug', $instructorSlug),
                'name' => $name,
                'summary' => $summary,
                'description' => $summary,
                'difficulty' => $difficulty,
                'duration_minutes' => $duration,
                'default_capacity' => $capacity,
                'is_women_only' => in_array($categorySlug, self::WOMEN_ONLY_CATEGORIES, true) ? 1 : 0,
                'is_featured' => $featured ? 1 : 0,
            ]);
        }
    }
}
