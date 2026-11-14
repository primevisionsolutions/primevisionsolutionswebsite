<?php

namespace App\Cms;

use App\Infrastructure\Database\Database;
use HttpCache;
use PDO;
use Throwable;

require_once \dirname(__DIR__, 2).'/Cms/cms.php'; // constantes et façades historiques

/**
 * Bibliothèque migrée depuis src/Cms/cms.php (les fonctions historiques restent disponibles comme façades).
 */
final class CmsStore
{
  public static function databaseEnabled(): bool { return Database::configured(); }

  public static function database(): PDO { return Database::connection(); }

  /**
   * Garde de schéma partagée : les vérifications CREATE/ALTER ne sont rejouées qu'après un déploiement
   * ou un changement de base (voir App\Infrastructure\Database\SchemaGuard).
   */
  public static function schemaGuard(): \App\Infrastructure\Database\SchemaGuard {
    static $guard = null;
    return $guard ??= new \App\Infrastructure\Database\SchemaGuard(
      STORAGE_PATH.'/cache',
      hash('sha256', json_encode(Database::config('db', [])) ?: '')
    );
  }

  public static function key(string $f): string {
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

  public static function json(string $f, array $default = []): array {
    if (self::databaseEnabled()) {
      // Mémorisation pour la durée de la requête : un même enregistrement (settings.json…) est lu par
      // plusieurs modules. Le cache est invalidé par cms_save() et cms_delete_key().
      $key = self::key($f);
      if (!array_key_exists($key, $GLOBALS['__pvs_cms_memo'] ??= [])) {
        $st = self::database()->prepare('SELECT record_value FROM cms_records WHERE record_key = :k LIMIT 1');
        $st->execute(['k'=>$key]); $v = $st->fetchColumn();
        $GLOBALS['__pvs_cms_memo'][$key] = $v === false ? null : (json_decode((string)$v, true) ?? null);
      }
      $d = $GLOBALS['__pvs_cms_memo'][$key];
      return is_array($d) ? $d : $default;
    }
    $s = @file_get_contents(DATA_DIR.'/'.$f); $j = $s === false ? null : json_decode($s, true);
    return is_array($j) ? $j : $default;
  }

  public static function save(string $f, array $d): bool {
    if (self::databaseEnabled()) {
      try {
        $db = self::database();
        $key = self::key($f); $json = json_encode($d, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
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

  public static function delete(string $f): bool {
    if (self::databaseEnabled()) {
      try {
        $st = self::database()->prepare('DELETE FROM cms_records WHERE record_key = :k');
        $ok = $st->execute(['k'=>self::key($f)]);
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

  public static function records(string $prefix): array {
    if (self::databaseEnabled()) {
      $st = self::database()->prepare('SELECT record_key, record_value, updated_at FROM cms_records WHERE record_key LIKE :p ORDER BY record_key');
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

  public static function pages(bool $all = false): array {
    $out = [];
    foreach (glob(CONTENT_PATH.'/pages/*.php') ?: [] as $seedFile) {
      $sp = include $seedFile;
      if (!is_array($sp) || !isset($sp['slug'], $sp['title'], $sp['body'])) continue;
      $sp += ['status' => 'draft', 'menu' => false, '_src' => 'code'];
      if (!$all && ($sp['status'] ?? 'published') !== 'published') continue;
      $out[(string)$sp['slug']] = $sp;
    }
    $stored = self::databaseEnabled() ? self::records('page:') : [];
    if (!self::databaseEnabled()) {
      foreach (glob(DATA_DIR.'/pages/*.json') ?: [] as $f) {
        $jp = self::json('pages/'.basename($f));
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

  public static function clients(): array {
    $d=self::json('clients.json'); $items=[];
    foreach ($d['items']??[] as $c) {
      if (!isset($c['id'],$c['name'],$c['logo']) || !preg_match('/^c-[a-f0-9]{8}\.(jpg|png|webp)$/',$c['logo'])) continue;
      if (!is_file(PUBLIC_PATH.'/assets/img/clients/'.$c['logo'])) continue; $items[]=$c;
    }
    $curLang = function_exists('pvs_current_lang') ? \App\I18n\Languages::current() : 'fr';
    $defTitle = ($d['title'] ?? '') ?: 'Ils nous font confiance';
    $title = function_exists('t')
      ? ($curLang === 'fr' ? \App\I18n\SiteTexts::get('home.clients.h2', $defTitle) : \App\I18n\SiteTexts::get('home.clients.h2'))
      : $defTitle;
    $trust = \App\Cms\TrustSettings::all();
    return ['enabled'=>$trust['show_clients'], 'title'=>$title, 'items'=>$items];
  }
}
