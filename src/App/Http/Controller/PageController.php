<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Http\RouteMatch;
use App\View\PageResponder;

/**
 * Affiche une page de contenu : réponse en cache si possible, sinon rendu de la vue resources/views/pages/<page>.php.
 */
final class PageController implements Controller
{
    public function __construct(private readonly PageResponder $pages) {}

    public function __invoke(Request $request, RouteMatch $route): Response
    {
        return $this->pages->cached($request, $route) ?? $this->pages->respond($request, $route);
    }
}
