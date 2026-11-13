<?php

declare(strict_types=1);

namespace App\Tests\Unit\Http;

use App\Http\Router;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router = new Router(
            ['/' => 'index', '/services' => 'services', '/contact' => 'contact'],
            ['web' => 'creation-site-web', 'ai' => 'chatbot-ia-et-automatisation'],
        );
    }

    /**
     * @param array<string, string> $params
     */
    #[DataProvider('pages')]
    public function testResolvesPages(string $uri, string $page, array $params): void
    {
        $match = $this->router->match($uri);

        self::assertFalse($match->isRedirect());
        self::assertSame($page, $match->page);
        self::assertSame($params, $match->params);
    }

    /** @return iterable<string, array{string, string, array<string, string>}> */
    public static function pages(): iterable
    {
        yield 'accueil' => ['/', 'index', []];
        yield 'route statique avec requête' => ['/services?lang=en', 'services', []];
        yield 'service par slug' => ['/creation-site-web', 'service', ['s' => 'web']];
        yield 'article' => ['/blog/prix-site-internet', 'article', ['a' => 'prix-site-internet']];
        yield 'membre équipe' => ['/equipe/jane-doe', 'equipe', ['m' => 'jane-doe']];
        yield 'réalisation' => ['/realisations/mon-projet', 'realisation', ['r' => 'mon-projet']];
        yield 'offre emploi' => ['/carrieres/dev-php', 'carriere', ['j' => 'dev-php']];
        yield 'page libre' => ['/mentions', 'page', ['p' => 'mentions']];
        yield 'chemin invalide' => ['/a/../b', '404', []];
        yield 'caractères interdits' => ['/<script>', '404', []];
        yield 'préfixe inconnu' => ['/inconnu/slug', '404', []];
        yield 'slug en majuscules refusé' => ['/blog/Majuscule', '404', []];
    }

    #[DataProvider('redirects')]
    public function testRedirects(string $uri, string $target): void
    {
        $match = $this->router->match($uri);

        self::assertTrue($match->isRedirect());
        self::assertSame($target, $match->redirect);
    }

    /** @return iterable<string, array{string, string}> */
    public static function redirects(): iterable
    {
        yield 'index.php' => ['/index.php', '/'];
        yield 'slash final' => ['/services/', '/services'];
        yield 'ancienne URL carrière' => ['/carriere', '/carrieres'];
        yield 'admin' => ['/admin', '/admin/index.php'];
    }

    public function testStripsBasePath(): void
    {
        $router = new Router(['/services' => 'services'], [], '/site');

        self::assertSame('services', $router->match('/site/services')->page);
    }
}
