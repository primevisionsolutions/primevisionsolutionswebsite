<?php

declare(strict_types=1);

namespace App\Blog\Dto;

use App\Blog\Block\ArticleBlockInterface;

/**
 * Porte l'ensemble des données prêtes à afficher pour la page d'un article.
 */
final readonly class ArticleView
{
    /**
     * @param list<array{type: string, block: ArticleBlockInterface, anchor: ?string}> $blocks
     * @param list<array{id: string, title: string}> $toc
     * @param list<array{question: string, answer: string}> $faqItems
     * @param array{code: string, name: string, phrase: string, formattedPrice: string, isMonthly: bool, serviceUrl: string, contactUrl: string}|null $serviceBox
     * @param list<ArticleCard> $relatedArticles
     */
    public function __construct(
        public int $id,
        public string $slug,
        public string $url,
        public string $shareUrl,
        public string $topic,
        public string $topicLabel,
        public string $title,
        public string $summary,
        public ?string $seoTitle,
        public bool $isIndexable,
        public bool $isPreview,
        public string $publishedAtIso,
        public string $publishedAtFrench,
        public string $modifiedAtIso,
        public int $readingMinutes,
        public ?string $coverUrl,
        public ?string $coverSrcset,
        public ?string $coverAlt,
        public ?int $coverWidth,
        public ?int $coverHeight,
        public ?string $leadHtml,
        public array $blocks,
        public array $toc,
        public array $faqItems,
        public ?array $serviceBox,
        public ?string $authorName,
        public array $relatedArticles,
        public string $serviceCodeForLead,
        public string $nextCardVariant,
    ) {
    }
}
