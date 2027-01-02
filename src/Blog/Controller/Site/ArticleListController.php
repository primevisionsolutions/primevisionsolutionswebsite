<?php

declare(strict_types=1);

namespace App\Blog\Controller\Site;

use App\Blog\Dto\ArticleCard;
use App\Blog\Service\ArticleDirectory;
use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\SafeUrl;
use App\Core\View\ViewFactory;
use App\Localization\Contract\LocaleProviderInterface;
use App\Seo\Contract\ContentSchemasInterface;
use App\Seo\Contract\PageSchemasInterface;

/**
 * Affiche la page publique du blog, ses filtres et ses données structurées.
 */
final class ArticleListController
{
    private const string PATH = '/blog';

    public function __construct(
        private readonly ArticleDirectory $directory,
        private readonly ContentReaderInterface $content,
        private readonly ViewFactory $views,
        private readonly PageSchemasInterface $pageSchemas,
        private readonly ContentSchemasInterface $contentSchemas,
        private readonly LocaleProviderInterface $locales,
    ) {
    }

    public function index(Request $request): Response
    {
        $cards = $this->directory->cards($this->locales->current());
        $next = $this->content->section('blog', 'suite');

        $html = $this->views->create($request)->render('site/pages/blog/index', [
            'currentPath' => self::PATH,
            'title' => $this->content->text('blog.referencement.titre'),
            'description' => $this->content->text('blog.referencement.description'),
            'hasTurnstile' => true,
            'pageStyles' => ['styles/pages/service.css', 'styles/pages/blog.css'],
            'structuredData' => $this->buildStructuredData($cards),
            'cards' => $cards,
            'topics' => $this->directory->activeTopics($cards),
            'auditLink' => $this->readLink($next['carte_lien'] ?? null, '/audit-gratuit'),
            'nextLinks' => [
                $this->readLink($next['lien_1'] ?? null, '/tarifs'),
                $this->readLink($next['lien_2'] ?? null, '/realisations'),
                $this->readLink($next['lien_3'] ?? null, '/simulateur'),
            ],
        ]);

        return Response::html($html);
    }

    /**
     * @param list<ArticleCard> $cards
     * @return array<string, mixed>
     */
    private function buildStructuredData(array $cards): array
    {
        $posts = array_map(static fn (ArticleCard $card): array => [
            'path' => $card->url,
            'title' => $card->title,
            'publishedAt' => $card->publishedAtIso,
            'imagePath' => $card->coverUrl,
        ], $cards);

        return $this->pageSchemas->graph(
            $this->pageSchemas->breadcrumbs(self::PATH, [
                ['name' => $this->content->text('blog.ouverture.fil_accueil'), 'path' => '/'],
                ['name' => $this->content->text('blog.ouverture.fil_courant'), 'path' => self::PATH],
            ]),
            $this->contentSchemas->blog(
                self::PATH,
                $this->content->text('blog.ouverture.titre'),
                $this->content->text('blog.ouverture.introduction'),
                $posts,
            ),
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
