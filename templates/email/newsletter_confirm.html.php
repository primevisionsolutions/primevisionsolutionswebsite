<?php
$v->layout('email/layout', ['subject' => $subject ?? '', 'lang' => $lang ?? 'fr']);
$paragraphs = preg_split('/\R+/', (string) ($body ?? '')) ?: [];
?>
<?php foreach ($paragraphs as $line): ?>
<?php if (trim($line) !== ''): ?>
<p><?= $v->e($line) ?></p>
<?php endif; ?>
<?php endforeach; ?>
