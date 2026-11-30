<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Routing\Router;
use App\Core\Routing\UrlGenerator;
use App\Core\Security\ContentSecurityPolicy;
use App\Core\Security\CsrfTokenManager;
use App\Core\Session\Session;
use App\Core\Support\Clock;
use App\Core\Support\Config;
use App\Core\Support\Translator;
use App\Services\Content\PublicSiteService;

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

function media_url(?string $path): ?string
{
    return $path === null || $path === '' ? null : route('media.public', ['path' => $path]);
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

function has_old_input(): bool
{
    $oldInput = app(Session::class)->getFlash('_old_input', []);

    return is_array($oldInput) && $oldInput !== [];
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

function now(): DateTimeImmutable
{
    return app(Clock::class)->now();
}

function gym_profile(): array
{
    return app(PublicSiteService::class)->profile();
}

function has_route(string $name): bool
{
    return app(Router::class)->hasNamedRoute($name);
}

function html_attributes(array $attributes): string
{
    $rendered = [];

    foreach ($attributes as $name => $value) {
        if ($value === null || $value === false || preg_match('/^[a-zA-Z_:][a-zA-Z0-9_:.-]*$/', (string) $name) !== 1) {
            continue;
        }

        $rendered[] = $value === true ? e($name) : e($name) . '="' . e($value) . '"';
    }

    return implode(' ', $rendered);
}

function class_list(array $classes): string
{
    $list = [];

    foreach ($classes as $key => $value) {
        if (is_int($key)) {
            $list[] = (string) $value;
        } elseif ($value) {
            $list[] = $key;
        }
    }

    return trim(implode(' ', array_filter($list, static fn (string $class): bool => $class !== '')));
}

function icon(string $name, string $class = 'size-5'): string
{
    if (preg_match('/^[a-z0-9-]+$/', $name) !== 1) {
        return '';
    }

    return '<svg class="' . e($class) . '" aria-hidden="true" focusable="false" fill="none" stroke="currentColor"'
        . ' stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">'
        . '<use href="' . e(asset('vendor/lucide/sprite.svg')) . '#' . $name . '"></use></svg>';
}

function format_rupiah(int|float|string|null $amount): string
{
    return 'Rp ' . number_format((float) ($amount ?? 0), 0, ',', '.');
}

function format_date(DateTimeInterface|string|null $value): string
{
    return format_with_pattern($value, 'EEEE, dd MMMM yyyy');
}

function format_short_date(DateTimeInterface|string|null $value): string
{
    return format_with_pattern($value, 'dd MMM yyyy');
}

function format_datetime(DateTimeInterface|string|null $value): string
{
    $formatted = format_with_pattern($value, 'EEEE, dd MMMM yyyy HH:mm');

    return $formatted === '' ? '' : $formatted . ' WIB';
}

function format_time(DateTimeInterface|string|null $value): string
{
    return format_with_pattern($value, 'HH:mm');
}

function format_with_pattern(DateTimeInterface|string|null $value, string $pattern): string
{
    if ($value === null || $value === '') {
        return '';
    }

    $timezone = new DateTimeZone((string) config('app.timezone', 'Asia/Jakarta'));
    $dateTime = $value instanceof DateTimeInterface ? $value : new DateTimeImmutable($value, $timezone);
    $formatter = new IntlDateFormatter('id_ID', IntlDateFormatter::NONE, IntlDateFormatter::NONE, $timezone, IntlDateFormatter::GREGORIAN, $pattern);
    $formatted = $formatter->format($dateTime);

    return is_string($formatted) ? $formatted : '';
}
