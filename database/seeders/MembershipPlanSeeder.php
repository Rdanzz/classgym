<?php

declare(strict_types=1);

namespace Database\Seeders;

final class MembershipPlanSeeder extends BaseSeeder
{
    private const MONTHLY_PRICES = [
        'yoga' => 350000,
        'pilates' => 450000,
        'zumba' => 250000,
        'strength-training' => 400000,
        'hiit' => 350000,
        'cardio' => 250000,
        'gym-workout' => 300000,
    ];

    private const DURATION_MULTIPLIERS = [
        1 => 1.0,
        3 => 0.9,
        6 => 0.85,
        12 => 0.8,
    ];

    private const ROUNDING_STEP = 5000;

    public function run(): void
    {
        foreach (self::MONTHLY_PRICES as $categorySlug => $monthlyPrice) {
            $categoryId = $this->idOf('class_categories', 'slug', $categorySlug);

            foreach (self::DURATION_MULTIPLIERS as $months => $multiplier) {
                $price = (int) (round($monthlyPrice * $months * $multiplier / self::ROUNDING_STEP) * self::ROUNDING_STEP);

                $this->insertIfMissing('membership_plans', [
                    'category_id' => $categoryId,
                    'duration_months' => $months,
                ], [
                    'price' => $price,
                ]);
            }
        }
    }
}
