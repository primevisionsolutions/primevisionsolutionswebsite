<?php
/**
 * Les huit métiers : une carte animée par service, chacune menant à sa page.
 */
$serviceLinks = is_array($serviceLinks ?? null) ? $serviceLinks : [];
?>
<section class="about-services" id="savoir-faire">
  <div class="site-wrap">
    <div class="about-services-head">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title',
          'text' => html_entity_decode($v->txt('agence.metiers.titre'), ENT_QUOTES, 'UTF-8'),
      ]) ?>
      <p><?= $v->txt('agence.metiers.introduction') ?></p>
    </div>
    <ul class="about-grid">
      <?php foreach ($serviceLinks as $code => $link): ?>
      <li class="about-card--<?= $v->attr($code) ?>" data-v="m">
        <div class="about-visual" aria-hidden="true"><?= $v->partial('site/pages/about/_service_demo', ['code' => $code]) ?></div>
        <h3><a href="<?= $v->attr($link['url']) ?>"><?= $v->typo($link['label']) ?></a></h3>
        <p><?= $v->txt('agence.metiers.' . $code . '_phrase') ?></p>
        <i class="about-card-arrow" aria-hidden="true"><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
      </li>
      <?php endforeach; ?>
    </ul>
    <div class="about-services-foot">
      <?= $v->partial('site/components/motion_toggle') ?>
      <span><?= $v->txt('agence.metiers.mention') ?></span>
    </div>
  </div>
</section>
