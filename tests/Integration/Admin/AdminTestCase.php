<?php

declare(strict_types=1);

namespace Tests\Integration\Admin;

use App\Core\Http\UploadedFile;
use App\Core\Support\FrozenClock;
use App\Services\Storage\StoragePathResolver;
use Tests\Integration\Auth\AuthTestCase;

abstract class AdminTestCase extends AuthTestCase
{
    protected int $adminId;

    protected string $storageRoot;

    protected ?FrozenClock $clock = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->storageRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hihu-admin-storage-' . bin2hex(random_bytes(4));
        $this->container->instance(StoragePathResolver::class, new StoragePathResolver(
            $this->storageRoot . DIRECTORY_SEPARATOR . 'private',
            $this->storageRoot . DIRECTORY_SEPARATOR . 'public',
        ));

        $frozenAt = $this->frozenAt();

        if ($frozenAt !== null) {
            $this->clock = $this->freezeTime($frozenAt);
        }

        $this->adminId = $this->createAdmin();
        $this->login('admin@example.test');
    }

    protected function frozenAt(): ?string
    {
        return null;
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->storageRoot);

        parent::tearDown();
    }

    protected function imageUpload(string $name, int $width = 120, int $height = 80): UploadedFile
    {
        $directory = $this->storageRoot . DIRECTORY_SEPARATOR . 'fixtures';

        if (!is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        $path = $directory . DIRECTORY_SEPARATOR . $name;
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 20, 120, 200));
        imagepng($image, $path);
        imagedestroy($image);

        return UploadedFile::fromLocalFile($path, $name);
    }

    protected function flashErrors(): array
    {
        $session = $this->session();
        $session->start();
        $errors = (array) $session->getFlash('_errors', []);
        $session->save();

        return $errors;
    }

    protected function flashMessage(string $key): ?string
    {
        $session = $this->session();
        $session->start();
        $message = $session->getFlash($key);
        $session->save();

        return is_string($message) ? $message : null;
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        foreach (scandir($directory) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = $directory . DIRECTORY_SEPARATOR . $entry;

            if (is_dir($path)) {
                $this->removeDirectory($path);
                continue;
            }

            unlink($path);
        }

        rmdir($directory);
    }
}
