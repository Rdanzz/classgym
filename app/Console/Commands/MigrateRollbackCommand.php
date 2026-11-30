<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use App\Console\Input;
use App\Console\Output;
use App\Core\Database\Migrator;

final class MigrateRollbackCommand implements Command
{
    public function __construct(private readonly Migrator $migrator)
    {
    }

    public function name(): string
    {
        return 'migrate:rollback';
    }

    public function description(): string
    {
        return 'Roll back the last batch of migrations';
    }

    public function handle(Input $input, Output $output): int
    {
        $rolledBack = $this->migrator->rollback();

        if ($rolledBack === []) {
            $output->line('Nothing to roll back.');

            return 0;
        }

        foreach ($rolledBack as $migration) {
            $output->success('Rolled back ' . $migration);
        }

        return 0;
    }
}
