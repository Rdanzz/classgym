<?php

declare(strict_types=1);

namespace Tests\Integration\Member;

use App\Core\Http\FileResponse;
use App\Core\Http\Response;
use App\Services\Storage\StoragePathResolver;
use PDOException;
use Tests\Integration\Auth\AuthTestCase;

final class TestimonialTest extends AuthTestCase
{
    private const VALID_CONTENT = 'Instrukturnya ramah dan kelasnya sangat menyenangkan.';

    private string $storageRoot;

    private int $memberId;

    private int $categoryId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->storageRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hihu-testimonial-' . bin2hex(random_bytes(4));
        $this->container->instance(StoragePathResolver::class, new StoragePathResolver($this->storageRoot . '/private', $this->storageRoot . '/public'));
        $this->freezeTime('2026-12-07 10:00:00');
        $this->db->execute("INSERT INTO gym_settings (setting_key, setting_value) VALUES ('system.sessions_generated_at', '2026-12-07 09:59:00') ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $this->memberId = $this->createMember('member@example.test', ['name' => 'Melati Ayu Lestari']);
        $this->categoryId = $this->factory->category(['name' => 'Yoga']);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->storageRoot);

        parent::tearDown();
    }

    public function testMemberWithoutApprovedPaymentCannotWrite(): void
    {
        $this->factory->payment($this->memberId, $this->categoryId, ['status' => 'pending', 'upload_count' => 1]);
        $this->login('member@example.test');

        $this->assertStringContainsString(e(__('testimonials.member.not_eligible_title')), $this->get('/member/testimonial')->content());
        $this->submit();

        $this->assertSame(0, $this->db->table('testimonials')->count());
        $this->assertSame(__('testimonials.not_eligible'), $this->flashed('error'));
    }

    public function testEligibleMemberWritesPendingTestimonial(): void
    {
        $this->approvedPayment();
        $this->login('member@example.test');

        $this->assertRedirectsTo('/member/testimonial', $this->submit(['rating' => '4']));

        $testimonial = $this->db->table('testimonials')->where('user_id', '=', $this->memberId)->first();
        $this->assertSame('pending', $testimonial['status']);
        $this->assertSame(4, (int) $testimonial['rating']);
        $this->assertSame(self::VALID_CONTENT, $testimonial['content']);
    }

    public function testSecondTestimonialUpdatesSameRowAndResetsModeration(): void
    {
        $this->approvedPayment();
        $id = $this->db->table('testimonials')->insert(['user_id' => $this->memberId, 'rating' => 5, 'content' => self::VALID_CONTENT, 'status' => 'approved', 'is_featured' => 1, 'reviewed_at' => '2026-12-01 10:00:00']);
        $this->login('member@example.test');

        $this->submit(['content' => 'Setelah tiga bulan latihan badan terasa jauh lebih bugar.']);

        $testimonial = $this->db->table('testimonials')->where('id', '=', $id)->first();
        $this->assertSame(1, $this->db->table('testimonials')->count());
        $this->assertSame('pending', $testimonial['status']);
        $this->assertSame(0, (int) $testimonial['is_featured']);
        $this->assertNull($testimonial['reviewed_at']);
    }

    public function testDatabaseAllowsOnlyOneTestimonialPerMember(): void
    {
        $this->db->table('testimonials')->insert(['user_id' => $this->memberId, 'rating' => 5, 'content' => self::VALID_CONTENT]);

        $this->expectException(PDOException::class);
        $this->db->table('testimonials')->insert(['user_id' => $this->memberId, 'rating' => 4, 'content' => self::VALID_CONTENT]);
    }

    public function testContentWithHtmlOrInvalidLengthIsRejected(): void
    {
        $this->approvedPayment();
        $this->login('member@example.test');

        foreach (['<b>Kelasnya bagus sekali dan seru</b>', 'Terlalu pendek.', str_repeat('a', 501)] as $content) {
            $this->submit(['content' => $content]);
            $this->assertArrayHasKey('content', (array) $this->flashed('_errors'));
        }

        $this->submit(['rating' => '6']);
        $this->assertArrayHasKey('rating', (array) $this->flashed('_errors'));
        $this->assertSame(0, $this->db->table('testimonials')->count());
    }

    public function testAdminModeratesAndFeaturesTestimonial(): void
    {
        $id = $this->db->table('testimonials')->insert(['user_id' => $this->memberId, 'rating' => 5, 'content' => self::VALID_CONTENT]);
        $adminId = $this->createAdmin();
        $this->login('admin@example.test');

        $this->assertStringContainsString(self::VALID_CONTENT, $this->get('/admin/testimonials')->content());

        $this->postWithToken('/admin/testimonials/' . $id . '/feature');
        $this->assertSame(0, (int) $this->db->table('testimonials')->where('id', '=', $id)->value('is_featured'));

        $this->postWithToken('/admin/testimonials/' . $id . '/approve');
        $testimonial = $this->db->table('testimonials')->where('id', '=', $id)->first();
        $this->assertSame('approved', $testimonial['status']);
        $this->assertSame($adminId, (int) $testimonial['reviewed_by']);
        $this->assertSame(1, $this->db->table('notifications')->where('type', '=', 'testimonial_approved')->count());
        $this->assertCount(0, $this->mailer()->sentTo('member@example.test'));

        $this->postWithToken('/admin/testimonials/' . $id . '/feature');
        $this->assertSame(1, (int) $this->db->table('testimonials')->where('id', '=', $id)->value('is_featured'));

        $this->postWithToken('/admin/testimonials/' . $id . '/feature');
        $this->assertSame(0, (int) $this->db->table('testimonials')->where('id', '=', $id)->value('is_featured'));
    }

    public function testRejectRequiresReasonAndNotifiesMember(): void
    {
        $id = $this->db->table('testimonials')->insert(['user_id' => $this->memberId, 'rating' => 5, 'content' => self::VALID_CONTENT]);
        $this->createAdmin();
        $this->login('admin@example.test');

        $this->postWithToken('/admin/testimonials/' . $id . '/reject', ['reason' => '']);
        $this->assertSame('pending', $this->db->table('testimonials')->where('id', '=', $id)->value('status'));

        $this->postWithToken('/admin/testimonials/' . $id . '/reject', ['reason' => 'Mohon tidak mencantumkan nomor telepon.']);
        $testimonial = $this->db->table('testimonials')->where('id', '=', $id)->first();
        $this->assertSame('rejected', $testimonial['status']);
        $this->assertSame('Mohon tidak mencantumkan nomor telepon.', $testimonial['rejection_reason']);
        $this->assertSame(1, $this->db->table('notifications')->where('type', '=', 'testimonial_rejected')->count());
    }

    public function testHomepageShowsOnlyApprovedFeaturedWithFirstName(): void
    {
        $other = $this->createMember('other@example.test', ['name' => 'Dewi Sartika Putri']);
        $third = $this->createMember('third@example.test', ['name' => 'Rina Hidayati']);
        $this->db->table('testimonials')->insert(['user_id' => $this->memberId, 'rating' => 5, 'content' => 'Testimoni featured yang disetujui admin.', 'status' => 'approved', 'is_featured' => 1]);
        $this->db->table('testimonials')->insert(['user_id' => $other, 'rating' => 5, 'content' => 'Testimoni disetujui tapi tidak featured.', 'status' => 'approved', 'is_featured' => 0]);
        $this->db->table('testimonials')->insert(['user_id' => $third, 'rating' => 5, 'content' => 'Testimoni yang masih menunggu moderasi.', 'status' => 'pending']);

        $content = $this->get('/')->content();

        $this->assertStringContainsString('Testimoni featured yang disetujui admin.', $content);
        $this->assertStringContainsString('Melati', $content);
        $this->assertStringNotContainsString('Ayu Lestari', $content);
        $this->assertStringNotContainsString('Testimoni disetujui tapi tidak featured.', $content);
        $this->assertStringNotContainsString('Testimoni yang masih menunggu moderasi.', $content);
    }

    public function testProfilePhotoIsPublicOnlyThroughApprovedTestimonial(): void
    {
        $path = 'profile-photos/2026/12/' . str_repeat('b', 32) . '.png';
        mkdir($this->storageRoot . '/private/profile-photos/2026/12', 0777, true);
        $image = imagecreatetruecolor(20, 20);
        imagepng($image, $this->storageRoot . '/private/' . $path);
        imagedestroy($image);
        $this->db->table('member_profiles')->where('user_id', '=', $this->memberId)->update(['photo_path' => $path]);
        $id = $this->db->table('testimonials')->insert(['user_id' => $this->memberId, 'rating' => 5, 'content' => self::VALID_CONTENT, 'status' => 'pending']);

        $this->assertSame(404, $this->get('/media/testimonials/' . $id)->status());

        $this->db->table('testimonials')->where('id', '=', $id)->update(['status' => 'approved', 'is_featured' => 1]);
        $response = $this->get('/media/testimonials/' . $id);
        $this->assertInstanceOf(FileResponse::class, $response);
        $this->assertSame('image/png', $response->header('Content-Type'));
        $this->assertStringContainsString('/media/testimonials/' . $id, $this->get('/')->content());

        $this->db->table('users')->where('id', '=', $this->memberId)->update(['is_active' => 0]);
        $this->assertSame(404, $this->get('/media/testimonials/' . $id)->status());
    }

    private function submit(array $overrides = []): Response
    {
        return $this->postWithToken('/member/testimonial', array_merge(['rating' => '5', 'content' => self::VALID_CONTENT], $overrides));
    }

    private function approvedPayment(): void
    {
        $this->factory->payment($this->memberId, $this->categoryId, ['status' => 'approved']);
    }

    private function flashed(string $key): mixed
    {
        $session = $this->session();
        $session->start();

        return $session->getFlash($key);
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
