<?php
require dirname(__DIR__, 2).'/src/Admin/lib.php'; need_login();
$dbReady=cms_db_enabled(); $rows=[]; $err='';
if ($dbReady) {
  try {
    $db=Database::connection();
    if ($_SERVER['REQUEST_METHOD']==='POST') {
      if (!csrf_ok()) { flash('Session expirée : réessayez.','err'); go('/admin/contact-requests.php'); }
      $id=(int)($_POST['id']??0); $status=p('status');
      $allowed=['new','in_progress','quote_sent','won','lost','spam','closed'];
      if ($id>0 && in_array($status,$allowed,true)) { $st=$db->prepare('UPDATE contact_requests SET status=:s WHERE id=:id'); $st->execute(['s'=>$status,'id'=>$id]); flash('Statut mis à jour.'); go('/admin/contact-requests.php'); }
    }
    $rows=$db->query('SELECT id,name,email,phone,company,subject,message,service_code,status,created_at FROM contact_requests ORDER BY created_at DESC LIMIT 300')->fetchAll();
  } catch(Throwable $e) { error_log('Contact admin: '.$e->getMessage()); $err='Impossible de lire les demandes. Vérifiez la configuration et la table contact_requests.'; }
} else $err='Configurez MySQL dans config/app.php pour activer le suivi des demandes.';
head('Demandes de devis','requests'); if($err) echo '<p class="fl err">'.h($err).'</p>';
?>
<div class="card"><p class="mut">Les demandes sont conservées dans MySQL. Seuls les 300 derniers enregistrements sont affichés.</p><table><tr><th>Date</th><th>Contact</th><th>Demande</th><th>Statut</th><th>Enregistrer</th></tr>
<?php foreach($rows as $r): ?><tr><td><?= h($r['created_at']) ?></td><td><strong><?= h($r['name']) ?></strong><br><a href="mailto:<?= h($r['email']) ?>"><?= h($r['email']) ?></a><br><?= h($r['phone']??'') ?> <?= h($r['company']??'') ?></td><td><strong><?= h($r['subject']??'Demande') ?></strong><details><summary>Voir le message</summary><p><?= nl2br(h($r['message'])) ?></p></details><small><?= h($r['service_code']??'') ?></small></td><td><?= h($r['status']) ?></td><td><form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><select name="status"><?php foreach(['new'=>'Nouvelle','in_progress'=>'En cours','quote_sent'=>'Devis envoyé','won'=>'Gagnée','lost'=>'Perdue','spam'=>'Spam','closed'=>'Clôturée'] as $k=>$label): ?><option value="<?= h($k) ?>"<?= $r['status']===$k?' selected':'' ?>><?= h($label) ?></option><?php endforeach; ?></select><button class="btn sm">OK</button></form></td></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="5" class="mut">Aucune demande pour le moment.</td></tr><?php endif; ?></table></div><?php foot();
