<?php

declare(strict_types=1);

namespace App\Support;

use Closure;

/**
 * Textes du site éditables dans /admin (clé → texte dans la langue courante, avec repli).
 */
final class Translator
{
    /**
     * @param Closure(string, ?string): string $lookup
     */
    public function __construct(private readonly Closure $lookup) {}

    public function get(string $key, ?string $fallback = null): string
    {
        return ($this->lookup)($key, $fallback);
    }
}
