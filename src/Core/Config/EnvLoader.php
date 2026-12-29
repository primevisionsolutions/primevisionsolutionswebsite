<?php

declare(strict_types=1);

namespace App\Core\Config;

/**
 * Charge les variables depuis .env puis .env.local sans écraser les variables déjà définies par le serveur.
 */
final class EnvLoader
{
    /**
     * @return array<string, string>
     */
    public function load(string $projectRoot): array
    {
        $values = [];
        foreach (['.env', '.env.local'] as $filename) {
            $path = rtrim($projectRoot, '/\\') . DIRECTORY_SEPARATOR . $filename;
            if (!is_file($path) || !is_readable($path)) {
                continue;
            }
            $parsed = $this->parseFile($path);
            foreach ($parsed as $key => $value) {
                $values[$key] = $value;
            }
        }

        // Les variables déjà fournies par l'environnement serveur restent prioritaires.
        foreach ($values as $key => $value) {
            if (array_key_exists($key, $_SERVER) || getenv($key) !== false) {
                $serverValue = array_key_exists($key, $_SERVER) ? (string) $_SERVER[$key] : (string) getenv($key);
                $values[$key] = $serverValue;
                continue;
            }
            $_SERVER[$key] = $value;
            $_ENV[$key] = $value;
        }

        return $values;
    }

    /**
     * @return array<string, string>
     */
    private function parseFile(string $path): array
    {
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return [];
        }

        $result = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $separator = strpos($trimmed, '=');
            if ($separator === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $separator));
            if ($key === '' || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key) !== 1) {
                continue;
            }
            $result[$key] = $this->stripQuotes(trim(substr($trimmed, $separator + 1)));
        }

        return $result;
    }

    private function stripQuotes(string $value): string
    {
        $length = strlen($value);
        if ($length >= 2) {
            $first = $value[0];
            $last = $value[$length - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                return substr($value, 1, -1);
            }
        }

        return $value;
    }
}
