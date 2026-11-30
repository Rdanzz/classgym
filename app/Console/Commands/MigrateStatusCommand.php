<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use App\Console\Input;
use App\Console\Output;
use App\Core\Database\Migrator;

final class MigrateStatusCommand implements Command
{
    public function __construct(private readonly Migrator $migrator)
    {
    }

    public function name(): string
    {
        return 'migrate:status';
    }

    public function description(): string
    {
        return 'Show the status of each migration';
    }

    public function handle(Input $input, Output $output): int
    {
        foreach ($this->migrator->status() as $row) {
            $output->line(($row['ran'] ? '[ran]     ' : '[pending] ') . $row['migration']);
        }

        return 0;
    }
}
