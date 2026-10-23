<?php
// Page créée depuis /admin, affichée à /<slug> (voir .htaccess). Contenu : data/pages/<slug>.json
require_once __DIR__.'/includes/config.php';
$slug = (string)($_GET['p'] ?? '');
$all = cms_pages();
if (!preg_match('/^[a-z0-9-]+$/', $slug) || !isset($all[$slug])) { require __DIR__.'/404.php'; exit; }
$p = $all[$slug];
$page = 'p-'.$slug; $canonicalPath = '/'.$slug;
$title = $p['title']; $desc = $p['desc'] ?? '';
$crumbTrail = [[($p['nav'] ?? '') ?: $p['title'], 'https://primevisionsolutions.fr/'.$slug]];
include __DIR__.'/includes/header.php'; ?>
<div class="wrap prose"><div class="page-h"><h1><?= htmlspecialchars(($p['h1'] ?? '') ?: $p['title']) ?></h1></div>
<div class="article-body"><?= $p['body'] ?></div></div>
<?php include __DIR__.'/includes/footer.php'; ?>
