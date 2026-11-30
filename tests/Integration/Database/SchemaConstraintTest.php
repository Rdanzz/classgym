<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use PDOException;
use Tests\Support\DatabaseTestCase;
use Tests\Support\Factory;

final class SchemaConstraintTest extends DatabaseTestCase
{
    private Factory $factory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->factory = new Factory($this->db);
    }

    public function testEmailIsUniqueRegardlessOfCase(): void
    {
        $this->factory->user(['email' => 'rina@example.test']);

        $this->expectException(PDOException::class);

        $this->factory->user(['email' => 'RINA@Example.TEST']);
    }

    public function testOnlyOneRunningPaymentPerUserAndCategory(): void
    {
        $userId = $this->factory->user();
        $categoryId = $this->factory->category();
        $this->factory->payment($userId, $categoryId, ['status' => 'pending']);

        $this->expectException(PDOException::class);

        $this->factory->payment($userId, $categoryId, ['status' => 'awaiting_upload']);
    }

    public function testFinishedPaymentsDoNotBlockNewRunningPayment(): void
    {
        $userId = $this->factory->user();
        $categoryId = $this->factory->category();
        $first = $this->factory->payment($userId, $categoryId, ['status' => 'rejected']);

        $this->db->table('payments')->where('id', '=', $first)->update(['status' => 'expired']);
        $this->factory->payment($userId, $categoryId, ['status' => 'approved']);
        $this->factory->payment($userId, $categoryId, ['status' => 'awaiting_upload']);

        $this->assertSame(3, $this->db->table('payments')->where('user_id', '=', $userId)->count());
    }

    public function testRunningPaymentsInDifferentCategoriesAreAllowed(): void
    {
        $userId = $this->factory->user();
        $this->factory->payment($userId, $this->factory->category(), ['status' => 'pending']);
        $this->factory->payment($userId, $this->factory->category(), ['status' => 'pending']);

        $this->assertSame(2, $this->db->table('payments')->where('user_id', '=', $userId)->count());
    }

    public function testUploadCountCannotExceedThree(): void
    {
        $this->expectException(PDOException::class);

        $this->factory->payment($this->factory->user(), $this->factory->category(), ['upload_count' => 4]);
    }

    public function testProofAttemptNumberIsUniqueAndLimited(): void
    {
        $paymentId = $this->factory->payment($this->factory->user(), $this->factory->category());
        $proof = [
            'payment_id' => $paymentId,
            'attempt_number' => 1,
            'file_path' => 'payment-proofs/a.png',
            'file_mime' => 'image/png',
            'file_size' => 100,
            'sender_name' => 'Sender',
            'sender_bank' => 'BCA',
            'transfer_date' => '2026-11-28',
            'transfer_amount' => 300000,
        ];
        $this->db->table('payment_proofs')->insert($proof);

        $this->assertConstraintViolation(fn () => $this->db->table('payment_proofs')->insert($proof));
        $this->assertConstraintViolation(fn () => $this->db->table('payment_proofs')->insert(array_merge($proof, ['attempt_number' => 4])));
    }

    public function testActiveRegistrationIsUniqueButCanBeRepeatedAfterCancellation(): void
    {
        $userId = $this->factory->user();
        $sessionId = $this->factory->session();
        $membershipId = $this->factory->membership($userId, $this->factory->category());
        $registration = ['session_id' => $sessionId, 'user_id' => $userId, 'membership_id' => $membershipId];

        $firstId = $this->db->table('class_registrations')->insert($registration);
        $this->assertConstraintViolation(fn () => $this->db->table('class_registrations')->insert($registration));

        $this->db->table('class_registrations')->where('id', '=', $firstId)->update(['status' => 'cancelled_by_member']);
        $this->db->table('class_registrations')->insert($registration);

        $this->assertSame(2, $this->db->table('class_registrations')->where('session_id', '=', $sessionId)->count());
    }

    public function testRegisteredCountCannotExceedCapacity(): void
    {
        $sessionId = $this->factory->session(['capacity' => 2, 'registered_count' => 2]);

        $this->expectException(PDOException::class);

        $this->db->table('class_sessions')->where('id', '=', $sessionId)->update(['registered_count' => 3]);
    }

    public function testCapacityCannotDropBelowRegisteredCount(): void
    {
        $sessionId = $this->factory->session(['capacity' => 5, 'registered_count' => 4]);

        $this->expectException(PDOException::class);

        $this->db->table('class_sessions')->where('id', '=', $sessionId)->update(['capacity' => 3]);
    }

    public function testSessionsAreNotDuplicatedPerScheduleAndDate(): void
    {
        $sessionId = $this->factory->session();
        $session = $this->db->table('class_sessions')->where('id', '=', $sessionId)->first();
        unset($session['id'], $session['created_at'], $session['updated_at']);

        $this->expectException(PDOException::class);

        $this->db->table('class_sessions')->insert($session);
    }

    public function testScheduleEndMustBeAfterStart(): void
    {
        $classId = $this->factory->gymClass($this->factory->category());

        $this->expectException(PDOException::class);

        $this->factory->schedule($classId, ['start_time' => '09:00:00', 'end_time' => '08:00:00']);
    }

    public function testPlanDurationIsRestrictedAndUniquePerCategory(): void
    {
        $categoryId = $this->factory->category();
        $this->factory->plan($categoryId, 3);

        $this->assertConstraintViolation(fn () => $this->factory->plan($categoryId, 2));
        $this->assertConstraintViolation(fn () => $this->factory->plan($categoryId, 3));
    }

    public function testMembershipPeriodStartIsUniquePerMembership(): void
    {
        $userId = $this->factory->user();
        $categoryId = $this->factory->category();
        $membershipId = $this->factory->membership($userId, $categoryId);
        $paymentId = $this->factory->payment($userId, $categoryId, ['status' => 'approved']);
        $period = ['membership_id' => $membershipId, 'payment_id' => $paymentId, 'period_number' => 1, 'starts_on' => '2026-11-01', 'ends_on' => '2026-11-30', 'amount' => 300000];

        $this->db->table('membership_periods')->insert($period);

        $this->assertConstraintViolation(fn () => $this->db->table('membership_periods')->insert(array_merge($period, ['period_number' => 2])));
    }

    public function testOnlyOneMembershipPerUserAndCategory(): void
    {
        $userId = $this->factory->user();
        $categoryId = $this->factory->category();
        $this->factory->membership($userId, $categoryId);

        $this->expectException(PDOException::class);

        $this->factory->membership($userId, $categoryId);
    }

    public function testOnlyApprovedTestimonialsCanBeFeatured(): void
    {
        $this->expectException(PDOException::class);

        $this->db->table('testimonials')->insert([
            'user_id' => $this->factory->user(),
            'rating' => 5,
            'content' => 'Tempat latihan yang sangat nyaman.',
            'status' => 'pending',
            'is_featured' => 1,
        ]);
    }

    public function testReferencedCategoryCannotBeDeleted(): void
    {
        $categoryId = $this->factory->category();
        $this->factory->gymClass($categoryId);

        $this->expectException(PDOException::class);

        $this->db->table('class_categories')->where('id', '=', $categoryId)->delete();
    }

    public function testDeletingUserCascadesToProfileAndNotifications(): void
    {
        $userId = $this->factory->user();
        $this->db->table('member_profiles')->insert(['user_id' => $userId, 'phone' => '+6281200000000', 'gender' => 'female']);
        $this->db->table('notifications')->insert(['user_id' => $userId, 'type' => 'test', 'title' => 'T', 'body' => 'B']);

        $this->db->table('users')->where('id', '=', $userId)->delete();

        $this->assertFalse($this->db->table('member_profiles')->where('user_id', '=', $userId)->exists());
        $this->assertFalse($this->db->table('notifications')->where('user_id', '=', $userId)->exists());
    }

    private function assertConstraintViolation(callable $operation): void
    {
        try {
            $operation();
        } catch (PDOException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('Expected the database to reject the operation.');
    }
}
