<?php
$v->layout('email/layout', ['subject' => $subject ?? '']);
$civilityLabel = is_string($civilityLabel ?? null) ? $civilityLabel : '';
$adminUrl = is_string($adminUrl ?? null) ? $adminUrl : '';
?>
<p><?= $v->e($intro ?? '') ?></p>
<p><strong>Référence :</strong> <?= $v->e($application->reference) ?><br>
<strong>Poste :</strong> <?= $v->e($application->offerTitle) ?><br>
<?php if ($application->offerRef !== null && $application->offerRef !== ''): ?><strong>Référence de l’offre :</strong> <?= $v->e($application->offerRef) ?><br><?php endif; ?>
<?php if ($civilityLabel !== ''): ?><strong>Civilité :</strong> <?= $v->e($civilityLabel) ?><br><?php endif; ?>
<strong>Nom :</strong> <?= $v->e(trim($application->firstName . ' ' . $application->lastName)) ?><br>
<strong>E-mail :</strong> <?= $v->e($application->email) ?><br>
<strong>Téléphone :</strong> <?= $v->e($application->phone) ?></p>
<?php if ($application->message !== null && $application->message !== ''): ?>
<p><?= $v->nl2br($application->message) ?></p>
<?php endif; ?>
<p><?= $v->e($cvNote ?? '') ?><?php if ($adminUrl !== ''): ?><br><a href="<?= $v->attr($adminUrl) ?>"><?= $v->e($adminUrl) ?></a><?php endif; ?></p>
<p><?= $v->e($footer ?? '') ?></p>
