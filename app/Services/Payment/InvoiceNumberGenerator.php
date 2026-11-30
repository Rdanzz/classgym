<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Core\Support\Clock;
use App\Models\PaymentModel;
use RuntimeException;

final class InvoiceNumberGenerator
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const SUFFIX_LENGTH = 6;

    private const MAX_ATTEMPTS = 10;

    public function __construct(
        private readonly PaymentModel $payments,
        private readonly Clock $clock,
    ) {
    }

    public function generate(): string
    {
        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $invoice = 'HG-' . $this->clock->now()->format('Ym') . '-' . $this->randomSuffix();

            if (!$this->payments->invoiceExists($invoice)) {
                return $invoice;
            }
        }

        throw new RuntimeException('Unable to generate a unique invoice number.');
    }

    private function randomSuffix(): string
    {
        $suffix = '';
        $lastIndex = strlen(self::ALPHABET) - 1;

        for ($index = 0; $index < self::SUFFIX_LENGTH; $index++) {
            $suffix .= self::ALPHABET[random_int(0, $lastIndex)];
        }

        return $suffix;
    }
}
