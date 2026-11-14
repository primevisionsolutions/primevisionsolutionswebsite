<?php
// Administration — Tableau de bord. Vue : variables fournies par App\Admin\Screen\IndexScreen.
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
