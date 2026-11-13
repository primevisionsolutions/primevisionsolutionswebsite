<?php

declare(strict_types=1);

namespace App;

use App\Container\Container;
use App\Http\Controller\Controller;
use App\Http\LegacyPage;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use RuntimeException;

/**
 * Noyau HTTP de l'application.
 *
 * Il valide la méthode, résout la route puis délègue :
 *  - à un contrôleur de la version 2 si la page figure dans config/controllers.php ;
 *  - sinon à la page historique correspondante (LegacyPage), le temps de sa migration.
 */
final class Kernel
{
    private const ALLOWED_METHODS = ['GET', 'HEAD', 'POST'];

    /**
     * @param array<string, class-string<Controller>> $controllers page => contrôleur
     */
    public function __construct(
        private readonly Container $container,
        private readonly array $controllers,
        private readonly string $pagesPath,
        private readonly string $basePath = '',
    ) {
    }

    public function container(): Container
    {
        return $this->container;
    }

    public function handle(Request $request): Response|LegacyPage
    {
        if (!in_array($request->method, self::ALLOWED_METHODS, true)) {
            return new Response('', 405, ['Allow' => implode(', ', self::ALLOWED_METHODS)]);
        }

        $route = $this->container->get(Router::class)->match($request->uri);

        if ($route->isRedirect()) {
            $qs = $request->queryString();

            return Response::redirect($this->basePath.$route->redirect.($qs !== '' ? '?'.$qs : ''), 301);
        }

        $controllerClass = $this->controllers[$route->page] ?? null;
        if ($controllerClass !== null) {
            $controller = $this->container->get($controllerClass);
            if (!$controller instanceof Controller) {
                throw new RuntimeException(sprintf('%s doit implémenter %s.', $controllerClass, Controller::class));
            }

            return $controller($request, $route);
        }

        return new LegacyPage(
            $route->page,
            $this->pagesPath.'/'.$route->page.'.php', // nom issu exclusivement de la table de routage
            $request->path(),
            $route->params,
        );
    }
}
