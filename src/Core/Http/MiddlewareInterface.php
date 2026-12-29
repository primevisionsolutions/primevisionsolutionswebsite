<?php

declare(strict_types=1);

namespace App\Core\Http;

use Closure;

/**
 * Contrat d'un filtre HTTP exécuté autour de l'appel au contrôleur.
 */
interface MiddlewareInterface
{
    public function process(Request $request, Closure $next): Response;
}
