<?php

declare(strict_types=1);

namespace Database\Seeders;

final class BranchSeeder extends BaseSeeder
{
    public function run(): void
    {
        $this->insertIfMissing('branches', ['slug' => 'hihu-gym-pusat'], [
            'name' => 'Hihu Gym Pusat',
            'address' => 'Alamat cabang belum diatur',
            'phone' => null,
        ]);
    }
}
