<?php

declare(strict_types=1);

namespace App\Core\Session;

use App\Core\Http\MiddlewareInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use Closure;

/**
 * Démarre la session PHP pour la requête entrante avant le traitement applicatif.
 */
final class SessionMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly Session $session,
    ) {
    }

    public function process(Request $request, Closure $next): Response
    {
        $this->session->start($request->isHttps());

        return $next($request);
    }
}
