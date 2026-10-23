<?php
require dirname(__DIR__, 2).'/src/Admin/lib.php'; need_login();
$today = date('Y-m-d'); $all = blog_all(); $n = ['pub'=>0, 'prog'=>0, 'brou'=>0];
foreach ($all as $a) { if (!empty($a['draft'])) $n['brou']++; elseif ($a['date'] > $today) $n['prog']++; else $n['pub']++; }
$recent = $all; uasort($recent, fn($x, $y) => strcmp($y['date'], $x['date'])); $recent = array_slice($recent, 0, 5, true);
head('Tableau de bord', 'index'); ?>
<?php if (is_file(ROOT.'/diagnostic.php')): ?><p class="fl err"><strong>À faire :</strong> le fichier <code>diagnostic.php</code> est présent sur le serveur et affiche des informations techniques à tout le monde. Supprimez-le.</p><?php endif; ?>
<div class="stats">
<div class="card"><b><?= $n['pub'] ?></b>articles publiés</div><div class="card"><b><?= $n['prog'] ?></b>programmés</div>
<div class="card"><b><?= $n['brou'] ?></b>brouillons ou masqués</div><div class="card"><b><?= count(cms_pages(true)) ?></b>pages ajoutées</div></div>
<div class="bar" style="margin:0 0 1.2rem"><a class="btn" href="/admin/articles.php?new=1">+ Nouvel article</a><a class="btn" href="/admin/pages.php?new=1">+ Nouvelle page</a><a class="btn alt" href="/admin/settings.php">Modifier les coordonnées</a></div>
<div class="card"><h2>Derniers articles</h2><table><?php foreach ($recent as $a): ?>
<tr><td><a href="/admin/articles.php?a=<?= h($a['slug']) ?>"><?= h($a['h1']) ?></a></td><td class="mut"><?= blog_date($a['date']) ?></td></tr><?php endforeach; ?>
<?php if (!$recent): ?><tr><td class="mut">Aucun article.</td></tr><?php endif; ?></table></div>
<?php foot();
