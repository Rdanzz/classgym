<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Core\Database\Connection;
use App\Core\Routing\UrlGenerator;
use App\Core\Support\Clock;
use App\Enums\ActorRole;
use App\Enums\PaymentStatus;
use App\Models\PaymentModel;
use App\Services\Notification\NotificationService;
use App\Services\System\ActivityLogger;

final class PaymentExpiryService
{
    public function __construct(
        private readonly PaymentModel $payments,
        private readonly NotificationService $notifications,
        private readonly UrlGenerator $urls,
        private readonly Connection $db,
        private readonly Clock $clock,
        private readonly ActivityLogger $activity,
    ) {
    }

    public function expireForUser(int $userId): int
    {
        return $this->expire($userId);
    }

    public function expireAll(): int
    {
        return $this->expire(null);
    }

    private function expire(?int $userId): int
    {
        return $this->db->transaction(function () use ($userId): int {
            $now = $this->clock->now();
            $overdue = $this->payments->lockOverdue($now, $userId);

            foreach ($overdue as $payment) {
                $this->payments->update((int) $payment['id'], [
                    'status' => PaymentStatus::Expired->value,
                    'upload_deadline_at' => null,
                    'finalized_at' => $now,
                ]);

                $this->notifications->notify(
                    (int) $payment['user_id'],
                    'payment_expired',
                    __('payments.notifications.expired_title', ['invoice' => $payment['invoice_number']]),
                    __('payments.notifications.expired_body', ['invoice' => $payment['invoice_number']]),
                    $this->urls->route('member.payments.show', ['invoice' => $payment['invoice_number']]),
                    'payment-expired:' . $payment['id'],
                );

                $this->activity->log('payment.expired', 'Transaksi ' . $payment['invoice_number'] . ' kedaluwarsa.', 'payment', (int) $payment['id'], [], null, ActorRole::System);
            }

            return count($overdue);
        });
    }
}
