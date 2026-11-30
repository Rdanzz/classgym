<?php

declare(strict_types=1);

namespace App\Services\Notification;

use PHPMailer\PHPMailer\PHPMailer;

final class SmtpMailTransport implements MailTransport
{
    private const TIMEOUT_SECONDS = 15;

    public function __construct(private readonly array $config)
    {
    }

    public function send(MailMessage $message, string $html, string $text): void
    {
        $mailer = new PHPMailer(true);
        $mailer->isSMTP();
        $mailer->Host = (string) $this->config['host'];
        $mailer->Port = (int) $this->config['port'];
        $mailer->Timeout = self::TIMEOUT_SECONDS;
        $mailer->CharSet = PHPMailer::CHARSET_UTF8;

        $username = (string) ($this->config['username'] ?? '');

        if ($username !== '') {
            $mailer->SMTPAuth = true;
            $mailer->Username = $username;
            $mailer->Password = (string) ($this->config['password'] ?? '');
        }

        $encryption = (string) ($this->config['encryption'] ?? '');

        if ($encryption !== '') {
            $mailer->SMTPSecure = $encryption === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            $mailer->SMTPAutoTLS = false;
        }

        $mailer->setFrom((string) $this->config['from']['address'], (string) $this->config['from']['name']);
        $mailer->addAddress($message->toAddress, $message->toName);
        $mailer->Subject = $message->subject;
        $mailer->isHTML(true);
        $mailer->Body = $html;
        $mailer->AltBody = $text;
        $mailer->send();
    }
}
