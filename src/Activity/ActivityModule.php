<?php

declare(strict_types=1);

namespace App\Activity;

use App\Activity\Contract\ActivityLoggerInterface;
use App\Activity\Service\ActivityLogger;
use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;

/**
 * Enregistre le service de journalisation des actions d'administration.
 */
final class ActivityModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->bind(ActivityLoggerInterface::class, ActivityLogger::class);
    }

    public function routes(RouteCollector $routes): void
    {
    }
}
