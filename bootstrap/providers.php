<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Container;
use App\Core\Database\Connection;
use App\Core\Database\Migrator;
use App\Core\Exceptions\ExceptionHandler;
use App\Core\Http\MiddlewareRegistry;
use App\Core\Http\Pipeline;
use App\Core\Http\TerminationQueue;
use App\Core\Routing\Router;
use App\Core\Routing\UrlGenerator;
use App\Core\Security\ContentSecurityPolicy;
use App\Core\Security\CsrfTokenManager;
use App\Core\Session\ArraySessionStore;
use App\Core\Session\NativeSessionStore;
use App\Core\Session\Session;
use App\Core\Session\SessionStore;
use App\Core\Support\Clock;
use App\Core\Support\Config;
use App\Core\Support\Logger;
use App\Core\Support\SystemClock;
use App\Core\Support\Translator;
use App\Core\Validation\Validator;
use App\Core\View\ViewRenderer;
use App\Services\Auth\AuthService;
use App\Services\Notification\ArrayMailTransport;
use App\Services\Notification\LogMailTransport;
use App\Services\Notification\MailTransport;
use App\Services\Notification\SmtpMailTransport;
use App\Services\Storage\StoragePathResolver;
use App\Services\System\MaintenanceState;

return static function (Container $container, Application $app): void {
    $config = $container->make(Config::class);

    $container->singleton(Clock::class, static fn (): Clock => new SystemClock(
        new DateTimeZone((string) $config->get('app.timezone')),
    ));

    $container->singleton(Logger::class, static fn (Container $c): Logger => new Logger(
        $app->basePath('storage/logs'),
        $c->make(Clock::class),
    ));

    $container->singleton(Translator::class, static fn (): Translator => new Translator(
        $app->basePath('resources/lang'),
        (string) $config->get('app.locale'),
    ));

    $container->singleton(ViewRenderer::class, static fn (): ViewRenderer => new ViewRenderer(
        $app->basePath('resources/views'),
    ));

    $container->singleton(SessionStore::class, static function () use ($config, $app): SessionStore {
        if ($config->get('session.driver') === 'array') {
            return new ArraySessionStore();
        }

        $basePath = parse_url((string) $config->get('app.url'), PHP_URL_PATH);

        return new NativeSessionStore(
            $app->basePath((string) $config->get('session.path')),
            (string) $config->get('session.cookie'),
            is_string($basePath) && $basePath !== '' ? rtrim($basePath, '/') . '/' : '/',
            (bool) $config->get('session.secure'),
            (string) $config->get('session.same_site'),
        );
    });

    $container->singleton(Session::class);
    $container->singleton(CsrfTokenManager::class);

    $container->singleton(ContentSecurityPolicy::class, static fn (): ContentSecurityPolicy => new ContentSecurityPolicy(
        (array) $config->get('security.csp.frame_sources', []),
    ));

    $container->singleton(Connection::class, static fn (): Connection => new Connection(
        (array) $config->get('database'),
    ));

    $container->singleton(Migrator::class, static fn (Container $c): Migrator => new Migrator(
        $c->make(Connection::class),
        $app->basePath('database/migrations'),
    ));

    $container->singleton(MailTransport::class, static fn (Container $c): MailTransport => match ((string) $config->get('mail.mailer')) {
        'array' => new ArrayMailTransport(),
        'log' => new LogMailTransport($app->basePath('storage/logs'), $c->make(Clock::class)),
        default => new SmtpMailTransport((array) $config->get('mail')),
    });

    $container->singleton(StoragePathResolver::class, static fn (): StoragePathResolver => new StoragePathResolver(
        $app->basePath((string) $config->get('storage.private_root')),
        $app->basePath((string) $config->get('storage.public_root')),
    ));

    $container->singleton(MaintenanceState::class, static fn (): MaintenanceState => new MaintenanceState(
        $app->basePath('storage/framework'),
        $app->basePath('storage/logs'),
    ));

    $container->singleton(TerminationQueue::class);
    $container->singleton(AuthService::class);
    $container->singleton(ExceptionHandler::class);
    $container->singleton(Pipeline::class);
    $container->singleton(Validator::class);

    $container->singleton(MiddlewareRegistry::class, static function () use ($app): MiddlewareRegistry {
        $definition = require $app->basePath('bootstrap/middleware.php');

        return new MiddlewareRegistry($definition['global'], $definition['aliases']);
    });

    $container->singleton(Router::class, static function (Container $c) use ($app): Router {
        $router = new Router($c, $c->make(MiddlewareRegistry::class), $c->make(Pipeline::class));
        $loadRoutes = static function (Router $router, string $file): void {
            require $file;
        };

        foreach (['web', 'member', 'admin'] as $routeFile) {
            $loadRoutes($router, $app->basePath('routes/' . $routeFile . '.php'));
        }

        return $router;
    });

    $container->singleton(UrlGenerator::class, static fn (Container $c): UrlGenerator => new UrlGenerator(
        $c->make(Router::class),
        (string) $config->get('app.url'),
        $app->basePath('public'),
    ));
};
