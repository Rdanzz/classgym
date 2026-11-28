<?php

declare(strict_types=1);

namespace App\Core\Http;

use Closure;

interface Middleware
{
    public function handle(Request $request, Closure $next, string ...$parameters): Response;
}
