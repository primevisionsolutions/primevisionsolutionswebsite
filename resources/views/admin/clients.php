<?php
// Administration — Logos clients. Vue : variables fournies par App\Admin\Screen\ClientsScreen.
if ($cur): $isNew = !empty($cur['_new']); head($isNew ? 'Nouveau client' : 'Modifier le client', 'clients'); ?>
<?php foreach ($errs as $e): ?><p class="fl err" role="alert"><?= h($e) ?></p><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" class="card"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="op" value="save"><input type="hidden" name="is_new" value="<?= $isNew ? 1 : 0 ?>"><input type="hidden" name="id" value="<?= h($cur['id']) ?>">
<label>Nom du client <small>lu par les lecteurs d’écran</small><input name="name" value="<?= h($cur['name']) ?>" maxlength="60" required></label>
<label>Lien vers son site <small>facultatif, https://…</small><input name="url" value="<?= h($cur['url']) ?>" placeholder="https://"></label>
<label>Logo <small>JPG, PNG ou WebP, 2 Mo maximum, de préférence sur fond transparent ou blanc</small></label>
<?php if (!empty($cur['logo']) && is_file($dir.'/'.$cur['logo'])): ?><img class="lg" src="/assets/img/clients/<?= h($cur['logo']) ?>" alt=""><br><?php endif; ?>
<input type="file" name="logo" accept="image/jpeg,image/png,image/webp"<?= $isNew ? ' required' : '' ?>>
<div class="bar"><button class="btn">Enregistrer</button><a class="btn alt" href="/admin/clients.php">Annuler</a></div></form>
<?php foot(); exit; endif;

head('Logos clients', 'clients');
?>
<?php foreach ($errs as $e): ?><p class="fl err" role="alert"><?= h($e) ?></p><?php endforeach; ?>

<form method="post" class="card">
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <input type="hidden" name="op" value="toggles">
  <div class="ch"><h2>Affichage sur la page d’accueil</h2></div>
  <p class="mut">Lorsqu’une section est désactivée, aucun code HTML correspondant n’est généré sur la page d’accueil. Les logos et textes enregistrés restent intégralement conservés.</p>
  <label style="display:flex;align-items:center;gap:.6rem;margin:.65rem 0">
    <input type="checkbox" name="show_reassurance" value="1"<?= $trust['show_reassurance'] ? ' checked' : '' ?>>
    <span><b>Afficher le « Bandeau de réassurance »</b> (technologies, SIRET &amp; bureaux) <span class="tag <?= $trust['show_reassurance'] ? 't-ok' : 't-warn' ?>"><?= $trust['show_reassurance'] ? 'Activé' : 'Désactivé' ?></span></span>
  </label>
  <label style="display:flex;align-items:center;gap:.6rem;margin:.65rem 0">
    <input type="checkbox" name="show_clients" value="1"<?= $trust['show_clients'] ? ' checked' : '' ?>>
    <span><b>Afficher la section « Ils nous font confiance »</b> <span class="tag <?= $trust['show_clients'] ? 't-ok' : 't-warn' ?>"><?= $trust['show_clients'] ? 'Activée' : 'Désactivée' ?></span></span>
  </label>
  <div class="bar"><button class="btn" type="submit">Enregistrer l’affichage</button></div>
</form>

<form method="post" class="card">
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <input type="hidden" name="op" value="reassurance_texts">
  <div class="ch"><h2>Contenu du Bandeau de réassurance (FR / EN / IT)</h2></div>
  <p class="mut">Séparez les blocs par <code>—</code> (tiret cadratin entouré d’espaces) pour un affichage structuré en colonnes. Videz un champ pour revenir au texte par défaut.</p>
  <label>Français (FR)<input name="reassure_fr" maxlength="360" value="<?= h(pvs_reassurance_text('fr')) ?>"></label>
  <label>Anglais (EN)<input name="reassure_en" maxlength="360" value="<?= h(pvs_reassurance_text('en')) ?>"></label>
  <label>Italien (IT)<input name="reassure_it" maxlength="360" value="<?= h(pvs_reassurance_text('it')) ?>"></label>
  <div class="bar"><button class="btn" type="submit">Enregistrer les textes</button></div>
</form>

<form method="post" class="card"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="op" value="title"><label for="t">Titre du bloc « Ils nous font confiance » sur la page d’accueil</label>
<div class="bar" style="margin-top:.3rem"><input id="t" name="title" value="<?= h($title) ?>" maxlength="80" style="flex:1;min-width:240px"><button class="btn">Enregistrer</button></div>
<p class="mut">Par exemple « Ils nous font confiance » ou « Nos clients ». Le bloc n’apparaît que s’il y a au moins un logo.</p></form>
<div class="bar" style="margin:0 0 1rem"><a class="btn" href="/admin/clients.php?new=1">+ Ajouter un client</a>
<form method="post" style="margin:0"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="op" value="optimize"><button class="btn alt" title="Redimensionne les logos et visuels de réalisations déjà en ligne et crée leurs versions WebP">Optimiser les images existantes</button></form></div>
<div class="card"><table><tr><th>Logo</th><th>Client</th><th>Ordre</th><th></th></tr>
<?php foreach ($items as $n => $c): ?><tr><td><?php if (is_file($dir.'/'.($c['logo'] ?? ''))): ?><img class="lg" src="/assets/img/clients/<?= h($c['logo']) ?>" alt=""><?php else: ?><span class="tag">image absente</span><?php endif; ?></td>
<td><a href="/admin/clients.php?c=<?= h($c['id']) ?>"><?= h($c['name']) ?></a><?= !empty($c['url']) ? '<br><small>'.h($c['url']).'</small>' : '' ?></td>
<td><?php foreach ([-1=>['▲','Monter'], 1=>['▼','Descendre']] as $d => [$sym, $lab]): ?><form method="post" style="display:inline"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="op" value="move"><input type="hidden" name="id" value="<?= h($c['id']) ?>"><input type="hidden" name="dir" value="<?= $d ?>"><button class="btn alt sm" aria-label="<?= $lab ?>"<?= ($d < 0 && $n === 0) || ($d > 0 && $n === count($items) - 1) ? ' disabled' : '' ?>><?= $sym ?></button></form> <?php endforeach; ?></td>
<td class="bar" style="margin:0;border:0"><a class="btn alt sm" href="/admin/clients.php?c=<?= h($c['id']) ?>">Modifier</a>
<form method="post" onsubmit="return confirm('Supprimer ce client ?')"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= h($c['id']) ?>"><button class="btn red sm">Supprimer</button></form></td></tr><?php endforeach; ?>
<?php if (!$items): ?><tr><td colspan="4" class="mut">Aucun client pour l’instant.</td></tr><?php endif; ?></table></div>
<?php foot();
