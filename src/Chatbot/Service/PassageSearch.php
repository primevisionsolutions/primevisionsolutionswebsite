<?php

declare(strict_types=1);

namespace App\Chatbot\Service;

use App\Chatbot\Repository\ChatPassageRepository;

/**
 * Cherche les extraits utiles à une question, d'après ses seuls mots porteurs de sens.
 */
final class PassageSearch
{
    private const int LIMIT = 5;

    /** @param array{stopwords: list<string>, price_words: list<string>} $words */
    public function __construct(
        private readonly ChatPassageRepository $passages,
        private readonly array $words,
    ) {
    }

    /** @return list<string> */
    public function terms(string $question): array
    {
        preg_match_all('/[\p{L}\p{N}]{3,}/u', mb_strtolower($question), $matches);

        return array_values(array_unique(array_diff($matches[0], $this->words['stopwords'])));
    }

    public function asksPrice(string $question): bool
    {
        return array_intersect($this->terms($question), $this->words['price_words']) !== [];
    }

    /**
     * @param list<string> $terms
     * @return list<array{title: string, url: string, body: string}>
     */
    public function find(string $locale, array $terms): array
    {
        if ($terms === []) {
            return [];
        }
        // Le joker couvre les pluriels et les accords : « boutiques » trouve « boutique ».
        $query = implode(' ', array_map(static function (string $term): string {
            $stem = mb_strlen($term) > 4 ? (string) preg_replace('/[sx]$/u', '', $term) : $term;

            return $stem . '*';
        }, array_slice($terms, 0, 20)));

        return $this->passages->search($locale, $query, self::LIMIT);
    }
}
