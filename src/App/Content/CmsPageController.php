<?php

declare(strict_types=1);

namespace App\Content;

use App\Http\Controller\Controller;
use App\Http\Request;
use App\Http\Response;
use App\Http\RouteMatch;
use App\View\PageResponder;
use Closure;

/**
 * Page libre créée dans /admin et servie à /<slug> : page publiée (traduite), ou aperçu d'un brouillon.
 */
final class CmsPageController implements Controller
{
    private const TRANSLATED_FIELDS = ['title', 'h1', 'desc', 'nav', 'body'];

    /**
     * @param Closure(): string $pageLanguage
     */
    public function __construct(
        private readonly ContentLibrary $content,
        private readonly PreviewAccess $preview,
        private readonly PageResponder $pages,
        private readonly Closure $pageLanguage,
    ) {}

    public function __invoke(Request $request, RouteMatch $route): Response
    {
        $cached = $this->pages->cached($request, $route);
        if ($cached !== null) {
            return $cached;
        }

        $slug = $route->params['p'] ?? $request->query('p');
        $validSlug = (bool) preg_match('/^[a-z0-9-]+$/', $slug);
        $pages = $this->content->pages();
        $isPreview = false;
        if (!$validSlug || !isset($pages[$slug])) {
            $pages = $validSlug ? $this->content->pages(true) : [];
            if (!isset($pages[$slug]) || !$this->preview->allows('page', $slug, $request->query('preview'))) {
                return $this->pages->respond($request, $route, [], 'pages/404');
            }
            $isPreview = true;
        }

        $page = $pages[$slug];
        $lang = ($this->pageLanguage)();
        if ($lang !== 'fr') {
            $translation = $this->content->translation('page', $slug, $lang) ?? [];
            foreach (self::TRANSLATED_FIELDS as $field) {
                if (!empty($translation[$field]) && is_string($translation[$field])) {
                    $page[$field] = $translation[$field];
                }
            }
        }

        return $this->pages->respond(
            $request,
            $route,
            ['p' => $page, 'slug' => $slug, 'isPagePreview' => $isPreview] + ($isPreview ? ['noindex' => true] : []),
            null,
            $isPreview ? PreviewAccess::HEADERS : [],
        );
    }
}
