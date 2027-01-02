<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core;

use App\Core\Session\Session;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie démarrage, lecture/écriture, messages flash et régénération de session dans un dossier temporaire.
 */
final class SessionTest extends TestCase
{
    #[RunInSeparateProcess]
    public function testStartGetSetFlashAndRegenerate(): void
    {
        $dir = sys_get_temp_dir() . '/pv_sess_test_' . bin2hex(random_bytes(6));
        $session = new Session($dir);

        try {
            $session->start(false);
            $initialId = $session->id();
            self::assertNotSame('', $initialId);

            $session->set('user', 'alice');
            self::assertSame('alice', $session->get('user'));
            $session->remove('user');
            self::assertSame('default', $session->get('user', 'default'));

            $session->flash('notice', 'Enregistré');
            self::assertSame('Enregistré', $session->consumeFlash('notice'));
            self::assertNull($session->consumeFlash('notice'));

            $session->regenerate();
            self::assertNotSame($initialId, $session->id());

            $session->destroy();
        } finally {
            if (session_status() === PHP_SESSION_ACTIVE) {
                @session_destroy();
            }
            if (is_dir($dir)) {
                foreach (glob($dir . '/*') ?: [] as $file) {
                    @unlink($file);
                }
                @rmdir($dir);
            }
        }
    }
}
