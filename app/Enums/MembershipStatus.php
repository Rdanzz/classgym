<?php

declare(strict_types=1);

namespace App\Enums;

enum MembershipStatus: string
{
    case Active = 'active';
    case Expired = 'expired';
    case Suspended = 'suspended';

    public function label(): string
    {
        return __('enums.membership_status.' . $this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Expired => 'neutral',
            self::Suspended => 'danger',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
