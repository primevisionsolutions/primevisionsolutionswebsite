<?php
declare(strict_types=1);

/** @deprecated Utiliser \App\Content\Authors::enabled(). */
function pvs_authors_enabled(): bool  { return \App\Content\Authors::enabled(); }

/** @deprecated Utiliser \App\Content\Authors::cleanSlug(). */
function pvs_author_clean_slug(string $s): string  { return \App\Content\Authors::cleanSlug($s); }

/** @deprecated Utiliser \App\Content\Authors::photoOk(). */
function pvs_author_photo_ok(string $f): bool  { return \App\Content\Authors::photoOk($f); }

/** @deprecated Utiliser \App\Content\Authors::photoUrl(). */
function pvs_author_photo_url(string $f): string  { return \App\Content\Authors::photoUrl($f); }

/** @deprecated Utiliser \App\Content\Authors::initials(). */
function pvs_author_initials(string $name): string  { return \App\Content\Authors::initials($name); }

/** @deprecated Utiliser \App\Content\Authors::normalize(). */
function pvs_author_normalize(array $raw): ?array  { return \App\Content\Authors::normalize($raw); }

/** @deprecated Utiliser \App\Content\Authors::all(). */
function pvs_authors_all(): array  { return \App\Content\Authors::all(); }

/** @deprecated Utiliser \App\Content\Authors::saveAll(). */
function pvs_authors_save_all(array $authors): bool  { return \App\Content\Authors::saveAll($authors); }

/** @deprecated Utiliser \App\Content\Authors::localize(). */
function pvs_author_localize(array $a, ?string $lang = null): array  { return \App\Content\Authors::localize($a, $lang); }

/** @deprecated Utiliser \App\Content\Authors::published(). */
function pvs_authors_published(?string $lang = null): array  { return \App\Content\Authors::published($lang); }

/** @deprecated Utiliser \App\Content\Authors::publicFind(). */
function pvs_author_public_find(string $slug, ?string $lang = null): ?array  { return \App\Content\Authors::publicFind($slug, $lang); }

/** @deprecated Utiliser \App\Content\Authors::seoTitle(). */
function pvs_author_seo_title(array $author): string  { return \App\Content\Authors::seoTitle($author); }

/** @deprecated Utiliser \App\Content\Authors::articleAuthorsMap(). */
function pvs_article_authors_map(): array  { return \App\Content\Authors::articleAuthorsMap(); }

/** @deprecated Utiliser \App\Content\Authors::saveArticleAuthorMeta(). */
function pvs_save_article_author_meta(string $articleSlug, string $authorSlug, string $reviewedBySlug): bool  { return \App\Content\Authors::saveArticleAuthorMeta($articleSlug, $authorSlug, $reviewedBySlug); }

/** @deprecated Utiliser \App\Content\Authors::articlesByAuthor(). */
function pvs_articles_by_author(string $authorSlug, ?string $lang = null): array  { return \App\Content\Authors::articlesByAuthor($authorSlug, $lang); }
