<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Http\Cache\PageCache;
use App\Http\Request;
use App\Http\Response;
use App\Http\RouteMatch;
use App\View\ViewRenderer;

/**
 * Affiche une page de contenu : réponse en cache si possible, sinon rendu de la vue resources/views/pages/<page>.php
 * puis mise en cache (ou « no-store ») selon les règles de PageCache.
 */
final class PageController implements Controller
{
    public function __construct(
        private readonly PageCache $cache,
        private readonly ViewRenderer $views,
    ) {
    }

    public function __invoke(Request $request, RouteMatch $route): Response
    {
        $cached = $this->cache->lookup($request, $route->page);
        if ($cached !== null) {
            return $cached;
        }

        // Les vues lisent encore leurs paramètres d'URL dans $_GET (slug d'article, code de service…).
        foreach ($request->query as $key => $value) {
            $_GET[$key] ??= $value;
        }
        foreach ($route->params as $key => $value) {
            $_GET[$key] = $value;
        }

        $this->cache->resetHint();
        $body = $this->views->render('pages/'.$route->page, ['routeParams' => $route->params]);

        return $this->cache->store($request, $route->page, $body);
    }
}
