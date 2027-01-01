<?php

declare(strict_types=1);

namespace App\Blog\Service;

use App\Account\Contract\CurrentAccountInterface;
use App\Blog\Block\ArticleBlockCodec;
use App\Blog\Block\ArticleBlockInterface;
use App\Blog\Block\CalloutBlock;
use App\Blog\Block\FaqBlock;
use App\Blog\Block\Heading2Block;
use App\Blog\Block\Heading3Block;
use App\Blog\Block\ListBlock;
use App\Blog\Block\ParagraphBlock;
use App\Blog\Block\TableBlock;
use App\Blog\Block\TermsBlock;
use App\Blog\Dto\ArticleView;
use App\Blog\Entity\Article;
use App\Blog\Repository\ArticleRepository;
use App\Blog\Repository\PublishedArticleRepository;
use App\Catalog\Contract\PriceProviderInterface;
use App\Catalog\Contract\ServicePageInterface;
use App\Content\Contract\ContentReaderInterface;
use App\Content\Contract\TokenReplacerInterface;
use App\Core\Config\Config;
use App\Core\Http\HttpException;
use App\Shared\Text\ParisDate;
use App\Team\Contract\TeamMemberProviderInterface;

/**
 * Construit le modèle de vue complet d'un article (en ligne ou en aperçu pour un compte connecté).
 */
final class ArticleViewFactory
{
    private const string NBSP = "\u{00A0}";

    public function __construct(
        private readonly PublishedArticleRepository $published,
        private readonly ArticleRepository $allArticles,
        private readonly CurrentAccountInterface $currentAccount,
        private readonly ArticleBlockCodec $codec,
        private readonly TokenReplacerInterface $tokens,
        private readonly TableOfContents $toc,
        private readonly RelatedArticles $related,
        private readonly ArticleDirectory $directory,
        private readonly TeamMemberProviderInterface $team,
        private readonly PriceProviderInterface $prices,
        private readonly ServicePageInterface $servicePages,
        private readonly ContentReaderInterface $content,
        private readonly ParisDate $dates,
        private readonly Config $config,
    ) {
    }

    public function create(string $slug, string $locale = 'fr'): ArticleView
    {
        [$article, $isPreview] = $this->resolveArticle($slug);
        $translation = $this->published->findTranslations([$article->id], $locale)[$article->id] ?? null;
        if ($translation === null) {
            throw new HttpException(404, 'Article introuvable.');
        }

        $blocks = array_map($this->replaceBlockTokens(...), $this->codec->decodeStored($translation->bodyJson));
        [$leadHtml, $bodyBlocks] = $this->extractLead($blocks);
        $tocData = $this->toc->build($bodyBlocks);
        $cover = $this->directory->coverForMedia($article->coverMediaId, $locale);
        $topic = $article->topic->value;
        $publishedIso = $this->dates->toIsoDate($article->publishedAt);
        $modifiedIso = $this->dates->toIsoDate($article->updatedAt);
        $baseUrl = rtrim($this->config->string('url', 'http://localhost'), '/');

        return new ArticleView(
            id: $article->id,
            slug: $article->slug,
            url: '/blog/' . $article->slug,
            shareUrl: $baseUrl . '/blog/' . $article->slug,
            topic: $topic,
            topicLabel: $this->content->text('blog.sujets.' . $topic, $locale),
            title: $translation->title,
            summary: $translation->summary,
            seoTitle: $translation->seoTitle,
            isIndexable: $article->isIndexable,
            isPreview: $isPreview,
            publishedAtIso: $publishedIso,
            publishedAtFrench: $this->dates->toFrenchDate($article->publishedAt ?? $article->updatedAt),
            modifiedAtIso: $modifiedIso !== '' ? $modifiedIso : $publishedIso,
            readingMinutes: $article->readingMinutes,
            coverUrl: $cover['src'],
            coverSrcset: $cover['srcset'],
            coverAlt: $cover['alt'],
            coverWidth: $cover['width'],
            coverHeight: $cover['height'],
            leadHtml: $leadHtml,
            blocks: $tocData['bodyBlocks'],
            toc: $tocData['entries'],
            faqItems: $this->collectFaqItems($bodyBlocks),
            serviceBox: $this->buildServiceBox($article->serviceCode, $locale),
            authorName: $article->authorId !== null ? $this->team->findVisibleNameById($article->authorId) : null,
            relatedArticles: $this->related->forArticle($article, $locale),
            serviceCodeForLead: $article->serviceCode ?? 'blog',
            nextCardVariant: in_array($topic, ['maint', 'seo'], true) ? 'audit' : 'simulateur',
        );
    }

    /**
     * @return array{0: Article, 1: bool}
     */
    private function resolveArticle(string $slug): array
    {
        $online = $this->published->findBySlug($slug);
        if ($online !== null) {
            return [$online, false];
        }
        if ($this->currentAccount->account() === null) {
            throw new HttpException(404, 'Article introuvable.');
        }
        $preview = $this->allArticles->findBySlug($slug);
        if ($preview === null) {
            throw new HttpException(404, 'Article introuvable.');
        }

        return [$preview, true];
    }

    /**
     * @param list<ArticleBlockInterface> $blocks
     * @return array{0: ?string, 1: list<ArticleBlockInterface>}
     */
    private function extractLead(array $blocks): array
    {
        if ($blocks !== [] && $blocks[0] instanceof ParagraphBlock) {
            return [$blocks[0]->html, array_slice($blocks, 1)];
        }

        return [null, $blocks];
    }

    private function replaceBlockTokens(ArticleBlockInterface $block): ArticleBlockInterface
    {
        $r = $this->tokens->replace(...);

        return match ($block::class) {
            ParagraphBlock::class => new ParagraphBlock($r($block->html)),
            Heading2Block::class => new Heading2Block($r($block->text)),
            Heading3Block::class => new Heading3Block($r($block->text)),
            ListBlock::class => new ListBlock(array_map($r, $block->items)),
            CalloutBlock::class => new CalloutBlock($r($block->title), $r($block->text)),
            TermsBlock::class => new TermsBlock(array_map(
                static fn (array $item): array => ['term' => $r($item['term']), 'description' => $r($item['description'])],
                $block->items,
            )),
            TableBlock::class => new TableBlock(
                array_map($r, $block->headers),
                array_map(static fn (array $row): array => array_map($r, $row), $block->rows),
            ),
            FaqBlock::class => new FaqBlock(array_map(
                static fn (array $item): array => ['question' => $r($item['question']), 'answer' => $r($item['answer'])],
                $block->items,
            )),
            default => $block,
        };
    }

    /**
     * @param list<ArticleBlockInterface> $blocks
     * @return list<array{question: string, answer: string}>
     */
    private function collectFaqItems(array $blocks): array
    {
        $items = [];
        foreach ($blocks as $block) {
            if ($block instanceof FaqBlock) {
                foreach ($block->items as $item) {
                    $items[] = $item;
                }
            }
        }

        return $items;
    }

    /**
     * @return array{code: string, name: string, phrase: string, formattedPrice: string, isMonthly: bool, serviceUrl: string, contactUrl: string}|null
     */
    private function buildServiceBox(?string $serviceCode, string $locale): ?array
    {
        if ($serviceCode === null || $serviceCode === '') {
            return null;
        }
        $page = $this->servicePages->findByCode($serviceCode);
        if ($page === null) {
            return null;
        }
        $price = $this->prices->startingPrice($serviceCode);

        return [
            'code' => $serviceCode,
            'name' => $this->content->text('tarifs.services.' . $serviceCode . '_nom', $locale),
            'phrase' => $this->content->text('tarifs.services.' . $serviceCode . '_phrase', $locale),
            'formattedPrice' => number_format($price, 0, ',', self::NBSP) . self::NBSP . '€',
            'isMonthly' => $serviceCode === 'maint',
            'serviceUrl' => '/' . ltrim($page['slug'], '/'),
            'contactUrl' => '/contact?service=' . rawurlencode($serviceCode),
        ];
    }
}
