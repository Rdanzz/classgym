<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use App\Console\Input;
use App\Console\Output;
use App\Core\Application;
use App\Core\Support\Config;

final class StorageCheckCommand implements Command
{
    private const WRITABLE_DIRECTORIES = [
        'storage/framework',
        'storage/framework/sessions',
        'storage/logs',
        'storage/uploads/private',
        'storage/uploads/public',
    ];

    private const PROTECTED_DIRECTORIES = ['app', 'bin', 'bootstrap', 'config', 'database', 'docs', 'resources', 'routes', 'storage', 'tests'];

    public function __construct(
        private readonly Application $app,
        private readonly Config $config,
    ) {
    }

    public function name(): string
    {
        return 'storage:check';
    }

    public function description(): string
    {
        return 'Check storage permissions, directory protection, and production settings';
    }

    public function handle(Input $input, Output $output): int
    {
        $problems = array_merge($this->storageProblems(), $this->protectionProblems(), $this->productionProblems());

        foreach ($problems as $problem) {
            $output->error($problem);
        }

        if ($problems !== []) {
            return 1;
        }

        $output->success('Storage, directory protection, and environment settings look good.');

        return 0;
    }

    private function storageProblems(): array
    {
        $problems = [];

        foreach (self::WRITABLE_DIRECTORIES as $directory) {
            $path = $this->app->basePath($directory);

            if (!is_dir($path) && !@mkdir($path, 0775, true)) {
                $problems[] = "Directory {$directory} does not exist and cannot be created.";
                continue;
            }

            if (!is_writable($path)) {
                $problems[] = "Directory {$directory} is not writable by PHP.";
            }
        }

        return $problems;
    }

    private function protectionProblems(): array
    {
        $problems = [];

        if (!is_file($this->app->basePath('.htaccess'))) {
            $problems[] = 'Root .htaccess is missing; the project root must not be publicly browsable.';
        }

        foreach (self::PROTECTED_DIRECTORIES as $directory) {
            $file = $this->app->basePath($directory . '/.htaccess');

            if (!is_file($file) || !str_contains((string) file_get_contents($file), 'Require all denied')) {
                $problems[] = "Directory {$directory} is missing a deny-all .htaccess.";
            }
        }

        return $problems;
    }

    private function productionProblems(): array
    {
        if ($this->config->get('app.env') !== 'production') {
            return [];
        }

        $problems = [];

        if ($this->config->get('app.debug') === true) {
            $problems[] = 'APP_DEBUG must be false in production.';
        }

        if (!str_starts_with((string) $this->config->get('app.url'), 'https://')) {
            $problems[] = 'APP_URL must use https:// in production.';
        }

        if ($this->config->get('session.secure') !== true) {
            $problems[] = 'SESSION_SECURE_COOKIE must be true in production.';
        }

        if ($this->config->get('mail.mailer') !== 'smtp') {
            $problems[] = 'MAIL_MAILER must be smtp in production.';
        }

        return $problems;
    }
}
