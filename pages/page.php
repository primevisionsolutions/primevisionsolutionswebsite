<?php
// Page créée depuis /admin, affichée à /<slug> (voir .htaccess). Contenu : data/pages/<slug>.json

$slug = (string)($_GET['p'] ?? '');
$all = cms_pages();
$isPagePreview = false;
if (!preg_match('/^[a-z0-9-]+$/', $slug) || !isset($all[$slug])) {
  require_once SRC_PATH.'/Admin/users.php';
  $allPages = preg_match('/^[a-z0-9-]+$/', $slug) ? cms_pages(true) : [];
  $pvToken  = (string)($_GET['preview'] ?? '');
  if (isset($allPages[$slug]) && (pvs_preview_token_ok('page', $slug, $pvToken) || ($pvToken !== '' && pvs_public_admin() !== null))) {
    $all = $allPages;
    $isPagePreview = true;
    $noindex = true;
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store, private, max-age=0');
  } else {
    http_response_code(404);
    require __DIR__.'/404.php';
    exit;
  }
}
$p = $all[$slug];
if (pvs_current_lang() !== 'fr') {
  $pTr = pvs_entity_translation('page', $slug, pvs_current_lang());
  if ($pTr) {
    foreach (['title', 'h1', 'desc', 'nav', 'body'] as $pf) {
      if (!empty($pTr[$pf]) && is_string($pTr[$pf])) $p[$pf] = $pTr[$pf];
    }
  }
}
$page = 'p-'.$slug; $canonicalPath = '/'.$slug;
HttpCache::hintLastModified((string)($p['updated_at'] ?? ''), (string)($p['updated'] ?? ''), (string)($p['_updated_at'] ?? ''));
$title = $p['title']; $desc = $p['desc'] ?? '';
$crumbTrail = [[($p['nav'] ?? '') ?: $p['title'], 'https://primevisionsolutions.fr/'.$slug]];
include TEMPLATES_PATH.'/header.php'; ?>
<?php if ($isPagePreview): ?>
<div role="status" style="background:linear-gradient(90deg,#1e3a8a,#0b5cff);color:#fff;padding:.7rem 1.25rem;font-size:.88rem;border-bottom:1px solid rgba(255,255,255,.2)">
  <div class="wrap" style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap">
    <span><strong>Aperçu privé :</strong> cette page est actuellement <strong>en brouillon</strong> — elle n’est ni visible du public ni indexée par Google.</span>
    <?php if (!empty($pubAdm)): ?><a href="/admin/pages.php?a=<?= e($slug) ?>" style="color:#fff;font-weight:700;text-decoration:underline;white-space:nowrap">Modifier dans l’administration →</a><?php endif; ?>
  </div>
</div>
<?php endif; ?>
<div class="wrap prose"><div class="page-h"><h1><?= htmlspecialchars(($p['h1'] ?? '') ?: $p['title']) ?></h1></div>
<div class="article-body"><?= $p['body'] ?></div>
<?php
require_once TEMPLATES_PATH.'/related-content.php';
$pgLinks = pvs_links_for_cms_page($slug, pvs_current_lang());
pvs_render_entity_related_blocks($pgLinks['service_keys'], $pgLinks['related_articles'], $services, $slugs, $tarifs, true, $pgLinks['examples']);
?>
</div>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
