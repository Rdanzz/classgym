<?php

declare(strict_types=1);

namespace Tests\Integration\Member;

use App\Core\Http\Response;
use PDOException;
use Tests\Integration\Auth\AuthTestCase;

final class ClassRegistrationTest extends AuthTestCase
{
    private int $memberId;

    private int $yogaId;

    private int $yogaClassId;

    private int $membershipId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeTime('2026-12-07 08:00:00');
        $this->db->execute("INSERT INTO gym_settings (setting_key, setting_value) VALUES ('system.sessions_generated_at', '2026-12-07 07:59:00') ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $this->memberId = $this->createMember('member@example.test', ['name' => 'Ayu Lestari']);
        $this->yogaId = $this->factory->category(['name' => 'Yoga', 'slug' => 'yoga-reg']);
        $this->yogaClassId = $this->factory->gymClass($this->yogaId, ['name' => 'Morning Flow', 'slug' => 'morning-flow']);
        $this->membershipId = $this->membershipFor($this->memberId, $this->yogaId, [['2026-12-01', '2026-12-31']]);
    }

    public function testMemberRegistersForSessionAndSlotIsTaken(): void
    {
        $sessionId = $this->classSession('2026-12-09 10:00:00');
        $this->login('member@example.test');

        $this->assertRedirectsTo('/member/classes', $this->register($sessionId));

        $registration = $this->db->table('class_registrations')->where('session_id', '=', $sessionId)->first();
        $this->assertSame('registered', $registration['status']);
        $this->assertSame($this->memberId, (int) $registration['user_id']);
        $this->assertSame($this->membershipId, (int) $registration['membership_id']);
        $this->assertSame(1, $this->registeredCount($sessionId));
        $this->assertStringContainsString('Morning Flow', $this->get('/member/classes')->content());
    }

    public function testRegistrationRequiresMembershipInSameCategory(): void
    {
        $pilatesId = $this->factory->category(['name' => 'Pilates']);
        $pilatesSession = $this->classSession('2026-12-09 10:00:00', $this->factory->gymClass($pilatesId));
        $this->login('member@example.test');

        $this->assertRejected($this->register($pilatesSession), 'no_membership');
    }

    public function testSuspendedMembershipCannotRegister(): void
    {
        $this->db->table('memberships')->where('id', '=', $this->membershipId)->update(['suspended_at' => '2026-12-06 10:00:00']);
        $sessionId = $this->classSession('2026-12-09 10:00:00');
        $this->login('member@example.test');

        $this->assertRejected($this->register($sessionId), 'suspended');
    }

    public function testSessionOutsidePeriodIsRejectedUntilRenewalIsApproved(): void
    {
        $this->db->table('membership_periods')->where('membership_id', '=', $this->membershipId)->update(['ends_on' => '2026-12-09']);
        $sessionId = $this->classSession('2026-12-10 10:00:00');
        $this->login('member@example.test');

        $this->assertRejected($this->register($sessionId), 'outside_period');

        $renewal = $this->factory->payment($this->memberId, $this->yogaId, ['status' => 'approved', 'membership_id' => $this->membershipId]);
        $this->db->table('membership_periods')->insert(['membership_id' => $this->membershipId, 'payment_id' => $renewal, 'period_number' => 1, 'starts_on' => '2026-12-10', 'ends_on' => '2027-01-09', 'amount' => 300000]);

        $this->register($sessionId);
        $this->assertSame(1, $this->registeredCount($sessionId));
    }

    public function testWomenOnlyClassRejectsMaleMember(): void
    {
        $this->db->table('member_profiles')->where('user_id', '=', $this->memberId)->update(['gender' => 'male']);
        $womenOnly = $this->classSession('2026-12-09 10:00:00', $this->factory->gymClass($this->yogaId, ['is_women_only' => 1]));
        $this->login('member@example.test');

        $this->assertRejected($this->register($womenOnly), 'women_only');
    }

    public function testRegistrationWindowIsSevenDaysToOneHourBeforeStart(): void
    {
        $tooFar = $this->classSession('2026-12-15 07:00:00');
        $tooLate = $this->classSession('2026-12-07 08:30:00');
        $lastMoment = $this->classSession('2026-12-07 09:00:00');
        $this->login('member@example.test');

        $this->assertRejected($this->register($tooFar), 'not_open');
        $this->assertRejected($this->register($tooLate), 'closed');
        $this->register($lastMoment);
        $this->assertSame(1, $this->registeredCount($lastMoment));
    }

    public function testDuplicateRegistrationIsRejectedAndReRegisterAfterCancelWorks(): void
    {
        $sessionId = $this->classSession('2026-12-10 10:00:00');
        $this->login('member@example.test');

        $this->register($sessionId);
        $this->assertRejected($this->register($sessionId), 'already_registered', 1);

        $registrationId = (int) $this->db->table('class_registrations')->where('session_id', '=', $sessionId)->value('id');
        $this->postWithToken('/member/registrations/' . $registrationId . '/cancel');
        $this->register($sessionId);

        $this->assertSame(2, $this->db->table('class_registrations')->where('session_id', '=', $sessionId)->count());
        $this->assertSame(1, $this->registeredCount($sessionId));
    }

    public function testDatabaseRejectsDuplicateActiveRegistration(): void
    {
        $sessionId = $this->classSession('2026-12-10 10:00:00');
        $row = ['session_id' => $sessionId, 'user_id' => $this->memberId, 'membership_id' => $this->membershipId];
        $this->db->table('class_registrations')->insert($row);

        $this->expectException(PDOException::class);
        $this->db->table('class_registrations')->insert($row);
    }

    public function testOverlappingSessionsAreRejectedEvenAcrossCategories(): void
    {
        $pilatesId = $this->factory->category(['name' => 'Pilates']);
        $this->membershipFor($this->memberId, $pilatesId, [['2026-12-01', '2026-12-31']]);
        $first = $this->classSession('2026-12-09 10:00:00');
        $overlap = $this->classSession('2026-12-09 10:30:00', $this->factory->gymClass($pilatesId));
        $adjacent = $this->classSession('2026-12-09 11:00:00', $this->factory->gymClass($pilatesId));
        $this->login('member@example.test');

        $this->register($first);
        $this->assertRejected($this->register($overlap), 'conflict', 1);
        $this->register($adjacent);
        $this->assertSame(1, $this->registeredCount($adjacent));
    }

    public function testFullSessionIsRejected(): void
    {
        $sessionId = $this->classSession('2026-12-09 10:00:00', null, 1);
        $other = $this->createMember('other@example.test');
        $this->membershipFor($other, $this->yogaId, [['2026-12-01', '2026-12-31']]);
        $this->login('other@example.test');
        $this->register($sessionId);
        $this->postWithToken('/logout');

        $this->login('member@example.test');
        $this->assertRejected($this->register($sessionId), 'full');
    }

    public function testCancelledSessionCannotBeBooked(): void
    {
        $sessionId = $this->classSession('2026-12-09 10:00:00');
        $this->db->table('class_sessions')->where('id', '=', $sessionId)->update(['status' => 'cancelled']);
        $this->login('member@example.test');

        $this->assertRejected($this->register($sessionId), 'session_cancelled');
    }

    public function testCancelMoreThanTwelveHoursAheadReturnsSlot(): void
    {
        $sessionId = $this->classSession('2026-12-07 20:00:00');
        $soon = $this->classSession('2026-12-07 19:30:00', $this->factory->gymClass($this->yogaId));
        $this->login('member@example.test');
        $this->register($sessionId);
        $this->db->table('class_registrations')->insert(['session_id' => $soon, 'user_id' => $this->memberId, 'membership_id' => $this->membershipId]);
        $this->db->table('class_sessions')->where('id', '=', $soon)->update(['registered_count' => 1]);

        $registrationId = (int) $this->db->table('class_registrations')->where('session_id', '=', $sessionId)->value('id');
        $soonRegistration = (int) $this->db->table('class_registrations')->where('session_id', '=', $soon)->value('id');

        $this->postWithToken('/member/registrations/' . $registrationId . '/cancel');
        $this->assertSame('cancelled_by_member', $this->db->table('class_registrations')->where('id', '=', $registrationId)->value('status'));
        $this->assertSame(0, $this->registeredCount($sessionId));

        $this->postWithToken('/member/registrations/' . $soonRegistration . '/cancel');
        $this->assertSame('registered', $this->db->table('class_registrations')->where('id', '=', $soonRegistration)->value('status'));
        $this->assertSame(1, $this->registeredCount($soon));
        $this->assertSame(__('registrations.cancel_closed', ['hours' => 12]), $this->flashed('error'));
    }

    public function testMemberCannotCancelAnotherMembersRegistration(): void
    {
        $other = $this->createMember('other@example.test');
        $otherMembership = $this->membershipFor($other, $this->yogaId, [['2026-12-01', '2026-12-31']]);
        $sessionId = $this->classSession('2026-12-10 10:00:00');
        $registrationId = $this->db->table('class_registrations')->insert(['session_id' => $sessionId, 'user_id' => $other, 'membership_id' => $otherMembership]);
        $this->login('member@example.test');

        $this->assertSame(404, $this->postWithToken('/member/registrations/' . $registrationId . '/cancel')->status());
        $this->assertSame('registered', $this->db->table('class_registrations')->where('id', '=', $registrationId)->value('status'));
    }

    public function testUnverifiedMemberIsRedirectedBeforeRegistering(): void
    {
        $this->db->table('users')->where('id', '=', $this->memberId)->update(['email_verified_at' => null]);
        $sessionId = $this->classSession('2026-12-09 10:00:00');
        $this->login('member@example.test');

        $this->assertSame(302, $this->register($sessionId)->status());
        $this->assertSame(0, $this->db->table('class_registrations')->count());
    }

    public function testScheduleShowsRegisterButtonsAndReasons(): void
    {
        $open = $this->classSession('2026-12-09 10:00:00');
        $this->classSession('2026-12-09 12:00:00', $this->factory->gymClass($this->yogaId, ['name' => 'Packed Class']), 1, 1);
        $this->login('member@example.test');

        $content = $this->get('/member/schedule')->content();

        $this->assertStringContainsString('/member/sessions/' . $open . '/register', $content);
        $this->assertStringContainsString(e(__('registrations.reasons.full')), $content);
        $this->assertStringContainsString('Packed Class', $content);

        $filtered = $this->get('/member/schedule?class=morning-flow')->content();
        $this->assertStringNotContainsString('Packed Class', $filtered);
    }

    public function testScheduleWithoutMembershipShowsChoosePlan(): void
    {
        $this->createMember('new@example.test');
        $this->login('new@example.test');

        $content = $this->get('/member/schedule')->content();

        $this->assertStringContainsString(e(__('registrations.schedule.no_membership_title')), $content);
    }

    public function testMyClassesShowsUpcomingAndHistory(): void
    {
        $past = $this->classSession('2026-12-05 07:00:00');
        $this->db->table('class_registrations')->insert(['session_id' => $past, 'user_id' => $this->memberId, 'membership_id' => $this->membershipId, 'registered_at' => '2026-12-04 07:00:00']);
        $future = $this->classSession('2026-12-09 10:00:00', $this->factory->gymClass($this->yogaId, ['name' => 'Evening Stretch']));
        $this->login('member@example.test');
        $this->register($future);

        $content = $this->get('/member/classes')->content();

        $this->assertStringContainsString('Evening Stretch', $content);
        $this->assertStringContainsString(e(__('enums.registration_status.completed')), $content);
        $this->assertStringContainsString(e(__('registrations.my_classes.cancel')), $content);
    }

    public function testAdminSeesRegistrationsWithFilters(): void
    {
        $sessionId = $this->classSession('2026-12-09 10:00:00');
        $this->db->table('class_registrations')->insert(['session_id' => $sessionId, 'user_id' => $this->memberId, 'membership_id' => $this->membershipId]);
        $this->createAdmin();
        $this->login('admin@example.test');

        $this->assertStringContainsString('Ayu Lestari', $this->get('/admin/registrations?status=registered')->content());
        $this->assertStringNotContainsString('Ayu Lestari', $this->get('/admin/registrations?status=completed')->content());
        $this->assertStringContainsString('Ayu Lestari', $this->get('/admin/registrations?date=2026-12-09&q=Ayu')->content());
    }

    private function register(int $sessionId): Response
    {
        return $this->postWithToken('/member/sessions/' . $sessionId . '/register');
    }

    private function assertRejected(Response $response, string $reason, int $expectedRows = 0): void
    {
        $this->assertSame(302, $response->status());
        $this->assertSame(__('registrations.reasons.' . $reason), $this->flashed('error'));
        $this->assertSame($expectedRows, $this->db->table('class_registrations')->where('user_id', '=', $this->memberId)->where('status', '=', 'registered')->count());
    }

    private function classSession(string $startsAt, ?int $classId = null, int $capacity = 10, int $registered = 0): int
    {
        return $this->factory->session([
            'class_id' => $classId ?? $this->yogaClassId,
            'session_date' => substr($startsAt, 0, 10),
            'starts_at' => $startsAt,
            'ends_at' => date('Y-m-d H:i:s', strtotime($startsAt) + 3600),
            'capacity' => $capacity,
            'registered_count' => $registered,
        ]);
    }

    private function membershipFor(int $userId, int $categoryId, array $ranges): int
    {
        $membershipId = $this->db->table('memberships')->insert(['user_id' => $userId, 'category_id' => $categoryId, 'starts_on' => $ranges[0][0], 'ends_on' => $ranges[array_key_last($ranges)][1]]);
        $paymentId = $this->factory->payment($userId, $categoryId, ['status' => 'approved', 'membership_id' => $membershipId]);

        foreach ($ranges as $index => [$startsOn, $endsOn]) {
            $this->db->table('membership_periods')->insert(['membership_id' => $membershipId, 'payment_id' => $paymentId, 'period_number' => $index + 1, 'starts_on' => $startsOn, 'ends_on' => $endsOn, 'amount' => 300000]);
        }

        return $membershipId;
    }

    private function registeredCount(int $sessionId): int
    {
        return (int) $this->db->table('class_sessions')->where('id', '=', $sessionId)->value('registered_count');
    }

    private function flashed(string $key): mixed
    {
        $session = $this->session();
        $session->start();

        return $session->getFlash($key);
    }
}
