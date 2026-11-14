<?php
declare(strict_types=1);

/**
 * Blocs d'affichage du maillage interne (A1.3) :
 * - Sur les pages service : « Pour aller plus loin » (articles) + « Exemples de ce que nous construisons » (prototypes & outils)
 * - Sur les articles, prototypes et pages métier : « Le service associé » + « À lire aussi » (2–3 articles)
 */

if (!function_exists('pvs_render_service_related_blocks')) {
  function pvs_render_service_related_blocks(string $svcKey, array $tarifs, array $slugs): void {
    $lg   = function_exists('pvs_current_lang') ? pvs_current_lang() : 'fr';
    $data = pvs_links_for_service($svcKey, $lg);
    $arts = $data['articles'];
    $exs  = $data['examples'];
    if (!$arts && !$exs) return;

    $hExamples = match ($lg) {
      'en' => 'Examples of what we build',
      'it' => 'Esempi di ciò che realizziamo',
      default => 'Exemples de ce que nous construisons',
    };
    $pExamples = match ($lg) {
      'en' => 'Explore our interactive tools and demonstration prototypes designed by our team.',
      'it' => 'Esplora i nostri strumenti interattivi e i prototipi dimostrativi progettati dal nostro team.',
      default => 'Testez nos outils interactifs en ligne et explorez nos prototypes de démonstration conçus par l’équipe.',
    };
    $hArticles = match ($lg) {
      'en' => 'Further reading',
      'it' => 'Per approfondire',
      default => 'Pour aller plus loin',
    };
    $pArticles = match ($lg) {
      'en' => 'Practical guides, budgets and technical advice written for SMBs.',
      'it' => 'Guide pratiche, budget e consigli tecnici scritti per le PMI.',
      default => 'Guides pratiques, fourchettes de budget et repères techniques pour cadrer votre projet.',
    };
    $readLbl = match ($lg) {
      'en' => 'Read guide',
      'it' => 'Leggi la guida',
      default => 'Lire l’article',
    };
    ?>
    <?php if ($exs): ?>
    <section class="band pvs-rel-band" aria-labelledby="pvs-svc-ex-h">
      <div class="wrap">
        <div class="pvs-rel-head" data-r>
          <h2 id="pvs-svc-ex-h"><?= e($hExamples) ?></h2>
          <p class="lead"><?= e($pExamples) ?></p>
        </div>
        <div class="pvs-rel-grid">
          <?php foreach ($exs as $idx => $ex): ?>
          <article class="pvs-rel-card<?= !empty($ex['is_prototype']) ? ' is-proto' : '' ?>" data-r style="--i:<?= $idx % 3 ?>">
            <div class="pvs-rel-top">
              <span class="pvs-rel-ic" aria-hidden="true"><?= icon($ex['icon'] ?? 'layers') ?></span>
              <span class="pvs-rel-badge<?= !empty($ex['is_prototype']) ? ' proto' : '' ?>"><?= e($ex['badge']) ?></span>
            </div>
            <h3><a href="<?= e($ex['url']) ?>"><?= e($ex['title']) ?></a></h3>
            <?php if (!empty($ex['summary'])): ?><p><?= e($ex['summary']) ?></p><?php endif; ?>
            <a class="pvs-rel-cta" href="<?= e($ex['url']) ?>"><?= e($ex['cta']) ?> <span aria-hidden="true">→</span></a>
          </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <?php if ($arts): ?>
    <section class="band pvs-rel-band pvs-rel-alt" aria-labelledby="pvs-svc-art-h">
      <div class="wrap">
        <div class="pvs-rel-head" data-r>
          <h2 id="pvs-svc-art-h"><?= e($hArticles) ?></h2>
          <p class="lead"><?= e($pArticles) ?></p>
        </div>
        <div class="pvs-rel-grid">
          <?php foreach ($arts as $idx => $art):
            $artHtml = blog_html($art, $tarifs, $slugs);
            $mins    = blog_minutes($artHtml);
          ?>
          <article class="pvs-rel-card" data-r style="--i:<?= $idx % 3 ?>">
            <div class="pvs-rel-top">
              <span class="pvs-rel-badge"><?= e((string)($art['cat'] ?? 'Blog')) ?></span>
              <span class="pvs-rel-meta"><?= $mins ?> <?= e(t('blg.read_min', 'min de lecture')) ?></span>
            </div>
            <h3><a href="/blog/<?= e($art['slug']) ?>"><?= e((string)($art['h1'] ?? $art['title'])) ?></a></h3>
            <?php if (!empty($art['desc'])): ?><p><?= e((string)$art['desc']) ?></p><?php endif; ?>
            <a class="pvs-rel-cta" href="/blog/<?= e($art['slug']) ?>"><?= e($readLbl) ?> <span aria-hidden="true">→</span></a>
          </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
    <?php endif; ?>
    <?php
  }
}

if (!function_exists('pvs_render_entity_related_blocks')) {
  /**
   * @param list<string> $serviceKeys
   * @param list<array<string,mixed>> $relatedArticles
   * @param list<array<string,mixed>> $examples
   */
  function pvs_render_entity_related_blocks(array $serviceKeys, array $relatedArticles, array $services, array $slugs, array $tarifs, bool $inContainer = false, array $examples = []): void {
    $lg = function_exists('pvs_current_lang') ? pvs_current_lang() : 'fr';
    $validSvcs = array_values(array_filter($serviceKeys, static fn(string $sk): bool => isset($services[$sk], $slugs[$sk])));
    if (!$validSvcs && !$relatedArticles && !$examples) return;

    $hSvc = count($validSvcs) > 1
      ? match ($lg) { 'en' => 'Associated services', 'it' => 'I servizi associati', default => 'Les services associés' }
      : match ($lg) { 'en' => 'Associated service', 'it' => 'Il servizio associato', default => 'Le service associé' };
    $hAlso = match ($lg) {
      'en' => 'Read also',
      'it' => 'Da leggere anche',
      default => 'À lire aussi',
    };
    $hEx = match ($lg) {
      'en' => 'Prototypes & interactive tools',
      'it' => 'Prototipi e strumenti interattivi',
      default => 'Prototypes & outils liés',
    };
    $viewSvcLbl = match ($lg) {
      'en' => 'View service & deliverables',
      'it' => 'Scopri il servizio',
      default => 'Découvrir le service',
    };
    $readLbl = match ($lg) {
      'en' => 'Read article',
      'it' => 'Leggi l’articolo',
      default => 'Lire l’article',
    };

    $openWrap  = $inContainer ? '<div class="pvs-rel-inline">' : '<section class="band pvs-rel-band"><div class="wrap">';
    $closeWrap = $inContainer ? '</div>' : '</div></section>';
    echo $openWrap;
    ?>
    <?php if ($validSvcs): ?>
    <div class="pvs-rel-block" data-r>
      <h2 class="pvs-rel-subh"><?= e($hSvc) ?></h2>
      <div class="pvs-rel-svc-grid<?= count($validSvcs) === 1 ? ' single' : '' ?>">
        <?php foreach ($validSvcs as $sk):
          $sv = $services[$sk];
          [$unit, $offers] = $tarifs[$sk] ?? ['', []];
          $minPrice = isset($offers[0][1]) ? (int)$offers[0][1] : 0;
        ?>
        <div class="pvs-rel-svc-card">
          <div class="pvs-rel-svc-main">
            <span class="pvs-rel-kicker"><?= e($hSvc) ?></span>
            <h3><a href="/<?= e($slugs[$sk]) ?>"><?= e($sv[0]) ?></a></h3>
            <p><?= e($sv[1]) ?></p>
          </div>
          <div class="pvs-rel-svc-side">
            <?php if ($minPrice > 0): ?>
            <p class="pvs-rel-price">
              <small><?= e(t('home.exp.from', 'À partir de')) ?></small>
              <strong><?= euro($minPrice) ?><?= $unit !== '' ? e($unit) : '' ?> <?= e(t('ct.s1.ht', 'HT')) ?></strong>
            </p>
            <?php endif; ?>
            <div class="pvs-rel-svc-btns">
              <a class="btn" href="/<?= e($slugs[$sk]) ?>"><?= e($viewSvcLbl) ?></a>
              <a class="btn alt" href="/tarifs#<?= e($sk) ?>"><?= e(t('home.hero.cta2', 'Voir les tarifs')) ?></a>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($examples): ?>
    <div class="pvs-rel-block" data-r>
      <h2 class="pvs-rel-subh"><?= e($hEx) ?></h2>
      <div class="pvs-rel-grid">
        <?php foreach ($examples as $idx => $ex): ?>
        <article class="pvs-rel-card<?= !empty($ex['is_prototype']) ? ' is-proto' : '' ?>">
          <div class="pvs-rel-top">
            <span class="pvs-rel-ic" aria-hidden="true"><?= icon($ex['icon'] ?? 'layers') ?></span>
            <span class="pvs-rel-badge<?= !empty($ex['is_prototype']) ? ' proto' : '' ?>"><?= e($ex['badge']) ?></span>
          </div>
          <h3><a href="<?= e($ex['url']) ?>"><?= e($ex['title']) ?></a></h3>
          <?php if (!empty($ex['summary'])): ?><p><?= e($ex['summary']) ?></p><?php endif; ?>
          <a class="pvs-rel-cta" href="<?= e($ex['url']) ?>"><?= e($ex['cta']) ?> <span aria-hidden="true">→</span></a>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($relatedArticles): ?>
    <div class="pvs-rel-block" data-r>
      <h2 class="pvs-rel-subh"><?= e($hAlso) ?></h2>
      <div class="pvs-rel-grid">
        <?php foreach ($relatedArticles as $idx => $art):
          $artHtml = blog_html($art, $tarifs, $slugs);
          $mins    = blog_minutes($artHtml);
        ?>
        <article class="pvs-rel-card">
          <div class="pvs-rel-top">
            <span class="pvs-rel-badge"><?= e((string)($art['cat'] ?? 'Blog')) ?></span>
            <span class="pvs-rel-meta"><?= $mins ?> <?= e(t('blg.read_min', 'min de lecture')) ?></span>
          </div>
          <h3><a href="/blog/<?= e($art['slug']) ?>"><?= e((string)($art['h1'] ?? $art['title'])) ?></a></h3>
          <?php if (!empty($art['desc'])): ?><p><?= e((string)$art['desc']) ?></p><?php endif; ?>
          <a class="pvs-rel-cta" href="/blog/<?= e($art['slug']) ?>"><?= e($readLbl) ?> <span aria-hidden="true">→</span></a>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
    <?php
    echo $closeWrap;
  }
}
