<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Container;
use App\Core\Exceptions\UnauthorizedHttpException;
use App\Core\Http\JsonResponse;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Routing\UrlGenerator;
use App\Core\Session\Session;
use App\Core\Validation\Validator;
use App\Core\View\ViewRenderer;
use App\Enums\UserRole;
use App\Services\Auth\AuthService;
use App\Validators\FormValidator;
use LogicException;

abstract class Controller
{
    private ?Container $container = null;

    public function setContainer(Container $container): void
    {
        $this->container = $container;
    }

    protected function container(): Container
    {
        return $this->container ?? throw new LogicException('The controller container has not been set.');
    }

    protected function view(string $view, array $data = [], int $status = 200): Response
    {
        return Response::html($this->container()->make(ViewRenderer::class)->render($view, $data), $status);
    }

    protected function redirect(string $url, int $status = 302): RedirectResponse
    {
        return new RedirectResponse($url, $status);
    }

    protected function redirectToRoute(string $name, array $parameters = []): RedirectResponse
    {
        return $this->redirect($this->container()->make(UrlGenerator::class)->route($name, $parameters));
    }

    protected function back(): RedirectResponse
    {
        $session = $this->session();
        $fallback = $this->container()->make(UrlGenerator::class)->to('/');

        return $this->redirect($session->previousUrl() ?? $fallback);
    }

    protected function json(array $data, int $status = 200): JsonResponse
    {
        return new JsonResponse($data, $status);
    }

    protected function validate(Request $request, array $rules, array $labels = [], array $messages = []): array
    {
        $data = array_merge($request->postData(), $request->files());

        return $this->container()->make(Validator::class)->validate($data, $rules, $labels, $messages);
    }

    protected function validateWith(Request $request, FormValidator $validator): array
    {
        return $this->validate($request, $validator->rules(), $validator->labels());
    }

    protected function currentUserId(): int
    {
        return $this->container()->make(AuthService::class)->id()
            ?? throw new UnauthorizedHttpException();
    }

    protected function redirectToDashboard(): RedirectResponse
    {
        $role = $this->container()->make(AuthService::class)->role();

        return $this->redirectToRoute($role === UserRole::Admin ? 'admin.dashboard' : 'member.dashboard');
    }

    protected function flash(string $key, mixed $value): void
    {
        $this->session()->flash($key, $value);
    }

    protected function session(): Session
    {
        return $this->container()->make(Session::class);
    }
}
