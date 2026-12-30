<?php
$v->layout('admin/layout', [
    'title' => $v->t('admin.home.title'),
    'activeRoute' => $activeRoute ?? 'admin_home',
]);
?>
<section>
  <div class="admin-page-head">
    <h1 tabindex="-1"><?= $v->t('admin.home.title') ?></h1>
  </div>
</section>
