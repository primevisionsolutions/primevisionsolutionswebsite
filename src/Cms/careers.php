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

function careers_storage_dir(string $sub = ''): string {
  $base = STORAGE_PATH.'/data/careers';
  if (!is_dir($base)) {
    @mkdir($base, 0750, true);
  }
  $ht = $base.'/.htaccess';
  if (!is_file($ht)) {
    @file_put_contents($ht, "Require all denied\n<IfModule !mod_authz_core.c>\n  Order deny,allow\n  Deny from all\n</IfModule>\n");
  }
  if ($sub === '') return $base;
  $dir = $base.'/'.trim($sub, '/');
  if (!is_dir($dir)) {
    @mkdir($dir, 0750, true);
  }
  return $dir;
}

function careers_cv_dir(): string {
  return careers_storage_dir('cv');
}

function careers_ensure_tables(): bool {
  static $ready = null;
  if ($ready !== null) return $ready;
  if (!cms_db_enabled()) {
    $ready = false;
    return false;
  }
  if (pvs_schema_guard()->isVerified('careers', __FILE__)) {
    $ready = true;
    return true;
  }
  try {
    $pdo    = cms_db();
    $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
      $pdo->exec('CREATE TABLE IF NOT EXISTS career_offers (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        slug TEXT NOT NULL UNIQUE,
        reference TEXT NOT NULL DEFAULT "",
        title TEXT NOT NULL,
        meta_title TEXT NOT NULL DEFAULT "",
        department TEXT NOT NULL DEFAULT "Ingénierie & Tech",
        contract_type TEXT NOT NULL DEFAULT "CDI",
        location TEXT NOT NULL DEFAULT "Paris (75008)",
        remote_policy TEXT NOT NULL DEFAULT "Télétravail possible",
        work_hours TEXT NOT NULL DEFAULT "35h / semaine",
        salary TEXT NOT NULL DEFAULT "Selon l’expérience",
        experience TEXT NOT NULL DEFAULT "",
        skills TEXT NOT NULL DEFAULT "",
        summary TEXT NOT NULL DEFAULT "",
        description TEXT NOT NULL DEFAULT "",
        missions_json TEXT NOT NULL DEFAULT "[]",
        profile_json TEXT NOT NULL DEFAULT "[]",
        benefits_json TEXT NOT NULL DEFAULT "[]",
        translations_json TEXT NULL,
        is_featured INTEGER NOT NULL DEFAULT 0,
        status TEXT NOT NULL DEFAULT "published",
        published_at TEXT NOT NULL,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
      )');
      $pdo->exec('CREATE TABLE IF NOT EXISTS career_applications (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        reference TEXT NOT NULL UNIQUE,
        offer_id INTEGER NULL,
        offer_slug TEXT NOT NULL,
        offer_title TEXT NOT NULL,
        offer_ref TEXT NOT NULL DEFAULT "",
        civility TEXT NOT NULL DEFAULT "",
        last_name TEXT NOT NULL,
        first_name TEXT NOT NULL,
        email TEXT NOT NULL,
        phone TEXT NOT NULL,
        message TEXT NULL,
        cv_original_name TEXT NOT NULL,
        cv_stored_name TEXT NOT NULL,
        cv_mime TEXT NOT NULL,
        cv_size INTEGER NOT NULL DEFAULT 0,
        lang_code TEXT NOT NULL DEFAULT "fr",
        status TEXT NOT NULL DEFAULT "new",
        internal_notes TEXT NULL,
        admin_mail_sent INTEGER NOT NULL DEFAULT 0,
        candidate_mail_sent INTEGER NOT NULL DEFAULT 0,
        consent_at TEXT NULL,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
      )');
    } else {
      $pdo->exec("CREATE TABLE IF NOT EXISTS `career_offers` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `slug` VARCHAR(120) NOT NULL,
        `reference` VARCHAR(40) NOT NULL DEFAULT '',
        `title` VARCHAR(180) NOT NULL,
        `meta_title` VARCHAR(180) NOT NULL DEFAULT '',
        `department` VARCHAR(90) NOT NULL DEFAULT 'Ingénierie & Tech',
        `contract_type` VARCHAR(60) NOT NULL DEFAULT 'CDI',
        `location` VARCHAR(120) NOT NULL DEFAULT 'Paris (75008)',
        `remote_policy` VARCHAR(100) NOT NULL DEFAULT 'Télétravail possible',
        `work_hours` VARCHAR(60) NOT NULL DEFAULT '35h / semaine',
        `salary` VARCHAR(140) NOT NULL DEFAULT 'Selon l’expérience',
        `experience` VARCHAR(90) NOT NULL DEFAULT '',
        `skills` VARCHAR(450) NOT NULL DEFAULT '',
        `summary` VARCHAR(360) NOT NULL DEFAULT '',
        `description` MEDIUMTEXT NOT NULL,
        `missions_json` TEXT NOT NULL,
        `profile_json` TEXT NOT NULL,
        `benefits_json` TEXT NOT NULL,
        `translations_json` LONGTEXT DEFAULT NULL,
        `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
        `status` ENUM('published','draft','closed') NOT NULL DEFAULT 'published',
        `published_at` DATE NOT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_career_offers_slug` (`slug`),
        KEY `idx_career_offers_status_pub` (`status`, `published_at`)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

      $pdo->exec("CREATE TABLE IF NOT EXISTS `career_applications` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `reference` VARCHAR(40) NOT NULL,
        `offer_id` BIGINT UNSIGNED DEFAULT NULL,
        `offer_slug` VARCHAR(120) NOT NULL,
        `offer_title` VARCHAR(180) NOT NULL,
        `offer_ref` VARCHAR(40) NOT NULL DEFAULT '',
        `civility` VARCHAR(12) NOT NULL DEFAULT '',
        `last_name` VARCHAR(100) NOT NULL,
        `first_name` VARCHAR(100) NOT NULL,
        `email` VARCHAR(254) NOT NULL,
        `phone` VARCHAR(50) NOT NULL,
        `message` TEXT DEFAULT NULL,
        `cv_original_name` VARCHAR(255) NOT NULL,
        `cv_stored_name` VARCHAR(255) NOT NULL,
        `cv_mime` VARCHAR(120) NOT NULL,
        `cv_size` INT UNSIGNED NOT NULL DEFAULT 0,
        `lang_code` VARCHAR(10) NOT NULL DEFAULT 'fr',
        `status` ENUM('new','shortlisted','interview','offer','hired','rejected','spam') NOT NULL DEFAULT 'new',
        `internal_notes` TEXT DEFAULT NULL,
        `admin_mail_sent` TINYINT(1) NOT NULL DEFAULT 0,
        `candidate_mail_sent` TINYINT(1) NOT NULL DEFAULT 0,
        `consent_at` DATETIME DEFAULT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_career_app_ref` (`reference`),
        KEY `idx_career_app_offer` (`offer_slug`, `created_at`),
        KEY `idx_career_app_status` (`status`, `created_at`),
        KEY `idx_career_app_email` (`email`)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    // Mise à niveau douce : ajout idempotent de meta_title sur les bases existantes (A4)
    $hasMetaCol = false;
    if ($driver === 'sqlite') {
      foreach ($pdo->query("PRAGMA table_info(career_offers)")->fetchAll() as $col) {
        if (($col['name'] ?? '') === 'meta_title') { $hasMetaCol = true; break; }
      }
      if (!$hasMetaCol) {
        $pdo->exec('ALTER TABLE career_offers ADD COLUMN meta_title TEXT NOT NULL DEFAULT ""');
      }
    } else {
      $stCol = $pdo->query("SHOW COLUMNS FROM `career_offers` LIKE 'meta_title'");
      if (!$stCol || !$stCol->fetch()) {
        $pdo->exec("ALTER TABLE `career_offers` ADD COLUMN `meta_title` VARCHAR(180) NOT NULL DEFAULT '' AFTER `title`");
      }
    }
    pvs_schema_guard()->markVerified('careers', __FILE__);
    $ready = true;
  } catch (Throwable $e) {
    error_log('[PVS Careers DB] '.$e->getMessage());
    $ready = false;
  }
  return $ready;
}

// =========================================================================
// 2. INITIALISATION AUTOMATIQUE DES OFFRES DE DÉMONSTRATION
// =========================================================================

/** @return list<array<string,mixed>> */
function careers_seed_catalog(): array {
  $file = ROOT_PATH.'/content/careers-seed.php';
  $list = is_file($file) ? require $file : [];
  return is_array($list) ? array_values($list) : [];
}

function careers_ensure_seeded(): void {
  static $checked = false;
  if ($checked) return;
  $checked = true;

  $meta = cms_json('careers_meta.json');
  if (!empty($meta['seeded'])) {
    return;
  }
  $existing = careers_offers_raw_all(false);
  if (!$existing) {
    careers_seed_defaults(false);
  }
  cms_save('careers_meta.json', [
    'seeded'    => true,
    'seeded_at' => date('c'),
  ]);
}

function careers_seed_defaults(bool $overwrite = false): int {
  $inserted = 0;
  foreach (careers_seed_catalog() as $offer) {
    $slug = careers_clean_slug((string)($offer['slug'] ?? ''));
    if ($slug === '') continue;
    $found = careers_offer_raw_find($slug);
    if ($found && !$overwrite) {
      continue;
    }
    $offer['_seed'] = true;
    if (careers_offer_save($offer, $found ? $slug : '')) {
      $inserted++;
    }
  }
  cms_save('careers_meta.json', [
    'seeded'    => true,
    'seeded_at' => date('c'),
  ]);
  return $inserted;
}

// =========================================================================
// 3. NORMALISATION & LECTURE / ÉCRITURE DES OFFRES D'EMPLOI
// =========================================================================

function careers_clean_slug(string $s): string {
  $s = strtolower(trim($s));
  return preg_match('/^[a-z0-9][a-z0-9-]{0,118}$/', $s) ? $s : '';
}

function careers_slugify(string $text): string {
  $map = [
    'à'=>'a','â'=>'a','ä'=>'a','á'=>'a','ã'=>'a','ç'=>'c','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
    'î'=>'i','ï'=>'i','í'=>'i','ì'=>'i','ô'=>'o','ö'=>'o','ó'=>'o','ò'=>'o','ù'=>'u','û'=>'u',
    'ü'=>'u','ú'=>'u','ÿ'=>'y','ñ'=>'n','œ'=>'oe','æ'=>'ae',
  ];
  $s = strtr(mb_strtolower(trim($text), 'UTF-8'), $map);
  $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
  $s = trim($s, '-');
  return substr($s !== '' ? $s : 'offre-emploi', 0, 110);
}

/** @param mixed $val @return list<string> */
function careers_parse_lines(mixed $val): array {
  if (is_array($val)) {
    $items = $val;
  } elseif (is_string($val)) {
    $trim = trim($val);
    if ($trim !== '' && ($trim[0] === '[')) {
      $dec = json_decode($trim, true);
      $items = is_array($dec) ? $dec : preg_split('/\R+/', $trim);
    } else {
      $items = preg_split('/\R+/', $trim) ?: [];
    }
  } else {
    $items = [];
  }
  $out = [];
  foreach ($items as $line) {
    if (!is_scalar($line)) continue;
    $clean = trim((string)$line);
    $clean = preg_replace('/^[\-\•\*]\s*/u', '', $clean) ?? $clean;
    if ($clean !== '') {
      $out[] = mb_substr($clean, 0, 320);
    }
  }
  return array_values($out);
}

/** @return list<string> */
function careers_parse_skills(string $skills): array {
  $parts = preg_split('/[,;|]+/', $skills) ?: [];
  $out   = [];
  foreach ($parts as $p) {
    $t = trim($p);
    if ($t !== '') $out[] = mb_substr($t, 0, 50);
  }
  return array_values(array_unique($out));
}

/**
 * Normalise un enregistrement d'offre d'emploi (SQL ou JSON) vers une structure homogène.
 * @param array<string,mixed> $r
 * @return array<string,mixed>
 */
function careers_normalize_offer(array $r): array {
  $translations = $r['translations'] ?? ($r['translations_json'] ?? null);
  if (is_string($translations) && $translations !== '') {
    $dec = json_decode($translations, true);
    $translations = is_array($dec) ? $dec : [];
  }
  if (!is_array($translations)) {
    $translations = [];
  }

  $status = (string)($r['status'] ?? 'published');
  if (!in_array($status, ['published', 'draft', 'closed'], true)) {
    $status = 'published';
  }
  $pubAt = (string)($r['published_at'] ?? date('Y-m-d'));
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $pubAt)) {
    $pubAt = date('Y-m-d');
  }

  $skillsStr = trim((string)($r['skills'] ?? ''));
  return [
    'id'            => isset($r['id']) ? (int)$r['id'] : 0,
    'slug'          => careers_clean_slug((string)($r['slug'] ?? '')),
    'reference'     => trim((string)($r['reference'] ?? '')),
    'title'         => trim((string)($r['title'] ?? '')),
    'meta_title'    => trim((string)($r['meta_title'] ?? '')),
    'department'    => trim((string)($r['department'] ?? 'Ingénierie & Tech')),
    'contract_type' => trim((string)($r['contract_type'] ?? 'CDI')),
    'location'      => trim((string)($r['location'] ?? 'Paris (75008)')),
    'remote_policy' => trim((string)($r['remote_policy'] ?? 'Télétravail possible')),
    'work_hours'    => trim((string)($r['work_hours'] ?? '35h / semaine')),
    'salary'        => trim((string)($r['salary'] ?? 'Selon l’expérience')),
    'experience'    => trim((string)($r['experience'] ?? '')),
    'skills'        => $skillsStr,
    'skills_list'   => careers_parse_skills($skillsStr),
    'summary'       => trim((string)($r['summary'] ?? '')),
    'description'   => (string)($r['description'] ?? ''),
    'missions'      => careers_parse_lines($r['missions'] ?? ($r['missions_json'] ?? [])),
    'profile_reqs'  => careers_parse_lines($r['profile_reqs'] ?? ($r['profile_json'] ?? [])),
    'benefits'      => careers_parse_lines($r['benefits'] ?? ($r['benefits_json'] ?? [])),
    'translations'  => $translations,
    'is_featured'   => !empty($r['is_featured']),
    'status'        => $status,
    'published_at'  => $pubAt,
    'created_at'    => (string)($r['created_at'] ?? $pubAt.' 09:00:00'),
    'updated_at'    => (string)($r['updated_at'] ?? $pubAt.' 09:00:00'),
  ];
}

/**
 * Applique la traduction éventuelle ('en' ou 'it') à une offre normalisée.
 * @param array<string,mixed> $offer
 * @return array<string,mixed>
 */
function careers_localize_offer(array $offer, ?string $lang = null): array {
  $lang = $lang ?? (function_exists('pvs_current_lang') ? pvs_current_lang() : 'fr');
  if ($lang === 'fr') {
    return $offer;
  }
  $offer['meta_title'] = '';
  if (empty($offer['translations'][$lang]) || !is_array($offer['translations'][$lang])) {
    return $offer;
  }
  $tr = $offer['translations'][$lang];
  foreach (['title', 'meta_title', 'department', 'contract_type', 'location', 'remote_policy', 'work_hours', 'salary', 'experience', 'summary', 'description'] as $field) {
    if (!empty($tr[$field]) && is_string($tr[$field]) && trim($tr[$field]) !== '') {
      $offer[$field] = trim($tr[$field]);
    }
  }
  foreach (['missions', 'profile_reqs', 'benefits'] as $listField) {
    if (!empty($tr[$listField])) {
      $parsed = careers_parse_lines($tr[$listField]);
      if ($parsed) {
        $offer[$listField] = $parsed;
      }
    }
  }
  return $offer;
}

/** @return list<array<string,mixed>> */
function careers_offers_raw_all(bool $autoSeed = true): array {
  if ($autoSeed) {
    careers_ensure_seeded();
  }
  if (careers_ensure_tables()) {
    try {
      $rows = cms_db()
        ->query('SELECT * FROM career_offers ORDER BY is_featured DESC, published_at DESC, id DESC')
        ->fetchAll();
      $out = [];
      foreach ($rows as $row) {
        $norm = careers_normalize_offer($row);
        if ($norm['slug'] !== '') $out[] = $norm;
      }
      return $out;
    } catch (Throwable $e) {
      error_log('[PVS Careers Offers List] '.$e->getMessage());
    }
  }

  $dir   = careers_storage_dir('offers');
  $files = glob($dir.'/*.json') ?: [];
  $out   = [];
  foreach ($files as $f) {
    $raw = @file_get_contents($f);
    $dec = is_string($raw) ? json_decode($raw, true) : null;
    if (is_array($dec)) {
      $norm = careers_normalize_offer($dec);
      if ($norm['slug'] !== '') $out[] = $norm;
    }
  }
  usort($out, static function (array $a, array $b): int {
    if ($a['is_featured'] !== $b['is_featured']) {
      return $a['is_featured'] ? -1 : 1;
    }
    return strcmp($b['published_at'], $a['published_at']);
  });
  return $out;
}

/** @return ?array<string,mixed> */
function careers_offer_raw_find(string $slug): ?array {
  $slug = careers_clean_slug($slug);
  if ($slug === '') return null;

  if (careers_ensure_tables()) {
    try {
      $st = cms_db()->prepare('SELECT * FROM career_offers WHERE slug = ? LIMIT 1');
      $st->execute([$slug]);
      $row = $st->fetch();
      return is_array($row) ? careers_normalize_offer($row) : null;
    } catch (Throwable $e) {
      error_log('[PVS Careers Offer Find] '.$e->getMessage());
    }
  }

  $path = careers_storage_dir('offers').'/'.$slug.'.json';
  if (!is_file($path)) return null;
  $dec = json_decode((string)@file_get_contents($path), true);
  return is_array($dec) ? careers_normalize_offer($dec) : null;
}

/** @return list<array<string,mixed>> */
function careers_offers_all(?string $lang = null): array {
  $all = careers_offers_raw_all(true);
  if ($lang === null && (!function_exists('pvs_current_lang') || pvs_current_lang() === 'fr')) {
    return $all;
  }
  return array_map(static fn(array $o) => careers_localize_offer($o, $lang), $all);
}

/** @return list<array<string,mixed>> */
function careers_offers_published(?string $lang = null): array {
  $published = array_values(array_filter(
    careers_offers_raw_all(true),
    static fn(array $o) => ($o['status'] ?? '') === 'published'
  ));
  return array_map(static fn(array $o) => careers_localize_offer($o, $lang), $published);
}

/**
 * Calcule le <title> SEO d'une offre d'emploi (/carrieres/{slug}) en <= 60 caractères sans couper de mot :
 * - Si meta_title est renseigné dans /admin/careers.php : utilisé tel quel.
 * - Sinon : "{Poste} (H/F) à Paris 8e | Prime Vision" (FR) / "{Role} (M/F) in Paris | Prime Vision" (EN),
 *   en raccourcissant {Poste} aux frontières de mots si nécessaire.
 * @param array<string,mixed> $offer
 */
function careers_seo_title(array $offer, ?string $lang = null): string {
  $custom = trim((string)($offer['meta_title'] ?? ''));
  if ($custom !== '') {
    return $custom;
  }

  $lang = $lang ?? (function_exists('pvs_current_lang') ? pvs_current_lang() : 'fr');
  $suffix = match ($lang) {
    'en'    => ' (M/F) in Paris | Prime Vision',
    'it'    => ' (M/F) a Parigi | Prime Vision',
    default => ' (H/F) à Paris 8e | Prime Vision',
  };

  $rawRole = trim((string)($offer['title'] ?? ''));
  $rawRole = (string)preg_replace('/\s*\((?:H\s*\/\s*F|F\s*\/\s*H|M\s*\/\s*F|F\s*\/\s*M)\)\s*$/iu', '', $rawRole);
  $rawRole = (string)preg_replace('/\s*[\/—–-]\s*/u', ' ', $rawRole);
  $rawRole = trim((string)preg_replace('/\s+/u', ' ', $rawRole));
  if ($rawRole === '') {
    return match ($lang) {
      'en'    => 'Career Opportunity (M/F) in Paris | Prime Vision',
      'it'    => 'Offerta di lavoro (M/F) a Parigi | Prime Vision',
      default => 'Offre d’emploi (H/F) à Paris 8e | Prime Vision',
    };
  }

  $budget = 60 - mb_strlen($suffix, 'UTF-8');
  if (mb_strlen($rawRole, 'UTF-8') <= $budget) {
    return $rawRole.$suffix;
  }

  $words = preg_split('/\s+/u', $rawRole) ?: [];
  $stopWords = ['de', 'du', 'des', 'et', '&', 'à', 'au', 'aux', 'en', 'pour', 'sur', 'la', 'le', 'les', 'of', 'and', 'for', 'in', 'di', 'e', 'per', 'full', 'chargé', 'senior'];
  $acc = '';
  foreach ($words as $w) {
    $cand = $acc === '' ? $w : $acc.' '.$w;
    if (mb_strlen($cand, 'UTF-8') <= $budget) {
      $acc = $cand;
    } else {
      break;
    }
  }
  if ($acc === '') {
    $acc = mb_substr($words[0] ?? 'Poste', 0, $budget, 'UTF-8');
  }
  while ($acc !== '') {
    $parts = preg_split('/\s+/u', $acc) ?: [];
    $last  = mb_strtolower((string)end($parts), 'UTF-8');
    $last  = trim($last, " ,;:–—-·|&/");
    if (count($parts) > 1 && ($last === '' || in_array($last, $stopWords, true))) {
      array_pop($parts);
      $acc = implode(' ', $parts);
    } else {
      break;
    }
  }
  $acc = rtrim($acc, " ,;:–—-·|&/'’");
  return $acc.$suffix;
}

/** @return ?array<string,mixed> */
function careers_offer_find(string $slug, bool $onlyPublished = false, ?string $lang = null): ?array {
  careers_ensure_seeded();
  $offer = careers_offer_raw_find($slug);
  if (!$offer) return null;
  if ($onlyPublished && ($offer['status'] ?? '') !== 'published') {
    return null;
  }
  return careers_localize_offer($offer, $lang);
}

/**
 * Crée ou met à jour une offre d'emploi.
 * @param array<string,mixed> $input
 */
function careers_offer_save(array $input, string $originalSlug = ''): bool {
  $norm = careers_normalize_offer($input);
  if ($norm['slug'] === '' && $norm['title'] !== '') {
    $norm['slug'] = careers_slugify($norm['title']);
  }
  if ($norm['slug'] === '' || $norm['title'] === '') {
    return false;
  }
  if ($norm['reference'] === '') {
    $norm['reference'] = 'PVS-'.strtoupper(substr(md5($norm['slug']), 0, 6));
  }

  $orig = careers_clean_slug($originalSlug);
  $missionsJson     = json_encode($norm['missions'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
  $profileJson      = json_encode($norm['profile_reqs'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
  $benefitsJson     = json_encode($norm['benefits'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
  $translationsJson = $norm['translations']
    ? (json_encode($norm['translations'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: null)
    : null;

  if (careers_ensure_tables()) {
    try {
      $pdo    = cms_db();
      $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
      $target = $orig !== '' ? $orig : $norm['slug'];
      $stChk  = $pdo->prepare('SELECT id FROM career_offers WHERE slug = ? LIMIT 1');
      $stChk->execute([$target]);
      $existingId = (int)($stChk->fetchColumn() ?: 0);

      if ($existingId > 0) {
        $nowExpr = $driver === 'sqlite' ? "datetime('now')" : 'NOW()';
        $st = $pdo->prepare("UPDATE career_offers SET
          slug = ?, reference = ?, title = ?, meta_title = ?, department = ?, contract_type = ?,
          location = ?, remote_policy = ?, work_hours = ?, salary = ?, experience = ?,
          skills = ?, summary = ?, description = ?, missions_json = ?, profile_json = ?,
          benefits_json = ?, translations_json = ?, is_featured = ?, status = ?,
          published_at = ?, updated_at = $nowExpr
          WHERE id = ?");
        $st->execute([
          $norm['slug'], $norm['reference'], $norm['title'], $norm['meta_title'], $norm['department'], $norm['contract_type'],
          $norm['location'], $norm['remote_policy'], $norm['work_hours'], $norm['salary'], $norm['experience'],
          $norm['skills'], $norm['summary'], $norm['description'], $missionsJson, $profileJson,
          $benefitsJson, $translationsJson, $norm['is_featured'] ? 1 : 0, $norm['status'],
          $norm['published_at'], $existingId,
        ]);
      } else {
        $isSeed = !empty($input['_seed']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$norm['published_at']);
        $initTs = $isSeed ? ($norm['published_at'].' 09:00:00') : date('Y-m-d H:i:s');
        $st = $pdo->prepare('INSERT INTO career_offers (
          slug, reference, title, meta_title, department, contract_type, location, remote_policy,
          work_hours, salary, experience, skills, summary, description,
          missions_json, profile_json, benefits_json, translations_json,
          is_featured, status, published_at, created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $st->execute([
          $norm['slug'], $norm['reference'], $norm['title'], $norm['meta_title'], $norm['department'], $norm['contract_type'],
          $norm['location'], $norm['remote_policy'], $norm['work_hours'], $norm['salary'], $norm['experience'],
          $norm['skills'], $norm['summary'], $norm['description'],
          $missionsJson, $profileJson, $benefitsJson, $translationsJson,
          $norm['is_featured'] ? 1 : 0, $norm['status'], $norm['published_at'],
          $initTs, $initTs,
        ]);
      }
      if (class_exists('HttpCache')) HttpCache::purge();
      return true;
    } catch (Throwable $e) {
      error_log('[PVS Careers Offer Save] '.$e->getMessage());
      return false;
    }
  }

  $dir = careers_storage_dir('offers');
  if ($orig !== '' && $orig !== $norm['slug']) {
    @unlink($dir.'/'.$orig.'.json');
  }
  if ($norm['id'] <= 0) {
    $norm['id'] = (int)( hexdec(substr(md5($norm['slug']), 0, 7)) );
  }
  $isSeedJson = !empty($input['_seed']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$norm['published_at']);
  $norm['updated_at'] = $isSeedJson ? ($norm['published_at'].' 09:00:00') : date('Y-m-d H:i:s');
  $json = json_encode($norm, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  $ok   = $json !== false && file_put_contents($dir.'/'.$norm['slug'].'.json', $json, LOCK_EX) !== false;
  if ($ok && class_exists('HttpCache')) HttpCache::purge();
  return $ok;
}

function careers_offer_delete(string $slug): bool {
  $slug = careers_clean_slug($slug);
  if ($slug === '') return false;

  if (careers_ensure_tables()) {
    try {
      $st = cms_db()->prepare('DELETE FROM career_offers WHERE slug = ?');
      $ok = $st->execute([$slug]);
      if ($ok && class_exists('HttpCache')) HttpCache::purge();
      return $ok;
    } catch (Throwable $e) {
      error_log('[PVS Careers Offer Delete] '.$e->getMessage());
      return false;
    }
  }

  $path = careers_storage_dir('offers').'/'.$slug.'.json';
  $ok   = !is_file($path) || @unlink($path);
  if ($ok && class_exists('HttpCache')) HttpCache::purge();
  return $ok;
}

// =========================================================================
// 4. VALIDATION & STOCKAGE SÉCURISÉ DU CV
// =========================================================================

/**
 * Vérifie strictement un fichier CV téléversé (PDF, DOC ou DOCX jusqu'à 5 Mo).
 * @param array<string,mixed> $file Entrée $_FILES['cv']
 * @return array{ok:bool,error?:string,tmp?:string,orig_name?:string,ext?:string,mime?:string,size?:int}
 */
function careers_validate_cv(array $file): array {
  $errCode = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
  if ($errCode === UPLOAD_ERR_NO_FILE || empty($file['tmp_name'])) {
    return ['ok' => false, 'error' => 'missing'];
  }
  if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
    return ['ok' => false, 'error' => 'size'];
  }
  if ($errCode !== UPLOAD_ERR_OK) {
    return ['ok' => false, 'error' => 'upload'];
  }

  $tmp = (string)$file['tmp_name'];
  $allowMockUpload = defined('PVS_ALLOW_TEST_UPLOAD') && PVS_ALLOW_TEST_UPLOAD === true;
  if (!$allowMockUpload && PHP_SAPI !== 'cli' && !is_uploaded_file($tmp)) {
    return ['ok' => false, 'error' => 'upload'];
  }
  if (!is_file($tmp) || !is_readable($tmp)) {
    return ['ok' => false, 'error' => 'upload'];
  }

  $size = (int)@filesize($tmp);
  if ($size <= 0 || $size > CAREERS_MAX_CV_BYTES) {
    return ['ok' => false, 'error' => 'size'];
  }

  $rawName = str_replace(["\0", '/', '\\'], '', trim((string)($file['name'] ?? 'cv.pdf')));
  $ext     = strtolower((string)pathinfo($rawName, PATHINFO_EXTENSION));
  if (!in_array($ext, ['pdf', 'doc', 'docx'], true)) {
    return ['ok' => false, 'error' => 'format'];
  }

  // Lecture des octets magiques d'en-tête et du type MIME réel
  $head = (string)@file_get_contents($tmp, false, null, 0, 16);
  $mime = '';
  if (class_exists('finfo')) {
    $fi   = new finfo(FILEINFO_MIME_TYPE);
    $mime = strtolower((string)($fi->file($tmp) ?: ''));
  }

  if ($ext === 'pdf') {
    if (!str_starts_with($head, '%PDF-')) {
      return ['ok' => false, 'error' => 'format'];
    }
    if ($mime !== '' && !in_array($mime, ['application/pdf', 'application/x-pdf', 'application/octet-stream'], true)) {
      return ['ok' => false, 'error' => 'format'];
    }
    $canonicalMime = 'application/pdf';
  } elseif ($ext === 'docx') {
    // Un fichier .docx est une archive OpenXML ZIP commençant par PK\x03\x04
    if (!str_starts_with($head, "PK\x03\x04")) {
      return ['ok' => false, 'error' => 'format'];
    }
    $allowedDocxMimes = [
      'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
      'application/zip',
      'application/x-zip-compressed',
      'application/octet-stream',
    ];
    if ($mime !== '' && !in_array($mime, $allowedDocxMimes, true)) {
      return ['ok' => false, 'error' => 'format'];
    }
    // Vérification supplémentaire qu'il ne contient pas d'entrée exécutable malveillante
    $rawContent = (string)@file_get_contents($tmp, false, null, 0, 262144);
    if (!str_contains($rawContent, '[Content_Types].xml') && !str_contains($rawContent, 'word/')) {
      return ['ok' => false, 'error' => 'format'];
    }
    $canonicalMime = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
  } else {
    // .doc : conteneur OLE2 Compound Document (\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1) ou RTF ({\rtf)
    $isOle = str_starts_with($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1");
    $isRtf = str_starts_with($head, '{\\rtf');
    if (!$isOle && !$isRtf) {
      return ['ok' => false, 'error' => 'format'];
    }
    $allowedDocMimes = [
      'application/msword',
      'application/vnd.ms-office',
      'application/cdfv2',
      'application/x-ole-storage',
      'application/rtf',
      'text/rtf',
      'application/octet-stream',
    ];
    if ($mime !== '' && !in_array($mime, $allowedDocMimes, true)) {
      return ['ok' => false, 'error' => 'format'];
    }
    $canonicalMime = 'application/msword';
  }

  $baseName = preg_replace('/[^a-zA-Z0-9._\-\sÀ-ÿ]/u', '_', (string)pathinfo($rawName, PATHINFO_FILENAME)) ?? 'CV';
  $baseName = trim(preg_replace('/_+/', '_', $baseName) ?? 'CV', ' ._');
  if ($baseName === '') $baseName = 'CV';
  $safeOrig = mb_substr($baseName, 0, 120).'.'.$ext;

  return [
    'ok'        => true,
    'tmp'       => $tmp,
    'orig_name' => $safeOrig,
    'ext'       => $ext,
    'mime'      => $canonicalMime,
    'size'      => $size,
  ];
}

/**
 * Déplace de manière sécurisée un CV validé vers storage/data/careers/cv/.
 * @param array{tmp:string,ext:string} $validated
 */
function careers_store_cv(array $validated): ?string {
  $dir        = careers_cv_dir();
  $storedName = 'cv-'.date('Ymd').'-'.bin2hex(random_bytes(12)).'.'.$validated['ext'];
  $dest       = $dir.'/'.$storedName;

  $allowMockUpload = defined('PVS_ALLOW_TEST_UPLOAD') && PVS_ALLOW_TEST_UPLOAD === true;
  $moved = (!$allowMockUpload && PHP_SAPI !== 'cli')
    ? @move_uploaded_file($validated['tmp'], $dest)
    : @copy($validated['tmp'], $dest);

  if (!$moved || !is_file($dest)) {
    return null;
  }
  @chmod($dest, 0640);
  return $storedName;
}

function careers_cv_path(string $storedName): ?string {
  $clean = basename(trim($storedName));
  if ($clean === '' || !preg_match('/^cv-\d{8}-[a-f0-9]{24}\.(pdf|doc|docx)$/', $clean)) {
    return null;
  }
  $path = careers_cv_dir().'/'.$clean;
  return is_file($path) ? $path : null;
}

function careers_format_bytes(int $bytes): string {
  if ($bytes >= 1048576) {
    return number_format($bytes / 1048576, 2, ',', ' ').' Mo';
  }
  return max(1, (int)round($bytes / 1024)).' Ko';
}

// =========================================================================
// 5. GESTION DES CANDIDATURES (ENREGISTREMENT, CONSULTATION, STATUT, EXPORT)
// =========================================================================

function careers_generate_app_reference(): string {
  return 'CAND-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(2)));
}

/**
 * Enregistre une candidature, déclenche l'envoi des 2 e-mails (RH + Candidat) et met à jour les témoins d'envoi.
 * @param array<string,mixed> $data
 * @param array<string,mixed> $offer Offre détectée automatiquement
 * @return array<string,mixed>|null
 */
function careers_submit_application(array $data, array $offer): ?array {
  $ref      = careers_generate_app_reference();
  $now      = date('Y-m-d H:i:s');
  $civility = in_array(($data['civility'] ?? ''), ['M.', 'Mme'], true) ? (string)$data['civility'] : '';

  $record = [
    'id'                  => 0,
    'reference'           => $ref,
    'offer_id'            => (int)($offer['id'] ?? 0) ?: null,
    'offer_slug'          => (string)($offer['slug'] ?? ''),
    'offer_title'         => (string)($offer['title'] ?? ''),
    'offer_ref'           => (string)($offer['reference'] ?? ''),
    'civility'            => $civility,
    'last_name'           => mb_substr(trim((string)($data['last_name'] ?? '')), 0, 100),
    'first_name'          => mb_substr(trim((string)($data['first_name'] ?? '')), 0, 100),
    'email'               => mb_substr(strtolower(trim((string)($data['email'] ?? ''))), 0, 254),
    'phone'               => mb_substr(trim((string)($data['phone'] ?? '')), 0, 50),
    'message'             => mb_substr(trim((string)($data['message'] ?? '')), 0, 2500),
    'cv_original_name'    => (string)($data['cv_original_name'] ?? 'cv.pdf'),
    'cv_stored_name'      => (string)($data['cv_stored_name'] ?? ''),
    'cv_mime'             => (string)($data['cv_mime'] ?? 'application/pdf'),
    'cv_size'             => (int)($data['cv_size'] ?? 0),
    'lang_code'           => in_array(($data['lang_code'] ?? 'fr'), ['fr', 'en', 'it'], true) ? (string)$data['lang_code'] : 'fr',
    'status'              => 'new',
    'internal_notes'      => '',
    'admin_mail_sent'     => 0,
    'candidate_mail_sent' => 0,
    'consent_at'          => $now,
    'created_at'          => $now,
    'updated_at'          => $now,
  ];

  $savedToDb = false;
  if (careers_ensure_tables()) {
    try {
      $pdo = cms_db();
      $st  = $pdo->prepare('INSERT INTO career_applications (
        reference, offer_id, offer_slug, offer_title, offer_ref,
        civility, last_name, first_name, email, phone, message,
        cv_original_name, cv_stored_name, cv_mime, cv_size, lang_code,
        status, internal_notes, admin_mail_sent, candidate_mail_sent, consent_at
      ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?)');
      $st->execute([
        $record['reference'], $record['offer_id'], $record['offer_slug'], $record['offer_title'], $record['offer_ref'],
        $record['civility'], $record['last_name'], $record['first_name'], $record['email'], $record['phone'],
        $record['message'] !== '' ? $record['message'] : null,
        $record['cv_original_name'], $record['cv_stored_name'], $record['cv_mime'], $record['cv_size'], $record['lang_code'],
        'new', null, $record['consent_at'],
      ]);
      $record['id'] = (int)$pdo->lastInsertId();
      $savedToDb    = true;
    } catch (Throwable $e) {
      error_log('[PVS Careers App Insert] '.$e->getMessage());
    }
  }

  if (!$savedToDb) {
    $dir          = careers_storage_dir('applications');
    $record['id'] = (int)(time() * 1000 + random_int(10, 999));
    $json         = json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false || file_put_contents($dir.'/'.$record['id'].'.json', $json, LOCK_EX) === false) {
      return null;
    }
  }

  // Envoi des deux e-mails transactionnels : RH (contact@primevisionsolutions.com) + Candidat (depuis no-reply@primevisionsolutions.fr)
  $adminOk = careers_send_admin_email($record, $offer);
  $candOk  = careers_send_candidate_email($record, $offer);

  $record['admin_mail_sent']     = $adminOk ? 1 : 0;
  $record['candidate_mail_sent'] = $candOk ? 1 : 0;

  if ($savedToDb) {
    try {
      cms_db()
        ->prepare('UPDATE career_applications SET admin_mail_sent = ?, candidate_mail_sent = ? WHERE id = ?')
        ->execute([$record['admin_mail_sent'], $record['candidate_mail_sent'], $record['id']]);
    } catch (Throwable $e) {
      error_log('[PVS Careers App Mail Flags] '.$e->getMessage());
    }
  } else {
    $dir  = careers_storage_dir('applications');
    $json = json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json !== false) {
      @file_put_contents($dir.'/'.$record['id'].'.json', $json, LOCK_EX);
    }
  }

  return $record;
}

/**
 * Liste les candidatures avec filtres optionnels (status, offer_slug, q).
 * @param array{status?:string,offer_slug?:string,q?:string} $filters
 * @return list<array<string,mixed>>
 */
function careers_applications_list(array $filters = []): array {
  $fStatus = trim((string)($filters['status'] ?? ''));
  $fOffer  = trim((string)($filters['offer_slug'] ?? ''));
  $fQuery  = mb_strtolower(trim((string)($filters['q'] ?? '')), 'UTF-8');

  $rows = [];
  if (careers_ensure_tables()) {
    try {
      $where  = [];
      $params = [];
      if ($fStatus !== '' && $fStatus !== 'all') {
        $where[]  = 'status = ?';
        $params[] = $fStatus;
      }
      if ($fOffer !== '' && $fOffer !== 'all') {
        $where[]  = 'offer_slug = ?';
        $params[] = $fOffer;
      }
      if ($fQuery !== '') {
        $where[] = '(LOWER(last_name) LIKE ? OR LOWER(first_name) LIKE ? OR LOWER(email) LIKE ? OR LOWER(phone) LIKE ? OR LOWER(offer_title) LIKE ? OR LOWER(reference) LIKE ?)';
        $like    = '%'.$fQuery.'%';
        array_push($params, $like, $like, $like, $like, $like, $like);
      }
      $sql = 'SELECT * FROM career_applications'.($where ? ' WHERE '.implode(' AND ', $where) : '').' ORDER BY created_at DESC, id DESC LIMIT 500';
      $st  = cms_db()->prepare($sql);
      $st->execute($params);
      $rows = $st->fetchAll();
    } catch (Throwable $e) {
      error_log('[PVS Careers Apps List] '.$e->getMessage());
    }
  } else {
    $dir   = careers_storage_dir('applications');
    $files = glob($dir.'/*.json') ?: [];
    foreach ($files as $f) {
      $dec = json_decode((string)@file_get_contents($f), true);
      if (!is_array($dec)) continue;
      if ($fStatus !== '' && $fStatus !== 'all' && ($dec['status'] ?? '') !== $fStatus) continue;
      if ($fOffer !== '' && $fOffer !== 'all' && ($dec['offer_slug'] ?? '') !== $fOffer) continue;
      if ($fQuery !== '') {
        $hay = mb_strtolower(implode(' ', [
          $dec['last_name'] ?? '', $dec['first_name'] ?? '', $dec['email'] ?? '',
          $dec['phone'] ?? '', $dec['offer_title'] ?? '', $dec['reference'] ?? '',
        ]), 'UTF-8');
        if (!str_contains($hay, $fQuery)) continue;
      }
      $rows[] = $dec;
    }
    usort($rows, static fn(array $a, array $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
  }

  return array_values($rows);
}

/** @return ?array<string,mixed> */
function careers_application_find(int $id): ?array {
  if ($id <= 0) return null;
  if (careers_ensure_tables()) {
    try {
      $st = cms_db()->prepare('SELECT * FROM career_applications WHERE id = ? LIMIT 1');
      $st->execute([$id]);
      $r = $st->fetch();
      return is_array($r) ? $r : null;
    } catch (Throwable $e) {
      error_log('[PVS Careers App Find] '.$e->getMessage());
    }
  }
  $path = careers_storage_dir('applications').'/'.$id.'.json';
  if (!is_file($path)) return null;
  $dec = json_decode((string)@file_get_contents($path), true);
  return is_array($dec) ? $dec : null;
}

function careers_application_update(int $id, string $status, string $notes): bool {
  $allowed = ['new', 'shortlisted', 'interview', 'offer', 'hired', 'rejected', 'spam'];
  if ($id <= 0 || !in_array($status, $allowed, true)) return false;
  $notes = mb_substr(trim($notes), 0, 5000);

  if (careers_ensure_tables()) {
    try {
      $pdo    = cms_db();
      $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
      $nowExp = $driver === 'sqlite' ? "datetime('now')" : 'NOW()';
      $st     = $pdo->prepare("UPDATE career_applications SET status = ?, internal_notes = ?, updated_at = $nowExp WHERE id = ?");
      return $st->execute([$status, $notes !== '' ? $notes : null, $id]);
    } catch (Throwable $e) {
      error_log('[PVS Careers App Update] '.$e->getMessage());
      return false;
    }
  }

  $path = careers_storage_dir('applications').'/'.$id.'.json';
  if (!is_file($path)) return false;
  $dec = json_decode((string)@file_get_contents($path), true);
  if (!is_array($dec)) return false;
  $dec['status']         = $status;
  $dec['internal_notes'] = $notes;
  $dec['updated_at']     = date('Y-m-d H:i:s');
  $json = json_encode($dec, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  return $json !== false && file_put_contents($path, $json, LOCK_EX) !== false;
}

function careers_application_delete(int $id): bool {
  $app = careers_application_find($id);
  if (!$app) return false;

  // Suppression physique du fichier CV associé (conformité RGPD)
  $cvPath = careers_cv_path((string)($app['cv_stored_name'] ?? ''));
  if ($cvPath && is_file($cvPath)) {
    @unlink($cvPath);
  }

  if (careers_ensure_tables()) {
    try {
      return cms_db()->prepare('DELETE FROM career_applications WHERE id = ?')->execute([$id]);
    } catch (Throwable $e) {
      error_log('[PVS Careers App Delete] '.$e->getMessage());
      return false;
    }
  }

  $path = careers_storage_dir('applications').'/'.$id.'.json';
  return !is_file($path) || @unlink($path);
}

/** @return array<string,int> */
function careers_application_counts(): array {
  $counts = [
    'all'         => 0,
    'new'         => 0,
    'shortlisted' => 0,
    'interview'   => 0,
    'offer'       => 0,
    'hired'       => 0,
    'rejected'    => 0,
    'spam'        => 0,
  ];
  if (careers_ensure_tables()) {
    try {
      $rows = cms_db()
        ->query('SELECT status, COUNT(*) AS cnt FROM career_applications GROUP BY status')
        ->fetchAll();
      foreach ($rows as $r) {
        $st = (string)($r['status'] ?? '');
        $n  = (int)($r['cnt'] ?? 0);
        if (isset($counts[$st])) $counts[$st] = $n;
        $counts['all'] += $n;
      }
      return $counts;
    } catch (Throwable $e) {
      error_log('[PVS Careers App Counts] '.$e->getMessage());
    }
  }

  foreach (careers_applications_list() as $app) {
    $st = (string)($app['status'] ?? 'new');
    if (isset($counts[$st])) $counts[$st]++;
    $counts['all']++;
  }
  return $counts;
}

/** @return array<string,int> Nombre de candidatures par offer_slug */
function careers_application_counts_by_offer(): array {
  $map = [];
  if (careers_ensure_tables()) {
    try {
      $rows = cms_db()
        ->query('SELECT offer_slug, COUNT(*) AS cnt FROM career_applications GROUP BY offer_slug')
        ->fetchAll();
      foreach ($rows as $r) {
        $map[(string)$r['offer_slug']] = (int)$r['cnt'];
      }
      return $map;
    } catch (Throwable $e) {
      error_log('[PVS Careers Counts By Offer] '.$e->getMessage());
    }
  }
  foreach (careers_applications_list() as $app) {
    $s = (string)($app['offer_slug'] ?? '');
    if ($s !== '') $map[$s] = ($map[$s] ?? 0) + 1;
  }
  return $map;
}

function careers_new_applications_count(): int {
  $c = careers_application_counts();
  return (int)($c['new'] ?? 0);
}

// =========================================================================
// 6. MOTEUR D'E-MAILS TRANSACTIONNELS MODERNES (MIME + HTML + TEXTE + PJ CV)
// =========================================================================

function careers_encode_header_utf8(string $value): string {
  $clean = Security::cleanEmailHeader($value);
  if ($clean === '') return '';
  if (preg_match('/^[\x20-\x7E]+$/', $clean)) {
    return $clean;
  }
  return '=?UTF-8?B?'.base64_encode($clean).'?=';
}

/**
 * Envoie un e-mail MIME propre (multipart/alternative ou multipart/mixed avec pièce jointe).
 * @param array{name:string,mime:string,path:string}|null $attachment
 */
function careers_send_mime_mail(
  string $to,
  string $fromEmail,
  string $fromName,
  string $replyTo,
  string $subject,
  string $plainBody,
  string $htmlBody,
  ?array $attachment = null
): bool {
  $toClean   = Security::cleanEmailHeader($to);
  $fromClean = Security::cleanEmailHeader($fromEmail);
  $repClean  = Security::cleanEmailHeader($replyTo);
  if ($toClean === '' || $fromClean === '') return false;

  $encodedFromName = careers_encode_header_utf8($fromName);
  $encodedSubject  = careers_encode_header_utf8($subject);
  $altBoundary     = '=_PVS_ALT_'.bin2hex(random_bytes(10));

  $headers   = [];
  $headers[] = 'MIME-Version: 1.0';
  $headers[] = 'From: '.$encodedFromName.' <'.$fromClean.'>';
  if ($repClean !== '') {
    $headers[] = 'Reply-To: '.$repClean;
  }
  $headers[] = 'X-Mailer: PrimeVisionSolutions-Careers/2.0';

  $altPart  = '--'.$altBoundary."\r\n";
  $altPart .= "Content-Type: text/plain; charset=UTF-8\r\n";
  $altPart .= "Content-Transfer-Encoding: quoted-printable\r\n\r\n";
  $altPart .= quoted_printable_encode(str_replace(["\r\n", "\r"], "\n", $plainBody))."\r\n\r\n";
  $altPart .= '--'.$altBoundary."\r\n";
  $altPart .= "Content-Type: text/html; charset=UTF-8\r\n";
  $altPart .= "Content-Transfer-Encoding: quoted-printable\r\n\r\n";
  $altPart .= quoted_printable_encode(str_replace(["\r\n", "\r"], "\n", $htmlBody))."\r\n\r\n";
  $altPart .= '--'.$altBoundary.'--';

  if ($attachment && is_file($attachment['path']) && is_readable($attachment['path'])) {
    $mixBoundary = '=_PVS_MIX_'.bin2hex(random_bytes(10));
    $headers[]   = 'Content-Type: multipart/mixed; boundary="'.$mixBoundary.'"';
    $attName     = preg_replace('/[^a-zA-Z0-9._\-]/', '_', $attachment['name']) ?: 'CV.pdf';
    $attMime     = Security::cleanEmailHeader($attachment['mime']) ?: 'application/octet-stream';
    $attData     = chunk_split(base64_encode((string)file_get_contents($attachment['path'])));

    $body  = "This is a multi-part message in MIME format.\r\n\r\n";
    $body .= '--'.$mixBoundary."\r\n";
    $body .= 'Content-Type: multipart/alternative; boundary="'.$altBoundary.'"'."\r\n\r\n";
    $body .= $altPart."\r\n\r\n";
    $body .= '--'.$mixBoundary."\r\n";
    $body .= 'Content-Type: '.$attMime.'; name="'.$attName.'"'."\r\n";
    $body .= "Content-Transfer-Encoding: base64\r\n";
    $body .= 'Content-Disposition: attachment; filename="'.$attName.'"'."\r\n\r\n";
    $body .= $attData."\r\n";
    $body .= '--'.$mixBoundary."--\r\n";
  } else {
    $headers[] = 'Content-Type: multipart/alternative; boundary="'.$altBoundary.'"';
    $body      = $altPart."\r\n";
  }

  $rawHeaders = implode("\r\n", $headers);

  // Hook optionnel pour les tests automatisés sans serveur SMTP externe
  if (defined('PVS_CAPTURE_MAIL') && PVS_CAPTURE_MAIL === true) {
    $GLOBALS['PVS_MAIL_LOG']   = $GLOBALS['PVS_MAIL_LOG'] ?? [];
    $GLOBALS['PVS_MAIL_LOG'][] = [
      'to'         => $toClean,
      'from_email' => $fromClean,
      'from_name'  => $fromName,
      'reply_to'   => $repClean,
      'subject'    => $subject,
      'headers'    => $rawHeaders,
      'plain'      => $plainBody,
      'html'       => $htmlBody,
      'body_raw'   => $body,
      'has_cv'     => $attachment !== null,
    ];
    return true;
  }

  $extraParams = preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $fromClean)
    ? '-f'.$fromClean
    : '';

  return $extraParams !== ''
    ? @mail($toClean, $encodedSubject, $body, $rawHeaders, $extraParams)
    : @mail($toClean, $encodedSubject, $body, $rawHeaders);
}

/**
 * Construit le gabarit HTML exécutif aux couleurs Prime Vision Solutions (#06122B / #0B5CFF / #00B8FF).
 */
function careers_email_shell_html(string $preheader, string $badge, string $headline, string $subline, string $innerHtml, string $footerNote): string {
  $eSite   = htmlspecialchars(defined('SITE') ? SITE : 'Prime Vision Solutions', ENT_QUOTES, 'UTF-8');
  $eUrl    = htmlspecialchars(defined('URL') ? URL : 'https://primevisionsolutions.fr', ENT_QUOTES, 'UTF-8');
  $eAddr   = htmlspecialchars(defined('ADDR_STR') ? (ADDR_STR.', '.ADDR_ZIP.' '.ADDR_CITY) : '25 rue de Ponthieu, 75008 Paris', ENT_QUOTES, 'UTF-8');
  $ePre    = htmlspecialchars($preheader, ENT_QUOTES, 'UTF-8');
  $eBadge  = htmlspecialchars($badge, ENT_QUOTES, 'UTF-8');
  $eHead   = htmlspecialchars($headline, ENT_QUOTES, 'UTF-8');
  $eSub    = htmlspecialchars($subline, ENT_QUOTES, 'UTF-8');
  $year    = date('Y');

  return <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="x-apple-disable-message-reformatting">
  <title>{$eHead}</title>
</head>
<body style="margin:0;padding:0;background-color:#EEF3FB;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;color:#0A1633;-webkit-font-smoothing:antialiased;">
  <div style="display:none;max-height:0;overflow:hidden;opacity:0;mso-hide:all;">{$ePre}</div>
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#EEF3FB;padding:32px 14px;">
    <tr>
      <td align="center">
        <table role="presentation" width="620" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:620px;background-color:#FFFFFF;border-radius:20px;overflow:hidden;border:1px solid #D9E3F4;box-shadow:0 18px 45px rgba(6,18,48,0.08);">
          <!-- Barre lumineuse supérieure -->
          <tr>
            <td style="height:5px;background:linear-gradient(90deg,#0B5CFF 0%,#00B8FF 55%,#2B3FD6 100%);font-size:0;line-height:0;">&nbsp;</td>
          </tr>
          <!-- En-tête Midnight Navy -->
          <tr>
            <td style="background-color:#06122B;background-image:radial-gradient(circle at 88% 12%,rgba(11,92,255,0.38),transparent 55%);padding:34px 38px 30px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td>
                    <a href="{$eUrl}" style="text-decoration:none;color:#FFFFFF;font-size:18px;font-weight:800;letter-spacing:-0.02em;">
                      <span style="display:inline-block;width:10px;height:10px;border-radius:50%;background-color:#00B8FF;margin-right:8px;vertical-align:middle;"></span>{$eSite}
                    </a>
                  </td>
                  <td align="right">
                    <span style="display:inline-block;padding:5px 12px;border-radius:999px;background-color:rgba(91,155,255,0.16);border:1px solid rgba(91,155,255,0.38);color:#8EC0FF;font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;">{$eBadge}</span>
                  </td>
                </tr>
              </table>
              <h1 style="margin:22px 0 8px;color:#FFFFFF;font-size:24px;line-height:1.25;font-weight:800;letter-spacing:-0.02em;">{$eHead}</h1>
              <p style="margin:0;color:#B8C6E3;font-size:14px;line-height:1.55;">{$eSub}</p>
            </td>
          </tr>
          <!-- Corps principal -->
          <tr>
            <td style="padding:34px 38px 30px;color:#172542;font-size:15px;line-height:1.68;">
              {$innerHtml}
            </td>
          </tr>
          <!-- Pied de page institutionnel -->
          <tr>
            <td style="background-color:#F6F9FE;border-top:1px solid #E3EBF8;padding:24px 38px;color:#5B6987;font-size:12px;line-height:1.6;">
              <p style="margin:0 0 8px;">{$footerNote}</p>
              <p style="margin:0;color:#7B88A4;">
                <strong style="color:#0A1633;">{$eSite}</strong> · {$eAddr} · <a href="{$eUrl}/carrieres" style="color:#0B5CFF;text-decoration:none;font-weight:600;">primevisionsolutions.fr/carrieres</a><br>
                © {$year} {$eSite}. Tous droits réservés.
              </p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
}

/**
 * 1) E-mail interne RH envoyé à contact@primevisionsolutions.com avec les données complètes + CV en pièce jointe.
 * @param array<string,mixed> $app
 * @param array<string,mixed> $offer
 */
function careers_send_admin_email(array $app, array $offer): bool {
  $fullName  = trim(($app['civility'] ? $app['civility'].' ' : '').$app['first_name'].' '.$app['last_name']);
  $jobTitle  = (string)($app['offer_title'] ?: ($offer['title'] ?? 'Poste'));
  $jobRef    = (string)($app['offer_ref'] ?: ($offer['reference'] ?? ''));
  $location  = (string)($offer['location'] ?? 'Paris (75008)');
  $contract  = (string)($offer['contract_type'] ?? 'CDI');
  $hours     = (string)($offer['work_hours'] ?? '35h / semaine');
  $remote    = (string)($offer['remote_policy'] ?? 'Télétravail possible');
  $salary    = (string)($offer['salary'] ?? 'Selon l’expérience');
  $cvSizeStr = careers_format_bytes((int)($app['cv_size'] ?? 0));
  $baseUrl   = defined('URL') ? rtrim(URL, '/') : 'https://primevisionsolutions.fr';
  $adminUrl  = $baseUrl.'/admin/careers.php?tab=applications&view='.(int)($app['id'] ?? 0);
  $submitted = date('d/m/Y à H:i', strtotime((string)($app['created_at'] ?? 'now')) ?: time());

  $subject = sprintf('[Candidature %s] %s — %s %s', $app['reference'], $jobTitle, $app['first_name'], strtoupper((string)$app['last_name']));

  $plain = "NOUVELLE CANDIDATURE REÇUE — PRIME VISION SOLUTIONS\n"
    ."====================================================\n\n"
    ."Référence dossier : {$app['reference']}\n"
    ."Date de réception : {$submitted}\n\n"
    ."POSTE DÉTECTÉ\n"
    ."- Intitulé       : {$jobTitle}\n"
    .($jobRef !== '' ? "- Référence offre: {$jobRef}\n" : '')
    ."- Contrat / Lieu : {$contract} · {$location} ({$hours}, {$remote})\n"
    ."- Rémunération   : {$salary}\n\n"
    ."INFORMATIONS DU CANDIDAT\n"
    ."- Civilité       : ".($app['civility'] !== '' ? $app['civility'] : 'Non précisée')."\n"
    ."- Nom            : {$app['last_name']}\n"
    ."- Prénom         : {$app['first_name']}\n"
    ."- E-mail         : {$app['email']}\n"
    ."- Téléphone      : {$app['phone']}\n"
    ."- CV joint       : {$app['cv_original_name']} ({$cvSizeStr})\n"
    .($app['message'] !== '' ? "\nMESSAGE / LIEN PROFIL DU CANDIDAT :\n{$app['message']}\n" : '')
    ."\nConsulter dans l'administration : {$adminUrl}\n";

  $e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
  $msgBlock = '';
  if (trim((string)($app['message'] ?? '')) !== '') {
    $msgHtml  = nl2br($e((string)$app['message']));
    $msgBlock = <<<HTML
      <div style="margin-top:20px;padding:18px 20px;border-radius:14px;background-color:#F7FAFF;border:1px solid #DCE7FA;">
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#0B5CFF;margin-bottom:6px;">Message / Profil communiqué par le candidat</div>
        <div style="font-size:14px;color:#172542;line-height:1.6;">{$msgHtml}</div>
      </div>
HTML;
  }

  $eRef      = $e((string)$app['reference']);
  $eJob      = $e($jobTitle);
  $eJobRef   = $e($jobRef !== '' ? $jobRef : '—');
  $eMetaJob  = $e($contract.' · '.$location.' · '.$hours.' · '.$remote);
  $eCiv      = $e($app['civility'] !== '' ? (string)$app['civility'] : 'M./Mme');
  $eLast     = $e((string)$app['last_name']);
  $eFirst    = $e((string)$app['first_name']);
  $eEmail    = $e((string)$app['email']);
  $ePhone    = $e((string)$app['phone']);
  $ePhoneHref= $e(preg_replace('/[^+\d]/', '', (string)$app['phone']) ?: (string)$app['phone']);
  $eCvName   = $e((string)$app['cv_original_name']);
  $eCvSize   = $e($cvSizeStr);
  $eAdminUrl = $e($adminUrl);
  $eMailSubj = rawurlencode('Votre candidature chez Prime Vision Solutions — '.$jobTitle);

  $innerHtml = <<<HTML
    <p style="margin:0 0 18px;font-size:15px;color:#172542;">
      Une nouvelle candidature vient d’être enregistrée depuis l’espace <strong>Carrières</strong> du site et son CV est joint directement à cet e-mail.
    </p>

    <!-- Bandeau Poste visé -->
    <div style="margin:0 0 22px;padding:18px 20px;border-radius:14px;background:linear-gradient(135deg,#F0F6FF 0%,#F9FBFF 100%);border:1px solid #C8DCFF;border-left:4px solid #0B5CFF;">
      <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#0B5CFF;margin-bottom:4px;">Poste détecté automatiquement · Réf. {$eJobRef}</div>
      <div style="font-size:18px;font-weight:800;color:#06122B;margin-bottom:4px;">{$eJob}</div>
      <div style="font-size:13px;color:#4B5B7C;">{$eMetaJob}</div>
    </div>

    <!-- Fiche Candidat structurée -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:separate;border-spacing:0;border:1px solid #E2EAF6;border-radius:14px;overflow:hidden;font-size:14px;">
      <tr style="background-color:#F8FAFE;">
        <td style="padding:12px 16px;width:36%;font-weight:700;color:#4B5B7C;border-bottom:1px solid #E8EEF8;">Dossier</td>
        <td style="padding:12px 16px;color:#06122B;font-weight:700;border-bottom:1px solid #E8EEF8;">{$eRef} <span style="font-weight:400;color:#667594;">({$e($submitted)})</span></td>
      </tr>
      <tr>
        <td style="padding:12px 16px;font-weight:700;color:#4B5B7C;border-bottom:1px solid #E8EEF8;">Civilité</td>
        <td style="padding:12px 16px;color:#06122B;border-bottom:1px solid #E8EEF8;">{$eCiv}</td>
      </tr>
      <tr style="background-color:#F8FAFE;">
        <td style="padding:12px 16px;font-weight:700;color:#4B5B7C;border-bottom:1px solid #E8EEF8;">Nom</td>
        <td style="padding:12px 16px;color:#06122B;font-weight:700;border-bottom:1px solid #E8EEF8;">{$eLast}</td>
      </tr>
      <tr>
        <td style="padding:12px 16px;font-weight:700;color:#4B5B7C;border-bottom:1px solid #E8EEF8;">Prénom</td>
        <td style="padding:12px 16px;color:#06122B;font-weight:700;border-bottom:1px solid #E8EEF8;">{$eFirst}</td>
      </tr>
      <tr style="background-color:#F8FAFE;">
        <td style="padding:12px 16px;font-weight:700;color:#4B5B7C;border-bottom:1px solid #E8EEF8;">Adresse e-mail</td>
        <td style="padding:12px 16px;border-bottom:1px solid #E8EEF8;"><a href="mailto:{$eEmail}" style="color:#0B5CFF;font-weight:600;text-decoration:none;">{$eEmail}</a></td>
      </tr>
      <tr>
        <td style="padding:12px 16px;font-weight:700;color:#4B5B7C;border-bottom:1px solid #E8EEF8;">Téléphone</td>
        <td style="padding:12px 16px;border-bottom:1px solid #E8EEF8;"><a href="tel:{$ePhoneHref}" style="color:#06122B;font-weight:600;text-decoration:none;">{$ePhone}</a></td>
      </tr>
      <tr style="background-color:#F8FAFE;">
        <td style="padding:12px 16px;font-weight:700;color:#4B5B7C;">Curriculum Vitae</td>
        <td style="padding:12px 16px;color:#067647;font-weight:700;">📎 {$eCvName} <span style="font-weight:400;color:#5B6987;">({$eCvSize} — joint à cet e-mail &amp; archivé dans l’admin)</span></td>
      </tr>
    </table>

    {$msgBlock}

    <!-- Boutons d'action -->
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:26px;">
      <tr>
        <td style="padding-right:12px;">
          <a href="{$eAdminUrl}" style="display:inline-block;padding:13px 24px;border-radius:999px;background-color:#0B5CFF;color:#FFFFFF;font-size:14px;font-weight:700;text-decoration:none;">Ouvrir dans le tableau de bord →</a>
        </td>
        <td>
          <a href="mailto:{$eEmail}?subject={$eMailSubj}" style="display:inline-block;padding:12px 22px;border-radius:999px;background-color:#EEF4FF;border:1px solid #C5D8FF;color:#0B5CFF;font-size:14px;font-weight:700;text-decoration:none;">Répondre au candidat</a>
        </td>
      </tr>
    </table>
HTML;

  $html = careers_email_shell_html(
    "Nouvelle candidature de {$fullName} pour le poste {$jobTitle}",
    'Recrutement RH',
    'Nouvelle candidature reçue',
    "{$fullName} vient de postuler à l’offre « {$jobTitle} ».",
    $innerHtml,
    'Notification interne automatique envoyée par le module Carrières de Prime Vision Solutions. Cliquez sur « Répondre » dans votre messagerie pour écrire directement au candidat.'
  );

  $cvPath     = careers_cv_path((string)($app['cv_stored_name'] ?? ''));
  $attachment = $cvPath ? [
    'name' => (string)$app['cv_original_name'],
    'mime' => (string)$app['cv_mime'],
    'path' => $cvPath,
  ] : null;

  return careers_send_mime_mail(
    CAREERS_RECRUITMENT_EMAIL,
    CAREERS_NOREPLY_EMAIL,
    'Prime Vision Solutions — Recrutement',
    $app['first_name'].' '.$app['last_name'].' <'.$app['email'].'>',
    $subject,
    $plain,
    $html,
    $attachment
  );
}

/**
 * 2) Accusé de réception envoyé au candidat depuis no-reply@primevisionsolutions.fr.
 * Contient le paragraphe personnalisé :
 * « Bonjour M./Mme [Nom et Prénom], nous avons bien reçu votre candidature sur le poste [Nom du poste]... »
 * @param array<string,mixed> $app
 * @param array<string,mixed> $offer
 */
function careers_send_candidate_email(array $app, array $offer): bool {
  $candEmail = trim((string)($app['email'] ?? ''));
  if (!filter_var($candEmail, FILTER_VALIDATE_EMAIL)) return false;

  $lang      = (string)($app['lang_code'] ?? 'fr');
  $civ       = (string)($app['civility'] ?? '');
  $honorific = $civ !== '' ? $civ : 'M./Mme';
  $fullName  = trim($app['last_name'].' '.$app['first_name']);
  $jobTitle  = (string)($app['offer_title'] ?: ($offer['title'] ?? ''));
  $location  = (string)($offer['location'] ?? 'Paris (75008)');
  $contract  = (string)($offer['contract_type'] ?? 'CDI');
  $hours     = (string)($offer['work_hours'] ?? '35h / semaine');
  $baseUrl   = defined('URL') ? rtrim(URL, '/') : 'https://primevisionsolutions.fr';
  $offerUrl  = $baseUrl.'/carrieres/'.rawurlencode((string)($app['offer_slug'] ?? ''));
  $submitted = date('d/m/Y à H:i', strtotime((string)($app['created_at'] ?? 'now')) ?: time());
  $e         = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');

  if ($lang === 'en') {
    $enHon   = $civ === 'M.' ? 'Mr.' : ($civ === 'Mme' ? 'Ms.' : 'Mr./Ms.');
    $subject = "Application received — {$jobTitle} | Prime Vision Solutions";
    $badge   = 'Application Confirmed';
    $head    = 'Thank you for your application';
    $sub     = "Reference {$app['reference']} · {$jobTitle}";
    $p1Plain = "Hello {$enHon} {$fullName},\n\nWe have received your application for the position of \"{$jobTitle}\" at Prime Vision Solutions, and we sincerely thank you for your interest in joining our team in Paris.";
    $p2Plain = "Our recruitment and technical leads will carefully review your resume ({$app['cv_original_name']}). If your profile matches the requirements of this role, we will reach out within 5 to 10 business days to schedule an introductory call.";
    $foot    = 'This is an automated message sent from no-reply@primevisionsolutions.fr — please do not reply directly to this email. You can review our GDPR privacy policy at primevisionsolutions.fr/confidentialite.';
    $lblRef  = 'Application ID';
    $lblRole = 'Position';
    $lblLoc  = 'Location & Schedule';
    $lblCv   = 'Resume received';
    $lblNext = 'What happens next?';
    $steps   = [
      '<strong>1. Careful review</strong> — Our team reviews every application with human attention (5–10 business days).',
      '<strong>2. Intro call (20 min)</strong> — A relaxed phone/video chat to discuss your background, goals and work preferences.',
      '<strong>3. Team &amp; craft interview</strong> — Meet your future peers to explore concrete projects and culture.',
    ];
    $ctaLbl  = 'View job posting →';
    $signOff = "Warm regards,\nThe Recruitment Team — Prime Vision Solutions";
    $p1Html  = "Hello <strong>{$e($enHon)} {$e($fullName)}</strong>,<br><br>We have received your application for the position of <strong>« {$e($jobTitle)} »</strong> at <strong>Prime Vision Solutions</strong>, and we sincerely thank you for your interest in joining our team.";
    $p2Html  = "Our recruitment team is now reviewing your resume (<strong>{$e((string)$app['cv_original_name'])}</strong>) with great care. Should your background match our current needs, we will get back to you within <strong>5 to 10 business days</strong> to arrange an initial conversation.";
    $signHtml= "Warm regards,<br><strong style=\"color:#06122B;\">The Recruitment Team — Prime Vision Solutions</strong>";
  } elseif ($lang === 'it') {
    $itHon   = $civ === 'M.' ? 'Sig.' : ($civ === 'Mme' ? 'Sig.ra' : 'Sig./Sig.ra');
    $subject = "Candidatura ricevuta — {$jobTitle} | Prime Vision Solutions";
    $badge   = 'Candidatura Ricevuta';
    $head    = 'Abbiamo ricevuto la tua candidatura';
    $sub     = "Riferimento {$app['reference']} · {$jobTitle}";
    $p1Plain = "Buongiorno {$itHon} {$fullName},\n\nabbiamo ricevuto la tua candidatura per la posizione di « {$jobTitle} » presso Prime Vision Solutions e ti ringraziamo sinceramente per l'interesse dimostrato verso la nostra agenzia.";
    $p2Plain = "Il nostro team esaminerà con attenzione il tuo profilo e il tuo CV ({$app['cv_original_name']}). Se la tua esperienza risulterà in linea con la posizione, ti ricontatteremo entro 5–10 giorni lavorativi per un primo colloquio conoscitivo.";
    $foot    = 'Questo messaggio automatico è inviato da no-reply@primevisionsolutions.fr — ti preghiamo di non rispondere direttamente a questa email. Informativa sulla privacy GDPR disponibile su primevisionsolutions.fr/confidentialite.';
    $lblRef  = 'Numero pratica';
    $lblRole = 'Posizione';
    $lblLoc  = 'Sede & Orario';
    $lblCv   = 'CV ricevuto';
    $lblNext = 'Le prossime tappe';
    $steps   = [
      '<strong>1. Analisi del profilo</strong> — Esaminiamo ogni candidatura con cura entro 5–10 giorni lavorativi.',
      '<strong>2. Primo colloquio (20 min)</strong> — Un confronto telefonico o video sul tuo percorso e sulle tue aspettative.',
      '<strong>3. Colloquio tecnico / team</strong> — Incontro con il responsabile del polo per approfondire progetti e metodo di lavoro.',
    ];
    $ctaLbl  = 'Rivedi l’offerta di lavoro →';
    $signOff = "Cordiali saluti,\nIl Team Risorse Umane — Prime Vision Solutions";
    $p1Html  = "Buongiorno <strong>{$e($itHon)} {$e($fullName)}</strong>,<br><br>abbiamo ricevuto la tua candidatura per la posizione di <strong>« {$e($jobTitle)} »</strong> presso <strong>Prime Vision Solutions</strong> e ti ringraziamo sinceramente per l’interesse dimostrato verso il nostro team.";
    $p2Html  = "Il nostro team di selezione esaminerà con attenzione il tuo CV (<strong>{$e((string)$app['cv_original_name'])}</strong>). Se il tuo profilo risulterà in linea con le esigenze del ruolo, ti contatteremo entro <strong>5–10 giorni lavorativi</strong> per fissare un primo colloquio conoscitivo.";
    $signHtml= "Cordiali saluti,<br><strong style=\"color:#06122B;\">Il Team Risorse Umane — Prime Vision Solutions</strong>";
  } else {
    $subject = "Confirmation de votre candidature — {$jobTitle} | Prime Vision Solutions";
    $badge   = 'Candidature enregistrée';
    $head    = 'Votre candidature a bien été reçue';
    $sub     = "Dossier {$app['reference']} · Reçue le {$submitted}";
    $p1Plain = "Bonjour {$honorific} {$fullName},\n\nNous avons bien reçu votre candidature sur le poste « {$jobTitle} » au sein de Prime Vision Solutions, et nous vous remercions sincèrement pour l’intérêt que vous portez à notre agence et à nos équipes.";
    $p2Plain = "Votre dossier ainsi que votre CV ({$app['cv_original_name']}) ont été transmis à notre équipe recrutement qui va les étudier avec la plus grande attention. Si votre profil correspond aux attentes de ce poste, nous reviendrons vers vous sous 5 à 10 jours ouvrés afin de convenir d’un premier échange.";
    $foot    = 'Cet e-mail automatique vous est adressé depuis no-reply@primevisionsolutions.fr — merci de ne pas répondre directement à ce message. Consultez notre politique de confidentialité (RGPD) sur primevisionsolutions.fr/confidentialite.';
    $lblRef  = 'Référence de suivi';
    $lblRole = 'Poste visé';
    $lblLoc  = 'Lieu & Rythme';
    $lblCv   = 'CV enregistré';
    $lblNext = 'Les prochaines étapes';
    $steps   = [
      '<strong>1. Étude attentive de votre profil</strong> — Chaque candidature est lue par notre équipe recrutement et le référent métier (retour sous 5 à 10 jours ouvrés).',
      '<strong>2. Premier échange découverte (20 min)</strong> — Un point téléphonique ou visio pour échanger sur votre parcours, vos envies et le cadre du poste.',
      '<strong>3. Rencontre métier &amp; équipe</strong> — Un entretien bienveillant autour de cas concrets avec votre futur pôle à Paris ou en visio.',
    ];
    $ctaLbl  = 'Revoir le descriptif du poste →';
    $signOff = "À très bientôt,\nL’équipe Recrutement — Prime Vision Solutions";
    $p1Html  = "Bonjour <strong>{$e($honorific)} {$e($fullName)}</strong>,<br><br>Nous avons bien reçu votre candidature sur le poste <strong>« {$e($jobTitle)} »</strong> au sein de <strong>Prime Vision Solutions</strong>, et nous vous remercions sincèrement pour l’intérêt que vous portez à notre agence et à nos équipes.";
    $p2Html  = "Votre dossier ainsi que votre CV (<strong>{$e((string)$app['cv_original_name'])}</strong>) ont bien été transmis à notre équipe recrutement qui va les étudier avec la plus grande attention. Si votre profil correspond aux attentes de ce poste, nous reviendrons vers vous sous <strong>5 à 10 jours ouvrés</strong> afin de planifier un premier échange.";
    $signHtml= "À très bientôt,<br><strong style=\"color:#06122B;\">L’équipe Recrutement — Prime Vision Solutions</strong>";
  }

  $plain = $p1Plain."\n\n".$p2Plain."\n\n"
    ."----------------------------------------------------\n"
    ."{$lblRef} : {$app['reference']}\n"
    ."{$lblRole} : {$jobTitle}\n"
    ."{$lblLoc} : {$contract} · {$location} · {$hours}\n"
    ."{$lblCv} : {$app['cv_original_name']}\n"
    ."----------------------------------------------------\n\n"
    .$signOff."\n".$offerUrl."\n";

  $stepsHtml = '';
  foreach ($steps as $stLine) {
    $stepsHtml .= '<li style="margin:0 0 8px;color:#273656;font-size:14px;line-height:1.55;">'.$stLine.'</li>';
  }

  $eRef      = $e((string)$app['reference']);
  $eJob      = $e($jobTitle);
  $eLoc      = $e($contract.' · '.$location.' · '.$hours);
  $eCv       = $e((string)$app['cv_original_name']);
  $eOfferUrl = $e($offerUrl);

  $innerHtml = <<<HTML
    <p style="margin:0 0 16px;font-size:15.5px;color:#10203F;line-height:1.7;">{$p1Html}</p>
    <p style="margin:0 0 24px;font-size:15px;color:#2C3D5E;line-height:1.7;">{$p2Html}</p>

    <!-- Carte récapitulative élégante -->
    <div style="margin:0 0 24px;padding:20px 22px;border-radius:16px;background:linear-gradient(180deg,#F5F9FF 0%,#FCFDFE 100%);border:1px solid #D5E3FA;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:14px;">
        <tr>
          <td style="padding:6px 0;color:#5B6987;width:38%;">{$e($lblRef)}</td>
          <td style="padding:6px 0;color:#06122B;font-weight:700;">{$eRef}</td>
        </tr>
        <tr>
          <td style="padding:6px 0;color:#5B6987;">{$e($lblRole)}</td>
          <td style="padding:6px 0;color:#0B5CFF;font-weight:700;">{$eJob}</td>
        </tr>
        <tr>
          <td style="padding:6px 0;color:#5B6987;">{$e($lblLoc)}</td>
          <td style="padding:6px 0;color:#06122B;">{$eLoc}</td>
        </tr>
        <tr>
          <td style="padding:6px 0;color:#5B6987;">{$e($lblCv)}</td>
          <td style="padding:6px 0;color:#067647;font-weight:600;">✓ {$eCv}</td>
        </tr>
      </table>
    </div>

    <!-- Prochaines étapes -->
    <div style="margin:0 0 26px;padding:18px 22px;border-radius:14px;background-color:#F8FAFC;border:1px solid #E5ECF6;">
      <div style="font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:0.08em;color:#0B5CFF;margin-bottom:10px;">{$e($lblNext)}</div>
      <ul style="margin:0;padding-left:18px;">{$stepsHtml}</ul>
    </div>

    <div style="margin:0 0 26px;">
      <a href="{$eOfferUrl}" style="display:inline-block;padding:13px 26px;border-radius:999px;background-color:#0B5CFF;color:#FFFFFF;font-size:14px;font-weight:700;text-decoration:none;">{$e($ctaLbl)}</a>
    </div>

    <p style="margin:0;font-size:14.5px;color:#2C3D5E;line-height:1.65;">{$signHtml}</p>
HTML;

  $html = careers_email_shell_html(
    "Bonjour {$honorific} {$fullName}, nous avons bien reçu votre candidature sur le poste {$jobTitle}.",
    $badge,
    $head,
    $sub,
    $innerHtml,
    $foot
  );

  // Aucun en-tête Reply-To : le candidat voit uniquement l'adresse d'expédition no-reply@primevisionsolutions.fr
  return careers_send_mime_mail(
    $candEmail,
    CAREERS_NOREPLY_EMAIL,
    'Prime Vision Solutions',
    '',
    $subject,
    $plain,
    $html,
    null
  );
}
