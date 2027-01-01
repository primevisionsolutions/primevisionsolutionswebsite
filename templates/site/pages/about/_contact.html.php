<?php
/**
 * Adresse, téléphone et horloge à l'heure de Paris ; les coordonnées viennent des réglages.
 */
$contactLink = is_array($contactLink ?? null) ? $contactLink : ['label' => '', 'url' => '/contact'];
$titleWords = $v->site_words(html_entity_decode($v->txt('agence.adresse.titre'), ENT_QUOTES, 'UTF-8'));
$phone = $v->setting('contact.phone');
?>
<section class="about-contact">
  <div class="site-wrap">
    <div class="about-contact-box">
      <?= $v->partial('site/components/watermark', ['extraClass' => 'about-contact-watermark']) ?>
      <div>
        <h2 class="site-title">
          <?php foreach ($titleWords as $word): ?>
          <?php if (str_contains($word, '-')): ?>
          <span class="site-nowrap"><?= $v->e($word) ?></span>
          <?php else: ?>
          <?= $v->e($word) ?>

          <?php endif; ?>
          <?php endforeach; ?>
        </h2>
        <p><?= $v->txt('agence.adresse.introduction') ?></p>
        <div class="about-actions">
          <?= $v->partial('site/components/button', [
              'href' => (string) $contactLink['url'],
              'label' => (string) $contactLink['label'],
              'variant' => 'dark',
              'extraClass' => 'about-contact-btn',
          ]) ?>
          <?php if ($phone !== ''): ?>
          <a class="site-link" href="<?= $v->site_tel_href() ?>"><span class="site-link-underline"><?= $v->setting('contact.phone') ?></span></a>
          <?php endif; ?>
        </div>
      </div>
      <div class="about-place">
        <div class="about-clock" role="img" aria-label="<?= $v->txt('agence.adresse.horloge_aria') ?>" data-module="paris-clock"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><b data-clock-hour></b><b data-clock-minute></b></div>
        <p><strong><?= $v->setting('contact.street') ?></strong><?= $v->setting('contact.city') ?></p>
      </div>
    </div>
  </div>
</section>
