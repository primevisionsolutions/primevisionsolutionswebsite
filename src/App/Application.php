<?php

declare(strict_types=1);

namespace App;

use App\Container\Container;

/**
 * Assemble le conteneur et le noyau à partir de la configuration (config/services.php, config/controllers.php).
 */
final class Application
{
    /**
     * @param array<string, mixed> $context données préparées par src/bootstrap.php
     */
    public static function kernel(string $configPath, string $pagesPath, array $context, string $basePath = ''): Kernel
    {
        $container = new Container();
        $container->set(Container::class, static fn (): Container => $container);
        (require $configPath.'/services.php')($container, $context);

        /** @var array<string, class-string<Http\Controller\Controller>> $controllers */
        $controllers = require $configPath.'/controllers.php';

        return new Kernel($container, $controllers, $pagesPath, $basePath);
    }
}
