<?php

declare(strict_types=1);

namespace App\Blog\Service;

use App\Blog\Block\ArticleBlockInterface;

/**
 * Estime la durée de lecture d'un article à raison de 200 mots par minute (minimum 1 minute).
 */
final class ReadingTime
{
    private const int WORDS_PER_MINUTE = 200;

    /**
     * @param list<ArticleBlockInterface> $blocks
     */
    public function fromBlocks(array $blocks): int
    {
        $parts = array_map(static fn (ArticleBlockInterface $b): string => $b->plainText(), $blocks);
        $text = trim(implode(' ', $parts));
        if ($text === '') {
            return 1;
        }

        $words = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        $count = is_array($words) ? count($words) : 0;

        return max(1, (int) ceil($count / self::WORDS_PER_MINUTE));
    }
}
