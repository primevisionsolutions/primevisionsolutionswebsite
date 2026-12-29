<?php

declare(strict_types=1);

namespace App\Shared\Text;

use Transliterator;

/**
 * Transforme un texte en identifiant d'URL ou de code en minuscules, sans accent.
 */
final class Slugger
{
    public function slugify(string $text): string
    {
        $trimmed = trim($text);
        if ($trimmed === '') {
            return '';
        }

        $transliterator = Transliterator::create('Any-Latin; Latin-ASCII; Lower()');
        $ascii = $transliterator !== null ? (string) $transliterator->transliterate($trimmed) : strtolower($trimmed);
        $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $ascii);

        return trim($slug, '-');
    }
}
