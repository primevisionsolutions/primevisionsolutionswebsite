<?php

declare(strict_types=1);

namespace App\View;

use App\Http\Cache\PageCache;
use App\Http\Request;
use App\Http\Response;
use App\Http\RouteMatch;

/**
 * Transforme une vue de page en réponse HTTP : rendu de resources/views/pages/<page>.php puis mise en cache
 * (ou « no-store ») selon les règles de PageCache. Utilisé par tous les contrôleurs qui affichent une page.
 */
final class PageResponder
{
    public function __construct(
        private readonly PageCache $cache,
        private readonly ViewRenderer $views,
    ) {}

    /** Réponse déjà en cache pour cette requête, s'il y en a une. */
    public function cached(Request $request, RouteMatch $route): ?Response
    {
        return $this->cache->lookup($request, $route->page);
    }

    /**
     * @param array<string, mixed> $data variables propres à la page (s'ajoutent aux données communes)
     * @param string|null           $view    autre vue à afficher (ex. « pages/404 »), sinon celle de la page
     * @param array<string, string> $headers en-têtes propres à la réponse (aperçu non indexable, flux XML…)
     */
    public function respond(Request $request, RouteMatch $route, array $data = [], ?string $view = null, array $headers = []): Response
    {
        // Les vues et gabarits historiques lisent encore leurs paramètres d'URL dans $_GET (slug, code de service…).
        foreach ($request->query as $key => $value) {
            $_GET[$key] ??= $value;
        }
        foreach ($route->params as $key => $value) {
            $_GET[$key] = $value;
        }

        $this->cache->resetHint();
        $body = $this->views->render($view ?? 'pages/'.$route->page, $data + ['routeParams' => $route->params]);

        return $this->cache->store($request, $route->page, $body, $headers);
    }
}
