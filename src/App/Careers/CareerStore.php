<?php

declare(strict_types=1);

namespace App\Careers;

use finfo;
use HttpCache;
use PDO;
use Throwable;

require_once \dirname(__DIR__, 2).'/Cms/careers.php'; // constantes et façades historiques

/**
 * Bibliothèque migrée depuis src/Cms/careers.php (les fonctions historiques restent disponibles comme façades).
 */
final class CareerStore
{
    public static function storageDir(string $sub = ''): string
    {
        $base = STORAGE_PATH.'/data/careers';
        if (!is_dir($base)) {
            @mkdir($base, 0750, true);
        }
        $ht = $base.'/.htaccess';
        if (!is_file($ht)) {
            @file_put_contents($ht, "Require all denied\n<IfModule !mod_authz_core.c>\n  Order deny,allow\n  Deny from all\n</IfModule>\n");
        }
        if ($sub === '') {
            return $base;
        }
        $dir = $base.'/'.trim($sub, '/');
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        return $dir;
    }

    public static function cvDir(): string
    {
        return self::storageDir('cv');
    }

    public static function ensureTables(): bool
    {
        static $ready = null;
        if ($ready !== null) {
            return $ready;
        }
        if (!\App\Cms\CmsStore::databaseEnabled()) {
            $ready = false;
            return false;
        }
        if (\App\Cms\CmsStore::schemaGuard()->isVerified('careers', (\dirname(__DIR__, 2).'/Cms/careers.php'))) {
            $ready = true;
            return true;
        }
        try {
            $pdo    = \App\Cms\CmsStore::database();
            $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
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
                foreach ($pdo->query('PRAGMA table_info(career_offers)')->fetchAll() as $col) {
                    if (($col['name'] ?? '') === 'meta_title') {
                        $hasMetaCol = true;
                        break;
                    }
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
            \App\Cms\CmsStore::schemaGuard()->markVerified('careers', (\dirname(__DIR__, 2).'/Cms/careers.php'));
            $ready = true;
        } catch (Throwable $e) {
            error_log('[PVS Careers DB] '.$e->getMessage());
            $ready = false;
        }
        return $ready;
    }

    /** @return list<array<string,mixed>> */
    public static function seedCatalog(): array
    {
        $file = ROOT_PATH.'/content/careers-seed.php';
        $list = is_file($file) ? require $file : [];
        return is_array($list) ? array_values($list) : [];
    }

    public static function ensureSeeded(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        $meta = \App\Cms\CmsStore::json('careers_meta.json');
        if (!empty($meta['seeded'])) {
            return;
        }
        $existing = self::offersRawAll(false);
        if (!$existing) {
            self::seedDefaults(false);
        }
        \App\Cms\CmsStore::save('careers_meta.json', [
            'seeded'    => true,
            'seeded_at' => date('c'),
        ]);
    }

    public static function seedDefaults(bool $overwrite = false): int
    {
        $inserted = 0;
        foreach (self::seedCatalog() as $offer) {
            $slug = self::cleanSlug((string) ($offer['slug'] ?? ''));
            if ($slug === '') {
                continue;
            }
            $found = self::offerRawFind($slug);
            if ($found && !$overwrite) {
                continue;
            }
            $offer['_seed'] = true;
            if (self::offerSave($offer, $found ? $slug : '')) {
                $inserted++;
            }
        }
        \App\Cms\CmsStore::save('careers_meta.json', [
            'seeded'    => true,
            'seeded_at' => date('c'),
        ]);
        return $inserted;
    }

    public static function cleanSlug(string $s): string
    {
        $s = strtolower(trim($s));
        return preg_match('/^[a-z0-9][a-z0-9-]{0,118}$/', $s) ? $s : '';
    }

    public static function slugify(string $text): string
    {
        $map = [
            'à' => 'a','â' => 'a','ä' => 'a','á' => 'a','ã' => 'a','ç' => 'c','é' => 'e','è' => 'e','ê' => 'e','ë' => 'e',
            'î' => 'i','ï' => 'i','í' => 'i','ì' => 'i','ô' => 'o','ö' => 'o','ó' => 'o','ò' => 'o','ù' => 'u','û' => 'u',
            'ü' => 'u','ú' => 'u','ÿ' => 'y','ñ' => 'n','œ' => 'oe','æ' => 'ae',
        ];
        $s = strtr(mb_strtolower(trim($text), 'UTF-8'), $map);
        $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
        $s = trim($s, '-');
        return substr($s !== '' ? $s : 'offre-emploi', 0, 110);
    }

    /** @param mixed $val @return list<string> */
    public static function parseLines(mixed $val): array
    {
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
            if (!is_scalar($line)) {
                continue;
            }
            $clean = trim((string) $line);
            $clean = preg_replace('/^[\-\•\*]\s*/u', '', $clean) ?? $clean;
            if ($clean !== '') {
                $out[] = mb_substr($clean, 0, 320);
            }
        }
        return array_values($out);
    }

    /** @return list<string> */
    public static function parseSkills(string $skills): array
    {
        $parts = preg_split('/[,;|]+/', $skills) ?: [];
        $out   = [];
        foreach ($parts as $p) {
            $t = trim($p);
            if ($t !== '') {
                $out[] = mb_substr($t, 0, 50);
            }
        }
        return array_values(array_unique($out));
    }

    /**
     * Normalise un enregistrement d'offre d'emploi (SQL ou JSON) vers une structure homogène.
     * @param array<string,mixed> $r
     * @return array<string,mixed>
     */
    public static function normalizeOffer(array $r): array
    {
        $translations = $r['translations'] ?? ($r['translations_json'] ?? null);
        if (is_string($translations) && $translations !== '') {
            $dec = json_decode($translations, true);
            $translations = is_array($dec) ? $dec : [];
        }
        if (!is_array($translations)) {
            $translations = [];
        }

        $status = (string) ($r['status'] ?? 'published');
        if (!in_array($status, ['published', 'draft', 'closed'], true)) {
            $status = 'published';
        }
        $pubAt = (string) ($r['published_at'] ?? date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $pubAt)) {
            $pubAt = date('Y-m-d');
        }

        $skillsStr = trim((string) ($r['skills'] ?? ''));
        return [
            'id'            => isset($r['id']) ? (int) $r['id'] : 0,
            'slug'          => self::cleanSlug((string) ($r['slug'] ?? '')),
            'reference'     => trim((string) ($r['reference'] ?? '')),
            'title'         => trim((string) ($r['title'] ?? '')),
            'meta_title'    => trim((string) ($r['meta_title'] ?? '')),
            'department'    => trim((string) ($r['department'] ?? 'Ingénierie & Tech')),
            'contract_type' => trim((string) ($r['contract_type'] ?? 'CDI')),
            'location'      => trim((string) ($r['location'] ?? 'Paris (75008)')),
            'remote_policy' => trim((string) ($r['remote_policy'] ?? 'Télétravail possible')),
            'work_hours'    => trim((string) ($r['work_hours'] ?? '35h / semaine')),
            'salary'        => trim((string) ($r['salary'] ?? 'Selon l’expérience')),
            'experience'    => trim((string) ($r['experience'] ?? '')),
            'skills'        => $skillsStr,
            'skills_list'   => self::parseSkills($skillsStr),
            'summary'       => trim((string) ($r['summary'] ?? '')),
            'description'   => (string) ($r['description'] ?? ''),
            'missions'      => self::parseLines($r['missions'] ?? ($r['missions_json'] ?? [])),
            'profile_reqs'  => self::parseLines($r['profile_reqs'] ?? ($r['profile_json'] ?? [])),
            'benefits'      => self::parseLines($r['benefits'] ?? ($r['benefits_json'] ?? [])),
            'translations'  => $translations,
            'is_featured'   => !empty($r['is_featured']),
            'status'        => $status,
            'published_at'  => $pubAt,
            'created_at'    => (string) ($r['created_at'] ?? $pubAt.' 09:00:00'),
            'updated_at'    => (string) ($r['updated_at'] ?? $pubAt.' 09:00:00'),
        ];
    }

    /**
     * Applique la traduction éventuelle ('en' ou 'it') à une offre normalisée.
     * @param array<string,mixed> $offer
     * @return array<string,mixed>
     */
    public static function localizeOffer(array $offer, ?string $lang = null): array
    {
        $lang = $lang ?? (function_exists('pvs_current_lang') ? \App\I18n\Languages::current() : 'fr');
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
                $parsed = self::parseLines($tr[$listField]);
                if ($parsed) {
                    $offer[$listField] = $parsed;
                }
            }
        }
        return $offer;
    }

    /** @return list<array<string,mixed>> */
    public static function offersRawAll(bool $autoSeed = true): array
    {
        if ($autoSeed) {
            self::ensureSeeded();
        }
        if (self::ensureTables()) {
            try {
                $rows = \App\Cms\CmsStore::database()
                  ->query('SELECT * FROM career_offers ORDER BY is_featured DESC, published_at DESC, id DESC')
                  ->fetchAll();
                $out = [];
                foreach ($rows as $row) {
                    $norm = self::normalizeOffer($row);
                    if ($norm['slug'] !== '') {
                        $out[] = $norm;
                    }
                }
                return $out;
            } catch (Throwable $e) {
                error_log('[PVS Careers Offers List] '.$e->getMessage());
            }
        }

        $dir   = self::storageDir('offers');
        $files = glob($dir.'/*.json') ?: [];
        $out   = [];
        foreach ($files as $f) {
            $raw = @file_get_contents($f);
            $dec = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($dec)) {
                $norm = self::normalizeOffer($dec);
                if ($norm['slug'] !== '') {
                    $out[] = $norm;
                }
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
    public static function offerRawFind(string $slug): ?array
    {
        $slug = self::cleanSlug($slug);
        if ($slug === '') {
            return null;
        }

        if (self::ensureTables()) {
            try {
                $st = \App\Cms\CmsStore::database()->prepare('SELECT * FROM career_offers WHERE slug = ? LIMIT 1');
                $st->execute([$slug]);
                $row = $st->fetch();
                return is_array($row) ? self::normalizeOffer($row) : null;
            } catch (Throwable $e) {
                error_log('[PVS Careers Offer Find] '.$e->getMessage());
            }
        }

        $path = self::storageDir('offers').'/'.$slug.'.json';
        if (!is_file($path)) {
            return null;
        }
        $dec = json_decode((string) @file_get_contents($path), true);
        return is_array($dec) ? self::normalizeOffer($dec) : null;
    }

    /** @return list<array<string,mixed>> */
    public static function offersAll(?string $lang = null): array
    {
        $all = self::offersRawAll(true);
        if ($lang === null && (!function_exists('pvs_current_lang') || \App\I18n\Languages::current() === 'fr')) {
            return $all;
        }
        return array_map(static fn(array $o) => self::localizeOffer($o, $lang), $all);
    }

    /** @return list<array<string,mixed>> */
    public static function offersPublished(?string $lang = null): array
    {
        $published = array_values(array_filter(
            self::offersRawAll(true),
            static fn(array $o) => ($o['status'] ?? '') === 'published'
        ));
        return array_map(static fn(array $o) => self::localizeOffer($o, $lang), $published);
    }

    /**
     * Calcule le <title> SEO d'une offre d'emploi (/carrieres/{slug}) en <= 60 caractères sans couper de mot :
     * - Si meta_title est renseigné dans /admin/careers.php : utilisé tel quel.
     * - Sinon : "{Poste} (H/F) à Paris 8e | Prime Vision" (FR) / "{Role} (M/F) in Paris | Prime Vision" (EN),
     *   en raccourcissant {Poste} aux frontières de mots si nécessaire.
     * @param array<string,mixed> $offer
     */
    public static function seoTitle(array $offer, ?string $lang = null): string
    {
        $custom = trim((string) ($offer['meta_title'] ?? ''));
        if ($custom !== '') {
            return $custom;
        }

        $lang = $lang ?? (function_exists('pvs_current_lang') ? \App\I18n\Languages::current() : 'fr');
        $suffix = match ($lang) {
            'en'    => ' (M/F) in Paris | Prime Vision',
            'it'    => ' (M/F) a Parigi | Prime Vision',
            default => ' (H/F) à Paris 8e | Prime Vision',
        };

        $rawRole = trim((string) ($offer['title'] ?? ''));
        $rawRole = (string) preg_replace('/\s*\((?:H\s*\/\s*F|F\s*\/\s*H|M\s*\/\s*F|F\s*\/\s*M)\)\s*$/iu', '', $rawRole);
        $rawRole = (string) preg_replace('/\s*[\/—–-]\s*/u', ' ', $rawRole);
        $rawRole = trim((string) preg_replace('/\s+/u', ' ', $rawRole));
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
            $last  = mb_strtolower((string) end($parts), 'UTF-8');
            $last  = trim($last, ' ,;:–—-·|&/');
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
    public static function offerFind(string $slug, bool $onlyPublished = false, ?string $lang = null): ?array
    {
        self::ensureSeeded();
        $offer = self::offerRawFind($slug);
        if (!$offer) {
            return null;
        }
        if ($onlyPublished && ($offer['status'] ?? '') !== 'published') {
            return null;
        }
        return self::localizeOffer($offer, $lang);
    }

    /**
     * Crée ou met à jour une offre d'emploi.
     * @param array<string,mixed> $input
     */
    public static function offerSave(array $input, string $originalSlug = ''): bool
    {
        $norm = self::normalizeOffer($input);
        if ($norm['slug'] === '' && $norm['title'] !== '') {
            $norm['slug'] = self::slugify($norm['title']);
        }
        if ($norm['slug'] === '' || $norm['title'] === '') {
            return false;
        }
        if ($norm['reference'] === '') {
            $norm['reference'] = 'PVS-'.strtoupper(substr(md5($norm['slug']), 0, 6));
        }

        $orig = self::cleanSlug($originalSlug);
        $missionsJson     = json_encode($norm['missions'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
        $profileJson      = json_encode($norm['profile_reqs'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
        $benefitsJson     = json_encode($norm['benefits'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
        $translationsJson = $norm['translations']
          ? (json_encode($norm['translations'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: null)
          : null;

        if (self::ensureTables()) {
            try {
                $pdo    = \App\Cms\CmsStore::database();
                $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
                $target = $orig !== '' ? $orig : $norm['slug'];
                $stChk  = $pdo->prepare('SELECT id FROM career_offers WHERE slug = ? LIMIT 1');
                $stChk->execute([$target]);
                $existingId = (int) ($stChk->fetchColumn() ?: 0);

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
                    $isSeed = !empty($input['_seed']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $norm['published_at']);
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
                if (class_exists('HttpCache')) {
                    HttpCache::purge();
                }
                return true;
            } catch (Throwable $e) {
                error_log('[PVS Careers Offer Save] '.$e->getMessage());
                return false;
            }
        }

        $dir = self::storageDir('offers');
        if ($orig !== '' && $orig !== $norm['slug']) {
            @unlink($dir.'/'.$orig.'.json');
        }
        if ($norm['id'] <= 0) {
            $norm['id'] = (int) (hexdec(substr(md5($norm['slug']), 0, 7)));
        }
        $isSeedJson = !empty($input['_seed']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $norm['published_at']);
        $norm['updated_at'] = $isSeedJson ? ($norm['published_at'].' 09:00:00') : date('Y-m-d H:i:s');
        $json = json_encode($norm, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $ok   = $json !== false && file_put_contents($dir.'/'.$norm['slug'].'.json', $json, LOCK_EX) !== false;
        if ($ok && class_exists('HttpCache')) {
            HttpCache::purge();
        }
        return $ok;
    }

    public static function offerDelete(string $slug): bool
    {
        $slug = self::cleanSlug($slug);
        if ($slug === '') {
            return false;
        }

        if (self::ensureTables()) {
            try {
                $st = \App\Cms\CmsStore::database()->prepare('DELETE FROM career_offers WHERE slug = ?');
                $ok = $st->execute([$slug]);
                if ($ok && class_exists('HttpCache')) {
                    HttpCache::purge();
                }
                return $ok;
            } catch (Throwable $e) {
                error_log('[PVS Careers Offer Delete] '.$e->getMessage());
                return false;
            }
        }

        $path = self::storageDir('offers').'/'.$slug.'.json';
        $ok   = !is_file($path) || @unlink($path);
        if ($ok && class_exists('HttpCache')) {
            HttpCache::purge();
        }
        return $ok;
    }

    /**
     * Vérifie strictement un fichier CV téléversé (PDF, DOC ou DOCX jusqu'à 5 Mo).
     * @param array<string,mixed> $file Entrée $_FILES['cv']
     * @return array{ok:bool,error?:string,tmp?:string,orig_name?:string,ext?:string,mime?:string,size?:int}
     */
    public static function validateCv(array $file): array
    {
        $errCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errCode === UPLOAD_ERR_NO_FILE || empty($file['tmp_name'])) {
            return ['ok' => false, 'error' => 'missing'];
        }
        if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
            return ['ok' => false, 'error' => 'size'];
        }
        if ($errCode !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'upload'];
        }

        $tmp = (string) $file['tmp_name'];
        $allowMockUpload = defined('PVS_ALLOW_TEST_UPLOAD') && PVS_ALLOW_TEST_UPLOAD === true;
        if (!$allowMockUpload && PHP_SAPI !== 'cli' && !is_uploaded_file($tmp)) {
            return ['ok' => false, 'error' => 'upload'];
        }
        if (!is_file($tmp) || !is_readable($tmp)) {
            return ['ok' => false, 'error' => 'upload'];
        }

        $size = (int) @filesize($tmp);
        if ($size <= 0 || $size > CAREERS_MAX_CV_BYTES) {
            return ['ok' => false, 'error' => 'size'];
        }

        $rawName = str_replace(["\0", '/', '\\'], '', trim((string) ($file['name'] ?? 'cv.pdf')));
        $ext     = strtolower((string) pathinfo($rawName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'doc', 'docx'], true)) {
            return ['ok' => false, 'error' => 'format'];
        }

        // Lecture des octets magiques d'en-tête et du type MIME réel
        $head = (string) @file_get_contents($tmp, false, null, 0, 16);
        $mime = '';
        if (class_exists('finfo')) {
            $fi   = new finfo(FILEINFO_MIME_TYPE);
            $mime = strtolower((string) ($fi->file($tmp) ?: ''));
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
            $rawContent = (string) @file_get_contents($tmp, false, null, 0, 262144);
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

        $baseName = preg_replace('/[^a-zA-Z0-9._\-\sÀ-ÿ]/u', '_', (string) pathinfo($rawName, PATHINFO_FILENAME)) ?? 'CV';
        $baseName = trim(preg_replace('/_+/', '_', $baseName) ?? 'CV', ' ._');
        if ($baseName === '') {
            $baseName = 'CV';
        }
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
    public static function storeCv(array $validated): ?string
    {
        $dir        = self::cvDir();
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

    public static function cvPath(string $storedName): ?string
    {
        $clean = basename(trim($storedName));
        if ($clean === '' || !preg_match('/^cv-\d{8}-[a-f0-9]{24}\.(pdf|doc|docx)$/', $clean)) {
            return null;
        }
        $path = self::cvDir().'/'.$clean;
        return is_file($path) ? $path : null;
    }

    public static function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', ' ').' Mo';
        }
        return max(1, (int) round($bytes / 1024)).' Ko';
    }

    public static function generateAppReference(): string
    {
        return 'CAND-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(2)));
    }

    /**
     * Enregistre une candidature, déclenche l'envoi des 2 e-mails (RH + Candidat) et met à jour les témoins d'envoi.
     * @param array<string,mixed> $data
     * @param array<string,mixed> $offer Offre détectée automatiquement
     * @return array<string,mixed>|null
     */
    public static function submitApplication(array $data, array $offer): ?array
    {
        $ref      = self::generateAppReference();
        $now      = date('Y-m-d H:i:s');
        $civility = in_array(($data['civility'] ?? ''), ['M.', 'Mme'], true) ? (string) $data['civility'] : '';

        $record = [
            'id'                  => 0,
            'reference'           => $ref,
            'offer_id'            => (int) ($offer['id'] ?? 0) ?: null,
            'offer_slug'          => (string) ($offer['slug'] ?? ''),
            'offer_title'         => (string) ($offer['title'] ?? ''),
            'offer_ref'           => (string) ($offer['reference'] ?? ''),
            'civility'            => $civility,
            'last_name'           => mb_substr(trim((string) ($data['last_name'] ?? '')), 0, 100),
            'first_name'          => mb_substr(trim((string) ($data['first_name'] ?? '')), 0, 100),
            'email'               => mb_substr(strtolower(trim((string) ($data['email'] ?? ''))), 0, 254),
            'phone'               => mb_substr(trim((string) ($data['phone'] ?? '')), 0, 50),
            'message'             => mb_substr(trim((string) ($data['message'] ?? '')), 0, 2500),
            'cv_original_name'    => (string) ($data['cv_original_name'] ?? 'cv.pdf'),
            'cv_stored_name'      => (string) ($data['cv_stored_name'] ?? ''),
            'cv_mime'             => (string) ($data['cv_mime'] ?? 'application/pdf'),
            'cv_size'             => (int) ($data['cv_size'] ?? 0),
            'lang_code'           => in_array(($data['lang_code'] ?? 'fr'), ['fr', 'en', 'it'], true) ? (string) $data['lang_code'] : 'fr',
            'status'              => 'new',
            'internal_notes'      => '',
            'admin_mail_sent'     => 0,
            'candidate_mail_sent' => 0,
            'consent_at'          => $now,
            'created_at'          => $now,
            'updated_at'          => $now,
        ];

        $savedToDb = false;
        if (self::ensureTables()) {
            try {
                $pdo = \App\Cms\CmsStore::database();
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
                $record['id'] = (int) $pdo->lastInsertId();
                $savedToDb    = true;
            } catch (Throwable $e) {
                error_log('[PVS Careers App Insert] '.$e->getMessage());
            }
        }

        if (!$savedToDb) {
            $dir          = self::storageDir('applications');
            $record['id'] = (int) (time() * 1000 + random_int(10, 999));
            $json         = json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($json === false || file_put_contents($dir.'/'.$record['id'].'.json', $json, LOCK_EX) === false) {
                return null;
            }
        }

        // Envoi des deux e-mails transactionnels : RH (contact@primevisionsolutions.com) + Candidat (depuis no-reply@primevisionsolutions.fr)
        $adminOk = \App\Careers\CareerMailer::sendAdminEmail($record, $offer);
        $candOk  = \App\Careers\CareerMailer::sendCandidateEmail($record, $offer);

        $record['admin_mail_sent']     = $adminOk ? 1 : 0;
        $record['candidate_mail_sent'] = $candOk ? 1 : 0;

        if ($savedToDb) {
            try {
                \App\Cms\CmsStore::database()
                  ->prepare('UPDATE career_applications SET admin_mail_sent = ?, candidate_mail_sent = ? WHERE id = ?')
                  ->execute([$record['admin_mail_sent'], $record['candidate_mail_sent'], $record['id']]);
            } catch (Throwable $e) {
                error_log('[PVS Careers App Mail Flags] '.$e->getMessage());
            }
        } else {
            $dir  = self::storageDir('applications');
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
    public static function applicationsList(array $filters = []): array
    {
        $fStatus = trim((string) ($filters['status'] ?? ''));
        $fOffer  = trim((string) ($filters['offer_slug'] ?? ''));
        $fQuery  = mb_strtolower(trim((string) ($filters['q'] ?? '')), 'UTF-8');

        $rows = [];
        if (self::ensureTables()) {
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
                $st  = \App\Cms\CmsStore::database()->prepare($sql);
                $st->execute($params);
                $rows = $st->fetchAll();
            } catch (Throwable $e) {
                error_log('[PVS Careers Apps List] '.$e->getMessage());
            }
        } else {
            $dir   = self::storageDir('applications');
            $files = glob($dir.'/*.json') ?: [];
            foreach ($files as $f) {
                $dec = json_decode((string) @file_get_contents($f), true);
                if (!is_array($dec)) {
                    continue;
                }
                if ($fStatus !== '' && $fStatus !== 'all' && ($dec['status'] ?? '') !== $fStatus) {
                    continue;
                }
                if ($fOffer !== '' && $fOffer !== 'all' && ($dec['offer_slug'] ?? '') !== $fOffer) {
                    continue;
                }
                if ($fQuery !== '') {
                    $hay = mb_strtolower(implode(' ', [
                        $dec['last_name'] ?? '', $dec['first_name'] ?? '', $dec['email'] ?? '',
                        $dec['phone'] ?? '', $dec['offer_title'] ?? '', $dec['reference'] ?? '',
                    ]), 'UTF-8');
                    if (!str_contains($hay, $fQuery)) {
                        continue;
                    }
                }
                $rows[] = $dec;
            }
            usort($rows, static fn(array $a, array $b) => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));
        }

        return array_values($rows);
    }

    /** @return ?array<string,mixed> */
    public static function applicationFind(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        if (self::ensureTables()) {
            try {
                $st = \App\Cms\CmsStore::database()->prepare('SELECT * FROM career_applications WHERE id = ? LIMIT 1');
                $st->execute([$id]);
                $r = $st->fetch();
                return is_array($r) ? $r : null;
            } catch (Throwable $e) {
                error_log('[PVS Careers App Find] '.$e->getMessage());
            }
        }
        $path = self::storageDir('applications').'/'.$id.'.json';
        if (!is_file($path)) {
            return null;
        }
        $dec = json_decode((string) @file_get_contents($path), true);
        return is_array($dec) ? $dec : null;
    }

    public static function applicationUpdate(int $id, string $status, string $notes): bool
    {
        $allowed = ['new', 'shortlisted', 'interview', 'offer', 'hired', 'rejected', 'spam'];
        if ($id <= 0 || !in_array($status, $allowed, true)) {
            return false;
        }
        $notes = mb_substr(trim($notes), 0, 5000);

        if (self::ensureTables()) {
            try {
                $pdo    = \App\Cms\CmsStore::database();
                $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
                $nowExp = $driver === 'sqlite' ? "datetime('now')" : 'NOW()';
                $st     = $pdo->prepare("UPDATE career_applications SET status = ?, internal_notes = ?, updated_at = $nowExp WHERE id = ?");
                return $st->execute([$status, $notes !== '' ? $notes : null, $id]);
            } catch (Throwable $e) {
                error_log('[PVS Careers App Update] '.$e->getMessage());
                return false;
            }
        }

        $path = self::storageDir('applications').'/'.$id.'.json';
        if (!is_file($path)) {
            return false;
        }
        $dec = json_decode((string) @file_get_contents($path), true);
        if (!is_array($dec)) {
            return false;
        }
        $dec['status']         = $status;
        $dec['internal_notes'] = $notes;
        $dec['updated_at']     = date('Y-m-d H:i:s');
        $json = json_encode($dec, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $json !== false && file_put_contents($path, $json, LOCK_EX) !== false;
    }

    public static function applicationDelete(int $id): bool
    {
        $app = self::applicationFind($id);
        if (!$app) {
            return false;
        }

        // Suppression physique du fichier CV associé (conformité RGPD)
        $cvPath = self::cvPath((string) ($app['cv_stored_name'] ?? ''));
        if ($cvPath && is_file($cvPath)) {
            @unlink($cvPath);
        }

        if (self::ensureTables()) {
            try {
                return \App\Cms\CmsStore::database()->prepare('DELETE FROM career_applications WHERE id = ?')->execute([$id]);
            } catch (Throwable $e) {
                error_log('[PVS Careers App Delete] '.$e->getMessage());
                return false;
            }
        }

        $path = self::storageDir('applications').'/'.$id.'.json';
        return !is_file($path) || @unlink($path);
    }

    /** @return array<string,int> */
    public static function applicationCounts(): array
    {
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
        if (self::ensureTables()) {
            try {
                $rows = \App\Cms\CmsStore::database()
                  ->query('SELECT status, COUNT(*) AS cnt FROM career_applications GROUP BY status')
                  ->fetchAll();
                foreach ($rows as $r) {
                    $st = (string) ($r['status'] ?? '');
                    $n  = (int) ($r['cnt'] ?? 0);
                    if (isset($counts[$st])) {
                        $counts[$st] = $n;
                    }
                    $counts['all'] += $n;
                }
                return $counts;
            } catch (Throwable $e) {
                error_log('[PVS Careers App Counts] '.$e->getMessage());
            }
        }

        foreach (self::applicationsList() as $app) {
            $st = (string) ($app['status'] ?? 'new');
            if (isset($counts[$st])) {
                $counts[$st]++;
            }
            $counts['all']++;
        }
        return $counts;
    }

    /** @return array<string,int> Nombre de candidatures par offer_slug */
    public static function applicationCountsByOffer(): array
    {
        $map = [];
        if (self::ensureTables()) {
            try {
                $rows = \App\Cms\CmsStore::database()
                  ->query('SELECT offer_slug, COUNT(*) AS cnt FROM career_applications GROUP BY offer_slug')
                  ->fetchAll();
                foreach ($rows as $r) {
                    $map[(string) $r['offer_slug']] = (int) $r['cnt'];
                }
                return $map;
            } catch (Throwable $e) {
                error_log('[PVS Careers Counts By Offer] '.$e->getMessage());
            }
        }
        foreach (self::applicationsList() as $app) {
            $s = (string) ($app['offer_slug'] ?? '');
            if ($s !== '') {
                $map[$s] = ($map[$s] ?? 0) + 1;
            }
        }
        return $map;
    }

    public static function newApplicationsCount(): int
    {
        $c = self::applicationCounts();
        return (int) ($c['new'] ?? 0);
    }
}
