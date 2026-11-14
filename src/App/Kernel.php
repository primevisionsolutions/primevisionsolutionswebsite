<?php

declare(strict_types=1);

namespace App;

use App\Container\Container;
use App\Http\Controller\Controller;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use RuntimeException;

/**
 * Noyau HTTP de l'application.
 *
 * Il valide la méthode, résout la route puis délègue au contrôleur déclaré pour la page dans
 * config/controllers.php, ou au contrôleur de pages de contenu par défaut.
 */
final class Kernel
{
    private const ALLOWED_METHODS = ['GET', 'HEAD', 'POST'];

    /**
     * @param array<string, string> $controllers page => identifiant du contrôleur dans le conteneur
     */
    public function __construct(
        private readonly Container $container,
        private readonly array $controllers,
        private readonly string $defaultController,
        private readonly string $basePath = '',
    ) {}

    public function container(): Container
    {
        return $this->container;
    }

    public function handle(Request $request): Response
    {
        if (!in_array($request->method, self::ALLOWED_METHODS, true)) {
            return new Response('', 405, ['Allow' => implode(', ', self::ALLOWED_METHODS)]);
        }

        $route = $this->container->get(Router::class)->match($request->uri);

        if ($route->isRedirect()) {
            $qs = $request->queryString();

            return Response::redirect($this->basePath.$route->redirect.($qs !== '' ? '?'.$qs : ''), 301);
        }

        $controllerId = $this->controllers[$route->page] ?? $this->defaultController;
        $controller = $this->container->get($controllerId);
        if (!$controller instanceof Controller) {
            throw new RuntimeException(sprintf('%s doit implémenter %s.', $controllerId, Controller::class));
        }

        return $controller($request, $route);
    }
}
