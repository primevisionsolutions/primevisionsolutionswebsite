<?php

declare(strict_types=1);

namespace App\Tests\Unit\Http;

use App\Container\Container;
use App\Http\Controller\Controller;
use App\Http\LegacyPage;
use App\Http\Request;
use App\Http\Response;
use App\Http\RouteMatch;
use App\Http\Router;
use App\Kernel;
use PHPUnit\Framework\TestCase;

final class KernelTest extends TestCase
{
    private function kernel(): Kernel
    {
        $container = new Container();
        $container->set(Router::class, static fn (): Router => new Router(['/' => 'index', '/api' => 'api'], []));
        $container->set(FakeController::class, static fn (): FakeController => new FakeController());

        return new Kernel($container, ['api' => FakeController::class], '/pages');
    }

    public function testRejectsUnsupportedMethod(): void
    {
        $response = $this->kernel()->handle(new Request('DELETE', '/'));

        self::assertInstanceOf(Response::class, $response);
        self::assertSame(405, $response->status());
        self::assertSame('GET, HEAD, POST', $response->headers()['Allow']);
    }

    public function testRedirectKeepsQueryString(): void
    {
        $response = $this->kernel()->handle(new Request('GET', '/index.php?lang=en', server: ['QUERY_STRING' => 'lang=en']));

        self::assertInstanceOf(Response::class, $response);
        self::assertSame(301, $response->status());
        self::assertSame('/?lang=en', $response->headers()['Location']);
    }

    public function testDispatchesMigratedPageToController(): void
    {
        $response = $this->kernel()->handle(new Request('POST', '/api'));

        self::assertInstanceOf(Response::class, $response);
        self::assertSame('api', $response->body());
    }

    public function testFallsBackToLegacyPage(): void
    {
        $page = $this->kernel()->handle(new Request('GET', '/'));

        self::assertInstanceOf(LegacyPage::class, $page);
        self::assertSame('/pages/index.php', $page->file);
    }
}

final class FakeController implements Controller
{
    public function __invoke(Request $request, RouteMatch $route): Response
    {
        return new Response($route->page);
    }
}
