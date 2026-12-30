<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title><?= $v->e($subject ?? '') ?></title>
</head>
<body>
  <?= $v->block('content') ?>
</body>
</html>
