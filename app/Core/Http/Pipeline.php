<?php

declare(strict_types=1);

namespace App\Core\Http;

use App\Core\Container;
use App\Core\Exceptions\ExceptionHandler;
use Closure;
use Throwable;

final class Pipeline
{
    public function __construct(
        private readonly Container $container,
        private readonly ExceptionHandler $exceptionHandler,
    ) {
    }

    public function process(Request $request, array $middleware, Closure $destination): Response
    {
        $next = $this->guard($destination);

        foreach (array_reverse($middleware) as [$class, $parameters]) {
            $next = $this->wrap($class, $parameters, $next);
        }

        return $next($request);
    }

    private function wrap(string $class, array $parameters, Closure $next): Closure
    {
        return function (Request $request) use ($class, $parameters, $next): Response {
            try {
                $middleware = $this->container->make($class);

                return $middleware->handle($request, $next, ...$parameters);
            } catch (Throwable $exception) {
                return $this->exceptionHandler->render($request, $exception);
            }
        };
    }

    private function guard(Closure $destination): Closure
    {
        return function (Request $request) use ($destination): Response {
            try {
                return $destination($request);
            } catch (Throwable $exception) {
                return $this->exceptionHandler->render($request, $exception);
            }
        };
    }
}
