<?php

declare(strict_types=1);

namespace Tests\Integration\Public;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Integration\Auth\AuthTestCase;

final class PublicSiteTest extends AuthTestCase
{
    private int $categoryId;

    private int $classId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeTime('2026-12-07 06:00:00');
        $this->setSetting('system.sessions_generated_at', '2026-12-07 05:59:00');
        $this->categoryId = $this->factory->category(['name' => 'Yoga', 'slug' => 'yoga-test']);
        $this->classId = $this->factory->gymClass($this->categoryId, [
            'name' => 'Sunrise Yoga',
            'slug' => 'sunrise-yoga',
            'summary' => 'Yoga pagi yang menyegarkan.',
            'is_women_only' => 1,
            'is_featured' => 1,
        ]);
    }

    public static function publicPageProvider(): array
    {
        return [['/'], ['/about'], ['/classes'], ['/classes/sunrise-yoga'], ['/schedule'], ['/instructors'], ['/pricing'], ['/contact']];
    }

    #[DataProvider('publicPageProvider')]
    public function testPublicPagesRenderForGuests(string $path): void
    {
        $this->assertSame(200, $this->get($path)->status());
    }

    public function testClassDetailShowsWomenOnlyLabelAndJoinButton(): void
    {
        $content = $this->get('/classes/sunrise-yoga')->content();

        $this->assertStringContainsString('Sunrise Yoga', $content);
        $this->assertStringContainsString(e(__('ui.class.women_only')), $content);
        $this->assertStringContainsString('/classes/sunrise-yoga/join', $content);
    }

    public function testInactiveClassesAndCategoriesAreHidden(): void
    {
        $hiddenClass = $this->factory->gymClass($this->categoryId, ['name' => 'Hidden Flow', 'slug' => 'hidden-flow', 'is_active' => 0]);
        $inactiveCategory = $this->factory->category(['name' => 'Closed Category', 'is_active' => 0]);
        $this->factory->gymClass($inactiveCategory, ['name' => 'Orphan Class', 'slug' => 'orphan-class']);

        $catalog = $this->get('/classes')->content();

        $this->assertStringContainsString('Sunrise Yoga', $catalog);
        $this->assertStringNotContainsString('Hidden Flow', $catalog);
        $this->assertStringNotContainsString('Orphan Class', $catalog);
        $this->assertStringNotContainsString('Closed Category', $catalog);
        $this->assertSame(404, $this->get('/classes/hidden-flow')->status());
        $this->assertSame(404, $this->get('/classes/orphan-class')->status());
        $this->assertGreaterThan(0, $hiddenClass);
    }

    public function testCatalogFiltersByCategory(): void
    {
        $other = $this->factory->category(['name' => 'Boxing', 'slug' => 'boxing']);
        $this->factory->gymClass($other, ['name' => 'Boxing Basics', 'slug' => 'boxing-basics']);

        $content = $this->get('/classes?category=boxing')->content();

        $this->assertStringContainsString('Boxing Basics', $content);
        $this->assertStringNotContainsString('Sunrise Yoga', $content);
    }

    public function testPopularClassesAreHiddenUntilFourClassesHaveRegistrations(): void
    {
        $this->seedRegistrations([3, 2, 1]);
        $this->assertStringNotContainsString(e(__('public.home.popular_title')), $this->get('/')->content());

        $this->seedRegistrations([1]);
        $content = $this->get('/')->content();

        $this->assertStringContainsString(e(__('public.home.popular_title')), $content);
        $popularSection = substr($content, (int) strpos($content, e(__('public.home.popular_title'))));
        $this->assertLessThan(strpos($popularSection, 'Popular 2'), strpos($popularSection, 'Popular 1'));
    }

    public function testScheduleShowsOnlyUpcomingSessionsWithinSevenDays(): void
    {
        $this->insertSession('2026-12-07 05:00:00', '2026-12-07 06:00:00');
        $this->insertSession('2026-12-08 07:00:00', '2026-12-08 08:00:00');
        $this->insertSession('2026-12-09 07:00:00', '2026-12-09 08:00:00', 'cancelled');
        $this->insertSession('2026-12-20 07:00:00', '2026-12-20 08:00:00');

        $content = $this->get('/schedule')->content();

        $this->assertStringContainsString(e(format_date('2026-12-08')), $content);
        $this->assertStringNotContainsString(e(format_date('2026-12-07')), $content);
        $this->assertStringNotContainsString(e(format_date('2026-12-09')), $content);
        $this->assertStringNotContainsString(e(format_date('2026-12-20')), $content);
    }

    public function testPricingShowsOnlyActivePlans(): void
    {
        $this->factory->plan($this->categoryId, 1, 350000);
        $inactivePlan = $this->factory->plan($this->categoryId, 3, 990000);
        $this->db->table('membership_plans')->where('id', '=', $inactivePlan)->update(['is_active' => 0]);

        $content = $this->get('/pricing')->content();

        $this->assertStringContainsString(e(format_rupiah(350000)), $content);
        $this->assertStringNotContainsString(e(format_rupiah(990000)), $content);
        $this->assertStringContainsString('id="yoga-test"', $content);
    }

    public function testContactPageShowsSettingsAndOnlyEmbedsGoogleMaps(): void
    {
        $this->setSetting('contact.whatsapp', '+6281234567890');
        $this->setSetting('contact.maps_embed_url', 'https://www.google.com/maps/embed?pb=xyz');

        $content = $this->get('/contact')->content();

        $this->assertStringContainsString('https://wa.me/6281234567890', $content);
        $this->assertStringContainsString('<iframe src="https://www.google.com/maps/embed?pb=xyz"', $content);

        $this->setSetting('contact.maps_embed_url', 'https://evil.example/embed');

        $this->assertStringNotContainsString('<iframe', $this->get('/contact')->content());
    }

    public function testFeaturedTestimonialsShowFirstNameOnly(): void
    {
        $memberId = $this->createMember('ayu@example.test', ['name' => 'Ayu Lestari Wulandari']);
        $this->db->table('testimonials')->insert(['user_id' => $memberId, 'rating' => 5, 'content' => 'Kelasnya seru dan instrukturnya ramah sekali.', 'status' => 'approved', 'is_featured' => 1]);

        $content = $this->get('/')->content();

        $this->assertStringContainsString('Kelasnya seru dan instrukturnya ramah sekali.', $content);
        $this->assertStringNotContainsString('Lestari', $content);
    }

    public function testGuestJoinRedirectsToLoginAndReturnsAfterLogin(): void
    {
        $this->createMember('member@example.test');
        $this->db->table('member_profiles')->where('user_id', '=', (int) $this->db->table('users')->where('email', '=', 'member@example.test')->value('id'))->update([
            'birth_date' => '1995-01-01',
            'address' => 'Jl. Contoh No. 1, Jakarta',
            'emergency_contact_name' => 'Ibu Member',
            'emergency_contact_phone' => '+6281200000009',
            'profile_completed_at' => '2026-12-01 10:00:00',
        ]);

        $this->assertRedirectsTo('/login', $this->get('/classes/sunrise-yoga/join'));
        $this->assertRedirectsTo('/classes/sunrise-yoga/join', $this->login('member@example.test'));
        $this->assertRedirectsTo('/member/memberships?category=yoga-test#yoga-test', $this->get('/classes/sunrise-yoga/join'));
    }

    public function testJoinWithActiveMembershipGoesToCategorySchedule(): void
    {
        $memberId = $this->createMember('member@example.test');
        $this->db->table('member_profiles')->where('user_id', '=', $memberId)->update(['profile_completed_at' => '2026-12-01 10:00:00']);
        $membershipId = $this->factory->membership($memberId, $this->categoryId);
        $paymentId = $this->factory->payment($memberId, $this->categoryId, ['status' => 'approved']);
        $this->db->table('membership_periods')->insert(['membership_id' => $membershipId, 'payment_id' => $paymentId, 'period_number' => 1, 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-31', 'amount' => 300000]);

        $this->login('member@example.test');

        $this->assertRedirectsTo('/member/schedule?class=sunrise-yoga', $this->get('/classes/sunrise-yoga/join'));
    }

    public function testJoinRequiresCompleteProfile(): void
    {
        $this->createMember('member@example.test');
        $this->login('member@example.test');

        $this->assertRedirectsTo('/member/profile/complete', $this->get('/classes/sunrise-yoga/join'));
    }

    public function testAdminDoesNotSeeJoinButtonAndCannotJoin(): void
    {
        $this->createAdmin();
        $this->login('admin@example.test');

        $this->assertStringNotContainsString('/classes/sunrise-yoga/join', $this->get('/classes/sunrise-yoga')->content());
        $this->assertSame(403, $this->get('/classes/sunrise-yoga/join')->status());
    }

    private function seedRegistrations(array $counts): void
    {
        static $sequence = 0;

        foreach ($counts as $count) {
            $sequence++;
            $classId = $this->factory->gymClass($this->categoryId, ['name' => 'Popular ' . $sequence, 'slug' => 'popular-' . $sequence]);
            $sessionId = $this->insertSession('2026-12-08 07:00:00', '2026-12-08 08:00:00', 'scheduled', $classId);

            for ($index = 0; $index < $count; $index++) {
                $memberId = $this->createMember('popular' . $sequence . '-' . $index . '@example.test');
                $membershipId = $this->factory->membership($memberId, $this->categoryId);
                $this->db->table('class_registrations')->insert(['session_id' => $sessionId, 'user_id' => $memberId, 'membership_id' => $membershipId, 'registered_at' => '2026-12-05 10:00:00']);
            }
        }
    }

    private function insertSession(string $startsAt, string $endsAt, string $status = 'scheduled', ?int $classId = null): int
    {
        $classId ??= $this->classId;
        $scheduleId = $this->factory->schedule($classId, ['day_of_week' => (int) date('N', strtotime($startsAt))]);
        $schedule = $this->db->table('class_schedules')->where('id', '=', $scheduleId)->first();

        return $this->db->table('class_sessions')->insert([
            'schedule_id' => $scheduleId,
            'class_id' => $classId,
            'branch_id' => (int) $schedule['branch_id'],
            'instructor_id' => (int) $schedule['instructor_id'],
            'session_date' => substr($startsAt, 0, 10),
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'capacity' => 10,
            'status' => $status,
        ]);
    }

    private function setSetting(string $key, string $value): void
    {
        $this->db->execute(
            'INSERT INTO gym_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
            [$key, $value],
        );
    }
}
