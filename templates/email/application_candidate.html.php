<?php
$v->layout('email/layout', ['subject' => $subject ?? '', 'lang' => $lang ?? 'fr']);
?>
<p><?= $v->nl2br($body ?? '') ?></p>
<p><?= $v->e($footer ?? '') ?></p>
