<?php

declare(strict_types=1);

namespace App\Chatbot\Service;

use App\Chatbot\Contract\KnowledgeSourceInterface;
use App\Chatbot\Dto\KnowledgeDocument;
use App\Chatbot\Repository\ChatPassageRepository;
use App\Localization\Contract\LocaleProviderInterface;

/**
 * Reconstruit toute la mémoire du chatbot à partir du contenu publié, découpé en extraits courts.
 */
final class KnowledgeBuilder
{
    private const int PASSAGE_LENGTH = 900;

    /** @param list<KnowledgeSourceInterface> $sources */
    public function __construct(
        private readonly array $sources,
        private readonly ChatPassageRepository $passages,
        private readonly LocaleProviderInterface $locales,
    ) {
    }

    /** @return int nombre d'extraits enregistrés */
    public function rebuild(): int
    {
        $passages = [];
        foreach ($this->locales->active() as $locale) {
            foreach ($this->sources as $source) {
                foreach ($source->documents($locale->code) as $document) {
                    array_push($passages, ...$this->split($locale->code, $document));
                }
            }
        }
        $this->passages->replaceAll($passages);

        return count($passages);
    }

    /** @return list<array{locale: string, document: KnowledgeDocument, body: string}> */
    private function split(string $locale, KnowledgeDocument $document): array
    {
        $bodies = [];
        $current = '';
        foreach (explode("\n", $document->text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if ($current !== '' && mb_strlen($current) + mb_strlen($line) >= self::PASSAGE_LENGTH) {
                $bodies[] = $current;
                $current = '';
            }
            $current = $current === '' ? mb_substr($line, 0, self::PASSAGE_LENGTH) : $current . "\n" . $line;
        }
        if ($current !== '') {
            $bodies[] = $current;
        }

        return array_map(
            static fn (string $body): array => ['locale' => $locale, 'document' => $document, 'body' => $body],
            $bodies,
        );
    }
}
