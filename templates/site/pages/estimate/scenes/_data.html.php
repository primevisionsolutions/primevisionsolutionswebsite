<?php
/**
 * Aperçu interactif du service Analyse de données.
 */
$t = is_array($t ?? null) ? $t : [];
$opts = is_array($optionsByCode ?? null) ? $optionsByCode : [];
?>
<div class="estimate-scene" data-estimate-scene="data"<?php if (empty($isActive)): ?> hidden<?php endif; ?>>
  <div class="estimate-frame">
    <p class="estimate-address" aria-hidden="true"><i></i><i></i><i></i><span><?= $v->e((string) ($t['data_url'] ?? '')) ?></span></p>
    <div class="estimate-navbar">
      <b><?= $v->e((string) ($t['data_brand'] ?? '')) ?></b>
      <p><span><?= $v->e((string) ($t['data_nav_1'] ?? '')) ?></span><span><?= $v->e((string) ($t['data_nav_2'] ?? '')) ?></span><span><?= $v->e((string) ($t['data_nav_3'] ?? '')) ?></span></p>
    </div>
    <div class="estimate-kpis">
      <p><span><?= $v->e((string) ($t['data_k1_l'] ?? '')) ?></span><b><?= $v->e((string) ($t['data_k1_v'] ?? '')) ?></b><small><?= $v->e((string) ($t['data_k1_s'] ?? '')) ?></small></p>
      <p><span><?= $v->e((string) ($t['data_k2_l'] ?? '')) ?></span><b><?= $v->e((string) ($t['data_k2_v'] ?? '')) ?></b><small><?= $v->e((string) ($t['data_k2_s'] ?? '')) ?></small></p>
      <p><span><?= $v->e((string) ($t['data_k3_l'] ?? '')) ?></span><b><?= $v->e((string) ($t['data_k3_v'] ?? '')) ?></b><small><?= $v->e((string) ($t['data_k3_s'] ?? '')) ?></small></p>
    </div>
    <div class="estimate-chart">
      <p><?= $v->e((string) ($t['data_ch_t'] ?? '')) ?></p>
      <ol>
        <li><b>39</b><i></i><span><?= $v->e((string) ($t['mois_1'] ?? '')) ?></span></li>
        <li><b>44</b><i></i><span><?= $v->e((string) ($t['mois_2'] ?? '')) ?></span></li>
        <li><b>61</b><i></i><span><?= $v->e((string) ($t['mois_3'] ?? '')) ?></span></li>
        <li><b>36</b><i></i><span><?= $v->e((string) ($t['mois_4'] ?? '')) ?></span></li>
        <li><b>42</b><i></i><span><?= $v->e((string) ($t['mois_5'] ?? '')) ?></span></li>
        <li><b>48</b><i></i><span><?= $v->e((string) ($t['mois_6'] ?? '')) ?></span></li>
      </ol>
    </div>
    <div class="estimate-zone-grid estimate-zone-grid--data">
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['history'] ?? [], 'preview' => ['kind' => 'card', 'title' => $t['data_hist_t'] ?? '', 'desc' => $t['data_hist_d'] ?? '']]) ?>
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['forecast'] ?? [], 'preview' => ['kind' => 'card', 'title' => $t['data_for_t'] ?? '', 'desc' => $t['data_for_d'] ?? '']]) ?>
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['alerts'] ?? [], 'preview' => ['kind' => 'card', 'title' => $t['data_al_t'] ?? '', 'desc' => $t['data_al_d'] ?? '', 'ok' => $t['data_al_ok'] ?? '']]) ?>
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['ai_assistant'] ?? [], 'preview' => ['kind' => 'chat', 'q' => $t['data_ai_q'] ?? '', 'a' => $t['data_ai_a'] ?? '']]) ?>
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['integrations'] ?? [], 'preview' => ['kind' => 'card', 'title' => $t['data_int_t'] ?? '', 'ok' => $t['data_int_ok'] ?? '']]) ?>
    </div>
  </div>
</div>
