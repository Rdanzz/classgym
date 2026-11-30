<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Core\Database\Connection;
use App\Core\Support\Clock;
use DateTimeImmutable;

final class ClassScheduleSeeder extends BaseSeeder
{
    private const SCHEDULES = [
        'hatha-yoga-flow' => [[1, '07:00'], [3, '07:00'], [6, '08:00']],
        'vinyasa-yoga' => [[2, '18:00'], [4, '18:00']],
        'mat-pilates' => [[1, '09:00'], [5, '09:00']],
        'reformer-pilates' => [[2, '10:00'], [4, '10:00'], [6, '10:00']],
        'zumba-party' => [[3, '19:00'], [6, '16:00']],
        'zumba-toning' => [[2, '19:00'], [5, '19:00']],
        'strength-foundations' => [[1, '19:30'], [3, '19:30']],
        'power-lifting-club' => [[2, '20:00'], [4, '20:00']],
        'hiit-burn-45' => [[1, '18:30'], [4, '06:30'], [6, '07:00']],
        'tabata-express' => [[2, '12:15'], [5, '12:15']],
        'indoor-cycling' => [[3, '06:30'], [5, '18:00'], [7, '08:00']],
        'cardio-step' => [[1, '17:00'], [4, '17:00']],
        'gym-orientation' => [[6, '13:00'], [7, '10:00']],
        'functional-circuit' => [[2, '07:00'], [5, '07:00'], [7, '16:00']],
    ];

    public function __construct(Connection $db, private readonly Clock $clock)
    {
        parent::__construct($db);
    }

    public function run(): void
    {
        $branchId = $this->idOf('branches', 'slug', 'hihu-gym-pusat');
        $effectiveFrom = $this->clock->today()->format('Y-m-d');

        foreach (self::SCHEDULES as $classSlug => $slots) {
            $class = $this->db->table('gym_classes')->where('slug', '=', $classSlug)->first();

            if ($class === null) {
                continue;
            }

            foreach ($slots as [$dayOfWeek, $startTime]) {
                $start = DateTimeImmutable::createFromFormat('H:i', $startTime);
                $end = $start->modify('+' . (int) $class['duration_minutes'] . ' minutes');

                $this->insertIfMissing('class_schedules', [
                    'class_id' => (int) $class['id'],
                    'day_of_week' => $dayOfWeek,
                    'start_time' => $start->format('H:i:s'),
                ], [
                    'branch_id' => $branchId,
                    'instructor_id' => (int) $class['default_instructor_id'],
                    'end_time' => $end->format('H:i:s'),
                    'capacity' => (int) $class['default_capacity'],
                    'effective_from' => $effectiveFrom,
                ]);
            }
        }
    }
}
