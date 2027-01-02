<?php

declare(strict_types=1);

namespace App\Blog\Service;

use App\Blog\Dto\ArticleCard;
use App\Blog\Entity\Article;
use App\Blog\Entity\ArticleTranslation;
use App\Blog\Repository\PublishedArticleRepository;
use App\Content\Contract\ContentReaderInterface;
use App\Media\Contract\MediaStorageInterface;
use App\Shared\Text\ParisDate;

/**
 * Prépare les cartes des articles en ligne, leurs largeurs de grille et les sujets actifs du blog.
 */
final class ArticleDirectory
{
    /** Ordre des sujets dans le filtre, identique à la maquette 16. */
    private const array TOPIC_ORDER = ['mobile', 'app', 'ai', 'shop', 'ux', 'data', 'maint', 'seo', 'web'];

    public function __construct(
        private readonly PublishedArticleRepository $articles,
        private readonly MediaStorageInterface $media,
        private readonly ContentReaderInterface $content,
        private readonly ParisDate $dates,
    ) {
    }

    /**
     * @return list<ArticleCard>
     */
    public function cards(string $locale = 'fr'): array
    {
        $articles = $this->articles->findAll();
        $translations = $this->articles->findTranslations(
            array_map(static fn (Article $article): int => $article->id, $articles),
            $locale,
        );

        $visible = [];
        foreach ($articles as $article) {
            $translation = $translations[$article->id] ?? null;
            if ($translation !== null) {
                $visible[] = [$article, $translation];
            }
        }

        $spans = $this->computeSpans(max(0, count($visible) - 1));
        $cards = [];
        foreach ($visible as $index => [$article, $translation]) {
            $span = $index === 0 ? 'wide' : ($spans[$index - 1] ?? 'wide');
            $cards[] = $this->buildCard($article, $translation, $locale, $span);
        }

        return $cards;
    }

    /**
     * Retourne les sujets ayant au moins un article en ligne, dans l'ordre de la maquette.
     *
     * @param list<ArticleCard> $cards
     * @return list<array{code: string, label: string}>
     */
    public function activeTopics(array $cards): array
    {
        $present = [];
        foreach ($cards as $card) {
            $present[$card->topic] = $card->topicLabel;
        }

        $topics = [];
        foreach (self::TOPIC_ORDER as $code) {
            if (isset($present[$code])) {
                $topics[] = ['code' => $code, 'label' => $present[$code]];
            }
        }

        return $topics;
    }

    /**
     * Reproduit le calcul de largeurs la() de la maquette 16 : lignes alternées de 2 (wide) et 3 (narrow).
     *
     * @return list<string>
     */
    public function computeSpans(int $count): array
    {
        $spans = [];
        $remaining = $count;
        $pair = 2;
        while ($remaining > 0) {
            $take = ($remaining === 4 || $remaining < 3) ? min(2, $remaining) : $pair;
            for ($j = 0; $j < $take; $j++) {
                $spans[] = $take === 3 ? 'narrow' : 'wide';
            }
            $remaining -= $take;
            $pair = 5 - $pair;
        }

        return $spans;
    }

    /**
     * Construit une carte prête à afficher à partir d'un article et de sa traduction.
     */
    public function buildCardFromEntity(Article $article, ArticleTranslation $translation, string $locale, string $span = 'wide'): ArticleCard
    {
        return $this->buildCard($article, $translation, $locale, $span);
    }

    /**
     * @return array{src: ?string, srcset: ?string, alt: ?string, width: ?int, height: ?int}
     */
    public function coverForMedia(?int $mediaId, string $locale): array
    {
        return $this->coverData($mediaId, $locale);
    }

    private function buildCard(Article $article, ArticleTranslation $translation, string $locale, string $span): ArticleCard
    {
        $topicCode = $article->topic->value;
        $topicLabel = $this->topicLabel($topicCode, $locale);
        $cover = $this->coverData($article->coverMediaId, $locale);
        $searchText = trim($topicLabel . ' ' . $translation->title . ' ' . $translation->summary);

        return new ArticleCard(
            id: $article->id,
            slug: $article->slug,
            url: '/blog/' . $article->slug,
            topic: $topicCode,
            topicLabel: $topicLabel,
            title: $translation->title,
            summary: $translation->summary,
            publishedAtIso: $this->dates->toIsoDate($article->publishedAt),
            publishedAtFrench: $this->dates->toLocalizedDate($article->publishedAt, $locale),
            readingMinutes: $article->readingMinutes,
            coverUrl: $cover['src'],
            coverSrcset: $cover['srcset'],
            coverAlt: $cover['alt'],
            coverWidth: $cover['width'],
            coverHeight: $cover['height'],
            gridSpan: $span,
            searchText: $searchText,
        );
    }

    /**
     * @return array{src: ?string, srcset: ?string, alt: ?string, width: ?int, height: ?int}
     */
    private function coverData(?int $mediaId, string $locale): array
    {
        $media = $mediaId !== null ? $this->media->find($mediaId) : null;
        if ($media === null) {
            return ['src' => null, 'srcset' => null, 'alt' => null, 'width' => null, 'height' => null];
        }

        $alt = $this->media->findAlt($media->id, $locale);
        if ($alt === null || trim($alt) === '') {
            $alt = $this->media->findAlt($media->id, 'fr') ?? '';
        }

        return [
            'src' => '/media/' . ltrim($media->path, '/'),
            'srcset' => $this->media->srcset($media->path, $media->width),
            'alt' => trim($alt),
            'width' => $media->width,
            'height' => $media->height,
        ];
    }

    private function topicLabel(string $code, string $locale): string
    {
        return $this->content->text('blog.sujets.' . $code, $locale);
    }
}
