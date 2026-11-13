<?php
// Couche CMS : MySQL est la source de vérité lorsque config/app.php est configuré.
// Mode JSON conservé uniquement pour prévisualisation et transition sans interruption.

function cms_db_enabled(): bool { return Database::configured(); }
function cms_db(): PDO { return Database::connection(); }

/**
 * Garde de schéma partagée : les vérifications CREATE/ALTER ne sont rejouées qu'après un déploiement
 * ou un changement de base (voir App\Infrastructure\Database\SchemaGuard).
 */
function pvs_schema_guard(): App\Infrastructure\Database\SchemaGuard {
  static $guard = null;
  return $guard ??= new App\Infrastructure\Database\SchemaGuard(
    STORAGE_PATH.'/cache',
    hash('sha256', json_encode(Database::config('db', [])) ?: '')
  );
}
function cms_key(string $f): string {
  $f = str_replace('\\', '/', ltrim($f, '/'));
  if ($f === 'settings.json') return 'settings';
  if ($f === 'clients.json') return 'clients';
  if ($f === 'admin.json') return 'admin';
  if ($f === 'attempts.json') return 'attempts';
  if ($f === 'hidden.json') return 'hidden';
  if ($f === 'published_seeds.json') return 'published_seeds';
  if ($f === 'seo_links.json') return 'seo_links';
  if ($f === 'article_meta.json') return 'article_meta';
  if ($f === 'team_authors.json') return 'team_authors';
  if ($f === 'preview_secret.json') return 'preview_secret';
  if (preg_match('#^revisions/articles/([a-z0-9-]+)\.json$#', $f, $m)) return 'article_rev:'.$m[1];
  if (preg_match('#^revisions/pages/([a-z0-9-]+)\.json$#', $f, $m)) return 'page_rev:'.$m[1];
  if (preg_match('#^pages/([a-z0-9-]+)\.json$#', $f, $m)) return 'page:'.$m[1];
  if (preg_match('#^articles/([a-z0-9-]+)\.json$#', $f, $m)) return 'article:'.$m[1];
  if (preg_match('#^realisations/([a-z0-9-]+)\.json$#', $f, $m)) return 'realisation:'.$m[1];
  return 'legacy:'.$f;
}
function cms_json(string $f, array $default = []): array {
  if (cms_db_enabled()) {
    // Mémorisation pour la durée de la requête : un même enregistrement (settings.json…) est lu par
    // plusieurs modules. Le cache est invalidé par cms_save() et cms_delete_key().
    $key = cms_key($f);
    if (!array_key_exists($key, $GLOBALS['__pvs_cms_memo'] ??= [])) {
      $st = cms_db()->prepare('SELECT record_value FROM cms_records WHERE record_key = :k LIMIT 1');
      $st->execute(['k'=>$key]); $v = $st->fetchColumn();
      $GLOBALS['__pvs_cms_memo'][$key] = $v === false ? null : (json_decode((string)$v, true) ?? null);
    }
    $d = $GLOBALS['__pvs_cms_memo'][$key];
    return is_array($d) ? $d : $default;
  }
  $s = @file_get_contents(DATA_DIR.'/'.$f); $j = $s === false ? null : json_decode($s, true);
  return is_array($j) ? $j : $default;
}
function cms_save(string $f, array $d): bool {
  if (cms_db_enabled()) {
    try {
      $db = cms_db();
      $key = cms_key($f); $json = json_encode($d, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
      $sql = ((string)$db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite')
        ? 'INSERT INTO cms_records (record_key, record_value, updated_at) VALUES (:k, :v, CURRENT_TIMESTAMP) ON CONFLICT(record_key) DO UPDATE SET record_value = excluded.record_value, updated_at = CURRENT_TIMESTAMP'
        : 'INSERT INTO cms_records (record_key, record_value, updated_at) VALUES (:k, :v, NOW()) ON DUPLICATE KEY UPDATE record_value = VALUES(record_value), updated_at = NOW()';
      $st = $db->prepare($sql);
      $ok = $st->execute(['k'=>$key, 'v'=>$json]);
      unset($GLOBALS['__pvs_blog_cache'], $GLOBALS['__pvs_seo_links_cache'], $GLOBALS['__pvs_cms_memo']);
      if ($ok && class_exists('HttpCache')) HttpCache::purge();
      return $ok;
    } catch (Throwable $e) { error_log('CMS save failed: '.$e->getMessage()); return false; }
  }
  $p = DATA_DIR.'/'.$f;
  if (!is_dir(dirname($p)) && !@mkdir(dirname($p), 0755, true)) return false;
  $tmp = $p.'.'.bin2hex(random_bytes(4)).'.tmp';
  if (@file_put_contents($tmp, json_encode($d, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT), LOCK_EX) === false) return false;
  $ok = @rename($tmp, $p);
  unset($GLOBALS['__pvs_blog_cache'], $GLOBALS['__pvs_seo_links_cache'], $GLOBALS['__pvs_cms_memo']);
  if ($ok && class_exists('HttpCache')) HttpCache::purge();
  return $ok;
}
function cms_delete(string $f): bool {
  if (cms_db_enabled()) {
    try {
      $st = cms_db()->prepare('DELETE FROM cms_records WHERE record_key = :k');
      $ok = $st->execute(['k'=>cms_key($f)]);
      unset($GLOBALS['__pvs_blog_cache'], $GLOBALS['__pvs_seo_links_cache'], $GLOBALS['__pvs_cms_memo']);
      if ($ok && class_exists('HttpCache')) HttpCache::purge();
      return $ok;
    } catch (Throwable $e) { error_log('CMS delete failed: '.$e->getMessage()); return false; }
  }
  $p = DATA_DIR.'/'.$f;
  $ok = !is_file($p) || @unlink($p);
  unset($GLOBALS['__pvs_blog_cache'], $GLOBALS['__pvs_seo_links_cache'], $GLOBALS['__pvs_cms_memo']);
  if ($ok && class_exists('HttpCache')) HttpCache::purge();
  return $ok;
}
function cms_records(string $prefix): array {
  if (cms_db_enabled()) {
    $st = cms_db()->prepare('SELECT record_key, record_value, updated_at FROM cms_records WHERE record_key LIKE :p ORDER BY record_key');
    $st->execute(['p'=>$prefix.'%']); $out=[];
    foreach ($st->fetchAll() as $r) {
      $v = json_decode($r['record_value'], true);
      if (is_array($v)) {
        if (!empty($r['updated_at']) && preg_match('/^\d{4}-\d{2}-\d{2}/', (string)$r['updated_at'], $dm)) {
          $v['_updated_at'] = $dm[0];
        }
        $out[substr($r['record_key'], strlen($prefix))] = $v;
      }
    }
    return $out;
  }
  $out=[]; $dir=DATA_DIR.'/'.rtrim(str_replace(':','/',$prefix),'/');
  foreach (glob($dir.'/*.json') ?: [] as $f) {
    $v = json_decode((string)file_get_contents($f), true);
    if (is_array($v)) {
      $m = @filemtime($f);
      if ($m) $v['_updated_at'] = date('Y-m-d', $m);
      $out[basename($f, '.json')] = $v;
    }
  }
  return $out;
}
function cms_pages(bool $all = false): array {
  $out = [];
  foreach (glob(CONTENT_PATH.'/pages/*.php') ?: [] as $seedFile) {
    $sp = include $seedFile;
    if (!is_array($sp) || !isset($sp['slug'], $sp['title'], $sp['body'])) continue;
    $sp += ['status' => 'draft', 'menu' => false, '_src' => 'code'];
    if (!$all && ($sp['status'] ?? 'published') !== 'published') continue;
    $out[(string)$sp['slug']] = $sp;
  }
  $stored = cms_db_enabled() ? cms_records('page:') : [];
  if (!cms_db_enabled()) {
    foreach (glob(DATA_DIR.'/pages/*.json') ?: [] as $f) {
      $jp = cms_json('pages/'.basename($f));
      if (is_array($jp) && isset($jp['slug'])) $stored[(string)$jp['slug']] = $jp;
    }
  }
  foreach ($stored as $slug => $p) {
    if (!is_array($p) || !isset($p['slug'], $p['title'], $p['body'])) continue;
    $pSlug = (string)$p['slug'];
    if (isset($out[$pSlug])) {
      $p = array_merge($out[$pSlug], $p);
    }
    $p['_src'] = 'admin';
    if (($p['status'] ?? 'published') !== 'published' && !$all) {
      unset($out[$pSlug]);
      continue;
    }
    $out[$pSlug] = $p;
  }
  ksort($out);
  return $out;
}
function pvs_reassurance_default_text(string $lang = 'fr'): string {
  return match (strtolower(trim($lang))) {
    'en' => 'Technologies: Symfony · Angular · Flutter · React Native · Power BI — French-registered company, SIRET 130 493 273 — Offices: 25 rue de Ponthieu, 75008 Paris',
    'it' => 'Tecnologie: Symfony · Angular · Flutter · React Native · Power BI — Società registrata in Francia, SIRET 130 493 273 — Uffici: 25 rue de Ponthieu, 75008 Paris',
    default => 'Technologies : Symfony · Angular · Flutter · React Native · Power BI — Société française, SIRET 130 493 273 — Bureaux : 25 rue de Ponthieu, 75008 Paris',
  };
}
function pvs_reassurance_text(?string $lang = null): string {
  $l = strtolower(trim($lang ?? (function_exists('pvs_current_lang') ? pvs_current_lang() : 'fr')));
  if ($l === '') $l = 'fr';
  $def = pvs_reassurance_default_text($l);
  if (function_exists('pvs_db_texts_for_lang')) {
    $dbTexts = pvs_db_texts_for_lang($l);
    if (isset($dbTexts['home.reassure.text']) && trim($dbTexts['home.reassure.text']) !== '') {
      return trim($dbTexts['home.reassure.text']);
    }
  }
  if (function_exists('t') && (!function_exists('pvs_current_lang') || $l === pvs_current_lang())) {
    $val = trim((string)t('home.reassure.text', $def));
    if ($val !== '') return $val;
  }
  return $def;
}
function pvs_trust_settings(): array {
  $s = cms_json('settings.json');
  $c = cms_json('clients.json');
  $showClients = array_key_exists('show_clients', $s)
    ? !empty($s['show_clients'])
    : (array_key_exists('enabled', $c) ? !empty($c['enabled']) : false);
  // Activé par défaut même lorsque le setting est encore absent de la base de données.
  $showReassurance = array_key_exists('show_reassurance', $s)
    ? !empty($s['show_reassurance'])
    : true;
  $showProtoNotice = array_key_exists('show_prototype_notice', $s)
    ? !empty($s['show_prototype_notice'])
    : true;
  $showRelatedLinks = array_key_exists('show_related_links', $s)
    ? !empty($s['show_related_links'])
    : true;
  $showAuthors = array_key_exists('show_authors', $s)
    ? !empty($s['show_authors'])
    : false;
  $enablePublicCache = array_key_exists('enable_public_cache', $s)
    ? !empty($s['enable_public_cache'])
    : true;
  $showSeoEditorial = array_key_exists('show_seo_editorial_blocks', $s)
    ? !empty($s['show_seo_editorial_blocks'])
    : true;
  return [
    'show_clients'              => $showClients,
    'show_reassurance'          => $showReassurance,
    'show_prototype_notice'     => $showProtoNotice,
    'show_related_links'        => $showRelatedLinks,
    'show_authors'              => $showAuthors,
    'enable_public_cache'       => $enablePublicCache,
    'show_seo_editorial_blocks' => $showSeoEditorial,
  ];
}
function pvs_save_trust_settings(array $patch): bool {
  $s = cms_json('settings.json');
  $defaults = require CONFIG_PATH.'/site.php';
  $s += [
    'email'                     => $defaults['email'],
    'phone'                     => $defaults['phone'],
    'street'                    => $defaults['street'],
    'city'                      => $defaults['city'],
    'facebook'                  => $defaults['social']['facebook'][1] ?? '',
    'instagram'                 => $defaults['social']['instagram'][1] ?? '',
    'linkedin'                  => $defaults['social']['linkedin'][1] ?? '',
    'schema_address'            => true,
    'show_reassurance'          => true,
    'show_prototype_notice'     => true,
    'show_related_links'        => true,
    'show_authors'              => false,
    'enable_public_cache'       => true,
    'show_seo_editorial_blocks' => true,
  ];
  foreach (['show_clients', 'show_reassurance', 'show_prototype_notice', 'show_related_links', 'show_authors', 'enable_public_cache', 'show_seo_editorial_blocks'] as $k) {
    if (array_key_exists($k, $patch)) $s[$k] = (bool)$patch[$k];
  }
  $ok = cms_save('settings.json', $s);
  if (array_key_exists('show_clients', $patch)) {
    $c = cms_json('clients.json');
    $c['enabled'] = (bool)$patch['show_clients'];
    if (!isset($c['title'])) $c['title'] = 'Ils nous font confiance';
    if (!isset($c['items']) || !is_array($c['items'])) $c['items'] = [];
    cms_save('clients.json', $c);
  }
  return $ok;
}
function cms_clients(): array {
  $d=cms_json('clients.json'); $items=[];
  foreach ($d['items']??[] as $c) {
    if (!isset($c['id'],$c['name'],$c['logo']) || !preg_match('/^c-[a-f0-9]{8}\.(jpg|png|webp)$/',$c['logo'])) continue;
    if (!is_file(PUBLIC_PATH.'/assets/img/clients/'.$c['logo'])) continue; $items[]=$c;
  }
  $curLang = function_exists('pvs_current_lang') ? pvs_current_lang() : 'fr';
  $defTitle = ($d['title'] ?? '') ?: 'Ils nous font confiance';
  $title = function_exists('t')
    ? ($curLang === 'fr' ? t('home.clients.h2', $defTitle) : t('home.clients.h2'))
    : $defTitle;
  $trust = pvs_trust_settings();
  return ['enabled'=>$trust['show_clients'], 'title'=>$title, 'items'=>$items];
}

// Jeton HMAC signé pour prévisualiser un brouillon d'article ou de page sans le rendre public.
function pvs_preview_secret(): string {
  static $secret = null;
  if ($secret !== null) return $secret;
  $stored = cms_json('preview_secret.json');
  if (!empty($stored['secret']) && is_string($stored['secret']) && strlen($stored['secret']) >= 32) {
    return $secret = $stored['secret'];
  }
  $generated = bin2hex(random_bytes(32));
  if (cms_save('preview_secret.json', ['secret' => $generated, 'created_at' => date('Y-m-d H:i:s')])) {
    return $secret = $generated;
  }
  $cfg = function_exists('app_config') ? app_config() : [];
  return $secret = hash('sha256', 'pvs-preview-fallback|'.json_encode($cfg).'|'.ROOT_PATH);
}

function pvs_preview_token(string $type, string $slug): string {
  return substr(hash_hmac('sha256', $type.':'.$slug, pvs_preview_secret()), 0, 32);
}

function pvs_preview_token_ok(string $type, string $slug, string $given): bool {
  return $slug !== '' && $given !== '' && hash_equals(pvs_preview_token($type, $slug), $given);
}

