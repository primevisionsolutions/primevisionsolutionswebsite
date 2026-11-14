<?php

namespace App\I18n;

use HttpCache;
use PDO;
use Throwable;

require_once \dirname(__DIR__, 2).'/Cms/i18n.php'; // constantes et façades historiques

/**
 * Bibliothèque migrée depuis src/Cms/i18n.php (les fonctions historiques restent disponibles comme façades).
 */
final class Languages
{
  /**
   * Catalogue des langues sélectionnables par l'administrateur dans /admin/languages.php.
   * @return array<string, array{code:string,label:string,native:string,native_label:string,flag:string,flag_code:string,dir:string,og:string,sort:int}>
   */
  public static function available(): array {
    return [
      'fr' => ['code'=>'fr', 'label'=>'Français',    'native'=>'Français',   'native_label'=>'Français',   'flag'=>'fr', 'flag_code'=>'fr', 'dir'=>'ltr', 'og'=>'fr_FR', 'sort'=>1],
      'en' => ['code'=>'en', 'label'=>'Anglais',     'native'=>'English',    'native_label'=>'English',    'flag'=>'gb', 'flag_code'=>'gb', 'dir'=>'ltr', 'og'=>'en_US', 'sort'=>2],
      'es' => ['code'=>'es', 'label'=>'Espagnol',    'native'=>'Español',    'native_label'=>'Español',    'flag'=>'es', 'flag_code'=>'es', 'dir'=>'ltr', 'og'=>'es_ES', 'sort'=>3],
      'de' => ['code'=>'de', 'label'=>'Allemand',    'native'=>'Deutsch',    'native_label'=>'Deutsch',    'flag'=>'de', 'flag_code'=>'de', 'dir'=>'ltr', 'og'=>'de_DE', 'sort'=>4],
      'it' => ['code'=>'it', 'label'=>'Italien',     'native'=>'Italiano',   'native_label'=>'Italiano',   'flag'=>'it', 'flag_code'=>'it', 'dir'=>'ltr', 'og'=>'it_IT', 'sort'=>5],
      'pt' => ['code'=>'pt', 'label'=>'Portugais',   'native'=>'Português',  'native_label'=>'Português',  'flag'=>'pt', 'flag_code'=>'pt', 'dir'=>'ltr', 'og'=>'pt_PT', 'sort'=>6],
      'nl' => ['code'=>'nl', 'label'=>'Néerlandais', 'native'=>'Nederlands', 'native_label'=>'Nederlands', 'flag'=>'nl', 'flag_code'=>'nl', 'dir'=>'ltr', 'og'=>'nl_NL', 'sort'=>7],
      'ar' => ['code'=>'ar', 'label'=>'Arabe',       'native'=>'العربية',    'native_label'=>'العربية',    'flag'=>'ar', 'flag_code'=>'ar', 'dir'=>'rtl', 'og'=>'ar_AR', 'sort'=>8],
    ];
  }

  /**
   * Drapeau SVG vectoriel net sur tous les systèmes (y compris Windows où les émojis drapeaux ne s'affichent pas).
   */
  public static function flagSvg(string $langOrFlag, int $w = 20): string {
    $avail = self::available();
    $flag = $avail[$langOrFlag]['flag'] ?? $langOrFlag;
    $h = (int)round($w * 2 / 3);
    $shapes = match ($flag) {
      'fr' => '<rect width="8" height="16" fill="#002395"/><rect x="8" width="8" height="16" fill="#fff"/><rect x="16" width="8" height="16" fill="#ED2939"/>',
      'gb', 'en' => '<rect width="24" height="16" fill="#012169"/>'
        .'<path d="M0 0l24 16M24 0L0 16" stroke="#fff" stroke-width="3.2"/>'
        .'<path d="M0 0l24 16M24 0L0 16" stroke="#C8102E" stroke-width="1.6"/>'
        .'<path d="M12 0v16M0 8h24" stroke="#fff" stroke-width="5.2"/>'
        .'<path d="M12 0v16M0 8h24" stroke="#C8102E" stroke-width="3"/>',
      'es' => '<rect width="24" height="16" fill="#AA151B"/><rect y="4" width="24" height="8" fill="#F1BF00"/>',
      'de' => '<rect width="24" height="5.34" fill="#000"/><rect y="5.33" width="24" height="5.34" fill="#DD0000"/><rect y="10.66" width="24" height="5.34" fill="#FFCE00"/>',
      'it' => '<rect width="8" height="16" fill="#009246"/><rect x="8" width="8" height="16" fill="#fff"/><rect x="16" width="8" height="16" fill="#CE2B37"/>',
      'pt' => '<rect width="24" height="16" fill="#FF0000"/><rect width="9.5" height="16" fill="#006600"/><circle cx="9.5" cy="8" r="3.1" fill="#FFCC00"/>',
      'nl' => '<rect width="24" height="5.34" fill="#AE1C28"/><rect y="5.33" width="24" height="5.34" fill="#fff"/><rect y="10.66" width="24" height="5.34" fill="#21468B"/>',
      'ar' => '<rect width="24" height="16" fill="#006C35"/><rect x="5" y="10.8" width="14" height="1.5" rx=".7" fill="#fff"/><circle cx="12" cy="6.6" r="2.6" fill="none" stroke="#fff" stroke-width="1.4"/>',
      default => '<rect width="24" height="16" fill="#0B5CFF"/><circle cx="12" cy="8" r="4.5" fill="none" stroke="#fff" stroke-width="1.4"/><path d="M7.5 8h9M12 3.5v9" stroke="#fff" stroke-width="1.2"/>',
    };
    return '<svg class="pvs-flag" width="'.$w.'" height="'.$h.'" viewBox="0 0 24 16" aria-hidden="true" focusable="false" style="border-radius:3px;box-shadow:0 0 0 1px rgba(0,0,0,.14);flex:none;display:inline-block;vertical-align:middle">'.$shapes.'</svg>';
  }

  /**
   * Création automatique des tables dédiées si MySQL est configuré.
   */
  public static function ensureTables(): bool {
    static $ready = null;
    if ($ready !== null) return $ready;
    if (!\App\Cms\CmsStore::databaseEnabled()) return $ready = false;
    if (\App\Cms\CmsStore::schemaGuard()->isVerified('i18n', (\dirname(__DIR__, 2).'/Cms/i18n.php'))) return $ready = true;
    try {
      $db = \App\Cms\CmsStore::database();
      $driver = (string)$db->getAttribute(PDO::ATTR_DRIVER_NAME);
      if ($driver === 'sqlite') {
        $db->exec('CREATE TABLE IF NOT EXISTS site_languages (
          code TEXT NOT NULL PRIMARY KEY,
          label TEXT NOT NULL,
          native_label TEXT NOT NULL,
          flag_code TEXT NOT NULL DEFAULT "",
          is_default INTEGER NOT NULL DEFAULT 0,
          is_active INTEGER NOT NULL DEFAULT 0,
          is_indexable INTEGER NOT NULL DEFAULT 0,
          sort_order INTEGER NOT NULL DEFAULT 10,
          updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        )');
        try {
          $cols = $db->query('PRAGMA table_info(site_languages)')->fetchAll();
          $hasIdxCol = false;
          foreach ($cols as $col) {
            if (($col['name'] ?? '') === 'is_indexable') { $hasIdxCol = true; break; }
          }
          if (!$hasIdxCol) {
            $db->exec('ALTER TABLE site_languages ADD COLUMN is_indexable INTEGER NOT NULL DEFAULT 0');
            $db->exec('UPDATE site_languages SET is_indexable = 1 WHERE is_default = 1 OR code = "fr"');
          }
        } catch (Throwable $ignore) {}
        $db->exec('CREATE TABLE IF NOT EXISTS site_texts (
          text_key TEXT NOT NULL,
          lang_code TEXT NOT NULL,
          text_value TEXT NOT NULL,
          updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (text_key, lang_code)
        )');
        $db->exec('CREATE TABLE IF NOT EXISTS site_article_translations (
          entity_type TEXT NOT NULL DEFAULT "article",
          slug TEXT NOT NULL,
          lang_code TEXT NOT NULL,
          payload TEXT NOT NULL,
          updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (entity_type, slug, lang_code)
        )');
      } else {
        $db->exec("CREATE TABLE IF NOT EXISTS site_languages (
          code VARCHAR(10) NOT NULL PRIMARY KEY,
          label VARCHAR(80) NOT NULL,
          native_label VARCHAR(80) NOT NULL,
          flag_code VARCHAR(10) NOT NULL DEFAULT '',
          is_default TINYINT(1) NOT NULL DEFAULT 0,
          is_active TINYINT(1) NOT NULL DEFAULT 0,
          is_indexable TINYINT(1) NOT NULL DEFAULT 0,
          sort_order INT NOT NULL DEFAULT 10,
          updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        try {
          $hasIdxCol = (bool)$db->query("SHOW COLUMNS FROM site_languages LIKE 'is_indexable'")->fetch();
          if (!$hasIdxCol) {
            $db->exec("ALTER TABLE site_languages ADD COLUMN is_indexable TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active");
            $db->exec("UPDATE site_languages SET is_indexable = 1 WHERE is_default = 1 OR code = 'fr'");
          }
        } catch (Throwable $ignore) {}
        $db->exec("CREATE TABLE IF NOT EXISTS site_texts (
          text_key VARCHAR(190) NOT NULL,
          lang_code VARCHAR(10) NOT NULL,
          text_value MEDIUMTEXT NOT NULL,
          updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (text_key, lang_code),
          INDEX idx_site_texts_lang (lang_code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->exec("CREATE TABLE IF NOT EXISTS site_article_translations (
          entity_type ENUM('article','page','realisation') NOT NULL DEFAULT 'article',
          slug VARCHAR(120) NOT NULL,
          lang_code VARCHAR(10) NOT NULL,
          payload LONGTEXT NOT NULL,
          updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (entity_type, slug, lang_code),
          INDEX idx_art_trans_lang (lang_code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        try {
          $colType = (string)$db->query("SHOW COLUMNS FROM site_article_translations LIKE 'entity_type'")->fetch()['Type'];
          if ($colType !== '' && !str_contains($colType, "'realisation'")) {
            $db->exec("ALTER TABLE site_article_translations MODIFY entity_type ENUM('article','page','realisation') NOT NULL DEFAULT 'article'");
          }
        } catch (Throwable $ignore) {}
      }
      \App\Cms\CmsStore::schemaGuard()->markVerified('i18n', (\dirname(__DIR__, 2).'/Cms/i18n.php'));
      return $ready = true;
    } catch (Throwable $e) {
      error_log('i18n table init error: '.$e->getMessage());
      return $ready = false;
    }
  }

  /**
   * Réinitialise les caches mémoire (utile après un POST d'enregistrement dans l'administration).
   */
  public static function resetCache(): void {
    unset($GLOBALS['__pvs_langs_cache'], $GLOBALS['__pvs_texts_cache']);
    if (class_exists('HttpCache')) HttpCache::purge();
  }

  /**
   * Retourne toutes les langues ajoutées par l'administrateur (Français toujours présent, actif et indexable par défaut).
   * Les langues secondaires ont is_indexable = false par défaut (même si la colonne/clé est absente en base).
   * @return array<string, array{code:string,label:string,native_label:string,flag_code:string,is_default:bool,is_active:bool,is_indexable:bool,sort_order:int,dir:string,og:string}>
   */
  public static function all(): array {
    if (isset($GLOBALS['__pvs_langs_cache']) && is_array($GLOBALS['__pvs_langs_cache'])) {
      return $GLOBALS['__pvs_langs_cache'];
    }
    $avail = self::available();
    $rows  = [];
  
    if (self::ensureTables()) {
      try {
        $st = \App\Cms\CmsStore::database()->query('SELECT * FROM site_languages ORDER BY is_default DESC, sort_order ASC, code ASC');
        $rows = $st ? $st->fetchAll() : [];
      } catch (Throwable $e) {
        error_log('pvs_languages read failed: '.$e->getMessage());
      }
    } else {
      $j = \App\Cms\CmsStore::json('i18n/languages.json');
      if (isset($j['items']) && is_array($j['items'])) $rows = $j['items'];
    }
  
    $out = [
      'fr' => [
        'code'         => 'fr',
        'label'        => 'Français',
        'native_label' => 'Français',
        'flag_code'    => 'fr',
        'is_default'   => true,
        'is_active'    => true,
        'is_indexable' => true,
        'sort_order'   => 1,
        'dir'          => 'ltr',
        'og'           => 'fr_FR',
      ],
    ];
  
    foreach ($rows as $r) {
      $c = strtolower(trim((string)($r['code'] ?? '')));
      if ($c === '' || !isset($avail[$c])) continue;
      if ($c === 'fr') continue;
      $meta = $avail[$c];
      $out[$c] = [
        'code'         => $c,
        'label'        => (string)($r['label'] ?? $meta['label']),
        'native_label' => (string)($r['native_label'] ?? $meta['native']),
        'flag_code'    => (string)($r['flag_code'] ?: $meta['flag']),
        'is_default'   => false,
        'is_active'    => !empty($r['is_active']),
        'is_indexable' => !empty($r['is_indexable']),
        'sort_order'   => (int)($r['sort_order'] ?? $meta['sort']),
        'dir'          => $meta['dir'],
        'og'           => $meta['og'],
      ];
    }
  
    // S'assure que le français est aussi inscrit en base lors de la première initialisation
    if (self::ensureTables() && empty($rows)) {
      try {
        $db = \App\Cms\CmsStore::database();
        $driver = (string)$db->getAttribute(PDO::ATTR_DRIVER_NAME);
        $sql = $driver === 'sqlite'
          ? 'INSERT OR IGNORE INTO site_languages (code, label, native_label, flag_code, is_default, is_active, is_indexable, sort_order) VALUES ("fr","Français","Français","fr",1,1,1,1)'
          : "INSERT IGNORE INTO site_languages (code, label, native_label, flag_code, is_default, is_active, is_indexable, sort_order) VALUES ('fr','Français','Français','fr',1,1,1,1)";
        $db->exec($sql);
      } catch (Throwable $e) {}
    }
  
    return $GLOBALS['__pvs_langs_cache'] = $out;
  }

  /**
   * Retourne uniquement les langues actuellement ACTIVÉES (Français + langues activées dans /admin/languages.php).
   */
  public static function active(): array {
    return array_filter(self::all(), static fn(array $l): bool => !empty($l['is_active']));
  }

  /**
   * Retourne uniquement les langues à la fois ACTIVÉES sur le site et INDEXABLES par Google.
   * Le Français (is_default) est toujours indexable ; les langues secondaires sont non indexables par défaut.
   */
  public static function indexable(): array {
    return array_filter(
      self::active(),
      static fn(array $l): bool => !empty($l['is_default']) || !empty($l['is_indexable'])
    );
  }

  /**
   * Indique si une langue donnée est autorisée à l'indexation Google.
   */
  public static function isLangIndexable(?string $lang = null): bool {
    $lang = strtolower(trim($lang ?? self::current()));
    if ($lang === '' || $lang === 'fr') return true;
    $idx = self::indexable();
    return isset($idx[$lang]);
  }

  public static function hasMultilingual(): bool {
    return count(self::active()) > 1;
  }

  public static function addLanguage(string $code, bool $activate = true, ?bool $indexable = null): bool {
    $avail = self::available();
    $code  = strtolower(trim($code));
    if ($code === 'fr' || !isset($avail[$code])) return false;
    $meta = $avail[$code];
    $idxVal = $indexable === true ? 1 : 0;
  
    if (self::ensureTables()) {
      try {
        $db = \App\Cms\CmsStore::database();
        $driver = (string)$db->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($indexable === null) {
          if ($driver === 'sqlite') {
            $st = $db->prepare('INSERT INTO site_languages (code, label, native_label, flag_code, is_default, is_active, is_indexable, sort_order)
                                VALUES (:c, :l, :n, :f, 0, :a, 0, :s)
                                ON CONFLICT(code) DO UPDATE SET is_active = excluded.is_active');
          } else {
            $st = $db->prepare('INSERT INTO site_languages (code, label, native_label, flag_code, is_default, is_active, is_indexable, sort_order)
                                VALUES (:c, :l, :n, :f, 0, :a, 0, :s)
                                ON DUPLICATE KEY UPDATE is_active = VALUES(is_active)');
          }
          $ok = $st->execute([
            'c' => $code,
            'l' => $meta['label'],
            'n' => $meta['native'],
            'f' => $meta['flag'],
            'a' => $activate ? 1 : 0,
            's' => $meta['sort'],
          ]);
        } else {
          if ($driver === 'sqlite') {
            $st = $db->prepare('INSERT INTO site_languages (code, label, native_label, flag_code, is_default, is_active, is_indexable, sort_order)
                                VALUES (:c, :l, :n, :f, 0, :a, :i, :s)
                                ON CONFLICT(code) DO UPDATE SET is_active = excluded.is_active, is_indexable = excluded.is_indexable');
          } else {
            $st = $db->prepare('INSERT INTO site_languages (code, label, native_label, flag_code, is_default, is_active, is_indexable, sort_order)
                                VALUES (:c, :l, :n, :f, 0, :a, :i, :s)
                                ON DUPLICATE KEY UPDATE is_active = VALUES(is_active), is_indexable = VALUES(is_indexable)');
          }
          $ok = $st->execute([
            'c' => $code,
            'l' => $meta['label'],
            'n' => $meta['native'],
            'f' => $meta['flag'],
            'a' => $activate ? 1 : 0,
            'i' => $idxVal,
            's' => $meta['sort'],
          ]);
        }
        self::resetCache();
        return $ok;
      } catch (Throwable $e) {
        error_log('pvs_add_language failed: '.$e->getMessage());
        return false;
      }
    }
  
    $cur = self::all();
    $prevIdx = isset($cur[$code]) ? !empty($cur[$code]['is_indexable']) : false;
    $cur[$code] = [
      'code'         => $code,
      'label'        => $meta['label'],
      'native_label' => $meta['native'],
      'flag_code'    => $meta['flag'],
      'is_default'   => false,
      'is_active'    => $activate,
      'is_indexable' => $indexable ?? $prevIdx,
      'sort_order'   => $meta['sort'],
      'dir'          => $meta['dir'],
      'og'           => $meta['og'],
    ];
    $ok = \App\Cms\CmsStore::save('i18n/languages.json', ['items' => array_values($cur)]);
    self::resetCache();
    return $ok;
  }

  public static function toggleLanguageIndexing(string $code, bool $indexable): bool {
    $code = strtolower(trim($code));
    if ($code === 'fr') return false;
    $langs = self::all();
    if (!isset($langs[$code])) return false;
  
    if (self::ensureTables()) {
      try {
        $st = \App\Cms\CmsStore::database()->prepare('UPDATE site_languages SET is_indexable = :i WHERE code = :c AND is_default = 0');
        $ok = $st->execute(['i' => $indexable ? 1 : 0, 'c' => $code]);
        self::resetCache();
        return $ok;
      } catch (Throwable $e) {
        error_log('pvs_toggle_language_indexing failed: '.$e->getMessage());
        return false;
      }
    }
  
    $langs[$code]['is_indexable'] = $indexable;
    $ok = \App\Cms\CmsStore::save('i18n/languages.json', ['items' => array_values($langs)]);
    self::resetCache();
    return $ok;
  }

  public static function toggleLanguage(string $code, bool $active): bool {
    $code = strtolower(trim($code));
    if ($code === 'fr') return false;
    $langs = self::all();
    if (!isset($langs[$code])) return false;
  
    if (self::ensureTables()) {
      try {
        $st = \App\Cms\CmsStore::database()->prepare('UPDATE site_languages SET is_active = :a WHERE code = :c');
        $ok = $st->execute(['a' => $active ? 1 : 0, 'c' => $code]);
        self::resetCache();
        return $ok;
      } catch (Throwable $e) {
        error_log('pvs_toggle_language failed: '.$e->getMessage());
        return false;
      }
    }
  
    $langs[$code]['is_active'] = $active;
    $ok = \App\Cms\CmsStore::save('i18n/languages.json', ['items' => array_values($langs)]);
    self::resetCache();
    return $ok;
  }

  public static function deleteLanguage(string $code): bool {
    $code = strtolower(trim($code));
    if ($code === 'fr') return false;
    if (self::ensureTables()) {
      try {
        $st = \App\Cms\CmsStore::database()->prepare('DELETE FROM site_languages WHERE code = :c AND is_default = 0');
        $ok = $st->execute(['c' => $code]);
        self::resetCache();
        return $ok;
      } catch (Throwable $e) {
        error_log('pvs_delete_language failed: '.$e->getMessage());
        return false;
      }
    }
    $langs = self::all();
    unset($langs[$code]);
    $ok = \App\Cms\CmsStore::save('i18n/languages.json', ['items' => array_values($langs)]);
    self::resetCache();
    return $ok;
  }

  /**
   * Extrait le code de langue principal du navigateur à partir de l'en-tête HTTP Accept-Language
   * (RFC 9110 §12.5.4 : tri par poids de qualité q décroissant puis ordre de préférence).
   * Retourne un code court normalisé en minuscules (ex. 'fr', 'en', 'es', 'de', 'ar'), ou null si absent.
   */
  public static function detectBrowserLang(?string $acceptHeader = null): ?string {
    $raw = $acceptHeader ?? (string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
    $raw = trim(substr($raw, 0, 512));
    if ($raw === '' || $raw === '*') return null;
  
    $candidates = [];
    foreach (explode(',', $raw) as $idx => $part) {
      $part = trim($part);
      if ($part === '') continue;
  
      $segments = explode(';', $part);
      $tag = strtolower(trim($segments[0]));
      if ($tag === '' || $tag === '*') continue;
  
      $q = 1.0;
      for ($i = 1, $n = count($segments); $i < $n; $i++) {
        if (preg_match('/^\s*q\s*=\s*(0(?:\.\d{1,3})?|1(?:\.0{1,3})?)\s*$/i', $segments[$i], $m)) {
          $q = (float)$m[1];
          break;
        }
      }
      if ($q <= 0.0) continue;
  
      if (preg_match('/^([a-z]{2,3})(?:[-_][a-z0-9]{1,8})*$/', $tag, $lm)) {
        $candidates[] = ['lang' => $lm[1], 'q' => $q, 'idx' => $idx];
      }
    }
  
    if (!$candidates) return null;
  
    usort($candidates, static function (array $a, array $b): int {
      if (abs($a['q'] - $b['q']) > 0.0001) {
        return $b['q'] <=> $a['q'];
      }
      return $a['idx'] <=> $b['idx'];
    });
  
    return $candidates[0]['lang'];
  }

  /**
   * Détecte et mémorise la langue du visiteur sur les pages publiques uniquement :
   * - Toute requête arrivant avec ?lang=fr pose le cookie 'fr' puis retourne une redirection
   *   HTTP 301 vers la même URL sans le paramètre lang (en conservant les autres paramètres).
   * - Sans paramètre ?lang=, le site sert toujours le Français ('fr') par défaut, sauf si le visiteur
   *   possède déjà un cookie explicite de langue active (aucun basculement sur Accept-Language).
   * - Aucun en-tête Vary: Accept-Language n'est émis afin de stabiliser le cache et le crawl Googlebot.
   */
  public static function boot(): string {
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $isAdmin = str_contains($script, '/admin/');
    if ($isAdmin) {
      return $GLOBALS['__pvs_cur_lang'] = 'fr';
    }
  
    $rawUri = (string)($_SERVER['REQUEST_URI'] ?? '');
    $rawQs  = $rawUri !== '' ? (string)parse_url($rawUri, PHP_URL_QUERY) : '';
    if ($rawQs === '' && !empty($_SERVER['QUERY_STRING'])) {
      $rawQs = (string)$_SERVER['QUERY_STRING'];
    }
  
    $reqLang = null;
    if (isset($_GET['lang']) && is_scalar($_GET['lang'])) {
      $reqLang = strtolower(trim((string)$_GET['lang']));
    } elseif ($rawQs !== '') {
      $parsedQs = [];
      parse_str($rawQs, $parsedQs);
      if (isset($parsedQs['lang']) && is_scalar($parsedQs['lang'])) {
        $reqLang = strtolower(trim((string)$parsedQs['lang']));
      }
    }
  
    $cookieOpts = [
      'expires'  => time() + 180 * 86400,
      'path'     => (defined('PVS_BASE') && PVS_BASE !== '') ? PVS_BASE : '/',
      'secure'   => function_exists('pvs_is_https') ? \App\Http\Session\PhpSession::isHttps() : (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
      'httponly' => false,
      'samesite' => 'Lax',
    ];
  
    // C5 — Élimination du doublon ?lang=fr : pose le cookie 'fr' puis 301 vers l'URL sans lang
    if ($reqLang === 'fr') {
      $_COOKIE[PVS_LANG_COOKIE] = 'fr';
      if (!headers_sent()) {
        setcookie(PVS_LANG_COOKIE, 'fr', $cookieOpts);
        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($rawUri !== '' && in_array($method, ['GET', 'HEAD'], true)) {
          $path = rawurldecode((string)parse_url($rawUri, PHP_URL_PATH));
          if (defined('PVS_BASE') && PVS_BASE !== '' && strncmp($path, PVS_BASE, strlen(PVS_BASE)) === 0) {
            $path = substr($path, strlen(PVS_BASE));
          }
          if ($path === '' || !preg_match('#^/[A-Za-z0-9/_.-]*$#', $path) || str_contains($path, '..')) {
            $path = '/';
          }
          if ($path === '/index.php') $path = '/';
          elseif ($path !== '/' && str_ends_with($path, '/')) $path = rtrim($path, '/');
  
          $qsArr = [];
          if ($rawQs !== '') parse_str($rawQs, $qsArr);
          unset($qsArr['lang']);
          $cleanQs = http_build_query($qsArr);
          $dest = (defined('PVS_BASE') ? PVS_BASE : '').$path.($cleanQs !== '' ? '?'.$cleanQs : '');
          header('Location: '.$dest, true, 301);
          exit;
        }
      }
      return $GLOBALS['__pvs_cur_lang'] = 'fr';
    }
  
    $active = self::active();
    if (count($active) <= 1) {
      return $GLOBALS['__pvs_cur_lang'] = 'fr';
    }
  
    $chosen = '';
  
    if ($reqLang !== null && $reqLang !== '' && isset($active[$reqLang])) {
      $chosen = $reqLang;
      $_COOKIE[PVS_LANG_COOKIE] = $chosen;
      if (!headers_sent()) {
        setcookie(PVS_LANG_COOKIE, $chosen, $cookieOpts);
      }
    }
  
    if ($chosen === '' && !empty($_COOKIE[PVS_LANG_COOKIE]) && is_string($_COOKIE[PVS_LANG_COOKIE])) {
      $ck = strtolower(trim($_COOKIE[PVS_LANG_COOKIE]));
      if (isset($active[$ck])) $chosen = $ck;
    }
  
    if ($chosen === '' || !isset($active[$chosen])) {
      $chosen = 'fr';
    }
  
    return $GLOBALS['__pvs_cur_lang'] = $chosen;
  }

  public static function current(): string {
    return (string)($GLOBALS['__pvs_cur_lang'] ?? 'fr');
  }

  public static function langDir(?string $lang = null): string {
    $lang ??= self::current();
    $avail = self::available();
    return $avail[$lang]['dir'] ?? 'ltr';
  }

  public static function ogLocale(?string $lang = null): string {
    $lang ??= self::current();
    $avail = self::available();
    return $avail[$lang]['og'] ?? 'fr_FR';
  }

  /**
   * Code de langue normalisé BCP-47 (ex. fr-FR, en-US, es-ES, ar) pour Schema.org inLanguage.
   */
  public static function bcp47Lang(?string $lang = null): string {
    $lang ??= self::current();
    if ($lang === 'ar') return 'ar';
    return str_replace('_', '-', self::ogLocale($lang));
  }

  /**
   * Construit l'URL canonique propre à une langue active (?lang=xx hors français).
   * En mode monolingue ou pour le français ('fr'), retourne l'URL canonique de base intacte.
   */
  public static function canonicalForLang(string $baseCanonical, ?string $lang = null): string {
    $lang ??= self::current();
    if ($lang === '' || $lang === 'fr') return $baseCanonical;
    $active = self::active();
    if (count($active) <= 1 || !isset($active[$lang])) return $baseCanonical;
    $sep = str_contains($baseCanonical, '?') ? '&' : '?';
    return $baseCanonical.$sep.'lang='.rawurlencode($lang);
  }

  /**
   * Construit le lien de bascule de langue sur la page courante (compatible sous-dossier Laragon et IONOS).
   * Pour le français ('fr'), pointe toujours vers l'URL propre sans paramètre lang.
   */
  public static function langSwitchUrl(string $targetLang): string {
    $uri  = (string)($_SERVER['REQUEST_URI'] ?? '/');
    $path = (string)parse_url($uri, PHP_URL_PATH);
    if (defined('PVS_BASE') && PVS_BASE !== '' && strncmp($path, PVS_BASE, strlen(PVS_BASE)) === 0) {
      $path = substr($path, strlen(PVS_BASE));
    }
    if ($path === '' || !preg_match('#^/[A-Za-z0-9/_.-]*$#', $path)) $path = '/';
  
    $rawQs = (string)parse_url($uri, PHP_URL_QUERY);
    $qs = [];
    if ($rawQs !== '') parse_str($rawQs, $qs);
    // Ne conserve que les paramètres utiles (ex. service/offre sur /contact, preview sur un article)
    $allowedParams = ['service', 'offre', 'preview'];
    $filtered = [];
    foreach ($allowedParams as $k) {
      if (isset($qs[$k]) && is_scalar($qs[$k]) && (string)$qs[$k] !== '') {
        $filtered[$k] = (string)$qs[$k];
      }
    }
    $target = strtolower(trim($targetLang));
    if ($target !== '' && $target !== 'fr') {
      $filtered['lang'] = $target;
    }
    return $filtered !== [] ? $path.'?'.http_build_query($filtered) : $path;
  }
}
