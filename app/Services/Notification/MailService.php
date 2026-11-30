<?php

declare(strict_types=1);

namespace App\Services\Notification;

use App\Core\Support\Logger;
use App\Core\View\ViewRenderer;
use Throwable;

final class MailService
{
    public function __construct(
        private readonly MailTransport $transport,
        private readonly ViewRenderer $views,
        private readonly Logger $logger,
    ) {
    }

    public function send(MailMessage $message): bool
    {
        try {
            $html = $this->views->render($message->view, array_merge($message->data, [
                'subject' => $message->subject,
                'recipientName' => $message->toName,
            ]));

            $this->transport->send($message, $html, $this->toPlainText($html));

            return true;
        } catch (Throwable $exception) {
            $this->logger->error('Failed to send email.', [
                'view' => $message->view,
                'subject' => $message->subject,
                'exception' => $exception,
            ]);

            return false;
        }
    }

    private function toPlainText(string $html): string
    {
        $withLinks = preg_replace('/<a\s[^>]*href="([^"]+)"[^>]*>(.*?)<\/a>/is', '$2 ($1)', $html) ?? $html;
        $withBreaks = preg_replace('/<(br|\/p|\/tr|\/h[1-6]|\/div)>/i', "\n", $withLinks) ?? $withLinks;
        $text = html_entity_decode(strip_tags(preg_replace('/<(head|style)\b.*?<\/\1>/is', '', $withBreaks) ?? $withBreaks), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $lines = array_map('trim', explode("\n", $text));

        return trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines)) ?? '');
    }
}
