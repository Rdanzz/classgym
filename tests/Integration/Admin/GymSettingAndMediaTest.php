<?php

declare(strict_types=1);

namespace Tests\Integration\Admin;

use App\Core\Http\UploadedFile;
use App\Services\Content\GymSettingService;
use InvalidArgumentException;

final class GymSettingAndMediaTest extends AdminTestCase
{
    private const VALID_INPUT = [
        'gym_name' => 'Hihu Gym Kemang',
        'gym_tagline' => 'Latihan terarah setiap hari.',
        'contact_whatsapp' => '0812 3456 7890',
        'contact_email' => 'Halo@HihuGym.test',
        'contact_maps_embed_url' => 'https://www.google.com/maps/embed?pb=abc123',
        'social_instagram' => 'https://instagram.com/hihugym',
        'branch_name' => 'Hihu Gym Kemang',
        'branch_address' => 'Jl. Kemang Raya No. 12, Jakarta Selatan',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->db->table('branches')->insert(['name' => 'Pusat', 'slug' => 'pusat', 'address' => 'Alamat lama cabang']);
    }

    public function testSettingsAreSavedAndNormalized(): void
    {
        $this->assertRedirectsTo('/admin/settings', $this->postWithToken('/admin/settings', self::VALID_INPUT));

        $settings = $this->container->make(GymSettingService::class)->all();

        $this->assertSame('Hihu Gym Kemang', $settings['gym.name']);
        $this->assertSame('+6281234567890', $settings['contact.whatsapp']);
        $this->assertSame('halo@hihugym.test', $settings['contact.email']);
        $this->assertNull($settings['gym.description']);
        $this->assertSame('Jl. Kemang Raya No. 12, Jakarta Selatan', $this->db->table('branches')->where('slug', '=', 'pusat')->value('address'));
    }

    public function testUnknownAndSystemKeysAreIgnored(): void
    {
        $this->postWithToken('/admin/settings', array_merge(self::VALID_INPUT, [
            'payment_secret' => 'should-not-save',
            'system_sessions_generated_at' => '2026-01-01',
        ]));

        $this->assertFalse($this->db->table('gym_settings')->where('setting_key', '=', 'payment_secret')->exists());
        $this->assertNull($this->db->table('gym_settings')->where('setting_key', '=', 'system.sessions_generated_at')->value('setting_value'));
    }

    public function testServiceRejectsKeysOutsideAllowlist(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->container->make(GymSettingService::class)->set('app.debug', 'true', $this->adminId);
    }

    public function testMapsUrlMustBeGoogleEmbed(): void
    {
        $this->postWithToken('/admin/settings', array_merge(self::VALID_INPUT, ['contact_maps_embed_url' => 'https://evil.example/embed']));

        $this->assertArrayHasKey('contact_maps_embed_url', $this->flashErrors());
    }

    public function testSocialLinksMustBeHttps(): void
    {
        $this->postWithToken('/admin/settings', array_merge(self::VALID_INPUT, ['social_facebook' => 'javascript:alert(1)']));
        $this->assertArrayHasKey('social_facebook', $this->flashErrors());

        $this->postWithToken('/admin/settings', array_merge(self::VALID_INPUT, ['social_tiktok' => 'http://tiktok.com/@hihu']));
        $this->assertArrayHasKey('social_tiktok', $this->flashErrors());
    }

    public function testLogoAcceptsPngAndRejectsJpeg(): void
    {
        $this->postWithToken('/admin/settings', self::VALID_INPUT, [], ['logo' => $this->imageUpload('logo.png', 200, 200)]);
        $this->assertMatchesRegularExpression('#^gym/\d{4}/\d{2}/[0-9a-f]{32}\.png$#', (string) $this->container->make(GymSettingService::class)->all()['gym.logo_path']);

        $jpeg = $this->storageRoot . '/fixtures/logo.jpg';
        $image = imagecreatetruecolor(50, 50);
        imagejpeg($image, $jpeg);
        imagedestroy($image);

        $this->postWithToken('/admin/settings', self::VALID_INPUT, [], ['logo' => UploadedFile::fromLocalFile($jpeg, 'logo.jpg')]);
        $this->assertArrayHasKey('logo', $this->flashErrors());
    }

    public function testMediaRouteRejectsTraversalAndMissingFiles(): void
    {
        foreach (['/media/../.env', '/media/..%2F..%2F.env', '/media/categories/missing.png', '/media/categories/file.php'] as $path) {
            $this->assertSame(404, $this->get($path)->status(), $path);
        }
    }

    public function testMediaRouteNeverServesPrivateFiles(): void
    {
        $privateDirectory = $this->storageRoot . '/private/profile-photos';
        mkdir($privateDirectory, 0777, true);
        copy($this->imageUpload('secret.png')->temporaryPath, $privateDirectory . '/secret.png');

        $this->assertSame(404, $this->get('/media/profile-photos/secret.png')->status());
    }
}
