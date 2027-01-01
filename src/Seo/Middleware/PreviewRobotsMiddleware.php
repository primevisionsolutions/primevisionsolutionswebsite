<?php

declare(strict_types=1);

namespace App\Seo\Middleware;

use App\Core\Http\MiddlewareInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use Closure;

/**
 * Interdit à Google d'indexer toute adresse d'aperçu (?preview=).
 */
final class PreviewRobotsMiddleware implements MiddlewareInterface
{
    public function process(Request $request, Closure $next): Response
    {
        $response = $next($request);

        return $request->query('preview') !== null ? $response->withHeader('X-Robots-Tag', 'noindex') : $response;
    }
}
