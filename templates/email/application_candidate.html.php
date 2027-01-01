<?php
$v->layout('email/layout', ['subject' => $subject ?? '']);
?>
<p><?= $v->nl2br($body ?? '') ?></p>
<p><?= $v->e($footer ?? '') ?></p>
