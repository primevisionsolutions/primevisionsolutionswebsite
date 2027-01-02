<?php
/**
 * Section 12 : formulaire de demande de bas de page (réutilise le composant commun).
 */
?>
<?= $v->partial('site/components/lead_form', [
    'currentPath' => '/',
    'serviceCode' => '',
    'idPrefix' => 'home-lead',
]) ?>
