<?php

declare(strict_types=1);

return [
    'mailer' => env('MAIL_MAILER', 'smtp'),
    'host' => env('MAIL_HOST', '127.0.0.1'),
    'port' => (int) env('MAIL_PORT', 1025),
    'encryption' => (string) env('MAIL_ENCRYPTION', ''),
    'username' => (string) env('MAIL_USERNAME', ''),
    'password' => (string) env('MAIL_PASSWORD', ''),
    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'no-reply@hihugym.test'),
        'name' => env('MAIL_FROM_NAME', 'Hihu Gym'),
    ],
];
