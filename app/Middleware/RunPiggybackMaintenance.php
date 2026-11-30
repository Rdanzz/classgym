<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\TerminationQueue;
use App\Core\Support\Config;
use App\Services\System\MaintenanceRunner;
use Closure;

final class RunPiggybackMaintenance implements Middleware
{
    public function __construct(
        private readonly Config $config,
        private readonly MaintenanceRunner $runner,
        private readonly TerminationQueue $queue,
    ) {
    }

    public function handle(Request $request, Closure $next, string ...$parameters): Response
    {
        $response = $next($request);

        if ($this->config->get('maintenance.piggyback') === true && $this->runner->isDue()) {
            $this->queue->defer(fn (): ?array => $this->runner->runIfDue());
        }

        return $response;
    }
}
