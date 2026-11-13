<?php
declare(strict_types=1);

/**
 * Entité « Auteur / membre de l'équipe » (A2 — EEAT) :
 * - Interrupteur global `show_authors` dans settings (DÉSACTIVÉ par défaut).
 * - Fiche individuelle avec interrupteur `is_published`, bio FR/EN/IT, rôle FR/EN/IT,
 *   domaines d'expertise FR/EN/IT, photo optimisée et lien LinkedIn.
 * - Zéro auteur fictif pré-créé en base ou dans le code.
 */

function pvs_authors_enabled(): bool {
  $trust = pvs_trust_settings();
  return !empty($trust['show_authors']);
}

function pvs_author_clean_slug(string $s): string {
  $s = strtolower(trim($s));
  return preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $s) && strlen($s) <= 80 ? $s : '';
}

function pvs_author_photo_ok(string $f): bool {
  return $f !== '' && (bool)preg_match('/^tm-[a-z0-9-]+-[a-f0-9]{8}\.(?:jpe?g|png|webp)$/i', $f);
}

function pvs_author_photo_url(string $f): string {
  if (!pvs_author_photo_ok($f)) return '';
  $webp = (string)preg_replace('/\.(?:png|jpe?g)$/i', '.webp', $f);
  if ($webp !== $f && is_file(PUBLIC_PATH.'/assets/img/team/'.$webp)) {
    return '/assets/img/team/'.$webp;
  }
  return is_file(PUBLIC_PATH.'/assets/img/team/'.$f) ? '/assets/img/team/'.$f : '';
}

function pvs_author_initials(string $name): string {
  $parts = preg_split('/\s+/u', trim($name)) ?: [];
  $ini = '';
  foreach ($parts as $p) {
    if ($p !== '') $ini .= mb_strtoupper(mb_substr($p, 0, 1, 'UTF-8'), 'UTF-8');
    if (mb_strlen($ini, 'UTF-8') >= 2) break;
  }
  return $ini !== '' ? $ini : 'PV';
}

/**
 * Normalise un enregistrement auteur brut.
 *
 * @param array<string,mixed> $raw
 * @return array<string,mixed>|null
 */
function pvs_author_normalize(array $raw): ?array {
  $slug = pvs_author_clean_slug((string)($raw['slug'] ?? ''));
  $name = trim((string)($raw['name'] ?? ''));
  if ($slug === '' || $name === '') return null;

  $normExp = static function (mixed $v): array {
    if (is_string($v)) $v = preg_split('/[,;\n]+/u', $v) ?: [];
    if (!is_array($v)) return [];
    $out = [];
    foreach ($v as $item) {
      if (!is_scalar($item)) continue;
      $t = trim((string)$item);
      if ($t !== '' && !in_array($t, $out, true)) $out[] = $t;
    }
    return array_slice($out, 0, 12);
  };

  $linkedin = trim((string)($raw['linkedin'] ?? ''));
  if ($linkedin !== '' && !preg_match('#^https://(?:[a-z]{2,3}\.)?linkedin\.com/#i', $linkedin)) {
    $linkedin = '';
  }

  $photo = trim((string)($raw['photo'] ?? ''));
  if (!pvs_author_photo_ok($photo)) $photo = '';

  return [
    'slug'         => $slug,
    'name'         => $name,
    'role'         => trim((string)($raw['role'] ?? '')),
    'role_en'      => trim((string)($raw['role_en'] ?? '')),
    'role_it'      => trim((string)($raw['role_it'] ?? '')),
    'bio'          => trim((string)($raw['bio'] ?? '')),
    'bio_en'       => trim((string)($raw['bio_en'] ?? '')),
    'bio_it'       => trim((string)($raw['bio_it'] ?? '')),
    'photo'        => $photo,
    'linkedin'     => $linkedin,
    'expertise'    => $normExp($raw['expertise'] ?? []),
    'expertise_en' => $normExp($raw['expertise_en'] ?? []),
    'expertise_it' => $normExp($raw['expertise_it'] ?? []),
    'meta_title'   => trim((string)($raw['meta_title'] ?? '')),
    'is_published' => !empty($raw['is_published']),
    'sort_order'   => (int)($raw['sort_order'] ?? 100),
    'created_at'   => preg_match('/^\d{4}-\d{2}-\d{2}/', (string)($raw['created_at'] ?? '')) ? (string)$raw['created_at'] : date('Y-m-d'),
    'updated_at'   => preg_match('/^\d{4}-\d{2}-\d{2}/', (string)($raw['updated_at'] ?? '')) ? (string)$raw['updated_at'] : date('Y-m-d'),
  ];
}

/**
 * Tous les auteurs enregistrés dans /admin/ (publiés et brouillons).
 *
 * @return array<string,array<string,mixed>>
 */
function pvs_authors_all(): array {
  $data  = cms_json('team_authors.json');
  $items = is_array($data['items'] ?? null) ? $data['items'] : [];
  $out   = [];
  foreach ($items as $k => $raw) {
    if (!is_array($raw)) continue;
    if (empty($raw['slug']) && is_string($k)) $raw['slug'] = $k;
    $norm = pvs_author_normalize($raw);
    if ($norm !== null) $out[$norm['slug']] = $norm;
  }
  uasort($out, static fn(array $a, array $b): int => ($a['sort_order'] <=> $b['sort_order']) ?: strcmp($a['name'], $b['name']));
  return $out;
}

/**
 * Sauvegarde la collection complète des auteurs.
 *
 * @param array<string,array<string,mixed>> $authors
 */
function pvs_authors_save_all(array $authors): bool {
  $clean = [];
  foreach ($authors as $slug => $raw) {
    if (!is_array($raw)) continue;
    if (empty($raw['slug']) && is_string($slug)) $raw['slug'] = $slug;
    $norm = pvs_author_normalize($raw);
    if ($norm !== null) $clean[$norm['slug']] = $norm;
  }
  return cms_save('team_authors.json', [
    'version'    => 1,
    'updated_at' => date('Y-m-d H:i:s'),
    'items'      => $clean,
  ]);
}

/**
 * Localise une fiche auteur vers la langue courante (avec repli propre sur FR).
 *
 * @param array<string,mixed> $a
 * @return array<string,mixed>
 */
function pvs_author_localize(array $a, ?string $lang = null): array {
  $lg = strtolower(trim($lang ?? (function_exists('pvs_current_lang') ? pvs_current_lang() : 'fr')));
  if ($lg === 'en') {
    if ($a['role_en'] !== '') $a['role'] = $a['role_en'];
    if ($a['bio_en'] !== '')  $a['bio']  = $a['bio_en'];
    if (!empty($a['expertise_en'])) $a['expertise'] = $a['expertise_en'];
  } elseif ($lg === 'it') {
    if ($a['role_it'] !== '') $a['role'] = $a['role_it'];
    if ($a['bio_it'] !== '')  $a['bio']  = $a['bio_it'];
    if (!empty($a['expertise_it'])) $a['expertise'] = $a['expertise_it'];
  }
  return $a;
}

/**
 * Auteurs publiés et visibles côté public (retourne [] si l'interrupteur global est désactivé).
 *
 * @return array<string,array<string,mixed>>
 */
function pvs_authors_published(?string $lang = null): array {
  if (!pvs_authors_enabled()) return [];
  $out = [];
  foreach (pvs_authors_all() as $slug => $a) {
    if (empty($a['is_published'])) continue;
    $out[$slug] = pvs_author_localize($a, $lang);
  }
  return $out;
}

/**
 * Recherche un auteur publié pour l'affichage public (retourne null si global off ou non publié).
 *
 * @return array<string,mixed>|null
 */
function pvs_author_public_find(string $slug, ?string $lang = null): ?array {
  $clean = pvs_author_clean_slug($slug);
  if ($clean === '' || !pvs_authors_enabled()) return null;
  $all = pvs_authors_all();
  if (!isset($all[$clean]) || empty($all[$clean]['is_published'])) return null;
  return pvs_author_localize($all[$clean], $lang);
}

/**
 * Génère le <title> SEO d'une page auteur (garanti <= 60 caractères sans couper un mot).
 *
 * @param array<string,mixed> $author
 */
function pvs_author_seo_title(array $author): string {
  $custom = trim((string)($author['meta_title'] ?? ''));
  if ($custom !== '' && mb_strlen($custom, 'UTF-8') <= 60) {
    return $custom;
  }
  $suffix = ' | Prime Vision';
  $budget = 60 - mb_strlen($suffix, 'UTF-8'); // 45 caractères max avant " | Prime Vision"
  $name   = trim((string)($author['name'] ?? ''));
  $role   = trim((string)($author['role'] ?? ''));

  if ($role !== '') {
    $full = $name.' — '.$role;
    if (mb_strlen($full, 'UTF-8') <= $budget) {
      return $full.$suffix;
    }
  }
  if (mb_strlen($name, 'UTF-8') <= $budget) {
    return $name.$suffix;
  }
  $words = preg_split('/\s+/u', $name) ?: [];
  $short = '';
  foreach ($words as $w) {
    $cand = $short === '' ? $w : $short.' '.$w;
    if (mb_strlen($cand, 'UTF-8') > $budget) break;
    $short = $cand;
  }
  return ($short !== '' ? $short : mb_substr($name, 0, $budget, 'UTF-8')).$suffix;
}

/**
 * Métadonnées d'attribution (auteur & relecteur) par article (permet d'attribuer aussi les articles du code).
 *
 * @return array<string,array{author:string,reviewed_by:string,updated_at?:string}>
 */
function pvs_article_authors_map(): array {
  $d = cms_json('article_meta.json');
  return is_array($d['items'] ?? null) ? $d['items'] : [];
}

function pvs_save_article_author_meta(string $articleSlug, string $authorSlug, string $reviewedBySlug): bool {
  if (!preg_match('/^[a-z0-9-]+$/', $articleSlug)) return false;
  $authorSlug     = pvs_author_clean_slug($authorSlug);
  $reviewedBySlug = pvs_author_clean_slug($reviewedBySlug);
  if ($reviewedBySlug !== '' && $reviewedBySlug === $authorSlug) {
    $reviewedBySlug = '';
  }
  $map = pvs_article_authors_map();
  $map[$articleSlug] = [
    'author'      => $authorSlug,
    'reviewed_by' => $reviewedBySlug,
    'updated_at'  => date('Y-m-d'),
  ];
  return cms_save('article_meta.json', ['version' => 1, 'items' => $map]);
}

/**
 * Liste les articles publiés écrits ou relus par un auteur donné.
 *
 * @return list<array<string,mixed>>
 */
function pvs_articles_by_author(string $authorSlug, ?string $lang = null): array {
  $clean = pvs_author_clean_slug($authorSlug);
  if ($clean === '') return [];
  $out = [];
  foreach (blog_articles($lang) as $a) {
    if (($a['author'] ?? '') === $clean || ($a['reviewed_by'] ?? '') === $clean) {
      $out[] = $a;
    }
  }
  return $out;
}
