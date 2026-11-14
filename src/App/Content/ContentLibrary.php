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
        return blog_articles();
    }

    /** @return array<string, array<string, mixed>> tous les articles, brouillons compris (non traduits) */
    public function allArticles(): array
    {
        return blog_all();
    }

    /**
     * @param array<string, mixed> $article
     *
     * @return array<string, mixed>
     */
    public function localizeArticle(array $article, string $lang): array
    {
        return blog_localize_article($article, $lang);
    }

    /** @return array<string, array<string, mixed>> pages libres publiées (ou toutes, brouillons compris) */
    public function pages(bool $withDrafts = false): array
    {
        return cms_pages($withDrafts);
    }

    /** @return array<string, mixed>|null textes traduits d'un contenu */
    public function translation(string $type, string $slug, string $lang): ?array
    {
        return pvs_entity_translation($type, $slug, $lang);
    }

    public function cleanAuthorSlug(string $slug): string
    {
        return pvs_author_clean_slug($slug);
    }

    /** @return array<string, mixed>|null auteur publié (traduit) */
    public function publishedAuthor(string $slug, string $lang): ?array
    {
        return pvs_author_public_find($slug, $lang);
    }

    /** @return array<string, array<string, mixed>> tous les auteurs, fiches non publiées comprises */
    public function allAuthors(): array
    {
        return pvs_authors_all();
    }

    /**
     * @param array<string, mixed> $author
     *
     * @return array<string, mixed>
     */
    public function localizeAuthor(array $author, string $lang): array
    {
        return pvs_author_localize($author, $lang);
    }

    /** @return array<string, array<string, mixed>> réalisations publiées, par slug */
    public function publishedCaseStudies(): array
    {
        return real_public();
    }

    /** @return array<string, array<string, mixed>> fiches détaillées des services (textes édités dans /admin appliqués) */
    public function serviceDetails(): array
    {
        $svc = [];
        require $this->serviceDetailsFile;

        return pvs_localize_services_detail($svc);
    }
}
