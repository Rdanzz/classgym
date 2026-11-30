<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Session\Session;
use App\Core\Support\Config;
use App\Core\View\ViewRenderer;
use App\Enums\UserRole;
use App\Models\NotificationModel;
use App\Services\Auth\AuthService;
use Closure;

final class ShareViewData implements Middleware
{
    public function __construct(
        private readonly ViewRenderer $views,
        private readonly Session $session,
        private readonly Config $config,
        private readonly AuthService $auth,
        private readonly NotificationModel $notifications,
    ) {
    }

    public function handle(Request $request, Closure $next, string ...$parameters): Response
    {
        $user = $this->auth->user();

        $this->views->share('appName', (string) $this->config->get('app.name'));
        $this->views->share('flashSuccess', $this->session->getFlash('success'));
        $this->views->share('flashError', $this->session->getFlash('error'));
        $this->views->share('currentPath', $request->path());
        $this->views->share('authUser', $user);
        $this->views->share('userName', $user !== null ? (string) $user['name'] : '');
        $this->views->share('unreadNotifications', $user !== null && $user['role'] === UserRole::Member->value ? $this->notifications->unreadCount((int) $user['id']) : 0);

        return $next($request);
    }
}
