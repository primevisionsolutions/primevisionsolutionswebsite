<?php

declare(strict_types=1);

namespace App\Core\Validation;

use BackedEnum;

/**
 * Regroupe des contrôles de validation simples sur les champs d'un formulaire.
 */
final class Validator
{
    public function required(mixed $value): bool
    {
        if (is_string($value)) {
            return trim($value) !== '';
        }

        return $value !== null && $value !== [];
    }

    public function length(string $value, int $min, int $max): bool
    {
        $length = mb_strlen(trim($value), 'UTF-8');

        return $length >= $min && $length <= $max;
    }

    public function email(string $value, int $maxLength = 254): bool
    {
        $trimmed = trim($value);
        if ($trimmed === '' || mb_strlen($trimmed, 'UTF-8') > $maxLength) {
            return false;
        }

        return filter_var($trimmed, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function phone(string $value): bool
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return false;
        }

        return preg_match('/^[0-9 +().\-]{6,25}$/', $trimmed) === 1;
    }

    public function url(string $value, int $maxLength = 200): bool
    {
        $trimmed = trim($value);
        if ($trimmed === '' || mb_strlen($trimmed, 'UTF-8') > $maxLength) {
            return false;
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));

        return $scheme === 'http' || $scheme === 'https';
    }

    public function intRange(mixed $value, int $min, int $max): bool
    {
        $parsed = filter_var($value, FILTER_VALIDATE_INT);
        if ($parsed === false) {
            return false;
        }

        return $parsed >= $min && $parsed <= $max;
    }

    /**
     * @param class-string<BackedEnum> $enumClass
     */
    public function enumValue(string|int $value, string $enumClass): bool
    {
        return $enumClass::tryFrom($value) !== null;
    }
}
