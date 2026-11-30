<?php

declare(strict_types=1);

namespace Database\Seeders;

final class InstructorSeeder extends BaseSeeder
{
    public const INSTRUCTORS = [
        'nadia-putri' => ['Nadia Putri', 'Yoga & Mobility', 'Instruktur yoga bersertifikat dengan fokus pada mobilitas dan pernapasan.'],
        'clara-wijaya' => ['Clara Wijaya', 'Pilates', 'Berpengalaman melatih mat dan reformer pilates untuk semua level.'],
        'sinta-maharani' => ['Sinta Maharani', 'Zumba & Dance Cardio', 'Membawakan kelas tari kardio yang energik dan mudah diikuti.'],
        'raka-pratama' => ['Raka Pratama', 'HIIT & Conditioning', 'Spesialis latihan interval dan conditioning fungsional.'],
        'dimas-aditya' => ['Dimas Aditya', 'Strength Training', 'Pelatih kekuatan dengan fokus teknik angkat beban yang aman.'],
        'laras-anjani' => ['Laras Anjani', 'Cardio & Gym Workout', 'Mendampingi member membangun rutinitas latihan yang konsisten.'],
    ];

    public function run(): void
    {
        foreach (self::INSTRUCTORS as $slug => [$name, $specialization, $bio]) {
            $this->insertIfMissing('instructors', ['slug' => $slug], [
                'name' => $name,
                'specialization' => $specialization,
                'bio' => $bio,
            ]);
        }
    }
}
