<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;

final class MembershipPeriodModel extends Model
{
    protected string $table = 'membership_periods';

    protected array $fillable = ['membership_id', 'payment_id', 'period_number', 'starts_on', 'ends_on', 'amount', 'created_at'];

    public function forMembership(int $membershipId): array
    {
        return $this->db->table('membership_periods')
            ->select('membership_periods.*')
            ->selectRaw('`payments`.`invoice_number`')
            ->join('payments', 'payments.id', 'membership_periods.payment_id')
            ->where('membership_periods.membership_id', '=', $membershipId)
            ->orderBy('membership_periods.starts_on')
            ->get();
    }

    public function forPayment(int $paymentId): array
    {
        return $this->query()->where('payment_id', '=', $paymentId)->orderBy('period_number')->get();
    }

    public function latestEndForMembership(int $membershipId): ?string
    {
        $value = $this->db->scalar('SELECT MAX(`ends_on`) FROM `membership_periods` WHERE `membership_id` = ?', [$membershipId]);

        return $value === null ? null : (string) $value;
    }
}
