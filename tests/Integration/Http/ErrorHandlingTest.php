<?php

declare(strict_types=1);

namespace Tests\Integration\Http;

use App\Core\Exceptions\ForbiddenHttpException;
use App\Core\Exceptions\TooManyRequestsHttpException;
use App\Core\Exceptions\UnauthorizedHttpException;
use App\Core\Http\Request;
use App\Core\Support\Config;
use App\Core\Validation\Validator;
use RuntimeException;
use Tests\Support\HttpTestCase;

final class ErrorHandlingTest extends HttpTestCase
{
    private const SECRET_MESSAGE = 'SQLSTATE[42S02] secret table users_password_hash at C:\\server\\path';

    protected function setUp(): void
    {
        parent::setUp();

        $router = $this->router();
        $router->get('/error-test/crash', static fn (): never => throw new RuntimeException(self::SECRET_MESSAGE));
        $router->get('/error-test/forbidden', static fn (): never => throw new ForbiddenHttpException());
        $router->get('/error-test/unauthorized', static fn (): never => throw new UnauthorizedHttpException());
        $router->get('/error-test/throttled', static fn (): never => throw new TooManyRequestsHttpException(90));
        $router->get('/error-test/form', static fn (): string => 'form');
        $router->post('/error-test/form', function (Request $request): string {
            $this->container->make(Validator::class)->validate($request->postData(), [
                'email' => 'required|email',
                'password' => 'required|password|string|min:8',
            ]);

            return 'stored';
        });
        $router->post('/error-test/only-post', static fn (): string => 'ok');
    }

    public function testUnknownPathReturns404(): void
    {
        $this->assertSame(404, $this->get('/error-test/missing')->status());
    }

    public function testWrongMethodIsNotFoundForUsers(): void
    {
        $response = $this->get('/error-test/only-post');

        $this->assertSame(405, $response->status());
        $this->assertStringContainsString(__('errors.404.title'), $response->content());
    }

    public function testServerErrorHidesExceptionDetails(): void
    {
        $this->container->make(Config::class)->set('app.env', 'production');

        $response = $this->get('/error-test/crash');

        $this->assertSame(500, $response->status());
        $this->assertStringNotContainsString('SQLSTATE', $response->content());
        $this->assertStringNotContainsString('users_password_hash', $response->content());
        $this->assertStringNotContainsString('RuntimeException', $response->content());
    }

    public function testServerErrorShowsReferenceMatchingRequestId(): void
    {
        $response = $this->get('/error-test/crash');

        $this->assertStringContainsString((string) $response->header('X-Request-Id'), $response->content());
    }

    public function testJsonServerErrorContainsOnlyMessageAndReference(): void
    {
        $response = $this->get('/error-test/crash', ['Accept' => 'application/json']);
        $payload = json_decode($response->content(), true);

        $this->assertSame(500, $response->status());
        $this->assertSame(['message', 'reference'], array_keys($payload));
        $this->assertStringNotContainsString('SQLSTATE', $response->content());
    }

    public function testForbiddenReturns403(): void
    {
        $this->assertSame(403, $this->get('/error-test/forbidden')->status());
    }

    public function testUnauthorizedPageRequestRedirectsToLoginAndRemembersUrl(): void
    {
        $response = $this->get('/error-test/unauthorized?tab=1');

        $this->assertSame(302, $response->status());
        $this->assertSame('/login', $response->header('Location'));

        $session = $this->session();
        $session->start();

        $this->assertSame('/error-test/unauthorized?tab=1', $session->get('_intended_url'));
    }

    public function testUnauthorizedJsonRequestReturns401(): void
    {
        $this->assertSame(401, $this->get('/error-test/unauthorized', ['Accept' => 'application/json'])->status());
    }

    public function testTooManyRequestsSendsRetryAfter(): void
    {
        $response = $this->get('/error-test/throttled');

        $this->assertSame(429, $response->status());
        $this->assertSame('90', $response->header('Retry-After'));
    }

    public function testValidationFailureRedirectsBackWithErrorsAndSafeOldInput(): void
    {
        $this->get('/error-test/form');

        $response = $this->postWithToken('/error-test/form', [
            'email' => 'not-an-email',
            'password' => 'short',
        ]);

        $this->assertSame(302, $response->status());
        $this->assertSame('/error-test/form', $response->header('Location'));

        $session = $this->session();
        $session->start();

        $this->assertArrayHasKey('email', $session->getFlash('_errors'));
        $this->assertArrayHasKey('password', $session->getFlash('_errors'));
        $this->assertSame(['email' => 'not-an-email'], $session->getFlash('_old_input'));
    }

    public function testValidationFailureForAjaxReturns422Json(): void
    {
        $response = $this->postWithToken('/error-test/form', ['email' => 'x'], ['Accept' => 'application/json']);
        $payload = json_decode($response->content(), true);

        $this->assertSame(422, $response->status());
        $this->assertArrayHasKey('email', $payload['errors']);
    }

    public function testTrailingSlashRedirectsPermanently(): void
    {
        $response = $this->get('/error-test/form/?page=2');

        $this->assertSame(301, $response->status());
        $this->assertSame('/error-test/form?page=2', $response->header('Location'));
    }
}
