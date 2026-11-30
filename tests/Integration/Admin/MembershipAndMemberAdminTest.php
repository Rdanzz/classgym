<?php

declare(strict_types=1);

namespace Tests\Integration\Admin;

use App\Enums\MembershipStatus;
use App\Services\Membership\MembershipService;
use DateTimeImmutable;
use DateTimeZone;

final class MembershipAndMemberAdminTest extends AdminTestCase
{
    private int $memberId;

    private int $yogaId;

    private int $pilatesId;

    private int $yogaMembershipId;

    private int $pilatesMembershipId;

    protected function frozenAt(): ?string
    {
        return '2026-12-07 10:00:00';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->memberId = $this->createMember('member@example.test', ['name' => 'Ayu Lestari']);
        $this->yogaId = $this->factory->category(['name' => 'Yoga']);
        $this->pilatesId = $this->factory->category(['name' => 'Pilates']);
        $this->yogaMembershipId = $this->membershipWithPeriods($this->yogaId, [['2026-11-21', '2026-12-20'], ['2026-12-21', '2027-01-20']]);
        $this->pilatesMembershipId = $this->membershipWithPeriods($this->pilatesId, [['2026-12-01', '2026-12-31']]);
    }

    public function testStatusIsDerivedFromPeriodsAndSuspension(): void
    {
        $service = $this->container->make(MembershipService::class);

        $this->assertSame(MembershipStatus::Active, MembershipService::statusOf($service->find($this->yogaMembershipId)));

        $this->clock->setTo(new DateTimeImmutable('2027-01-20 23:00:00', new DateTimeZone('Asia/Jakarta')));
        $this->assertSame(MembershipStatus::Active, MembershipService::statusOf($service->find($this->yogaMembershipId)));

        $this->clock->setTo(new DateTimeImmutable('2027-01-21 00:00:00', new DateTimeZone('Asia/Jakarta')));
        $this->assertSame(MembershipStatus::Expired, MembershipService::statusOf($service->find($this->yogaMembershipId)));

        $this->db->table('memberships')->where('id', '=', $this->yogaMembershipId)->update(['suspended_at' => '2027-01-01 10:00:00']);
        $this->assertSame(MembershipStatus::Suspended, MembershipService::statusOf($service->find($this->yogaMembershipId)));
    }

    public function testMembershipListFiltersByStatus(): void
    {
        $expiredMember = $this->createMember('expired@example.test', ['name' => 'Expired Member']);
        $this->membershipWithPeriods($this->yogaId, [['2026-10-01', '2026-10-31']], $expiredMember);

        $active = $this->get('/admin/memberships?status=active')->content();
        $expired = $this->get('/admin/memberships?status=expired')->content();

        $this->assertStringContainsString('Ayu Lestari', $active);
        $this->assertStringNotContainsString('Expired Member', $active);
        $this->assertStringContainsString('Expired Member', $expired);
        $this->assertStringNotContainsString('Ayu Lestari', $expired);
        $this->assertSame(200, $this->get('/admin/memberships/' . $this->yogaMembershipId)->status());
    }

    public function testSuspendCancelsOnlyUpcomingRegistrationsInThatCategory(): void
    {
        $futureYoga = $this->registration($this->yogaId, $this->yogaMembershipId, '2026-12-09 07:00:00');
        $pastYoga = $this->registration($this->yogaId, $this->yogaMembershipId, '2026-12-07 07:00:00');
        $futurePilates = $this->registration($this->pilatesId, $this->pilatesMembershipId, '2026-12-09 09:00:00');

        $this->postWithToken('/admin/memberships/' . $this->yogaMembershipId . '/suspend', ['reason' => 'Pelanggaran tata tertib gym.']);

        $membership = $this->db->table('memberships')->where('id', '=', $this->yogaMembershipId)->first();
        $this->assertSame('2026-12-07 10:00:00', $membership['suspended_at']);
        $this->assertSame($this->adminId, (int) $membership['suspended_by']);
        $this->assertSame('cancelled_by_gym', $this->registrationStatus($futureYoga['registration']));
        $this->assertSame(0, $this->sessionCount($futureYoga['session']));
        $this->assertSame('registered', $this->registrationStatus($pastYoga['registration']));
        $this->assertSame('registered', $this->registrationStatus($futurePilates['registration']));
        $this->assertSame(1, $this->sessionCount($futurePilates['session']));
        $this->assertSame(1, $this->db->table('notifications')->where('type', '=', 'membership_suspended')->count());
        $this->assertSame(2, (int) $this->db->table('membership_periods')->where('membership_id', '=', $this->yogaMembershipId)->count());

        $this->postWithToken('/admin/memberships/' . $this->yogaMembershipId . '/reactivate', ['reason' => 'Masalah sudah diselesaikan.']);

        $this->assertNull($this->db->table('memberships')->where('id', '=', $this->yogaMembershipId)->value('suspended_at'));
        $this->assertSame(1, $this->db->table('notifications')->where('type', '=', 'membership_reactivated')->count());
        $this->assertSame(1, $this->db->table('activity_logs')->where('action', '=', 'membership.reactivated')->count());
    }

    public function testSuspendAndReactivateRequireReason(): void
    {
        $this->postWithToken('/admin/memberships/' . $this->yogaMembershipId . '/suspend', ['reason' => 'pendek']);

        $this->assertNull($this->db->table('memberships')->where('id', '=', $this->yogaMembershipId)->value('suspended_at'));

        $this->postWithToken('/admin/memberships/' . $this->yogaMembershipId . '/reactivate', ['reason' => 'Tidak sedang ditangguhkan.']);
        $this->assertSame(0, $this->db->table('activity_logs')->where('action', '=', 'membership.reactivated')->count());
    }

    public function testDeactivatingMemberCancelsRegistrationsAndEndsSessions(): void
    {
        $yoga = $this->registration($this->yogaId, $this->yogaMembershipId, '2026-12-09 07:00:00');
        $pilates = $this->registration($this->pilatesId, $this->pilatesMembershipId, '2026-12-10 07:00:00');
        $authVersion = (int) $this->db->table('users')->where('id', '=', $this->memberId)->value('auth_version');

        $this->postWithToken('/admin/members/' . $this->memberId . '/deactivate', ['reason' => 'Permintaan member melalui resepsionis.']);

        $user = $this->db->table('users')->where('id', '=', $this->memberId)->first();
        $this->assertSame(0, (int) $user['is_active']);
        $this->assertSame($authVersion + 1, (int) $user['auth_version']);
        $this->assertSame('cancelled_by_gym', $this->registrationStatus($yoga['registration']));
        $this->assertSame('cancelled_by_gym', $this->registrationStatus($pilates['registration']));
        $this->assertSame(1, $this->db->table('memberships')->where('id', '=', $this->yogaMembershipId)->count());

        $this->postWithToken('/logout');
        $this->login('member@example.test');
        $this->assertSame(302, $this->get('/member/dashboard')->status());
        $this->assertNull($this->session()->get('auth'));

        $this->login('admin@example.test');
        $this->postWithToken('/admin/members/' . $this->memberId . '/activate');
        $this->assertSame(1, (int) $this->db->table('users')->where('id', '=', $this->memberId)->value('is_active'));
    }

    public function testViewingHealthNotesIsLogged(): void
    {
        $this->db->table('member_profiles')->where('user_id', '=', $this->memberId)->update(['health_notes' => 'Cedera lutut kanan.']);

        $content = $this->get('/admin/members/' . $this->memberId)->content();

        $this->assertStringContainsString('Cedera lutut kanan.', $content);
        $log = $this->db->table('activity_logs')->where('action', '=', 'member.health_notes_viewed')->first();
        $this->assertNotNull($log);
        $this->assertSame($this->adminId, (int) $log['actor_id']);
        $this->assertSame($this->memberId, (int) $log['subject_id']);
    }

    public function testAdminCanChangeMemberGender(): void
    {
        $this->postWithToken('/admin/members/' . $this->memberId . '/gender', ['gender' => 'male']);
        $this->assertSame('male', $this->db->table('member_profiles')->where('user_id', '=', $this->memberId)->value('gender'));
        $this->assertSame(1, $this->db->table('activity_logs')->where('action', '=', 'member.gender_changed')->count());

        $this->postWithToken('/admin/members/' . $this->memberId . '/gender', ['gender' => 'other']);
        $this->assertSame('male', $this->db->table('member_profiles')->where('user_id', '=', $this->memberId)->value('gender'));
    }

    public function testMemberPagesListAndHideAdmins(): void
    {
        $list = $this->get('/admin/members?q=Ayu')->content();

        $this->assertStringContainsString('Ayu Lestari', $list);
        $this->assertSame(404, $this->get('/admin/members/' . $this->adminId)->status());
        $this->assertSame(404, $this->get('/admin/members/' . $this->memberId . '/photo')->status());
    }

    public function testMemberSeesMembershipStatusAndPeriods(): void
    {
        $this->postWithToken('/logout');
        $this->login('member@example.test');

        $content = $this->get('/member/memberships')->content();

        $this->assertStringContainsString(e(MembershipStatus::Active->label()), $content);
        $this->assertStringContainsString(e(format_date('2027-01-20')), $content);
        $this->assertStringContainsString(e(__('memberships.card.periods')), $content);
    }

    private function membershipWithPeriods(int $categoryId, array $ranges, ?int $userId = null): int
    {
        $userId ??= $this->memberId;
        $membershipId = $this->db->table('memberships')->insert([
            'user_id' => $userId,
            'category_id' => $categoryId,
            'starts_on' => $ranges[0][0],
            'ends_on' => $ranges[array_key_last($ranges)][1],
        ]);
        $paymentId = $this->factory->payment($userId, $categoryId, ['status' => 'approved', 'membership_id' => $membershipId, 'duration_months' => count($ranges) === 2 ? 3 : 1]);

        foreach ($ranges as $index => [$startsOn, $endsOn]) {
            $this->db->table('membership_periods')->insert(['membership_id' => $membershipId, 'payment_id' => $paymentId, 'period_number' => $index + 1, 'starts_on' => $startsOn, 'ends_on' => $endsOn, 'amount' => 300000]);
        }

        return $membershipId;
    }

    private function registration(int $categoryId, int $membershipId, string $startsAt): array
    {
        $classId = $this->factory->gymClass($categoryId);
        $sessionId = $this->factory->session([
            'class_id' => $classId,
            'session_date' => substr($startsAt, 0, 10),
            'starts_at' => $startsAt,
            'ends_at' => date('Y-m-d H:i:s', strtotime($startsAt) + 3600),
            'registered_count' => 1,
        ]);
        $registrationId = $this->db->table('class_registrations')->insert([
            'session_id' => $sessionId,
            'user_id' => $this->memberId,
            'membership_id' => $membershipId,
            'registered_at' => '2026-12-05 10:00:00',
        ]);

        return ['session' => $sessionId, 'registration' => $registrationId];
    }

    private function registrationStatus(int $id): string
    {
        return (string) $this->db->table('class_registrations')->where('id', '=', $id)->value('status');
    }

    private function sessionCount(int $id): int
    {
        return (int) $this->db->table('class_sessions')->where('id', '=', $id)->value('registered_count');
    }
}
