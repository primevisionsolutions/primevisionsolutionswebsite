<?php
/**
 * Bandeau « Et après la livraison » commun aux pages de service : prix du catalogue maint, accroches propres à la page.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : '';
$items = [
    ['code' => 'essentiel', 'key' => 'essentiel'],
    ['code' => 'equilibre', 'key' => 'equilibre'],
    ['code' => 'premium', 'key' => 'premium'],
];
?>
<div class="service-followup-strip">
  <div>
    <h3 class="site-title"><?= $v->txt($contentPage . '.tarifs.suivi_titre') ?></h3>
    <p><?= $v->txt($contentPage . '.tarifs.suivi_texte') ?></p>
  </div>
  <ul>
    <?php foreach ($items as $item): ?>
    <?php
    $name = html_entity_decode($v->txt($contentPage . '.tarifs.suivi_' . $item['key'] . '_nom'), ENT_QUOTES, 'UTF-8');
    $url = '/contact?' . http_build_query(['service' => 'maint', 'offre' => $name]);
    $price = $v->plan_price('maint', $item['code']);
    ?>
    <li>
      <a href="<?= $v->attr($url) ?>">
        <b><?= $v->typo($name) ?></b>
        <span><?= $v->txt($contentPage . '.tarifs.suivi_' . $item['key'] . '_accroche') ?></span>
        <em><?= $v->e($price) ?><small><?= $v->txt($contentPage . '.tarifs.suivi_unite') ?></small></em>
      </a>
    </li>
    <?php endforeach; ?>
  </ul>
</div>
