<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Session\Session;
use App\Core\Support\Config;
use App\Core\View\ViewRenderer;
use Closure;

final class ShareViewData implements Middleware
{
    public function __construct(
        private readonly ViewRenderer $views,
        private readonly Session $session,
        private readonly Config $config,
    ) {
    }

    public function handle(Request $request, Closure $next, string ...$parameters): Response
    {
        $this->views->share('appName', (string) $this->config->get('app.name'));
        $this->views->share('flashSuccess', $this->session->getFlash('success'));
        $this->views->share('flashError', $this->session->getFlash('error'));
        $this->views->share('currentPath', $request->path());

        return $next($request);
    }
}
