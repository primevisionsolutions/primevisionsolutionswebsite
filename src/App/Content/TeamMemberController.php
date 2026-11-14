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
 * Fiche publique d'un auteur / membre de l'équipe (/equipe/<slug>, EEAT). 404 si l'affichage des auteurs est
 * désactivé ou si la fiche n'est pas publiée, sauf aperçu (lien signé ou administrateur).
 */
final class TeamMemberController implements Controller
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

        $lang = ($this->pageLanguage)();
        $slug = $this->content->cleanAuthorSlug($route->params['m'] ?? $request->query('m'));
        $author = $slug !== '' ? $this->content->publishedAuthor($slug, $lang) : null;
        if ($author !== null) {
            return $this->pages->respond($request, $route, ['author' => $author, 'curLang' => $lang, 'isPreview' => false]);
        }

        $all = $slug !== '' ? $this->content->allAuthors() : [];
        if (!isset($all[$slug]) || !$this->preview->allows('author', $slug, $request->query('preview'))) {
            return $this->pages->respond($request, $route, [], 'pages/404');
        }

        return $this->pages->respond($request, $route, [
            'author' => $this->content->localizeAuthor($all[$slug], $lang),
            'curLang' => $lang,
            'isPreview' => true,
            'noindex' => true,
        ], null, PreviewAccess::HEADERS);
    }
}
