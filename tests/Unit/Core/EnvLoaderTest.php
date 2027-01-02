<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core;

use App\Core\Config\EnvLoader;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie le chargement .env / .env.local et la priorité des variables de l'environnement serveur.
 */
final class EnvLoaderTest extends TestCase
{
    private const array TEST_KEYS = [
        'PVS_TEST_APP_URL',
        'PVS_TEST_APP_ENV',
        'PVS_TEST_DB_NAME',
        'PVS_TEST_QUOTED_DOUBLE',
        'PVS_TEST_QUOTED_SINGLE',
        'PVS_TEST_SERVER_ONLY',
    ];

    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pvs_env_test_' . bin2hex(random_bytes(8));
        mkdir($this->tempDir, 0777, true);
        $this->clearTestVariables();
    }

    protected function tearDown(): void
    {
        $this->clearTestVariables();
        foreach (['.env', '.env.local'] as $filename) {
            $path = $this->tempDir . DIRECTORY_SEPARATOR . $filename;
            if (is_file($path)) {
                unlink($path);
            }
        }
        if (is_dir($this->tempDir)) {
            rmdir($this->tempDir);
        }
    }

    public function testGetenvValueTakesPrecedenceAndIsCopiedToServerAndEnv(): void
    {
        file_put_contents(
            $this->tempDir . DIRECTORY_SEPARATOR . '.env',
            implode("\n", [
                'PVS_TEST_APP_URL=https://dotenv.example',
                'PVS_TEST_APP_ENV=dotenv',
                'PVS_TEST_DB_NAME=dotenv_db',
            ])
        );

        putenv('PVS_TEST_APP_URL=https://server.example');
        putenv('PVS_TEST_APP_ENV=local');
        putenv('PVS_TEST_DB_NAME=server_db');

        self::assertArrayNotHasKey('PVS_TEST_APP_URL', $_SERVER);
        self::assertArrayNotHasKey('PVS_TEST_APP_URL', $_ENV);

        $loaded = (new EnvLoader())->load($this->tempDir);

        $expected = [
            'PVS_TEST_APP_URL' => 'https://server.example',
            'PVS_TEST_APP_ENV' => 'local',
            'PVS_TEST_DB_NAME' => 'server_db',
        ];
        self::assertSame($expected, $loaded);
        foreach ($expected as $key => $value) {
            self::assertSame($value, $_SERVER[$key] ?? null);
            self::assertSame($value, $_ENV[$key] ?? null);
        }
    }

    public function testDotEnvLocalOverrideAndServerPrecedence(): void
    {
        file_put_contents(
            $this->tempDir . DIRECTORY_SEPARATOR . '.env',
            implode("\n", [
                'PVS_TEST_QUOTED_DOUBLE="base"',
                "PVS_TEST_QUOTED_SINGLE='single_base'",
                'PVS_TEST_SERVER_ONLY=from_file',
            ])
        );
        file_put_contents(
            $this->tempDir . DIRECTORY_SEPARATOR . '.env.local',
            implode("\n", [
                'PVS_TEST_QUOTED_DOUBLE="override"',
                "PVS_TEST_QUOTED_SINGLE='single_override'",
            ])
        );

        $_SERVER['PVS_TEST_SERVER_ONLY'] = 'from_server';

        $loaded = (new EnvLoader())->load($this->tempDir);

        self::assertSame('override', $loaded['PVS_TEST_QUOTED_DOUBLE']);
        self::assertSame('override', $_SERVER['PVS_TEST_QUOTED_DOUBLE']);
        self::assertSame('override', $_ENV['PVS_TEST_QUOTED_DOUBLE']);
        self::assertSame('single_override', $loaded['PVS_TEST_QUOTED_SINGLE']);
        self::assertSame('from_server', $loaded['PVS_TEST_SERVER_ONLY']);
        self::assertSame('from_server', $_SERVER['PVS_TEST_SERVER_ONLY']);
        self::assertSame('from_server', $_ENV['PVS_TEST_SERVER_ONLY']);
    }

    private function clearTestVariables(): void
    {
        foreach (self::TEST_KEYS as $key) {
            putenv($key);
            unset($_SERVER[$key], $_ENV[$key]);
        }
    }
}
