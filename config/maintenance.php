<?php

declare(strict_types=1);

return [
    'piggyback' => filter_var(env('MAINTENANCE_PIGGYBACK', true), FILTER_VALIDATE_BOOL),
    'login_attempts_retention_days' => 90,
    'rate_limits_retention_days' => 1,
    'tokens_retention_days' => 7,
    'log_retention_days' => 30,
];
