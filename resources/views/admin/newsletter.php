<?php
// Administration — Newsletter. Vue : variables fournies par App\Admin\Screen\NewsletterScreen.
head('Newsletter', 'newsletter');
if ($err) echo '<p class="fl err">'.h($err).'</p>'; ?>
<div class="stats">
<div class="card"><b><?= $n['all'] ?></b>inscriptions</div><div class="card"><b><?= $n['confirmed'] ?></b>confirmés</div>
<div class="card"><b><?= $n['pending'] ?></b>en attente</div><div class="card"><b><?= $n['unsubscribed'] ?></b>désinscrits</div></div>
<div class="card">
<form method="get" class="bar" style="margin:0 0 1rem"><input name="q" value="<?= h($q) ?>" placeholder="Rechercher une adresse…" style="flex:1;min-width:200px">
<select name="s" style="width:auto"><option value="">Tous les statuts</option><?php foreach ($labels as $k => $l): ?><option value="<?= h($k) ?>"<?= $f === $k ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select>
<button class="btn alt">Filtrer</button><a class="btn" href="/admin/newsletter.php?export=1">Exporter les confirmés (CSV)</a></form>
<p class="mut">Seules les adresses « Confirmé » ont donné leur accord par e-mail (double consentement) : ce sont les seules à utiliser pour un envoi. Les inscriptions « En attente » non confirmées sont supprimées automatiquement après 7 jours. 500 lignes maximum affichées.</p>
<table><tr><th>Adresse</th><th>Statut</th><th>Inscrit le</th><th>Source</th><th></th></tr>
<?php foreach ($rows as $r): ?><tr><td><?= h($r['email']) ?></td><td><span class="tag"><?= h($labels[$r['status']] ?? $r['status']) ?></span></td><td class="mut"><?= h($r['created_at']) ?></td><td class="mut"><?= h($r['source']) ?></td>
<td class="bar" style="margin:0;border:0"><?php if ($r['status'] !== 'unsubscribed'): ?><form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="op" value="unsub"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn alt sm">Désinscrire</button></form><?php endif; ?>
<form method="post" onsubmit="return confirm('Supprimer définitivement cette adresse ?')"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn red sm">Supprimer</button></form></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="5" class="mut">Aucun abonné pour le moment.</td></tr><?php endif; ?></table></div>
<?php foot();
