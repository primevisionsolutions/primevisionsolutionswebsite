<?php

declare(strict_types=1);

namespace App\Tests\Unit\Container;

use App\Container\Container;
use App\Container\NotFoundException;
use PHPUnit\Framework\TestCase;
use stdClass;

final class ContainerTest extends TestCase
{
    public function testBuildsServiceOnceAndReusesIt(): void
    {
        $container = new Container();
        $calls = 0;
        $container->set('svc', static function () use (&$calls): stdClass {
            $calls++;

            return new stdClass();
        });

        self::assertSame($container->get('svc'), $container->get('svc'));
        self::assertSame(1, $calls);
    }

    public function testFactoryReceivesContainerForDependencies(): void
    {
        $container = new Container();
        $container->set('dep', static fn (): string => 'valeur');
        $container->set('svc', static fn (Container $c): string => 'avec '.$c->get('dep'));

        self::assertSame('avec valeur', $container->get('svc'));
    }

    public function testUnknownServiceThrows(): void
    {
        $this->expectException(NotFoundException::class);
        (new Container())->get('absent');
    }
}
