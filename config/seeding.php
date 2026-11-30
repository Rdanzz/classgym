<?php

declare(strict_types=1);

return [
    'admin' => [
        'name' => (string) env('ADMIN_SEED_NAME', 'Administrator'),
        'email' => (string) env('ADMIN_SEED_EMAIL', ''),
        'password' => (string) env('ADMIN_SEED_PASSWORD', ''),
    ],
    'minimum_admin_password_length' => 12,
];
