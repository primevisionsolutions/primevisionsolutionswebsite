<?php

namespace App\I18n;

use PDO;
use Throwable;

require_once \dirname(__DIR__, 2).'/Cms/i18n.php'; // constantes et façades historiques

/**
 * Bibliothèque migrée depuis src/Cms/i18n.php (les fonctions historiques restent disponibles comme façades).
 */
final class SiteTexts
{
  /**
   * Charge le registre statique des textes et ses valeurs par défaut.
   */
  public static function registry(): array {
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
  public static function flatDefinitions(): array {
    static $flat = null;
    if ($flat !== null) return $flat;
    $flat = [];
    $reg = self::registry();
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
  public static function cleanPlainText(string $val, bool|int $multilineOrMax = false, int|bool $maxLenOrSingle = 500): string {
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
  public static function storedTexts(string $lang): array {
    $lang = strtolower(trim($lang));
    if (isset($GLOBALS['__pvs_texts_cache'][$lang])) {
      return $GLOBALS['__pvs_texts_cache'][$lang];
    }
    $map = [];
    if (\App\I18n\Languages::ensureTables()) {
      try {
        $st = \App\Cms\CmsStore::database()->prepare('SELECT text_key, text_value FROM site_texts WHERE lang_code = :l');
        $st->execute(['l' => $lang]);
        foreach ($st->fetchAll() as $r) {
          $map[(string)$r['text_key']] = (string)$r['text_value'];
        }
      } catch (Throwable $e) {
        error_log('pvs_db_texts_for_lang failed: '.$e->getMessage());
      }
    } else {
      $j = \App\Cms\CmsStore::json("i18n/texts-$lang.json");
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
  public static function save(string $lang, array $entries): bool {
    $avail = \App\I18n\Languages::available();
    $lang  = strtolower(trim($lang));
    if (!isset($avail[$lang])) return false;
  
    if (\App\I18n\Languages::ensureTables()) {
      try {
        $db = \App\Cms\CmsStore::database();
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
        \App\I18n\Languages::resetCache();
        return true;
      } catch (Throwable $e) {
        if (isset($db) && $db->inTransaction()) $db->rollBack();
        error_log('pvs_save_site_texts failed: '.$e->getMessage());
        return false;
      }
    }
  
    $existing = self::storedTexts($lang);
    foreach ($entries as $key => $val) {
      if (!is_string($key) || !preg_match('/^[a-z0-9_.-]{2,190}$/i', $key)) continue;
      $val = (string)$val;
      if ($val === '') unset($existing[$key]);
      else $existing[$key] = $val;
    }
    $ok = \App\Cms\CmsStore::save("i18n/texts-$lang.json", $existing);
    \App\I18n\Languages::resetCache();
    return $ok;
  }

  /**
   * Récupère un texte ou titre du site dans la langue active (avec repli automatique sur la langue par défaut).
   */
  public static function get(string $key, ?string $fallback = null, ?string $lang = null): string {
    $lang ??= \App\I18n\Languages::current();
    $defs = self::flatDefinitions();
  
    // 1. Surcharge enregistrée en base pour la langue demandée
    $langDb = self::storedTexts($lang);
    if (isset($langDb[$key]) && $langDb[$key] !== '') {
      return $langDb[$key];
    }
  
    // 2. Valeur par défaut intégrée dans le registre pour cette langue (ex. 'en' ou 'fr')
    if (isset($defs[$key][$lang]) && is_string($defs[$key][$lang]) && $defs[$key][$lang] !== '') {
      return $defs[$key][$lang];
    }
  
    // 3. Repli sur la version française enregistrée en base
    if ($lang !== 'fr') {
      $frDb = self::storedTexts('fr');
      if (isset($frDb[$key]) && $frDb[$key] !== '') {
        return $frDb[$key];
      }
    }
  
    // 4. Repli sur le français de référence ou $fallback
    if ($fallback !== null) return $fallback;
    return (string)($defs[$key]['fr'] ?? $key);
  }

  /**
   * Pré-enregistre en base de données (site_texts) les textes par défaut manquants d'une langue ('fr' ou 'en'),
   * sans jamais écraser les textes déjà modifiés par l'administrateur.
   */
  public static function seedDefaults(string $lang): int {
    $lang = strtolower(trim($lang));
    $existing = self::storedTexts($lang);
    $toSave = [];
  
    foreach (self::flatDefinitions() as $key => $meta) {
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
      $svcFile = dirname((\dirname(__DIR__, 2).'/Cms'), 2).'/content/services-content.php';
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
      $reg = self::registry();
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
      foreach (\App\I18n\ContentTranslations::builtinServicesDetail($lang) as $code => $c) {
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
      self::save($lang, $toSave);
    }
    return count($toSave);
  }
}
