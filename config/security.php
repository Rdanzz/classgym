<?php

declare(strict_types=1);

return [
    'trusted_proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))))),
    'login' => [
        'max_attempts_per_account' => 3,
        'account_cooldown_seconds' => 180,
        'max_failed_per_ip' => 10,
        'ip_window_seconds' => 900,
        'ip_block_seconds' => 900,
    ],
    'limiters' => [
        'register' => ['max_attempts' => 5, 'window_seconds' => 900],
        'password-reset' => ['max_attempts' => 5, 'window_seconds' => 900],
        'verification' => ['max_attempts' => 5, 'window_seconds' => 900],
        'upload' => ['max_attempts' => 20, 'window_seconds' => 900],
    ],
    'tokens' => [
        'email_verification_minutes' => 1440,
        'password_reset_minutes' => 60,
    ],
    'csp' => [
        'frame_sources' => ['https://www.google.com', 'https://maps.google.com'],
    ],
];
