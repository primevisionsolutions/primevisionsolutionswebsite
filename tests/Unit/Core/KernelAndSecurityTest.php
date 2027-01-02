<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core;

use App\Core\Config\Config;
use App\Core\Console\CommandInterface;
use App\Core\Console\ConsoleApplication;
use App\Core\Console\ConsoleOutput;
use App\Core\Container;
use App\Core\CoreServices;
use App\Core\Database\Database;
use App\Core\Database\MigrateCommand;
use App\Core\Database\Migrator;
use App\Core\Error\ErrorMiddleware;
use App\Core\Error\ErrorPageInterface;
use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Kernel;
use App\Core\Log\Logger;
use App\Core\Routing\Route;
use App\Core\Routing\RouteCollector;
use App\Core\Routing\Router;
use App\Core\Routing\UrlGenerator;
use App\Core\Security\CsrfMiddleware;
use App\Core\Security\CsrfTokens;
use App\Core\Security\HtmlSanitizer;
use App\Core\Security\SafeUrl;
use App\Core\Security\SecurityHeadersMiddleware;
use App\Core\Session\Session;
use App\Core\View\ViewFactory;
use App\Tests\Support\Fakes;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;

final class KernelAndSecurityTest extends TestCase
{
    private string $dir = '';

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/pv-kernel-' . bin2hex(random_bytes(5));
        mkdir($this->dir . '/config', 0777, true);
        mkdir($this->dir . '/templates');
        mkdir($this->dir . '/migrations');
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        Fakes::reset();
        foreach (glob($this->dir . '/*/*') ?: [] as $path) {
            is_dir($path) ? @rmdir($path) : @unlink($path);
        }
        foreach (glob($this->dir . '/*') ?: [] as $path) {
            @rmdir($path);
        }
        @rmdir($this->dir);
        $_SESSION = [];
    }

    private function message(callable $call): string
    {
        try {
            $call();
        } catch (Throwable $exception) {
            return $exception->getMessage();
        }

        return '';
    }

    private function config(string $name, string $php): void
    {
        file_put_contents($this->dir . '/config/' . $name . '.php', "<?php\n" . $php);
        if (function_exists('opcache_invalidate')) {
            opcache_invalidate($this->dir . '/config/' . $name . '.php', true);
        }
    }

    public function testKernelRejectsBrokenConfiguration(): void
    {
        $boot = fn (): string => $this->message(fn () => new Kernel($this->dir));

        self::assertStringContainsString('manquant', $boot());
        $this->config('app', 'return 5;');
        self::assertStringContainsString('tableau', $boot());
        $this->config('app', "return ['env' => 'local'];");
        $this->config('modules', 'return [5, \\stdClass::class];');
        self::assertStringContainsString('Module invalide', $boot());
    }

    public function testKernelMiddlewaresAndControllers(): void
    {
        $this->config('app', "return ['env' => 'local', 'middlewares' => [5, \\stdClass::class]];");
        $this->config('modules', 'return [];');
        $kernel = new Kernel($this->dir);
        self::assertStringContainsString('Filtre invalide', $this->message(fn () => $kernel->handle(new Request('GET', '/'))));

        $this->config('app', "return ['env' => 'local', 'middlewares' => []];");
        $this->config('modules', 'return [\\' . BrokenModule::class . '::class];');
        $kernel = new Kernel($this->dir);
        self::assertStringContainsString('doit retourner une Response', $this->message(fn () => $kernel->handle(new Request('GET', '/casse'))));
        ob_start();
        self::assertSame(0, $kernel->runConsole(['console']));
        ob_end_clean();

        $dispatch = new \ReflectionMethod($kernel, 'dispatch');
        self::assertStringContainsString('Aucune route', $this->message(fn () => $dispatch->invoke($kernel, new Request('GET', '/'))));
    }

    public function testProductionRequiresItsSecrets(): void
    {
        $services = new CoreServices($this->dir, new Config(['env' => 'production']), static fn (): array => []);
        $log = ini_set('error_log', $this->dir . '/php.log');
        self::assertStringContainsString('APP_SECRET', $this->message(fn () => $services->register(new Container())));
        ini_set('error_log', (string) $log);

        $complete = new Config(['env' => 'production', 'secret' => 's', 'url' => 'u', 'db' => ['name' => 'n', 'user' => 'u']]);
        $container = new Container();
        (new CoreServices($this->dir, $complete, static fn (): array => []))->register($container);
        self::assertInstanceOf(Logger::class, $container->get(Logger::class));
    }

    public function testTheErrorPageIsBuiltByTheContainer(): void
    {
        $container = new Container();
        (new CoreServices($this->dir, new Config(['env' => 'production', 'secret' => 's', 'url' => 'u', 'db' => ['name' => 'n', 'user' => 'u']]), static fn (): array => []))->register($container);
        $page = new class () implements ErrorPageInterface {
            public function render(Request $request, int $status): string
            {
                return 'composée';
            }
        };
        $container->factory(ErrorPageInterface::class, static fn (): ErrorPageInterface => $page);

        $response = $container->get(ErrorMiddleware::class)->process(new Request('GET', '/x'), static fn () => throw new HttpException(404));

        self::assertSame('composée', $response->content());
    }

    public function testContainerErrors(): void
    {
        $container = new Container();
        $container->factory(Route::class, static fn (): object => new \stdClass());
        self::assertStringContainsString('incompatible', $this->message(fn () => $container->get(Route::class)));
        $container->factory('chiffre', static fn (): int => 5);
        self::assertStringContainsString('objet', $this->message(fn () => $container->get('chiffre')));
        self::assertStringContainsString('introuvable', $this->message(fn () => $container->get('Absente')));
        self::assertStringContainsString('instanciable', $this->message(fn () => $container->get(AbstractThing::class)));
        self::assertNull($container->get(NullableThing::class)->value);
        self::assertStringContainsString('résoudre', $this->message(fn () => $container->get(NeedsScalar::class)));
    }

    public function testRoutingAndUrls(): void
    {
        $route = new Route('r', ['GET'], '/a/{id}', ['X', 'y']);
        $urls = new UrlGenerator([$route], 'https://exemple.fr/');
        self::assertStringContainsString('Route inconnue', $this->message(fn () => $urls->path('z')));
        self::assertStringContainsString('manquant', $this->message(fn () => $urls->path('r')));
        self::assertSame('/a/1?p=2', $urls->path('r', ['id' => 1, 'p' => 2]));
        self::assertSame('https://exemple.fr/a/1', $urls->absolute('r', ['id' => 1]));

        Fakes::set('preg_match_all', static fn (): bool => false);
        self::assertInstanceOf(HttpException::class, $this->caught(fn () => (new Router([$route]))->match('GET', '/a/1')));
        Fakes::reset();

        $collector = new RouteCollector();
        self::assertStringContainsString('rôle', $this->message(fn () => $collector->add('a', ['GET'], '/admin/x', ['X', 'y'])));
        $this->expectException(InvalidArgumentException::class);
        $urls->path('z');
    }

    private function caught(callable $call): ?Throwable
    {
        try {
            $call();
        } catch (Throwable $exception) {
            return $exception;
        }

        return null;
    }

    public function testErrorMiddleware(): void
    {
        $logger = new Logger($this->dir . '/log');
        $page = new class () implements ErrorPageInterface {
            public bool $fails = false;

            public function render(Request $request, int $status): string
            {
                if ($this->fails) {
                    throw new RuntimeException('gabarit absent');
                }

                return 'page ' . $status;
            }
        };
        $middleware = fn (string $env): ErrorMiddleware => new ErrorMiddleware($logger, $env, static fn (): ErrorPageInterface => $page);
        $run = fn (string $env, Throwable $e, Request $r = new Request('GET', '/x')): Response => $middleware($env)->process($r, static fn () => throw $e);

        self::assertSame('page 404', $run('production', new HttpException(404))->content());
        self::assertSame('page 503', $run('production', new HttpException(503))->content());
        self::assertSame('Accès refusé.', $run('production', new HttpException(403))->content());
        self::assertSame('Erreur 405', $run('local', new HttpException(405, '', ['Allow' => 'GET']))->content());
        self::assertSame('GET', $run('production', new HttpException(405, '', ['Allow' => 'GET']))->headers()['Allow']);
        self::assertSame('Détail', $run('local', new HttpException(400, 'Détail'))->content());
        self::assertSame('Une erreur interne est survenue.', $run('production', new HttpException(418))->content());
        self::assertStringContainsString('boum', $run('local', new RuntimeException('boum'))->content());
        self::assertSame('page 500', $run('production', new RuntimeException('boum'))->content());

        foreach ([new Request('POST', '/x'), new Request('GET', '/admin/x'), new Request('GET', '/x', headers: ['Accept' => 'application/json'])] as $request) {
            self::assertSame('Page introuvable.', $run('production', new HttpException(404), $request)->content());
        }
        $page->fails = true;
        self::assertSame('Page introuvable.', $run('production', new HttpException(404))->content());
    }

    public function testViews(): void
    {
        file_put_contents($this->dir . '/templates/double.html.php', '<?php $v->start("a"); $v->start("b"); ?>');
        file_put_contents($this->dir . '/templates/stop.html.php', '<?php $v->stop(); ?>');
        file_put_contents($this->dir . '/templates/inconnu.html.php', '<?php $v->rien(); ?>');
        file_put_contents($this->dir . '/templates/ok.html.php', '<?= $v->asset("a.css") ?>|<?= $v->attr("\"") ?>|<?= $v->nonce() ?>|<?= $v->csrf("f") ?>');
        $session = new Session($this->dir . '/sessions');
        $views = new ViewFactory($this->dir . '/templates', new UrlGenerator([]), new CsrfTokens($session), 'production', 'v1!', []);
        $view = fn () => $views->create(new Request('GET', '/'));

        self::assertStringContainsString('/assets/vv1/a.css', $view()->render('ok'));
        self::assertStringContainsString('déjà ouverte', $this->message(fn () => $view()->render('double')));
        self::assertStringContainsString('Aucune zone', $this->message(fn () => $view()->render('stop')));
        self::assertStringContainsString('inconnue', $this->message(fn () => $view()->render('inconnu')));
        self::assertStringContainsString('introuvable', $this->message(fn () => $view()->render('absent')));
    }

    public function testCsrf(): void
    {
        $session = new Session($this->dir . '/sessions');
        $tokens = new CsrfTokens($session);
        self::assertFalse($tokens->verifyAny(''));
        $session->set('_csrf_tokens', 'abîmé');
        self::assertFalse($tokens->verifyAny('x'));
        $token = $tokens->token('f');
        self::assertTrue($tokens->verifyAny($token));
        self::assertFalse($tokens->verify('autre', $token));

        $middleware = new CsrfMiddleware($tokens);
        $next = static fn (): Response => Response::html('ok');
        $post = static fn (array $headers, string $body = ''): Request => new Request('POST', '/x', headers: $headers, body: $body);
        self::assertSame('ok', $middleware->process($post(['X-CSRF-Token' => ' ' . $token]), $next)->content());
        self::assertSame('ok', $middleware->process($post(['Content-Type' => 'application/json'], (string) json_encode(['_token' => $token])), $next)->content());
    }

    public function testUrlsAndHtmlSanitizing(): void
    {
        foreach ([null, '', "a\\b", 'relatif', 'javascript:x', 'https:/a', 'https:///x'] as $raw) {
            self::assertNull(SafeUrl::sanitize($raw));
        }
        self::assertNull(SafeUrl::sanitize('#', true));
        self::assertSame('#a', SafeUrl::sanitize('#a', true));
        foreach (['', "a\nb", 'pas une url', 'https://u:p@a.fr', 'http://a.fr'] as $raw) {
            self::assertFalse(SafeUrl::isHttps($raw));
        }

        $sanitizer = new HtmlSanitizer();
        self::assertSame('', $sanitizer->sanitize('   '));
        self::assertSame('<p>a<br>b</p>', $sanitizer->sanitize('<p>a<br>b</p><p> </p><!-- c --><script>x</script>'));
        self::assertSame('', $sanitizer->sanitize('<a></a>'));
    }

    public function testSecurityHeaders(): void
    {
        $next = static fn (): Response => Response::html('ok');
        $headers = static fn (array $config, string $env): array => (new SecurityHeadersMiddleware($config, $env))
            ->process(new Request('GET', '/', isHttps: true), $next)->headers();

        $full = $headers(['hsts' => true, 'csp' => ['upgrade-insecure-requests' => [], 'script-src' => ["'self'"], 'x' => 'pas une liste']], 'production');
        self::assertStringContainsString('max-age', $full['Strict-Transport-Security']);
        self::assertStringContainsString('upgrade-insecure-requests', $full['Content-Security-Policy']);
        $local = $headers(['csp' => ['upgrade-insecure-requests' => [], 'default-src' => ["'self'"]]], 'local');
        self::assertStringNotContainsString('upgrade', $local['Content-Security-Policy']);
        self::assertArrayNotHasKey('Content-Security-Policy', $headers([], 'local'));
    }

    public function testConsoleAndMigrations(): void
    {
        $command = new class () implements CommandInterface {
            public function name(): string
            {
                return 'x:y';
            }

            public function description(): string
            {
                return 'test';
            }

            public function run(array $arguments, ConsoleOutput $output): int
            {
                return count($arguments);
            }
        };
        $console = new ConsoleApplication([$command]);
        ob_start();
        self::assertSame(0, $console->run(['c', 'list'], new ConsoleOutput()));
        self::assertSame(1, $console->run(['c', 'absente'], new ConsoleOutput()));
        self::assertSame(2, $console->run(['c', 'x:y', 'a', 'b'], new ConsoleOutput()));
        ob_end_clean();

        $database = new Database(
            (string) $_SERVER['DB_HOST'],
            (int) $_SERVER['DB_PORT'],
            (string) $_SERVER['DB_NAME'],
            (string) $_SERVER['DB_USER'],
            (string) $_SERVER['DB_PASSWORD'],
        );
        self::assertStringContainsString('incomplète', $this->message(fn () => (new Database('', 0, '', '', ''))->fetchOne('SELECT 1')));

        $migrate = new MigrateCommand(new Migrator($database, $this->dir . '/migrations'));
        self::assertSame('migrate', $migrate->name());
        self::assertNotSame('', $migrate->description());
        ob_start();
        self::assertSame(0, $migrate->run([], new ConsoleOutput()));
        file_put_contents($this->dir . '/migrations/9999_test_vide.php', "<?php return ['', 5];");
        self::assertSame(0, $migrate->run([], new ConsoleOutput()));
        file_put_contents($this->dir . '/migrations/9998_test_faux.php', "<?php return 5;");
        try {
            self::assertStringContainsString('tableau SQL', $this->message(fn () => $migrate->run([], new ConsoleOutput())));
        } finally {
            ob_end_clean();
            $database->execute("DELETE FROM schema_migration WHERE version LIKE '999%'");
        }
    }

    public function testSessionLifecycle(): void
    {
        $session = new Session($this->dir . '/sessions');
        $session->destroy();
        self::assertNull($session->get('absent'));
    }
}

abstract class AbstractThing
{
}

final class NullableThing
{
    public function __construct(public readonly ?int $value)
    {
    }
}

final class NeedsScalar
{
    public function __construct(public readonly int $value)
    {
    }
}

final class BrokenController
{
    public function run(): string
    {
        return 'pas une réponse';
    }
}

final class BrokenModule implements \App\Core\ModuleInterface
{
    public function register(Container $container): void
    {
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('casse', ['GET'], '/casse', [BrokenController::class, 'run']);
    }
}
