<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Exceptions\TooManyRequestsHttpException;
use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Support\Config;
use App\Services\Auth\AuthService;
use App\Services\System\RateLimiter;
use Closure;
use InvalidArgumentException;

final class ThrottleRequests implements Middleware
{
    private const PER_USER_LIMITERS = ['upload'];

    public function __construct(
        private readonly RateLimiter $limiter,
        private readonly AuthService $auth,
        private readonly Config $config,
    ) {
    }

    public function handle(Request $request, Closure $next, string ...$parameters): Response
    {
        $name = $parameters[0] ?? '';
        $settings = $this->config->get('security.limiters.' . $name);

        if (!is_array($settings)) {
            throw new InvalidArgumentException("Rate limiter [{$name}] is not configured.");
        }

        $identity = in_array($name, self::PER_USER_LIMITERS, true) && $this->auth->check()
            ? 'user:' . $this->auth->id()
            : 'ip:' . $request->ip();

        $retryAfter = $this->limiter->attempt(
            $name . '|' . $identity,
            (int) $settings['max_attempts'],
            (int) $settings['window_seconds'],
        );

        if ($retryAfter > 0) {
            throw new TooManyRequestsHttpException($retryAfter);
        }

        return $next($request);
    }
}
