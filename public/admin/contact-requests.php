<?php
require dirname(__DIR__, 2).'/src/Admin/lib.php'; need_login();

$labels = ['new'=>'Nouvelle', 'in_progress'=>'En cours', 'quote_sent'=>'Devis envoyé', 'won'=>'Gagnée', 'lost'=>'Perdue', 'spam'=>'Spam', 'closed'=>'Clôturée'];
$tagCls = ['new'=>'t-info', 'in_progress'=>'t-warn', 'quote_sent'=>'t-info', 'won'=>'t-ok', 'lost'=>'t-bad', 'spam'=>'t-bad', 'closed'=>''];
$f = (string)($_GET['s'] ?? $_POST['fs'] ?? ''); if (!isset($labels[$f])) $f = '';
$q = trim((string)($_GET['q'] ?? $_POST['fq'] ?? '')); if (mb_strlen($q) > 100) $q = '';
$self = '/admin/contact-requests.php'; $qs = http_build_query(array_filter(['s'=>$f, 'q'=>$q]));
$dbReady = cms_db_enabled(); $rows = []; $counts = array_fill_keys(array_keys($labels), 0); $err = '';

if ($dbReady) {
  try {
    $db = Database::connection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      if (!csrf_ok()) { flash('Session expirée : réessayez.', 'err'); go($self); }
      $id = (int)($_POST['id'] ?? 0); $status = p('status'); $note = mb_substr(p('note'), 0, 2000);
      if ($id > 0 && isset($labels[$status])) {
        $db->prepare('UPDATE contact_requests SET status = :s, internal_notes = :n WHERE id = :id')->execute(['s'=>$status, 'n'=>$note !== '' ? $note : null, 'id'=>$id]);
        flash('Demande mise à jour : '.mb_strtolower($labels[$status]).'.');
      }
      go($self.($qs !== '' ? '?'.$qs : ''));
    }

    $where = ' WHERE 1=1'; $args = [];
    if ($f !== '') { $where .= ' AND status = :st'; $args['st'] = $f; }
    if ($q !== '') { $where .= ' AND (name LIKE :q OR email LIKE :q OR company LIKE :q OR subject LIKE :q OR message LIKE :q)'; $args['q'] = '%'.addcslashes($q, '%_\\').'%'; }

    if (($_GET['export'] ?? '') === '1') { // CSV (séparateur « ; », UTF-8 avec BOM pour Excel, protégé contre l'injection de formules / DDE)
      $safe = fn($v) => preg_match('/^[\s\x00-\x1F]*[=+\-@|]/', (string)$v) ? "'".$v : (string)$v;
      header('Content-Type: text/csv; charset=utf-8');
      header('X-Content-Type-Options: nosniff');
      header('Cache-Control: private, no-store');
      header('Content-Disposition: attachment; filename="demandes-devis-'.date('Y-m-d').'.csv"');
      $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
      fputcsv($out, ['date', 'nom', 'email', 'telephone', 'entreprise', 'service', 'statut', 'sujet', 'message', 'notes'], ';');
      $ex = $db->prepare('SELECT created_at, name, email, phone, company, service_code, status, subject, message, internal_notes FROM contact_requests'.$where.' ORDER BY created_at DESC');
      $ex->execute($args);
      foreach ($ex as $r) fputcsv($out, array_map($safe, [$r['created_at'], $r['name'], $r['email'], $r['phone'] ?? '', $r['company'] ?? '', $services[$r['service_code']][0] ?? ($r['service_code'] ?? ''), $labels[$r['status']] ?? $r['status'], $r['subject'] ?? '', $r['message'], $r['internal_notes'] ?? '']), ';');
      fclose($out); exit;
    }

    foreach ($db->query('SELECT status, COUNT(*) c FROM contact_requests GROUP BY status') as $r) $counts[$r['status']] = (int)$r['c'];
    $sel = $db->prepare('SELECT id, name, email, phone, company, subject, message, service_code, status, internal_notes, created_at FROM contact_requests'.$where.' ORDER BY created_at DESC LIMIT 300');
    $sel->execute($args); $rows = $sel->fetchAll();
  } catch (Throwable $e) { error_log('Contact admin: '.$e->getMessage()); $err = 'Impossible de lire les demandes. Vérifiez la configuration MySQL et la table contact_requests.'; }
} else $err = 'Configurez MySQL dans config/app.php pour activer le suivi des demandes.';

$all = array_sum($counts);
head('Demandes de devis', 'requests', 'Les demandes reçues par le formulaire de contact et par l’assistant du site.');
if ($err) echo '<p class="fl err">'.aico('alert').'<span>'.h($err).'</span></p>';
?>
<nav class="seg" aria-label="Filtrer par statut">
  <a href="<?= $self.($q !== '' ? '?q='.urlencode($q) : '') ?>"<?= $f === '' ? ' class="on"' : '' ?>>Toutes <b><?= $all ?></b></a>
  <?php foreach ($labels as $k => $l): ?><a href="<?= $self ?>?<?= h(http_build_query(array_filter(['s'=>$k, 'q'=>$q]))) ?>"<?= $f === $k ? ' class="on"' : '' ?>><?= h($l) ?> <b><?= $counts[$k] ?></b></a><?php endforeach; ?>
</nav>

<div class="card">
  <form method="get" class="bar" style="margin:0 0 1rem">
    <?php if ($f !== ''): ?><input type="hidden" name="s" value="<?= h($f) ?>"><?php endif; ?>
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Rechercher un nom, un e-mail, un mot du message…" style="flex:1;min-width:220px" aria-label="Rechercher une demande">
    <button class="btn alt"><?= aico('search') ?>Rechercher</button>
    <?php if ($q !== '' || $f !== ''): ?><a class="btn alt" href="<?= $self ?>">Réinitialiser</a><?php endif; ?>
    <a class="btn" href="<?= $self ?>?<?= h(http_build_query(array_filter(['export'=>1, 's'=>$f, 'q'=>$q]))) ?>"><?= aico('down') ?>Exporter en CSV</a>
  </form>
  <table data-nofilter>
    <tr><th>Date</th><th>Contact</th><th>Demande</th><th>Statut</th></tr>
    <?php foreach ($rows as $r):
      $svc = $services[$r['service_code']][0] ?? ($r['service_code'] === 'autre' ? 'Autre ou à définir' : '');
      $msg = (string)$r['message']; $prev = mb_strimwidth(preg_replace('/\s+/', ' ', strtok($msg, "\n") ?: $msg), 0, 120, '…');
      $mail = 'mailto:'.$r['email'].'?subject='.rawurlencode('Re: '.($r['subject'] ?? 'Votre demande de devis')); ?>
    <tr>
      <td class="mut" style="white-space:nowrap;margin:0"><?= h(date('d/m/Y', (int)strtotime((string)$r['created_at']))) ?><br><small><?= h(date('H:i', (int)strtotime((string)$r['created_at']))) ?></small></td>
      <td><strong><?= h($r['name']) ?></strong><?= !empty($r['company']) ? '<br><small>'.h($r['company']).'</small>' : '' ?><br><a href="mailto:<?= h($r['email']) ?>"><?= h($r['email']) ?></a><?php if (!empty($r['phone'])): ?><br><a href="tel:<?= h(preg_replace('/[^+\d]/', '', $r['phone'])) ?>"><?= h($r['phone']) ?></a><?php endif; ?></td>
      <td class="pre"><?php if ($svc !== ''): ?><span class="tag t-info"><?= h($svc) ?></span><br><?php endif; ?><?= h($prev) ?>
        <details class="dd"><summary>Lire et traiter</summary>
          <div class="msg"><?= nl2br(h($msg)) ?></div>
          <form method="post">
            <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="fs" value="<?= h($f) ?>"><input type="hidden" name="fq" value="<?= h($q) ?>">
            <label for="st<?= (int)$r['id'] ?>">Statut</label>
            <select id="st<?= (int)$r['id'] ?>" name="status"><?php foreach ($labels as $k => $l): ?><option value="<?= h($k) ?>"<?= $r['status'] === $k ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select>
            <label for="nt<?= (int)$r['id'] ?>">Notes internes <small>jamais visibles par le client</small></label>
            <textarea id="nt<?= (int)$r['id'] ?>" name="note" rows="3" maxlength="2000" placeholder="Rappel prévu, budget évoqué, prochaine étape…"><?= h($r['internal_notes'] ?? '') ?></textarea>
            <div class="bar" style="margin-top:.6rem"><button class="btn sm"><?= aico('check') ?>Enregistrer</button><a class="btn alt sm" href="<?= h($mail) ?>"><?= aico('mail') ?>Répondre par e-mail</a></div>
          </form>
        </details>
      </td>
      <td><span class="tag <?= h($tagCls[$r['status']] ?? '') ?>"><?= h($labels[$r['status']] ?? $r['status']) ?></span><?= !empty($r['internal_notes']) ? '<br><small title="Des notes internes existent">avec notes</small>' : '' ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr class="empty-row"><td colspan="4"><?= ($f !== '' || $q !== '') ? 'Aucune demande ne correspond à ces filtres.' : 'Aucune demande pour le moment.' ?></td></tr><?php endif; ?>
  </table>
  <p class="mut" style="margin:1rem 0 0">Les 300 demandes les plus récentes sont affichées. L’export CSV contient toutes les demandes du filtre en cours.</p>
</div>
<?php foot();
