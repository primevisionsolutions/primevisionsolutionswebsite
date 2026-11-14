<?php
// Administration — Équipe et auteurs. Vue : variables fournies par App\Admin\Screen\EquipeScreen.
if ($cur !== null):
  $isNew  = !empty($cur['_new']);
  $pvHref = !$isNew && $cur['slug'] !== '' ? '/equipe/'.$cur['slug'].'?preview='.pvs_preview_token('author', (string)$cur['slug']) : '';
  $phUrl  = pvs_author_photo_url((string)($cur['photo'] ?? ''));
  head($isNew ? 'Nouveau membre / auteur' : 'Modifier le membre / auteur', 'equipe');
?>
<?php foreach ($errs as $e): ?><p class="fl err" role="alert"><?= aico('alert') ?><span><?= h($e) ?></span></p><?php endforeach; ?>

<form method="post" enctype="multipart/form-data" class="card">
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <input type="hidden" name="op" value="save">
  <input type="hidden" name="is_new" value="<?= $isNew ? 1 : 0 ?>">

  <div class="row">
    <div>
      <label>Nom complet *
        <input name="name" value="<?= h((string)$cur['name']) ?>" maxlength="100" required placeholder="Ex. Prénom Nom">
      </label>
    </div>
    <div>
      <label>Adresse de la page auteur <small>/equipe/…</small>
        <input name="slug" value="<?= h((string)$cur['slug']) ?>"<?= $isNew ? '' : ' readonly' ?> placeholder="prenom-nom">
      </label>
    </div>
  </div>

  <div class="row">
    <div>
      <label>Statut de publication de la fiche
        <select name="status">
          <option value="draft"<?= empty($cur['is_published']) ? ' selected' : '' ?>>Brouillon / non publiée (404 public)</option>
          <option value="published"<?= !empty($cur['is_published']) ? ' selected' : '' ?>>Publiée (visible si l’interrupteur global est actif)</option>
        </select>
      </label>
    </div>
    <div>
      <label>Ordre d’affichage sur /about
        <input type="number" name="sort_order" value="<?= (int)($cur['sort_order'] ?? 100) ?>" min="1" max="999">
      </label>
    </div>
  </div>

  <div class="row">
    <div>
      <label>Rôle / fonction (FR)
        <input name="role" value="<?= h((string)($cur['role'] ?? '')) ?>" maxlength="120" placeholder="Ex. Architecte logiciel, Chef de projet…">
      </label>
    </div>
    <div>
      <label>Profil LinkedIn <small>facultatif, https://www.linkedin.com/in/…</small>
        <input name="linkedin" value="<?= h((string)($cur['linkedin'] ?? '')) ?>" placeholder="https://www.linkedin.com/in/...">
      </label>
    </div>
  </div>

  <label>Biographie courte (FR) <small>utilisée sur /equipe/{slug}, /about et au bas des articles</small>
    <textarea name="bio" rows="3" maxlength="800"><?= h((string)($cur['bio'] ?? '')) ?></textarea>
  </label>

  <label>Domaines d’expertise (FR) <small>séparés par des virgules</small>
    <input name="expertise" value="<?= h(implode(', ', (array)($cur['expertise'] ?? []))) ?>" placeholder="Ex. Architecture Symfony, SEO technique, Applications mobiles">
  </label>

  <label>Meta title personnalisé <small>facultatif, 60 caractères maximum</small>
    <input name="meta_title" value="<?= h((string)($cur['meta_title'] ?? '')) ?>" maxlength="60" placeholder="<?= h(pvs_author_seo_title(array_merge($cur, ['meta_title' => '']))) ?>">
  </label>

  <details style="margin:1rem 0;padding:.75rem 1rem;border:1px solid var(--line);border-radius:10px">
    <summary style="cursor:pointer;font-weight:600">Traductions facultatives (EN / IT)</summary>
    <div class="row" style="margin-top:.75rem">
      <div><label>Rôle (EN)<input name="role_en" value="<?= h((string)($cur['role_en'] ?? '')) ?>" maxlength="120"></label></div>
      <div><label>Rôle (IT)<input name="role_it" value="<?= h((string)($cur['role_it'] ?? '')) ?>" maxlength="120"></label></div>
    </div>
    <label>Biographie courte (EN)<textarea name="bio_en" rows="2" maxlength="800"><?= h((string)($cur['bio_en'] ?? '')) ?></textarea></label>
    <label>Biographie courte (IT)<textarea name="bio_it" rows="2" maxlength="800"><?= h((string)($cur['bio_it'] ?? '')) ?></textarea></label>
    <div class="row">
      <div><label>Expertises (EN)<input name="expertise_en" value="<?= h(implode(', ', (array)($cur['expertise_en'] ?? []))) ?>"></label></div>
      <div><label>Expertises (IT)<input name="expertise_it" value="<?= h(implode(', ', (array)($cur['expertise_it'] ?? []))) ?>"></label></div>
    </div>
  </details>

  <label>Photo de profil <small>facultatif, JPG, PNG ou WebP, 3 Mo max (convertie en WebP)</small></label>
  <?php if ($phUrl !== ''): ?>
    <div style="display:flex;align-items:center;gap:1rem;margin:.4rem 0">
      <img src="<?= h($phUrl) ?>" alt="" style="width:64px;height:64px;border-radius:50%;object-fit:cover">
      <label style="margin:0"><input type="checkbox" name="rmphoto" value="1">Retirer la photo</label>
    </div>
  <?php endif; ?>
  <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">

  <div class="bar">
    <button class="btn"><?= aico('check') ?>Enregistrer</button>
    <a class="btn alt" href="/admin/equipe.php">Retour à la liste</a>
    <?php if (!$isNew && !empty($cur['is_published']) && pvs_authors_enabled()): ?>
      <a class="btn alt" href="/equipe/<?= h((string)$cur['slug']) ?>" target="_blank" rel="noopener"><?= aico('ext') ?>Voir sur le site ↗</a>
    <?php elseif (!$isNew && $pvHref !== ''): ?>
      <a class="btn alt" href="<?= h($pvHref) ?>" target="_blank" rel="noopener"><?= aico('ext') ?>Prévisualiser (privé) ↗</a>
    <?php endif; ?>
  </div>
</form>

<?php if (!$isNew): ?>
<form method="post" class="card" onsubmit="return confirm('Supprimer cette fiche auteur / membre ?')">
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <input type="hidden" name="op" value="delete">
  <input type="hidden" name="slug" value="<?= h((string)$cur['slug']) ?>">
  <button class="btn red sm"><?= aico('trash') ?>Supprimer cette fiche</button>
</form>
<?php endif;
foot();
exit;
endif;

$trust = pvs_trust_settings();
head('Équipe & auteurs (EEAT)', 'equipe', 'Gérez les membres réels de l’équipe, leurs fiches /equipe/{slug} et la signature des articles de blog.');
?>
<?php foreach ($errs as $e): ?><p class="fl err" role="alert"><?= aico('alert') ?><span><?= h($e) ?></span></p><?php endforeach; ?>

<form method="post" class="card">
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <input type="hidden" name="op" value="toggle_global">
  <div class="ch" style="flex-wrap:wrap;gap:.75rem">
    <div>
      <h2>Interrupteur global « Afficher les auteurs »</h2>
      <p class="mut" style="margin:.2rem 0 0">Désactivé par défaut tant que les vraies fiches de l’équipe n’ont pas été renseignées. Lorsqu’il est désactivé, les articles restent signés par l’organisation, la section « L’équipe » de /about reste masquée et toutes les URLs <code>/equipe/{slug}</code> renvoient 404 (absentes du sitemap).</p>
    </div>
    <span class="tag <?= !empty($trust['show_authors']) ? 't-ok' : 't-warn' ?>"><?= !empty($trust['show_authors']) ? 'Activé' : 'Désactivé par défaut' ?></span>
  </div>
  <label style="display:flex;align-items:center;gap:.6rem;margin-top:.85rem;cursor:pointer">
    <input type="checkbox" name="show_authors" value="1"<?= !empty($trust['show_authors']) ? ' checked' : '' ?>>
    <span>Activer l’affichage public des auteurs, des pages <code>/equipe/{slug}</code> et de la section « L’équipe » sur <code>/about</code></span>
  </label>
  <div class="bar">
    <button class="btn sm"><?= aico('check') ?>Enregistrer le réglage global</button>
    <a class="btn alt sm" href="/admin/equipe.php?new=1">+ Ajouter un membre réel de l’équipe</a>
  </div>
</form>

<div class="card">
  <div class="ch">
    <h2>Membres enregistrés (<?= count($all) ?>)</h2>
    <a class="btn sm" href="/admin/equipe.php?new=1">+ Nouveau membre</a>
  </div>
  <?php if (!$all): ?>
    <p class="mut" style="margin:0">Aucun membre enregistré (aucun profil fictif n’est pré-créé). Ajoutez les membres réels de l’équipe puis activez l’interrupteur ci-dessus lorsque vous êtes prêt.</p>
  <?php else: ?>
    <table>
      <thead><tr><th>Nom</th><th>Rôle</th><th>URL</th><th>Statut</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($all as $a): ?>
        <tr>
          <td><strong><?= h($a['name']) ?></strong></td>
          <td><?= h($a['role'] ?: '—') ?></td>
          <td><code>/equipe/<?= h($a['slug']) ?></code></td>
          <td><span class="tag <?= !empty($a['is_published']) ? 't-ok' : 't-warn' ?>"><?= !empty($a['is_published']) ? 'Publiée' : 'Brouillon' ?></span></td>
          <td style="text-align:right"><a class="btn alt sm" href="/admin/equipe.php?a=<?= urlencode($a['slug']) ?>">Modifier</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php foot();
