<?php
declare(strict_types=1);

// Page publique d'un auteur / membre de l'équipe : /equipe/<slug> (A2 — EEAT).
// Retourne 404 si l'interrupteur global « Afficher les auteurs » est désactivé ou si la fiche n'est pas publiée.

$slug    = isset($_GET['m']) && is_scalar($_GET['m']) ? pvs_author_clean_slug((string)$_GET['m']) : '';
$curLang = pvs_current_lang();
$author  = $slug !== '' ? pvs_author_public_find($slug, $curLang) : null;
$isPreview = false;

if ($author === null) {
  require_once SRC_PATH.'/Admin/users.php';
  $allAuthors = $slug !== '' ? pvs_authors_all() : [];
  $pvToken    = (string)($_GET['preview'] ?? '');
  $canPreview = isset($allAuthors[$slug]) && (
    pvs_preview_token_ok('author', $slug, $pvToken)
    || ($pvToken !== '' && pvs_public_admin() !== null)
  );
  if (!$canPreview) {
    http_response_code(404);
    require __DIR__.'/404.php';
    return;
  }
  $author    = pvs_author_localize($allAuthors[$slug], $curLang);
  $isPreview = true;
  $noindex   = true;
  header('X-Robots-Tag: noindex, nofollow');
  header('Cache-Control: no-store, private, max-age=0');
}

$siteUrl       = 'https://primevisionsolutions.fr';
$page          = 'about';
$webType       = 'ProfilePage';
$canonicalPath = '/equipe/'.$author['slug'];
$baseCanonical = $siteUrl.$canonicalPath;
$canonical     = pvs_canonical_for_lang($baseCanonical, $curLang);
HttpCache::hintLastModified((string)($author['updated_at'] ?? ''), (string)($author['created_at'] ?? ''));
$title         = pvs_author_seo_title($author);
$desc          = $author['bio'] !== ''
  ? mb_substr($author['bio'], 0, 155, 'UTF-8')
  : ($author['name'].($author['role'] !== '' ? ', '.$author['role'] : '').' — '.SITE);

$crumbTrail = [
  [t('nav.about', 'À propos'), $siteUrl.'/about'],
  [$author['name'], $baseCanonical],
];

$personId      = $baseCanonical.'#person';
$webMainEntity = ['@id' => $personId];
$photoRel      = pvs_author_photo_url((string)($author['photo'] ?? ''));

$personSchema = [
  '@type'    => 'Person',
  '@id'      => $personId,
  'name'     => $author['name'],
  'url'      => $baseCanonical,
  'worksFor' => ['@id' => $siteUrl.'/#organization'],
];
if ($author['role'] !== '') {
  $personSchema['jobTitle'] = $author['role'];
}
if ($author['bio'] !== '') {
  $personSchema['description'] = $author['bio'];
}
if ($photoRel !== '') {
  $personSchema['image'] = $siteUrl.$photoRel;
  $ogImage    = $siteUrl.$photoRel;
  $ogImageAlt = $author['name'];
}
if ($author['linkedin'] !== '') {
  $personSchema['sameAs'] = [$author['linkedin']];
}
if (!empty($author['expertise'])) {
  $personSchema['knowsAbout'] = array_values($author['expertise']);
}
$extraSchema = $personSchema;

$authoredArticles = pvs_articles_by_author($author['slug'], $curLang);

include TEMPLATES_PATH.'/header.php';
?>
<?php if ($isPreview): ?>
<div role="status" style="background:linear-gradient(90deg,#1e3a8a,#0b5cff);color:#fff;padding:.7rem 1.25rem;font-size:.88rem;border-bottom:1px solid rgba(255,255,255,.2)">
  <div class="wrap" style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap">
    <span><strong>Aperçu privé :</strong> cette fiche membre est actuellement <strong>non publiée</strong><?= !pvs_authors_enabled() ? ' (et l’affichage global des auteurs est désactivé)' : '' ?>.</span>
    <?php if (!empty($pubAdm)): ?>
      <a href="/admin/equipe.php?a=<?= e($author['slug']) ?>" style="color:#fff;font-weight:700;text-decoration:underline;white-space:nowrap">Modifier dans l’administration →</a>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<section class="band dark center" style="padding-bottom:3.5rem">
  <span class="orb o1" data-par="-.08" aria-hidden="true"></span>
  <span class="orb o2" data-par=".06" aria-hidden="true"></span>
  <div class="wrap" style="position:relative">
    <nav class="crumbs-hero" aria-label="<?= match ($curLang) { 'en' => 'Breadcrumb', 'it' => 'Percorso di navigazione', default => 'Fil d’Ariane' } ?>" data-r>
      <a href="/"><?= e(t('nav.home', 'Accueil')) ?></a> <span aria-hidden="true">/</span>
      <a href="/about"><?= e(t('nav.about', 'À propos')) ?></a> <span aria-hidden="true">/</span>
      <span aria-current="page"><?= e($author['name']) ?></span>
    </nav>

    <div style="display:flex;justify-content:center;margin:1.25rem 0 .9rem" data-r>
      <?php if ($photoRel !== ''): ?>
        <img src="<?= e($photoRel) ?>" alt="<?= e($author['name']) ?>" width="96" height="96" style="width:96px;height:96px;border-radius:50%;object-fit:cover;border:3px solid rgba(255,255,255,.22)">
      <?php else: ?>
        <span class="pvs-author-av" style="width:88px;height:88px;font-size:1.55rem;background:rgba(255,255,255,.12);color:#fff" aria-hidden="true"><?= e(pvs_author_initials($author['name'])) ?></span>
      <?php endif; ?>
    </div>

    <h1 class="post-h1" data-r style="--i:1"><?= e($author['name']) ?></h1>
    <?php if ($author['role'] !== ''): ?>
      <p class="lead" data-r style="--i:2"><?= e($author['role']) ?></p>
    <?php endif; ?>

    <?php if ($author['linkedin'] !== ''): ?>
      <div class="actions" data-r style="--i:3">
        <a class="btn alt" href="<?= e($author['linkedin']) ?>" target="_blank" rel="noopener noreferrer me">
          <?= social_icon('linkedin') ?>
          <span><?= match ($curLang) { 'en' => 'LinkedIn profile', 'it' => 'Profilo LinkedIn', default => 'Profil LinkedIn' } ?></span>
        </a>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="band">
  <div class="wrap" style="max-width:860px">
    <?php if ($author['bio'] !== ''): ?>
      <h2 data-r><?= match ($curLang) { 'en' => 'Presentation', 'it' => 'Presentazione', default => 'Présentation' } ?></h2>
      <p style="font-size:1.05rem;line-height:1.7" data-r><?= nl2br(e($author['bio'])) ?></p>
    <?php endif; ?>

    <?php if (!empty($author['expertise'])): ?>
      <h2 style="margin-top:2rem" data-r><?= match ($curLang) { 'en' => 'Areas of expertise', 'it' => 'Ambiti di competenza', default => 'Domaines d’expertise' } ?></h2>
      <ul class="pvs-exp-tags" data-r>
        <?php foreach ($author['expertise'] as $exp): ?>
          <li><?= e($exp) ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <?php if ($authoredArticles): ?>
      <h2 style="margin-top:2.5rem" data-r><?= match ($curLang) { 'en' => 'Published & reviewed articles', 'it' => 'Articoli pubblicati e revisionati', default => 'Articles publiés et relus' } ?></h2>
      <div class="pvs-rel-grid" style="margin-top:1rem">
        <?php foreach ($authoredArticles as $idx => $art):
          $isReviewer = (($art['reviewed_by'] ?? '') === $author['slug']) && (($art['author'] ?? '') !== $author['slug']);
          $badgeTxt = $isReviewer
            ? match ($curLang) { 'en' => 'Technical review', 'it' => 'Revisione tecnica', default => 'Relecture technique' }
            : (string)($art['cat'] ?? 'Blog');
        ?>
        <article class="pvs-rel-card" data-r style="--i:<?= $idx % 3 ?>">
          <div class="pvs-rel-top">
            <span class="pvs-rel-badge"><?= e($badgeTxt) ?></span>
            <time class="pvs-rel-meta" datetime="<?= e($art['date']) ?>"><?= e(blog_date($art['date'], $curLang)) ?></time>
          </div>
          <h3><a href="/blog/<?= e($art['slug']) ?>"><?= e((string)($art['h1'] ?? $art['title'])) ?></a></h3>
          <?php if (!empty($art['desc'])): ?><p><?= e((string)$art['desc']) ?></p><?php endif; ?>
          <a class="pvs-rel-cta" href="/blog/<?= e($art['slug']) ?>"><?= match ($curLang) { 'en' => 'Read article', 'it' => 'Leggi l’articolo', default => 'Lire l’article' } ?> <span aria-hidden="true">→</span></a>
        </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <p class="back" style="margin-top:2.5rem"><a href="/about">← <?= match ($curLang) { 'en' => 'Back to About us', 'it' => 'Torna a Chi siamo', default => 'Retour à la page À propos' } ?></a></p>
  </div>
</section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
