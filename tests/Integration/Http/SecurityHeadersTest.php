<?php

declare(strict_types=1);

namespace Tests\Integration\Http;

use Tests\Support\HttpTestCase;

final class SecurityHeadersTest extends HttpTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->router()->get('/headers-probe', static fn (): string => 'probe');
    }

    public function testSuccessfulResponsesCarrySecurityHeaders(): void
    {
        $response = $this->get('/headers-probe');

        $this->assertSame(200, $response->status());
        $this->assertSecurityHeaders($response->headers());
    }

    public function testErrorResponsesCarrySecurityHeaders(): void
    {
        $response = $this->get('/does-not-exist');

        $this->assertSame(404, $response->status());
        $this->assertSecurityHeaders($response->headers());
    }

    public function testContentSecurityPolicyDisallowsInlineScriptsWithoutNonce(): void
    {
        $policy = (string) $this->get('/headers-probe')->header('Content-Security-Policy');

        $this->assertStringContainsString("script-src 'self' 'nonce-", $policy);
        $this->assertStringNotContainsString('unsafe-inline', $policy);
        $this->assertStringNotContainsString('unsafe-eval', $policy);
        $this->assertStringContainsString("frame-ancestors 'none'", $policy);
        $this->assertStringContainsString("object-src 'none'", $policy);
    }

    public function testHstsIsNotSentOverPlainHttp(): void
    {
        $this->assertFalse($this->get('/headers-probe')->hasHeader('Strict-Transport-Security'));
    }

    public function testEveryResponseHasRequestId(): void
    {
        $this->assertMatchesRegularExpression('/^[0-9a-f]{16}$/', (string) $this->get('/headers-probe')->header('X-Request-Id'));
    }

    private function assertSecurityHeaders(array $headers): void
    {
        $this->assertArrayHasKey('Content-Security-Policy', $headers);
        $this->assertSame('nosniff', $headers['X-Content-Type-Options'] ?? null);
        $this->assertSame('DENY', $headers['X-Frame-Options'] ?? null);
        $this->assertSame('strict-origin-when-cross-origin', $headers['Referrer-Policy'] ?? null);
        $this->assertArrayHasKey('Permissions-Policy', $headers);
        $this->assertSame('same-origin', $headers['Cross-Origin-Opener-Policy'] ?? null);
    }
}
