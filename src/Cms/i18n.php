<?php
// Système d'édition intégrale des textes/prix du site + Multilingue piloté depuis le tableau de bord.
// Source de vérité : MySQL (tables site_languages, site_texts, site_article_translations + cms_records),
// avec repli transparent sur fichiers JSON locaux si aucune base MySQL n'est configurée en développement.

define('PVS_LANG_COOKIE', 'pv_lang');

/** @deprecated Utiliser \App\I18n\Languages::available(). */
function pvs_available_languages(): array  { return \App\I18n\Languages::available(); }

/** @deprecated Utiliser \App\I18n\Languages::flagSvg(). */
function pvs_flag_svg(string $langOrFlag, int $w = 20): string  { return \App\I18n\Languages::flagSvg($langOrFlag, $w); }

/** @deprecated Utiliser \App\I18n\Languages::ensureTables(). */
function pvs_i18n_ensure_tables(): bool  { return \App\I18n\Languages::ensureTables(); }

/** @deprecated Utiliser \App\I18n\Languages::resetCache(). */
function pvs_i18n_reset_cache(): void  { \App\I18n\Languages::resetCache(); }

/** @deprecated Utiliser \App\I18n\Languages::all(). */
function pvs_languages(): array  { return \App\I18n\Languages::all(); }

/** @deprecated Utiliser \App\I18n\Languages::active(). */
function pvs_active_languages(): array  { return \App\I18n\Languages::active(); }

/** @deprecated Utiliser \App\I18n\Languages::indexable(). */
function pvs_indexable_languages(): array  { return \App\I18n\Languages::indexable(); }

/** @deprecated Utiliser \App\I18n\Languages::isLangIndexable(). */
function pvs_is_lang_indexable(?string $lang = null): bool  { return \App\I18n\Languages::isLangIndexable($lang); }

/** @deprecated Utiliser \App\I18n\Languages::hasMultilingual(). */
function pvs_has_multilingual(): bool  { return \App\I18n\Languages::hasMultilingual(); }

/** @deprecated Utiliser \App\I18n\Languages::addLanguage(). */
function pvs_add_language(string $code, bool $activate = true, ?bool $indexable = null): bool  { return \App\I18n\Languages::addLanguage($code, $activate, $indexable); }

/** @deprecated Utiliser \App\I18n\Languages::toggleLanguageIndexing(). */
function pvs_toggle_language_indexing(string $code, bool $indexable): bool  { return \App\I18n\Languages::toggleLanguageIndexing($code, $indexable); }

/** @deprecated Utiliser \App\I18n\Languages::toggleLanguage(). */
function pvs_toggle_language(string $code, bool $active): bool  { return \App\I18n\Languages::toggleLanguage($code, $active); }

/** @deprecated Utiliser \App\I18n\Languages::deleteLanguage(). */
function pvs_delete_language(string $code): bool  { return \App\I18n\Languages::deleteLanguage($code); }

/** @deprecated Utiliser \App\I18n\Languages::detectBrowserLang(). */
function pvs_detect_browser_lang(?string $acceptHeader = null): ?string  { return \App\I18n\Languages::detectBrowserLang($acceptHeader); }

/** @deprecated Utiliser \App\I18n\Languages::boot(). */
function pvs_boot_locale(): string  { return \App\I18n\Languages::boot(); }

/** @deprecated Utiliser \App\I18n\Languages::current(). */
function pvs_current_lang(): string  { return \App\I18n\Languages::current(); }

/** @deprecated Utiliser \App\I18n\Languages::langDir(). */
function pvs_lang_dir(?string $lang = null): string  { return \App\I18n\Languages::langDir($lang); }

/** @deprecated Utiliser \App\I18n\Languages::ogLocale(). */
function pvs_og_locale(?string $lang = null): string  { return \App\I18n\Languages::ogLocale($lang); }

/** @deprecated Utiliser \App\I18n\Languages::bcp47Lang(). */
function pvs_bcp47_lang(?string $lang = null): string  { return \App\I18n\Languages::bcp47Lang($lang); }

/** @deprecated Utiliser \App\I18n\Languages::canonicalForLang(). */
function pvs_canonical_for_lang(string $baseCanonical, ?string $lang = null): string  { return \App\I18n\Languages::canonicalForLang($baseCanonical, $lang); }

/** @deprecated Utiliser \App\I18n\Languages::langSwitchUrl(). */
function pvs_lang_switch_url(string $targetLang): string  { return \App\I18n\Languages::langSwitchUrl($targetLang); }

/** @deprecated Utiliser \App\I18n\SiteTexts::registry(). */
function pvs_texts_registry(): array  { return \App\I18n\SiteTexts::registry(); }

/** @deprecated Utiliser \App\I18n\SiteTexts::flatDefinitions(). */
function pvs_texts_flat_defs(): array  { return \App\I18n\SiteTexts::flatDefinitions(); }

/** @deprecated Utiliser \App\I18n\SiteTexts::cleanPlainText(). */
function pvs_clean_plain_text(string $val, bool|int $multilineOrMax = false, int|bool $maxLenOrSingle = 500): string  { return \App\I18n\SiteTexts::cleanPlainText($val, $multilineOrMax, $maxLenOrSingle); }

/** @deprecated Utiliser \App\I18n\SiteTexts::storedTexts(). */
function pvs_db_texts_for_lang(string $lang): array  { return \App\I18n\SiteTexts::storedTexts($lang); }

/** @deprecated Utiliser \App\I18n\SiteTexts::save(). */
function pvs_save_site_texts(string $lang, array $entries): bool  { return \App\I18n\SiteTexts::save($lang, $entries); }

/** @deprecated Utiliser \App\I18n\SiteTexts::get(). */
function t(string $key, ?string $fallback = null, ?string $lang = null): string  { return \App\I18n\SiteTexts::get($key, $fallback, $lang); }

/** @deprecated Utiliser \App\I18n\ContentTranslations::localizedCatalog(). */
function pvs_localized_catalog(array $baseCatalog, string $lang): array  { return \App\I18n\ContentTranslations::localizedCatalog($baseCatalog, $lang); }

/** @deprecated Utiliser \App\I18n\ContentTranslations::builtinServicesDetail(). */
function pvs_builtin_services_detail(string $lang): array  { return \App\I18n\ContentTranslations::builtinServicesDetail($lang); }

/** @deprecated Utiliser \App\I18n\ContentTranslations::builtinServicesDetailEn(). */
function pvs_builtin_services_detail_en(): array  { return \App\I18n\ContentTranslations::builtinServicesDetailEn(); }

/** @deprecated Utiliser \App\I18n\ContentTranslations::builtinArticleTranslation(). */
function pvs_builtin_article_translation(string $slug, string $lang): ?array  { return \App\I18n\ContentTranslations::builtinArticleTranslation($slug, $lang); }

/** @deprecated Utiliser \App\I18n\ContentTranslations::localizeServicesDetail(). */
function pvs_localize_services_detail(array $svcMap, ?string $lang = null): array  { return \App\I18n\ContentTranslations::localizeServicesDetail($svcMap, $lang); }

// =============================================================================
// TRADUCTIONS D'ARTICLES DE BLOG & DE PAGES CMS
// =============================================================================

/** @deprecated Utiliser \App\I18n\ContentTranslations::find(). */
function pvs_entity_translation(string $entityType, string $slug, string $lang): ?array  { return \App\I18n\ContentTranslations::find($entityType, $slug, $lang); }

/** @deprecated Utiliser \App\I18n\ContentTranslations::translatedLanguages(). */
function pvs_entity_translated_langs(string $entityType, string $slug): array  { return \App\I18n\ContentTranslations::translatedLanguages($entityType, $slug); }

/** @deprecated Utiliser \App\I18n\ContentTranslations::save(). */
function pvs_save_entity_translation(string $entityType, string $slug, string $lang, array $payload): bool  { return \App\I18n\ContentTranslations::save($entityType, $slug, $lang, $payload); }

/** @deprecated Utiliser \App\I18n\ContentTranslations::deleteAll(). */
function pvs_delete_entity_translations(string $entityType, string $slug, ?string $onlyLang = null): bool  { return \App\I18n\ContentTranslations::deleteAll($entityType, $slug, $onlyLang); }

/** @deprecated Utiliser \App\I18n\ContentTranslations::localizeArticle(). */
function blog_localize_article(array $a, ?string $lang = null): array  { return \App\I18n\ContentTranslations::localizeArticle($a, $lang); }

/** @deprecated Utiliser \App\I18n\SiteTexts::seedDefaults(). */
function pvs_seed_default_texts(string $lang): int  { return \App\I18n\SiteTexts::seedDefaults($lang); }

