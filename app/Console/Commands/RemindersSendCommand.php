<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use App\Console\Input;
use App\Console\Output;
use App\Services\Membership\MembershipReminderService;

final class RemindersSendCommand implements Command
{
    public function __construct(private readonly MembershipReminderService $reminders)
    {
    }

    public function name(): string
    {
        return 'reminders:send';
    }

    public function description(): string
    {
        return 'Send H-7 and H-1 membership expiry reminders';
    }

    public function handle(Input $input, Output $output): int
    {
        $sent = $this->reminders->sendDue();

        $output->success("Sent {$sent['h7']} H-7 and {$sent['h1']} H-1 reminder(s).");

        return 0;
    }
}
