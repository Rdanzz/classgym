<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Exceptions\TokenMismatchException;
use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\CsrfTokenManager;
use Closure;

final class VerifyCsrfToken implements Middleware
{
    public function __construct(private readonly CsrfTokenManager $tokens)
    {
    }

    public function handle(Request $request, Closure $next, string ...$parameters): Response
    {
        if ($request->isStateChanging()) {
            $candidate = $request->post('_token') ?? $request->header('x-csrf-token');

            if (!$this->tokens->isValid($candidate)) {
                throw new TokenMismatchException();
            }
        }

        return $next($request);
    }
}
