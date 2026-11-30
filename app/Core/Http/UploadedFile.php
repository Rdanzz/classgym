<?php

declare(strict_types=1);

namespace App\Core\Http;

use finfo;

final class UploadedFile
{
    public function __construct(
        public readonly string $clientName,
        public readonly string $clientMimeType,
        public readonly string $temporaryPath,
        public readonly int $error,
        public readonly int $size,
        private readonly bool $trustedLocalFile = false,
    ) {
    }

    public static function normalize(array $files): array
    {
        $normalized = [];

        foreach ($files as $field => $file) {
            if (!is_array($file) || !isset($file['name'], $file['tmp_name'], $file['error'])) {
                continue;
            }

            if (is_array($file['name'])) {
                $normalized[$field] = self::normalizeMultiple($file);
                continue;
            }

            $normalized[$field] = new self(
                (string) $file['name'],
                (string) ($file['type'] ?? ''),
                (string) $file['tmp_name'],
                (int) $file['error'],
                (int) ($file['size'] ?? 0),
            );
        }

        return $normalized;
    }

    public static function fromLocalFile(string $path, string $clientName, int $error = UPLOAD_ERR_OK): self
    {
        return new self(
            $clientName,
            '',
            $path,
            $error,
            is_file($path) ? (int) filesize($path) : 0,
            true,
        );
    }

    public function isPresent(): bool
    {
        return $this->error !== UPLOAD_ERR_NO_FILE;
    }

    public function isValid(): bool
    {
        if ($this->error !== UPLOAD_ERR_OK) {
            return false;
        }

        return $this->trustedLocalFile ? is_file($this->temporaryPath) : is_uploaded_file($this->temporaryPath);
    }

    public function clientExtension(): string
    {
        return strtolower(pathinfo($this->clientName, PATHINFO_EXTENSION));
    }

    public function detectedMimeType(): string
    {
        if (!is_file($this->temporaryPath)) {
            return '';
        }

        set_error_handler(static fn (): bool => true);

        try {
            $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($this->temporaryPath);
        } finally {
            restore_error_handler();
        }

        return is_string($mimeType) ? $mimeType : '';
    }

    public function moveTo(string $destination): bool
    {
        if ($this->trustedLocalFile) {
            return copy($this->temporaryPath, $destination);
        }

        return move_uploaded_file($this->temporaryPath, $destination);
    }

    private static function normalizeMultiple(array $file): array
    {
        $files = [];

        foreach ($file['name'] as $index => $name) {
            if (is_array($name)) {
                continue;
            }

            $files[$index] = new self(
                (string) $name,
                (string) ($file['type'][$index] ?? ''),
                (string) ($file['tmp_name'][$index] ?? ''),
                (int) ($file['error'][$index] ?? UPLOAD_ERR_NO_FILE),
                (int) ($file['size'][$index] ?? 0),
            );
        }

        return $files;
    }
}
