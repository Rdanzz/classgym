<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Core\Container;
use App\Core\Database\Connection;
use App\Core\Database\Seeder;

final class DatabaseSeeder implements Seeder
{
    private const SEEDERS = [
        AdminSeeder::class,
        BranchSeeder::class,
        GymSettingSeeder::class,
        ClassCategorySeeder::class,
        InstructorSeeder::class,
        GymClassSeeder::class,
        ClassScheduleSeeder::class,
        MembershipPlanSeeder::class,
        BankAccountSeeder::class,
    ];

    public function __construct(
        private readonly Container $container,
        private readonly Connection $db,
    ) {
    }

    public function run(): void
    {
        $this->db->transaction(function (): void {
            foreach (self::SEEDERS as $seeder) {
                $this->container->make($seeder)->run();
            }
        });
    }
}
