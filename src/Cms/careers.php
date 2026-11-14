<?php
declare(strict_types=1);

/**
 * Carrières, Offres d'emploi & Candidatures — Prime Vision Solutions
 * - Stockage hybride : MySQL / MariaDB / SQLite (si BD configurée) + fallback JSON local (storage/data/careers/)
 * - Stockage sécurisé des CV hors de /public/ (storage/data/careers/cv/) avec vérification MIME réelle + octets magiques
 * - Envoi de 2 e-mails transactionnels modernes (HTML + texte brut + pièce jointe MIME pour les RH) :
 *   1) Notification RH vers contact@primevisionsolutions.com
 *   2) Accusé de réception candidat depuis no-reply@primevisionsolutions.fr
 */

require_once __DIR__.'/cms.php';
require_once dirname(__DIR__).'/Core/Security.php';

if (!defined('CAREERS_RECRUITMENT_EMAIL')) {
  define('CAREERS_RECRUITMENT_EMAIL', 'contact@primevisionsolutions.com');
}
if (!defined('CAREERS_NOREPLY_EMAIL')) {
  define('CAREERS_NOREPLY_EMAIL', 'no-reply@primevisionsolutions.fr');
}
if (!defined('CAREERS_MAX_CV_BYTES')) {
  define('CAREERS_MAX_CV_BYTES', 5 * 1024 * 1024); // 5 Mo max
}

// =========================================================================
// 1. RÉPERTOIRES PROTÉGÉS & TABLES SQL
// =========================================================================

/** @deprecated Utiliser \App\Careers\CareerStore::storageDir(). */
function careers_storage_dir(string $sub = ''): string  { return \App\Careers\CareerStore::storageDir($sub); }

/** @deprecated Utiliser \App\Careers\CareerStore::cvDir(). */
function careers_cv_dir(): string  { return \App\Careers\CareerStore::cvDir(); }

/** @deprecated Utiliser \App\Careers\CareerStore::ensureTables(). */
function careers_ensure_tables(): bool  { return \App\Careers\CareerStore::ensureTables(); }

// =========================================================================
// 2. INITIALISATION AUTOMATIQUE DES OFFRES DE DÉMONSTRATION
// =========================================================================

/** @deprecated Utiliser \App\Careers\CareerStore::seedCatalog(). */
function careers_seed_catalog(): array  { return \App\Careers\CareerStore::seedCatalog(); }

/** @deprecated Utiliser \App\Careers\CareerStore::ensureSeeded(). */
function careers_ensure_seeded(): void  { \App\Careers\CareerStore::ensureSeeded(); }

/** @deprecated Utiliser \App\Careers\CareerStore::seedDefaults(). */
function careers_seed_defaults(bool $overwrite = false): int  { return \App\Careers\CareerStore::seedDefaults($overwrite); }

// =========================================================================
// 3. NORMALISATION & LECTURE / ÉCRITURE DES OFFRES D'EMPLOI
// =========================================================================

/** @deprecated Utiliser \App\Careers\CareerStore::cleanSlug(). */
function careers_clean_slug(string $s): string  { return \App\Careers\CareerStore::cleanSlug($s); }

/** @deprecated Utiliser \App\Careers\CareerStore::slugify(). */
function careers_slugify(string $text): string  { return \App\Careers\CareerStore::slugify($text); }

/** @deprecated Utiliser \App\Careers\CareerStore::parseLines(). */
function careers_parse_lines(mixed $val): array  { return \App\Careers\CareerStore::parseLines($val); }

/** @deprecated Utiliser \App\Careers\CareerStore::parseSkills(). */
function careers_parse_skills(string $skills): array  { return \App\Careers\CareerStore::parseSkills($skills); }

/** @deprecated Utiliser \App\Careers\CareerStore::normalizeOffer(). */
function careers_normalize_offer(array $r): array  { return \App\Careers\CareerStore::normalizeOffer($r); }

/** @deprecated Utiliser \App\Careers\CareerStore::localizeOffer(). */
function careers_localize_offer(array $offer, ?string $lang = null): array  { return \App\Careers\CareerStore::localizeOffer($offer, $lang); }

/** @deprecated Utiliser \App\Careers\CareerStore::offersRawAll(). */
function careers_offers_raw_all(bool $autoSeed = true): array  { return \App\Careers\CareerStore::offersRawAll($autoSeed); }

/** @deprecated Utiliser \App\Careers\CareerStore::offerRawFind(). */
function careers_offer_raw_find(string $slug): ?array  { return \App\Careers\CareerStore::offerRawFind($slug); }

/** @deprecated Utiliser \App\Careers\CareerStore::offersAll(). */
function careers_offers_all(?string $lang = null): array  { return \App\Careers\CareerStore::offersAll($lang); }

/** @deprecated Utiliser \App\Careers\CareerStore::offersPublished(). */
function careers_offers_published(?string $lang = null): array  { return \App\Careers\CareerStore::offersPublished($lang); }

/** @deprecated Utiliser \App\Careers\CareerStore::seoTitle(). */
function careers_seo_title(array $offer, ?string $lang = null): string  { return \App\Careers\CareerStore::seoTitle($offer, $lang); }

/** @deprecated Utiliser \App\Careers\CareerStore::offerFind(). */
function careers_offer_find(string $slug, bool $onlyPublished = false, ?string $lang = null): ?array  { return \App\Careers\CareerStore::offerFind($slug, $onlyPublished, $lang); }

/** @deprecated Utiliser \App\Careers\CareerStore::offerSave(). */
function careers_offer_save(array $input, string $originalSlug = ''): bool  { return \App\Careers\CareerStore::offerSave($input, $originalSlug); }

/** @deprecated Utiliser \App\Careers\CareerStore::offerDelete(). */
function careers_offer_delete(string $slug): bool  { return \App\Careers\CareerStore::offerDelete($slug); }

// =========================================================================
// 4. VALIDATION & STOCKAGE SÉCURISÉ DU CV
// =========================================================================

/** @deprecated Utiliser \App\Careers\CareerStore::validateCv(). */
function careers_validate_cv(array $file): array  { return \App\Careers\CareerStore::validateCv($file); }

/** @deprecated Utiliser \App\Careers\CareerStore::storeCv(). */
function careers_store_cv(array $validated): ?string  { return \App\Careers\CareerStore::storeCv($validated); }

/** @deprecated Utiliser \App\Careers\CareerStore::cvPath(). */
function careers_cv_path(string $storedName): ?string  { return \App\Careers\CareerStore::cvPath($storedName); }

/** @deprecated Utiliser \App\Careers\CareerStore::formatBytes(). */
function careers_format_bytes(int $bytes): string  { return \App\Careers\CareerStore::formatBytes($bytes); }

// =========================================================================
// 5. GESTION DES CANDIDATURES (ENREGISTREMENT, CONSULTATION, STATUT, EXPORT)
// =========================================================================

/** @deprecated Utiliser \App\Careers\CareerStore::generateAppReference(). */
function careers_generate_app_reference(): string  { return \App\Careers\CareerStore::generateAppReference(); }

/** @deprecated Utiliser \App\Careers\CareerStore::submitApplication(). */
function careers_submit_application(array $data, array $offer): ?array  { return \App\Careers\CareerStore::submitApplication($data, $offer); }

/** @deprecated Utiliser \App\Careers\CareerStore::applicationsList(). */
function careers_applications_list(array $filters = []): array  { return \App\Careers\CareerStore::applicationsList($filters); }

/** @deprecated Utiliser \App\Careers\CareerStore::applicationFind(). */
function careers_application_find(int $id): ?array  { return \App\Careers\CareerStore::applicationFind($id); }

/** @deprecated Utiliser \App\Careers\CareerStore::applicationUpdate(). */
function careers_application_update(int $id, string $status, string $notes): bool  { return \App\Careers\CareerStore::applicationUpdate($id, $status, $notes); }

/** @deprecated Utiliser \App\Careers\CareerStore::applicationDelete(). */
function careers_application_delete(int $id): bool  { return \App\Careers\CareerStore::applicationDelete($id); }

/** @deprecated Utiliser \App\Careers\CareerStore::applicationCounts(). */
function careers_application_counts(): array  { return \App\Careers\CareerStore::applicationCounts(); }

/** @deprecated Utiliser \App\Careers\CareerStore::applicationCountsByOffer(). */
function careers_application_counts_by_offer(): array  { return \App\Careers\CareerStore::applicationCountsByOffer(); }

/** @deprecated Utiliser \App\Careers\CareerStore::newApplicationsCount(). */
function careers_new_applications_count(): int  { return \App\Careers\CareerStore::newApplicationsCount(); }

// =========================================================================
// 6. MOTEUR D'E-MAILS TRANSACTIONNELS MODERNES (MIME + HTML + TEXTE + PJ CV)
// =========================================================================

/** @deprecated Utiliser \App\Careers\CareerMailer::encodeHeaderUtf8(). */
function careers_encode_header_utf8(string $value): string  { return \App\Careers\CareerMailer::encodeHeaderUtf8($value); }

/** @deprecated Utiliser \App\Careers\CareerMailer::sendMimeMail(). */
function careers_send_mime_mail(
  string $to,
  string $fromEmail,
  string $fromName,
  string $replyTo,
  string $subject,
  string $plainBody,
  string $htmlBody,
  ?array $attachment = null
): bool  { return \App\Careers\CareerMailer::sendMimeMail($to, $fromEmail, $fromName, $replyTo, $subject, $plainBody, $htmlBody, $attachment); }

/** @deprecated Utiliser \App\Careers\CareerMailer::emailShellHtml(). */
function careers_email_shell_html(string $preheader, string $badge, string $headline, string $subline, string $innerHtml, string $footerNote): string  { return \App\Careers\CareerMailer::emailShellHtml($preheader, $badge, $headline, $subline, $innerHtml, $footerNote); }

/** @deprecated Utiliser \App\Careers\CareerMailer::sendAdminEmail(). */
function careers_send_admin_email(array $app, array $offer): bool  { return \App\Careers\CareerMailer::sendAdminEmail($app, $offer); }

/** @deprecated Utiliser \App\Careers\CareerMailer::sendCandidateEmail(). */
function careers_send_candidate_email(array $app, array $offer): bool  { return \App\Careers\CareerMailer::sendCandidateEmail($app, $offer); }
