<?php
require dirname(__DIR__, 2).'/src/Admin/lib.php'; need_login();
require_once SRC_PATH.'/Cms/newsletter.php';

$today = date('Y-m-d'); $now = time();
$jours = ['dimanche','lundi','mardi','mercredi','jeudi','vendredi','samedi'];
$ucfirst = fn(string $s) => mb_strtoupper(mb_substr($s, 0, 1)).mb_substr($s, 1);

// ---- Articles, pages, réalisations, clients
$all = blog_all(); $n = ['pub'=>0, 'prog'=>0, 'brou'=>0];
foreach ($all as $a) { if (!empty($a['draft'])) $n['brou']++; elseif ($a['date'] > $today) $n['prog']++; else $n['pub']++; }
$recent = $all; uasort($recent, fn($x, $y) => strcmp($y['date'], $x['date'])); $recent = array_slice($recent, 0, 5, true);
$rz = real_all(); $rzPub = count(array_filter($rz, fn($r) => empty($r['draft'])));
$clients = count(cms_clients()['items']); $pages = cms_pages(true);

// ---- Demandes de devis et newsletter (MySQL)
$labels = ['new'=>'Nouvelle', 'in_progress'=>'En cours', 'quote_sent'=>'Devis envoyé', 'won'=>'Gagnée', 'lost'=>'Perdue', 'spam'=>'Spam', 'closed'=>'Clôturée'];
$tagCls = ['new'=>'t-info', 'in_progress'=>'t-warn', 'quote_sent'=>'t-info', 'won'=>'t-ok', 'lost'=>'t-bad', 'spam'=>'t-bad', 'closed'=>''];
$st = array_fill_keys(array_keys($labels), 0); $total = 0; $latest = []; $weeks = array_fill(0, 8, 0); $last30 = 0;
$nl = ['confirmed'=>0, 'pending'=>0, 'unsubscribed'=>0]; $dbErr = '';
$dbOn = cms_db_enabled();
if ($dbOn) {
  try {
    $db = cms_db();
    foreach ($db->query('SELECT status, COUNT(*) c FROM contact_requests GROUP BY status') as $r) { $st[$r['status']] = (int)$r['c']; $total += (int)$r['c']; }
    $latest = $db->query('SELECT id, name, email, subject, service_code, status, created_at FROM contact_requests ORDER BY created_at DESC LIMIT 6')->fetchAll();
    foreach ($db->query('SELECT created_at FROM contact_requests WHERE created_at >= (NOW() - INTERVAL 56 DAY)') as $r) {
      $age = $now - (int)strtotime((string)$r['created_at']);
      $w = 7 - (int)floor(max(0, $age) / 604800); if ($w >= 0 && $w <= 7) $weeks[$w]++;
      if ($age <= 30 * 86400) $last30++;
    }
    if (nl_ready()) foreach ($db->query('SELECT status, COUNT(*) c FROM newsletter_subscribers GROUP BY status') as $r) $nl[$r['status']] = (int)$r['c'];
  } catch (Throwable $e) { error_log('Admin dashboard: '.$e->getMessage()); $dbErr = 'Certaines statistiques n’ont pas pu être lues. Vérifiez la connexion MySQL.'; }
}
$handled = $total - $st['spam']; $winRate = $handled > 0 ? (int)round($st['won'] / $handled * 100) : 0;
$maxW = max(1, ...$weeks);

$me = current_admin();
$usersCount = admin_users_count();
require_once SRC_PATH.'/Cms/careers.php';
$openOffersCount = count(careers_offers_published('fr'));
$appCounts       = careers_application_counts();

// ---- Contrôles du site
$checks = [];
$checks[] = $dbOn ? ['ok', 'Base de données MySQL active', 'Les contenus, demandes et comptes utilisateurs ('.$usersCount.') sont dans MySQL.'] : ['wn', 'Mode fichiers JSON', 'MySQL n’est pas configuré : les demandes de devis ne sont pas suivies ici (config/app.php).'];
if (is_file(ROOT.'/diagnostic.php')) $checks[] = ['er', 'diagnostic.php présent', 'Ce fichier affiche des informations techniques à tout le monde. Supprimez-le du serveur.'];
if (is_file(DATA_DIR.'/install-key.txt')) $checks[] = ['er', 'Code d’installation encore présent', 'Supprimez storage/data/install-key.txt du serveur.'];
$checks[] = TURNSTILE_SITE !== '' ? ['ok', 'Anti-spam Cloudflare actif', 'Le formulaire de contact est protégé par Turnstile.'] : ['wn', 'Anti-spam simplifié', 'Renseignez les clés Turnstile dans config/app.php pour une meilleure protection.'];
$checks[] = PHONE !== '' ? ['ok', 'Téléphone renseigné', PHONE] : ['wn', 'Téléphone non renseigné', 'Il n’apparaît ni dans la barre du haut ni dans le pied de page.'];
$checks[] = SCHEMA_WITH_ADDRESS ? ['ok', 'Adresse envoyée à Google', ADDR_STREET.', '.ADDR_CITY] : ['wn', 'Adresse non transmise à Google', 'Activez-la dans Coordonnées si le siège est réel et vérifiable.'];
$trustDash = pvs_trust_settings();
$checks[] = ['ok', 'Confiance & EEAT (Accueil)', 'Bandeau de réassurance : '.($trustDash['show_reassurance'] ? 'activé' : 'désactivé').' · Section « Ils nous font confiance » : '.($trustDash['show_clients'] ? 'activée' : 'désactivée').'.'];
$activeLangs = pvs_active_languages();
$idxLangsDash = pvs_indexable_languages();
$langNames = implode(', ', array_map(static fn(array $l): string => (string)$l['label'], $activeLangs));
$idxNames  = implode(', ', array_map(static fn(array $l): string => strtoupper((string)$l['code']), $idxLangsDash));
$checks[] = ['ok', count($activeLangs) > 1 ? 'Multilingue actif ('.count($activeLangs).' langues · Indexées : '.$idxNames.')' : 'Langue active : Français (indexée)', count($activeLangs) > 1 ? 'Drapeaux visibles : '.$langNames.' · Indexation Google : '.$idxNames.'.' : 'Aucun drapeau affiché tant qu’une seule langue est active (modifiable dans Langues).'];
if ($n['brou'] > 0) $checks[] = ['wn', $n['brou'].' article'.($n['brou'] > 1 ? 's' : '').' en brouillon ou masqué'.($n['brou'] > 1 ? 's' : ''), 'Ils ne sont pas visibles sur le site.'];
if ($n['prog'] > 0) $checks[] = ['ok', $n['prog'].' publication'.($n['prog'] > 1 ? 's' : '').' programmée'.($n['prog'] > 1 ? 's' : ''), 'Elles seront mises en ligne à leur date.'];

head('Tableau de bord', 'index'); ?>
<?php if ($dbErr): ?><p class="fl err"><?= aico('alert') ?><span><?= h($dbErr) ?></span></p><?php endif; ?>

<section class="hero">
  <div>
    <h2><?= (int)date('G') < 18 ? 'Bonjour' : 'Bonsoir' ?><?= ($me && $me['first_name'] !== '') ? ' '.h($me['first_name']) : '' ?>, voici l’état du site</h2>
    <p><?= h($ucfirst($jours[(int)date('w')]).' '.blog_date($today)) ?>.
      <?php if ($dbOn): ?><?= $st['new'] > 0 ? '<b>'.$st['new'].' nouvelle'.($st['new'] > 1 ? 's' : '').' demande'.($st['new'] > 1 ? 's' : '').'</b> à traiter.' : 'Aucune nouvelle demande en attente.' ?><?php else: ?>Configurez MySQL pour suivre vos demandes de devis.<?php endif; ?></p>
  </div>
  <div class="bar"><a class="btn" href="/admin/texts.php"><?= aico('edit') ?>Textes &amp; prix</a><a class="btn alt" href="/admin/careers.php"><?= aico('briefcase') ?>Carrières &amp; RH</a><a class="btn alt" href="/admin/articles.php?new=1"><?= aico('plus') ?>Nouvel article</a></div>
</section>

<div class="stats">
  <a class="card kpi<?= $st['new'] > 0 ? ' hot' : '' ?>" href="/admin/contact-requests.php?s=new"><span class="kpi-ic"><?= aico('inbox') ?></span><b><?= $st['new'] ?></b><small>nouvelles demandes</small></a>
  <a class="card kpi<?= ($appCounts['new'] ?? 0) > 0 ? ' hot' : '' ?>" href="/admin/careers.php?tab=applications"><span class="kpi-ic"><?= aico('briefcase') ?></span><b><?= (int)($appCounts['all'] ?? 0) ?></b><small>candidatures (<?= $openOffersCount ?> offres)</small></a>
  <a class="card kpi" href="/admin/contact-requests.php"><span class="kpi-ic"><?= aico('trend') ?></span><b><?= $last30 ?></b><small>demandes sur 30 jours</small></a>
  <a class="card kpi" href="/admin/newsletter.php"><span class="kpi-ic"><?= aico('mail') ?></span><b><?= $nl['confirmed'] ?></b><small>abonnés confirmés</small></a>
  <a class="card kpi" href="/admin/articles.php"><span class="kpi-ic"><?= aico('doc') ?></span><b><?= $n['pub'] ?></b><small>articles publiés</small></a>
  <a class="card kpi" href="/admin/realisations.php"><span class="kpi-ic"><?= aico('image') ?></span><b><?= $rzPub ?></b><small>réalisations en ligne</small></a>
</div>

<div class="g2">
  <div>
    <div class="card">
      <div class="ch"><h2>Dernières demandes de devis</h2><a href="/admin/contact-requests.php">Tout voir</a></div>
      <table>
        <tr><th>Contact</th><th>Demande</th><th>Date</th><th>Statut</th></tr>
        <?php foreach ($latest as $r): $svc = $services[$r['service_code']][0] ?? ($r['service_code'] === 'autre' ? 'Autre' : ''); ?>
        <tr><td><a href="/admin/contact-requests.php?s=<?= h($r['status']) ?>"><?= h($r['name']) ?></a><br><small><?= h($r['email']) ?></small></td>
          <td><?= h($svc !== '' ? $svc : ($r['subject'] ?? 'Demande')) ?></td>
          <td class="mut" style="white-space:nowrap"><?= h(date('d/m/Y H:i', (int)strtotime((string)$r['created_at']))) ?></td>
          <td><span class="tag <?= h($tagCls[$r['status']] ?? '') ?>"><?= h($labels[$r['status']] ?? $r['status']) ?></span></td></tr>
        <?php endforeach; ?>
        <?php if (!$latest): ?><tr class="empty-row"><td colspan="4"><?= $dbOn ? 'Aucune demande pour le moment. Elles apparaîtront ici dès le premier envoi du formulaire.' : 'Configurez MySQL dans config/app.php pour activer le suivi des demandes.' ?></td></tr><?php endif; ?>
      </table>
    </div>

    <div class="card">
      <div class="ch"><h2>Derniers articles</h2><a href="/admin/articles.php">Gérer les articles</a></div>
      <table>
        <tr><th>Titre</th><th>Date</th><th>Statut</th></tr>
        <?php foreach ($recent as $a): $stt = !empty($a['draft']) ? (($a['_src'] ?? '') === 'code' ? 'Masqué' : 'Brouillon') : ($a['date'] > $today ? 'Programmé' : 'Publié'); ?>
        <tr><td><a href="/admin/articles.php?a=<?= h($a['slug']) ?>"><?= h($a['h1']) ?></a></td><td class="mut" style="white-space:nowrap"><?= h(blog_date($a['date'])) ?></td><td><span class="tag"><?= $stt ?></span></td></tr>
        <?php endforeach; ?>
        <?php if (!$recent): ?><tr class="empty-row"><td colspan="3">Aucun article. <a href="/admin/articles.php?new=1">Écrire le premier</a>.</td></tr><?php endif; ?>
      </table>
    </div>
  </div>

  <div>
    <div class="card">
      <div class="ch"><h2>Activité des demandes</h2></div>
      <div class="big"><b><?= $total ?></b><span>demande<?= $total > 1 ? 's' : '' ?> au total<?= $handled > 0 ? ' · '.$winRate.' % gagnées' : '' ?></span></div>
      <div class="spark" role="img" aria-label="Demandes par semaine sur les 8 dernières semaines : <?= h(implode(', ', $weeks)) ?>">
        <?php foreach ($weeks as $i => $c): ?><i style="height:<?= max(4, (int)round($c / $maxW * 100)) ?>%" title="<?= $c ?> demande<?= $c > 1 ? 's' : '' ?> · il y a <?= 7 - $i ?> sem."></i><?php endforeach; ?>
      </div>
      <div class="sparkl"><span>il y a 8 semaines</span><span>cette semaine</span></div>
    </div>

    <?php if ($total > 0): ?>
    <div class="card">
      <div class="ch"><h2>Suivi des demandes</h2></div>
      <ul class="pipe">
        <?php foreach (['new'=>'', 'in_progress'=>'w', 'quote_sent'=>'', 'won'=>'g', 'lost'=>'b'] as $k => $c): ?>
        <li class="<?= $c ?>"><span class="l"><?= h($labels[$k]) ?></span><span class="tr"><i style="width:<?= (int)round($st[$k] / $total * 100) ?>%"></i></span><b><?= $st[$k] ?></b></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <div class="card">
      <div class="ch"><h2>Raccourcis</h2></div>
      <div class="ql">
        <a href="/admin/texts.php"><?= aico('edit') ?>Textes &amp; prix</a>
        <a href="/admin/languages.php"><?= aico('globe') ?>Langues</a>
        <a href="/admin/users.php"><?= aico('user') ?>Comptes utilisateurs</a>
        <a href="/admin/pages.php?new=1"><?= aico('layers') ?>Nouvelle page</a>
        <a href="/admin/realisations.php?new=1"><?= aico('image') ?>Réalisation</a>
        <a href="/admin/clients.php?new=1"><?= aico('users') ?>Logo client</a>
        <a href="/admin/catalog.php"><?= aico('tag') ?>Catalogue JSON</a>
        <a href="/admin/settings.php"><?= aico('cog') ?>Coordonnées</a>
      </div>
    </div>

    <div class="card">
      <div class="ch"><h2>État du site</h2></div>
      <ul class="hl">
        <?php foreach ($checks as [$lvl, $t, $d]): ?>
        <li class="<?= $lvl ?>"><?= aico($lvl === 'ok' ? 'check' : 'alert') ?><div><b><?= h($t) ?></b><span><?= h($d) ?></span></div></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>
<?php foot();
