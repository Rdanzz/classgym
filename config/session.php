<?php

declare(strict_types=1);

return [
    'driver' => env('SESSION_DRIVER', 'native'),
    'cookie' => 'hihu_session',
    'path' => 'storage/framework/sessions',
    'secure' => (bool) env('SESSION_SECURE_COOKIE', false),
    'same_site' => 'Lax',
    'idle_timeout_minutes' => [
        'member' => 60,
        'admin' => 30,
    ],
    'absolute_timeout_minutes' => 720,
];
