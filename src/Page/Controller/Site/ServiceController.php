<?php

declare(strict_types=1);

namespace App\Page\Controller\Site;

use App\Blog\Contract\PublishedArticleUrlCheckerInterface;
use App\Catalog\Contract\ServicePageInterface;
use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\SafeUrl;
use App\Core\View\ViewFactory;
use App\Seo\Contract\ContentSchemasInterface;
use App\Seo\Contract\PageSchemasInterface;

/**
 * Affiche les pages publiques de services à partir du catalogue et du contenu modifiable.
 */
final class ServiceController
{
    public function __construct(
        private readonly ServicePageInterface $servicePages,
        private readonly ContentReaderInterface $content,
        private readonly ViewFactory $views,
        private readonly PageSchemasInterface $pageSchemas,
        private readonly ContentSchemasInterface $contentSchemas,
        private readonly PublishedArticleUrlCheckerInterface $articleUrls,
    ) {
    }

    public function show(Request $request): Response
    {
        $slug = trim($request->path(), '/');
        $page = $this->servicePages->findBySlug($slug);
        if ($page === null) {
            return Response::html('', 404);
        }

        $contentPage = $page['contentPage'];
        $plans = $this->servicePages->plansForService($page['code']);
        $faqItems = $this->content->items($contentPage . '.questions.liste');
        $currentPath = '/' . $page['slug'];

        $html = $this->views->create($request)->render($page['template'], [
            'currentPath' => $currentPath,
            'serviceCode' => $page['code'],
            'serviceSlug' => $page['slug'],
            'contentPage' => $contentPage,
            'title' => $this->content->text($contentPage . '.referencement.titre'),
            'description' => $this->content->text($contentPage . '.referencement.description'),
            'hasTurnstile' => true,
            'pageStyles' => ['styles/pages/service.css', $page['stylesheet']],
            'plans' => $plans,
            'faqItems' => $faqItems,
            'leadTitleWithDot' => $page['leadTitleWithDot'],
            'links' => $this->loadLinks($contentPage, $page['links']),
            'structuredData' => $this->buildStructuredData($currentPath, $contentPage, $plans, $faqItems),
        ]);

        return Response::html($html);
    }

    /**
     * @param array{single: array<string, array{0: string, 1: string, 2: string, 3: string}>, groups: array<string, array{0: string, 1: string, 2: array<int, array{0: string, 1: string}>}>} $linkDefinitions
     * @return array<string, mixed>
     */
    private function loadLinks(string $contentPage, array $linkDefinitions): array
    {
        $sections = [];
        $loadSection = function (string $name) use ($contentPage, &$sections): array {
            if (!isset($sections[$name])) {
                $sections[$name] = $this->content->section($contentPage, $name);
            }

            return $sections[$name];
        };

        $links = [];
        foreach ($linkDefinitions['single'] as $key => [$section, $field, $fallbackUrl, $fallbackLabel]) {
            $data = $loadSection($section);
            $links[$key] = $this->extractLink($data[$field] ?? null, $fallbackUrl, $fallbackLabel);
        }
        foreach ($linkDefinitions['groups'] as $key => [$section, $prefix, $defaults]) {
            $links[$key] = $this->loadLinkGroup($loadSection($section), $prefix, $defaults, $key !== 'articles');
        }

        return $links;
    }

    /**
     * @param array<string, mixed> $section
     * @param array<int, array{0: string, 1: string}> $defaults
     * @return list<array{label: string, url: string}>
     */
    private function loadLinkGroup(array $section, string $prefix, array $defaults, bool $fallbackWhenHidden = true): array
    {
        $items = [];
        foreach ($defaults as $index => [$url, $label]) {
            $link = $this->extractLink($section[$prefix . $index] ?? null, $url, $label, $fallbackWhenHidden);
            if ($link['url'] !== '' && $link['label'] !== '') {
                $items[] = $link;
            }
        }

        return $items;
    }

    /**
     * @param list<array{code: string, price: int, formattedPrice: string, isMonthly: bool, isHighlighted: bool, name: string, tagline: string, delay: string, features: list<string>}> $plans
     * @param list<array<string, mixed>> $faqItems
     * @return array<string, mixed>
     */
    private function buildStructuredData(string $currentPath, string $contentPage, array $plans, array $faqItems): array
    {
        $name = $this->content->text($contentPage . '.ouverture.fil_courant');

        return $this->pageSchemas->graph(
            $this->pageSchemas->breadcrumbs($currentPath, [
                ['name' => $this->content->text($contentPage . '.ouverture.fil_accueil'), 'path' => '/'],
                ['name' => $this->content->text($contentPage . '.ouverture.fil_services'), 'path' => '/services'],
                ['name' => $name, 'path' => $currentPath],
            ]),
            $this->contentSchemas->service($currentPath, $name, $this->content->text($contentPage . '.ouverture.introduction'), $plans),
            $this->pageSchemas->faq($currentPath, $faqItems),
        );
    }

    /**
     * @return array{label: string, url: string}
     */
    private function extractLink(mixed $raw, string $fallbackUrl, string $fallbackLabel, bool $fallbackWhenHidden = true): array
    {
        $rawUrl = is_array($raw) && is_string($raw['url'] ?? null) ? trim($raw['url']) : '';
        $rawLabel = is_array($raw) ? trim((string) ($raw['label'] ?? '')) : '';
        if ($rawUrl !== '') {
            $candidateUrl = SafeUrl::sanitize($rawUrl, allowAnchor: true) ?? '';
            if ($candidateUrl !== '' && $this->articleUrls->isAccessibleUrl($candidateUrl)) {
                return [
                    'label' => $rawLabel !== '' ? $rawLabel : $fallbackLabel,
                    'url' => $candidateUrl,
                ];
            }
        }
        if (!$fallbackWhenHidden && is_array($raw)) {
            return ['label' => '', 'url' => ''];
        }

        return $this->articleUrls->isAccessibleUrl($fallbackUrl)
            ? ['label' => $fallbackLabel, 'url' => $fallbackUrl]
            : ['label' => '', 'url' => ''];
    }
}
