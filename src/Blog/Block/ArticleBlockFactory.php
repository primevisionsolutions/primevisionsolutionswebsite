<?php

declare(strict_types=1);

namespace App\Blog\Block;

use InvalidArgumentException;

/**
 * Construit et valide chacune des huit variantes de bloc d'article à partir d'un tableau JSON.
 */
final class ArticleBlockFactory
{
    /**
     * @param array<string, mixed> $data
     */
    public function build(string $type, array $data): ?ArticleBlockInterface
    {
        return match ($type) {
            'paragraph' => new ParagraphBlock($this->stringVal($data, 'html')),
            'heading2' => new Heading2Block(trim($this->stringVal($data, 'text'))),
            'heading3' => new Heading3Block(trim($this->stringVal($data, 'text'))),
            'list' => $this->buildListBlock($data),
            'callout' => $this->buildCalloutBlock($data),
            'terms' => $this->buildTermsBlock($data),
            'table' => $this->buildTableBlock($data),
            'faq' => $this->buildFaqBlock($data),
            default => throw new InvalidArgumentException(sprintf('Type de bloc inconnu : %s', $type)),
        };
    }

    /**
     * @param array<string, mixed> $data
     */
    private function buildListBlock(array $data): ListBlock
    {
        $raw = is_array($data['items'] ?? null) ? $data['items'] : [];
        $items = [];
        foreach ($raw as $item) {
            if (is_string($item) && trim($item) !== '') {
                $items[] = trim($item);
            }
        }

        return new ListBlock($items);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function buildCalloutBlock(array $data): ?CalloutBlock
    {
        $title = trim($this->stringVal($data, 'title'));
        $text = trim($this->stringVal($data, 'text'));

        return ($title !== '' || $text !== '') ? new CalloutBlock($title, $text) : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function buildTermsBlock(array $data): ?TermsBlock
    {
        $items = [];
        foreach ($this->extractPairs($data['items'] ?? [], 'term', 'description') as $pair) {
            $items[] = ['term' => $pair[0], 'description' => $pair[1]];
        }

        return $items !== [] ? new TermsBlock($items) : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function buildFaqBlock(array $data): ?FaqBlock
    {
        $items = [];
        foreach ($this->extractPairs($data['items'] ?? [], 'question', 'answer') as $pair) {
            $items[] = ['question' => $pair[0], 'answer' => $pair[1]];
        }

        return $items !== [] ? new FaqBlock($items) : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function buildTableBlock(array $data): ?TableBlock
    {
        $rawHeaders = is_array($data['headers'] ?? null) ? $data['headers'] : [];
        $headers = array_values(array_map(static fn (mixed $v): string => is_string($v) ? trim($v) : '', $rawHeaders));

        $rawRows = is_array($data['rows'] ?? null) ? $data['rows'] : [];
        $rows = [];
        foreach ($rawRows as $rawRow) {
            if (!is_array($rawRow)) {
                continue;
            }
            $row = array_values(array_map(static fn (mixed $v): string => is_string($v) ? trim($v) : '', $rawRow));
            if (implode('', $row) !== '') {
                $rows[] = $row;
            }
        }

        return ($headers !== [] || $rows !== []) ? new TableBlock($headers, $rows) : null;
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    private function extractPairs(mixed $raw, string $firstKey, string $secondKey): array
    {
        if (!is_array($raw)) {
            return [];
        }
        $items = [];
        foreach ($raw as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $first = trim($this->stringVal($entry, $firstKey));
            $second = trim($this->stringVal($entry, $secondKey));
            if ($first !== '' || $second !== '') {
                $items[] = [$first, $second];
            }
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function stringVal(array $data, string $key): string
    {
        return is_string($data[$key] ?? null) ? $data[$key] : '';
    }
}
