<?php

declare(strict_types=1);

namespace App\Blog\Controller\Site;

use App\Blog\Dto\ArticleView;
use App\Blog\Service\ArticleViewFactory;
use App\Content\Contract\ContentReaderInterface;
use App\Core\Config\Config;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\SafeUrl;
use App\Core\View\ViewFactory;
use App\Localization\Contract\LocaleProviderInterface;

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
        private readonly Config $config,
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
        $baseUrl = rtrim($this->config->string('url', 'http://localhost'), '/');
        $pageUrl = $baseUrl . $article->url;
        $posting = [
            '@type' => 'BlogPosting',
            '@id' => $pageUrl . '#article',
            'headline' => $article->title,
            'description' => $article->summary,
            'url' => $pageUrl,
            'datePublished' => $article->publishedAtIso,
            'dateModified' => $article->modifiedAtIso,
            'inLanguage' => $locale,
            'author' => $article->authorName !== null
                ? ['@type' => 'Person', 'name' => $article->authorName]
                : ['@type' => 'Organization', 'name' => 'Prime Vision Solutions', 'url' => $baseUrl . '/'],
        ];
        if ($article->coverUrl !== null) {
            $posting['image'] = $baseUrl . $article->coverUrl;
        }

        $graph = [
            [
                '@type' => 'BreadcrumbList',
                '@id' => $pageUrl . '#breadcrumb',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => $this->content->text('blog.ouverture.fil_accueil', $locale), 'item' => $baseUrl . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $this->content->text('blog.ouverture.fil_courant', $locale), 'item' => $baseUrl . '/blog'],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $article->topicLabel, 'item' => $pageUrl],
                ],
            ],
            $posting,
        ];
        if (($faq = $this->faqEntities($article->faqItems)) !== []) {
            $graph[] = ['@type' => 'FAQPage', '@id' => $pageUrl . '#faq', 'mainEntity' => $faq];
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    /**
     * @param list<array{question: string, answer: string}> $items
     * @return list<array<string, mixed>>
     */
    private function faqEntities(array $items): array
    {
        $entities = [];
        foreach ($items as $item) {
            $question = trim($item['question']);
            $answer = trim($item['answer']);
            if ($question !== '' && $answer !== '') {
                $entities[] = [
                    '@type' => 'Question',
                    'name' => $question,
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
                ];
            }
        }

        return $entities;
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
