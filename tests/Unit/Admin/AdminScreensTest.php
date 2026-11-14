<?php

declare(strict_types=1);

namespace App\Tests\Unit\Admin;

use App\Admin\AdminScreens;
use PHPUnit\Framework\TestCase;

final class AdminScreensTest extends TestCase
{
    public function testEveryScreenHasAControllerAViewAndAnEntryPoint(): void
    {
        $root = dirname(__DIR__, 3);
        $screens = new AdminScreens();
        foreach (AdminScreens::SCREENS as $screen) {
            self::assertNotNull($screens->controller($screen), $screen);
            if ($screen !== 'logout') {
                self::assertFileExists($root.'/resources/views/admin/'.$screen.'.php');
            }
            $stub = (string) file_get_contents($root.'/public/admin/'.$screen.'.php');
            self::assertStringContainsString("\$pvsAdminScreen = '".$screen."';", $stub, 'point d’entrée de '.$screen);
        }
        self::assertCount(count(AdminScreens::SCREENS), glob($root.'/public/admin/*.php') ?: [], 'aucun script hors liste dans public/admin');
    }

    public function testUnknownScreensAreRejected(): void
    {
        $screens = new AdminScreens();

        self::assertNull($screens->controller('../config/app'));
        self::assertNull($screens->controller('inexistant'));
        self::assertNull($screens->controller(''));
    }
}
