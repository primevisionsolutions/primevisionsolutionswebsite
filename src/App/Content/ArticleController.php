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
 * Article du blog (/blog/<slug>) : article publié, ou aperçu d'un brouillon (lien signé ou administrateur).
 */
final class ArticleController implements Controller
{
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

        $slug = $route->params['a'] ?? $request->query('a');
        $published = $this->content->publishedArticles();
        if (isset($published[$slug])) {
            $previewed = isset($request->query['preview']); // lien d'aperçu d'un article déjà publié
            $data = ['a' => $published[$slug], 'slug' => $slug, 'isPreview' => false] + ($previewed ? ['noindex' => true] : []);

            return $this->pages->respond($request, $route, $data, null, $previewed ? PreviewAccess::HEADERS : []);
        }

        $drafts = $this->content->allArticles();
        if (!isset($drafts[$slug]) || !$this->preview->allows('article', $slug, $request->query('preview'))) {
            return $this->pages->respond($request, $route, [], 'pages/404');
        }

        return $this->pages->respond($request, $route, [
            'a' => $this->content->localizeArticle($drafts[$slug], ($this->pageLanguage)()),
            'slug' => $slug,
            'isPreview' => true,
            'noindex' => true,
        ], null, PreviewAccess::HEADERS);
    }
}
