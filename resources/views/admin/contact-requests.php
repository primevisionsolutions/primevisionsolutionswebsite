<?php
// Administration — Demandes de devis. Vue : variables fournies par App\Admin\Screen\ContactRequestsScreen.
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
