<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Cache\FileCache;
use App\Core\Config\Config;
use App\Core\Config\EnvLoader;
use App\Core\Console\CommandInterface;
use App\Core\Console\ConsoleApplication;
use App\Core\Console\ConsoleOutput;
use App\Core\Database\Database;
use App\Core\Database\MigrateCommand;
use App\Core\Database\Migrator;
use App\Core\Error\ErrorMiddleware;
use App\Core\Http\MiddlewareInterface;
use App\Core\Http\MiddlewarePipeline;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Log\Logger;
use App\Core\Mail\MailerInterface;
use App\Core\Mail\SmtpMailer;
use App\Core\Routing\RouteCollector;
use App\Core\Routing\Router;
use App\Core\Routing\UrlGenerator;
use App\Core\Security\CsrfMiddleware;
use App\Core\Security\CsrfTokens;
use App\Core\Security\RateLimiter;
use App\Core\Security\SecurityHeadersMiddleware;
use App\Core\Session\Session;
use App\Core\Session\SessionMiddleware;
use App\Core\View\ViewFactory;
use App\Core\View\ViewHelperInterface;
use RuntimeException;

/**
 * Initialise le conteneur, les modules, les routes et exécute les requêtes HTTP ou CLI.
 */
final class Kernel
{
    private readonly Container $container;

    private readonly Config $appConfig;

    public function __construct(
        private readonly string $projectRoot,
    ) {
        (new EnvLoader())->load($this->projectRoot);
        $this->container = new Container();
        $this->appConfig = new Config($this->loadConfigFile('app.php'));

        $timezone = $this->appConfig->string('timezone', 'Europe/Paris');
        date_default_timezone_set($timezone);

        $this->registerCoreServices();
        $this->registerModules();
        $this->registerRoutingAndViews();
    }

    public function handle(Request $request): Response
    {
        $middlewares = [];
        foreach ($this->appConfig->array('middlewares') as $middlewareClass) {
            if (!is_string($middlewareClass)) {
                continue;
            }
            $instance = $this->container->get($middlewareClass);
            if (!$instance instanceof MiddlewareInterface) {
                throw new RuntimeException(sprintf('Filtre invalide : %s', $middlewareClass));
            }
            $middlewares[] = $instance;
        }

        $pipeline = new MiddlewarePipeline($middlewares);

        return $pipeline->handle($request, fn (Request $current): Response => $this->dispatch($current));
    }

    /**
     * @param list<string> $argv
     */
    public function runConsole(array $argv): int
    {
        $commands = [];
        foreach ($this->container->tagged(CommandInterface::class) as $command) {
            if ($command instanceof CommandInterface) {
                $commands[] = $command;
            }
        }

        $application = new ConsoleApplication($commands);

        return $application->run($argv, new ConsoleOutput());
    }

    private function dispatch(Request $request): Response
    {
        /** @var Router $router */
        $router = $this->container->get(Router::class);
        $match = $router->match($request->method(), $request->path());
        $route = $match['route'];

        $request = $request
            ->withAttribute('_route', $route->name)
            ->withAttribute('_route_params', $match['params'])
            ->withAttribute('_route_role', $route->role);

        [$controllerClass, $action] = $route->handler;
        $controller = $this->container->get($controllerClass);
        $response = $controller->{$action}($request, $match['params']);
        if (!$response instanceof Response) {
            throw new RuntimeException(sprintf('Le contrôleur %s::%s doit retourner une Response.', $controllerClass, $action));
        }

        return $response;
    }

    private function registerCoreServices(): void
    {
        $this->container->factory(Config::class, fn (): Config => $this->appConfig);
        $this->container->factory(Logger::class, fn (): Logger => new Logger($this->path('logs', 'var/log')));
        $this->container->factory(FileCache::class, fn (): FileCache => new FileCache($this->path('cache', 'var/cache')));
        $this->container->factory(Session::class, fn (): Session => new Session($this->path('sessions', 'var/sessions')));

        $this->registerDatabaseAndSecurity();
        $this->registerMailerAndMiddlewares();

        $this->container->tag(CommandInterface::class, MigrateCommand::class);
    }

    private function registerDatabaseAndSecurity(): void
    {
        $this->container->factory(Database::class, function (): Database {
            $db = $this->appConfig->array('db');

            return new Database(
                host: (string) ($db['host'] ?? '127.0.0.1'),
                port: (int) ($db['port'] ?? 3306),
                name: (string) ($db['name'] ?? ''),
                user: (string) ($db['user'] ?? ''),
                password: (string) ($db['password'] ?? ''),
            );
        });

        $this->container->factory(Migrator::class, function (Container $c): Migrator {
            /** @var Database $database */
            $database = $c->get(Database::class);

            return new Migrator($database, $this->path('migrations', 'migrations'));
        });

        $this->container->factory(RateLimiter::class, function (Container $c): RateLimiter {
            /** @var Database $database */
            $database = $c->get(Database::class);
            /** @var array<string, array{max: int, window: int}> $limits */
            $limits = $this->loadConfigFile('rate_limits.php');

            return new RateLimiter($database, $limits);
        });
    }

    private function registerMailerAndMiddlewares(): void
    {
        $this->container->factory(MailerInterface::class, function (Container $c): MailerInterface {
            $smtp = $this->appConfig->array('smtp');
            /** @var Logger $logger */
            $logger = $c->get(Logger::class);

            return new SmtpMailer(
                host: (string) ($smtp['host'] ?? ''),
                port: (int) ($smtp['port'] ?? 587),
                username: (string) ($smtp['user'] ?? ''),
                password: (string) ($smtp['password'] ?? ''),
                fromAddress: (string) ($smtp['from'] ?? ''),
                fromName: 'Prime Vision Solutions',
                logger: $logger,
            );
        });

        $this->container->factory(ErrorMiddleware::class, function (Container $c): ErrorMiddleware {
            /** @var Logger $logger */
            $logger = $c->get(Logger::class);

            return new ErrorMiddleware($logger, $this->appConfig->string('env', 'local'));
        });

        $this->container->factory(SecurityHeadersMiddleware::class, fn (): SecurityHeadersMiddleware => new SecurityHeadersMiddleware(
            securityConfig: $this->loadConfigFile('security.php'),
            env: $this->appConfig->string('env', 'local'),
        ));

        $this->container->factory(SessionMiddleware::class, function (Container $c): SessionMiddleware {
            /** @var Session $session */
            $session = $c->get(Session::class);

            return new SessionMiddleware($session);
        });

        $this->container->factory(CsrfMiddleware::class, function (Container $c): CsrfMiddleware {
            /** @var CsrfTokens $tokens */
            $tokens = $c->get(CsrfTokens::class);

            return new CsrfMiddleware($tokens);
        });
    }

    private function registerModules(): void
    {
        $collector = new RouteCollector();
        $this->container->factory(RouteCollector::class, static fn (): RouteCollector => $collector);

        $modules = $this->loadConfigFile('modules.php');
        foreach ($modules as $moduleClass) {
            if (!is_string($moduleClass)) {
                continue;
            }
            $module = $this->container->get($moduleClass);
            if (!$module instanceof ModuleInterface) {
                throw new RuntimeException(sprintf('Module invalide : %s', $moduleClass));
            }
            $module->register($this->container);
            $module->routes($collector);
        }
    }

    private function registerRoutingAndViews(): void
    {
        $this->container->factory(Router::class, function (Container $c): Router {
            /** @var RouteCollector $collector */
            $collector = $c->get(RouteCollector::class);

            return new Router($collector->all());
        });

        $this->container->factory(UrlGenerator::class, function (Container $c): UrlGenerator {
            /** @var RouteCollector $collector */
            $collector = $c->get(RouteCollector::class);

            return new UrlGenerator($collector->all(), $this->appConfig->string('url', 'http://localhost'));
        });

        $this->container->factory(ViewFactory::class, function (Container $c): ViewFactory {
            /** @var UrlGenerator $urls */
            $urls = $c->get(UrlGenerator::class);
            /** @var CsrfTokens $csrf */
            $csrf = $c->get(CsrfTokens::class);
            $providers = [];
            foreach ($c->tagged(ViewHelperInterface::class) as $provider) {
                if ($provider instanceof ViewHelperInterface) {
                    $providers[] = $provider;
                }
            }

            return new ViewFactory(
                templatesDir: $this->path('templates', 'templates'),
                urls: $urls,
                csrfTokens: $csrf,
                env: $this->appConfig->string('env', 'local'),
                release: $this->appConfig->string('release', 'dev'),
                helperProviders: $providers,
            );
        });
    }

    /**
     * @return array<mixed>
     */
    private function loadConfigFile(string $filename): array
    {
        $path = rtrim($this->projectRoot, '/\\') . '/config/' . $filename;
        if (!is_file($path)) {
            throw new RuntimeException(sprintf('Fichier de configuration manquant : config/%s', $filename));
        }

        $data = require $path;
        if (!is_array($data)) {
            throw new RuntimeException(sprintf('config/%s doit retourner un tableau.', $filename));
        }

        return $data;
    }

    private function path(string $key, string $defaultRelative): string
    {
        $paths = $this->appConfig->array('paths');
        $relative = (string) ($paths[$key] ?? $defaultRelative);

        return rtrim($this->projectRoot, '/\\') . '/' . ltrim($relative, '/\\');
    }
}
