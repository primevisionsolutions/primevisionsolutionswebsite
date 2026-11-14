<?php

declare(strict_types=1);

namespace App\Tests\Unit\Admin;

use App\Admin\AdminScreens;
use PHPUnit\Framework\TestCase;

final class AdminScreensTest extends TestCase
{
    public function testEveryDeclaredScreenExistsOutsideTheWebRoot(): void
    {
        $root = dirname(__DIR__, 3);
        $screens = new AdminScreens($root.'/resources/admin');
        foreach (AdminScreens::SCREENS as $screen) {
            self::assertNotNull($screens->path($screen), $screen);
            $stub = (string) file_get_contents($root.'/public/admin/'.$screen.'.php');
            self::assertStringContainsString("\$pvsAdminScreen = '".$screen."';", $stub, 'point d’entrée de '.$screen);
        }
        self::assertCount(count(AdminScreens::SCREENS), glob($root.'/public/admin/*.php') ?: [], 'aucun script hors liste dans public/admin');
    }

    public function testUnknownScreensAreRejected(): void
    {
        $screens = new AdminScreens(dirname(__DIR__, 3).'/resources/admin');

        self::assertNull($screens->path('../config/app'));
        self::assertNull($screens->path('inexistant'));
        self::assertNull($screens->path(''));
    }
}
