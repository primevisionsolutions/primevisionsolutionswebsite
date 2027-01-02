<?php

declare(strict_types=1);

namespace App\Blog\Block;

/**
 * Bloc liste à puces contenant des éléments HTML nettoyés.
 */
final readonly class ListBlock implements ArticleBlockInterface
{
    /**
     * @param list<string> $items
     */
    public function __construct(
        public array $items,
    ) {
    }

    public function type(): string
    {
        return 'list';
    }

    public function toArray(): array
    {
        return [
            'type' => $this->type(),
            'data' => ['items' => $this->items],
        ];
    }

    public function plainText(): string
    {
        $parts = array_map(
            static fn (string $item): string => trim(html_entity_decode(strip_tags($item), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            $this->items,
        );

        return implode(' ', array_filter($parts, static fn (string $p): bool => $p !== ''));
    }
}
