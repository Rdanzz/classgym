<?php

declare(strict_types=1);

namespace Tests\Integration\System;

use App\Core\Http\TerminationQueue;
use App\Core\Support\Config;
use App\Core\Support\FrozenClock;
use App\Services\Membership\MembershipReminderService;
use App\Services\Notification\MailMessage;
use App\Services\Notification\MailTransport;
use App\Services\System\MaintenanceRunner;
use App\Services\System\MaintenanceState;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Tests\Integration\Auth\AuthTestCase;

final class MaintenanceTest extends AuthTestCase
{
    private FrozenClock $clock;

    private string $directory;

    private int $memberId;

    private int $categoryId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hihu-maintenance-' . bin2hex(random_bytes(4));
        mkdir($this->directory . '/logs', 0777, true);
        $this->container->instance(MaintenanceState::class, new MaintenanceState($this->directory . '/framework', $this->directory . '/logs'));
        $this->clock = $this->freezeTime('2026-12-07 08:00:00');
        $this->db->execute("INSERT INTO gym_settings (setting_key, setting_value) VALUES ('system.sessions_generated_at', '2026-12-07 07:59:00') ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $this->memberId = $this->createMember('member@example.test', ['name' => 'Ayu Lestari']);
        $this->categoryId = $this->factory->category(['name' => 'Yoga']);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->directory);

        parent::tearDown();
    }

    public function testSevenDayAndOneDayRemindersAreSentExactlyOnce(): void
    {
        $weekAway = $this->membership($this->memberId, $this->categoryId, '2026-12-14');
        $other = $this->createMember('other@example.test');
        $tomorrow = $this->membership($other, $this->factory->category(), '2026-12-08');
        $farAway = $this->membership($this->createMember('far@example.test'), $this->factory->category(), '2026-12-20');

        $this->assertSame(['h7' => 1, 'h1' => 1], $this->reminders()->sendDue());
        $this->assertSame(['h7' => 0, 'h1' => 0], $this->reminders()->sendDue());

        $this->assertSame('2026-12-14', $this->db->table('memberships')->where('id', '=', $weekAway)->value('reminder_h7_sent_for'));
        $this->assertSame('2026-12-08', $this->db->table('memberships')->where('id', '=', $tomorrow)->value('reminder_h1_sent_for'));
        $this->assertNull($this->db->table('memberships')->where('id', '=', $farAway)->value('reminder_h7_sent_for'));
        $this->assertSame(1, $this->db->table('notifications')->where('user_id', '=', $this->memberId)->where('type', '=', 'membership_reminder_h7')->count());
        $this->assertCount(1, $this->mailer()->sentTo('member@example.test'));
        $this->assertCount(1, $this->mailer()->sentTo('other@example.test'));
    }

    public function testSuspendedMembershipsAndInactiveMembersAreSkipped(): void
    {
        $suspended = $this->membership($this->memberId, $this->categoryId, '2026-12-14');
        $this->db->table('memberships')->where('id', '=', $suspended)->update(['suspended_at' => '2026-12-01 10:00:00']);
        $inactive = $this->createMember('inactive@example.test', ['is_active' => 0]);
        $this->membership($inactive, $this->categoryId, '2026-12-14');

        $this->assertSame(['h7' => 0, 'h1' => 0], $this->reminders()->sendDue());
    }

    public function testApprovedRenewalPreventsReminderAndNewEndDateGetsItsOwn(): void
    {
        $membershipId = $this->membership($this->memberId, $this->categoryId, '2026-12-14');
        $this->db->table('memberships')->where('id', '=', $membershipId)->update(['ends_on' => '2027-01-13']);

        $this->assertSame(['h7' => 0, 'h1' => 0], $this->reminders()->sendDue());

        $this->clock->setTo(new DateTimeImmutable('2027-01-06 08:00:00', new DateTimeZone('Asia/Jakarta')));
        $this->assertSame(['h7' => 1, 'h1' => 0], $this->reminders()->sendDue());

        $this->clock->setTo(new DateTimeImmutable('2027-01-12 08:00:00', new DateTimeZone('Asia/Jakarta')));
        $this->assertSame(['h7' => 0, 'h1' => 1], $this->reminders()->sendDue());
        $this->assertSame(2, $this->db->table('notifications')->where('user_id', '=', $this->memberId)->count());
    }

    public function testRunnerRunsAtMostOncePerDay(): void
    {
        $runner = $this->container->make(MaintenanceRunner::class);

        $this->assertTrue($runner->isDue());
        $this->assertIsArray($runner->runIfDue());
        $this->assertFalse($runner->isDue());
        $this->assertNull($runner->runIfDue());

        $this->clock->setTo(new DateTimeImmutable('2026-12-08 00:05:00', new DateTimeZone('Asia/Jakarta')));
        $this->assertTrue($runner->isDue());
        $this->assertIsArray($runner->runIfDue());
    }

    public function testRunnerSkipsWhileAnotherProcessHoldsTheLock(): void
    {
        $otherProcess = new MaintenanceState($this->directory . '/framework', $this->directory . '/logs');
        $this->assertTrue($otherProcess->acquireLock());

        $runner = $this->container->make(MaintenanceRunner::class);
        $this->assertNull($runner->runIfDue());
        $this->assertTrue($runner->isDue());

        $otherProcess->releaseLock();
        $this->assertIsArray($runner->runIfDue());
    }

    public function testCleanupRemovesExpiredData(): void
    {
        $this->db->table('login_attempts')->insert(['email' => 'old@example.test', 'ip_address' => '10.0.0.1', 'attempted_at' => '2026-08-01 10:00:00']);
        $this->db->table('login_attempts')->insert(['email' => 'new@example.test', 'ip_address' => '10.0.0.1', 'attempted_at' => '2026-12-01 10:00:00']);
        $this->db->table('password_reset_tokens')->insert(['user_id' => $this->memberId, 'token_hash' => str_repeat('a', 64), 'requested_ip' => '10.0.0.1', 'expires_at' => '2026-12-07 07:00:00']);
        $this->db->table('password_reset_tokens')->insert(['user_id' => $this->memberId, 'token_hash' => str_repeat('b', 64), 'requested_ip' => '10.0.0.1', 'expires_at' => '2026-12-07 09:00:00']);
        $this->db->table('rate_limits')->insert(['limiter_key' => str_repeat('c', 64), 'hits' => 3, 'window_started_at' => '2026-12-01 10:00:00', 'updated_at' => '2026-12-01 10:00:00']);
        $oldLog = $this->directory . '/logs/app-2026-10-01.log';
        $newLog = $this->directory . '/logs/app-2026-12-06.log';
        file_put_contents($oldLog, 'old');
        file_put_contents($newLog, 'new');
        touch($oldLog, time() - 40 * 86400);

        $results = $this->container->make(MaintenanceRunner::class)->runAll();

        $this->assertSame(1, $results['cleanup']['login_attempts']);
        $this->assertSame(1, $results['cleanup']['password_reset_tokens']);
        $this->assertSame(1, $results['cleanup']['rate_limits']);
        $this->assertSame(1, $results['cleanup']['log_files']);
        $this->assertFileDoesNotExist($oldLog);
        $this->assertFileExists($newLog);
        $this->assertSame(1, $this->db->table('login_attempts')->count());
    }

    public function testPiggybackDefersMaintenanceUntilAfterResponse(): void
    {
        $this->container->make(Config::class)->set('maintenance.piggyback', true);
        $queue = $this->container->make(TerminationQueue::class);

        $this->assertSame(200, $this->get('/')->status());
        $this->assertFalse($queue->isEmpty());
        $this->assertTrue($this->container->make(MaintenanceRunner::class)->isDue());

        $queue->run();

        $this->assertFalse($this->container->make(MaintenanceRunner::class)->isDue());
        $this->get('/');
        $this->assertTrue($queue->isEmpty());
    }

    public function testPiggybackDisabledQueuesNothing(): void
    {
        $this->container->make(Config::class)->set('maintenance.piggyback', false);

        $this->get('/');

        $this->assertTrue($this->container->make(TerminationQueue::class)->isEmpty());
    }

    public function testEmailFailureDoesNotAbortBusinessProcess(): void
    {
        $this->container->instance(MailTransport::class, new class () implements MailTransport {
            public function send(MailMessage $message, string $html, string $text): void
            {
                throw new RuntimeException('SMTP unavailable');
            }
        });
        $this->membership($this->memberId, $this->categoryId, '2026-12-14');

        $this->assertSame(['h7' => 1, 'h1' => 0], $this->reminders()->sendDue());
        $this->assertSame(1, $this->db->table('notifications')->where('type', '=', 'membership_reminder_h7')->count());
        $this->assertSame('2026-12-14', $this->db->table('memberships')->where('user_id', '=', $this->memberId)->value('reminder_h7_sent_for'));
    }

    private function reminders(): MembershipReminderService
    {
        return $this->container->make(MembershipReminderService::class);
    }

    private function membership(int $userId, int $categoryId, string $endsOn): int
    {
        $membershipId = $this->db->table('memberships')->insert(['user_id' => $userId, 'category_id' => $categoryId, 'starts_on' => '2026-11-15', 'ends_on' => $endsOn]);
        $paymentId = $this->factory->payment($userId, $categoryId, ['status' => 'approved', 'membership_id' => $membershipId]);
        $this->db->table('membership_periods')->insert(['membership_id' => $membershipId, 'payment_id' => $paymentId, 'period_number' => 1, 'starts_on' => '2026-11-15', 'ends_on' => $endsOn, 'amount' => 300000]);

        return $membershipId;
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
