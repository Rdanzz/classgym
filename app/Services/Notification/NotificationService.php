<?php

declare(strict_types=1);

namespace App\Services\Notification;

use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Models\NotificationModel;

final class NotificationService
{
    private const MAX_TITLE_LENGTH = 150;

    private const MAX_BODY_LENGTH = 500;

    public function __construct(
        private readonly NotificationModel $notifications,
        private readonly MailService $mail,
        private readonly Connection $db,
        private readonly Clock $clock,
    ) {
    }

    public function notify(
        int $userId,
        string $type,
        string $title,
        string $body,
        ?string $linkPath = null,
        ?string $dedupeKey = null,
        ?MailMessage $email = null,
    ): bool {
        $created = $this->notifications->insertIgnoringDuplicate([
            'user_id' => $userId,
            'type' => $type,
            'title' => mb_substr($title, 0, self::MAX_TITLE_LENGTH),
            'body' => mb_substr($body, 0, self::MAX_BODY_LENGTH),
            'link_path' => $linkPath,
            'dedupe_key' => $dedupeKey,
            'created_at' => $this->clock->now(),
        ]);

        if ($created && $email !== null) {
            $this->db->afterCommit(fn (): bool => $this->mail->send($email));
        }

        return $created;
    }
}
