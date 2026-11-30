<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use App\Console\Input;
use App\Console\Output;
use App\Services\Payment\PaymentExpiryService;

final class PaymentsExpireCommand implements Command
{
    public function __construct(private readonly PaymentExpiryService $expiry)
    {
    }

    public function name(): string
    {
        return 'payments:expire';
    }

    public function description(): string
    {
        return 'Expire payments whose upload deadline has passed';
    }

    public function handle(Input $input, Output $output): int
    {
        $expired = $this->expiry->expireAll();

        $output->success("Expired {$expired} payment(s).");

        return 0;
    }
}
