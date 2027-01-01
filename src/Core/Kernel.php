<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Config\Config;
use App\Core\Config\EnvLoader;
use App\Core\Console\CommandInterface;
use App\Core\Console\ConsoleApplication;
use App\Core\Console\ConsoleOutput;
use App\Core\Http\MiddlewareInterface;
use App\Core\Http\MiddlewarePipeline;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Routing\RouteCollector;
use App\Core\Routing\Router;
use App\Core\Security\CsrfMiddleware;
use Closure;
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

        $services = new CoreServices(
            projectRoot: $this->projectRoot,
            appConfig: $this->appConfig,
            loadConfig: fn (string $filename): array => $this->loadConfigFile($filename),
        );
        $services->register($this->container);
        $this->registerModules();
        $services->registerRoutingAndViews($this->container);
    }

    public function handle(Request $request): Response
    {
        $pipeline = new MiddlewarePipeline($this->buildMiddlewares());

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

    /**
     * Construit la liste des filtres et place le routage avant les droits d'accès et le CSRF.
     *
     * @return list<MiddlewareInterface>
     */
    private function buildMiddlewares(): array
    {
        $middlewares = [];
        $routingInserted = false;
        $routingMiddleware = $this->createRoutingMiddleware();

        foreach ($this->appConfig->array('middlewares') as $middlewareClass) {
            if (!is_string($middlewareClass)) {
                continue;
            }
            if (!$routingInserted && $this->isPostRoutingMiddleware($middlewareClass)) {
                $middlewares[] = $routingMiddleware;
                $routingInserted = true;
            }
            $instance = $this->container->get($middlewareClass);
            if (!$instance instanceof MiddlewareInterface) {
                throw new RuntimeException(sprintf('Filtre invalide : %s', $middlewareClass));
            }
            $middlewares[] = $instance;
        }

        if (!$routingInserted) {
            $middlewares[] = $routingMiddleware;
        }

        return $middlewares;
    }

    private function isPostRoutingMiddleware(string $middlewareClass): bool
    {
        return $middlewareClass === CsrfMiddleware::class
            || str_ends_with($middlewareClass, '\\AccessMiddleware');
    }

    private function createRoutingMiddleware(): MiddlewareInterface
    {
        /** @var Router $router */
        $router = $this->container->get(Router::class);

        return new class ($router) implements MiddlewareInterface {
            public function __construct(
                private readonly Router $router,
            ) {
            }

            public function process(Request $request, Closure $next): Response
            {
                $match = $this->router->match($request->method(), $request->path());
                $route = $match['route'];

                $request = $request
                    ->withAttribute('_route', $route->name)
                    ->withAttribute('_route_params', $match['params'])
                    ->withAttribute('_route_role', $route->role)
                    ->withAttribute('_route_handler', $route->handler);

                return $next($request);
            }
        };
    }

    private function dispatch(Request $request): Response
    {
        $handler = $request->attribute('_route_handler');
        if (!is_array($handler) || count($handler) !== 2 || !is_string($handler[0] ?? null) || !is_string($handler[1] ?? null)) {
            throw new RuntimeException('Aucune route résolue avant l\'appel au contrôleur.');
        }

        /** @var array<string, string> $params */
        $params = $request->attribute('_route_params', []);
        [$controllerClass, $action] = $handler;
        $controller = $this->container->get($controllerClass);
        $response = $controller->{$action}($request, $params);
        if (!$response instanceof Response) {
            throw new RuntimeException(sprintf('Le contrôleur %s::%s doit retourner une Response.', $controllerClass, $action));
        }

        return $response;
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
}
