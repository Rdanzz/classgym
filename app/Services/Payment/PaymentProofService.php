<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Core\Database\Connection;
use App\Core\Exceptions\ValidationException;
use App\Core\Http\UploadedFile;
use App\Core\Support\Clock;
use App\Enums\PaymentProofStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\RecordNotFoundException;
use App\Models\PaymentModel;
use App\Models\PaymentProofModel;
use App\Services\Storage\FileUploadService;
use App\Services\Storage\StoragePathResolver;
use App\Services\System\ActivityLogger;
use DateTimeImmutable;
use Throwable;

final class PaymentProofService
{
    public const MAX_UPLOADS = 3;

    private const UPLOADABLE_STATUSES = [PaymentStatus::AwaitingUpload, PaymentStatus::Rejected];

    public function __construct(
        private readonly PaymentModel $payments,
        private readonly PaymentProofModel $proofs,
        private readonly PaymentExpiryService $expiry,
        private readonly FileUploadService $uploads,
        private readonly StoragePathResolver $paths,
        private readonly Connection $db,
        private readonly Clock $clock,
        private readonly ActivityLogger $activity,
    ) {
    }

    public function canUpload(array $payment): bool
    {
        return in_array(PaymentStatus::from((string) $payment['status']), self::UPLOADABLE_STATUSES, true)
            && (int) $payment['upload_count'] < self::MAX_UPLOADS;
    }

    public function canCancel(array $payment): bool
    {
        return in_array(PaymentStatus::from((string) $payment['status']), self::UPLOADABLE_STATUSES, true);
    }

    public function upload(int $userId, string $invoice, UploadedFile $file, array $data): void
    {
        $this->expiry->expireForUser($userId);

        $snapshot = $this->payments->findForUserByInvoice($userId, $invoice) ?? throw new RecordNotFoundException();
        $this->assertUploadable($snapshot);
        $this->assertTransferDate((string) $data['transfer_date'], (string) $snapshot['created_at']);

        $stored = $this->uploads->store($file, 'payment_proof', 'proof');

        try {
            $this->db->transaction(function () use ($userId, $invoice, $stored, $data): void {
                $payment = $this->payments->lockForUserByInvoice($userId, $invoice) ?? throw new RecordNotFoundException();
                $this->assertUploadable($payment);

                $attempt = (int) $payment['upload_count'] + 1;
                $now = $this->clock->now();

                $this->proofs->insert([
                    'payment_id' => (int) $payment['id'],
                    'attempt_number' => $attempt,
                    'file_path' => $stored->path,
                    'file_mime' => $stored->mimeType,
                    'file_size' => $stored->size,
                    'sender_name' => $data['sender_name'],
                    'sender_bank' => $data['sender_bank'],
                    'transfer_date' => $data['transfer_date'],
                    'transfer_amount' => (int) $data['transfer_amount'],
                    'status' => PaymentProofStatus::Pending->value,
                    'created_at' => $now,
                ]);

                $this->payments->update((int) $payment['id'], [
                    'status' => PaymentStatus::Pending->value,
                    'upload_count' => $attempt,
                    'upload_deadline_at' => null,
                ]);

                $this->activity->log('payment.proof_uploaded', 'Unggah bukti transfer ke-' . $attempt . ' untuk ' . $invoice . '.', 'payment', (int) $payment['id'], [
                    'amount_matches' => (int) $data['transfer_amount'] === (int) $payment['amount'],
                ]);
            });
        } catch (Throwable $exception) {
            $this->uploads->delete($stored->visibility, $stored->path);

            throw $exception;
        }
    }

    public function cancel(int $userId, string $invoice): void
    {
        $this->expiry->expireForUser($userId);

        $this->db->transaction(function () use ($userId, $invoice): void {
            $payment = $this->payments->lockForUserByInvoice($userId, $invoice) ?? throw new RecordNotFoundException();

            if (!$this->canCancel($payment)) {
                throw new BusinessRuleException('BR-PAY-08', 'payments.cannot_cancel');
            }

            $this->payments->update((int) $payment['id'], [
                'status' => PaymentStatus::Cancelled->value,
                'upload_deadline_at' => null,
                'finalized_at' => $this->clock->now(),
            ]);

            $this->activity->log('payment.cancelled', 'Membatalkan transaksi ' . $invoice . '.', 'payment', (int) $payment['id']);
        });
    }

    public function proofFileForUser(int $userId, string $invoice, int $attempt): array
    {
        $payment = $this->payments->findForUserByInvoice($userId, $invoice) ?? throw new RecordNotFoundException();

        return $this->proofFile((int) $payment['id'], $attempt);
    }

    public function proofFile(int $paymentId, int $attempt): array
    {
        $proof = $this->proofs->findAttempt($paymentId, $attempt) ?? throw new RecordNotFoundException();

        if (!$this->paths->exists(StoragePathResolver::VISIBILITY_PRIVATE, (string) $proof['file_path'])) {
            throw new RecordNotFoundException();
        }

        return [
            'path' => $this->paths->absolute(StoragePathResolver::VISIBILITY_PRIVATE, (string) $proof['file_path']),
            'mime' => (string) $proof['file_mime'],
            'name' => 'bukti-transfer-' . $attempt . '.' . pathinfo((string) $proof['file_path'], PATHINFO_EXTENSION),
        ];
    }

    private function assertUploadable(array $payment): void
    {
        $status = PaymentStatus::from((string) $payment['status']);

        if ($status === PaymentStatus::Expired) {
            throw new BusinessRuleException('BR-PAY-07', 'payments.expired');
        }

        if (!in_array($status, self::UPLOADABLE_STATUSES, true)) {
            throw new BusinessRuleException('BR-PAY-09', 'payments.not_uploadable');
        }

        if ((int) $payment['upload_count'] >= self::MAX_UPLOADS) {
            throw new BusinessRuleException('BR-PAY-12', 'payments.upload_limit');
        }
    }

    private function assertTransferDate(string $transferDate, string $createdAt): void
    {
        $timezone = $this->clock->now()->getTimezone();
        $checkoutDate = (new DateTimeImmutable($createdAt, $timezone))->format('Y-m-d');

        if ($transferDate < $checkoutDate) {
            throw ValidationException::withMessages(['transfer_date' => __('payments.transfer_before_checkout')]);
        }
    }
}
