<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\ErrorHandling;
use App\Core\Http\Kernel;
use App\Core\Http\Request;
use App\Core\Http\TerminationQueue;
use App\Core\Routing\UrlGenerator;
use App\Core\Support\Config;
use Dotenv\Dotenv;
use RuntimeException;

final class Application
{
    private static ?self $instance = null;

    private Container $container;

    private Config $config;

    private function __construct(private readonly string $basePath)
    {
    }

    public static function create(string $basePath): self
    {
        $application = new self(rtrim($basePath, '/\\'));
        self::$instance = $application;
        $application->bootstrap();

        return $application;
    }

    public static function getInstance(): self
    {
        return self::$instance ?? throw new RuntimeException('The application has not been created.');
    }

    public function container(): Container
    {
        return $this->container;
    }

    public function config(): Config
    {
        return $this->config;
    }

    public function basePath(string $path = ''): string
    {
        if ($path === '') {
            return $this->basePath;
        }

        return $this->basePath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($path, '/\\'));
    }

    public function environment(): string
    {
        return (string) $this->config->get('app.env', 'production');
    }

    public function isProduction(): bool
    {
        return $this->environment() === 'production';
    }

    public function handleHttpRequest(): void
    {
        $request = Request::fromGlobals(
            $this->container->make(UrlGenerator::class)->basePath(),
            (array) $this->config->get('security.trusted_proxies', []),
        );

        $this->container->make(Kernel::class)->handle($request)->send();

        $queue = $this->container->make(TerminationQueue::class);

        if ($queue->isEmpty()) {
            return;
        }

        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }

        $queue->run();
    }

    private function bootstrap(): void
    {
        $this->loadEnvironment();

        $this->container = new Container();
        $this->container->instance(self::class, $this);
        $this->container->instance(Container::class, $this->container);

        $this->config = Config::loadFrom($this->basePath('config'));
        $this->container->instance(Config::class, $this->config);

        date_default_timezone_set((string) $this->config->get('app.timezone', 'Asia/Jakarta'));
        mb_internal_encoding('UTF-8');

        if ($this->environment() !== 'testing') {
            (new ErrorHandling($this->container, $this->shouldDisplayErrors()))->register();
        }

        $this->guardAgainstDebugInProduction();

        $register = require $this->basePath('bootstrap/providers.php');
        $register($this->container, $this);
    }

    private function loadEnvironment(): void
    {
        $file = self::processEnvironment() === 'testing' ? '.env.testing' : '.env';

        Dotenv::createImmutable($this->basePath, $file)->safeLoad();
    }

    private static function processEnvironment(): ?string
    {
        $value = $_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? getenv('APP_ENV');

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function shouldDisplayErrors(): bool
    {
        return $this->environment() === 'local' && $this->config->get('app.debug') === true;
    }

    private function guardAgainstDebugInProduction(): void
    {
        if ($this->isProduction() && $this->config->get('app.debug') === true) {
            throw new RuntimeException('APP_DEBUG must be disabled when APP_ENV is production.');
        }
    }
}
