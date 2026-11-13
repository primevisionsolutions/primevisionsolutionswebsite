<?php
// Page d'un article : /blog/<slug> (voir .htaccess). Les articles sont dans includes/articles/.


$slug = (string)($_GET['a'] ?? '');
$published = blog_articles();
$isPreview = false;

if (isset($published[$slug])) {
  $a = $published[$slug];
  if (isset($_GET['preview'])) {
    $noindex = true;
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store, private, max-age=0');
  }
} else {
  require_once SRC_PATH.'/Admin/users.php';
  $allWithDrafts = blog_all();
  $previewParam  = (string)($_GET['preview'] ?? '');
  $canPreview    = isset($allWithDrafts[$slug]) && (
    pvs_preview_token_ok('article', $slug, $previewParam)
    || ($previewParam !== '' && pvs_public_admin() !== null)
  );
  if (!$canPreview) {
    http_response_code(404);
    require __DIR__.'/404.php';
    exit;
  }
  $a         = blog_localize_article($allWithDrafts[$slug], pvs_current_lang());
  $isPreview = true;
  $noindex   = true;
  header('X-Robots-Tag: noindex, nofollow');
  header('Cache-Control: no-store, private, max-age=0');
}
$siteUrl = 'https://primevisionsolutions.fr';
$curLang = pvs_current_lang();
$artLang = !empty($a['_lang']) && is_string($a['_lang']) ? $a['_lang'] : 'fr';
$page = 'blog'; $webType = 'WebPage'; $ogType = 'article';
$canonicalPath = '/blog/'.$slug;
$baseCanonical = $siteUrl.$canonicalPath;
$canonical = pvs_canonical_for_lang($baseCanonical, $curLang);
$title = $a['title']; $desc = $a['desc'];
$crumbTrail = [[t('nav.blog', 'Blog'), $siteUrl.'/blog'], [$a['short'] ?? $a['h1'], $baseCanonical]];

// Corps de l'article : identifiants automatiques sur les titres H2 & H3 (hors bloc .post-cta) + sommaire hiérarchique.
$rawHtml = blog_html($a, $tarifs, $slugs);
$ctaBlocks = [];
$maskedHtml = (string)preg_replace_callback('~<div\s+class="post-cta"[^>]*>.*?</div>~si', static function (array $m) use (&$ctaBlocks): string {
  $tok = '<!--PVS_POST_CTA_'.count($ctaBlocks).'-->';
  $ctaBlocks[$tok] = $m[0];
  return $tok;
}, $rawHtml);

$toc = [];
$used = [];
$maskedHtml = (string)preg_replace_callback('~<h([23])\b([^>]*)>(.*?)</h\1>~siu', static function (array $m) use (&$toc, &$used): string {
  $lvl   = (int)$m[1];
  $attrs = (string)$m[2];
  $inner = (string)$m[3];
  $plain = trim(html_entity_decode(strip_tags($inner), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
  if ($plain === '') return $m[0];

  if (preg_match('/\bid\s*=\s*(["\'])([^"\']+)\1/i', $attrs, $idm)) {
    $id = trim($idm[2]);
  } else {
    $id = blog_slug($plain) ?: 'section';
    $baseId = $id;
    $j = 2;
    while (isset($used[$id])) $id = $baseId.'-'.$j++;
    $attrs = ' id="'.e($id).'"'.$attrs;
  }
  $used[$id] = 1;
  if (!in_array($plain, ['Parlons de votre projet', 'Let’s discuss your project', "Let's discuss your project", 'Parliamo del tuo progetto'], true)) {
    $toc[] = ['level' => $lvl, 'id' => $id, 'text' => $plain];
  }
  return '<h'.$lvl.$attrs.'>'.$inner.'</h'.$lvl.'>';
}, $maskedHtml);

$html = $ctaBlocks ? strtr($maskedHtml, $ctaBlocks) : $maskedHtml;

$tocTree = [];
foreach ($toc as $item) {
  if ($item['level'] === 2 || empty($tocTree)) {
    $tocTree[] = ['id' => $item['id'], 'text' => $item['text'], 'children' => []];
  } else {
    $tocTree[count($tocTree) - 1]['children'][] = ['id' => $item['id'], 'text' => $item['text']];
  }
}
$minutes = blog_minutes($html);

// Bannière contextuelle de maillage interne (simulateur métier ou audit gratuit selon le sujet de l'article).
$artSvc = (string)($a['service'] ?? 'web');
$artHay = mb_strtolower($slug.' '.($a['cat'] ?? '').' '.implode(' ', (array)($a['keywords'] ?? [])), 'UTF-8');
if ($artSvc === 'mobile' || preg_match('/\b(mobile|ios|android|flutter|react native)\b/u', $artHay)) {
  $bnr = [
    'icon'     => 'smartphone',
    'h'        => t('blg.bnr.msim.h'),
    'p'        => t('blg.bnr.msim.p'),
    'href'     => '/simulateur-mobile',
    'btn'      => t('blg.bnr.msim.btn'),
    'alt_href' => '/simulateur?service=mobile',
    'alt_btn'  => t('ftr.sim'),
  ];
} elseif ($artSvc === 'ai' || preg_match('/\b(chatbot|ia|rag|automatisation)\b/u', $artHay)) {
  $bnr = [
    'icon'     => 'spark',
    'h'        => t('blg.bnr.ai.h'),
    'p'        => t('blg.bnr.ai.p'),
    'href'     => '/demo-ia',
    'btn'      => t('blg.bnr.ai.btn'),
    'alt_href' => '/simulateur?service=ai',
    'alt_btn'  => t('ftr.sim'),
  ];
} elseif (preg_match('/\b(audit|seo|performance|vitesse|core-web-vitals|core web vitals|securite|rgpd|https|maintenance)\b/u', $artHay) || $artSvc === 'maint') {
  $bnr = [
    'icon'     => 'shield',
    'h'        => t('blg.bnr.audit.h'),
    'p'        => t('blg.bnr.audit.p'),
    'href'     => '/audit-gratuit',
    'btn'      => t('blg.bnr.audit.btn'),
    'alt_href' => '/simulateur?service='.rawurlencode(isset($services[$artSvc]) ? $artSvc : 'web'),
    'alt_btn'  => t('ftr.sim'),
  ];
} elseif (preg_match('/\b(design|ux|ui|charte|identite|style|maquette)\b/u', $artHay) || $artSvc === 'ux') {
  $bnr = [
    'icon'     => 'layers',
    'h'        => t('blg.bnr.style.h'),
    'p'        => t('blg.bnr.style.p'),
    'href'     => '/configurateur-style',
    'btn'      => t('blg.bnr.style.btn'),
    'alt_href' => '/audit-gratuit',
    'alt_btn'  => t('ftr.audit'),
  ];
} else {
  $simSvc  = isset($services[$artSvc]) ? $artSvc : 'web';
  $secHref = ($simSvc === 'web') ? '/configurateur-style' : '/audit-gratuit';
  $secBtn  = ($simSvc === 'web') ? t('ftr.style') : t('ftr.audit');
  $bnr = [
    'icon'     => $simSvc === 'data' ? 'database' : ($simSvc === 'shop' ? 'cart' : 'tag'),
    'h'        => t('blg.bnr.sim.h'),
    'p'        => t('blg.bnr.sim.p'),
    'href'     => '/simulateur?service='.rawurlencode($simSvc),
    'btn'      => t('blg.bnr.sim.btn'),
    'alt_href' => $secHref,
    'alt_btn'  => $secBtn,
  ];
}

$artImgUrl = $siteUrl.'/assets/img/og-image.png';
if (!empty($a['img'])) {
  if (is_file(PUBLIC_PATH.'/assets/img/photos/'.$a['img'].'.jpg')) {
    $artImgUrl = $siteUrl.'/assets/img/photos/'.$a['img'].'.jpg';
    $ogImage = $artImgUrl;
    $ogImageAlt = $a['imgAlt'] ?? $a['h1'];
  }
  if (is_file(PUBLIC_PATH.'/assets/img/photos/'.$a['img'].'.webp')) {
    $preloadWebp = '/assets/img/photos/'.$a['img'].'.webp';
  }
}

$pubDate = (string)$a['date'];
$modDate = '';
foreach ([(string)($a['updated_at'] ?? ''), (string)($a['updated'] ?? ''), (string)($a['_updated_at'] ?? ''), $pubDate] as $__candDate) {
  if ($__candDate !== '' && preg_match('/^(\d{4}-\d{2}-\d{2})/', trim($__candDate), $__dm)) {
    $modDate = $__dm[1];
    break;
  }
}
if ($modDate === '' || strcmp($modDate, $pubDate) < 0) $modDate = $pubDate;
HttpCache::hintLastModified($modDate, $pubDate);

$authorObj   = !empty($a['author']) ? pvs_author_public_find((string)$a['author'], $curLang) : null;
$reviewerObj = !empty($a['reviewed_by']) ? pvs_author_public_find((string)$a['reviewed_by'], $curLang) : null;

$schemaAuthor = ['@id' => $siteUrl.'/#organization'];
if ($authorObj !== null) {
  $authorUrl    = $siteUrl.'/equipe/'.$authorObj['slug'];
  $schemaAuthor = [
    '@type'    => 'Person',
    '@id'      => $authorUrl.'#person',
    'name'     => $authorObj['name'],
    'url'      => $authorUrl,
    'worksFor' => ['@id' => $siteUrl.'/#organization'],
  ];
  if ($authorObj['role'] !== '')     $schemaAuthor['jobTitle'] = $authorObj['role'];
  if ($authorObj['linkedin'] !== '') $schemaAuthor['sameAs']   = [$authorObj['linkedin']];
  $authorPhotoRel = pvs_author_photo_url((string)($authorObj['photo'] ?? ''));
  if ($authorPhotoRel !== '')        $schemaAuthor['image']    = $siteUrl.$authorPhotoRel;
}

$extraSchema = [
  '@type'            => 'BlogPosting',
  '@id'              => $canonical.'#article',
  'headline'         => $a['h1'],
  'description'      => $desc,
  'datePublished'    => $pubDate,
  'dateModified'     => $modDate,
  'inLanguage'       => pvs_bcp47_lang($artLang),
  'mainEntityOfPage' => ['@id' => $canonical.'#webpage'],
  'url'              => $canonical,
  'image'            => $artImgUrl,
  'author'           => $schemaAuthor,
  'publisher'        => ['@id' => $siteUrl.'/#organization'],
  'articleSection'   => $a['cat'],
  'keywords'         => implode(', ', $a['keywords'] ?? []),
];
if ($reviewerObj !== null) {
  $revUrl = $siteUrl.'/equipe/'.$reviewerObj['slug'];
  $revNode = [
    '@type'    => 'Person',
    '@id'      => $revUrl.'#person',
    'name'     => $reviewerObj['name'],
    'url'      => $revUrl,
    'worksFor' => ['@id' => $siteUrl.'/#organization'],
  ];
  if ($reviewerObj['role'] !== '')     $revNode['jobTitle'] = $reviewerObj['role'];
  if ($reviewerObj['linkedin'] !== '') $revNode['sameAs']   = [$reviewerObj['linkedin']];
  $extraSchema['reviewedBy'] = $revNode;
}
$extraCss = ['/assets/css/share.css'];

// Partage : liens directs vers les réseaux (aucun script ni cookie tiers).
$shU = rawurlencode($canonical); $shT = rawurlencode($a['h1']);
$stroke = fn(string $d) => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.$d.'</svg>';
$shares = [
  'facebook' => ['Facebook', 'https://www.facebook.com/sharer/sharer.php?u='.$shU, social_icon('facebook'), true],
  'linkedin' => ['LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url='.$shU, social_icon('linkedin'), true],
  'x'        => ['X', 'https://twitter.com/intent/tweet?url='.$shU.'&text='.$shT, '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true" focusable="false"><path d="M18.24 2.25h3.31l-7.23 8.26 8.5 11.24h-6.66l-5.21-6.82-5.97 6.82H1.67l7.73-8.84L1.25 2.25h6.83l4.71 6.23zm-1.16 17.52h1.83L7.08 4.13H5.12z"/></svg>', true],
  'whatsapp' => ['WhatsApp', 'https://wa.me/?text='.$shT.'%20'.$shU, $stroke('<path d="M3 21l1.7-5A9 9 0 1 1 8 19.4z"/><path d="M9 9.5c.3 2.2 2.3 4.2 4.5 4.5l1.2-1.2-1.8-.9-.8.6a3.6 3.6 0 01-1.6-1.6l.6-.8-.9-1.8z"/>'), true],
  'mail'     => [t('cnt.f_email', 'E-mail'), 'mailto:?subject='.$shT.'&body='.$shU, $stroke('<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>'), false],
];
$iconLink  = $stroke('<path d="M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 00-5.7 0l-3 3a4 4 0 005.7 5.7l1-1"/>');
$iconShare = $stroke('<circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="M8.2 10.8l7.6-4.4M8.2 13.2l7.6 4.4"/>');
include TEMPLATES_PATH.'/header.php'; ?>
<div class="art-progress" aria-hidden="true"><span class="art-progress-bar" data-art-progress></span></div>
<?php if ($isPreview):
  $pvReason = !empty($a['draft'])
    ? (($a['_src'] ?? '') === 'code' ? 'masqué' : 'en brouillon')
    : 'programmé pour le '.blog_date($a['date']);
?>
<div role="status" style="background:linear-gradient(90deg,#1e3a8a,#0b5cff);color:#fff;padding:.7rem 1.25rem;font-size:.88rem;border-bottom:1px solid rgba(255,255,255,.2)">
  <div class="wrap" style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap">
    <span><strong>Aperçu privé :</strong> cet article est actuellement <strong><?= e($pvReason) ?></strong> — il n’est ni visible sur le blog public ni indexé par Google.</span>
    <?php if (!empty($pubAdm)): ?>
      <a href="/admin/articles.php?a=<?= e($slug) ?>" style="color:#fff;font-weight:700;text-decoration:underline;white-space:nowrap">Modifier dans l’administration →</a>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>
<section class="band dark center" style="padding-bottom:3.5rem"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
<div class="wrap" style="position:relative"><p class="post-meta center-meta" data-r><span class="post-cat"><?= e($a['cat']) ?></span><time datetime="<?= e($a['date']) ?>"><?= e(blog_date($a['date'])) ?></time><span><?= $minutes ?> <?= e(t('blg.read_min', 'min de lecture')) ?></span></p>
<h1 class="post-h1" data-r style="--i:1"><?= e($a['h1']) ?></h1><p class="lead" data-r style="--i:2"><?= e($desc) ?></p>
<?php if ($authorObj !== null):
  $byLbl  = match ($curLang) { 'en' => 'By', 'it' => 'Di', default => 'Par' };
  $pubLbl = match ($curLang) { 'en' => 'Published on', 'it' => 'Pubblicato il', default => 'Publié le' };
  $updLbl = match ($curLang) { 'en' => 'Updated on', 'it' => 'Aggiornato il', default => 'Mis à jour le' };
  $revLbl = match ($curLang) { 'en' => 'Reviewed by', 'it' => 'Revisionato da', default => 'Relu par' };
?>
<p class="pvs-byline" data-r style="--i:2.5">
  <span><?= e($byLbl) ?> <a href="/equipe/<?= e($authorObj['slug']) ?>"><?= e($authorObj['name']) ?></a><?= $authorObj['role'] !== '' ? ', '.e($authorObj['role']) : '' ?></span>
  <span class="pvs-byline-sep" aria-hidden="true">·</span>
  <span><?= e($pubLbl) ?> <time datetime="<?= e($pubDate) ?>"><?= e(blog_date($pubDate, $curLang)) ?></time></span>
  <?php if ($modDate !== $pubDate): ?>
    <span class="pvs-byline-sep" aria-hidden="true">·</span>
    <span><?= e($updLbl) ?> <time datetime="<?= e($modDate) ?>"><?= e(blog_date($modDate, $curLang)) ?></time></span>
  <?php endif; ?>
  <?php if ($reviewerObj !== null): ?>
    <span class="pvs-byline-sep" aria-hidden="true">·</span>
    <span><?= e($revLbl) ?> <a href="/equipe/<?= e($reviewerObj['slug']) ?>"><?= e($reviewerObj['name']) ?></a><?= $reviewerObj['role'] !== '' ? ', '.e($reviewerObj['role']) : '' ?></span>
  <?php endif; ?>
</p>
<?php endif; ?>
</div></section>

<section class="band" style="padding-top:clamp(2rem,5vw,3.5rem)"><div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><a href="/"><?= e(t('nav.home')) ?></a> <span aria-hidden="true">/</span> <a href="/blog"><?= e(t('nav.blog')) ?></a> <span aria-hidden="true">/</span> <span aria-current="page"><?= e($a['short'] ?? $a['h1']) ?></span></nav>
  <article class="article" data-art-root>
    <?= photo($a['img'] ?? '', trim((string)($a['imgAlt'] ?? '')) !== '' ? (string)$a['imgAlt'] : (string)$a['h1'], 'banner post-banner', false) ?>
    <?php if (count($toc) >= 2): ?>
    <nav class="toc" aria-labelledby="toc-h" data-toc>
      <div class="toc-head">
        <p class="toc-h" id="toc-h">
          <svg class="toc-ic" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
          <span><?= e(t('blg.toc', 'Dans cet article')) ?></span>
        </p>
        <div class="toc-tools">
          <span class="toc-pct" data-toc-pct hidden>0 %</span>
          <button type="button" class="toc-toggle" data-toc-toggle aria-expanded="true" aria-controls="toc-list" data-show="<?= e(t('blg.toc_show')) ?>" data-hide="<?= e(t('blg.toc_hide')) ?>">
            <span data-toc-toggle-lbl><?= e(t('blg.toc_hide')) ?></span>
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"/></svg>
          </button>
        </div>
      </div>
      <ol class="toc-list" id="toc-list">
        <?php foreach ($tocTree as $ti => $node): ?>
        <li class="toc-item">
          <a class="toc-link" href="#<?= e($node['id']) ?>" data-toc-link="<?= e($node['id']) ?>">
            <span class="toc-num"><?= sprintf('%02d', $ti + 1) ?></span>
            <span class="toc-txt"><?= e($node['text']) ?></span>
          </a>
          <?php if (!empty($node['children'])): ?>
          <ul class="toc-sub">
            <?php foreach ($node['children'] as $child): ?>
            <li class="toc-sub-item"><a class="toc-link toc-sub-link" href="#<?= e($child['id']) ?>" data-toc-link="<?= e($child['id']) ?>" data-toc-parent="<?= e($node['id']) ?>"><?= e($child['text']) ?></a></li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ol>
    </nav>
    <?php endif; ?>
    <div class="article-body" data-art-body><?= $html ?></div>

    <aside class="art-tool-banner" aria-labelledby="art-bnr-h" data-r>
      <div class="art-bnr-in">
        <div class="art-bnr-ic" aria-hidden="true"><?= icon($bnr['icon']) ?></div>
        <div class="art-bnr-copy">
          <p class="art-bnr-kicker"><?= e(t('blg.bnr.kicker')) ?></p>
          <h2 id="art-bnr-h"><?= e($bnr['h']) ?></h2>
          <p><?= e($bnr['p']) ?></p>
        </div>
        <div class="art-bnr-actions">
          <a class="btn" href="<?= e($bnr['href']) ?>"><?= e($bnr['btn']) ?></a>
          <a class="btn alt" href="<?= e($bnr['alt_href']) ?>"><?= e($bnr['alt_btn']) ?></a>
        </div>
      </div>
    </aside>

    <aside class="sh" data-share data-url="<?= e($canonical) ?>" data-title="<?= e($a['h1']) ?>" data-copy-lbl="<?= e(t('blg.copy_btn')) ?>" data-copied-lbl="<?= e(t('blg.copied_btn')) ?>" data-copied-msg="<?= e(t('blg.copied_msg')) ?>" data-copy-err="<?= e(t('blg.copy_err')) ?>" aria-labelledby="sh-h">
      <p class="sh-h" id="sh-h"><?= e(t('blg.share', 'Cet article vous a été utile ? Partagez-le')) ?></p>
      <ul class="sh-list">
        <?php foreach ($shares as $k => [$label, $href, $svg, $pop]): ?>
        <li><a class="sh-b sh-<?= $k ?>" href="<?= e($href) ?>"<?= $pop ? ' data-pop target="_blank" rel="noopener noreferrer"' : '' ?> aria-label="<?= e(t('blg.share_on').' '.$label) ?>"><?= $svg ?><span><?= e($label) ?></span></a></li>
        <?php endforeach; ?>
        <li><button type="button" class="sh-b sh-copy" data-copy><?= $iconLink ?><span><?= e(t('blg.copy_btn')) ?></span></button></li>
        <li><button type="button" class="sh-b sh-native" data-native hidden><?= $iconShare ?><span><?= e(t('blg.share_more')) ?></span></button></li>
      </ul>
      <p class="sh-st" role="status" aria-live="polite"></p>
    </aside>

    <?php if ($authorObj !== null):
      $authBoxPhoto = pvs_author_photo_url((string)($authorObj['photo'] ?? ''));
    ?>
    <aside class="pvs-author-box" aria-label="<?= match ($curLang) { 'en' => 'About the author', 'it' => 'Sull’autore', default => 'À propos de l’auteur' } ?>" data-r>
      <?php if ($authBoxPhoto !== ''): ?>
        <img class="pvs-author-av" src="<?= e($authBoxPhoto) ?>" alt="<?= e($authorObj['name']) ?>" width="64" height="64" loading="lazy">
      <?php else: ?>
        <span class="pvs-author-av" aria-hidden="true"><?= e(pvs_author_initials($authorObj['name'])) ?></span>
      <?php endif; ?>
      <div class="pvs-author-meta">
        <h3><a href="/equipe/<?= e($authorObj['slug']) ?>"><?= e($authorObj['name']) ?></a></h3>
        <?php if ($authorObj['role'] !== ''): ?><p class="pvs-author-role"><?= e($authorObj['role']) ?></p><?php endif; ?>
        <?php if ($authorObj['bio'] !== ''): ?><p><?= e($authorObj['bio']) ?></p><?php endif; ?>
        <?php if (!empty($authorObj['expertise'])): ?>
          <ul class="pvs-exp-tags"><?php foreach (array_slice($authorObj['expertise'], 0, 5) as $exp): ?><li><?= e($exp) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
      </div>
    </aside>
    <?php else: ?>
    <p class="post-updated"><?= e(t('blg.pub_on')) ?> <time datetime="<?= e($pubDate) ?>"><?= e(blog_date($pubDate, $curLang)) ?></time><?php if ($modDate !== $pubDate): ?>, <?= e(t('blg.upd_on')) ?> <time datetime="<?= e($modDate) ?>"><?= e(blog_date($modDate, $curLang)) ?></time><?php endif; ?> <?= e(t('blg.by_team')) ?></p>
    <?php endif; ?>
    <?php
    require_once TEMPLATES_PATH.'/related-content.php';
    $artRelLinks = pvs_links_for_article($slug, $artSvc, $curLang);
    pvs_render_entity_related_blocks($artRelLinks['service_keys'], $artRelLinks['related_articles'], $services, $slugs, $tarifs, true);
    ?>
  </article>
  <p class="back"><a href="/blog"><?= e(t('blg.back', '← Tous les articles')) ?></a></p>
</div></section>
<script src="/assets/js/share.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/share.js') ?>" defer></script>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
