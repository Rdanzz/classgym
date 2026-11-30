<?php

declare(strict_types=1);

use App\Middleware\Authenticate;
use App\Middleware\EnforceSessionLifetime;
use App\Middleware\EnsureEmailVerified;
use App\Middleware\EnsureProfileComplete;
use App\Middleware\PreventCaching;
use App\Middleware\RedirectIfAuthenticated;
use App\Middleware\RequireRole;
use App\Middleware\RunPiggybackMaintenance;
use App\Middleware\SecurityHeaders;
use App\Middleware\ShareViewData;
use App\Middleware\StartSession;
use App\Middleware\ThrottleRequests;
use App\Middleware\VerifyCsrfToken;

return [
    'global' => [
        SecurityHeaders::class,
        StartSession::class,
        EnforceSessionLifetime::class,
        ShareViewData::class,
        VerifyCsrfToken::class,
        RunPiggybackMaintenance::class,
    ],
    'aliases' => [
        'auth' => Authenticate::class,
        'guest' => RedirectIfAuthenticated::class,
        'role' => RequireRole::class,
        'verified' => EnsureEmailVerified::class,
        'profile.complete' => EnsureProfileComplete::class,
        'throttle' => ThrottleRequests::class,
        'no-cache' => PreventCaching::class,
    ],
];
