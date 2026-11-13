<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Langue d'interface (fr, en, it) et choix du libellé correspondant.
 */
final class Lang
{
    public const SUPPORTED = ['fr', 'en', 'it'];

    private function __construct(public readonly string $code)
    {
    }

    /** Toute langue inconnue retombe sur le français (langue principale du site). */
    public static function from(?string $code): self
    {
        return new self(in_array($code, self::SUPPORTED, true) ? (string) $code : 'fr');
    }

    public function pick(string $fr, string $en, string $it): string
    {
        return match ($this->code) {
            'en' => $en,
            'it' => $it,
            default => $fr,
        };
    }
}
