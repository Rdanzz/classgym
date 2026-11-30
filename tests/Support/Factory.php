<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Database\Connection;

final class Factory
{
    private int $sequence = 0;

    public function __construct(private readonly Connection $db)
    {
    }

    public function user(array $overrides = []): int
    {
        $number = ++$this->sequence;

        return $this->db->table('users')->insert(array_merge([
            'role' => 'member',
            'name' => 'Member ' . $number,
            'email' => 'member' . $number . '-' . bin2hex(random_bytes(3)) . '@example.test',
            'password_hash' => password_hash('password-' . $number, PASSWORD_DEFAULT),
        ], $overrides));
    }

    public function category(array $overrides = []): int
    {
        $number = ++$this->sequence;

        return $this->db->table('class_categories')->insert(array_merge([
            'name' => 'Category ' . $number,
            'slug' => 'category-' . $number . '-' . bin2hex(random_bytes(3)),
        ], $overrides));
    }

    public function instructor(): int
    {
        $number = ++$this->sequence;

        return $this->db->table('instructors')->insert([
            'name' => 'Instructor ' . $number,
            'slug' => 'instructor-' . $number . '-' . bin2hex(random_bytes(3)),
            'specialization' => 'General',
        ]);
    }

    public function branch(): int
    {
        $number = ++$this->sequence;

        return $this->db->table('branches')->insert([
            'name' => 'Branch ' . $number,
            'slug' => 'branch-' . $number . '-' . bin2hex(random_bytes(3)),
            'address' => 'Address ' . $number,
        ]);
    }

    public function gymClass(int $categoryId, array $overrides = []): int
    {
        $number = ++$this->sequence;

        return $this->db->table('gym_classes')->insert(array_merge([
            'category_id' => $categoryId,
            'name' => 'Class ' . $number,
            'slug' => 'class-' . $number . '-' . bin2hex(random_bytes(3)),
            'summary' => 'Summary',
            'description' => 'Description',
        ], $overrides));
    }

    public function schedule(int $classId, array $overrides = []): int
    {
        return $this->db->table('class_schedules')->insert(array_merge([
            'class_id' => $classId,
            'branch_id' => $this->branch(),
            'instructor_id' => $this->instructor(),
            'day_of_week' => 1,
            'start_time' => '07:00:00',
            'end_time' => '08:00:00',
            'capacity' => 10,
            'effective_from' => '2026-11-01',
        ], $overrides));
    }

    public function session(array $overrides = []): int
    {
        $categoryId = $this->category();
        $classId = $this->gymClass($categoryId);
        $scheduleId = $this->schedule($classId);
        $schedule = $this->db->table('class_schedules')->where('id', '=', $scheduleId)->first();

        return $this->db->table('class_sessions')->insert(array_merge([
            'schedule_id' => $scheduleId,
            'class_id' => $classId,
            'branch_id' => (int) $schedule['branch_id'],
            'instructor_id' => (int) $schedule['instructor_id'],
            'session_date' => '2026-12-07',
            'starts_at' => '2026-12-07 07:00:00',
            'ends_at' => '2026-12-07 08:00:00',
            'capacity' => 10,
        ], $overrides));
    }

    public function plan(int $categoryId, int $months = 1, int $price = 300000): int
    {
        return $this->db->table('membership_plans')->insert([
            'category_id' => $categoryId,
            'duration_months' => $months,
            'price' => $price,
        ]);
    }

    public function planFor(int $categoryId, int $months = 1): int
    {
        $existing = $this->db->table('membership_plans')
            ->where('category_id', '=', $categoryId)
            ->where('duration_months', '=', $months)
            ->value('id');

        return $existing !== null ? (int) $existing : $this->plan($categoryId, $months);
    }

    public function bankAccount(): int
    {
        $number = ++$this->sequence;

        return $this->db->table('bank_accounts')->insert([
            'bank_name' => 'Bank ' . $number,
            'account_number' => str_pad((string) $number, 10, '0', STR_PAD_LEFT),
            'account_holder' => 'Holder',
        ]);
    }

    public function payment(int $userId, int $categoryId, array $overrides = []): int
    {
        $number = ++$this->sequence;

        return $this->db->table('payments')->insert(array_merge([
            'invoice_number' => 'HG-202611-T' . str_pad((string) $number, 5, '0', STR_PAD_LEFT),
            'user_id' => $userId,
            'plan_id' => $this->planFor($categoryId),
            'category_id' => $categoryId,
            'bank_account_id' => $this->bankAccount(),
            'bank_name' => 'Bank',
            'bank_account_number' => '0000000001',
            'bank_account_holder' => 'Holder',
            'duration_months' => 1,
            'amount' => 300000,
            'status' => 'awaiting_upload',
        ], $overrides));
    }

    public function membership(int $userId, int $categoryId): int
    {
        return $this->db->table('memberships')->insert([
            'user_id' => $userId,
            'category_id' => $categoryId,
            'starts_on' => '2026-11-01',
            'ends_on' => '2026-11-30',
        ]);
    }
}
