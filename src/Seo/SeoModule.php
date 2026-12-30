<?php

declare(strict_types=1);

namespace App\Seo;

use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Seo\Contract\RedirectRecorderInterface;
use App\Seo\Service\RedirectRecorder;

/**
 * Enregistre le service de gestion des redirections sans chaîne.
 */
final class SeoModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->bind(RedirectRecorderInterface::class, RedirectRecorder::class);
    }

    public function routes(RouteCollector $routes): void
    {
    }
}
