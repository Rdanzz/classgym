<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use App\Console\Input;
use App\Console\Output;
use App\Core\Container;
use App\Core\Support\Config;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;

final class DbSeedCommand implements Command
{
    public function __construct(
        private readonly Container $container,
        private readonly Config $config,
    ) {
    }

    public function name(): string
    {
        return 'db:seed';
    }

    public function description(): string
    {
        return 'Seed base data (--demo adds demo data, local only)';
    }

    public function handle(Input $input, Output $output): int
    {
        if ($input->hasOption('demo') && $this->config->get('app.env') !== 'local') {
            $output->error('Demo data can only be seeded when APP_ENV is local.');

            return 1;
        }

        $this->container->make(DatabaseSeeder::class)->run();
        $output->success('Seeded base data.');

        if ($input->hasOption('demo')) {
            $this->container->make(DemoSeeder::class)->run();
            $output->success('Seeded demo data.');
        }

        return 0;
    }
}
