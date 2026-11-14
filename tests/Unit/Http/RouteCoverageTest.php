<?php

declare(strict_types=1);

namespace App\Tests\Unit\Http;

use PHPUnit\Framework\TestCase;

/**
 * Garantit qu'aucune fonctionnalité ne disparaît pendant la migration : chaque page routable doit être servie
 * soit par un contrôleur de la version 2, soit par son script historique.
 */
final class RouteCoverageTest extends TestCase
{
    public function testEveryRoutablePageHasAHandler(): void
    {
        $root = dirname(__DIR__, 3);
        /** @var array<string, string> $routes */
        $routes = require $root.'/config/routes.php';
        /** @var array<string, string> $controllers */
        $controllers = require $root.'/config/controllers.php';
        $pages = array_unique([...array_values($routes), 'service', 'article', 'equipe', 'realisation', 'carriere', 'page', '404']);

        foreach ($pages as $page) {
            self::assertTrue(
                isset($controllers[$page]) || is_file($root.'/pages/'.$page.'.php'),
                "La page « {$page} » n'a ni contrôleur v2 ni script historique.",
            );
        }
    }

    public function testMigratedPagesNoLongerHaveALegacyScript(): void
    {
        $root = dirname(__DIR__, 3);
        /** @var array<string, string> $controllers */
        $controllers = require $root.'/config/controllers.php';

        foreach (array_keys($controllers) as $page) {
            self::assertFileDoesNotExist($root.'/pages/'.$page.'.php', "Doublon : « {$page} » est migrée mais son ancien script existe encore.");
        }
    }
}
