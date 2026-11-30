<?php

declare(strict_types=1);

namespace App\Services\Notification;

interface MailTransport
{
    public function send(MailMessage $message, string $html, string $text): void;
}
