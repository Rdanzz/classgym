<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Routing\UrlGenerator;
use App\Core\Security\ContentSecurityPolicy;
use App\Core\Security\CsrfTokenManager;
use App\Core\Session\Session;
use App\Core\Support\Config;
use App\Core\Support\Translator;

function app(?string $abstract = null): mixed
{
    $container = Application::getInstance()->container();

    return $abstract === null ? $container : $container->make($abstract);
}

function env(string $key, mixed $default = null): mixed
{
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

    if ($value === false || $value === null) {
        return $default;
    }

    return match (strtolower((string) $value)) {
        'true', '(true)' => true,
        'false', '(false)' => false,
        'null', '(null)' => null,
        'empty', '(empty)' => '',
        default => $value,
    };
}

function config(string $key, mixed $default = null): mixed
{
    return app(Config::class)->get($key, $default);
}

function e(mixed $value): string
{
    if ($value === null || is_array($value) || (is_object($value) && !$value instanceof Stringable)) {
        return '';
    }

    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

function __(string $key, array $replace = []): string
{
    return app(Translator::class)->get($key, $replace);
}

function route(string $name, array $parameters = [], bool $absolute = false): string
{
    return app(UrlGenerator::class)->route($name, $parameters, $absolute);
}

function url(string $path = '/', bool $absolute = false): string
{
    return app(UrlGenerator::class)->to($path, $absolute);
}

function asset(string $path): string
{
    return app(UrlGenerator::class)->asset($path);
}

function csrf_token(): string
{
    return app(CsrfTokenManager::class)->token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function old(string $field, mixed $default = null): mixed
{
    $oldInput = app(Session::class)->getFlash('_old_input', []);

    return is_array($oldInput) && array_key_exists($field, $oldInput) ? $oldInput[$field] : $default;
}

function errors(string $field): array
{
    $errors = app(Session::class)->getFlash('_errors', []);

    return is_array($errors) && isset($errors[$field]) ? (array) $errors[$field] : [];
}

function nonce(): string
{
    return app(ContentSecurityPolicy::class)->nonce();
}
