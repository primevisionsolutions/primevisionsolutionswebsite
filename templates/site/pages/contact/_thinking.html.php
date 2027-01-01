<?php
/**
 * Section 4 : accès au simulateur de budget et à l'audit gratuit.
 */
$simulatorLink = is_array($simulatorLink ?? null) ? $simulatorLink : [];
$auditLink = is_array($auditLink ?? null) ? $auditLink : [];
?>
<section class="contact-thinking">
  <div class="site-wrap">
    <div class="contact-estimate">
      <div>
        <h2 class="site-title"><?= $v->txt('contact.reflexion.titre') ?></h2>
        <p><?= $v->txt('contact.reflexion.texte') ?></p>
      </div>
      <div class="contact-estimate-actions">
        <?= $v->partial('site/components/button', [
            'href' => (string) ($simulatorLink['url'] ?? '/simulateur'),
            'label' => (string) ($simulatorLink['label'] ?? ''),
        ]) ?>
        <a class="site-link" href="<?= $v->attr((string) ($auditLink['url'] ?? '/audit-gratuit')) ?>"><span class="site-link-underline"><?= $v->typo((string) ($auditLink['label'] ?? '')) ?></span></a>
      </div>
    </div>
  </div>
</section>
