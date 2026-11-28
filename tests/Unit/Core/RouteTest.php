<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Routing\Router;
use InvalidArgumentException;
use LogicException;
use Tests\Support\TestCase;

final class RouteTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        parent::setUp();

        $this->router = $this->container->make(Router::class);
    }

    public function testMatchesStaticPath(): void
    {
        $route = $this->router->get('/route-test/static', static fn (): string => 'ok');

        $this->assertSame([], $route->match('/route-test/static'));
        $this->assertNull($route->match('/route-test/other'));
    }

    public function testExtractsParametersRespectingConstraints(): void
    {
        $route = $this->router->get('/route-test/items/{id:\d+}', static fn (): string => 'ok');

        $this->assertSame(['id' => '42'], $route->match('/route-test/items/42'));
        $this->assertNull($route->match('/route-test/items/abc'));
        $this->assertNull($route->match('/route-test/items/42/extra'));
    }

    public function testSupportsPatternsContainingBraces(): void
    {
        $route = $this->router->get('/route-test/payments/{invoice:HG-\d{6}-[A-Z0-9]{6}}', static fn (): string => 'ok');

        $this->assertSame(['invoice' => 'HG-202611-AB12CD'], $route->match('/route-test/payments/HG-202611-AB12CD'));
        $this->assertNull($route->match('/route-test/payments/HG-2026-AB12CD'));
    }

    public function testDefaultParameterDoesNotCrossSegments(): void
    {
        $route = $this->router->get('/route-test/classes/{slug}', static fn (): string => 'ok');

        $this->assertSame(['slug' => 'hatha-yoga'], $route->match('/route-test/classes/hatha-yoga'));
        $this->assertNull($route->match('/route-test/classes/hatha/yoga'));
    }

    public function testGeneratesPathAndReturnsUnusedParameters(): void
    {
        $route = $this->router->get('/route-test/sessions/{id:\d+}', static fn (): string => 'ok')->name('route-test.sessions');

        [$path, $remaining] = $route->generate(['id' => 7, 'page' => 2]);

        $this->assertSame('/route-test/sessions/7', $path);
        $this->assertSame(['page' => 2], $remaining);
    }

    public function testGenerationRejectsValuesOutsidePattern(): void
    {
        $route = $this->router->get('/route-test/numbers/{id:\d+}', static fn (): string => 'ok');

        $this->expectException(InvalidArgumentException::class);

        $route->generate(['id' => '1 OR 1=1']);
    }

    public function testGroupsApplyPrefixAndMiddleware(): void
    {
        $this->router->group(['prefix' => '/route-test/admin', 'middleware' => ['group-middleware']], function (Router $router): void {
            $router->get('/dashboard', static fn (): string => 'ok')->name('route-test.admin.dashboard');
        });

        $route = $this->router->findByName('route-test.admin.dashboard');

        $this->assertNotNull($route);
        $this->assertSame('/route-test/admin/dashboard', $route->getPath());
        $this->assertSame(['group-middleware'], $route->getMiddleware());
    }

    public function testRejectsDuplicateRouteNames(): void
    {
        $this->router->get('/route-test/a', static fn (): string => 'ok')->name('route-test.duplicate');

        $this->expectException(LogicException::class);

        $this->router->get('/route-test/b', static fn (): string => 'ok')->name('route-test.duplicate');
    }

    public function testHeadRequestsMatchGetRoutes(): void
    {
        $route = $this->router->get('/route-test/head', static fn (): string => 'ok');

        $this->assertTrue($route->allowsMethod('HEAD'));
        $this->assertFalse($route->allowsMethod('POST'));
    }
}
