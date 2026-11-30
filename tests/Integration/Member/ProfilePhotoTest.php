<?php

declare(strict_types=1);

namespace Tests\Integration\Member;

use App\Core\Http\FileResponse;
use App\Core\Http\UploadedFile;
use App\Services\Storage\StoragePathResolver;
use Tests\Integration\Auth\AuthTestCase;

final class ProfilePhotoTest extends AuthTestCase
{
    private string $storageRoot;

    private string $fixtures;

    private int $memberId;

    protected function setUp(): void
    {
        parent::setUp();

        $suffix = bin2hex(random_bytes(4));
        $this->storageRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hihu-storage-' . $suffix;
        $this->fixtures = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hihu-fixtures-' . $suffix;
        mkdir($this->fixtures, 0777, true);

        $this->container->instance(StoragePathResolver::class, new StoragePathResolver(
            $this->storageRoot . DIRECTORY_SEPARATOR . 'private',
            $this->storageRoot . DIRECTORY_SEPARATOR . 'public',
        ));

        $this->memberId = $this->createMember();
        $this->login('member@example.test');
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->storageRoot);
        $this->removeDirectory($this->fixtures);

        parent::tearDown();
    }

    public function testValidImageIsReEncodedWithRandomNameAndServedToOwner(): void
    {
        $this->upload($this->pngFixture('avatar.png', 400, 300));

        $path = (string) $this->db->table('member_profiles')->where('user_id', '=', $this->memberId)->value('photo_path');

        $this->assertMatchesRegularExpression('#^profile-photos/\d{4}/\d{2}/[0-9a-f]{32}\.png$#', $path);
        $this->assertFileExists($this->storageRoot . '/private/' . $path);

        $response = $this->get('/member/profile/photo');

        $this->assertInstanceOf(FileResponse::class, $response);
        $this->assertSame('image/png', $response->header('Content-Type'));
        $this->assertSame('nosniff', $response->header('X-Content-Type-Options'));
        $this->assertStringContainsString('no-store', (string) $response->header('Cache-Control'));
    }

    public function testLargeImagesAreDownscaled(): void
    {
        $this->upload($this->pngFixture('large.png', 1600, 800));

        $path = (string) $this->db->table('member_profiles')->where('user_id', '=', $this->memberId)->value('photo_path');
        [$width, $height] = getimagesize($this->storageRoot . '/private/' . $path);

        $this->assertSame(640, $width);
        $this->assertSame(320, $height);
    }

    public function testExifMetadataIsStripped(): void
    {
        $source = $this->fixtures . '/with-exif.jpg';
        $image = imagecreatetruecolor(64, 64);
        imagejpeg($image, $source);
        imagedestroy($image);

        $jpeg = (string) file_get_contents($source);
        $exif = "Exif\0\0" . str_repeat('GPS-SECRET-LOCATION', 4);
        $segment = "\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif;
        file_put_contents($source, substr($jpeg, 0, 2) . $segment . substr($jpeg, 2));

        $this->assertStringContainsString('GPS-SECRET-LOCATION', (string) file_get_contents($source));

        $this->upload(UploadedFile::fromLocalFile($source, 'with-exif.jpg'));

        $path = (string) $this->db->table('member_profiles')->where('user_id', '=', $this->memberId)->value('photo_path');
        $stored = (string) file_get_contents($this->storageRoot . '/private/' . $path);

        $this->assertStringNotContainsString('GPS-SECRET-LOCATION', $stored);
    }

    public function testReplacingPhotoDeletesPreviousFile(): void
    {
        $this->upload($this->pngFixture('first.png', 100, 100));
        $firstPath = (string) $this->db->table('member_profiles')->where('user_id', '=', $this->memberId)->value('photo_path');

        $this->upload($this->pngFixture('second.png', 120, 120));
        $secondPath = (string) $this->db->table('member_profiles')->where('user_id', '=', $this->memberId)->value('photo_path');

        $this->assertNotSame($firstPath, $secondPath);
        $this->assertFileDoesNotExist($this->storageRoot . '/private/' . $firstPath);
        $this->assertFileExists($this->storageRoot . '/private/' . $secondPath);
    }

    public function testPhpFileDisguisedAsJpegIsRejected(): void
    {
        $path = $this->fixtures . '/shell.jpg';
        file_put_contents($path, "<?php echo 'disguised script'; ?>");

        $this->upload(UploadedFile::fromLocalFile($path, 'shell.jpg'));

        $this->assertPhotoRejected();
    }

    public function testDisallowedExtensionIsRejected(): void
    {
        $path = $this->fixtures . '/animation.gif';
        $image = imagecreatetruecolor(10, 10);
        imagegif($image, $path);
        imagedestroy($image);

        $this->upload(UploadedFile::fromLocalFile($path, 'animation.gif'));

        $this->assertPhotoRejected();
    }

    public function testMismatchedExtensionAndContentIsRejected(): void
    {
        $png = $this->pngFixture('real.png', 50, 50);

        $this->upload(UploadedFile::fromLocalFile($png->temporaryPath, 'renamed.jpg'));

        $this->assertPhotoRejected();
    }

    public function testOversizedFileIsRejected(): void
    {
        $path = $this->fixtures . '/huge.jpg';
        $image = imagecreatetruecolor(2000, 2000);

        for ($index = 0; $index < 40000; $index++) {
            imagesetpixel($image, random_int(0, 1999), random_int(0, 1999), random_int(0, 0xFFFFFF));
        }

        imagejpeg($image, $path, 100);
        imagedestroy($image);
        file_put_contents($path, str_repeat("\0", 1024 * 1024), FILE_APPEND);

        $this->upload(UploadedFile::fromLocalFile($path, 'huge.jpg'));

        $this->assertPhotoRejected();
    }

    public function testExcessiveDimensionsAreRejected(): void
    {
        $this->upload($this->pngFixture('wide.png', 6001, 1));

        $this->assertPhotoRejected();
    }

    public function testMemberWithoutPhotoGetsNotFound(): void
    {
        $this->assertSame(404, $this->get('/member/profile/photo')->status());
    }

    public function testPhotoRouteOnlyServesTheCurrentMember(): void
    {
        $this->upload($this->pngFixture('owner.png', 80, 80));
        $this->postWithToken('/logout');

        $this->createMember('other@example.test');
        $this->login('other@example.test');

        $this->assertSame(404, $this->get('/member/profile/photo')->status());
    }

    public function testUploadIsRateLimitedPerUser(): void
    {
        for ($attempt = 1; $attempt <= 20; $attempt++) {
            $this->postWithToken('/member/profile/photo');
        }

        $this->assertSame(429, $this->postWithToken('/member/profile/photo')->status());
    }

    private function upload(UploadedFile $file): void
    {
        $this->postWithToken('/member/profile/photo', [], [], ['photo' => $file]);
    }

    private function pngFixture(string $name, int $width, int $height): UploadedFile
    {
        $path = $this->fixtures . DIRECTORY_SEPARATOR . $name;
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 217, 52, 58));
        imagepng($image, $path);
        imagedestroy($image);

        return UploadedFile::fromLocalFile($path, $name);
    }

    private function assertPhotoRejected(): void
    {
        $session = $this->session();
        $session->start();

        $this->assertArrayHasKey('photo', (array) $session->getFlash('_errors', []));
        $this->assertNull($this->db->table('member_profiles')->where('user_id', '=', $this->memberId)->value('photo_path'));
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
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }

        rmdir($directory);
    }
}
