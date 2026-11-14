<?php

namespace App\I18n;

use Closure;
use PDO;
use Throwable;

require_once \dirname(__DIR__, 2).'/Cms/i18n.php'; // constantes et façades historiques

/**
 * Bibliothèque migrée depuis src/Cms/i18n.php (les fonctions historiques restent disponibles comme façades).
 */
final class ContentTranslations
{
  /**
   * Localise dynamiquement le catalogue ($services, $tarifs, $faq) selon les textes & prix sauvegardés en base.
   */
  public static function localizedCatalog(array $baseCatalog, string $lang): array {
    $reg     = \App\I18n\SiteTexts::registry();
    $catDefs = $reg['catalog_defaults'][$lang] ?? [];
    $langDb  = \App\I18n\SiteTexts::storedTexts($lang);
    $frDb    = $lang === 'fr' ? $langDb : \App\I18n\SiteTexts::storedTexts('fr');
  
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
  public static function builtinServicesDetail(string $lang): array {
    static $cache = [];
    $lang = strtolower(trim($lang));
    if ($lang === 'fr' || !preg_match('/^[a-z]{2,5}$/', $lang)) return [];
    if (isset($cache[$lang])) return $cache[$lang];
    $f = dirname((\dirname(__DIR__, 2).'/Cms'), 2)."/content/services-content.$lang.php";
    if (is_file($f)) {
      $d = require $f;
      return $cache[$lang] = is_array($d) ? $d : [];
    }
    return $cache[$lang] = [];
  }

  public static function builtinServicesDetailEn(): array {
    return self::builtinServicesDetail('en');
  }

  /**
   * Charge la traduction intégrée (en code) d'un article de blog pour la langue demandée (ex. 'en', 'it').
   */
  public static function builtinArticleTranslation(string $slug, string $lang): ?array {
    $lang = strtolower(trim($lang));
    if ($lang === 'fr' || !preg_match('/^[a-z]{2,5}$/', $lang) || !preg_match('/^[a-z0-9-]+$/', $slug)) return null;
    $f = dirname((\dirname(__DIR__, 2).'/Cms'), 2)."/content/articles-$lang/$slug.php";
    if (!is_file($f)) return null;
    $d = require $f;
    return is_array($d) ? $d : null;
  }

  /**
   * Applique les surcharges de textes (FR ou langue secondaire) sur les 8 fiches détaillées de content/services-content.php.
   */
  public static function localizeServicesDetail(array $svcMap, ?string $lang = null): array {
    $lang ??= \App\I18n\Languages::current();
    $langDb = \App\I18n\SiteTexts::storedTexts($lang);
    $frDb   = $lang === 'fr' ? $langDb : \App\I18n\SiteTexts::storedTexts('fr');
    $enDefs = $lang !== 'fr' ? self::builtinServicesDetail($lang) : [];
  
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

  public static function find(string $entityType, string $slug, string $lang): ?array {
    $lang = strtolower(trim($lang));
    if ($lang === 'fr' || !preg_match('/^[a-z0-9-]+$/', $slug)) return null;
    if (!in_array($entityType, ['article', 'page', 'realisation'], true)) return null;
  
    if (\App\I18n\Languages::ensureTables()) {
      try {
        $st = \App\Cms\CmsStore::database()->prepare('SELECT payload FROM site_article_translations WHERE entity_type = :t AND slug = :s AND lang_code = :l LIMIT 1');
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
  
    $d = \App\Cms\CmsStore::json("i18n/{$entityType}s/$lang/$slug.json");
    return $d ? $d : null;
  }

  /**
   * Retourne la liste des codes de langues dans lesquelles une entité possède déjà une traduction enregistrée.
   * @return string[]
   */
  public static function translatedLanguages(string $entityType, string $slug): array {
    if (!preg_match('/^[a-z0-9-]+$/', $slug)) return [];
    $langs = [];
    if (\App\I18n\Languages::ensureTables()) {
      try {
        $st = \App\Cms\CmsStore::database()->prepare('SELECT lang_code FROM site_article_translations WHERE entity_type = :t AND slug = :s');
        $st->execute(['t' => $entityType, 's' => $slug]);
        $langs = array_values(array_map('strval', $st->fetchAll(PDO::FETCH_COLUMN)));
      } catch (Throwable $e) {
        $langs = [];
      }
    } else {
      foreach (array_keys(\App\I18n\Languages::all()) as $lc) {
        if ($lc === 'fr') continue;
        if (\App\Cms\CmsStore::json("i18n/{$entityType}s/$lc/$slug.json")) $langs[] = $lc;
      }
    }
    if ($entityType === 'article') {
      foreach (array_keys(\App\I18n\Languages::available()) as $lc) {
        if ($lc !== 'fr' && is_file(dirname((\dirname(__DIR__, 2).'/Cms'), 2)."/content/articles-$lc/$slug.php")) {
          $langs[] = $lc;
        }
      }
    }
    return array_values(array_unique($langs));
  }

  public static function save(string $entityType, string $slug, string $lang, array $payload): bool {
    $avail = \App\I18n\Languages::available();
    $lang  = strtolower(trim($lang));
    if ($lang === 'fr' || !isset($avail[$lang]) || !preg_match('/^[a-z0-9-]+$/', $slug)) return false;
    if (!in_array($entityType, ['article', 'page', 'realisation'], true)) return false;
  
    $payload['updated_at'] = date('Y-m-d H:i:s');
  
    if (\App\I18n\Languages::ensureTables()) {
      try {
        $db   = \App\Cms\CmsStore::database();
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
  
    return \App\Cms\CmsStore::save("i18n/{$entityType}s/$lang/$slug.json", $payload);
  }

  public static function deleteAll(string $entityType, string $slug, ?string $onlyLang = null): bool {
    if (!preg_match('/^[a-z0-9-]+$/', $slug)) return false;
    if (\App\I18n\Languages::ensureTables()) {
      try {
        if ($onlyLang !== null) {
          $st = \App\Cms\CmsStore::database()->prepare('DELETE FROM site_article_translations WHERE entity_type = :t AND slug = :s AND lang_code = :l');
          return $st->execute(['t' => $entityType, 's' => $slug, 'l' => strtolower($onlyLang)]);
        }
        $st = \App\Cms\CmsStore::database()->prepare('DELETE FROM site_article_translations WHERE entity_type = :t AND slug = :s');
        return $st->execute(['t' => $entityType, 's' => $slug]);
      } catch (Throwable $e) {
        return false;
      }
    }
    if ($onlyLang !== null) {
      return \App\Cms\CmsStore::delete("i18n/{$entityType}s/".strtolower($onlyLang)."/$slug.json");
    }
    foreach (array_keys(\App\I18n\Languages::available()) as $lc) {
      \App\Cms\CmsStore::delete("i18n/{$entityType}s/$lc/$slug.json");
    }
    return true;
  }

  /**
   * Applique la traduction disponible sur un article de blog pour la langue demandée (repli gracieux sur le français).
   */
  public static function localizeArticle(array $a, ?string $lang = null): array {
    $lang ??= \App\I18n\Languages::current();
    if ($lang === 'fr' || empty($a['slug'])) return $a;
    $slug = (string)$a['slug'];
    $tr = self::find('article', $slug, $lang) ?? self::builtinArticleTranslation($slug, $lang);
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
}
