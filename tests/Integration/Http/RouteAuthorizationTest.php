<?php

declare(strict_types=1);

namespace Tests\Integration\Http;

use App\Core\Http\Response;
use App\Core\Routing\Route;
use Tests\Integration\Auth\AuthTestCase;

final class RouteAuthorizationTest extends AuthTestCase
{
    private const PUBLIC_ROUTES = [
        'home', 'about', 'classes.index', 'classes.show', 'schedule', 'instructors', 'pricing', 'contact',
        'media.testimonial', 'media.public',
        'login', 'login.attempt', 'register', 'register.store', 'password.request', 'password.email',
        'password.reset', 'password.update', 'verification.verify',
    ];

    private const PARAMETERS = [
        'id' => '999999',
        'planId' => '999999',
        'sessionId' => '999999',
        'registrationId' => '999999',
        'notificationId' => '999999',
        'testimonialId' => '999999',
        'invoice' => 'HG-209912-ZZZZZZ',
        'attempt' => '1',
        'report' => 'revenue',
        'slug' => 'tidak-ada',
        'token' => 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa',
        'path' => 'tidak-ada.png',
    ];

    public function testEveryRouteIsNamedAndUsesOnlyGetOrPost(): void
    {
        foreach ($this->routes() as $route) {
            $this->assertNotNull($route->getName(), 'Unnamed route ' . $route->getPath());
            $this->assertContains($route->getMethod(), ['GET', 'POST'], $route->getPath());
        }
    }

    public function testAreaRoutesCarryAuthenticationAndRoleMiddleware(): void
    {
        foreach ($this->routes() as $route) {
            $middleware = $route->getMiddleware();

            if (str_starts_with($route->getPath(), '/admin')) {
                $this->assertContains('auth', $middleware, $route->getPath());
                $this->assertContains('role:admin', $middleware, $route->getPath());
                $this->assertContains('no-cache', $middleware, $route->getPath());
            } elseif (str_starts_with($route->getPath(), '/member')) {
                $this->assertContains('auth', $middleware, $route->getPath());
                $this->assertContains('role:member', $middleware, $route->getPath());
                $this->assertContains('no-cache', $middleware, $route->getPath());
            } elseif (!in_array($route->getName(), self::PUBLIC_ROUTES, true)) {
                $this->assertContains('auth', $middleware, 'Route ' . $route->getName() . ' must be public-listed or require auth');
            }
        }
    }

    public function testGuestsAreRedirectedToLoginFromEveryProtectedRoute(): void
    {
        foreach ($this->protectedRoutes() as $route) {
            $response = $this->request($route);

            $this->assertSame(302, $response->status(), $route->getMethod() . ' ' . $route->getPath());
            $this->assertStringEndsWith('/login', (string) $response->header('Location'), $route->getPath());
        }
    }

    public function testMembersCannotReachAdminRoutes(): void
    {
        $this->createMember('member@example.test');
        $this->login('member@example.test');

        foreach ($this->routes() as $route) {
            if (str_starts_with($route->getPath(), '/admin')) {
                $this->assertSame(403, $this->request($route)->status(), $route->getMethod() . ' ' . $route->getPath());
            }
        }
    }

    public function testAdminsCannotReachMemberRoutes(): void
    {
        $this->createAdmin();
        $this->login('admin@example.test');

        foreach ($this->routes() as $route) {
            if (str_starts_with($route->getPath(), '/member') || $route->getName() === 'classes.join') {
                $this->assertSame(403, $this->request($route)->status(), $route->getMethod() . ' ' . $route->getPath());
            }
        }
    }

    public function testPostRoutesRejectMissingCsrfToken(): void
    {
        $this->createMember('member@example.test');
        $this->login('member@example.test');

        foreach ($this->routes() as $route) {
            if ($route->getMethod() === 'POST') {
                $this->assertSame(419, $this->post($this->path($route))->status(), $route->getPath());
            }
        }
    }

    private function request(Route $route): Response
    {
        $path = $this->path($route);

        return $route->getMethod() === 'POST' ? $this->postWithToken($path) : $this->get($path);
    }

    private function path(Route $route): string
    {
        $names = [];
        preg_match_all('/\{([a-zA-Z]+)(?::[^}]+)?\}/', $route->getPath(), $names);

        return $route->generate(array_intersect_key(self::PARAMETERS, array_flip($names[1])))[0];
    }

    private function protectedRoutes(): array
    {
        return array_filter($this->routes(), static fn (Route $route): bool => in_array('auth', $route->getMiddleware(), true));
    }

    private function routes(): array
    {
        return $this->router()->routes();
    }
}
