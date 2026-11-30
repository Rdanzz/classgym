<?php

declare(strict_types=1);

namespace App\Services\Notification;

final class ArrayMailTransport implements MailTransport
{
    private array $sent = [];

    public function send(MailMessage $message, string $html, string $text): void
    {
        $this->sent[] = ['message' => $message, 'html' => $html, 'text' => $text];
    }

    public function sent(): array
    {
        return $this->sent;
    }

    public function sentTo(string $address): array
    {
        return array_values(array_filter(
            $this->sent,
            static fn (array $mail): bool => $mail['message']->toAddress === $address,
        ));
    }
}
