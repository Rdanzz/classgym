<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;
use App\Core\Database\QueryBuilder;
use App\Enums\PaymentStatus;
use DateTimeImmutable;

final class PaymentModel extends Model
{
    public const INVOICE_PATTERN = 'HG-\d{6}-[A-Z0-9]{6}';

    protected string $table = 'payments';

    protected array $fillable = [
        'invoice_number',
        'user_id',
        'plan_id',
        'category_id',
        'membership_id',
        'bank_account_id',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
        'duration_months',
        'amount',
        'status',
        'upload_count',
        'upload_deadline_at',
        'approved_at',
        'approved_by',
        'finalized_at',
        'created_at',
    ];

    public function forUserQuery(int $userId): QueryBuilder
    {
        return $this->detailedQuery()
            ->where('payments.user_id', '=', $userId)
            ->orderBy('payments.created_at', 'desc')
            ->orderBy('payments.id', 'desc');
    }

    public function findForUserByInvoice(int $userId, string $invoice): ?array
    {
        return $this->detailedQuery()
            ->where('payments.user_id', '=', $userId)
            ->where('payments.invoice_number', '=', $invoice)
            ->first();
    }

    public function lockForUserByInvoice(int $userId, string $invoice): ?array
    {
        return $this->query()
            ->where('user_id', '=', $userId)
            ->where('invoice_number', '=', $invoice)
            ->lockForUpdate()
            ->first();
    }

    public function runningForUser(int $userId): array
    {
        return $this->query()
            ->select('id', 'invoice_number', 'category_id', 'status')
            ->where('user_id', '=', $userId)
            ->whereIn('status', [PaymentStatus::AwaitingUpload->value, PaymentStatus::Pending->value, PaymentStatus::Rejected->value])
            ->get();
    }

    public function invoiceExists(string $invoice): bool
    {
        return $this->query()->where('invoice_number', '=', $invoice)->exists();
    }

    public function lockOverdue(DateTimeImmutable $now, ?int $userId): array
    {
        $query = $this->query()
            ->select('id', 'user_id', 'invoice_number', 'status')
            ->whereIn('status', [PaymentStatus::AwaitingUpload->value, PaymentStatus::Rejected->value])
            ->where('upload_deadline_at', '<=', $now)
            ->lockForUpdate();

        if ($userId !== null) {
            $query->where('user_id', '=', $userId);
        }

        return $query->get();
    }

    public function adminListQuery(?string $status, ?string $search): QueryBuilder
    {
        $query = $this->detailedQuery()
            ->selectRaw('`users`.`name` AS `member_name`, `users`.`email` AS `member_email`')
            ->selectRaw('(SELECT `pp`.`transfer_amount` FROM `payment_proofs` `pp` WHERE `pp`.`payment_id` = `payments`.`id` ORDER BY `pp`.`attempt_number` DESC LIMIT 1) AS `latest_transfer_amount`')
            ->join('users', 'users.id', 'payments.user_id');

        if ($status !== null) {
            $query->where('payments.status', '=', $status);
        }

        if ($search !== null && $search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->whereRaw('(`payments`.`invoice_number` LIKE ? OR `users`.`name` LIKE ? OR `users`.`email` LIKE ?)', [$like, $like, $like]);
        }

        return $status === PaymentStatus::Pending->value
            ? $query->orderBy('payments.created_at')->orderBy('payments.id')
            : $query->orderBy('payments.created_at', 'desc')->orderBy('payments.id', 'desc');
    }

    public function findForAdmin(int $id): ?array
    {
        return $this->detailedQuery()
            ->selectRaw('`users`.`name` AS `member_name`, `users`.`email` AS `member_email`, `member_profiles`.`phone` AS `member_phone`, '
                . '(SELECT `approver`.`name` FROM `users` `approver` WHERE `approver`.`id` = `payments`.`approved_by`) AS `approved_by_name`')
            ->join('users', 'users.id', 'payments.user_id')
            ->leftJoin('member_profiles', 'member_profiles.user_id', 'payments.user_id')
            ->where('payments.id', '=', $id)
            ->first();
    }

    public function forMembership(int $userId, int $categoryId): array
    {
        return $this->query()
            ->where('user_id', '=', $userId)
            ->where('category_id', '=', $categoryId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function countByStatus(string $status): int
    {
        return $this->query()->where('status', '=', $status)->count();
    }

    private function detailedQuery(): QueryBuilder
    {
        return $this->db->table('payments')
            ->select('payments.*')
            ->selectRaw('`class_categories`.`name` AS `category_name`, `class_categories`.`slug` AS `category_slug`')
            ->join('class_categories', 'class_categories.id', 'payments.category_id');
    }
}
