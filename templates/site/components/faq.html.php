<?php
/**
 * Liste de questions fréquentes en accordéon. Toutes les réponses restent lisibles sans JavaScript.
 */
$items = is_array($items ?? null) ? $items : [];
$openIndex = isset($openIndex) ? (int) $openIndex : 0;
$idPrefix = is_string($idPrefix ?? null) ? $idPrefix : 'faq';
?>
<ul data-accordion>
  <?php foreach ($items as $index => $item): ?>
    <?php
    $isOpen = $index === $openIndex;
    $question = (string) ($item['question'] ?? '');
    $answer = (string) ($item['reponse'] ?? ($item['answer'] ?? ''));
    $panelId = $idPrefix . '-panel-' . $index;
    ?>
  <li class="site-rule site-faq-item" data-accordion-item>
    <button type="button" data-accordion-trigger aria-expanded="<?= $v->attr($isOpen ? 'true' : 'false') ?>" aria-controls="<?= $v->attr($panelId) ?>">
      <span><?= $v->e($question) ?></span>
      <span class="site-faq-plus" aria-hidden="true"></span>
    </button>
    <div id="<?= $v->attr($panelId) ?>" class="site-faq-answer<?= $v->e($isOpen ? ' is-open' : '') ?>" data-accordion-panel>
      <div aria-hidden="<?= $v->attr($isOpen ? 'false' : 'true') ?>">
        <p><?= $v->e($answer) ?></p>
      </div>
    </div>
  </li>
  <?php endforeach; ?>
</ul>
