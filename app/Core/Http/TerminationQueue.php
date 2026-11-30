<?php

declare(strict_types=1);

namespace App\Core\Http;

use App\Core\Support\Logger;
use Throwable;

final class TerminationQueue
{
    private array $callbacks = [];

    public function __construct(private readonly Logger $logger)
    {
    }

    public function defer(callable $callback): void
    {
        $this->callbacks[] = $callback;
    }

    public function isEmpty(): bool
    {
        return $this->callbacks === [];
    }

    public function run(): void
    {
        $callbacks = $this->callbacks;
        $this->callbacks = [];

        foreach ($callbacks as $callback) {
            try {
                $callback();
            } catch (Throwable $exception) {
                $this->logger->error('Deferred task failed.', ['exception' => $exception]);
            }
        }
    }
}
