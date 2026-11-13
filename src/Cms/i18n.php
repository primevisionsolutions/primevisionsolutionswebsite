<?php
// Système d'édition intégrale des textes/prix du site + Multilingue piloté depuis le tableau de bord.
// Source de vérité : MySQL (tables site_languages, site_texts, site_article_translations + cms_records),
// avec repli transparent sur fichiers JSON locaux si aucune base MySQL n'est configurée en développement.

define('PVS_LANG_COOKIE', 'pv_lang');

/**
 * Catalogue des langues sélectionnables par l'administrateur dans /admin/languages.php.
 * @return array<string, array{code:string,label:string,native:string,native_label:string,flag:string,flag_code:string,dir:string,og:string,sort:int}>
 */
function pvs_available_languages(): array {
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
function pvs_flag_svg(string $langOrFlag, int $w = 20): string {
  $avail = pvs_available_languages();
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
function pvs_i18n_ensure_tables(): bool {
  static $ready = null;
  if ($ready !== null) return $ready;
  if (!cms_db_enabled()) return $ready = false;
  if (pvs_schema_guard()->isVerified('i18n', __FILE__)) return $ready = true;
  try {
    $db = cms_db();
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
    pvs_schema_guard()->markVerified('i18n', __FILE__);
    return $ready = true;
  } catch (Throwable $e) {
    error_log('i18n table init error: '.$e->getMessage());
    return $ready = false;
  }
}

/**
 * Réinitialise les caches mémoire (utile après un POST d'enregistrement dans l'administration).
 */
function pvs_i18n_reset_cache(): void {
  unset($GLOBALS['__pvs_langs_cache'], $GLOBALS['__pvs_texts_cache']);
  if (class_exists('HttpCache')) HttpCache::purge();
}

/**
 * Retourne toutes les langues ajoutées par l'administrateur (Français toujours présent, actif et indexable par défaut).
 * Les langues secondaires ont is_indexable = false par défaut (même si la colonne/clé est absente en base).
 * @return array<string, array{code:string,label:string,native_label:string,flag_code:string,is_default:bool,is_active:bool,is_indexable:bool,sort_order:int,dir:string,og:string}>
 */
function pvs_languages(): array {
  if (isset($GLOBALS['__pvs_langs_cache']) && is_array($GLOBALS['__pvs_langs_cache'])) {
    return $GLOBALS['__pvs_langs_cache'];
  }
  $avail = pvs_available_languages();
  $rows  = [];

  if (pvs_i18n_ensure_tables()) {
    try {
      $st = cms_db()->query('SELECT * FROM site_languages ORDER BY is_default DESC, sort_order ASC, code ASC');
      $rows = $st ? $st->fetchAll() : [];
    } catch (Throwable $e) {
      error_log('pvs_languages read failed: '.$e->getMessage());
    }
  } else {
    $j = cms_json('i18n/languages.json');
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
  if (pvs_i18n_ensure_tables() && empty($rows)) {
    try {
      $db = cms_db();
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
function pvs_active_languages(): array {
  return array_filter(pvs_languages(), static fn(array $l): bool => !empty($l['is_active']));
}

/**
 * Retourne uniquement les langues à la fois ACTIVÉES sur le site et INDEXABLES par Google.
 * Le Français (is_default) est toujours indexable ; les langues secondaires sont non indexables par défaut.
 */
function pvs_indexable_languages(): array {
  return array_filter(
    pvs_active_languages(),
    static fn(array $l): bool => !empty($l['is_default']) || !empty($l['is_indexable'])
  );
}

/**
 * Indique si une langue donnée est autorisée à l'indexation Google.
 */
function pvs_is_lang_indexable(?string $lang = null): bool {
  $lang = strtolower(trim($lang ?? pvs_current_lang()));
  if ($lang === '' || $lang === 'fr') return true;
  $idx = pvs_indexable_languages();
  return isset($idx[$lang]);
}

function pvs_has_multilingual(): bool {
  return count(pvs_active_languages()) > 1;
}

function pvs_add_language(string $code, bool $activate = true, ?bool $indexable = null): bool {
  $avail = pvs_available_languages();
  $code  = strtolower(trim($code));
  if ($code === 'fr' || !isset($avail[$code])) return false;
  $meta = $avail[$code];
  $idxVal = $indexable === true ? 1 : 0;

  if (pvs_i18n_ensure_tables()) {
    try {
      $db = cms_db();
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
      pvs_i18n_reset_cache();
      return $ok;
    } catch (Throwable $e) {
      error_log('pvs_add_language failed: '.$e->getMessage());
      return false;
    }
  }

  $cur = pvs_languages();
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
  $ok = cms_save('i18n/languages.json', ['items' => array_values($cur)]);
  pvs_i18n_reset_cache();
  return $ok;
}

function pvs_toggle_language_indexing(string $code, bool $indexable): bool {
  $code = strtolower(trim($code));
  if ($code === 'fr') return false;
  $langs = pvs_languages();
  if (!isset($langs[$code])) return false;

  if (pvs_i18n_ensure_tables()) {
    try {
      $st = cms_db()->prepare('UPDATE site_languages SET is_indexable = :i WHERE code = :c AND is_default = 0');
      $ok = $st->execute(['i' => $indexable ? 1 : 0, 'c' => $code]);
      pvs_i18n_reset_cache();
      return $ok;
    } catch (Throwable $e) {
      error_log('pvs_toggle_language_indexing failed: '.$e->getMessage());
      return false;
    }
  }

  $langs[$code]['is_indexable'] = $indexable;
  $ok = cms_save('i18n/languages.json', ['items' => array_values($langs)]);
  pvs_i18n_reset_cache();
  return $ok;
}

function pvs_toggle_language(string $code, bool $active): bool {
  $code = strtolower(trim($code));
  if ($code === 'fr') return false;
  $langs = pvs_languages();
  if (!isset($langs[$code])) return false;

  if (pvs_i18n_ensure_tables()) {
    try {
      $st = cms_db()->prepare('UPDATE site_languages SET is_active = :a WHERE code = :c');
      $ok = $st->execute(['a' => $active ? 1 : 0, 'c' => $code]);
      pvs_i18n_reset_cache();
      return $ok;
    } catch (Throwable $e) {
      error_log('pvs_toggle_language failed: '.$e->getMessage());
      return false;
    }
  }

  $langs[$code]['is_active'] = $active;
  $ok = cms_save('i18n/languages.json', ['items' => array_values($langs)]);
  pvs_i18n_reset_cache();
  return $ok;
}

function pvs_delete_language(string $code): bool {
  $code = strtolower(trim($code));
  if ($code === 'fr') return false;
  if (pvs_i18n_ensure_tables()) {
    try {
      $st = cms_db()->prepare('DELETE FROM site_languages WHERE code = :c AND is_default = 0');
      $ok = $st->execute(['c' => $code]);
      pvs_i18n_reset_cache();
      return $ok;
    } catch (Throwable $e) {
      error_log('pvs_delete_language failed: '.$e->getMessage());
      return false;
    }
  }
  $langs = pvs_languages();
  unset($langs[$code]);
  $ok = cms_save('i18n/languages.json', ['items' => array_values($langs)]);
  pvs_i18n_reset_cache();
  return $ok;
}

/**
 * Extrait le code de langue principal du navigateur à partir de l'en-tête HTTP Accept-Language
 * (RFC 9110 §12.5.4 : tri par poids de qualité q décroissant puis ordre de préférence).
 * Retourne un code court normalisé en minuscules (ex. 'fr', 'en', 'es', 'de', 'ar'), ou null si absent.
 */
function pvs_detect_browser_lang(?string $acceptHeader = null): ?string {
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
function pvs_boot_locale(): string {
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
    'secure'   => function_exists('pvs_is_https') ? pvs_is_https() : (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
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

  $active = pvs_active_languages();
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

function pvs_current_lang(): string {
  return (string)($GLOBALS['__pvs_cur_lang'] ?? 'fr');
}

function pvs_lang_dir(?string $lang = null): string {
  $lang ??= pvs_current_lang();
  $avail = pvs_available_languages();
  return $avail[$lang]['dir'] ?? 'ltr';
}

function pvs_og_locale(?string $lang = null): string {
  $lang ??= pvs_current_lang();
  $avail = pvs_available_languages();
  return $avail[$lang]['og'] ?? 'fr_FR';
}

/**
 * Code de langue normalisé BCP-47 (ex. fr-FR, en-US, es-ES, ar) pour Schema.org inLanguage.
 */
function pvs_bcp47_lang(?string $lang = null): string {
  $lang ??= pvs_current_lang();
  if ($lang === 'ar') return 'ar';
  return str_replace('_', '-', pvs_og_locale($lang));
}

/**
 * Construit l'URL canonique propre à une langue active (?lang=xx hors français).
 * En mode monolingue ou pour le français ('fr'), retourne l'URL canonique de base intacte.
 */
function pvs_canonical_for_lang(string $baseCanonical, ?string $lang = null): string {
  $lang ??= pvs_current_lang();
  if ($lang === '' || $lang === 'fr') return $baseCanonical;
  $active = pvs_active_languages();
  if (count($active) <= 1 || !isset($active[$lang])) return $baseCanonical;
  $sep = str_contains($baseCanonical, '?') ? '&' : '?';
  return $baseCanonical.$sep.'lang='.rawurlencode($lang);
}

/**
 * Construit le lien de bascule de langue sur la page courante (compatible sous-dossier Laragon et IONOS).
 * Pour le français ('fr'), pointe toujours vers l'URL propre sans paramètre lang.
 */
function pvs_lang_switch_url(string $targetLang): string {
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

/**
 * Charge le registre statique des textes et ses valeurs par défaut.
 */
function pvs_texts_registry(): array {
  static $reg = null;
  if ($reg !== null) return $reg;
  $f = CONFIG_PATH.'/site-texts.php';
  $reg = is_file($f) ? (require $f) : ['sections' => [], 'catalog_defaults' => []];
  foreach (glob(CONFIG_PATH.'/site-texts.*.php') ?: [] as $lf) {
    if (!preg_match('/site-texts\.([a-z]{2,5})\.php$/', basename($lf), $m)) continue;
    $lc = $m[1];
    $pack = require $lf;
    if (!is_array($pack)) continue;
    if (!empty($pack['texts']) && is_array($pack['texts'])) {
      foreach ($reg['sections'] as &$sec) {
        if (empty($sec['groups']) || !is_array($sec['groups'])) continue;
        foreach ($sec['groups'] as &$fields) {
          if (!is_array($fields)) continue;
          foreach ($fields as $tKey => &$meta) {
            if (isset($pack['texts'][$tKey]) && is_string($pack['texts'][$tKey])) {
              $meta[$lc] = $pack['texts'][$tKey];
            }
          }
          unset($meta);
        }
        unset($fields);
      }
      unset($sec);
    }
    if (!empty($pack['catalog']) && is_array($pack['catalog'])) {
      $reg['catalog_defaults'][$lc] = $pack['catalog'];
    }
  }
  return $reg;
}

/**
 * Index à plat de toutes les définitions de champs du registre [key => meta].
 */
function pvs_texts_flat_defs(): array {
  static $flat = null;
  if ($flat !== null) return $flat;
  $flat = [];
  $reg = pvs_texts_registry();
  foreach (($reg['sections'] ?? []) as $secKey => $sec) {
    foreach (($sec['groups'] ?? []) as $grpName => $fields) {
      foreach ($fields as $tKey => $meta) {
        $flat[$tKey] = $meta + ['section' => $secKey, 'group' => $grpName];
      }
    }
  }
  return $flat;
}

/**
 * Nettoyage strict d'un texte ou titre éditable : AUCUN HTML ni CSS autorisé pour préserver le style du site.
 * Accepte les deux signatures :
 *   - pvs_clean_plain_text($val, bool $multiline, int $maxLen)
 *   - pvs_clean_plain_text($val, int $maxLen, bool $singleLine)
 */
function pvs_clean_plain_text(string $val, bool|int $multilineOrMax = false, int|bool $maxLenOrSingle = 500): string {
  if (is_bool($multilineOrMax)) {
    $singleLine = !$multilineOrMax;
    $maxLen     = is_int($maxLenOrSingle) && $maxLenOrSingle > 0 ? $maxLenOrSingle : 500;
  } else {
    $maxLen     = $multilineOrMax > 0 ? $multilineOrMax : 500;
    $singleLine = is_bool($maxLenOrSingle) ? $maxLenOrSingle : true;
  }

  // Supprime tout bloc <script> ou <style> et son contenu avant strip_tags
  $val = (string)preg_replace('#<(script|style)\b[^>]*>.*?</\1>#isu', '', $val);
  $val = strip_tags($val);
  $val = str_replace(["\r\n", "\r"], "\n", $val);
  if ($singleLine) {
    $val = (string)preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $val);
    $val = trim((string)preg_replace('/\s{2,}/u', ' ', $val));
  } else {
    $val = (string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', '', $val);
    $val = trim($val);
  }
  if ($maxLen > 0 && mb_strlen($val, 'UTF-8') > $maxLen) {
    $val = mb_substr($val, 0, $maxLen, 'UTF-8');
  }
  return $val;
}

/**
 * Charge en une seule requête SQL tous les textes enregistrés en base pour une langue donnée.
 * @return array<string, string>
 */
function pvs_db_texts_for_lang(string $lang): array {
  $lang = strtolower(trim($lang));
  if (isset($GLOBALS['__pvs_texts_cache'][$lang])) {
    return $GLOBALS['__pvs_texts_cache'][$lang];
  }
  $map = [];
  if (pvs_i18n_ensure_tables()) {
    try {
      $st = cms_db()->prepare('SELECT text_key, text_value FROM site_texts WHERE lang_code = :l');
      $st->execute(['l' => $lang]);
      foreach ($st->fetchAll() as $r) {
        $map[(string)$r['text_key']] = (string)$r['text_value'];
      }
    } catch (Throwable $e) {
      error_log('pvs_db_texts_for_lang failed: '.$e->getMessage());
    }
  } else {
    $j = cms_json("i18n/texts-$lang.json");
    foreach ($j as $k => $v) {
      if (is_string($k) && is_string($v)) $map[$k] = $v;
    }
  }
  return $GLOBALS['__pvs_texts_cache'][$lang] = $map;
}

/**
 * Enregistre un lot de paires [text_key => text_value] pour une langue donnée dans la base de données.
 * Une valeur vide supprime la surcharge pour revenir proprement au texte par défaut.
 */
function pvs_save_site_texts(string $lang, array $entries): bool {
  $avail = pvs_available_languages();
  $lang  = strtolower(trim($lang));
  if (!isset($avail[$lang])) return false;

  if (pvs_i18n_ensure_tables()) {
    try {
      $db = cms_db();
      $driver = (string)$db->getAttribute(PDO::ATTR_DRIVER_NAME);
      $db->beginTransaction();
      $del = $db->prepare('DELETE FROM site_texts WHERE text_key = :k AND lang_code = :l');
      if ($driver === 'sqlite') {
        $ins = $db->prepare('INSERT INTO site_texts (text_key, lang_code, text_value, updated_at)
                             VALUES (:k, :l, :v, CURRENT_TIMESTAMP)
                             ON CONFLICT(text_key, lang_code) DO UPDATE SET text_value = excluded.text_value, updated_at = CURRENT_TIMESTAMP');
      } else {
        $ins = $db->prepare('INSERT INTO site_texts (text_key, lang_code, text_value, updated_at)
                             VALUES (:k, :l, :v, NOW())
                             ON DUPLICATE KEY UPDATE text_value = VALUES(text_value), updated_at = NOW()');
      }
      foreach ($entries as $key => $val) {
        if (!is_string($key) || !preg_match('/^[a-z0-9_.-]{2,190}$/i', $key)) continue;
        $val = (string)$val;
        if ($val === '') {
          $del->execute(['k' => $key, 'l' => $lang]);
        } else {
          $ins->execute(['k' => $key, 'l' => $lang, 'v' => $val]);
        }
      }
      $db->commit();
      pvs_i18n_reset_cache();
      return true;
    } catch (Throwable $e) {
      if (isset($db) && $db->inTransaction()) $db->rollBack();
      error_log('pvs_save_site_texts failed: '.$e->getMessage());
      return false;
    }
  }

  $existing = pvs_db_texts_for_lang($lang);
  foreach ($entries as $key => $val) {
    if (!is_string($key) || !preg_match('/^[a-z0-9_.-]{2,190}$/i', $key)) continue;
    $val = (string)$val;
    if ($val === '') unset($existing[$key]);
    else $existing[$key] = $val;
  }
  $ok = cms_save("i18n/texts-$lang.json", $existing);
  pvs_i18n_reset_cache();
  return $ok;
}

/**
 * Récupère un texte ou titre du site dans la langue active (avec repli automatique sur la langue par défaut).
 */
function t(string $key, ?string $fallback = null, ?string $lang = null): string {
  $lang ??= pvs_current_lang();
  $defs = pvs_texts_flat_defs();

  // 1. Surcharge enregistrée en base pour la langue demandée
  $langDb = pvs_db_texts_for_lang($lang);
  if (isset($langDb[$key]) && $langDb[$key] !== '') {
    return $langDb[$key];
  }

  // 2. Valeur par défaut intégrée dans le registre pour cette langue (ex. 'en' ou 'fr')
  if (isset($defs[$key][$lang]) && is_string($defs[$key][$lang]) && $defs[$key][$lang] !== '') {
    return $defs[$key][$lang];
  }

  // 3. Repli sur la version française enregistrée en base
  if ($lang !== 'fr') {
    $frDb = pvs_db_texts_for_lang('fr');
    if (isset($frDb[$key]) && $frDb[$key] !== '') {
      return $frDb[$key];
    }
  }

  // 4. Repli sur le français de référence ou $fallback
  if ($fallback !== null) return $fallback;
  return (string)($defs[$key]['fr'] ?? $key);
}

/**
 * Localise dynamiquement le catalogue ($services, $tarifs, $faq) selon les textes & prix sauvegardés en base.
 */
function pvs_localized_catalog(array $baseCatalog, string $lang): array {
  $reg     = pvs_texts_registry();
  $catDefs = $reg['catalog_defaults'][$lang] ?? [];
  $langDb  = pvs_db_texts_for_lang($lang);
  $frDb    = $lang === 'fr' ? $langDb : pvs_db_texts_for_lang('fr');

  $pick = static function (string $key, string $defaultVal) use ($lang, $langDb, $frDb): string {
    if (isset($langDb[$key]) && $langDb[$key] !== '') return $langDb[$key];
    if ($lang === 'fr' && isset($frDb[$key]) && $frDb[$key] !== '') return $frDb[$key];
    return $defaultVal;
  };

  // 1. Services [nom, description, [points]]
  foreach ($baseCatalog['services'] as $code => $s) {
    $defS = $catDefs['services'][$code] ?? null;
    $nameDef = $lang !== 'fr' && isset($defS[0]) ? $defS[0] : (string)$s[0];
    $descDef = $lang !== 'fr' && isset($defS[1]) ? $defS[1] : (string)$s[1];
    $baseCatalog['services'][$code][0] = $pick("cat.svc.$code.name", $nameDef);
    $baseCatalog['services'][$code][1] = $pick("cat.svc.$code.desc", $descDef);
    foreach (($s[2] ?? []) as $pi => $pt) {
      $ptDef = $lang !== 'fr' && isset($defS[2][$pi]) ? $defS[2][$pi] : (string)$pt;
      $baseCatalog['services'][$code][2][$pi] = $pick("cat.svc.$code.pt.$pi", $ptDef);
    }
  }

  // 2. Tarifs [unité, [[nom, prix_entier, délai, [points], feat?], ...]]
  foreach ($baseCatalog['tarifs'] as $code => [$unit, $offers]) {
    if ($lang !== 'fr' && isset($catDefs['units'][$unit])) {
      $unit = $catDefs['units'][$unit];
    }
    $unit = $pick("cat.trf.$code.unit", (string)$unit);
    foreach ($offers as $oi => $o) {
      $defO = $catDefs['tarifs'][$code][$oi] ?? null;
      $oNameDef  = $lang !== 'fr' && isset($defO[0]) ? $defO[0] : (string)$o[0];
      $oDelayDef = $lang !== 'fr' && isset($defO[1]) ? $defO[1] : (string)$o[2];
      $offers[$oi][0] = $pick("cat.trf.$code.$oi.name", $oNameDef);
      $offers[$oi][2] = $pick("cat.trf.$code.$oi.delay", $oDelayDef);
      foreach (($o[3] ?? []) as $fi => $ft) {
        $ftDef = $lang !== 'fr' && isset($defO[2][$fi]) ? $defO[2][$fi] : (string)$ft;
        $offers[$oi][3][$fi] = $pick("cat.trf.$code.$oi.ft.$fi", $ftDef);
      }
    }
    $baseCatalog['tarifs'][$code] = [$unit, $offers];
  }

  // 3. FAQ globale [[question, réponse], ...]
  foreach ($baseCatalog['faq'] as $qi => $qa) {
    $defQ = $catDefs['faq'][$qi] ?? null;
    $qDef = $lang !== 'fr' && isset($defQ[0]) ? $defQ[0] : (string)$qa[0];
    $aDef = $lang !== 'fr' && isset($defQ[1]) ? $defQ[1] : (string)$qa[1];
    $baseCatalog['faq'][$qi] = [
      $pick("cat.faq.$qi.q", $qDef),
      $pick("cat.faq.$qi.a", $aDef),
    ];
  }

  return $baseCatalog;
}

/**
 * Charge les valeurs par défaut intégrées des 8 fiches détaillées de services pour une langue secondaire ('en', 'it', …).
 */
function pvs_builtin_services_detail(string $lang): array {
  static $cache = [];
  $lang = strtolower(trim($lang));
  if ($lang === 'fr' || !preg_match('/^[a-z]{2,5}$/', $lang)) return [];
  if (isset($cache[$lang])) return $cache[$lang];
  $f = dirname(__DIR__, 2)."/content/services-content.$lang.php";
  if (is_file($f)) {
    $d = require $f;
    return $cache[$lang] = is_array($d) ? $d : [];
  }
  return $cache[$lang] = [];
}

function pvs_builtin_services_detail_en(): array {
  return pvs_builtin_services_detail('en');
}

/**
 * Charge la traduction intégrée (en code) d'un article de blog pour la langue demandée (ex. 'en', 'it').
 */
function pvs_builtin_article_translation(string $slug, string $lang): ?array {
  $lang = strtolower(trim($lang));
  if ($lang === 'fr' || !preg_match('/^[a-z]{2,5}$/', $lang) || !preg_match('/^[a-z0-9-]+$/', $slug)) return null;
  $f = dirname(__DIR__, 2)."/content/articles-$lang/$slug.php";
  if (!is_file($f)) return null;
  $d = require $f;
  return is_array($d) ? $d : null;
}

/**
 * Applique les surcharges de textes (FR ou langue secondaire) sur les 8 fiches détaillées de content/services-content.php.
 */
function pvs_localize_services_detail(array $svcMap, ?string $lang = null): array {
  $lang ??= pvs_current_lang();
  $langDb = pvs_db_texts_for_lang($lang);
  $frDb   = $lang === 'fr' ? $langDb : pvs_db_texts_for_lang('fr');
  $enDefs = $lang !== 'fr' ? pvs_builtin_services_detail($lang) : [];

  $pick = static function (string $k, string $def, ?string $langDef = null) use ($lang, $langDb, $frDb): string {
    if (isset($langDb[$k]) && $langDb[$k] !== '') return $langDb[$k];
    if ($lang !== 'fr' && $langDef !== null && $langDef !== '') return $langDef;
    if ($lang !== 'fr' && isset($frDb[$k]) && $frDb[$k] !== '') return $frDb[$k];
    return $def;
  };

  foreach ($svcMap as $code => &$c) {
    $ec = $enDefs[$code] ?? [];
    foreach (['title', 'desc', 'h1', 'h2', 'imgAlt'] as $f) {
      if (isset($c[$f]) && is_string($c[$f])) {
        $c[$f] = $pick("svcd.$code.$f", $c[$f], isset($ec[$f]) && is_string($ec[$f]) ? $ec[$f] : null);
      }
    }
    foreach (($c['intro'] ?? []) as $i => $p) {
      $c['intro'][$i] = $pick("svcd.$code.intro.$i", (string)$p, isset($ec['intro'][$i]) ? (string)$ec['intro'][$i] : null);
    }
    foreach (($c['who'] ?? []) as $i => $w) {
      $c['who'][$i] = $pick("svcd.$code.who.$i", (string)$w, isset($ec['who'][$i]) ? (string)$ec['who'][$i] : null);
    }
    foreach (($c['inc'] ?? []) as $i => $pair) {
      $c['inc'][$i][0] = $pick("svcd.$code.inc.$i.t", (string)$pair[0], isset($ec['inc'][$i][0]) ? (string)$ec['inc'][$i][0] : null);
      $c['inc'][$i][1] = $pick("svcd.$code.inc.$i.d", (string)$pair[1], isset($ec['inc'][$i][1]) ? (string)$ec['inc'][$i][1] : null);
    }
    foreach (($c['how'] ?? []) as $i => $pair) {
      $c['how'][$i][0] = $pick("svcd.$code.how.$i.t", (string)$pair[0], isset($ec['how'][$i][0]) ? (string)$ec['how'][$i][0] : null);
      $c['how'][$i][1] = $pick("svcd.$code.how.$i.d", (string)$pair[1], isset($ec['how'][$i][1]) ? (string)$ec['how'][$i][1] : null);
    }
    foreach (($c['faq'] ?? []) as $i => $qa) {
      $c['faq'][$i][0] = $pick("svcd.$code.faq.$i.q", (string)$qa[0], isset($ec['faq'][$i][0]) ? (string)$ec['faq'][$i][0] : null);
      $c['faq'][$i][1] = $pick("svcd.$code.faq.$i.a", (string)$qa[1], isset($ec['faq'][$i][1]) ? (string)$ec['faq'][$i][1] : null);
    }
  }
  unset($c);
  return $svcMap;
}

// =============================================================================
// TRADUCTIONS D'ARTICLES DE BLOG & DE PAGES CMS
// =============================================================================

function pvs_entity_translation(string $entityType, string $slug, string $lang): ?array {
  $lang = strtolower(trim($lang));
  if ($lang === 'fr' || !preg_match('/^[a-z0-9-]+$/', $slug)) return null;
  if (!in_array($entityType, ['article', 'page', 'realisation'], true)) return null;

  if (pvs_i18n_ensure_tables()) {
    try {
      $st = cms_db()->prepare('SELECT payload FROM site_article_translations WHERE entity_type = :t AND slug = :s AND lang_code = :l LIMIT 1');
      $st->execute(['t' => $entityType, 's' => $slug, 'l' => $lang]);
      $raw = $st->fetchColumn();
      if ($raw !== false) {
        $d = json_decode((string)$raw, true);
        return is_array($d) ? $d : null;
      }
      return null;
    } catch (Throwable $e) {
      error_log('pvs_entity_translation read failed: '.$e->getMessage());
      return null;
    }
  }

  $d = cms_json("i18n/{$entityType}s/$lang/$slug.json");
  return $d ? $d : null;
}

/**
 * Retourne la liste des codes de langues dans lesquelles une entité possède déjà une traduction enregistrée.
 * @return string[]
 */
function pvs_entity_translated_langs(string $entityType, string $slug): array {
  if (!preg_match('/^[a-z0-9-]+$/', $slug)) return [];
  $langs = [];
  if (pvs_i18n_ensure_tables()) {
    try {
      $st = cms_db()->prepare('SELECT lang_code FROM site_article_translations WHERE entity_type = :t AND slug = :s');
      $st->execute(['t' => $entityType, 's' => $slug]);
      $langs = array_values(array_map('strval', $st->fetchAll(PDO::FETCH_COLUMN)));
    } catch (Throwable $e) {
      $langs = [];
    }
  } else {
    foreach (array_keys(pvs_languages()) as $lc) {
      if ($lc === 'fr') continue;
      if (cms_json("i18n/{$entityType}s/$lc/$slug.json")) $langs[] = $lc;
    }
  }
  if ($entityType === 'article') {
    foreach (array_keys(pvs_available_languages()) as $lc) {
      if ($lc !== 'fr' && is_file(dirname(__DIR__, 2)."/content/articles-$lc/$slug.php")) {
        $langs[] = $lc;
      }
    }
  }
  return array_values(array_unique($langs));
}

function pvs_save_entity_translation(string $entityType, string $slug, string $lang, array $payload): bool {
  $avail = pvs_available_languages();
  $lang  = strtolower(trim($lang));
  if ($lang === 'fr' || !isset($avail[$lang]) || !preg_match('/^[a-z0-9-]+$/', $slug)) return false;
  if (!in_array($entityType, ['article', 'page', 'realisation'], true)) return false;

  $payload['updated_at'] = date('Y-m-d H:i:s');

  if (pvs_i18n_ensure_tables()) {
    try {
      $db   = cms_db();
      $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
      $driver = (string)$db->getAttribute(PDO::ATTR_DRIVER_NAME);
      if ($driver === 'sqlite') {
        $st = $db->prepare('INSERT INTO site_article_translations (entity_type, slug, lang_code, payload, updated_at)
                            VALUES (:t, :s, :l, :p, CURRENT_TIMESTAMP)
                            ON CONFLICT(entity_type, slug, lang_code) DO UPDATE SET payload = excluded.payload, updated_at = CURRENT_TIMESTAMP');
      } else {
        $st = $db->prepare('INSERT INTO site_article_translations (entity_type, slug, lang_code, payload, updated_at)
                            VALUES (:t, :s, :l, :p, NOW())
                            ON DUPLICATE KEY UPDATE payload = VALUES(payload), updated_at = NOW()');
      }
      return $st->execute(['t' => $entityType, 's' => $slug, 'l' => $lang, 'p' => $json]);
    } catch (Throwable $e) {
      error_log('pvs_save_entity_translation failed: '.$e->getMessage());
      return false;
    }
  }

  return cms_save("i18n/{$entityType}s/$lang/$slug.json", $payload);
}

function pvs_delete_entity_translations(string $entityType, string $slug, ?string $onlyLang = null): bool {
  if (!preg_match('/^[a-z0-9-]+$/', $slug)) return false;
  if (pvs_i18n_ensure_tables()) {
    try {
      if ($onlyLang !== null) {
        $st = cms_db()->prepare('DELETE FROM site_article_translations WHERE entity_type = :t AND slug = :s AND lang_code = :l');
        return $st->execute(['t' => $entityType, 's' => $slug, 'l' => strtolower($onlyLang)]);
      }
      $st = cms_db()->prepare('DELETE FROM site_article_translations WHERE entity_type = :t AND slug = :s');
      return $st->execute(['t' => $entityType, 's' => $slug]);
    } catch (Throwable $e) {
      return false;
    }
  }
  if ($onlyLang !== null) {
    return cms_delete("i18n/{$entityType}s/".strtolower($onlyLang)."/$slug.json");
  }
  foreach (array_keys(pvs_available_languages()) as $lc) {
    cms_delete("i18n/{$entityType}s/$lc/$slug.json");
  }
  return true;
}

/**
 * Applique la traduction disponible sur un article de blog pour la langue demandée (repli gracieux sur le français).
 */
function blog_localize_article(array $a, ?string $lang = null): array {
  $lang ??= pvs_current_lang();
  if ($lang === 'fr' || empty($a['slug'])) return $a;
  $slug = (string)$a['slug'];
  $tr = pvs_entity_translation('article', $slug, $lang) ?? pvs_builtin_article_translation($slug, $lang);
  if (!$tr) return $a;

  foreach (['h1', 'title', 'short', 'desc', 'cat', 'imgAlt'] as $f) {
    if (!empty($tr[$f]) && is_string($tr[$f])) {
      $a[$f] = $tr[$f];
    }
  }
  if (!empty($tr['h1']) && empty($tr['short'])) {
    $a['short'] = $tr['h1'];
  }
  if (!empty($tr['keywords']) && is_array($tr['keywords'])) {
    $a['keywords'] = $tr['keywords'];
  }
  if (!empty($tr['body'])) {
    if ($tr['body'] instanceof Closure) {
      $a['body'] = $tr['body'];
    } elseif (is_string($tr['body'])) {
      $a['body'] = $tr['body'];
      $a['_localized_body'] = true;
    }
  }
  $a['_lang'] = $lang;
  return $a;
}

/**
 * Pré-enregistre en base de données (site_texts) les textes par défaut manquants d'une langue ('fr' ou 'en'),
 * sans jamais écraser les textes déjà modifiés par l'administrateur.
 */
function pvs_seed_default_texts(string $lang): int {
  $lang = strtolower(trim($lang));
  $existing = pvs_db_texts_for_lang($lang);
  $toSave = [];

  foreach (pvs_texts_flat_defs() as $key => $meta) {
    if (isset($existing[$key]) && $existing[$key] !== '') continue;
    if (!empty($meta[$lang]) && is_string($meta[$lang])) {
      $toSave[$key] = $meta[$lang];
    }
  }

  $rawCat = $GLOBALS['__pvs_raw_catalog'] ?? null;
  if ($lang === 'fr' && is_array($rawCat)) {
    foreach (($rawCat['services'] ?? []) as $code => $s) {
      if (!isset($existing["cat.svc.$code.name"])) $toSave["cat.svc.$code.name"] = (string)($s[0] ?? '');
      if (!isset($existing["cat.svc.$code.desc"])) $toSave["cat.svc.$code.desc"] = (string)($s[1] ?? '');
      foreach (($s[2] ?? []) as $pi => $pt) {
        if (!isset($existing["cat.svc.$code.pt.$pi"])) $toSave["cat.svc.$code.pt.$pi"] = (string)$pt;
      }
    }
    foreach (($rawCat['tarifs'] ?? []) as $code => [$unit, $offers]) {
      if (!isset($existing["cat.trf.$code.unit"]) && (string)$unit !== '') $toSave["cat.trf.$code.unit"] = (string)$unit;
      foreach ($offers as $oi => $o) {
        if (!isset($existing["cat.trf.$code.$oi.name"])) $toSave["cat.trf.$code.$oi.name"] = (string)($o[0] ?? '');
        if (!isset($existing["cat.trf.$code.$oi.delay"])) $toSave["cat.trf.$code.$oi.delay"] = (string)($o[2] ?? '');
        foreach (($o[3] ?? []) as $fi => $ft) {
          if (!isset($existing["cat.trf.$code.$oi.ft.$fi"])) $toSave["cat.trf.$code.$oi.ft.$fi"] = (string)$ft;
        }
      }
    }
    foreach (($rawCat['faq'] ?? []) as $qi => $qa) {
      if (!isset($existing["cat.faq.$qi.q"])) $toSave["cat.faq.$qi.q"] = (string)($qa[0] ?? '');
      if (!isset($existing["cat.faq.$qi.a"])) $toSave["cat.faq.$qi.a"] = (string)($qa[1] ?? '');
    }
    $svcFile = dirname(__DIR__, 2).'/content/services-content.php';
    if (is_file($svcFile)) {
      $svc = [];
      require $svcFile;
      foreach ($svc as $code => $c) {
        foreach (['title', 'desc', 'h1', 'h2', 'imgAlt'] as $f) {
          if (!empty($c[$f]) && !isset($existing["svcd.$code.$f"])) $toSave["svcd.$code.$f"] = (string)$c[$f];
        }
        foreach (($c['intro'] ?? []) as $i => $p) {
          if (!isset($existing["svcd.$code.intro.$i"])) $toSave["svcd.$code.intro.$i"] = (string)$p;
        }
        foreach (($c['who'] ?? []) as $i => $w) {
          if (!isset($existing["svcd.$code.who.$i"])) $toSave["svcd.$code.who.$i"] = (string)$w;
        }
        foreach (($c['inc'] ?? []) as $i => $pair) {
          if (!isset($existing["svcd.$code.inc.$i.t"])) $toSave["svcd.$code.inc.$i.t"] = (string)$pair[0];
          if (!isset($existing["svcd.$code.inc.$i.d"])) $toSave["svcd.$code.inc.$i.d"] = (string)$pair[1];
        }
        foreach (($c['how'] ?? []) as $i => $pair) {
          if (!isset($existing["svcd.$code.how.$i.t"])) $toSave["svcd.$code.how.$i.t"] = (string)$pair[0];
          if (!isset($existing["svcd.$code.how.$i.d"])) $toSave["svcd.$code.how.$i.d"] = (string)$pair[1];
        }
        foreach (($c['faq'] ?? []) as $i => $qa) {
          if (!isset($existing["svcd.$code.faq.$i.q"])) $toSave["svcd.$code.faq.$i.q"] = (string)$qa[0];
          if (!isset($existing["svcd.$code.faq.$i.a"])) $toSave["svcd.$code.faq.$i.a"] = (string)$qa[1];
        }
      }
    }
  } elseif (is_array($rawCat)) {
    $reg = pvs_texts_registry();
    $catDefs = $reg['catalog_defaults'][$lang] ?? [];
    foreach (($catDefs['services'] ?? []) as $code => $defS) {
      if (!isset($existing["cat.svc.$code.name"]) && !empty($defS[0])) $toSave["cat.svc.$code.name"] = (string)$defS[0];
      if (!isset($existing["cat.svc.$code.desc"]) && !empty($defS[1])) $toSave["cat.svc.$code.desc"] = (string)$defS[1];
      foreach (($defS[2] ?? []) as $pi => $pt) {
        if (!isset($existing["cat.svc.$code.pt.$pi"])) $toSave["cat.svc.$code.pt.$pi"] = (string)$pt;
      }
    }
    foreach (($catDefs['tarifs'] ?? []) as $code => $defOffers) {
      $rawUnit = (string)($rawCat['tarifs'][$code][0] ?? '');
      if ($rawUnit !== '' && isset($catDefs['units'][$rawUnit]) && !isset($existing["cat.trf.$code.unit"])) {
        $toSave["cat.trf.$code.unit"] = (string)$catDefs['units'][$rawUnit];
      }
      foreach ($defOffers as $oi => $defO) {
        if (!isset($existing["cat.trf.$code.$oi.name"]) && !empty($defO[0])) $toSave["cat.trf.$code.$oi.name"] = (string)$defO[0];
        if (!isset($existing["cat.trf.$code.$oi.delay"]) && !empty($defO[1])) $toSave["cat.trf.$code.$oi.delay"] = (string)$defO[1];
        foreach (($defO[2] ?? []) as $fi => $ft) {
          if (!isset($existing["cat.trf.$code.$oi.ft.$fi"])) $toSave["cat.trf.$code.$oi.ft.$fi"] = (string)$ft;
        }
      }
    }
    foreach (($catDefs['faq'] ?? []) as $qi => $qa) {
      if (!isset($existing["cat.faq.$qi.q"]) && !empty($qa[0])) $toSave["cat.faq.$qi.q"] = (string)$qa[0];
      if (!isset($existing["cat.faq.$qi.a"]) && !empty($qa[1])) $toSave["cat.faq.$qi.a"] = (string)$qa[1];
    }
    foreach (pvs_builtin_services_detail($lang) as $code => $c) {
      foreach (['title', 'desc', 'h1', 'h2', 'imgAlt'] as $f) {
        if (!empty($c[$f]) && !isset($existing["svcd.$code.$f"])) $toSave["svcd.$code.$f"] = (string)$c[$f];
      }
      foreach (($c['intro'] ?? []) as $i => $p) {
        if (!isset($existing["svcd.$code.intro.$i"])) $toSave["svcd.$code.intro.$i"] = (string)$p;
      }
      foreach (($c['who'] ?? []) as $i => $w) {
        if (!isset($existing["svcd.$code.who.$i"])) $toSave["svcd.$code.who.$i"] = (string)$w;
      }
      foreach (($c['inc'] ?? []) as $i => $pair) {
        if (!isset($existing["svcd.$code.inc.$i.t"])) $toSave["svcd.$code.inc.$i.t"] = (string)$pair[0];
        if (!isset($existing["svcd.$code.inc.$i.d"])) $toSave["svcd.$code.inc.$i.d"] = (string)$pair[1];
      }
      foreach (($c['how'] ?? []) as $i => $pair) {
        if (!isset($existing["svcd.$code.how.$i.t"])) $toSave["svcd.$code.how.$i.t"] = (string)$pair[0];
        if (!isset($existing["svcd.$code.how.$i.d"])) $toSave["svcd.$code.how.$i.d"] = (string)$pair[1];
      }
      foreach (($c['faq'] ?? []) as $i => $qa) {
        if (!isset($existing["svcd.$code.faq.$i.q"])) $toSave["svcd.$code.faq.$i.q"] = (string)$qa[0];
        if (!isset($existing["svcd.$code.faq.$i.a"])) $toSave["svcd.$code.faq.$i.a"] = (string)$qa[1];
      }
    }
  }

  $toSave = array_filter($toSave, static fn($v): bool => is_string($v) && $v !== '');
  if ($toSave) {
    pvs_save_site_texts($lang, $toSave);
  }
  return count($toSave);
}

