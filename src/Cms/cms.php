<?php
// Couche CMS : MySQL est la source de vérité lorsque config/app.php est configuré.
// Mode JSON conservé uniquement pour prévisualisation et transition sans interruption.

/** @deprecated Utiliser \App\Cms\CmsStore::databaseEnabled(). */
function cms_db_enabled(): bool  { return \App\Cms\CmsStore::databaseEnabled(); }
/** @deprecated Utiliser \App\Cms\CmsStore::database(). */
function cms_db(): PDO  { return \App\Cms\CmsStore::database(); }

/** @deprecated Utiliser \App\Cms\CmsStore::schemaGuard(). */
function pvs_schema_guard(): App\Infrastructure\Database\SchemaGuard  { return \App\Cms\CmsStore::schemaGuard(); }
/** @deprecated Utiliser \App\Cms\CmsStore::key(). */
function cms_key(string $f): string  { return \App\Cms\CmsStore::key($f); }
/** @deprecated Utiliser \App\Cms\CmsStore::json(). */
function cms_json(string $f, array $default = []): array  { return \App\Cms\CmsStore::json($f, $default); }
/** @deprecated Utiliser \App\Cms\CmsStore::save(). */
function cms_save(string $f, array $d): bool  { return \App\Cms\CmsStore::save($f, $d); }
/** @deprecated Utiliser \App\Cms\CmsStore::delete(). */
function cms_delete(string $f): bool  { return \App\Cms\CmsStore::delete($f); }
/** @deprecated Utiliser \App\Cms\CmsStore::records(). */
function cms_records(string $prefix): array  { return \App\Cms\CmsStore::records($prefix); }
/** @deprecated Utiliser \App\Cms\CmsStore::pages(). */
function cms_pages(bool $all = false): array  { return \App\Cms\CmsStore::pages($all); }
/** @deprecated Utiliser \App\Cms\TrustSettings::defaultReassuranceText(). */
function pvs_reassurance_default_text(string $lang = 'fr'): string  { return \App\Cms\TrustSettings::defaultReassuranceText($lang); }
/** @deprecated Utiliser \App\Cms\TrustSettings::reassuranceText(). */
function pvs_reassurance_text(?string $lang = null): string  { return \App\Cms\TrustSettings::reassuranceText($lang); }
/** @deprecated Utiliser \App\Cms\TrustSettings::all(). */
function pvs_trust_settings(): array  { return \App\Cms\TrustSettings::all(); }
/** @deprecated Utiliser \App\Cms\TrustSettings::save(). */
function pvs_save_trust_settings(array $patch): bool  { return \App\Cms\TrustSettings::save($patch); }
/** @deprecated Utiliser \App\Cms\CmsStore::clients(). */
function cms_clients(): array  { return \App\Cms\CmsStore::clients(); }

// Jeton HMAC signé pour prévisualiser un brouillon d'article ou de page sans le rendre public.
/** @deprecated Utiliser \App\Content\PreviewTokens::secret(). */
function pvs_preview_secret(): string  { return \App\Content\PreviewTokens::secret(); }

/** @deprecated Utiliser \App\Content\PreviewTokens::token(). */
function pvs_preview_token(string $type, string $slug): string  { return \App\Content\PreviewTokens::token($type, $slug); }

/** @deprecated Utiliser \App\Content\PreviewTokens::isValid(). */
function pvs_preview_token_ok(string $type, string $slug, string $given): bool  { return \App\Content\PreviewTokens::isValid($type, $slug, $given); }

