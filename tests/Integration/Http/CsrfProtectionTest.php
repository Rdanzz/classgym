<?php

declare(strict_types=1);

namespace Tests\Integration\Http;

use Tests\Support\HttpTestCase;

final class CsrfProtectionTest extends HttpTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->router()->post('/csrf-test', static fn (): string => 'accepted');
    }

    public function testPostWithoutTokenIsRejectedWith419(): void
    {
        $response = $this->post('/csrf-test');

        $this->assertSame(419, $response->status());
    }

    public function testPostWithWrongTokenIsRejectedWith419(): void
    {
        $this->csrfToken();

        $response = $this->post('/csrf-test', ['_token' => str_repeat('a', 64)]);

        $this->assertSame(419, $response->status());
    }

    public function testTokenInQueryStringIsNotAccepted(): void
    {
        $token = $this->csrfToken();

        $response = $this->post('/csrf-test?_token=' . $token);

        $this->assertSame(419, $response->status());
    }

    public function testPostWithValidTokenIsAccepted(): void
    {
        $response = $this->postWithToken('/csrf-test');

        $this->assertSame(200, $response->status());
        $this->assertSame('accepted', $response->content());
    }

    public function testTokenIsAcceptedFromHeader(): void
    {
        $token = $this->csrfToken();

        $response = $this->post('/csrf-test', [], ['X-CSRF-TOKEN' => $token]);

        $this->assertSame(200, $response->status());
    }

    public function testAjaxRequestWithoutTokenReceivesJson419(): void
    {
        $response = $this->post('/csrf-test', [], ['Accept' => 'application/json']);

        $this->assertSame(419, $response->status());
        $this->assertStringStartsWith('application/json', (string) $response->header('Content-Type'));
    }
}
