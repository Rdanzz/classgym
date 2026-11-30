<?php

declare(strict_types=1);

namespace App\Services\Notification;

use App\Core\Support\Clock;

final class LogMailTransport implements MailTransport
{
    public function __construct(
        private readonly string $directory,
        private readonly Clock $clock,
    ) {
    }

    public function send(MailMessage $message, string $html, string $text): void
    {
        if (!is_dir($this->directory)) {
            mkdir($this->directory, 0775, true);
        }

        $now = $this->clock->now();
        $entry = implode(PHP_EOL, [
            str_repeat('=', 72),
            'Date: ' . $now->format('Y-m-d H:i:s P'),
            'To: ' . $message->toName . ' <' . $message->toAddress . '>',
            'Subject: ' . $message->subject,
            '',
            $text,
            '',
        ]);

        file_put_contents(
            $this->directory . DIRECTORY_SEPARATOR . 'mail-' . $now->format('Y-m-d') . '.log',
            $entry . PHP_EOL,
            FILE_APPEND | LOCK_EX,
        );
    }
}
