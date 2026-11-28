<?php

declare(strict_types=1);

use App\Middleware\SecurityHeaders;
use App\Middleware\ShareViewData;
use App\Middleware\StartSession;
use App\Middleware\VerifyCsrfToken;

return [
    'global' => [
        SecurityHeaders::class,
        StartSession::class,
        ShareViewData::class,
        VerifyCsrfToken::class,
    ],
    'aliases' => [
    ],
];
