<?php

declare(strict_types=1);

namespace App\Services\Storage;

use App\Core\Exceptions\ValidationException;
use App\Core\Http\UploadedFile;
use App\Core\Support\Clock;
use App\Core\Support\Config;
use GdImage;
use InvalidArgumentException;

final class FileUploadService
{
    private const MIME_BY_EXTENSION = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'pdf' => 'application/pdf',
    ];

    private const EXTENSION_BY_MIME = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    private const IMAGE_TYPE_BY_MIME = [
        'image/jpeg' => IMAGETYPE_JPEG,
        'image/png' => IMAGETYPE_PNG,
        'image/webp' => IMAGETYPE_WEBP,
    ];

    private const DANGEROUS_PDF_PATTERN = '#/(JavaScript|JS|Launch|EmbeddedFile|RichMedia|XFA)\b#';

    private const JPEG_QUALITY = 85;

    private const WEBP_QUALITY = 85;

    private const PNG_COMPRESSION = 6;

    private const FILE_PERMISSIONS = 0640;

    public function __construct(
        private readonly StoragePathResolver $paths,
        private readonly Config $config,
        private readonly Clock $clock,
    ) {
    }

    public function store(UploadedFile $file, string $type, string $field): StoredFile
    {
        $rules = $this->config->get('storage.uploads.' . $type);

        if (!is_array($rules)) {
            throw new InvalidArgumentException("Upload type [{$type}] is not configured.");
        }

        if (!$file->isValid()) {
            $this->fail($field, 'file');
        }

        if ($file->size <= 0 || $file->size > (int) $rules['max_kb'] * 1024) {
            $this->fail($field, 'max_kb', ['limit' => (int) $rules['max_kb']]);
        }

        $extension = $file->clientExtension();
        $mimeType = $file->detectedMimeType();

        if (!in_array($extension, $rules['extensions'], true) || (self::MIME_BY_EXTENSION[$extension] ?? null) !== $mimeType) {
            $this->fail($field, 'mimes', ['values' => implode(', ', array_map('strtoupper', array_unique(array_map(
                static fn (string $allowed): string => $allowed === 'jpeg' ? 'jpg' : $allowed,
                $rules['extensions'],
            ))))]);
        }

        $relativePath = $rules['directory'] . '/' . $this->clock->now()->format('Y/m') . '/'
            . bin2hex(random_bytes(16)) . '.' . self::EXTENSION_BY_MIME[$mimeType];
        $absolutePath = $this->paths->absolute($rules['visibility'], $relativePath);
        $this->ensureDirectory(dirname($absolutePath));

        if ($mimeType === 'application/pdf') {
            $this->storePdf($file, $absolutePath, $field);
        } else {
            $this->storeImage($file->temporaryPath, $mimeType, $absolutePath, (int) ($rules['max_output_dimension'] ?? 0), $field);
        }

        chmod($absolutePath, self::FILE_PERMISSIONS);

        return new StoredFile($rules['visibility'], $relativePath, $mimeType, (int) filesize($absolutePath));
    }

    public function delete(string $visibility, ?string $relativePath): void
    {
        if ($relativePath === null || $relativePath === '' || !$this->paths->exists($visibility, $relativePath)) {
            return;
        }

        unlink($this->paths->absolute($visibility, $relativePath));
    }

    private function storeImage(string $sourcePath, string $mimeType, string $destination, int $maxOutputDimension, string $field): void
    {
        $info = $this->withoutWarnings(static fn (): array|false => getimagesize($sourcePath));
        $maxDimension = (int) $this->config->get('storage.max_image_dimension', 6000);

        if ($info === false || $info[2] !== self::IMAGE_TYPE_BY_MIME[$mimeType] || $info[0] < 1 || $info[1] < 1) {
            $this->fail($field, 'image_invalid');
        }

        if ($info[0] > $maxDimension || $info[1] > $maxDimension) {
            $this->fail($field, 'image_dimensions', ['limit' => $maxDimension]);
        }

        $image = $this->withoutWarnings(static fn (): GdImage|false => match ($mimeType) {
            'image/jpeg' => imagecreatefromjpeg($sourcePath),
            'image/png' => imagecreatefrompng($sourcePath),
            'image/webp' => imagecreatefromwebp($sourcePath),
        });

        if (!$image instanceof GdImage) {
            $this->fail($field, 'image_invalid');
        }

        $image = $this->downscale($image, $maxOutputDimension);

        $written = match ($mimeType) {
            'image/jpeg' => imagejpeg($image, $destination, self::JPEG_QUALITY),
            'image/png' => $this->writeWithAlpha($image, static fn (GdImage $canvas): bool => imagepng($canvas, $destination, self::PNG_COMPRESSION)),
            'image/webp' => $this->writeWithAlpha($image, static fn (GdImage $canvas): bool => imagewebp($canvas, $destination, self::WEBP_QUALITY)),
        };

        imagedestroy($image);

        if (!$written) {
            $this->fail($field, 'file');
        }
    }

    private function downscale(GdImage $image, int $maxOutputDimension): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        if ($maxOutputDimension <= 0 || max($width, $height) <= $maxOutputDimension) {
            return $image;
        }

        $ratio = $maxOutputDimension / max($width, $height);
        $resized = imagecreatetruecolor(max(1, (int) round($width * $ratio)), max(1, (int) round($height * $ratio)));
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, imagesx($resized), imagesy($resized), $width, $height);
        imagedestroy($image);

        return $resized;
    }

    private function writeWithAlpha(GdImage $image, callable $writer): bool
    {
        imagealphablending($image, false);
        imagesavealpha($image, true);

        return $writer($image);
    }

    private function storePdf(UploadedFile $file, string $destination, string $field): void
    {
        $contents = (string) file_get_contents($file->temporaryPath);

        if (!str_starts_with($contents, '%PDF-') || preg_match(self::DANGEROUS_PDF_PATTERN, $contents) === 1) {
            $this->fail($field, 'pdf_invalid');
        }

        if (!$file->moveTo($destination)) {
            $this->fail($field, 'file');
        }
    }

    private function withoutWarnings(callable $operation): mixed
    {
        set_error_handler(static fn (): bool => true);

        try {
            return $operation();
        } finally {
            restore_error_handler();
        }
    }

    private function ensureDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            mkdir($directory, 0770, true);
        }
    }

    private function fail(string $field, string $messageKey, array $parameters = []): never
    {
        throw ValidationException::withMessages([
            $field => __('validation.' . $messageKey, array_merge(['attribute' => __('validation.attributes.' . $field)], $parameters)),
        ]);
    }
}
