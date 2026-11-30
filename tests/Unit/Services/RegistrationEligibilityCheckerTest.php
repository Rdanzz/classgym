<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\Classes\RegistrationEligibilityChecker;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RegistrationEligibilityCheckerTest extends TestCase
{
    private RegistrationEligibilityChecker $checker;

    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->checker = new RegistrationEligibilityChecker();
        $this->now = new DateTimeImmutable('2026-12-07 08:00:00', new DateTimeZone('Asia/Jakarta'));
    }

    public function testEligibleSessionHasNoReason(): void
    {
        $this->assertNull($this->reason());
    }

    public static function reasonProvider(): array
    {
        return [
            'inactive account' => ['account_inactive', ['is_active' => 0], [], null, []],
            'unverified email' => ['email_unverified', ['email_verified_at' => null], [], null, []],
            'cancelled session' => ['session_cancelled', [], ['status' => 'cancelled'], null, []],
            'inactive class' => ['class_inactive', [], ['class_is_active' => 0], null, []],
            'closing within an hour' => ['closed', [], ['starts_at' => '2026-12-07 08:59:00', 'ends_at' => '2026-12-07 09:59:00', 'session_date' => '2026-12-07'], null, []],
            'beyond seven days' => ['not_open', [], ['session_date' => '2026-12-15', 'starts_at' => '2026-12-15 07:00:00', 'ends_at' => '2026-12-15 08:00:00'], null, []],
            'no membership' => ['no_membership', [], ['category_id' => 9], null, []],
            'suspended' => ['suspended', [], [], ['suspended' => true], []],
            'outside period' => ['outside_period', [], [], ['periods' => [['starts_on' => '2026-11-01', 'ends_on' => '2026-12-08']]], []],
            'women only' => ['women_only', ['gender' => 'male'], ['is_women_only' => 1], null, []],
            'full' => ['full', [], ['registered_count' => 10], null, []],
            'conflict' => ['conflict', [], [], null, [['id' => 1, 'session_id' => 99, 'starts_at' => '2026-12-09 10:30:00', 'ends_at' => '2026-12-09 11:30:00']]],
            'already registered' => ['already_registered', [], [], null, [['id' => 1, 'session_id' => 5, 'starts_at' => '2026-12-09 10:00:00', 'ends_at' => '2026-12-09 11:00:00']]],
        ];
    }

    #[DataProvider('reasonProvider')]
    public function testReasons(string $expected, array $member, array $session, ?array $access, array $registrations): void
    {
        $this->assertSame($expected, $this->reason($member, $session, $access, $registrations));
    }

    public function testBoundariesAreInclusive(): void
    {
        $this->assertNull($this->reason([], ['starts_at' => '2026-12-07 09:00:00', 'ends_at' => '2026-12-07 10:00:00', 'session_date' => '2026-12-07']));
        $this->assertNull($this->reason([], ['session_date' => '2026-12-14', 'starts_at' => '2026-12-14 07:00:00', 'ends_at' => '2026-12-14 08:00:00']));
        $this->assertNull($this->reason([], [], null, [['id' => 1, 'session_id' => 99, 'starts_at' => '2026-12-09 11:00:00', 'ends_at' => '2026-12-09 12:00:00']]));
    }

    public function testRenewalPeriodCoversLaterDate(): void
    {
        $access = ['periods' => [['starts_on' => '2026-11-10', 'ends_on' => '2026-12-08'], ['starts_on' => '2026-12-09', 'ends_on' => '2027-01-08']]];

        $this->assertNull($this->reason([], [], $access));
    }

    public function testCancellationWindowIsTwelveHours(): void
    {
        $this->assertTrue($this->checker->canCancel('2026-12-07 20:00:00', $this->now));
        $this->assertFalse($this->checker->canCancel('2026-12-07 19:59:00', $this->now));
    }

    private function reason(array $member = [], array $session = [], ?array $access = null, array $registrations = []): ?string
    {
        $member = array_merge(['is_active' => 1, 'email_verified_at' => '2026-11-01 10:00:00', 'gender' => 'female'], $member);
        $session = array_merge([
            'id' => 5,
            'category_id' => 1,
            'status' => 'scheduled',
            'class_is_active' => 1,
            'category_is_active' => 1,
            'session_date' => '2026-12-09',
            'starts_at' => '2026-12-09 10:00:00',
            'ends_at' => '2026-12-09 11:00:00',
            'is_women_only' => 0,
            'capacity' => 10,
            'registered_count' => 3,
        ], $session);
        $access = [1 => array_merge(['id' => 1, 'suspended' => false, 'periods' => [['starts_on' => '2026-12-01', 'ends_on' => '2026-12-31']]], $access ?? [])];

        return $this->checker->reason($member, $session, $access, $registrations, $this->now);
    }
}
