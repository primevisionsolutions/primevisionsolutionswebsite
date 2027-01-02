<?php

declare(strict_types=1);

namespace App\Shared\Legacy;

use InvalidArgumentException;

/**
 * Porte et valide les options de connexion en lecture seule à l'ancienne base et au dossier des CV.
 */
final readonly class LegacyConnectionConfig
{
    public function __construct(
        public string $dbHost,
        public int $dbPort,
        public string $dbName,
        public string $dbUser,
        public string $dbPassword,
        public ?string $cvDir,
        public bool $execute,
    ) {
    }

    /**
     * @param list<string> $arguments
     * @param array<string, mixed> $mainDb
     */
    public static function fromArguments(
        array $arguments,
        array $mainDb,
        string $env,
        string $projectRoot,
    ): self {
        $parsed = self::parseRawOptions($arguments, $mainDb);
        self::validateDatabaseOptions($parsed, $mainDb, $env);
        $resolvedCvDir = $parsed['cv_dir'] !== ''
            ? self::validateCvDirectory($parsed['cv_dir'], $projectRoot)
            : null;

        return new self(
            dbHost: $parsed['host'],
            dbPort: $parsed['port'],
            dbName: $parsed['name'],
            dbUser: $parsed['user'],
            dbPassword: $parsed['password'],
            cvDir: $resolvedCvDir,
            execute: $parsed['execute'],
        );
    }

    /**
     * @param list<string> $arguments
     * @param array<string, mixed> $mainDb
     * @return array{host: string, port: int, name: string, user: string, password: string, cv_dir: string, execute: bool}
     */
    private static function parseRawOptions(array $arguments, array $mainDb): array
    {
        $state = [
            'host' => self::envOrFallback('LEGACY_DB_HOST', (string) ($mainDb['host'] ?? '127.0.0.1')),
            'port' => (int) self::envOrFallback('LEGACY_DB_PORT', (string) ($mainDb['port'] ?? '3306')),
            'name' => self::envOrFallback('LEGACY_DB_NAME', ''),
            'user' => self::envOrFallback('LEGACY_DB_USER', (string) ($mainDb['user'] ?? '')),
            'password' => self::envOrFallback('LEGACY_DB_PASSWORD', (string) ($mainDb['password'] ?? '')),
            'cv_dir' => '',
            'execute' => false,
        ];

        for ($i = 0, $n = count($arguments); $i < $n; $i++) {
            $arg = $arguments[$i];
            if ($arg === '--execute') {
                $state['execute'] = true;
                continue;
            }
            if ($arg === '--dry-run') {
                $state['execute'] = false;
                continue;
            }
            [$key, $val] = self::consumeKeyValueOption($arguments, $i);
            self::applyOption($state, $key, $val);
        }

        return $state;
    }

    /**
     * @param list<string> $arguments
     * @return array{0: string, 1: string}
     */
    private static function consumeKeyValueOption(array $arguments, int &$index): array
    {
        $arg = $arguments[$index];
        $eq = strpos($arg, '=');
        if (str_starts_with($arg, '--') && $eq !== false) {
            return [substr($arg, 0, $eq), substr($arg, $eq + 1)];
        }
        if (str_starts_with($arg, '--') && isset($arguments[$index + 1])) {
            return [$arg, $arguments[++$index]];
        }

        throw new InvalidArgumentException(sprintf('Option inconnue ou incomplète : %s.', $arg));
    }

    /**
     * @param array{host: string, port: int, name: string, user: string, password: string, cv_dir: string, execute: bool} $state
     */
    private static function applyOption(array &$state, string $key, string $value): void
    {
        match ($key) {
            '--db-host' => $state['host'] = trim($value),
            '--db-port' => $state['port'] = ctype_digit(trim($value)) ? (int) trim($value) : -1,
            '--db-name' => $state['name'] = trim($value),
            '--db-user' => $state['user'] = trim($value),
            '--db-password' => $state['password'] = $value,
            '--cv-dir' => $state['cv_dir'] = trim($value),
            default => throw new InvalidArgumentException(sprintf('Option inconnue : %s.', $key)),
        };
    }

    /**
     * @param array{host: string, port: int, name: string, user: string, password: string, cv_dir: string, execute: bool} $parsed
     * @param array<string, mixed> $mainDb
     */
    private static function validateDatabaseOptions(array $parsed, array $mainDb, string $env): void
    {
        if ($parsed['name'] === '') {
            throw new InvalidArgumentException('Option --db-name (ou LEGACY_DB_NAME) obligatoire pour lire l’ancienne base.');
        }
        if ($parsed['host'] === '' || $parsed['user'] === '' || $parsed['port'] < 1 || $parsed['port'] > 65535) {
            throw new InvalidArgumentException('Paramètres de connexion à l’ancienne base incomplets ou invalides.');
        }
        $sameHost = strcasecmp($parsed['host'], (string) ($mainDb['host'] ?? '127.0.0.1')) === 0;
        $samePort = $parsed['port'] === (int) ($mainDb['port'] ?? 3306);
        $sameName = strcasecmp($parsed['name'], (string) ($mainDb['name'] ?? '')) === 0;
        if ($env === 'production' && $sameHost && $samePort && $sameName) {
            throw new InvalidArgumentException('En production, l’ancienne base doit être distincte de la base principale.');
        }
    }

    private static function validateCvDirectory(string $rawDir, string $projectRoot): string
    {
        $realCv = realpath($rawDir);
        if ($realCv === false || !is_dir($realCv)) {
            throw new InvalidArgumentException('Le dossier des CV indiqué par --cv-dir est introuvable.');
        }
        $realRepo = realpath($projectRoot);
        if ($realRepo !== false) {
            $normCv = self::normalizePath($realCv);
            $normRepo = self::normalizePath($realRepo);
            if ($normCv === $normRepo || str_starts_with($normCv, $normRepo . '/')) {
                throw new InvalidArgumentException('Refus de lire des CV placés dans le dépôt Git : déposez-les hors du projet.');
            }
        }

        return $realCv;
    }

    private static function normalizePath(string $path): string
    {
        $slash = rtrim(str_replace('\\', '/', $path), '/');

        return DIRECTORY_SEPARATOR === '\\' ? strtolower($slash) : $slash;
    }

    private static function envOrFallback(string $key, string $fallback): string
    {
        if (isset($_SERVER[$key]) && is_string($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return $_SERVER[$key];
        }
        $env = getenv($key);

        return is_string($env) && $env !== '' ? $env : $fallback;
    }
}
