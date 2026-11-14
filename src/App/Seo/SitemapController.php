<?php

declare(strict_types=1);

namespace App\Seo;

use App\Http\Cache\PageCache;
use App\Http\Controller\Controller;
use App\Http\Request;
use App\Http\Response;
use App\Http\RouteMatch;

/**
 * /sitemap.xml : flux XML généré à la demande et mis en cache comme les pages publiques.
 */
final class SitemapController implements Controller
{
    private const HEADERS = ['Content-Type' => 'application/xml; charset=UTF-8', 'X-Robots-Tag' => 'noindex, follow'];

    public function __construct(
        private readonly SitemapGenerator $generator,
        private readonly PageCache $cache,
    ) {}

    public function __invoke(Request $request, RouteMatch $route): Response
    {
        $cached = $this->cache->lookup($request, $route->page);
        if ($cached !== null) {
            return $cached;
        }
        $this->cache->resetHint();

        return $this->cache->store($request, $route->page, $this->generator->xml(), self::HEADERS);
    }
}
