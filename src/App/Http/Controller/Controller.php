<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Http\RouteMatch;

/**
 * Contrat unique des contrôleurs HTTP : une requête et sa route en entrée, une réponse en sortie.
 */
interface Controller
{
    public function __invoke(Request $request, RouteMatch $route): Response;
}
