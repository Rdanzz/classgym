<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentStatus: string
{
    case AwaitingUpload = 'awaiting_upload';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case RejectedFinal = 'rejected_final';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('enums.payment_status.' . $this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::AwaitingUpload => 'info',
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
            self::RejectedFinal => 'danger',
            self::Expired => 'neutral',
            self::Cancelled => 'neutral',
        };
    }

    public function isRunning(): bool
    {
        return in_array($this, [self::AwaitingUpload, self::Pending, self::Rejected], true);
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Approved, self::RejectedFinal, self::Expired, self::Cancelled], true);
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
