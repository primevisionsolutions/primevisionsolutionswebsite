<?php
$v->layout('email/layout', ['subject' => $subject ?? '']);
$meta = $meta ?? ['service' => '', 'source' => '', 'type' => '', 'budget' => '', 'delay' => '', 'offer' => '', 'site' => ''];
?>
<p><?= $v->e($intro ?? '') ?></p>
<p><strong>Référence :</strong> <?= $v->e($lead->reference) ?><br>
<strong>Nom :</strong> <?= $v->e($lead->name) ?><br>
<strong>E-mail :</strong> <?= $v->e($lead->email) ?><br>
<?php if ($lead->phone !== null && $lead->phone !== ''): ?><strong>Téléphone :</strong> <?= $v->e($lead->phone) ?><br><?php endif; ?>
<?php if ($lead->company !== null && $lead->company !== ''): ?><strong>Entreprise :</strong> <?= $v->e($lead->company) ?><br><?php endif; ?>
<?php if ($meta['service'] !== ''): ?><strong>Service :</strong> <?= $v->e($meta['service']) ?><br><?php endif; ?>
<?php if ($meta['type'] !== ''): ?><strong>Type :</strong> <?= $v->e($meta['type']) ?><br><?php endif; ?>
<?php if ($meta['budget'] !== ''): ?><strong>Budget hors taxes :</strong> <?= $v->e($meta['budget']) ?><br><?php endif; ?>
<?php if ($meta['delay'] !== ''): ?><strong>Délai :</strong> <?= $v->e($meta['delay']) ?><br><?php endif; ?>
<?php if (($meta['offer'] ?? '') !== ''): ?><strong>Formule :</strong> <?= $v->e($meta['offer']) ?><br><?php endif; ?>
<?php if (($meta['site'] ?? '') !== ''): ?><strong>Site actuel :</strong> <?= $v->e($meta['site']) ?><br><?php endif; ?>
<strong>Source :</strong> <?= $v->e($meta['source']) ?></p>
<p><?= $v->nl2br($lead->message) ?></p>
<p><?= $v->e($footer ?? '') ?></p>
