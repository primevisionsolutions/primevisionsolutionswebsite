<?php

declare(strict_types=1);

namespace App\Core\Config;

use RuntimeException;

/**
 * Donne un accès typé aux réglages chargés depuis l'environnement et config/.
 */
final class Config
{
    /**
     * @param array<string, mixed> $values
     */
    public function __construct(
        private readonly array $values,
    ) {
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->values)
            && $this->values[$key] !== null
            && $this->values[$key] !== '';
    }

    public function string(string $key, ?string $default = null, bool $required = false): string
    {
        if (!$this->has($key)) {
            if ($required) {
                $this->failMissing($key);
            }

            return $default ?? '';
        }

        return (string) $this->values[$key];
    }

    public function int(string $key, ?int $default = null, bool $required = false): int
    {
        if (!$this->has($key)) {
            if ($required) {
                $this->failMissing($key);
            }

            return $default ?? 0;
        }

        $value = $this->values[$key];
        if (!is_numeric($value)) {
            $this->failInvalid($key, 'entier attendu');
        }

        return (int) $value;
    }

    public function bool(string $key, bool $default = false, bool $required = false): bool
    {
        if (!$this->has($key)) {
            if ($required) {
                $this->failMissing($key);
            }

            return $default;
        }

        $value = $this->values[$key];
        if (is_bool($value)) {
            return $value;
        }

        $parsed = filter_var((string) $value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($parsed === null) {
            $this->failInvalid($key, 'booléen attendu');
        }

        return $parsed;
    }

    /**
     * @param array<mixed> $default
     * @return array<mixed>
     */
    public function array(string $key, array $default = []): array
    {
        $value = $this->values[$key] ?? null;

        return is_array($value) ? $value : $default;
    }

    private function failMissing(string $key): never
    {
        $message = sprintf('Variable de configuration obligatoire absente : %s', $key);
        error_log($message);

        throw new RuntimeException($message);
    }

    private function failInvalid(string $key, string $reason): never
    {
        $message = sprintf('Variable de configuration invalide (%s) : %s', $reason, $key);
        error_log($message);

        throw new RuntimeException($message);
    }
}
