<?php

declare(strict_types=1);

namespace App\Enums;

enum Difficulty: string
{
    case Beginner = 'beginner';
    case Intermediate = 'intermediate';
    case Advanced = 'advanced';
    case AllLevels = 'all_levels';

    public function label(): string
    {
        return __('enums.difficulty.' . $this->value);
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
