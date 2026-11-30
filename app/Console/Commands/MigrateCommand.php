<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use App\Console\Input;
use App\Console\Output;
use App\Core\Database\Migrator;

final class MigrateCommand implements Command
{
    public function __construct(private readonly Migrator $migrator)
    {
    }

    public function name(): string
    {
        return 'migrate';
    }

    public function description(): string
    {
        return 'Run pending database migrations';
    }

    public function handle(Input $input, Output $output): int
    {
        $ran = $this->migrator->migrate();

        if ($ran === []) {
            $output->line('Nothing to migrate.');

            return 0;
        }

        foreach ($ran as $migration) {
            $output->success('Migrated ' . $migration);
        }

        return 0;
    }
}
