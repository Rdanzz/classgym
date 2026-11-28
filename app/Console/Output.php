<?php

declare(strict_types=1);

namespace App\Console;

final class Output
{
    public function line(string $message = ''): void
    {
        fwrite(STDOUT, $message . PHP_EOL);
    }

    public function success(string $message): void
    {
        $this->line('[OK] ' . $message);
    }

    public function warning(string $message): void
    {
        $this->line('[WARN] ' . $message);
    }

    public function error(string $message): void
    {
        fwrite(STDERR, '[ERROR] ' . $message . PHP_EOL);
    }
}
