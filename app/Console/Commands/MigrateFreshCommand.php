<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use App\Console\Input;
use App\Console\Output;
use App\Core\Container;
use App\Core\Database\Migrator;
use App\Core\Support\Config;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;

final class MigrateFreshCommand implements Command
{
    public function __construct(
        private readonly Migrator $migrator,
        private readonly Config $config,
        private readonly Container $container,
    ) {
    }

    public function name(): string
    {
        return 'migrate:fresh';
    }

    public function description(): string
    {
        return 'Drop all tables and run every migration (--seed, --demo)';
    }

    public function handle(Input $input, Output $output): int
    {
        if ($this->config->get('app.env') === 'production') {
            $output->error('migrate:fresh is disabled in production.');

            return 1;
        }

        if ($input->hasOption('demo') && $this->config->get('app.env') !== 'local') {
            $output->error('Demo data can only be seeded when APP_ENV is local.');

            return 1;
        }

        $ran = $this->migrator->fresh();
        $output->success('Dropped all tables and ran ' . count($ran) . ' migrations.');

        if ($input->hasOption('seed') || $input->hasOption('demo')) {
            $this->container->make(DatabaseSeeder::class)->run();
            $output->success('Seeded base data.');
        }

        if ($input->hasOption('demo')) {
            $this->container->make(DemoSeeder::class)->run();
            $output->success('Seeded demo data.');
        }

        return 0;
    }
}
