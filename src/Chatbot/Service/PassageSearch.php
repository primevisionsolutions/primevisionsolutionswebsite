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

    /** @param list<string> $previousQuestions */
    public function asksPrice(string $question, array $previousQuestions = []): bool
    {
        if ($this->hasPriceWord($question)) {
            return true;
        }
        if ($this->terms($question) === []) {
            return false;
        }
        foreach (array_slice($previousQuestions, -2) as $previous) {
            if ($this->hasPriceWord($previous)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<string> $previousQuestions
     * @return list<array{title: string, url: string, body: string}>
     */
    public function findWithContext(string $locale, string $question, array $previousQuestions = []): array
    {
        return $this->completeWithContext($locale, $this->find($locale, $this->terms($question)), $previousQuestions);
    }

    /**
     * @param list<array{title: string, url: string, body: string}> $direct
     * @param list<string> $previousQuestions
     * @return list<array{title: string, url: string, body: string}>
     */
    public function completeWithContext(string $locale, array $direct, array $previousQuestions): array
    {
        if (count($direct) >= self::LIMIT || $previousQuestions === []) {
            return $direct;
        }
        $contextTerms = [];
        foreach (array_slice($previousQuestions, -2) as $previous) {
            array_push($contextTerms, ...$this->terms($previous));
        }
        $context = $this->find($locale, array_values(array_unique($contextTerms)));

        return $this->mergePassages($direct, $context);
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

    private function hasPriceWord(string $text): bool
    {
        return array_intersect($this->terms($text), $this->words['price_words']) !== [];
    }

    /**
     * @param list<array{title: string, url: string, body: string}> $primary
     * @param list<array{title: string, url: string, body: string}> $secondary
     * @return list<array{title: string, url: string, body: string}>
     */
    private function mergePassages(array $primary, array $secondary): array
    {
        $merged = [];
        $seen = [];
        foreach ([...$primary, ...$secondary] as $passage) {
            $key = $passage['url'] . "\0" . $passage['body'];
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $merged[] = $passage;
            if (count($merged) >= self::LIMIT) {
                break;
            }
        }

        return $merged;
    }
}
