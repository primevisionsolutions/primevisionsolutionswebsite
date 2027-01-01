<?php

declare(strict_types=1);

namespace App\Blog\Service;

use App\Blog\Dto\ArticleCard;
use App\Blog\Entity\Article;
use App\Blog\Repository\PublishedArticleRepository;

/**
 * Sélectionne jusqu'à trois articles en ligne à lire ensuite : choisis, puis même sujet, puis plus récents.
 */
final class RelatedArticles
{
    private const int LIMIT = 3;

    public function __construct(
        private readonly PublishedArticleRepository $articles,
        private readonly ArticleDirectory $directory,
    ) {
    }

    /**
     * @return list<ArticleCard>
     */
    public function forArticle(Article $current, string $locale = 'fr'): array
    {
        $all = $this->articles->findAll();
        $selected = $this->select($current, $all);
        if ($selected === []) {
            return [];
        }

        $translations = $this->articles->findTranslations(
            array_map(static fn (Article $article): int => $article->id, $selected),
            $locale,
        );

        $cards = [];
        foreach ($selected as $article) {
            $translation = $translations[$article->id] ?? null;
            if ($translation !== null) {
                $cards[] = $this->directory->buildCardFromEntity($article, $translation, $locale, 'wide');
            }
        }

        $span = count($cards) === self::LIMIT ? 'narrow' : 'wide';
        if ($span === 'wide') {
            return $cards;
        }

        return array_map(
            fn (ArticleCard $card): ArticleCard => new ArticleCard(
                id: $card->id,
                slug: $card->slug,
                url: $card->url,
                topic: $card->topic,
                topicLabel: $card->topicLabel,
                title: $card->title,
                summary: $card->summary,
                publishedAtIso: $card->publishedAtIso,
                publishedAtFrench: $card->publishedAtFrench,
                readingMinutes: $card->readingMinutes,
                coverUrl: $card->coverUrl,
                coverSrcset: $card->coverSrcset,
                coverAlt: $card->coverAlt,
                coverWidth: $card->coverWidth,
                coverHeight: $card->coverHeight,
                gridSpan: $span,
                searchText: $card->searchText,
            ),
            $cards,
        );
    }

    /**
     * @param list<Article> $all
     * @return list<Article>
     */
    private function select(Article $current, array $all): array
    {
        $byId = [];
        foreach ($all as $article) {
            $byId[$article->id] = $article;
        }

        $picked = [];
        $push = function (Article $candidate) use (&$picked, $current): void {
            if ($candidate->id === $current->id || isset($picked[$candidate->id]) || count($picked) >= self::LIMIT) {
                return;
            }
            $picked[$candidate->id] = $candidate;
        };

        foreach ($current->relatedArticleIds as $id) {
            if (isset($byId[$id])) {
                $push($byId[$id]);
            }
        }
        foreach ($all as $article) {
            if ($article->topic === $current->topic) {
                $push($article);
            }
        }
        foreach ($all as $article) {
            $push($article);
        }

        return array_values($picked);
    }
}
