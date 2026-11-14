<?php

declare(strict_types=1);

namespace App\Content;

use App\Http\Controller\Controller;
use App\Http\Request;
use App\Http\Response;
use App\Http\RouteMatch;
use App\View\PageResponder;

/**
 * Page détaillée d'un service (/creation-site-web, /creation-boutique-en-ligne…, voir config/catalog.php).
 */
final class ServicePageController implements Controller
{
    /**
     * @param array<string, mixed>  $services catalogue des services (code => fiche)
     * @param array<string, string> $slugs    code service => slug de sa page
     */
    public function __construct(
        private readonly ContentLibrary $content,
        private readonly PageResponder $pages,
        private readonly array $services,
        private readonly array $slugs,
    ) {}

    public function __invoke(Request $request, RouteMatch $route): Response
    {
        $cached = $this->pages->cached($request, $route);
        if ($cached !== null) {
            return $cached;
        }

        $code = $route->params['s'] ?? $request->query('s');
        $details = $this->content->serviceDetails();
        if (!isset($details[$code], $this->services[$code], $this->slugs[$code])) {
            return $this->pages->respond($request, $route, [], 'pages/404');
        }

        return $this->pages->respond($request, $route, ['k' => $code, 'c' => $details[$code]]);
    }
}
