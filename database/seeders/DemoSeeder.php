<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Core\Application;
use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Enums\PaymentProofStatus;
use App\Enums\PaymentStatus;
use App\Enums\TestimonialStatus;
use App\Enums\UserRole;
use App\Services\Classes\ClassSessionGenerator;
use App\Services\Membership\MembershipPeriodCalculator;
use DateTimeImmutable;
use RuntimeException;

final class DemoSeeder extends BaseSeeder
{
    public const DEMO_PASSWORD = 'DemoMember2026!';

    private const EMAIL_DOMAIN = '@demo.hihugym.test';

    private const INVOICE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const MEMBERS = [
        'ayu' => ['Ayu Lestari', 'female', '+6281200000001', true, true],
        'rizky' => ['Rizky Hidayat', 'male', '+6281200000002', true, true],
        'melati' => ['Melati Sari', 'female', '+6281200000003', true, true],
        'dewi' => ['Dewi Anggraini', 'female', '+6281200000004', true, true],
        'bima' => ['Bima Saputra', 'male', '+6281200000005', true, true],
        'nanda' => ['Nanda Putri', 'female', '+6281200000006', false, false],
    ];

    private int $adminId = 0;

    public function __construct(
        Connection $db,
        private readonly Clock $clock,
        private readonly Application $app,
        private readonly MembershipPeriodCalculator $periodCalculator,
        private readonly ClassSessionGenerator $sessionGenerator,
    ) {
        parent::__construct($db);
    }

    public function run(): void
    {
        if ($this->db->table('users')->where('email', '=', 'ayu' . self::EMAIL_DOMAIN)->exists()) {
            return;
        }

        $this->adminId = (int) $this->db->table('users')->where('role', '=', UserRole::Admin->value)->orderBy('id')->value('id');

        if ($this->adminId === 0) {
            throw new RuntimeException('Run the base seeders before seeding demo data.');
        }

        $this->db->transaction(function (): void {
            $members = [];

            foreach (self::MEMBERS as $key => [$name, $gender, $phone, $verified, $profileComplete]) {
                $members[$key] = $this->createMember($key, $name, $gender, $phone, $verified, $profileComplete);
            }

            $today = $this->clock->today();

            $this->approvedPayment($members['ayu'], 'yoga', 3, $today->modify('-20 days'));
            $this->approvedPayment($members['rizky'], 'gym-workout', 1, $today->modify('-5 days'));
            $this->approvedPayment($members['bima'], 'strength-training', 1, $today->modify('-45 days'));
            $this->pendingPayment($members['rizky'], 'hiit', 1);
            $this->rejectedPayment($members['melati'], 'pilates', 1);
            $this->awaitingUploadPayment($members['dewi'], 'zumba', 3);

            $this->testimonial($members['ayu'], 5, 'Kelas yoga pagi di Hihu jadi rutinitas favorit saya. Instrukturnya sabar dan jadwalnya mudah diatur.', TestimonialStatus::Approved, true);
            $this->testimonial($members['rizky'], 5, 'Area gym bersih dan alatnya lengkap. Perpanjang membership juga cepat lewat dashboard.', TestimonialStatus::Approved, true);
            $this->testimonial($members['bima'], 4, 'Program strength-nya terarah dan coach selalu memperhatikan teknik.', TestimonialStatus::Pending, false);

            $this->classHistory([$members['ayu'], $members['rizky'], $members['bima']]);
        });

        $this->sessionGenerator->generate();
        $this->upcomingRegistration($this->memberId('ayu'));
    }

    private function classHistory(array $userIds): void
    {
        $today = $this->clock->today();
        $sequence = 0;

        foreach ($userIds as $userId) {
            foreach ($this->membershipsWithPeriods($userId) as $membership) {
                $schedules = $this->db->select(
                    'SELECT `sc`.* FROM `class_schedules` `sc` INNER JOIN `gym_classes` `g` ON `g`.`id` = `sc`.`class_id` '
                    . 'WHERE `g`.`category_id` = ? AND `sc`.`is_active` = 1 ORDER BY `sc`.`id`',
                    [$membership['category_id']],
                );

                for ($offset = 14; $offset >= 1; $offset--) {
                    $date = $today->modify('-' . $offset . ' days');
                    $day = $date->format('Y-m-d');

                    if (!$this->coveredByPeriod($membership['periods'], $day)) {
                        continue;
                    }

                    foreach ($schedules as $schedule) {
                        if ((int) $schedule['day_of_week'] !== (int) $date->format('N')) {
                            continue;
                        }

                        $sequence++;
                        $sessionId = $this->pastSession($schedule, $day);
                        $cancelled = $sequence % 4 === 0;

                        $this->db->table('class_registrations')->insert([
                            'session_id' => $sessionId,
                            'user_id' => $userId,
                            'membership_id' => $membership['id'],
                            'status' => $cancelled ? 'cancelled_by_member' : 'registered',
                            'registered_at' => $date->modify('-2 days')->format('Y-m-d') . ' 19:00:00',
                            'cancelled_at' => $cancelled ? $date->modify('-1 day')->format('Y-m-d') . ' 08:00:00' : null,
                        ]);

                        if (!$cancelled) {
                            $this->db->execute('UPDATE `class_sessions` SET `registered_count` = `registered_count` + 1 WHERE `id` = ?', [$sessionId]);
                        }
                    }
                }
            }
        }
    }

    private function pastSession(array $schedule, string $day): int
    {
        $this->db->execute(
            'INSERT IGNORE INTO `class_sessions` (`schedule_id`, `class_id`, `branch_id`, `instructor_id`, `session_date`, `starts_at`, `ends_at`, `capacity`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$schedule['id'], $schedule['class_id'], $schedule['branch_id'], $schedule['instructor_id'], $day, $day . ' ' . $schedule['start_time'], $day . ' ' . $schedule['end_time'], $schedule['capacity']],
        );

        return (int) $this->db->scalar('SELECT `id` FROM `class_sessions` WHERE `schedule_id` = ? AND `session_date` = ?', [$schedule['id'], $day]);
    }

    private function upcomingRegistration(int $userId): void
    {
        $membership = $this->membershipsWithPeriods($userId)[0] ?? null;

        if ($membership === null) {
            return;
        }

        $session = $this->db->selectOne(
            "SELECT `s`.`id` FROM `class_sessions` `s` INNER JOIN `gym_classes` `g` ON `g`.`id` = `s`.`class_id` "
            . "WHERE `g`.`category_id` = ? AND `s`.`status` = 'scheduled' AND `s`.`starts_at` > ? ORDER BY `s`.`starts_at` LIMIT 1",
            [$membership['category_id'], $this->clock->now()->modify('+1 day')->format('Y-m-d H:i:s')],
        );

        if ($session === null || !$this->coveredByPeriod($membership['periods'], (string) $this->db->scalar('SELECT `session_date` FROM `class_sessions` WHERE `id` = ?', [$session['id']]))) {
            return;
        }

        $this->db->transaction(function () use ($session, $userId, $membership): void {
            $this->db->table('class_registrations')->insert([
                'session_id' => (int) $session['id'],
                'user_id' => $userId,
                'membership_id' => $membership['id'],
                'registered_at' => $this->clock->now()->format('Y-m-d H:i:s'),
            ]);
            $this->db->execute('UPDATE `class_sessions` SET `registered_count` = `registered_count` + 1 WHERE `id` = ?', [(int) $session['id']]);
        });
    }

    private function membershipsWithPeriods(int $userId): array
    {
        $memberships = [];

        foreach ($this->db->select('SELECT `id`, `category_id` FROM `memberships` WHERE `user_id` = ? ORDER BY `id`', [$userId]) as $row) {
            $memberships[] = [
                'id' => (int) $row['id'],
                'category_id' => (int) $row['category_id'],
                'periods' => $this->db->select('SELECT `starts_on`, `ends_on` FROM `membership_periods` WHERE `membership_id` = ?', [(int) $row['id']]),
            ];
        }

        return $memberships;
    }

    private function coveredByPeriod(array $periods, string $date): bool
    {
        foreach ($periods as $period) {
            if ($period['starts_on'] <= $date && $period['ends_on'] >= $date) {
                return true;
            }
        }

        return false;
    }

    private function memberId(string $key): int
    {
        return (int) $this->db->table('users')->where('email', '=', $key . self::EMAIL_DOMAIN)->value('id');
    }

    private function createMember(string $key, string $name, string $gender, string $phone, bool $verified, bool $profileComplete): int
    {
        $now = $this->clock->now();

        $userId = $this->db->table('users')->insert([
            'role' => UserRole::Member->value,
            'name' => $name,
            'email' => $key . self::EMAIL_DOMAIN,
            'password_hash' => password_hash(self::DEMO_PASSWORD, PASSWORD_DEFAULT),
            'email_verified_at' => $verified ? $now : null,
        ]);

        $this->db->table('member_profiles')->insert([
            'user_id' => $userId,
            'phone' => $phone,
            'gender' => $gender,
            'birth_date' => $profileComplete ? '1996-04-12' : null,
            'address' => $profileComplete ? 'Jl. Contoh Demo No. ' . strlen($key) . ', Jakarta' : null,
            'emergency_contact_name' => $profileComplete ? 'Kontak Darurat ' . $name : null,
            'emergency_contact_phone' => $profileComplete ? '+6281299999999' : null,
            'profile_completed_at' => $profileComplete ? $now : null,
        ]);

        return $userId;
    }

    private function approvedPayment(int $userId, string $categorySlug, int $months, DateTimeImmutable $approvedOn): void
    {
        $plan = $this->plan($categorySlug, $months);
        $approvedAt = $approvedOn->setTime(10, 15);
        $paymentId = $this->insertPayment($userId, $plan, PaymentStatus::Approved, $approvedAt->modify('-1 day'), [
            'upload_count' => 1,
            'approved_at' => $approvedAt,
            'approved_by' => $this->adminId,
        ]);

        $this->insertProof($paymentId, 1, $plan, PaymentProofStatus::Approved, $approvedAt->modify('-20 hours'), $approvedAt);

        $periods = $this->periodCalculator->periods($approvedOn, $months, (int) $plan['price']);
        $membershipId = $this->db->table('memberships')->insert([
            'user_id' => $userId,
            'category_id' => (int) $plan['category_id'],
            'starts_on' => $periods[0]['starts_on'],
            'ends_on' => $periods[array_key_last($periods)]['ends_on'],
        ]);

        $this->db->table('payments')->where('id', '=', $paymentId)->update(['membership_id' => $membershipId]);

        foreach ($periods as $period) {
            $this->db->table('membership_periods')->insert(array_merge($period, [
                'membership_id' => $membershipId,
                'payment_id' => $paymentId,
            ]));
        }
    }

    private function pendingPayment(int $userId, string $categorySlug, int $months): void
    {
        $plan = $this->plan($categorySlug, $months);
        $createdAt = $this->clock->now()->modify('-3 hours');
        $paymentId = $this->insertPayment($userId, $plan, PaymentStatus::Pending, $createdAt, ['upload_count' => 1]);

        $this->insertProof($paymentId, 1, $plan, PaymentProofStatus::Pending, $createdAt->modify('+40 minutes'));
    }

    private function rejectedPayment(int $userId, string $categorySlug, int $months): void
    {
        $plan = $this->plan($categorySlug, $months);
        $createdAt = $this->clock->now()->modify('-6 hours');
        $reviewedAt = $createdAt->modify('+2 hours');
        $paymentId = $this->insertPayment($userId, $plan, PaymentStatus::Rejected, $createdAt, [
            'upload_count' => 1,
            'upload_deadline_at' => $reviewedAt->modify('+24 hours'),
        ]);

        $this->insertProof($paymentId, 1, $plan, PaymentProofStatus::Rejected, $createdAt->modify('+30 minutes'), $reviewedAt, 'Bukti transfer buram, nominal tidak terbaca.');
    }

    private function awaitingUploadPayment(int $userId, string $categorySlug, int $months): void
    {
        $plan = $this->plan($categorySlug, $months);
        $createdAt = $this->clock->now()->modify('-1 hour');

        $this->insertPayment($userId, $plan, PaymentStatus::AwaitingUpload, $createdAt, [
            'upload_deadline_at' => $createdAt->modify('+24 hours'),
        ]);
    }

    private function insertPayment(int $userId, array $plan, PaymentStatus $status, DateTimeImmutable $createdAt, array $extra = []): int
    {
        $bank = $this->db->table('bank_accounts')->orderBy('sort_order')->first()
            ?? throw new RuntimeException('Bank accounts must be seeded first.');

        return $this->db->table('payments')->insert(array_merge([
            'invoice_number' => $this->invoiceNumber($createdAt),
            'user_id' => $userId,
            'plan_id' => (int) $plan['id'],
            'category_id' => (int) $plan['category_id'],
            'bank_account_id' => (int) $bank['id'],
            'bank_name' => $bank['bank_name'],
            'bank_account_number' => $bank['account_number'],
            'bank_account_holder' => $bank['account_holder'],
            'duration_months' => (int) $plan['duration_months'],
            'amount' => (int) $plan['price'],
            'status' => $status->value,
            'created_at' => $createdAt,
        ], $extra));
    }

    private function insertProof(
        int $paymentId,
        int $attempt,
        array $plan,
        PaymentProofStatus $status,
        DateTimeImmutable $uploadedAt,
        ?DateTimeImmutable $reviewedAt = null,
        ?string $rejectionReason = null,
    ): void {
        $relativePath = 'payment-proofs/demo/proof-' . $paymentId . '-' . $attempt . '.png';

        $this->db->table('payment_proofs')->insert([
            'payment_id' => $paymentId,
            'attempt_number' => $attempt,
            'file_path' => $relativePath,
            'file_mime' => 'image/png',
            'file_size' => $this->writePlaceholderImage($relativePath),
            'sender_name' => 'Pengirim Demo',
            'sender_bank' => 'BCA',
            'transfer_date' => $uploadedAt->format('Y-m-d'),
            'transfer_amount' => (int) $plan['price'],
            'status' => $status->value,
            'reviewed_by' => $reviewedAt !== null ? $this->adminId : null,
            'reviewed_at' => $reviewedAt,
            'rejection_reason' => $rejectionReason,
            'created_at' => $uploadedAt,
        ]);
    }

    private function testimonial(int $userId, int $rating, string $content, TestimonialStatus $status, bool $featured): void
    {
        $this->db->table('testimonials')->insert([
            'user_id' => $userId,
            'rating' => $rating,
            'content' => $content,
            'status' => $status->value,
            'is_featured' => $featured ? 1 : 0,
            'reviewed_by' => $status === TestimonialStatus::Pending ? null : $this->adminId,
            'reviewed_at' => $status === TestimonialStatus::Pending ? null : $this->clock->now(),
        ]);
    }

    private function plan(string $categorySlug, int $months): array
    {
        return $this->db->table('membership_plans')
            ->where('category_id', '=', $this->idOf('class_categories', 'slug', $categorySlug))
            ->where('duration_months', '=', $months)
            ->first()
            ?? throw new RuntimeException("Membership plan {$categorySlug} {$months} month(s) was not seeded.");
    }

    private function invoiceNumber(DateTimeImmutable $createdAt): string
    {
        $suffix = '';

        for ($index = 0; $index < 6; $index++) {
            $suffix .= self::INVOICE_ALPHABET[random_int(0, strlen(self::INVOICE_ALPHABET) - 1)];
        }

        return 'HG-' . $createdAt->format('Ym') . '-' . $suffix;
    }

    private function writePlaceholderImage(string $relativePath): int
    {
        $absolutePath = $this->app->basePath('storage/uploads/private/' . $relativePath);
        $directory = dirname($absolutePath);

        if (!is_dir($directory)) {
            mkdir($directory, 0770, true);
        }

        $image = imagecreatetruecolor(480, 320);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 245, 245, 244));
        imagefilledrectangle($image, 0, 0, 479, 56, (int) imagecolorallocate($image, 217, 52, 58));
        imagefilledrectangle($image, 32, 96, 448, 120, (int) imagecolorallocate($image, 214, 211, 209));
        imagefilledrectangle($image, 32, 144, 320, 168, (int) imagecolorallocate($image, 214, 211, 209));
        imagefilledrectangle($image, 32, 224, 240, 264, (int) imagecolorallocate($image, 87, 83, 78));
        imagepng($image, $absolutePath);
        imagedestroy($image);

        return (int) filesize($absolutePath);
    }
}
