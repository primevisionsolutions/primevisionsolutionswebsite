<?php

namespace App\Content;

use Closure;

require_once \dirname(__DIR__, 2).'/Cms/blog-data.php'; // constantes et façades historiques

/**
 * Bibliothèque migrée depuis src/Cms/blog-data.php (les fonctions historiques restent disponibles comme façades).
 */
final class Blog
{
  public static function all(): array {
    $list = [];
    $hidden = \App\Cms\CmsStore::json('hidden.json');
    if (!is_array($hidden)) $hidden = [];
    $pubSeeds = \App\Cms\CmsStore::json('published_seeds.json');
    if (!is_array($pubSeeds)) $pubSeeds = [];
    // Articles historiques et nouveaux brouillons PHP : conservés pour compatibilité, convertibles depuis l'administration.
    foreach (glob(CONTENT_PATH.'/articles/*.php') ?: [] as $f) {
      $a = include $f;
      if (!is_array($a) || !isset($a['slug'], $a['title'], $a['date'], $a['body'])) continue;
      $a['_src']  = 'code';
      $defDraft   = !empty($a['default_draft']);
      $a['draft'] = in_array($a['slug'], $hidden, true) || ($defDraft && !in_array($a['slug'], $pubSeeds, true));
      $list[$a['slug']] = $a;
    }
    // Articles éditoriaux depuis MySQL ou JSON de transition.
    $stored = \App\Cms\CmsStore::databaseEnabled() ? \App\Cms\CmsStore::records('article:') : \App\Cms\CmsStore::records('articles/');
    foreach ($stored as $slug=>$a) {
      if (!isset($a['slug'], $a['title'], $a['date'], $a['body'])) continue;
      $a += ['h1'=>$a['title'], 'desc'=>'', 'cat'=>'Blog', 'keywords'=>[]];
      $a['_src'] = 'admin'; $a['draft'] = !empty($a['draft']); $list[$a['slug']] = $a;
    }
    // Métadonnées d'attribution auteur / relecteur (A2) partagées entre articles du code et de l'admin.
    if (function_exists('pvs_article_authors_map')) {
      $metaMap = \App\Content\Authors::articleAuthorsMap();
      foreach ($metaMap as $slug => $meta) {
        if (!isset($list[$slug]) || !is_array($meta)) continue;
        if (array_key_exists('author', $meta) && !isset($list[$slug]['author'])) {
          $list[$slug]['author'] = (string)$meta['author'];
        }
        if (array_key_exists('reviewed_by', $meta) && !isset($list[$slug]['reviewed_by'])) {
          $list[$slug]['reviewed_by'] = (string)$meta['reviewed_by'];
        }
      }
    }
    return $list;
  }

  public static function published(?string $lang = null): array {
    $lang ??= function_exists('pvs_current_lang') ? \App\I18n\Languages::current() : 'fr';
    if (isset($GLOBALS['__pvs_blog_cache'][$lang])) return $GLOBALS['__pvs_blog_cache'][$lang];
    $list = array_filter(self::all(), fn($a) => empty($a['draft']) && $a['date'] <= date('Y-m-d'));
    uasort($list, fn($x, $y) => strcmp($y['date'], $x['date']));
    if ($lang !== 'fr' && function_exists('blog_localize_article')) {
      foreach ($list as $k => $a) $list[$k] = \App\I18n\ContentTranslations::localizeArticle($a, $lang);
    }
    $GLOBALS['__pvs_blog_cache'][$lang] = $list;
    return $list;
  }

  public static function date(string $d, ?string $lang = null): string {
    $lang ??= function_exists('pvs_current_lang') ? \App\I18n\Languages::current() : 'fr';
    $t = strtotime($d);
    $j = (int)date('j', $t);
    $n = (int)date('n', $t) - 1;
    $y = date('Y', $t);
    return match ($lang) {
      'en' => ['January','February','March','April','May','June','July','August','September','October','November','December'][$n].' '.$j.', '.$y,
      'es' => $j.' de '.['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'][$n].' de '.$y,
      'de' => $j.'. '.['Januar','Februar','März','April','Mai','Juni','Juli','August','September','Oktober','November','Dezember'][$n].' '.$y,
      'it' => $j.' '.['gennaio','febbraio','marzo','aprile','maggio','giugno','luglio','agosto','settembre','ottobre','novembre','dicembre'][$n].' '.$y,
      'pt' => $j.' de '.['janeiro','fevereiro','março','abril','maio','junho','julho','agosto','setembro','outubro','novembro','dezembro'][$n].' de '.$y,
      'nl' => $j.' '.['januari','februari','maart','april','mei','juni','juli','augustus','september','oktober','november','december'][$n].' '.$y,
      'ar' => $j.' '.['يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'][$n].' '.$y,
      default => ($j === 1 ? '1er' : $j).' '.['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'][$n].' '.$y,
    };
  }

  public static function html(array $a, array $tarifs, array $slugs): string {
    return $a['body'] instanceof Closure ? ($a['body'])($tarifs, $slugs) : (string)$a['body'];
  }

  public static function minutes(string $html): int {
    return max(1, (int)ceil(self::wordCount($html) / 200));
  }

  public static function wordCount(string $html): int {
    preg_match_all('/\p{L}+/u', strip_tags($html), $m);
    return count($m[0]);
  }

  /**
   * Retourne la liste des versions enregistrées d'un article (de la plus récente à la plus ancienne).
   *
   * @return list<array<string,mixed>>
   */
  public static function revisions(string $slug): array {
    if (!preg_match('/^[a-z0-9-]+$/', $slug)) return [];
    $data = \App\Cms\CmsStore::json("revisions/articles/$slug.json");
    $items = $data['items'] ?? [];
    return is_array($items) ? array_values(array_filter($items, 'is_array')) : [];
  }

  /**
   * Recherche une version précise d'un article par son identifiant.
   *
   * @return array<string,mixed>|null
   */
  public static function revisionFind(string $slug, string $revId): ?array {
    if ($revId === '') return null;
    foreach (self::revisions($slug) as $rev) {
      if (($rev['id'] ?? '') === $revId && is_array($rev['snapshot'] ?? null)) {
        return $rev;
      }
    }
    return null;
  }

  /**
   * Enregistre une nouvelle entrée dans l'historique des versions d'un article (max 20 versions conservées).
   * Ignore l'ajout si le contenu et les métadonnées sont strictement identiques à la dernière version.
   *
   * @param array<string,mixed> $article
   * @param array<string,mixed>|null $author
   */
  public static function revisionPush(string $slug, array $article, string $reason = 'Modification', ?array $author = null, int $maxKeep = 20): bool {
    if (!preg_match('/^[a-z0-9-]+$/', $slug)) return false;
    $snapshot = [
      'title'    => (string)($article['title'] ?? ''),
      'h1'       => (string)($article['h1'] ?? ''),
      'short'    => (string)($article['short'] ?? ''),
      'desc'     => (string)($article['desc'] ?? ''),
      'cat'      => (string)($article['cat'] ?? 'Blog'),
      'date'     => (string)($article['date'] ?? date('Y-m-d')),
      'keywords' => array_values(array_map('strval', is_array($article['keywords'] ?? null) ? $article['keywords'] : [])),
      'img'      => (string)($article['img'] ?? ''),
      'imgAlt'   => (string)($article['imgAlt'] ?? ''),
      'draft'    => !empty($article['draft']),
      'body'     => (string)($article['body'] ?? ''),
    ];
    $snapHash = hash('sha256', (string)json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
  
    $items = self::revisions($slug);
    if ($items && (($items[0]['hash'] ?? '') === $snapHash)) {
      return true;
    }
  
    $entry = [
      'id'           => date('YmdHis').'-'.substr(bin2hex(random_bytes(3)), 0, 6),
      'saved_at'     => date('Y-m-d H:i:s'),
      'reason'       => $reason,
      'author_name'  => (string)($author['full_name'] ?? 'Administrateur'),
      'author_email' => (string)($author['email'] ?? ''),
      'words'        => self::wordCount($snapshot['body']),
      'draft'        => $snapshot['draft'],
      'hash'         => $snapHash,
      'snapshot'     => $snapshot,
    ];
  
    array_unshift($items, $entry);
    $items = array_slice($items, 0, max(1, $maxKeep));
    return \App\Cms\CmsStore::save("revisions/articles/$slug.json", ['items' => $items]);
  }

  public static function slug(string $s): string {
    $s = mb_strtolower(strip_tags($s), 'UTF-8');
    $s = strtr($s, ['à'=>'a','â'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','î'=>'i','ï'=>'i','ô'=>'o','ö'=>'o','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','œ'=>'oe','’'=>'','\''=>'']);
    return trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-');
  }
}
