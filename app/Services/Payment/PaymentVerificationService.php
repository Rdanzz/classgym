<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Core\Database\Connection;
use App\Core\Routing\UrlGenerator;
use App\Core\Support\Clock;
use App\Enums\PaymentProofStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\RecordNotFoundException;
use App\Models\MembershipModel;
use App\Models\MembershipPeriodModel;
use App\Models\PaymentModel;
use App\Models\PaymentProofModel;
use App\Models\UserModel;
use App\Services\Membership\MembershipPeriodCalculator;
use App\Services\Notification\MailMessage;
use App\Services\Notification\NotificationService;
use App\Services\System\ActivityLogger;

final class PaymentVerificationService
{
    public const REUPLOAD_WINDOW_HOURS = 24;

    public function __construct(
        private readonly PaymentModel $payments,
        private readonly PaymentProofModel $proofs,
        private readonly MembershipModel $memberships,
        private readonly MembershipPeriodModel $periods,
        private readonly UserModel $users,
        private readonly MembershipPeriodCalculator $calculator,
        private readonly NotificationService $notifications,
        private readonly UrlGenerator $urls,
        private readonly Connection $db,
        private readonly Clock $clock,
        private readonly ActivityLogger $activity,
    ) {
    }

    public function approve(int $paymentId, int $adminId): array
    {
        return $this->db->transaction(function () use ($paymentId, $adminId): array {
            $payment = $this->lockPending($paymentId);
            $proof = $this->latestPendingProof($paymentId);
            $now = $this->clock->now();

            $membership = $this->memberships->lockForUserAndCategory((int) $payment['user_id'], (int) $payment['category_id']);
            $lastEndsOn = $membership === null ? null : $this->periods->latestEndForMembership((int) $membership['id']);
            $startsOn = $this->calculator->startDate($lastEndsOn, $this->clock->today());
            $periods = $this->calculator->periods($startsOn, (int) $payment['duration_months'], (int) $payment['amount']);
            $endsOn = $periods[array_key_last($periods)]['ends_on'];

            if ($membership === null) {
                $membershipId = $this->memberships->insert([
                    'user_id' => (int) $payment['user_id'],
                    'category_id' => (int) $payment['category_id'],
                    'starts_on' => $periods[0]['starts_on'],
                    'ends_on' => $endsOn,
                ]);
            } else {
                $membershipId = (int) $membership['id'];
                $this->memberships->update($membershipId, [
                    'ends_on' => $endsOn,
                    'reminder_h7_sent_for' => null,
                    'reminder_h1_sent_for' => null,
                ]);
            }

            foreach ($periods as $period) {
                $this->periods->insert(array_merge($period, [
                    'membership_id' => $membershipId,
                    'payment_id' => $paymentId,
                    'created_at' => $now,
                ]));
            }

            $this->payments->update($paymentId, [
                'status' => PaymentStatus::Approved->value,
                'membership_id' => $membershipId,
                'approved_at' => $now,
                'approved_by' => $adminId,
                'upload_deadline_at' => null,
            ]);
            $this->proofs->update((int) $proof['id'], [
                'status' => PaymentProofStatus::Approved->value,
                'reviewed_by' => $adminId,
                'reviewed_at' => $now,
            ]);

            $range = format_date($periods[0]['starts_on']) . ' - ' . format_date($endsOn);
            $this->notifyMember(
                $payment,
                'payment_approved',
                __('payments.notifications.approved_title', ['invoice' => $payment['invoice_number']]),
                __('payments.notifications.approved_body', ['category' => $payment['category_name'], 'range' => $range]),
                null,
            );

            $this->activity->log('payment.approved', 'Menyetujui transaksi ' . $payment['invoice_number'] . '.', 'payment', $paymentId, [
                'membership_id' => $membershipId,
                'periods' => count($periods),
                'starts_on' => $periods[0]['starts_on'],
                'ends_on' => $endsOn,
                'amount_matches' => (int) $proof['transfer_amount'] === (int) $payment['amount'],
            ]);

            return $periods;
        });
    }

    public function reject(int $paymentId, int $adminId, string $reason): PaymentStatus
    {
        return $this->db->transaction(function () use ($paymentId, $adminId, $reason): PaymentStatus {
            $payment = $this->lockPending($paymentId);
            $proof = $this->latestPendingProof($paymentId);
            $now = $this->clock->now();
            $isFinal = (int) $payment['upload_count'] >= PaymentProofService::MAX_UPLOADS;
            $status = $isFinal ? PaymentStatus::RejectedFinal : PaymentStatus::Rejected;
            $deadline = $isFinal ? null : $now->modify('+' . self::REUPLOAD_WINDOW_HOURS . ' hours');

            $this->payments->update($paymentId, [
                'status' => $status->value,
                'upload_deadline_at' => $deadline,
                'finalized_at' => $isFinal ? $now : null,
            ]);
            $this->proofs->update((int) $proof['id'], [
                'status' => PaymentProofStatus::Rejected->value,
                'reviewed_by' => $adminId,
                'reviewed_at' => $now,
                'rejection_reason' => $reason,
            ]);

            $type = $isFinal ? 'payment_rejected_final' : 'payment_rejected';
            $this->notifyMember(
                $payment,
                $type,
                __('payments.notifications.' . ($isFinal ? 'rejected_final_title' : 'rejected_title'), ['invoice' => $payment['invoice_number']]),
                $isFinal
                    ? __('payments.notifications.rejected_final_body', ['reason' => $reason])
                    : __('payments.notifications.rejected_body', ['reason' => $reason, 'deadline' => format_datetime($deadline)]),
                $reason,
                (int) $proof['attempt_number'],
            );

            $this->activity->log('payment.' . ($isFinal ? 'rejected_final' : 'rejected'), 'Menolak transaksi ' . $payment['invoice_number'] . '.', 'payment', $paymentId, [
                'attempt' => (int) $proof['attempt_number'],
                'reason' => $reason,
            ]);

            return $status;
        });
    }

    private function lockPending(int $paymentId): array
    {
        $locked = $this->payments->query()->where('id', '=', $paymentId)->lockForUpdate()->first() ?? throw new RecordNotFoundException();

        if ($locked['status'] !== PaymentStatus::Pending->value) {
            throw new BusinessRuleException('BR-PAY-19', 'payments.admin.not_pending');
        }

        $category = $this->db->selectOne('SELECT `name` FROM `class_categories` WHERE `id` = ?', [(int) $locked['category_id']]);

        return array_merge($locked, ['category_name' => (string) ($category['name'] ?? '')]);
    }

    private function latestPendingProof(int $paymentId): array
    {
        $proof = $this->proofs->query()
            ->where('payment_id', '=', $paymentId)
            ->where('status', '=', PaymentProofStatus::Pending->value)
            ->orderBy('attempt_number', 'desc')
            ->first();

        return $proof ?? throw new BusinessRuleException('BR-PAY-10', 'payments.admin.no_pending_proof');
    }

    private function notifyMember(array $payment, string $type, string $title, string $body, ?string $reason, ?int $attempt = null): void
    {
        $user = (array) $this->users->find((int) $payment['user_id']);
        $invoice = (string) $payment['invoice_number'];

        $this->notifications->notify(
            (int) $payment['user_id'],
            $type,
            $title,
            $body,
            $this->urls->route('member.payments.show', ['invoice' => $invoice]),
            $type . ':' . $payment['id'] . ($attempt !== null ? ':' . $attempt : ''),
            new MailMessage(
                (string) $user['email'],
                (string) $user['name'],
                $title,
                'emails/notice',
                [
                    'heading' => $title,
                    'body' => $body,
                    'reason' => $reason,
                    'url' => $this->urls->route('member.payments.show', ['invoice' => $invoice], true),
                    'actionLabel' => __('mail.notice.payment_action'),
                ],
            ),
        );
    }
}
