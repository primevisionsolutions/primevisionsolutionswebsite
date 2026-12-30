<?php

declare(strict_types=1);

namespace App\Blog\Block;

/**
 * Contrat d'un bloc structuré composant le contenu d'un article.
 */
interface ArticleBlockInterface
{
    public function type(): string;

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array;

    public function plainText(): string;
}
