<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Container;
use App\Core\Exceptions\ContainerException;
use PHPUnit\Framework\TestCase;

final class ContainerTest extends TestCase
{
    public function testAutowiresConstructorDependencies(): void
    {
        $container = new Container();

        $service = $container->make(ContainerTestService::class);

        $this->assertInstanceOf(ContainerTestDependency::class, $service->dependency);
    }

    public function testSingletonReturnsSameInstance(): void
    {
        $container = new Container();
        $container->singleton(ContainerTestDependency::class);

        $this->assertSame(
            $container->make(ContainerTestDependency::class),
            $container->make(ContainerTestDependency::class),
        );
    }

    public function testBindReturnsNewInstanceEachTime(): void
    {
        $container = new Container();
        $container->bind(ContainerTestDependency::class);

        $this->assertNotSame(
            $container->make(ContainerTestDependency::class),
            $container->make(ContainerTestDependency::class),
        );
    }

    public function testBindsInterfaceToImplementation(): void
    {
        $container = new Container();
        $container->bind(ContainerTestContract::class, ContainerTestImplementation::class);

        $this->assertInstanceOf(ContainerTestImplementation::class, $container->make(ContainerTestContract::class));
    }

    public function testUsesDefaultValueForScalarParameters(): void
    {
        $container = new Container();

        $this->assertSame(10, $container->make(ContainerTestWithDefault::class)->limit);
    }

    public function testDetectsCircularDependencies(): void
    {
        $this->expectException(ContainerException::class);

        (new Container())->make(ContainerTestCircularA::class);
    }

    public function testFailsOnUnresolvableScalarParameter(): void
    {
        $this->expectException(ContainerException::class);

        (new Container())->make(ContainerTestWithoutDefault::class);
    }

    public function testFailsOnUnboundInterface(): void
    {
        $this->expectException(ContainerException::class);

        (new Container())->make(ContainerTestContract::class);
    }
}

final class ContainerTestDependency
{
}

final class ContainerTestService
{
    public function __construct(public readonly ContainerTestDependency $dependency)
    {
    }
}

interface ContainerTestContract
{
}

final class ContainerTestImplementation implements ContainerTestContract
{
}

final class ContainerTestWithDefault
{
    public function __construct(public readonly int $limit = 10)
    {
    }
}

final class ContainerTestWithoutDefault
{
    public function __construct(public readonly int $limit)
    {
    }
}

final class ContainerTestCircularA
{
    public function __construct(public readonly ContainerTestCircularB $b)
    {
    }
}

final class ContainerTestCircularB
{
    public function __construct(public readonly ContainerTestCircularA $a)
    {
    }
}
