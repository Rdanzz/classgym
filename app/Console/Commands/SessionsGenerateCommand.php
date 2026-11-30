<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use App\Console\Input;
use App\Console\Output;
use App\Core\Support\Clock;
use App\Enums\GymSettingKey;
use App\Services\Classes\ClassSessionGenerator;
use App\Services\Content\GymSettingService;

final class SessionsGenerateCommand implements Command
{
    public function __construct(
        private readonly ClassSessionGenerator $generator,
        private readonly GymSettingService $settings,
        private readonly Clock $clock,
    ) {
    }

    public function name(): string
    {
        return 'sessions:generate';
    }

    public function description(): string
    {
        return 'Generate class sessions for the coming days';
    }

    public function handle(Input $input, Output $output): int
    {
        $created = $this->generator->generate();
        $this->settings->set(GymSettingKey::SystemSessionsGeneratedAt->value, $this->clock->now()->format('Y-m-d H:i:s'), null);

        $output->success("Generated {$created} new session(s).");

        return 0;
    }
}
