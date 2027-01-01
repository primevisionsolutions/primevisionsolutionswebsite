<?php
/**
 * Démonstration Autocare Connect : 3 vues (écran principal réutilisé, parcours, téléphone).
 */
$baseKey = 'realisations.ecran_autocare.';
$demoKey = 'realisation.demo_autocare.';
$messageClasses = [1 => ' is-client', 2 => '', 3 => ' is-client', 4 => '', 5 => ' is-client', 6 => ' is-confirmed'];
?>
<figure class="project-gallery-view is-current" data-gallery-slide>
  <div class="projects-screen" aria-hidden="true">
    <?= $v->partial('site/pages/projects/_screen_autocare') ?>
  </div>
</figure>

<figure class="project-gallery-view" data-gallery-slide>
  <div class="projects-screen" aria-hidden="true">
    <p class="projects-screen-bar"><i></i><i></i><i></i><span><?= $v->txt($demoKey . 'adresse_parcours') ?></span></p>
    <div class="projects-screen-body">
      <div class="demo-garage-flow">
        <b class="site-title"><?= $v->txt($demoKey . 'parcours_titre') ?></b>
        <ol>
          <?php for ($i = 1; $i <= 4; $i++): ?>
          <li>
            <i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i>
            <b><?= $v->txt($demoKey . 'etape_' . $i . '_titre') ?></b>
            <span><?= $v->txt($demoKey . 'etape_' . $i . '_texte') ?></span>
          </li>
          <?php endfor; ?>
        </ol>
        <p><b><?= $v->txt($demoKey . 'relais_titre') ?></b><span><?= $v->txt($demoKey . 'relais_texte') ?></span><em><?= $v->txt($demoKey . 'relais_badge') ?></em></p>
      </div>
    </div>
  </div>
</figure>

<figure class="project-gallery-view" data-gallery-slide>
  <div class="projects-screen" aria-hidden="true">
    <p class="projects-screen-bar"><i></i><i></i><i></i><span><?= $v->txt($baseKey . 'adresse') ?></span></p>
    <div class="projects-screen-body">
      <div class="demo-garage-mobile">
        <div>
          <div class="demo-garage-chat">
            <p class="demo-garage-head"><b><?= $v->txt($baseKey . 'assistant') ?></b><span><?= $v->txt($baseKey . 'presence') ?></span></p>
            <?php foreach ($messageClasses as $number => $class): ?>
            <p class="demo-garage-message<?= $v->attr($class) ?>"><?= $v->txt($baseKey . 'message_' . $number) ?></p>
            <?php endforeach; ?>
            <p class="demo-garage-typing"><span></span><span></span><span></span></p>
          </div>
        </div>
      </div>
    </div>
  </div>
</figure>
