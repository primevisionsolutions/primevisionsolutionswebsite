<?php

declare(strict_types=1);

namespace App\Core\Http;

use Closure;

/**
 * Enchaîne les filtres HTTP dans l'ordre défini puis appelle le gestionnaire final.
 */
final class MiddlewarePipeline
{
    /**
     * @param list<MiddlewareInterface> $middlewares
     */
    public function __construct(
        private readonly array $middlewares,
    ) {
    }

    public function handle(Request $request, Closure $destination): Response
    {
        $runner = $destination;
        for ($i = count($this->middlewares) - 1; $i >= 0; $i--) {
            $middleware = $this->middlewares[$i];
            $next = $runner;
            $runner = static fn (Request $current): Response => $middleware->process($current, $next);
        }

        return $runner($request);
    }
}
