<?php

declare(strict_types=1);

namespace App\Content;

use App\Http\Controller\Controller;
use App\Http\Request;
use App\Http\Response;
use App\Http\RouteMatch;
use App\View\PageResponder;

/**
 * Détail d'une réalisation publiée (/realisations/<slug>).
 */
final class CaseStudyController implements Controller
{
    public function __construct(
        private readonly ContentLibrary $content,
        private readonly PageResponder $pages,
    ) {}

    public function __invoke(Request $request, RouteMatch $route): Response
    {
        $cached = $this->pages->cached($request, $route);
        if ($cached !== null) {
            return $cached;
        }

        $slug = $route->params['r'] ?? $request->query('r');
        $all = $this->content->publishedCaseStudies();
        if (!isset($all[$slug])) {
            return $this->pages->respond($request, $route, [], 'pages/404');
        }

        return $this->pages->respond($request, $route, ['r' => $all[$slug], 'slug' => $slug]);
    }
}
