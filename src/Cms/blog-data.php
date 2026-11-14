<?php
// Blog : chaque article est un fichier dans includes/articles/ (un fichier = un article).
// Pour publier un nouvel article, copiez un fichier existant, changez le 'slug', les textes et la date :
// il apparaît automatiquement dans /blog, dans le sitemap et à l'adresse /blog/<slug>.

require_once __DIR__.'/cms.php';

// Tous les articles (code + tableau de bord), y compris brouillons, masqués et programmés : utilisé par /admin.
/** @deprecated Utiliser \App\Content\Blog::all(). */
function blog_all(): array  { return \App\Content\Blog::all(); }

// Articles visibles sur le site : ni brouillon ni masqué, date atteinte (une date future programme la publication).
/** @deprecated Utiliser \App\Content\Blog::published(). */
function blog_articles(?string $lang = null): array  { return \App\Content\Blog::published($lang); }

/** @deprecated Utiliser \App\Content\Blog::date(). */
function blog_date(string $d, ?string $lang = null): string  { return \App\Content\Blog::date($d, $lang); }

/** @deprecated Utiliser \App\Content\Blog::html(). */
function blog_html(array $a, array $tarifs, array $slugs): string  { return \App\Content\Blog::html($a, $tarifs, $slugs); }

/** @deprecated Utiliser \App\Content\Blog::minutes(). */
function blog_minutes(string $html): int  { return \App\Content\Blog::minutes($html); }

/** @deprecated Utiliser \App\Content\Blog::wordCount(). */
function blog_word_count(string $html): int  { return \App\Content\Blog::wordCount($html); }

/** @deprecated Utiliser \App\Content\Blog::revisions(). */
function blog_revisions(string $slug): array  { return \App\Content\Blog::revisions($slug); }

/** @deprecated Utiliser \App\Content\Blog::revisionFind(). */
function blog_revision_find(string $slug, string $revId): ?array  { return \App\Content\Blog::revisionFind($slug, $revId); }

/** @deprecated Utiliser \App\Content\Blog::revisionPush(). */
function blog_revision_push(string $slug, array $article, string $reason = 'Modification', ?array $author = null, int $maxKeep = 20): bool  { return \App\Content\Blog::revisionPush($slug, $article, $reason, $author, $maxKeep); }

/** @deprecated Utiliser \App\Content\Blog::slug(). */
function blog_slug(string $s): string  { return \App\Content\Blog::slug($s); }
