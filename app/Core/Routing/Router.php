<?php

declare(strict_types=1);

namespace App\Core\Routing;

use App\Core\Container;
use App\Core\Exceptions\MethodNotAllowedHttpException;
use App\Core\Exceptions\NotFoundHttpException;
use App\Core\Http\MiddlewareRegistry;
use App\Core\Http\Pipeline;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Controllers\Controller;
use Closure;
use LogicException;
use ReflectionFunction;
use ReflectionFunctionAbstract;
use ReflectionMethod;
use ReflectionNamedType;

final class Router
{
    private array $routes = [];

    private array $namedRoutes = [];

    private array $groupStack = [];

    public function __construct(
        private readonly Container $container,
        private readonly MiddlewareRegistry $middlewareRegistry,
        private readonly Pipeline $pipeline,
    ) {
    }

    public function get(string $path, array|Closure $action): Route
    {
        return $this->addRoute('GET', $path, $action);
    }

    public function post(string $path, array|Closure $action): Route
    {
        return $this->addRoute('POST', $path, $action);
    }

    public function resource(string $path, string $controller, string $name): void
    {
        $path = '/' . trim($path, '/');

        $this->get($path, [$controller, 'index'])->name($name . '.index');
        $this->get($path . '/create', [$controller, 'create'])->name($name . '.create');
        $this->post($path, [$controller, 'store'])->name($name . '.store');
        $this->get($path . '/{id:\d+}/edit', [$controller, 'edit'])->name($name . '.edit');
        $this->post($path . '/{id:\d+}/update', [$controller, 'update'])->name($name . '.update');
        $this->post($path . '/{id:\d+}/toggle', [$controller, 'toggle'])->name($name . '.toggle');
        $this->post($path . '/{id:\d+}/delete', [$controller, 'destroy'])->name($name . '.destroy');
    }

    public function group(array $attributes, Closure $routes): void
    {
        $this->groupStack[] = [
            'prefix' => (string) ($attributes['prefix'] ?? ''),
            'middleware' => (array) ($attributes['middleware'] ?? []),
        ];

        try {
            $routes($this);
        } finally {
            array_pop($this->groupStack);
        }
    }

    public function registerName(string $name, Route $route): void
    {
        if (isset($this->namedRoutes[$name])) {
            throw new LogicException("Route name [{$name}] is already registered.");
        }

        $this->namedRoutes[$name] = $route;
    }

    public function findByName(string $name): ?Route
    {
        return $this->namedRoutes[$name] ?? null;
    }

    public function hasNamedRoute(string $name): bool
    {
        return isset($this->namedRoutes[$name]);
    }

    public function routes(): array
    {
        return $this->routes;
    }

    public function dispatch(Request $request): Response
    {
        $path = $request->path();

        if ($path !== '/' && str_ends_with($path, '/')) {
            return $this->redirectWithoutTrailingSlash($request);
        }

        $methodMismatch = false;

        foreach ($this->routes as $route) {
            $parameters = $route->match($path);

            if ($parameters === null) {
                continue;
            }

            if (!$route->allowsMethod($request->method())) {
                $methodMismatch = true;
                continue;
            }

            return $this->runRoute($route, $request, $parameters);
        }

        throw $methodMismatch ? new MethodNotAllowedHttpException() : new NotFoundHttpException();
    }

    private function runRoute(Route $route, Request $request, array $parameters): Response
    {
        $request = $request
            ->withAttribute('route', $route)
            ->withAttribute('route_parameters', $parameters);

        $this->container->instance(Request::class, $request);

        return $this->pipeline->process(
            $request,
            $this->middlewareRegistry->resolveMany($route->getMiddleware()),
            fn (Request $current): Response => $this->callAction($route, $current, $parameters),
        );
    }

    private function callAction(Route $route, Request $request, array $parameters): Response
    {
        $action = $route->getAction();

        if ($action instanceof Closure) {
            $result = $action(...$this->resolveArguments(new ReflectionFunction($action), $request, $parameters));

            return $this->toResponse($result);
        }

        [$class, $method] = $action;
        $controller = $this->container->make($class);

        if ($controller instanceof Controller) {
            $controller->setContainer($this->container);
        }

        $reflection = new ReflectionMethod($controller, $method);
        $result = $reflection->invokeArgs($controller, $this->resolveArguments($reflection, $request, $parameters));

        return $this->toResponse($result);
    }

    private function resolveArguments(ReflectionFunctionAbstract $function, Request $request, array $parameters): array
    {
        $arguments = [];

        foreach ($function->getParameters() as $parameter) {
            $type = $parameter->getType();

            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $arguments[] = $type->getName() === Request::class ? $request : $this->container->make($type->getName());
                continue;
            }

            if (array_key_exists($parameter->getName(), $parameters)) {
                $arguments[] = $parameters[$parameter->getName()];
                continue;
            }

            if ($parameter->isDefaultValueAvailable()) {
                $arguments[] = $parameter->getDefaultValue();
                continue;
            }

            throw new LogicException("Unable to resolve route argument [\${$parameter->getName()}].");
        }

        return $arguments;
    }

    private function toResponse(mixed $result): Response
    {
        if ($result instanceof Response) {
            return $result;
        }

        if (is_string($result)) {
            return Response::html($result);
        }

        throw new LogicException('Route actions must return a Response or a string.');
    }

    private function redirectWithoutTrailingSlash(Request $request): Response
    {
        if (!$request->isMethod('GET') && !$request->isMethod('HEAD')) {
            throw new NotFoundHttpException();
        }

        $queryString = http_build_query($request->queryData(), '', '&', PHP_QUERY_RFC3986);
        $target = $request->basePath() . rtrim($request->path(), '/');

        return new RedirectResponse($target . ($queryString !== '' ? '?' . $queryString : ''), 301);
    }

    private function addRoute(string $method, string $path, array|Closure $action): Route
    {
        $prefix = '';
        $middleware = [];

        foreach ($this->groupStack as $group) {
            $prefix .= '/' . trim($group['prefix'], '/');
            $middleware = array_merge($middleware, $group['middleware']);
        }

        $route = new Route($method, $this->joinPath($prefix, $path), $action, $middleware, $this);
        $this->routes[] = $route;

        return $route;
    }

    private function joinPath(string $prefix, string $path): string
    {
        $segments = array_filter(
            [trim($prefix, '/'), trim($path, '/')],
            static fn (string $segment): bool => $segment !== '',
        );

        $joined = '/' . implode('/', $segments);

        return preg_replace('#/+#', '/', $joined) ?? $joined;
    }
}
