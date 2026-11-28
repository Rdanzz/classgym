<?php

declare(strict_types=1);

namespace App\Core\Http;

use App\Core\Container;
use App\Core\Exceptions\ExceptionHandler;
use App\Core\Routing\Router;
use App\Core\Support\Logger;
use Throwable;

final class Kernel
{
    public function __construct(
        private readonly Container $container,
        private readonly Router $router,
        private readonly Pipeline $pipeline,
        private readonly MiddlewareRegistry $middlewareRegistry,
        private readonly ExceptionHandler $exceptionHandler,
        private readonly Logger $logger,
    ) {
    }

    public function handle(Request $request): Response
    {
        $requestId = bin2hex(random_bytes(8));
        $request = $request->withAttribute('request_id', $requestId);

        $this->container->instance(Request::class, $request);
        $this->logger->setRequestContext($requestId, $request->method(), $request->path());
        $this->logger->setUserId(null);

        try {
            $response = $this->pipeline->process(
                $request,
                $this->middlewareRegistry->global(),
                fn (Request $current): Response => $this->router->dispatch($current),
            );
        } catch (Throwable $exception) {
            $response = $this->exceptionHandler->render($request, $exception);
        }

        if ($request->isMethod('HEAD')) {
            $response->setContent('');
        }

        return $response->setHeader('X-Request-Id', $requestId);
    }
}
