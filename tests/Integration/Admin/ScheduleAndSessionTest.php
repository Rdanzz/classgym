<?php

declare(strict_types=1);

namespace Tests\Integration\Admin;

use App\Console\Commands\SessionsGenerateCommand;
use App\Console\Input;
use App\Console\Output;
use App\Services\Classes\ClassSessionGenerator;
use App\Services\Classes\ScheduleService;

final class ScheduleAndSessionTest extends AdminTestCase
{
    private int $classId;

    private int $instructorId;

    protected function frozenAt(): ?string
    {
        return '2026-12-07 06:00:00';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->db->table('branches')->insert(['name' => 'Pusat', 'slug' => 'pusat-' . bin2hex(random_bytes(3)), 'address' => 'Alamat cabang pusat']);
        $this->classId = $this->factory->gymClass($this->factory->category(), ['name' => 'Hatha Yoga']);
        $this->instructorId = $this->factory->instructor();
    }

    public function testCreatingScheduleGeneratesSessionsForTheNextSevenDays(): void
    {
        $this->createSchedule(['day_of_week' => '1', 'start_time' => '07:00', 'end_time' => '08:00']);

        $sessions = $this->sessionsOf($this->classId);

        $this->assertSame(['2026-12-07 07:00:00', '2026-12-14 07:00:00'], array_column($sessions, 'starts_at'));
        $this->assertSame('2026-12-07 08:00:00', $sessions[0]['ends_at']);
        $this->assertSame(15, (int) $sessions[0]['capacity']);
        $this->assertSame($this->instructorId, (int) $sessions[0]['instructor_id']);
    }

    public function testGeneratorIsIdempotent(): void
    {
        $this->createSchedule(['day_of_week' => '3']);
        $generator = $this->container->make(ClassSessionGenerator::class);

        $this->assertSame(0, $generator->generate());
        $this->assertCount(1, $this->sessionsOf($this->classId));
    }

    public function testEffectiveDateRangeIsRespected(): void
    {
        $this->createSchedule(['day_of_week' => '2', 'effective_from' => '2026-12-09', 'effective_until' => '2026-12-31']);
        $this->assertSame([], $this->sessionsOf($this->classId));

        $this->createSchedule(['day_of_week' => '4', 'effective_from' => '2026-12-01', 'effective_until' => '2026-12-09']);
        $this->assertSame([], $this->sessionsOf($this->classId));

        $this->createSchedule(['day_of_week' => '5', 'effective_from' => '2026-12-01', 'effective_until' => '2026-12-11']);
        $this->assertSame(['2026-12-11'], array_column($this->sessionsOf($this->classId), 'session_date'));
    }

    public function testEndTimeMustBeAfterStartTime(): void
    {
        $this->createSchedule(['start_time' => '09:00', 'end_time' => '08:30']);

        $this->assertArrayHasKey('end_time', $this->flashErrors());
        $this->assertSame(0, $this->db->table('class_schedules')->count());
    }

    public function testPatternChangeOnlyAffectsSessionsWithoutRegistrations(): void
    {
        $scheduleId = $this->createSchedule(['day_of_week' => '1', 'start_time' => '07:00', 'end_time' => '08:00']);
        $registeredSessionId = (int) $this->sessionsOf($this->classId)[0]['id'];
        $this->registerMember($registeredSessionId);

        $this->postWithToken('/admin/schedules/' . $scheduleId . '/update', $this->scheduleInput([
            'day_of_week' => '1',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'capacity' => '25',
        ]));

        $sessions = $this->sessionsOf($this->classId);

        $this->assertSame(['2026-12-07 07:00:00', '2026-12-14 09:00:00'], array_column($sessions, 'starts_at'));
        $this->assertSame(15, (int) $sessions[0]['capacity']);
        $this->assertSame(25, (int) $sessions[1]['capacity']);
    }

    public function testDeactivatingScheduleRemovesOnlyUnregisteredFutureSessions(): void
    {
        $scheduleId = $this->createSchedule(['day_of_week' => '1']);
        $first = (int) $this->sessionsOf($this->classId)[0]['id'];
        $this->registerMember($first);

        $this->postWithToken('/admin/schedules/' . $scheduleId . '/toggle');

        $this->assertSame([$first], array_map('intval', array_column($this->sessionsOf($this->classId), 'id')));
    }

    public function testDeactivatingClassStopsGeneratingSessions(): void
    {
        $this->createSchedule(['day_of_week' => '2']);
        $this->assertCount(1, $this->sessionsOf($this->classId));

        $this->postWithToken('/admin/classes/' . $this->classId . '/toggle');

        $this->assertSame([], $this->sessionsOf($this->classId));
    }

    public function testDeletingScheduleRemovesUnregisteredSessions(): void
    {
        $scheduleId = $this->createSchedule(['day_of_week' => '2']);

        $this->postWithToken('/admin/schedules/' . $scheduleId . '/delete');

        $this->assertFalse($this->db->table('class_schedules')->where('id', '=', $scheduleId)->exists());
        $this->assertSame([], $this->sessionsOf($this->classId));
    }

    public function testScheduleWithRegistrationsCannotBeDeleted(): void
    {
        $scheduleId = $this->createSchedule(['day_of_week' => '2']);
        $this->registerMember((int) $this->sessionsOf($this->classId)[0]['id']);

        $this->postWithToken('/admin/schedules/' . $scheduleId . '/delete');

        $this->assertTrue($this->db->table('class_schedules')->where('id', '=', $scheduleId)->exists());
        $this->assertCount(1, $this->sessionsOf($this->classId));
    }

    public function testCapacityCannotDropBelowRegisteredCount(): void
    {
        $this->createSchedule(['day_of_week' => '2']);
        $sessionId = (int) $this->sessionsOf($this->classId)[0]['id'];
        $this->registerMember($sessionId);
        $this->registerMember($sessionId);

        $this->postWithToken('/admin/sessions/' . $sessionId . '/capacity', ['capacity' => '1']);
        $this->assertArrayHasKey('capacity', $this->flashErrors());
        $this->assertSame(15, (int) $this->db->table('class_sessions')->where('id', '=', $sessionId)->value('capacity'));

        $this->postWithToken('/admin/sessions/' . $sessionId . '/capacity', ['capacity' => '2']);
        $this->assertSame(2, (int) $this->db->table('class_sessions')->where('id', '=', $sessionId)->value('capacity'));
    }

    public function testChangingInstructorKeepsRegistrationsAndNotifiesParticipants(): void
    {
        $this->createSchedule(['day_of_week' => '2']);
        $sessionId = (int) $this->sessionsOf($this->classId)[0]['id'];
        $memberId = $this->registerMember($sessionId);
        $substituteId = $this->factory->instructor();

        $this->postWithToken('/admin/sessions/' . $sessionId . '/instructor', ['instructor_id' => (string) $substituteId]);

        $this->assertSame($substituteId, (int) $this->db->table('class_sessions')->where('id', '=', $sessionId)->value('instructor_id'));
        $this->assertSame('registered', $this->db->table('class_registrations')->where('session_id', '=', $sessionId)->value('status'));
        $this->assertSame('instructor_changed', $this->db->table('notifications')->where('user_id', '=', $memberId)->value('type'));
    }

    public function testInactiveInstructorCannotBeAssignedToSession(): void
    {
        $this->createSchedule(['day_of_week' => '2']);
        $sessionId = (int) $this->sessionsOf($this->classId)[0]['id'];
        $inactiveId = $this->factory->instructor();
        $this->db->table('instructors')->where('id', '=', $inactiveId)->update(['is_active' => 0]);

        $this->postWithToken('/admin/sessions/' . $sessionId . '/instructor', ['instructor_id' => (string) $inactiveId]);

        $this->assertArrayHasKey('instructor_id', $this->flashErrors());
        $this->assertSame($this->instructorId, (int) $this->db->table('class_sessions')->where('id', '=', $sessionId)->value('instructor_id'));
    }

    public function testCancellingSessionCancelsRegistrationsAndNotifiesMembers(): void
    {
        $this->createSchedule(['day_of_week' => '2']);
        $sessionId = (int) $this->sessionsOf($this->classId)[0]['id'];
        $memberId = $this->registerMember($sessionId, 'peserta@example.test');

        $this->postWithToken('/admin/sessions/' . $sessionId . '/cancel', ['reason' => 'Instruktur sakit dan tidak ada pengganti.']);

        $session = $this->db->table('class_sessions')->where('id', '=', $sessionId)->first();
        $registration = $this->db->table('class_registrations')->where('session_id', '=', $sessionId)->first();

        $this->assertSame('cancelled', $session['status']);
        $this->assertSame(0, (int) $session['registered_count']);
        $this->assertSame($this->adminId, (int) $session['cancelled_by']);
        $this->assertSame('cancelled_by_gym', $registration['status']);
        $this->assertSame('Instruktur sakit dan tidak ada pengganti.', $registration['cancellation_reason']);
        $this->assertSame('session_cancelled', $this->db->table('notifications')->where('user_id', '=', $memberId)->value('type'));
        $this->assertCount(1, $this->mailer()->sentTo('peserta@example.test'));
        $this->assertTrue($this->db->table('activity_logs')->where('action', '=', 'class_session.cancelled')->exists());
    }

    public function testCancellationRequiresReasonAndCannotRepeat(): void
    {
        $this->createSchedule(['day_of_week' => '2']);
        $sessionId = (int) $this->sessionsOf($this->classId)[0]['id'];

        $this->postWithToken('/admin/sessions/' . $sessionId . '/cancel', ['reason' => 'singkat']);
        $this->assertArrayHasKey('reason', $this->flashErrors());

        $this->postWithToken('/admin/sessions/' . $sessionId . '/cancel', ['reason' => 'Ruangan sedang direnovasi.']);
        $this->get('/admin/sessions/' . $sessionId);
        $this->postWithToken('/admin/sessions/' . $sessionId . '/cancel', ['reason' => 'Ruangan sedang direnovasi lagi.']);

        $this->assertSame(__('sessions.already_cancelled'), $this->flashMessage('error'));
    }

    public function testFinishedSessionIsShownAsCompletedAndLocked(): void
    {
        $this->createSchedule(['day_of_week' => '1', 'start_time' => '07:00', 'end_time' => '08:00']);
        $sessionId = (int) $this->sessionsOf($this->classId)[0]['id'];

        for ($step = 0; $step < 5; $step++) {
            $this->clock->advance('+25 minutes');
            $this->get('/admin/dashboard');
        }

        $page = $this->get('/admin/sessions/' . $sessionId)->content();
        $this->assertStringContainsString(e(__('sessions.states.completed')), $page);

        $this->postWithToken('/admin/sessions/' . $sessionId . '/capacity', ['capacity' => '30']);
        $this->assertSame(15, (int) $this->db->table('class_sessions')->where('id', '=', $sessionId)->value('capacity'));
    }

    public function testSessionPagesRender(): void
    {
        $this->createSchedule(['day_of_week' => '1']);
        $sessionId = (int) $this->sessionsOf($this->classId)[0]['id'];

        $this->assertStringContainsString('Hatha Yoga', $this->get('/admin/sessions?date=2026-12-07')->content());
        $this->assertSame(200, $this->get('/admin/sessions?date=not-a-date')->status());
        $this->assertSame(200, $this->get('/admin/sessions/' . $sessionId)->status());
        $this->assertSame(200, $this->get('/admin/schedules')->status());
        $this->assertSame(404, $this->get('/admin/sessions/999999')->status());
    }

    public function testLazyGenerationRunsAtMostOncePerHour(): void
    {
        $this->container->make(ScheduleService::class);
        $scheduleId = $this->db->table('class_schedules')->insert([
            'class_id' => $this->classId,
            'branch_id' => (int) $this->db->table('branches')->value('id'),
            'instructor_id' => $this->instructorId,
            'day_of_week' => 2,
            'start_time' => '07:00:00',
            'end_time' => '08:00:00',
            'capacity' => 10,
            'effective_from' => '2026-12-01',
        ]);
        $generator = $this->container->make(ClassSessionGenerator::class);

        $generator->ensureFresh();
        $this->assertCount(1, $this->sessionsOf($this->classId));

        $this->db->table('class_sessions')->where('schedule_id', '=', $scheduleId)->delete();
        $this->clock->advance('+30 minutes');
        $generator->ensureFresh();
        $this->assertCount(0, $this->sessionsOf($this->classId));

        $this->clock->advance('+31 minutes');
        $generator->ensureFresh();
        $this->assertCount(1, $this->sessionsOf($this->classId));
    }

    public function testConsoleCommandGeneratesSessions(): void
    {
        $this->db->table('class_schedules')->insert([
            'class_id' => $this->classId,
            'branch_id' => (int) $this->db->table('branches')->value('id'),
            'instructor_id' => $this->instructorId,
            'day_of_week' => 3,
            'start_time' => '18:00:00',
            'end_time' => '19:00:00',
            'capacity' => 10,
            'effective_from' => '2026-12-01',
        ]);

        $this->assertSame(0, $this->container->make(SessionsGenerateCommand::class)->handle(new Input([]), new Output()));
        $this->assertSame(['2026-12-09'], array_column($this->sessionsOf($this->classId), 'session_date'));
    }

    private function scheduleInput(array $overrides = []): array
    {
        return array_merge([
            'class_id' => (string) $this->classId,
            'instructor_id' => (string) $this->instructorId,
            'day_of_week' => '1',
            'start_time' => '07:00',
            'end_time' => '08:00',
            'capacity' => '15',
            'effective_from' => '2026-12-01',
            'is_active' => '1',
        ], $overrides);
    }

    private function createSchedule(array $overrides = []): int
    {
        $this->postWithToken('/admin/schedules', $this->scheduleInput($overrides));

        return (int) $this->db->table('class_schedules')->orderBy('id', 'desc')->value('id');
    }

    private function sessionsOf(int $classId): array
    {
        return $this->db->table('class_sessions')->where('class_id', '=', $classId)->orderBy('starts_at')->get();
    }

    private function registerMember(int $sessionId, ?string $email = null): int
    {
        $memberId = $this->createMember($email ?? 'member' . bin2hex(random_bytes(3)) . '@example.test');
        $categoryId = (int) $this->db->table('gym_classes')->where('id', '=', $this->classId)->value('category_id');
        $membershipId = $this->factory->membership($memberId, $categoryId);

        $this->db->table('class_registrations')->insert(['session_id' => $sessionId, 'user_id' => $memberId, 'membership_id' => $membershipId]);
        $this->db->execute('UPDATE class_sessions SET registered_count = registered_count + 1 WHERE id = ?', [$sessionId]);

        return $memberId;
    }
}
