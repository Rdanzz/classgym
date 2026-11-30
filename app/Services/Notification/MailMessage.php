<?php

declare(strict_types=1);

namespace App\Services\Notification;

final class MailMessage
{
    public function __construct(
        public readonly string $toAddress,
        public readonly string $toName,
        public readonly string $subject,
        public readonly string $view,
        public readonly array $data = [],
    ) {
    }
}
