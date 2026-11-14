<?php
// Administration de la newsletter : abonnés, statuts, export CSV des adresses confirmées, suppression.
require dirname(__DIR__, 2).'/src/Admin/lib.php'; need_login();
require_once SRC_PATH.'/Cms/newsletter.php';

$ready = nl_ready(); $rows = []; $n = ['all'=>0, 'confirmed'=>0, 'pending'=>0, 'unsubscribed'=>0]; $err = '';
$labels = ['confirmed'=>'Confirmé', 'pending'=>'En attente', 'unsubscribed'=>'Désinscrit'];
$f = (string)($_GET['s'] ?? ''); if (!isset($labels[$f])) $f = '';
$q = trim((string)($_GET['q'] ?? '')); if (mb_strlen($q) > 100) $q = '';

if ($ready) {
  try {
    $db = cms_db();
    if (($_GET['export'] ?? '') === '1') { // CSV des abonnés confirmés (séparateur « ; », UTF-8 avec BOM pour Excel)
      $safe = fn($v) => preg_match('/^[\s\x00-\x1F]*[=+\-@|]/', (string)$v) ? "'".$v : (string)$v; // anti-injection de formules / DDE
      header('Content-Type: text/csv; charset=utf-8');
      header('X-Content-Type-Options: nosniff');
      header('Cache-Control: private, no-store');
      header('Content-Disposition: attachment; filename="newsletter-abonnes-'.date('Y-m-d').'.csv"');
      $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF"); fputcsv($out, ['email', 'confirme_le', 'source'], ';');
      foreach ($db->query("SELECT email, confirmed_at, source FROM newsletter_subscribers WHERE status = 'confirmed' ORDER BY email") as $r) fputcsv($out, array_map($safe, [$r['email'], $r['confirmed_at'] ?? '', $r['source'] ?? '']), ';');
      fclose($out); exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      if (!csrf_ok()) { flash('Session expirée : réessayez.', 'err'); go('/admin/newsletter.php'); }
      $id = (int)($_POST['id'] ?? 0); $op = p('op');
      if ($id > 0 && $op === 'delete') { $db->prepare('DELETE FROM newsletter_subscribers WHERE id = :i')->execute(['i'=>$id]); flash('Abonné supprimé.'); }
      elseif ($id > 0 && $op === 'unsub') { $db->prepare("UPDATE newsletter_subscribers SET status = 'unsubscribed', unsubscribed_at = NOW() WHERE id = :i")->execute(['i'=>$id]); flash('Abonné désinscrit.'); }
      go('/admin/newsletter.php'.($f !== '' ? '?s='.$f : ''));
    }
    foreach ($db->query('SELECT status, COUNT(*) c FROM newsletter_subscribers GROUP BY status') as $r) { $n[$r['status']] = (int)$r['c']; $n['all'] += (int)$r['c']; }
    $sql = 'SELECT id, email, status, source, created_at, confirmed_at FROM newsletter_subscribers WHERE 1=1';
    $args = [];
    if ($f !== '') { $sql .= ' AND status = :st'; $args['st'] = $f; }
    if ($q !== '') { $sql .= ' AND email LIKE :q'; $args['q'] = '%'.addcslashes($q, '%_\\').'%'; }
    $st = $db->prepare($sql.' ORDER BY created_at DESC LIMIT 500'); $st->execute($args); $rows = $st->fetchAll();
  } catch (Throwable $e) { error_log('Newsletter admin : '.$e->getMessage()); $err = 'Impossible de lire les abonnés. Vérifiez la connexion MySQL.'; }
} else $err = 'Configurez MySQL dans config/app.php pour activer la newsletter.';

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
