<?php

declare(strict_types=1);

namespace App\Infrastructure\Database;

use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;
    private static bool $checked = false;
    /** @var array<string, mixed>|null configuration lue dans config/app.php (ou app.local.php en local) */
    private static ?array $config = null;

    public static function configured(): bool
    {
        $hasDb = static fn(?array $cfg): bool => $cfg !== null && (
            !empty($cfg['db']['dsn']) || (
                !empty($cfg['db']['host'])
                && !empty($cfg['db']['name'])
                && !empty($cfg['db']['user'])
            )
        );
        if (self::$checked) {
            return $hasDb(self::$config);
        }
        self::$checked = true;
        $path = dirname(__DIR__, 4).'/config/app.php';
        // LOCAL : jamais la base de production. Mode JSON par défaut, ou config/app.local.php si présent.
        if (function_exists('pvs_is_local') && pvs_is_local()) {
            $path = dirname(__DIR__, 4).'/config/app.local.php';
        }
        if (!is_file($path)) {
            return false;
        }
        $c = require $path;
        if (!is_array($c)) {
            return false;
        }
        self::$config = $c;
        return $hasDb($c);
    }

    public static function config(?string $key = null, mixed $default = null): mixed
    {
        self::configured();
        if (self::$config === null) {
            return $key === null ? [] : $default;
        }
        return $key === null ? self::$config : (self::$config[$key] ?? $default);
    }

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }
        if (!self::configured()) {
            throw new RuntimeException('Base de données non configurée. Complétez config/app.php.');
        }
        $db = (array) (self::$config['db'] ?? []);
        $opts = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        if (!empty($db['dsn'])) {
            self::$connection = new PDO((string) $db['dsn'], $db['user'] ?? null, $db['password'] ?? null, $opts);
            return self::$connection;
        }
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $db['host'], (int) ($db['port'] ?? 3306), $db['name']);
        self::$connection = new PDO($dsn, $db['user'], $db['password'] ?? '', $opts);
        return self::$connection;
    }
}
