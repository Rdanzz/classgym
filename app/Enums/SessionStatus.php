<?php

declare(strict_types=1);

namespace App\Enums;

enum SessionStatus: string
{
    case Scheduled = 'scheduled';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('enums.session_status.' . $this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Scheduled => 'info',
            self::Cancelled => 'danger',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
