<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Http\Kernel;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Routing\Router;
use App\Core\Security\CsrfTokenManager;
use App\Core\Session\Session;

abstract class HttpTestCase extends TestCase
{
    protected function router(): Router
    {
        return $this->container->make(Router::class);
    }

    protected function get(string $uri, array $headers = []): Response
    {
        return $this->send(Request::create('GET', $uri, [], $headers));
    }

    protected function post(string $uri, array $data = [], array $headers = [], array $files = []): Response
    {
        return $this->send(Request::create('POST', $uri, $data, $headers, $files));
    }

    protected function postWithToken(string $uri, array $data = [], array $headers = [], array $files = []): Response
    {
        return $this->post($uri, array_merge(['_token' => $this->csrfToken()], $data), $headers, $files);
    }

    protected function csrfToken(): string
    {
        $session = $this->session();
        $session->start();
        $token = $this->container->make(CsrfTokenManager::class)->token();
        $session->save();

        return $token;
    }

    protected function session(): Session
    {
        return $this->container->make(Session::class);
    }

    protected function send(Request $request): Response
    {
        return $this->container->make(Kernel::class)->handle($request);
    }
}
