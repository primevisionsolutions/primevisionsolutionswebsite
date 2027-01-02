<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared;

use App\Core\Http\Request;
use App\Core\Http\SafeHttpClient;
use App\Core\Log\Logger;
use App\Shared\Security\TurnstileVerifier;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie que Turnstile sans clé secrète n'est accepté qu'en environnement local.
 */
final class TurnstileVerifierTest extends TestCase
{
    private string $logDir;

    protected function setUp(): void
    {
        $this->logDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pvs_turnstile_test_' . bin2hex(random_bytes(8));
        mkdir($this->logDir, 0777, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->logDir)) {
            $files = glob($this->logDir . DIRECTORY_SEPARATOR . '*') ?: [];
            foreach ($files as $file) {
                @unlink($file);
            }
            rmdir($this->logDir);
        }
    }

    public function testEmptySecretIsAcceptedOnlyInLocalEnvironment(): void
    {
        $request = new Request('POST', '/contact', [], [], [], [], [], '', '127.0.0.1', false);
        $httpClient = new SafeHttpClient();
        $logger = new Logger($this->logDir);

        self::assertTrue((new TurnstileVerifier('', 'local', $httpClient, $logger))->verify($request));
        self::assertFalse((new TurnstileVerifier('', 'production', $httpClient, $logger))->verify($request));
        self::assertFalse((new TurnstileVerifier('', 'staging', $httpClient, $logger))->verify($request));
        self::assertFalse((new TurnstileVerifier('', '', $httpClient, $logger))->verify($request));
    }
}
