<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Core\Support\Config;
use App\Enums\UserRole;
use RuntimeException;

final class AdminSeeder extends BaseSeeder
{
    public function __construct(
        Connection $db,
        private readonly Config $config,
        private readonly Clock $clock,
    ) {
        parent::__construct($db);
    }

    public function run(): void
    {
        $name = trim((string) $this->config->get('seeding.admin.name'));
        $email = mb_strtolower(trim((string) $this->config->get('seeding.admin.email')));
        $password = (string) $this->config->get('seeding.admin.password');
        $minimumLength = (int) $this->config->get('seeding.minimum_admin_password_length', 12);

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('ADMIN_SEED_EMAIL must be set to a valid email address before seeding.');
        }

        if (mb_strlen($password) < $minimumLength) {
            throw new RuntimeException("ADMIN_SEED_PASSWORD must be at least {$minimumLength} characters before seeding.");
        }

        $this->insertIfMissing('users', ['email' => $email], [
            'role' => UserRole::Admin->value,
            'name' => $name !== '' ? $name : 'Administrator',
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'email_verified_at' => $this->clock->now(),
        ]);
    }
}
