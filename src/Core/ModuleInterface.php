<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Routing\RouteCollector;

/**
 * Contrat d'enregistrement des services et des routes d'un module.
 */
interface ModuleInterface
{
    public function register(Container $container): void;

    public function routes(RouteCollector $routes): void;
}
