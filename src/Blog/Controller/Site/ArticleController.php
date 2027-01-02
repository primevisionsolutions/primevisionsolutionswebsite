<?php

declare(strict_types=1);

namespace App\Blog\Controller\Site;

use App\Blog\Dto\ArticleView;
use App\Blog\Service\ArticleViewFactory;
use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\SafeUrl;
use App\Core\View\ViewFactory;
use App\Localization\Contract\LocaleProviderInterface;
use App\Seo\Contract\ContentSchemasInterface;
use App\Seo\Contract\PageSchemasInterface;

/**
 * Affiche la page publique d'un article (ou son aperçu privé pour un compte connecté) et ses données structurées.
 */
final class ArticleController
{
    public function __construct(
        private readonly ArticleViewFactory $factory,
        private readonly ContentReaderInterface $content,
        private readonly LocaleProviderInterface $locales,
        private readonly ViewFactory $views,
        private readonly PageSchemasInterface $pageSchemas,
        private readonly ContentSchemasInterface $contentSchemas,
    ) {
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        $slug = (string) ($params['slug'] ?? '');
        $locale = $this->locales->current();
        $article = $this->factory->create($slug, $locale);
        $title = ($article->seoTitle !== null && trim($article->seoTitle) !== '')
            ? $article->seoTitle
            : $article->title . ' – Prime Vision Solutions';
        $nextSection = $article->nextCardVariant === 'audit' ? 'carte_audit' : 'carte_simulateur';
        $next = $this->content->section('article', $nextSection, $locale);

        $html = $this->views->create($request)->render('site/pages/article/show', [
            'currentPath' => $article->url,
            'title' => $title,
            'description' => $article->summary,
            'isIndexable' => $article->isIndexable && !$article->isPreview,
            'hasTurnstile' => true,
            'pageStyles' => ['styles/pages/service.css', 'styles/pages/blog.css', 'styles/pages/article.css'],
            'shareImage' => $article->coverUrl !== null
                ? ['src' => $article->coverUrl, 'width' => $article->coverWidth, 'height' => $article->coverHeight, 'alt' => $article->coverAlt]
                : null,
            'articleDates' => ['published' => $article->publishedAtIso, 'modified' => $article->modifiedAtIso],
            'structuredData' => $article->isPreview ? [] : $this->buildStructuredData($article, $locale),
            'article' => $article,
            'nextCard' => [
                'auditLink' => $this->readLink($next['carte_lien'] ?? null, '/audit-gratuit'),
                'cardText' => trim((string) ($next['carte_texte'] ?? '')),
                'pillsLabel' => trim((string) ($next['liens_label'] ?? '')),
                'nextLinks' => [
                    $this->readLink($next['lien_1'] ?? null, '/tarifs'),
                    $this->readLink($next['lien_2'] ?? null, '/realisations'),
                    $this->readLink($next['lien_3'] ?? null, '/simulateur'),
                ],
            ],
        ]);

        $response = Response::html($html);

        return $article->isPreview ? $response->withHeader('Cache-Control', 'private, no-store') : $response;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildStructuredData(ArticleView $article, string $locale): array
    {
        return $this->pageSchemas->graph(
            $this->pageSchemas->breadcrumbs($article->url, [
                ['name' => $this->content->text('blog.ouverture.fil_accueil', $locale), 'path' => '/'],
                ['name' => $this->content->text('blog.ouverture.fil_courant', $locale), 'path' => '/blog'],
                ['name' => $article->topicLabel, 'path' => $article->url],
            ]),
            $this->contentSchemas->blogPosting(
                path: $article->url,
                title: $article->title,
                summary: $article->summary,
                publishedAt: $article->publishedAtIso,
                modifiedAt: $article->modifiedAtIso,
                authorName: $article->authorName,
                imagePath: $article->coverUrl,
            ),
            $this->pageSchemas->faq($article->url, $article->faqItems, 'answer'),
        );
    }

    /**
     * @return array{label: string, url: string}
     */
    private function readLink(mixed $value, string $fallbackUrl): array
    {
        $link = is_array($value) ? $value : [];

        return [
            'label' => trim((string) ($link['label'] ?? '')),
            'url' => SafeUrl::sanitize(is_string($link['url'] ?? null) ? $link['url'] : null, allowAnchor: true) ?? $fallbackUrl,
        ];
    }
}
