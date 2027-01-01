<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core;

use App\Core\Http\HttpException;
use App\Core\Routing\Route;
use App\Core\Routing\Router;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie la résolution des routes statiques/dynamiques, priorités, 404 et 405.
 */
final class RouterTest extends TestCase
{
    public function testStaticDynamicPriorityAndHeadFallback(): void
    {
        $router = new Router([
            new Route('blog_show', ['GET'], '/blog/{slug}', [\stdClass::class, 'show'], null, 0),
            new Route('blog_special', ['GET'], '/blog/special', [\stdClass::class, 'special'], null, 10),
            new Route('home', ['GET'], '/', [\stdClass::class, 'home'], null, 0),
            new Route('submit', ['POST'], '/contact', [\stdClass::class, 'submit'], null, 0),
        ]);

        self::assertSame('home', $router->match('GET', '/')['route']->name);
        self::assertSame('home', $router->match('HEAD', '/')['route']->name);
        self::assertSame('blog_special', $router->match('GET', '/blog/special/')['route']->name);

        $match = $router->match('GET', '/blog/mon-article');
        self::assertSame('blog_show', $match['route']->name);
        self::assertSame(['slug' => 'mon-article'], $match['params']);
    }

    public function testMethodNotAllowedReturns405WithAllowHeader(): void
    {
        $router = new Router([
            new Route('submit', ['POST'], '/contact', [\stdClass::class, 'submit'], null, 0),
        ]);

        try {
            $router->match('GET', '/contact');
            self::fail('Attendait une HttpException 405.');
        } catch (HttpException $e) {
            self::assertSame(405, $e->statusCode());
            self::assertSame('POST', $e->headers()['Allow'] ?? null);
        }
    }

    public function testUnknownPathReturns404(): void
    {
        $router = new Router([
            new Route('home', ['GET'], '/', [\stdClass::class, 'home'], null, 0),
        ]);

        try {
            $router->match('GET', '/n-existe-pas');
            self::fail('Attendait une HttpException 404.');
        } catch (HttpException $e) {
            self::assertSame(404, $e->statusCode());
        }
    }
}
