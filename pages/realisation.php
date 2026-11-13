<?php
// Détail d'une réalisation : /realisations/<slug>. Un champ vide n'est pas affiché.
$slug = (string)($_GET['r'] ?? '');
$all = real_public();
if (!isset($all[$slug])) { http_response_code(404); require __DIR__.'/404.php'; exit; }
$r = $all[$slug]; $siteUrl = 'https://primevisionsolutions.fr';
$v = fn(string $k): string => trim((string)($r[$k] ?? ''));
$svcName = (string)($services[$r['service']][0] ?? '');
$results = array_values(array_filter(array_map('trim', (array)$r['results']), fn($x) => $x !== ''));
$tech    = array_values(array_filter(array_map('trim', (array)$r['tech']), fn($x) => $x !== ''));
$page = 'realisations'; $webType = 'WebPage'; $canonicalPath = '/realisations/'.$slug;
$curLang = pvs_current_lang();
$canonical = pvs_canonical_for_lang($siteUrl.$canonicalPath, $curLang);
HttpCache::hintLastModified((string)($r['updated_at'] ?? ''), (string)($r['_updated_at'] ?? ''), (string)($r['date'] ?? ''));
// Titre Google (≤ 60 caractères sans couper un mot en fallback) + og:title & twitter:title synchronisés via templates/header.php.
$title = real_seo_title($r, $curLang);
$desc  = real_seo_desc($r, $svcName);
$crumbTrail = [[t('nav.portfolio'), $siteUrl.'/realisations'], [$r['title'], $siteUrl.$canonicalPath]];
$imgs = array_values(array_filter(array_merge([$v('cover')], (array)$r['gallery']), fn($f) => $f !== '' && real_img_ok($f) && is_file(PUBLIC_PATH.real_img_url($f))));
if ($imgs) {
  $ogMeta        = real_og_image_meta($imgs[0]);
  $ogImage       = $siteUrl.$ogMeta['url'];
  $ogImageType   = $ogMeta['mime'];
  $ogImageWidth  = $ogMeta['width'];
  $ogImageHeight = $ogMeta['height'];
  $ogImageAlt    = real_img_alt($r, $imgs[0], 1, $curLang);
  $firstOrigUrl  = real_img_url($imgs[0]);
  $firstWebp     = preg_replace('/\.(?:png|jpe?g)$/i', '.webp', $firstOrigUrl);
  if ($firstWebp && $firstWebp !== $firstOrigUrl && is_file(PUBLIC_PATH.$firstWebp)) {
    $preloadWebp = $firstWebp;
  }
}
$logoImg = real_img($v('logo'), 'Logo '.($v('client') !== '' ? $v('client') : $r['title']), '', true);
$extraSchema = ['@type'=>'CreativeWork','@id'=>$canonical.'#work','name'=>$r['title'],'description'=>$desc,'url'=>$canonical,'inLanguage'=>pvs_bcp47_lang($curLang),
  'creator'=>['@id'=>$siteUrl.'/#organization'],'about'=>$svcName,'datePublished'=>$r['date']]
  + ($imgs ? ['image'=>$ogImage] : []);
$isProto = real_is_prototype($r);
$protoLabel = t('rzp.proto_badge', 'Prototype');
$trustRz = pvs_trust_settings();
// Fiche « Le projet en bref » : seules les lignes renseignées sont affichées.
$rows = [];
if ($isProto) {
  $rows[] = [match ($curLang) { 'en' => 'Type', 'it' => 'Tipologia', default => 'Type' }, '<span class="rz-proto-inline">'.e($protoLabel).'</span>'];
} elseif ($v('client') !== '') {
  $rows[] = [t('rzd.client'), e($v('client'))];
}
if ($v('sector') !== '') $rows[] = [t('rzd.sector'), e($v('sector'))];
$rows[] = [t('rzd.svc_lbl'), '<a href="/'.e($slugs[$r['service']] ?? 'services').'">'.e($svcName).'</a>'];
if ($v('year') !== '')     $rows[] = [t('rzd.year'), e($v('year'))];
if ($v('duration') !== '') $rows[] = [t('rzd.duration'), e($v('duration'))];
if ($tech) $rows[] = [t('rzp.tech_h'), '<ul class="rz-tech">'.implode('', array_map(fn($t) => '<li>'.e($t).'</li>', $tech)).'</ul>'];
$related = array_values(array_slice(array_filter($all, fn($x) => $x['service'] === $r['service'] && $x['slug'] !== $slug), 0, 3));
include TEMPLATES_PATH.'/header.php'; ?>
<section class="band dark center" style="padding-bottom:3.5rem"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
<div class="wrap" style="position:relative"><p class="post-meta center-meta" data-r><a class="post-cat" href="/realisations#<?= e($r['service']) ?>"><?= e($svcName) ?></a><?php if ($isProto): ?><span class="rz-proto-tag"><?= e($protoLabel) ?></span><?php elseif ($v('client') !== ''): ?><span><?= e($v('client')) ?></span><?php endif; ?><?php if ($v('year') !== ''): ?><span><?= e($v('year')) ?></span><?php endif; ?></p>
<h1 class="post-h1" data-r style="--i:1"><?= e($r['title']) ?></h1>
<?php if ($isProto && !empty($trustRz['show_prototype_notice'])): ?>
<div class="rz-proto-notice" role="note" data-r style="--i:1.5">
  <?= icon('shield') ?>
  <p><?= e(t('rzd.proto_notice', "Projet de démonstration conçu par notre équipe pour illustrer notre savoir-faire. Il ne s'agit pas d'une réalisation pour un client réel.")) ?></p>
</div>
<?php endif; ?>
<?php if ($v('summary') !== ''): ?><p class="lead" data-r style="--i:2"><?= e($v('summary')) ?></p><?php endif; ?></div></section>

<section class="band" style="padding-top:clamp(2rem,5vw,3.5rem)"><div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb" style="max-width:none"><a href="/"><?= e(t('nav.home')) ?></a> <span aria-hidden="true">/</span> <a href="/realisations"><?= e(t('nav.portfolio')) ?></a> <span aria-hidden="true">/</span> <span aria-current="page"><?= e($r['title']) ?></span></nav>
  <div class="rz-detail">
    <div class="rz-main">
      <?php if ($imgs): ?><div class="rz-gal"><?php foreach ($imgs as $i => $f):
        $lbOrigUrl = real_img_url($f);
        $lbWebp    = preg_replace('/\.(?:png|jpe?g)$/i', '.webp', $lbOrigUrl);
        $hasLbWebp = ($lbWebp && $lbWebp !== $lbOrigUrl && is_file(PUBLIC_PATH.$lbWebp));
        $imgAltTxt = real_img_alt($r, $f, $i + 1, $curLang);
      ?>
        <a class="rz-fig" href="<?= e($lbOrigUrl) ?>"<?= $hasLbWebp ? ' data-webp="'.e($lbWebp).'"' : '' ?> data-lb data-alt="<?= e($imgAltTxt) ?>" data-r style="--i:<?= $i % 2 ?>"><?= real_img($f, $imgAltTxt, '', $i > 0) ?><span class="sr"><?= e($imgAltTxt) ?></span></a>
      <?php endforeach; ?></div><?php endif; ?>
      <?php $cleanBody = real_body_with_webp(pvs_strip_markdown_fences((string)$r['body'])); ?>
      <?php if (trim(strip_tags($cleanBody, '<img>')) !== ''): ?><div class="article-body rz-text" data-r><?= $cleanBody ?></div><?php endif; ?>
      <?php if ($results): ?><h2 data-r><?= e(t('rzd.res_h2')) ?></h2><ul class="rz-results"><?php foreach ($results as $i => $x): ?><li data-r style="--i:<?= $i % 3 ?>"><?= e($x) ?></li><?php endforeach; ?></ul><?php endif; ?>
    </div>
    <aside class="rz-info" data-r aria-label="<?= e(t('rzd.info_h2')) ?>">
      <?php if ($logoImg): ?><div class="rz-logo-box"><?= $logoImg ?></div><?php endif; ?>
      <h2><?= e(t('rzd.info_h2')) ?></h2>
      <dl><?php foreach ($rows as [$label, $val]): ?><dt><?= e($label) ?></dt><dd><?= $val ?></dd><?php endforeach; ?></dl>
      <?php if ($v('url') !== ''): ?><a class="btn alt" href="<?= e($v('url')) ?>" target="_blank" rel="noopener noreferrer"><?= e(t('rzd.visit')) ?></a><?php endif; ?>
      <a class="btn" href="/contact?service=<?= e($r['service']) ?>"><?= e(t('rzp.side_h2')) ?></a>
    </aside>
  </div>
</div></section>

<?php
require_once TEMPLATES_PATH.'/related-content.php';
$rzRelLinks = pvs_links_for_realisation($slug, (string)($r['service'] ?? ''), $curLang);
pvs_render_entity_related_blocks($rzRelLinks['service_keys'], $rzRelLinks['related_articles'], $services, $slugs, $tarifs, false);
?>

<?php if ($related): ?><section class="psec"><div class="wrap"><h2 data-r><?= e(t('rzd.rel_h2')) ?></h2>
  <div class="rz-grid"><?php foreach ($related as $i => $x) echo real_card($x, $services, $i); ?></div></div></section><?php endif; ?>
<p class="back" style="max-width:1120px;width:min(1120px,100% - 2.5rem);margin:0 auto 3rem"><a href="/realisations">← <?= e(t('rzd.all_btn')) ?></a></p>

<?php if ($imgs): ?>
<dialog class="rz-lb" aria-label="<?= match ($curLang) { 'en' => 'Image viewer', 'it' => 'Visualizzatore immagini', default => 'Visionneuse d’images' } ?>"><button type="button" class="rz-lb-x" data-lb-close aria-label="<?= match ($curLang) { 'en' => 'Close', 'it' => 'Chiudi', default => 'Fermer' } ?>">×</button><button type="button" class="rz-lb-nav prev" data-lb-prev aria-label="<?= match ($curLang) { 'en' => 'Previous image', 'it' => 'Immagine precedente', default => 'Image précédente' } ?>">←</button><?= real_img($imgs[0], real_img_alt($r, $imgs[0], 1, $curLang), 'rz-lb-img', true) ?><button type="button" class="rz-lb-nav next" data-lb-next aria-label="<?= match ($curLang) { 'en' => 'Next image', 'it' => 'Immagine successiva', default => 'Image suivante' } ?>">→</button><span class="rz-lb-n" aria-live="polite"></span></dialog>
<?php endif; ?>
<?php include TEMPLATES_PATH.'/footer.php'; ?>