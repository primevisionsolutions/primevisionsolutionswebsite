<?php
declare(strict_types=1);

require dirname(__DIR__, 2).'/src/Admin/lib.php';
need_login();

$all      = pvs_authors_all();
$today    = date('Y-m-d');
$photoDir = PUBLIC_PATH.'/assets/img/team';
$errs     = [];

function tm_rm_photo(string $f, string $dir): void {
  if (!pvs_author_photo_ok($f)) return;
  @unlink("$dir/$f");
  $webp = (string)preg_replace('/\.(?:png|jpe?g)$/i', '.webp', $f);
  if ($webp !== $f && pvs_author_photo_ok($webp)) @unlink("$dir/$webp");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) {
    flash('Session expirée : réessayez.', 'err');
    go('/admin/equipe.php');
  }
  $op = p('op');

  if ($op === 'toggle_global') {
    $show = !empty($_POST['show_authors']);
    if (pvs_save_trust_settings(['show_authors' => $show])) {
      flash($show ? 'Affichage public des auteurs et de la section « L’équipe » activé.' : 'Affichage public des auteurs désactivé (mode Organisation actif).');
      go('/admin/equipe.php');
    }
    $errs[] = 'Impossible d’enregistrer l’interrupteur global.';
  }

  if ($op === 'delete') {
    $s = pvs_author_clean_slug(p('slug'));
    if ($s !== '' && isset($all[$s])) {
      tm_rm_photo((string)($all[$s]['photo'] ?? ''), $photoDir);
      unset($all[$s]);
      pvs_authors_save_all($all);
      flash('Fiche membre supprimée.');
      go('/admin/equipe.php');
    }
  }

  if ($op === 'save') {
    $isNew = p('is_new') === '1';
    $name  = pvs_clean_plain_text(p('name'), false, 100);
    $s     = pvs_author_clean_slug(p('slug') !== '' ? p('slug') : blog_slug($name));
    $old   = (!$isNew && isset($all[$s])) ? $all[$s] : [];

    $linkedin = trim(p('linkedin'));
    if ($linkedin !== '' && !preg_match('#^https://(?:[a-z]{2,3}\.)?linkedin\.com/#i', $linkedin)) {
      $errs[] = 'Le lien LinkedIn doit commencer par https://www.linkedin.com/…';
    }
    if ($name === '') $errs[] = 'Le nom du membre est obligatoire.';
    if ($s === '') $errs[] = 'Adresse invalide : lettres minuscules, chiffres et tirets uniquement.';
    elseif ($isNew && isset($all[$s])) $errs[] = 'Une fiche utilise déjà cette adresse.';

    $metaTitle = pvs_clean_plain_text(p('meta_title'), false, 60);
    $photo     = (string)($old['photo'] ?? '');

    $up = $_FILES['photo'] ?? null;
    if (!$errs && $up && is_scalar($up['error']) && (int)$up['error'] === UPLOAD_ERR_OK) {
      $ext = Security::validateUploadedImage((string)$up['tmp_name'], (int)$up['size'], 3 * 1024 * 1024);
      if (!$ext) {
        $errs[] = 'Photo refusée : JPG, PNG ou WebP valide (3 Mo maximum).';
      } else {
        if (!is_dir($photoDir)) @mkdir($photoDir, 0755, true);
        $newPhoto = 'tm-'.$s.'-'.bin2hex(random_bytes(4)).'.'.$ext;
        if (move_uploaded_file((string)$up['tmp_name'], "$photoDir/$newPhoto")) {
          if ($photo !== '') tm_rm_photo($photo, $photoDir);
          pvs_optimize_image("$photoDir/$newPhoto", 640, true, true, false);
          $photo = $newPhoto;
        } else {
          $errs[] = 'Impossible d’enregistrer la photo dans public/assets/img/team/.';
        }
      }
    } elseif (!$errs && !empty($_POST['rmphoto']) && $photo !== '') {
      tm_rm_photo($photo, $photoDir);
      $photo = '';
    }

    $rec = [
      'slug'         => $s,
      'name'         => $name,
      'role'         => pvs_clean_plain_text(p('role'), false, 120),
      'role_en'      => pvs_clean_plain_text(p('role_en'), false, 120),
      'role_it'      => pvs_clean_plain_text(p('role_it'), false, 120),
      'bio'          => pvs_clean_plain_text(p('bio'), true, 800),
      'bio_en'       => pvs_clean_plain_text(p('bio_en'), true, 800),
      'bio_it'       => pvs_clean_plain_text(p('bio_it'), true, 800),
      'photo'        => $photo,
      'linkedin'     => $linkedin,
      'expertise'    => p('expertise'),
      'expertise_en' => p('expertise_en'),
      'expertise_it' => p('expertise_it'),
      'meta_title'   => $metaTitle,
      'is_published' => p('status') === 'published',
      'sort_order'   => (int)($_POST['sort_order'] ?? ($old['sort_order'] ?? 100)),
      'created_at'   => (string)($old['created_at'] ?? $today),
      'updated_at'   => $today,
    ];

    if (!$errs) {
      $norm = pvs_author_normalize($rec);
      if ($norm !== null) {
        $all[$s] = $norm;
        if (pvs_authors_save_all($all)) {
          flash('Fiche auteur / membre enregistrée.');
          go('/admin/equipe.php?a='.urlencode($s));
        }
      }
      $errs[] = 'Impossible d’enregistrer la fiche en base.';
    }
    $form = pvs_author_normalize($rec + ['slug' => $s ?: 'temp', 'name' => $name ?: 'Membre']) ?? $rec;
    $form['slug'] = $s;
    $form['name'] = $name;
    $form['_new'] = $isNew;
  }
}

$slug = pvs_author_clean_slug((string)($_GET['a'] ?? ''));
$cur  = null;
if (isset($form)) {
  $cur = $form;
} elseif (isset($_GET['new'])) {
  $cur = [
    'slug' => '', 'name' => '', 'role' => '', 'role_en' => '', 'role_it' => '',
    'bio' => '', 'bio_en' => '', 'bio_it' => '', 'photo' => '', 'linkedin' => '',
    'expertise' => [], 'expertise_en' => [], 'expertise_it' => [],
    'meta_title' => '', 'is_published' => false, 'sort_order' => 100, '_new' => true,
  ];
} elseif ($slug !== '' && isset($all[$slug])) {
  $cur = $all[$slug];
}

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
