<?php

declare(strict_types=1);

namespace App\Console;

use App\Console\Commands\DbSeedCommand;
use App\Console\Commands\MigrateCommand;
use App\Console\Commands\MigrateFreshCommand;
use App\Console\Commands\MigrateRollbackCommand;
use App\Console\Commands\MigrateStatusCommand;
use App\Console\Commands\PaymentsExpireCommand;
use App\Console\Commands\RemindersSendCommand;
use App\Console\Commands\ScheduleRunCommand;
use App\Console\Commands\SessionsGenerateCommand;
use App\Console\Commands\StorageCheckCommand;
use App\Core\Container;
use App\Core\Support\Logger;
use Throwable;

final class ConsoleKernel
{
    private const COMMANDS = [
        MigrateCommand::class,
        MigrateRollbackCommand::class,
        MigrateStatusCommand::class,
        MigrateFreshCommand::class,
        DbSeedCommand::class,
        SessionsGenerateCommand::class,
        PaymentsExpireCommand::class,
        RemindersSendCommand::class,
        ScheduleRunCommand::class,
        StorageCheckCommand::class,
    ];

    public function __construct(
        private readonly Container $container,
        private readonly Logger $logger,
    ) {
    }

    public function handle(array $argv): int
    {
        $output = new Output();
        $name = $argv[1] ?? 'list';
        $commands = $this->commands();

        if ($name === 'list') {
            $this->renderList($commands, $output);

            return 0;
        }

        if (!isset($commands[$name])) {
            $output->error("Command [{$name}] is not defined.");

            return 1;
        }

        try {
            return $commands[$name]->handle(new Input(array_slice($argv, 2)), $output);
        } catch (Throwable $exception) {
            $this->logger->error('Console command failed.', ['command' => $name, 'exception' => $exception]);
            $output->error($exception->getMessage());

            return 1;
        }
    }

    private function commands(): array
    {
        $commands = [];

        foreach (self::COMMANDS as $class) {
            $command = $this->container->make($class);
            $commands[$command->name()] = $command;
        }

        ksort($commands);

        return $commands;
    }

    private function renderList(array $commands, Output $output): void
    {
        $output->line('Hihu Gym Console');
        $output->line();
        $output->line('Available commands:');
        $output->line('  list' . str_repeat(' ', 26) . 'Show available commands');

        foreach ($commands as $name => $command) {
            $output->line('  ' . str_pad($name, 30) . $command->description());
        }
    }
}
