<?php

declare(strict_types=1);

namespace App\Enums;

enum RegistrationStatus: string
{
    case Registered = 'registered';
    case CancelledByMember = 'cancelled_by_member';
    case CancelledByGym = 'cancelled_by_gym';

    public function label(): string
    {
        return __('enums.registration_status.' . $this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Registered => 'coral',
            self::CancelledByMember => 'neutral',
            self::CancelledByGym => 'danger',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
