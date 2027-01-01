<?php

declare(strict_types=1);

namespace App\Page\Controller\Site;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View\ViewFactory;
use App\Localization\Contract\LocaleProviderInterface;
use App\Page\Dto\CustomPageView;
use App\Page\Service\CustomPageViewFactory;
use App\Seo\Contract\PageSchemasInterface;

/**
 * Affiche une page créée depuis le dashboard à l'adresse /{slug}.
 */
final class CustomPageController
{
    public function __construct(
        private readonly CustomPageViewFactory $factory,
        private readonly LocaleProviderInterface $locales,
        private readonly ContentReaderInterface $content,
        private readonly ViewFactory $views,
        private readonly PageSchemasInterface $pageSchemas,
    ) {
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        $page = $this->factory->create((string) ($params['slug'] ?? ''), $this->locales->current());
        $home = $this->content->text('commun.entete.fil_accueil');

        $response = Response::html($this->views->create($request)->render('site/pages/text/custom', [
            'currentPath' => $page->url,
            'title' => $page->seoTitle ?? $page->title . ' – Prime Vision Solutions',
            'description' => $page->summary,
            'isIndexable' => $page->isIndexable && !$page->isPreview,
            'structuredData' => $page->isPreview ? [] : $this->buildBreadcrumb($page, $home),
            'homeLabel' => $home,
            'page' => $page,
        ]));

        return $page->isPreview ? $response->withHeader('Cache-Control', 'private, no-store') : $response;
    }

    /** @return array<string, mixed> */
    private function buildBreadcrumb(CustomPageView $page, string $home): array
    {
        return $this->pageSchemas->graph($this->pageSchemas->breadcrumbs($page->url, [
            ['name' => $home, 'path' => '/'],
            ['name' => $page->title, 'path' => $page->url],
        ]));
    }
}
