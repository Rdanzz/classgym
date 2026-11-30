<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;

final class PaymentProofModel extends Model
{
    protected string $table = 'payment_proofs';

    protected array $fillable = [
        'payment_id',
        'attempt_number',
        'file_path',
        'file_mime',
        'file_size',
        'sender_name',
        'sender_bank',
        'transfer_date',
        'transfer_amount',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
        'created_at',
    ];

    public function forPayment(int $paymentId): array
    {
        return $this->query()->where('payment_id', '=', $paymentId)->orderBy('attempt_number')->get();
    }

    public function findAttempt(int $paymentId, int $attempt): ?array
    {
        return $this->query()->where('payment_id', '=', $paymentId)->where('attempt_number', '=', $attempt)->first();
    }
}
