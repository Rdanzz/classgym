<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Core\Database\Connection;
use App\Core\Routing\UrlGenerator;
use App\Core\Support\Clock;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\RecordNotFoundException;
use App\Models\BankAccountModel;
use App\Models\MemberProfileModel;
use App\Models\PaymentModel;
use App\Models\UserModel;
use App\Services\Notification\MailMessage;
use App\Services\Notification\NotificationService;
use App\Services\System\ActivityLogger;
use PDOException;

final class CheckoutService
{
    public const UPLOAD_WINDOW_HOURS = 24;

    private const DUPLICATE_ENTRY_STATE = '23000';

    public function __construct(
        private readonly PaymentModel $payments,
        private readonly BankAccountModel $bankAccounts,
        private readonly UserModel $users,
        private readonly MemberProfileModel $profiles,
        private readonly InvoiceNumberGenerator $invoices,
        private readonly PaymentExpiryService $expiry,
        private readonly NotificationService $notifications,
        private readonly UrlGenerator $urls,
        private readonly Connection $db,
        private readonly Clock $clock,
        private readonly ActivityLogger $activity,
    ) {
    }

    public function findPurchasablePlan(int $planId): array
    {
        $plan = $this->db->selectOne(
            'SELECT `p`.`id`, `p`.`category_id`, `p`.`duration_months`, `p`.`price`, `c`.`name` AS `category_name`, `c`.`slug` AS `category_slug` '
            . 'FROM `membership_plans` `p` INNER JOIN `class_categories` `c` ON `c`.`id` = `p`.`category_id` '
            . 'WHERE `p`.`id` = ? AND `p`.`is_active` = 1 AND `c`.`is_active` = 1',
            [$planId],
        );

        return $plan ?? throw new RecordNotFoundException();
    }

    public function activeBankAccounts(): array
    {
        return $this->bankAccounts->query()->where('is_active', '=', 1)->orderBy('sort_order')->orderBy('bank_name')->get();
    }

    public function runningInvoiceForCategory(int $userId, int $categoryId): ?string
    {
        foreach ($this->payments->runningForUser($userId) as $payment) {
            if ((int) $payment['category_id'] === $categoryId) {
                return (string) $payment['invoice_number'];
            }
        }

        return null;
    }

    public function checkout(int $userId, int $planId, int $bankAccountId): string
    {
        $this->expiry->expireForUser($userId);
        $this->assertEligible($userId);

        $plan = $this->findPurchasablePlan($planId);
        $bank = $this->bankAccounts->find($bankAccountId);

        if ($bank === null || (int) $bank['is_active'] !== 1) {
            throw new BusinessRuleException('BR-PAY-02', 'payments.bank_unavailable');
        }

        if ($this->runningInvoiceForCategory($userId, (int) $plan['category_id']) !== null) {
            throw new BusinessRuleException('BR-PAY-05', 'payments.running_exists', ['category' => $plan['category_name']]);
        }

        try {
            return $this->db->transaction(fn (): string => $this->createPayment($userId, $plan, $bank));
        } catch (PDOException $exception) {
            if ($exception->getCode() === self::DUPLICATE_ENTRY_STATE) {
                throw new BusinessRuleException('BR-PAY-05', 'payments.running_exists', ['category' => $plan['category_name']]);
            }

            throw $exception;
        }
    }

    private function createPayment(int $userId, array $plan, array $bank): string
    {
        $now = $this->clock->now();
        $invoice = $this->invoices->generate();
        $deadline = $now->modify('+' . self::UPLOAD_WINDOW_HOURS . ' hours');

        $paymentId = $this->payments->insert([
            'invoice_number' => $invoice,
            'user_id' => $userId,
            'plan_id' => (int) $plan['id'],
            'category_id' => (int) $plan['category_id'],
            'bank_account_id' => (int) $bank['id'],
            'bank_name' => $bank['bank_name'],
            'bank_account_number' => $bank['account_number'],
            'bank_account_holder' => $bank['account_holder'],
            'duration_months' => (int) $plan['duration_months'],
            'amount' => (int) $plan['price'],
            'status' => PaymentStatus::AwaitingUpload->value,
            'upload_deadline_at' => $deadline,
            'created_at' => $now,
        ]);

        $user = (array) $this->users->find($userId);
        $paymentUrl = $this->urls->route('member.payments.show', ['invoice' => $invoice]);
        $planLabel = $plan['category_name'] . ' - ' . __('ui.pricing.months', ['count' => (int) $plan['duration_months']]);

        $this->notifications->notify(
            $userId,
            'payment_created',
            __('payments.notifications.created_title', ['invoice' => $invoice]),
            __('payments.notifications.created_body', ['plan' => $planLabel, 'amount' => format_rupiah($plan['price']), 'deadline' => format_datetime($deadline)]),
            $paymentUrl,
            'payment-created:' . $paymentId,
            new MailMessage(
                (string) $user['email'],
                (string) $user['name'],
                __('mail.payment_instructions.subject', ['invoice' => $invoice]),
                'emails/payment-instructions',
                [
                    'invoice' => $invoice,
                    'plan' => $planLabel,
                    'amount' => (int) $plan['price'],
                    'bankName' => $bank['bank_name'],
                    'accountNumber' => $bank['account_number'],
                    'accountHolder' => $bank['account_holder'],
                    'deadline' => $deadline,
                    'url' => $this->urls->route('member.payments.show', ['invoice' => $invoice], true),
                ],
            ),
        );

        $this->activity->log('payment.created', 'Checkout ' . $planLabel . ' (' . $invoice . ').', 'payment', $paymentId);

        return $invoice;
    }

    private function assertEligible(int $userId): void
    {
        $user = $this->users->find($userId);

        if ($user === null || $user['role'] !== UserRole::Member->value) {
            throw new BusinessRuleException('R-07', 'payments.members_only');
        }

        if ($user['email_verified_at'] === null) {
            throw new BusinessRuleException('BR-PAY-04', 'auth.verification_required');
        }

        if (($this->profiles->findForUser($userId)['profile_completed_at'] ?? null) === null) {
            throw new BusinessRuleException('BR-PAY-04', 'profile.complete.required');
        }
    }
}
