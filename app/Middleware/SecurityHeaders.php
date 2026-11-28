<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\ContentSecurityPolicy;
use App\Core\Support\Config;
use Closure;

final class SecurityHeaders implements Middleware
{
    private const HSTS_VALUE = 'max-age=31536000; includeSubDomains';

    public function __construct(
        private readonly ContentSecurityPolicy $contentSecurityPolicy,
        private readonly Config $config,
    ) {
    }

    public function handle(Request $request, Closure $next, string ...$parameters): Response
    {
        $response = $next($request);

        $headers = [
            'Content-Security-Policy' => $this->contentSecurityPolicy->header(),
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];

        if ($request->isSecure() && $this->config->get('app.env') === 'production') {
            $headers['Strict-Transport-Security'] = self::HSTS_VALUE;
        }

        foreach ($headers as $name => $value) {
            if (!$response->hasHeader($name)) {
                $response->setHeader($name, $value);
            }
        }

        return $response;
    }
}
