<?php

declare(strict_types=1);

namespace App\Content;

/**
 * Accès aux contenus éditoriaux gérés dans /admin (articles, pages libres, auteurs, réalisations, fiches services).
 * Adaptateur vers les fonctions historiques de src/Cms (base MySQL ou fichiers JSON locaux).
 */
final class ContentLibrary
{
    public function __construct(private readonly string $serviceDetailsFile) {}

    /** @return array<string, array<string, mixed>> articles publiés (traduits), par slug */
    public function publishedArticles(): array
    {
        return \App\Content\Blog::published();
    }

    /** @return array<string, array<string, mixed>> tous les articles, brouillons compris (non traduits) */
    public function allArticles(): array
    {
        return \App\Content\Blog::all();
    }

    /**
     * @param array<string, mixed> $article
     *
     * @return array<string, mixed>
     */
    public function localizeArticle(array $article, string $lang): array
    {
        return \App\I18n\ContentTranslations::localizeArticle($article, $lang);
    }

    /** @return array<string, array<string, mixed>> pages libres publiées (ou toutes, brouillons compris) */
    public function pages(bool $withDrafts = false): array
    {
        return \App\Cms\CmsStore::pages($withDrafts);
    }

    /** @return array<string, mixed>|null textes traduits d'un contenu */
    public function translation(string $type, string $slug, string $lang): ?array
    {
        return \App\I18n\ContentTranslations::find($type, $slug, $lang);
    }

    public function cleanAuthorSlug(string $slug): string
    {
        return \App\Content\Authors::cleanSlug($slug);
    }

    /** @return array<string, mixed>|null auteur publié (traduit) */
    public function publishedAuthor(string $slug, string $lang): ?array
    {
        return \App\Content\Authors::publicFind($slug, $lang);
    }

    /** @return array<string, array<string, mixed>> tous les auteurs, fiches non publiées comprises */
    public function allAuthors(): array
    {
        return \App\Content\Authors::all();
    }

    /**
     * @param array<string, mixed> $author
     *
     * @return array<string, mixed>
     */
    public function localizeAuthor(array $author, string $lang): array
    {
        return \App\Content\Authors::localize($author, $lang);
    }

    /** @return array<string, array<string, mixed>> réalisations publiées, par slug */
    public function publishedCaseStudies(): array
    {
        return \App\Content\Portfolio::published();
    }

    /** @return array<string, array<string, mixed>> fiches détaillées des services (textes édités dans /admin appliqués) */
    public function serviceDetails(): array
    {
        $svc = [];
        require $this->serviceDetailsFile;

        return \App\I18n\ContentTranslations::localizeServicesDetail($svc);
    }
}
