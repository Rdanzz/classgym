<?php

declare(strict_types=1);

namespace App\Core\Http;

final class FileResponse extends Response
{
    public function __construct(
        private readonly string $path,
        string $mimeType,
        string $downloadName,
        string $disposition = 'inline',
        string $cacheControl = 'private, no-store',
    ) {
        parent::__construct('', 200, [
            'Content-Type' => $mimeType,
            'Content-Length' => (string) (is_file($path) ? filesize($path) : 0),
            'Content-Disposition' => sprintf('%s; filename="%s"', $disposition, self::safeFilename($downloadName)),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $cacheControl,
            'Content-Security-Policy' => "default-src 'none'",
        ]);
    }

    public function path(): string
    {
        return $this->path;
    }

    protected function sendContent(): void
    {
        readfile($this->path);
    }

    private static function safeFilename(string $name): string
    {
        $sanitized = preg_replace('/[^A-Za-z0-9._-]/', '-', $name) ?? 'file';

        return trim($sanitized, '.-') !== '' ? $sanitized : 'file';
    }
}
