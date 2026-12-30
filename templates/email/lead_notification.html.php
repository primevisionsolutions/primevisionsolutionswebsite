<?php
$v->layout('email/layout', ['subject' => $subject ?? '']);
?>
<p><?= $v->e($intro ?? '') ?></p>
<p><strong>Référence :</strong> <?= $v->e($lead->reference) ?><br>
<strong>Nom :</strong> <?= $v->e($lead->name) ?><br>
<strong>E-mail :</strong> <?= $v->e($lead->email) ?><br>
<?php if ($lead->phone !== null && $lead->phone !== ''): ?><strong>Téléphone :</strong> <?= $v->e($lead->phone) ?><br><?php endif; ?>
<?php if ($lead->company !== null && $lead->company !== ''): ?><strong>Entreprise :</strong> <?= $v->e($lead->company) ?><br><?php endif; ?>
<?php if ($lead->serviceCode !== null && $lead->serviceCode !== ''): ?><strong>Service :</strong> <?= $v->e($lead->serviceCode) ?><br><?php endif; ?>
<strong>Source :</strong> <?= $v->e($lead->source->value) ?></p>
<p><?= $v->e($lead->message) ?></p>
<p><?= $v->e($footer ?? '') ?></p>
