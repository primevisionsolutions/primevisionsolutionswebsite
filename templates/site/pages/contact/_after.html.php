<?php
/**
 * Section 3 : ce qui se passe après l'envoi, puis les questions fréquentes.
 */
$faqItems = is_array($faqItems ?? null) ? $faqItems : [];
?>
<section class="contact-after">
  <div class="site-wrap">
    <div class="contact-after-steps">
      <h2 class="site-title"><?= $v->txt('contact.suite.titre') ?></h2>
      <ol>
        <?php foreach ([1, 2, 3] as $number): ?>
        <li class="<?= $v->attr('contact-delay--' . ($number - 1)) ?>" data-v="m">
          <h3><?= $v->txt('contact.suite.etape_' . $number . '_titre') ?></h3>
          <p><?= $v->txt('contact.suite.etape_' . $number . '_texte') ?></p>
        </li>
        <?php endforeach; ?>
      </ol>
    </div>
    <div class="contact-faq">
      <h2 class="site-title"><?= $v->txt('contact.questions.titre') ?></h2>
      <?php foreach ($faqItems as $item): ?>
      <details class="contact-question">
        <summary><?= $v->typo((string) ($item['question'] ?? '')) ?><i aria-hidden="true"></i></summary>
        <p><?= $v->typo((string) ($item['reponse'] ?? '')) ?></p>
      </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
