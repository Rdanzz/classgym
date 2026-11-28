<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Application;
use App\Core\Container;
use App\Core\Support\Clock;
use App\Core\Support\FrozenClock;
use App\Core\Support\Logger;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected Application $app;

    protected Container $container;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app = Application::create(dirname(__DIR__, 2));
        $this->container = $this->app->container();
        $this->container->instance(Logger::class, new Logger(
            sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hihugym-test-logs',
            $this->container->make(Clock::class),
        ));
    }

    protected function freezeTime(string $dateTime): FrozenClock
    {
        $clock = new FrozenClock(new DateTimeImmutable($dateTime, new DateTimeZone('Asia/Jakarta')));
        $this->container->instance(Clock::class, $clock);

        return $clock;
    }
}
