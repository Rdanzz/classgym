<?php

declare(strict_types=1);

namespace Tests\Integration\Http;

use App\Core\Exceptions\ForbiddenHttpException;
use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\NotFoundHttpException;
use App\Core\Exceptions\TokenMismatchException;
use App\Core\Exceptions\TooManyRequestsHttpException;
use App\Core\Exceptions\UnauthorizedHttpException;
use App\Core\Support\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Support\HttpTestCase;

final class ErrorPagesTest extends HttpTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->router()->get('/error-page/{status:\d+}', static function (string $status): never {
            throw match ((int) $status) {
                401 => new UnauthorizedHttpException(),
                403 => new ForbiddenHttpException(),
                404 => new NotFoundHttpException(),
                419 => new TokenMismatchException(),
                422 => new HttpException(422),
                429 => new TooManyRequestsHttpException(75),
                default => new RuntimeException('Hidden failure detail'),
            };
        });
    }

    public static function statusProvider(): array
    {
        return [[403], [404], [419], [422], [429], [500]];
    }

    #[DataProvider('statusProvider')]
    public function testEachStatusRendersDesignedErrorPage(int $status): void
    {
        $response = $this->get('/error-page/' . $status);

        $this->assertSame($status, $response->status());
        $this->assertStringContainsString('<html lang="id"', $response->content());
        $this->assertStringContainsString('css/app.css', $response->content());
        $this->assertStringContainsString(e(__('errors.' . $status . '.title')), $response->content());
        $this->assertStringContainsString('>' . $status . '</p>', $response->content());
    }

    public function testTooManyRequestsPageShowsRetryTime(): void
    {
        $response = $this->get('/error-page/429');

        $this->assertStringContainsString(e(__('errors.retry_after', ['seconds' => 75])), $response->content());
    }

    public function testClientErrorsNeverShowDebugDetailsEvenLocally(): void
    {
        $config = $this->container->make(Config::class);
        $config->set('app.env', 'local');
        $config->set('app.debug', true);

        $response = $this->get('/error-page/404');

        $this->assertStringNotContainsString(e(__('errors.debug_heading')), $response->content());
        $this->assertStringNotContainsString('NotFoundHttpException', $response->content());
    }

    public function testServerErrorShowsDebugOnlyInLocalDebugMode(): void
    {
        $config = $this->container->make(Config::class);
        $config->set('app.env', 'local');
        $config->set('app.debug', true);

        $this->assertStringContainsString('Hidden failure detail', $this->get('/error-page/500')->content());

        $config->set('app.env', 'production');
        $config->set('app.debug', false);

        $response = $this->get('/error-page/500');

        $this->assertStringNotContainsString('Hidden failure detail', $response->content());
        $this->assertStringNotContainsString(e(__('errors.debug_heading')), $response->content());
    }

    public function testServerErrorPageShowsReference(): void
    {
        $response = $this->get('/error-page/500');

        $this->assertStringContainsString(e(__('errors.reference', ['reference' => (string) $response->header('X-Request-Id')])), $response->content());
    }
}
