<?php

declare(strict_types=1);

namespace App\Services\System;

use RuntimeException;

final class MaintenanceState
{
    private const MARKER_FILE = 'maintenance.last';

    private const LOCK_FILE = 'maintenance.lock';

    private mixed $lockHandle = null;

    public function __construct(
        private readonly string $directory,
        private readonly string $logsDirectory,
    ) {
    }

    public function lastRunDate(): ?string
    {
        $path = $this->path(self::MARKER_FILE);

        if (!is_file($path)) {
            return null;
        }

        $value = trim((string) file_get_contents($path));

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : null;
    }

    public function markRun(string $date): void
    {
        $this->ensureDirectory();
        file_put_contents($this->path(self::MARKER_FILE), $date, LOCK_EX);
    }

    public function acquireLock(): bool
    {
        $this->ensureDirectory();
        $handle = fopen($this->path(self::LOCK_FILE), 'c');

        if ($handle === false) {
            throw new RuntimeException('Unable to open the maintenance lock file.');
        }

        if (!flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);

            return false;
        }

        $this->lockHandle = $handle;

        return true;
    }

    public function releaseLock(): void
    {
        if ($this->lockHandle === null) {
            return;
        }

        flock($this->lockHandle, LOCK_UN);
        fclose($this->lockHandle);
        $this->lockHandle = null;
    }

    public function logsDirectory(): string
    {
        return $this->logsDirectory;
    }

    private function ensureDirectory(): void
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0775, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Unable to create the maintenance directory.');
        }
    }

    private function path(string $file): string
    {
        return rtrim($this->directory, '/\\') . DIRECTORY_SEPARATOR . $file;
    }
}
