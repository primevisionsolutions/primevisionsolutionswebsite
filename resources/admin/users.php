<?php
require dirname(__DIR__, 2).'/src/Admin/lib.php';
need_super_admin();

$me = current_admin();
$myId = (int)($me['id'] ?? 0);

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$isNew  = isset($_GET['new']) && $_GET['new'] === '1';
$errs   = [];
$formVals = ['last_name' => '', 'first_name' => '', 'email' => ''];

if ($editId > 0) {
  $editing = admin_user_find($editId);
  if ($editing === null) {
    flash('Ce compte utilisateur est introuvable.', 'err');
    go('/admin/users.php');
  }
  $formVals = [
    'last_name'  => $editing['last_name'],
    'first_name' => $editing['first_name'],
    'email'      => $editing['email'],
  ];
} else {
  $editing = null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) {
    flash('Session expirée, veuillez réessayer.', 'err');
    go('/admin/users.php');
  }
  $op = p('op');

  if ($op === 'create') {
    $isNew = true;
    $editing = null;
    $editId = 0;
    $formVals = [
      'last_name'  => p('last_name'),
      'first_name' => p('first_name'),
      'email'      => p('email'),
    ];
    $errs = admin_user_validate([
      'last_name'        => $formVals['last_name'],
      'first_name'       => $formVals['first_name'],
      'email'            => $formVals['email'],
      'password'         => (string)($_POST['password'] ?? ''),
      'password_confirm' => (string)($_POST['password_confirm'] ?? ''),
    ], null, true);

    if (!$errs) {
      admin_user_create($formVals['first_name'], $formVals['last_name'], $formVals['email'], (string)$_POST['password']);
      flash('Le compte utilisateur a été ajouté avec succès.');
      go('/admin/users.php');
    }
  } elseif ($op === 'update') {
    $targetId = (int)($_POST['id'] ?? 0);
    $editing = admin_user_find($targetId);
    if ($editing === null) {
      flash('Ce compte utilisateur n’existe plus.', 'err');
      go('/admin/users.php');
    }
    $editId = $targetId;
    $isNew = false;
    $formVals = [
      'last_name'  => p('last_name'),
      'first_name' => p('first_name'),
      'email'      => p('email'),
    ];
    $pw  = (string)($_POST['password'] ?? '');
    $pw2 = (string)($_POST['password_confirm'] ?? '');
    $errs = admin_user_validate([
      'last_name'        => $formVals['last_name'],
      'first_name'       => $formVals['first_name'],
      'email'            => $formVals['email'],
      'password'         => $pw,
      'password_confirm' => $pw2,
    ], $targetId, false);

    if (!$errs) {
      admin_user_update($targetId, $formVals['first_name'], $formVals['last_name'], $formVals['email'], $pw !== '' ? $pw : null);
      flash('Les informations du compte ont été mises à jour.');
      go('/admin/users.php');
    }
  } elseif ($op === 'delete') {
    $targetId = (int)($_POST['id'] ?? 0);
    $res = admin_user_delete($targetId, $myId);
    flash($res['msg'], $res['ok'] ? 'ok' : 'err');
    go('/admin/users.php');
  }
}

$q = trim((string)($_GET['q'] ?? ''));
$users = admin_users_all($q);
$totalUsers = admin_users_count();

$fmtDate = static function (?string $dt, bool $withTime = false): string {
  if (!$dt) return '—';
  $ts = strtotime($dt);
  if (!$ts) return h($dt);
  return date($withTime ? 'd/m/Y à H:i' : 'd/m/Y', $ts);
};

head(
  'Comptes utilisateurs',
  'users',
  'Gérez les accès au tableau de bord (ajout, modification et suppression). Aucune inscription publique n’est ouverte sur le site.'
);

foreach ($errs as $e) {
  echo '<p class="fl err">'.aico('alert').'<span>'.h($e).'</span></p>';
}
?>

<div class="stats">
  <div class="card"><?= aico('users') ?> <b><?= $totalUsers ?></b><small>Compte<?= $totalUsers > 1 ? 's' : '' ?> actif<?= $totalUsers > 1 ? 's' : '' ?> en base de données</small></div>
  <div class="card"><?= aico('user') ?> <b style="font-size:1.25rem;margin-top:.2rem"><?= h($me['full_name'] ?? '—') ?></b><small>Connecté · <?= h($me['email'] ?? '') ?></small></div>
  <div class="card"><?= aico('shield') ?> <b style="font-size:1.25rem;margin-top:.2rem">Accès privé</b><small>Création réservée aux administrateurs connectés</small></div>
</div>

<?php if ($isNew || $editing !== null): ?>
<form class="card" method="post" action="/admin/users.php<?= $editing ? '?edit='.(int)$editing['id'] : '?new=1' ?>" novalidate>
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <input type="hidden" name="op" value="<?= $editing ? 'update' : 'create' ?>">
  <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int)$editing['id'] ?>"><?php endif; ?>

  <div class="ch">
    <h2><?= $editing ? 'Modifier le compte de '.h($editing['full_name']) : 'Ajouter un nouvel utilisateur' ?></h2>
    <a href="/admin/users.php">Fermer le formulaire</a>
  </div>
  <p class="mut"><?= $editing
    ? 'Modifiez le nom, le prénom ou l’adresse e-mail. Laissez les champs de mot de passe vides pour conserver le mot de passe actuel.'
    : 'Renseignez le nom, le prénom, l’adresse e-mail et le mot de passe du nouvel utilisateur pour lui donner accès au tableau de bord.' ?></p>

  <div class="row">
    <div>
      <label for="u-ln">Nom *</label>
      <input id="u-ln" name="last_name" value="<?= h($formVals['last_name']) ?>" required maxlength="100" placeholder="Ex. : Ben Ali" autocomplete="off">
    </div>
    <div>
      <label for="u-fn">Prénom *</label>
      <input id="u-fn" name="first_name" value="<?= h($formVals['first_name']) ?>" required maxlength="100" placeholder="Ex. : Hamdi" autocomplete="off">
    </div>
  </div>

  <label for="u-em">Adresse e-mail *</label>
  <input id="u-em" type="email" name="email" value="<?= h($formVals['email']) ?>" required maxlength="190" placeholder="prenom.nom@primevisionsolutions.fr" autocomplete="off">

  <div class="row">
    <div>
      <label for="u-pw"><?= $editing ? 'Nouveau mot de passe <small>(facultatif)</small>' : 'Mot de passe * <small>(8 caractères min.)</small>' ?></label>
      <div class="pw-wrap">
        <input id="u-pw" type="password" name="password" minlength="8" <?= $editing ? '' : 'required' ?> autocomplete="new-password" placeholder="<?= $editing ? 'Laisser vide pour ne pas changer' : 'Minimum 8 caractères' ?>">
        <button type="button" class="pw-tog">Afficher</button>
      </div>
    </div>
    <div>
      <label for="u-pw2"><?= $editing ? 'Confirmer le nouveau mot de passe' : 'Confirmer le mot de passe *' ?></label>
      <div class="pw-wrap">
        <input id="u-pw2" type="password" name="password_confirm" minlength="8" <?= $editing ? '' : 'required' ?> autocomplete="new-password" placeholder="Répéter le mot de passe">
        <button type="button" class="pw-tog">Afficher</button>
      </div>
    </div>
  </div>

  <div class="bar">
    <button class="btn" type="submit"><?= aico('check') ?><span><?= $editing ? 'Enregistrer les modifications' : 'Créer le compte utilisateur' ?></span></button>
    <a class="btn alt" href="/admin/users.php">Annuler</a>
  </div>
</form>
<?php endif; ?>

<div class="card">
  <div class="ch" style="flex-wrap:wrap;margin-bottom:1rem">
    <div>
      <h2>Liste des utilisateurs (<?= count($users) ?>)</h2>
      <small>Comptes enregistrés dans la table MySQL <code>admin_users</code></small>
    </div>
    <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap">
      <form method="get" action="/admin/users.php" style="display:flex;gap:.45rem;align-items:center;margin:0">
        <input type="search" name="q" value="<?= h($q) ?>" placeholder="Rechercher nom, prénom, e-mail…" aria-label="Rechercher un utilisateur" style="width:16rem;max-width:58vw;padding:.48rem .75rem">
        <?php if ($q !== ''): ?><a class="btn alt sm" href="/admin/users.php">Réinitialiser</a><?php endif; ?>
      </form>
      <?php if (!$isNew): ?>
        <a class="btn" href="/admin/users.php?new=1"><?= aico('plus') ?><span>Ajouter un utilisateur</span></a>
      <?php endif; ?>
    </div>
  </div>

  <table data-nofilter>
    <thead>
      <tr>
        <th>Utilisateur</th>
        <th>Nom</th>
        <th>Prénom</th>
        <th>Adresse e-mail</th>
        <th>Dernière connexion</th>
        <th>Créé le</th>
        <th style="text-align:right">Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php if (!$users): ?>
      <tr class="empty-row"><td colspan="7">Aucun compte utilisateur ne correspond à votre recherche.</td></tr>
    <?php else: foreach ($users as $u):
      $isSelf = ($u['id'] === $myId);
      $canDelete = (!$isSelf && $totalUsers > 1);
    ?>
      <tr>
        <td>
          <div class="u-cell">
            <span class="usr-av"><?= h($u['initials']) ?></span>
            <div>
              <b><?= h($u['full_name']) ?> <?php if ($isSelf): ?><span class="tag t-info" style="margin-left:.3rem">Vous</span><?php endif; ?></b>
              <small>ID #<?= (int)$u['id'] ?></small>
            </div>
          </div>
        </td>
        <td><?= h($u['last_name'] !== '' ? $u['last_name'] : '—') ?></td>
        <td><?= h($u['first_name'] !== '' ? $u['first_name'] : '—') ?></td>
        <td><a href="mailto:<?= h($u['email']) ?>"><?= h($u['email']) ?></a></td>
        <td><?= $u['last_login_at'] ? $fmtDate($u['last_login_at'], true) : '<span class="mut">Jamais connecté</span>' ?></td>
        <td><?= $fmtDate($u['created_at'], false) ?></td>
        <td class="bar">
          <a class="btn alt sm" href="/admin/users.php?edit=<?= (int)$u['id'] ?>"><?= aico('edit') ?><span>Modifier</span></a>
          <?php if ($canDelete): ?>
            <form method="post" action="/admin/users.php" onsubmit="return confirm(<?= h(json_encode('Supprimer définitivement le compte de '.$u['full_name'].' ('.$u['email'].') ?', JSON_UNESCAPED_UNICODE)) ?>)">
              <input type="hidden" name="csrf" value="<?= csrf() ?>">
              <input type="hidden" name="op" value="delete">
              <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
              <button class="btn red sm" type="submit"><?= aico('trash') ?><span>Supprimer</span></button>
            </form>
          <?php else: ?>
            <button class="btn alt sm" type="button" disabled title="<?= $isSelf ? 'Impossible de supprimer le compte actuellement connecté' : 'Impossible de supprimer le dernier compte actif' ?>"><?= aico('trash') ?><span>Supprimer</span></button>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php foot();
