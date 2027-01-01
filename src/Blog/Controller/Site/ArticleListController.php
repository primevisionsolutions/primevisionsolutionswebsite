<?php

declare(strict_types=1);

namespace App\Blog\Controller\Site;

use App\Blog\Dto\ArticleCard;
use App\Blog\Service\ArticleDirectory;
use App\Content\Contract\ContentReaderInterface;
use App\Core\Config\Config;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\SafeUrl;
use App\Core\View\ViewFactory;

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
        private readonly Config $config,
    ) {
    }

    public function index(Request $request): Response
    {
        $cards = $this->directory->cards();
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
        $baseUrl = rtrim($this->config->string('url', 'http://localhost'), '/');
        $pageUrl = $baseUrl . self::PATH;
        $blogPosts = [];
        foreach ($cards as $card) {
            $post = [
                '@type' => 'BlogPosting',
                'headline' => $card->title,
                'url' => $baseUrl . $card->url,
                'datePublished' => $card->publishedAtIso,
            ];
            if ($card->coverUrl !== null) {
                $post['image'] = $baseUrl . $card->coverUrl;
            }
            $blogPosts[] = $post;
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'BreadcrumbList',
                    '@id' => $pageUrl . '#breadcrumb',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => $this->content->text('blog.ouverture.fil_accueil'), 'item' => $baseUrl . '/'],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => $this->content->text('blog.ouverture.fil_courant'), 'item' => $pageUrl],
                    ],
                ],
                [
                    '@type' => 'Blog',
                    '@id' => $pageUrl . '#blog',
                    'url' => $pageUrl,
                    'name' => $this->content->text('blog.ouverture.titre'),
                    'description' => $this->content->text('blog.ouverture.introduction'),
                    'blogPost' => $blogPosts,
                ],
            ],
        ];
    }

    /**
     * @return array{label: string, url: string}
     */
    private function readLink(mixed $value, string $fallbackUrl): array
    {
        $url = is_array($value) ? trim((string) ($value['url'] ?? '')) : '';
        $safe = $url !== '' ? SafeUrl::href($url) : null;

        return [
            'label' => is_array($value) ? trim((string) ($value['label'] ?? '')) : '',
            'url' => $safe ?? $fallbackUrl,
        ];
    }
}
