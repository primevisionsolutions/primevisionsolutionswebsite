<?php
declare(strict_types=1);

/** @deprecated Utiliser \App\Seo\InternalLinks::interactiveTools(). */
function pvs_interactive_tools(?string $lang = null): array  { return \App\Seo\InternalLinks::interactiveTools($lang); }

/** @deprecated Utiliser \App\Seo\InternalLinks::defaultSeoLinks(). */
function pvs_default_seo_links(): array  { return \App\Seo\InternalLinks::defaultSeoLinks(); }

/** @deprecated Utiliser \App\Seo\InternalLinks::enabled(). */
function pvs_seo_links_enabled(): bool  { return \App\Seo\InternalLinks::enabled(); }

/** @deprecated Utiliser \App\Seo\InternalLinks::normStrList(). */
function pvs_norm_str_list(mixed $arr, string $pattern = '/^[a-z0-9:\/_-]+$/'): array  { return \App\Seo\InternalLinks::normStrList($arr, $pattern); }

/** @deprecated Utiliser \App\Seo\InternalLinks::config(). */
function pvs_seo_links_config(): array  { return \App\Seo\InternalLinks::config(); }

/** @deprecated Utiliser \App\Seo\InternalLinks::resetCache(). */
function pvs_seo_links_reset_cache(): void  { \App\Seo\InternalLinks::resetCache(); }

/** @deprecated Utiliser \App\Seo\InternalLinks::saveSeoLinks(). */
function pvs_save_seo_links(array $cfg): bool  { return \App\Seo\InternalLinks::saveSeoLinks($cfg); }

/** @deprecated Utiliser \App\Seo\InternalLinks::live(). */
function pvs_seo_links_live(): array  { return \App\Seo\InternalLinks::live(); }

/** @deprecated Utiliser \App\Seo\InternalLinks::syncArticleLinks(). */
function pvs_sync_article_links(string $articleSlug, array $serviceKeys, array $relatedArticleSlugs): bool  { return \App\Seo\InternalLinks::syncArticleLinks($articleSlug, $serviceKeys, $relatedArticleSlugs); }

/** @deprecated Utiliser \App\Seo\InternalLinks::syncRealisationLinks(). */
function pvs_sync_realisation_links(string $realSlug, array $serviceKeys): bool  { return \App\Seo\InternalLinks::syncRealisationLinks($realSlug, $serviceKeys); }

/** @deprecated Utiliser \App\Seo\InternalLinks::syncPageLinks(). */
function pvs_sync_page_links(string $pageSlug, array $serviceKeys, array $articleSlugs, array $exampleRefs): bool  { return \App\Seo\InternalLinks::syncPageLinks($pageSlug, $serviceKeys, $articleSlugs, $exampleRefs); }

/** @deprecated Utiliser \App\Seo\InternalLinks::resolvePublicExamples(). */
function pvs_resolve_public_examples(array $refs, ?string $lang = null, string $excludeSelf = ''): array  { return \App\Seo\InternalLinks::resolvePublicExamples($refs, $lang, $excludeSelf); }

/** @deprecated Utiliser \App\Seo\InternalLinks::linksForService(). */
function pvs_links_for_service(string $svcKey, ?string $lang = null): array  { return \App\Seo\InternalLinks::linksForService($svcKey, $lang); }

/** @deprecated Utiliser \App\Seo\InternalLinks::articleServiceKeys(). */
function pvs_article_service_keys(string $articleSlug, ?string $fallbackSvc = null): array  { return \App\Seo\InternalLinks::articleServiceKeys($articleSlug, $fallbackSvc); }

/** @deprecated Utiliser \App\Seo\InternalLinks::realisationServiceKeys(). */
function pvs_realisation_service_keys(string $realSlug, ?string $fallbackSvc = null): array  { return \App\Seo\InternalLinks::realisationServiceKeys($realSlug, $fallbackSvc); }

/** @deprecated Utiliser \App\Seo\InternalLinks::pickRelatedArticles(). */
function pvs_pick_related_articles(array $preferredSlugs, array $serviceKeys, string $excludeSlug = '', ?string $lang = null, int $max = 3): array  { return \App\Seo\InternalLinks::pickRelatedArticles($preferredSlugs, $serviceKeys, $excludeSlug, $lang, $max); }

/** @deprecated Utiliser \App\Seo\InternalLinks::linksForArticle(). */
function pvs_links_for_article(string $articleSlug, ?string $fallbackSvc = null, ?string $lang = null): array  { return \App\Seo\InternalLinks::linksForArticle($articleSlug, $fallbackSvc, $lang); }

/** @deprecated Utiliser \App\Seo\InternalLinks::linksForRealisation(). */
function pvs_links_for_realisation(string $realSlug, ?string $fallbackSvc = null, ?string $lang = null): array  { return \App\Seo\InternalLinks::linksForRealisation($realSlug, $fallbackSvc, $lang); }

/** @deprecated Utiliser \App\Seo\InternalLinks::linksForCmsPage(). */
function pvs_links_for_cms_page(string $pageSlug, ?string $lang = null): array  { return \App\Seo\InternalLinks::linksForCmsPage($pageSlug, $lang); }
