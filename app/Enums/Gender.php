<?php

declare(strict_types=1);

namespace App\Enums;

enum Gender: string
{
    case Female = 'female';
    case Male = 'male';

    public function label(): string
    {
        return __('enums.gender.' . $this->value);
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
