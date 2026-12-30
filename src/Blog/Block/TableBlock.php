<?php

declare(strict_types=1);

namespace App\Blog\Block;

/**
 * Bloc tableau à en-têtes et lignes de cellules.
 */
final readonly class TableBlock implements ArticleBlockInterface
{
    /**
     * @param list<string> $headers
     * @param list<list<string>> $rows
     */
    public function __construct(
        public array $headers,
        public array $rows,
    ) {
    }

    public function type(): string
    {
        return 'table';
    }

    public function toArray(): array
    {
        return [
            'type' => $this->type(),
            'data' => [
                'headers' => $this->headers,
                'rows' => $this->rows,
            ],
        ];
    }

    public function plainText(): string
    {
        $parts = $this->headers;
        foreach ($this->rows as $row) {
            foreach ($row as $cell) {
                $parts[] = $cell;
            }
        }

        return trim(implode(' ', $parts));
    }
}
