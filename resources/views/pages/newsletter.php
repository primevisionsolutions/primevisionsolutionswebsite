<?php
// Page /newsletter (présentation). Logique : App\Newsletter\NewsletterController.
// Variables : $h1, $lead, $state ([bool, message] ou null), $showForm, $nlLang.
require_once SRC_PATH.'/Cms/newsletter.php';
$page = 'newsletter';
$title = t('nl.seo.title', 'Newsletter | Prime Vision');
$desc = t('nl.seo.desc', 'Inscrivez-vous à la newsletter de Prime Vision Solutions : conseils web, e-commerce et IA pour TPE et PME.');
$crumbTrail = [['Newsletter', 'https://primevisionsolutions.fr/newsletter']];
include TEMPLATES_PATH.'/header.php'; ?>
<section class="band dark center" style="padding-bottom:3.5rem"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
<div class="wrap" style="position:relative"><h1 class="post-h1" data-r><?= e($h1) ?></h1><?php if ($lead !== ''): ?><p class="lead" data-r style="--i:1"><?= e($lead) ?></p><?php endif; ?></div></section>

<section class="band"><div class="wrap nl-page">
  <?php if ($state): ?><p class="notice<?= $state[0] ? '' : ' err' ?>" role="status"><?= e($state[1]) ?></p><?php endif; ?>
  <?php if ($showForm): ?><?= nl_form('page', 'page') ?><?php endif; ?>
  <div class="actions"><a class="btn<?= $showForm ? ' alt' : '' ?>" href="/blog"><?= e(match ($nlLang) { 'en' => 'Browse the blog', 'it' => 'Leggi il blog', default => 'Lire le blog' }) ?></a><a class="btn alt" href="/"><?= e(t('e404.home', 'Retour à l’accueil')) ?></a></div>
</div></section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
