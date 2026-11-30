<?php

declare(strict_types=1);

namespace App\Enums;

enum ActorRole: string
{
    case Member = 'member';
    case Admin = 'admin';
    case System = 'system';
    case Guest = 'guest';

    public function label(): string
    {
        return __('enums.actor_role.' . $this->value);
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
