<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use App\Console\Input;
use App\Console\Output;
use App\Services\System\MaintenanceRunner;

final class ScheduleRunCommand implements Command
{
    public function __construct(private readonly MaintenanceRunner $runner)
    {
    }

    public function name(): string
    {
        return 'schedule:run';
    }

    public function description(): string
    {
        return 'Run daily maintenance tasks once per day (use --force to run now)';
    }

    public function handle(Input $input, Output $output): int
    {
        $results = $input->hasOption('force') ? $this->runner->runAll() : $this->runner->runIfDue();

        if ($results === null) {
            $output->success('Daily maintenance already ran today.');

            return 0;
        }

        $output->success('Maintenance finished: ' . json_encode($results, JSON_UNESCAPED_SLASHES));

        return 0;
    }
}
