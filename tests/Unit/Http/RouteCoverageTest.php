<?php

declare(strict_types=1);

namespace App\Tests\Unit\Http;

use PHPUnit\Framework\TestCase;

/**
 * Garantit qu'aucune fonctionnalité ne disparaît pendant la migration : chaque page routable doit être servie
 * soit par un contrôleur dédié de la version 2, soit par une vue de page de contenu (PageController).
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
                isset($controllers[$page]) || is_file($root.'/resources/views/pages/'.$page.'.php'),
                "La page « {$page} » n'a ni contrôleur dédié ni vue.",
            );
        }
    }

    public function testDedicatedControllersAreDeclaredInTheContainer(): void
    {
        $root = dirname(__DIR__, 3);
        /** @var array<string, string> $controllers */
        $controllers = require $root.'/config/controllers.php';
        $services = (string) file_get_contents($root.'/config/services.php');

        foreach ($controllers as $page => $id) {
            $short = str_contains($id, '\\') ? substr($id, (int) strrpos($id, '\\') + 1).'::class' : "'".$id."'";
            self::assertStringContainsString($short, $services, "Le contrôleur de « {$page} » n'est pas déclaré dans config/services.php.");
        }
    }
}
