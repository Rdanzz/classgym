<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Core\Support\Config;
use Database\Seeders\AdminSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use RuntimeException;
use Tests\Support\DatabaseTestCase;

final class SeederTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $config = $this->container->make(Config::class);
        $config->set('seeding.admin.email', 'admin@hihugym.test');
        $config->set('seeding.admin.password', 'a-very-strong-password');
    }

    public function testBaseSeedCreatesReferenceData(): void
    {
        $this->container->make(DatabaseSeeder::class)->run();

        $this->assertSame(1, $this->db->table('users')->where('role', '=', 'admin')->count());
        $this->assertSame(7, $this->db->table('class_categories')->count());
        $this->assertSame(28, $this->db->table('membership_plans')->count());
        $this->assertSame(1, $this->db->table('branches')->count());
        $this->assertGreaterThan(0, $this->db->table('class_schedules')->count());
        $this->assertGreaterThan(0, $this->db->table('bank_accounts')->count());
    }

    public function testYogaAndPilatesClassesAreWomenOnly(): void
    {
        $this->container->make(DatabaseSeeder::class)->run();

        $rows = $this->db->select(
            'SELECT c.slug, g.is_women_only FROM gym_classes g JOIN class_categories c ON c.id = g.category_id',
        );

        foreach ($rows as $row) {
            $expected = in_array($row['slug'], ['yoga', 'pilates'], true) ? 1 : 0;
            $this->assertSame($expected, (int) $row['is_women_only'], 'Category ' . $row['slug']);
        }
    }

    public function testSeedingTwiceDoesNotDuplicateData(): void
    {
        $seeder = $this->container->make(DatabaseSeeder::class);
        $seeder->run();
        $seeder->run();

        $this->assertSame(1, $this->db->table('users')->count());
        $this->assertSame(14, $this->db->table('gym_classes')->count());
        $this->assertSame(21, $this->db->table('gym_settings')->count());
    }

    public function testAdminPasswordIsHashed(): void
    {
        $this->container->make(AdminSeeder::class)->run();

        $hash = (string) $this->db->table('users')->where('email', '=', 'admin@hihugym.test')->value('password_hash');

        $this->assertNotSame('a-very-strong-password', $hash);
        $this->assertTrue(password_verify('a-very-strong-password', $hash));
    }

    public function testAdminSeederRejectsShortPassword(): void
    {
        $this->container->make(Config::class)->set('seeding.admin.password', 'short');

        $this->expectException(RuntimeException::class);

        $this->container->make(AdminSeeder::class)->run();
    }

    public function testAdminSeederRejectsMissingEmail(): void
    {
        $this->container->make(Config::class)->set('seeding.admin.email', '');

        $this->expectException(RuntimeException::class);

        $this->container->make(AdminSeeder::class)->run();
    }

    public function testDemoSeedProducesConsistentPaymentsAndPeriods(): void
    {
        $this->container->make(DatabaseSeeder::class)->run();
        $this->container->make(DemoSeeder::class)->run();

        $approved = $this->db->select("SELECT id, amount, duration_months, membership_id FROM payments WHERE status = 'approved'");

        $this->assertNotEmpty($approved);

        foreach ($approved as $payment) {
            $periods = $this->db->select('SELECT amount FROM membership_periods WHERE payment_id = ?', [(int) $payment['id']]);

            $this->assertNotNull($payment['membership_id']);
            $this->assertCount((int) $payment['duration_months'], $periods);
            $this->assertSame((int) $payment['amount'], array_sum(array_map('intval', array_column($periods, 'amount'))));
        }
    }

    public function testDemoSeedProducesConsistentClassRegistrations(): void
    {
        $this->container->make(DatabaseSeeder::class)->run();
        $this->container->make(DemoSeeder::class)->run();

        $this->assertGreaterThan(0, $this->db->table('class_registrations')->count());
        $this->assertGreaterThan(0, $this->db->table('class_registrations')->where('status', '=', 'cancelled_by_member')->count());

        $mismatched = $this->db->select(
            "SELECT s.id FROM class_sessions s WHERE s.registered_count <> (SELECT COUNT(*) FROM class_registrations r WHERE r.session_id = s.id AND r.status = 'registered')",
        );
        $outsidePeriod = $this->db->select(
            'SELECT r.id FROM class_registrations r INNER JOIN class_sessions s ON s.id = r.session_id '
            . 'WHERE NOT EXISTS (SELECT 1 FROM membership_periods p WHERE p.membership_id = r.membership_id AND s.session_date BETWEEN p.starts_on AND p.ends_on)',
        );

        $this->assertSame([], $mismatched);
        $this->assertSame([], $outsidePeriod);
    }
}
