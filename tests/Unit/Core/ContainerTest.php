<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core;

use App\Core\Container;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Vérifie bind, factory, tag, autowiring et la détection des dépendances invalides dans Container.
 */
final class ContainerTest extends TestCase
{
    public function testBindFactoryTagAndSingletonInstance(): void
    {
        $container = new Container();
        $container->bind(\Stringable::class, \DateTimeImmutable::class);
        $container->factory('custom', static fn (): \stdClass => new \stdClass());
        $container->tag('items', \stdClass::class);

        $first = $container->get('custom');
        $second = $container->get('custom');
        self::assertSame($first, $second, 'Container doit retourner la même instance.');
        self::assertCount(1, $container->tagged('items'));
    }

    public function testAutowiringResolvesTypedConstructor(): void
    {
        $container = new Container();
        $instance = $container->get(SampleConsumer::class);
        self::assertInstanceOf(SampleConsumer::class, $instance);
        self::assertInstanceOf(SampleDependency::class, $instance->dep);
    }

    public function testCircularDependencyThrowsRuntimeException(): void
    {
        $container = new Container();
        $container->factory('a', static fn (Container $c): object => $c->get('b'));
        $container->factory('b', static fn (Container $c): object => $c->get('a'));

        $this->expectException(RuntimeException::class);
        $container->get('a');
    }

    public function testMissingClassThrowsRuntimeException(): void
    {
        $container = new Container();
        $this->expectException(RuntimeException::class);
        $container->get('App\\Tests\\Inexistant');
    }
}

final class SampleDependency
{
}

final class SampleConsumer
{
    public function __construct(public readonly SampleDependency $dep)
    {
    }
}
