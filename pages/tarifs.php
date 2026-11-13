<?php
// Tarifs : sidebar de filtres (comme /realisations et /blog), cartes tarifaires premium,
// critères de chiffrage et FAQ structurée. Sans JavaScript, toutes les offres restent visibles.
$page    = 'tarifs';
$webType = 'CollectionPage';
$title   = t('trf.seo.title');
$desc    = t('trf.seo.desc');
$extraCss = ['/assets/css/tarifs.css'];
$trfLang = pvs_current_lang();

$ico = ['web'=>'globe', 'shop'=>'cart', 'app'=>'bolt', 'mobile'=>'smartphone', 'ai'=>'spark', 'data'=>'database', 'ux'=>'user', 'maint'=>'shield'];
$eyebrows = match ($trfLang) {
  'en' => [
    'web'    => 'Visibility & Lead Generation',
    'app'    => 'Business Software',
    'mobile' => 'iOS & Android Apps',
    'shop'   => 'Online Commerce',
    'ai'     => 'Time Savings & AI',
    'data'   => 'Analytics, ETL & BI',
    'ux'     => 'User Experience',
    'maint'  => 'Monitoring & Security',
  ],
  'it' => [
    'web'    => 'Visibilità & Acquisizione',
    'app'    => 'Software Aziendali',
    'mobile' => 'App iOS & Android',
    'shop'   => 'Commercio Online',
    'ai'     => 'Risparmio di Tempo & IA',
    'data'   => 'Analisi, ETL & BI',
    'ux'     => 'Esperienza Utente',
    'maint'  => 'Monitoraggio & Sicurezza',
  ],
  default => [
    'web'    => 'Présence & acquisition',
    'app'    => 'Outils métiers',
    'mobile' => 'Apps iOS & Android',
    'shop'   => 'Vente en ligne',
    'ai'     => 'Gain de temps & IA',
    'data'   => 'Analyse, ETL & BI',
    'ux'     => 'Expérience utilisateur',
    'maint'  => 'Suivi & sécurité',
  ],
};
$factors = [
  ['layers',  t('trf.fac.1.t'), t('trf.fac.1.d')],
  ['bolt',    t('trf.fac.2.t'), t('trf.fac.2.d')],
  ['message', t('trf.fac.3.t'), t('trf.fac.3.d')],
  ['spark',   t('trf.fac.4.t'), t('trf.fac.4.d')],
];
$pricingFaq = !empty($faq) ? $faq : [];

$totalOffers = 0;
foreach ($services as $sk => $_s) {
  $totalOffers += count($tarifs[$sk][1] ?? []);
}

$siteUrl = 'https://primevisionsolutions.fr';
$extraSchema = [
  '@type'      => 'FAQPage',
  '@id'        => pvs_canonical_for_lang($siteUrl.'/tarifs').'#faq',
  'mainEntity' => array_map(
    static fn(array $qa): array => [
      '@type'          => 'Question',
      'name'           => $qa[0],
      'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]],
    ],
    $pricingFaq
  ),
];

$wordOne  = t('trf.word_1', 'offre');
$wordMany = t('trf.word_n', 'offres');

include TEMPLATES_PATH.'/header.php'; ?>

<section class="band dark center trf-hero">
  <span class="orb o1" data-par="-.08"></span>
  <span class="orb o2" data-par=".06"></span>
  <span class="orb o3" data-par="-.04"></span>
  <div class="wrap" style="position:relative">
    <p class="trf-kicker" data-r><?= e(t('trf.kicker')) ?></p>
    <h1 class="post-h1" data-r style="--i:1"><?= e(t('trf.h1_1')) ?> <span class="trf-grad"><?= e(t('trf.h1_2')) ?></span></h1>
    <p class="lead" data-r style="--i:2"><?= e(t('trf.lead')) ?></p>
    <ul class="trf-badges" data-r style="--i:3" aria-label="<?= match ($trfLang) { 'en' => 'Key guarantees', 'it' => 'Garanzie', default => 'Garanties' } ?>">
      <li><?= icon('tag') ?><span><?= e(t('trf.bdg.1')) ?></span></li>
      <li><?= icon('check') ?><span><?= e(t('trf.bdg.2')) ?></span></li>
      <li><?= icon('layers') ?><span><?= e(t('trf.bdg.3')) ?></span></li>
      <li><?= icon('shield') ?><span><?= e(t('trf.bdg.4')) ?></span></li>
    </ul>
  </div>
</section>

<section class="trf-sec" id="catalogue">
  <div class="trf-bg" aria-hidden="true"><span class="trf-aura a1"></span><span class="trf-aura a2"></span></div>
  <div class="wrap trf-layout">

    <aside class="trf-side" aria-label="<?= match ($trfLang) { 'en' => 'Filter packages and pricing', 'it' => 'Filtra pacchetti e prezzi', default => 'Filtrer les offres et tarifs' } ?>">
      <div class="trf-panel">
        <label class="trf-search">
          <span class="sr"><?= e(t('trf.search_ph')) ?></span>
          <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
          <input type="search" id="trf-q" placeholder="<?= e(t('trf.search_ph')) ?>" autocomplete="off">
        </label>

        <p class="trf-h" id="trf-hc"><?= e(t('nav.services')) ?></p>
        <div class="trf-cats" role="group" aria-labelledby="trf-hc">
          <button type="button" class="trf-cat" data-cat="all" aria-pressed="true">
            <span class="trf-ic"><?= icon('layers') ?></span>
            <span class="trf-lab"><?= e(t('trf.all_offers')) ?></span>
            <span class="trf-n"><?= (int)$totalOffers ?></span>
          </button>
          <?php foreach ($services as $k => $s): $cnt = count($tarifs[$k][1] ?? []); if (!$cnt) continue; ?>
          <button type="button" class="trf-cat" data-cat="<?= e($k) ?>" aria-pressed="false">
            <span class="trf-ic"><?= icon($ico[$k] ?? 'spark') ?></span>
            <span class="trf-lab"><?= e($s[0]) ?></span>
            <span class="trf-n"><?= (int)$cnt ?></span>
          </button>
          <?php endforeach; ?>
        </div>

        <p class="trf-h" id="trf-hb"><?= e(t('trf.flt_bud_h', 'Budget & formule')) ?></p>
        <div class="trf-chips" role="group" aria-labelledby="trf-hb">
          <button type="button" class="trf-chip" data-pop="1" aria-pressed="false">
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3l2.4 5.4 5.9.6-4.4 3.9 1.3 5.8L12 15.7 6.8 18.7l1.3-5.8-4.4-3.9 5.9-.6z"/></svg>
            <span><?= e(t('svcp.popular', 'Le plus demandé')) ?></span>
          </button>
          <button type="button" class="trf-chip" data-budget="s" aria-pressed="false">≤ <?= e(euro(1500)) ?></button>
          <button type="button" class="trf-chip" data-budget="m" aria-pressed="false"><?= e(euro(1500)) ?> – <?= e(euro(4000)) ?></button>
          <button type="button" class="trf-chip" data-budget="l" aria-pressed="false">+ <?= e(euro(4000)) ?></button>
          <button type="button" class="trf-chip" data-budget="mth" aria-pressed="false"><?= e(t('trf.flt_mon', 'Forfaits mensuels')) ?></button>
        </div>

        <label class="trf-h" for="trf-sort" style="display:block"><?= e(t('trf.sort_h', 'Trier par')) ?></label>
        <select id="trf-sort">
          <option value="def"><?= e(t('trf.sort.def', 'Par catégorie (recommandé)')) ?></option>
          <option value="asc"><?= e(t('trf.sort.asc', 'Prix croissant')) ?></option>
          <option value="desc"><?= e(t('trf.sort.desc', 'Prix décroissant')) ?></option>
        </select>

        <button type="button" class="btn alt trf-reset" data-trf-reset hidden><?= e(t('trf.reset', 'Réinitialiser les filtres')) ?></button>
      </div>

      <div class="trf-cta">
        <h2><?= e(t('trf.side_h2')) ?></h2>
        <p><?= e(t('trf.side_p')) ?></p>
        <a class="btn" href="/contact"><?= e(t('nav.cta')) ?></a>
      </div>
    </aside>

    <div class="trf-main">
      <div class="trf-bar">
        <p class="trf-count" role="status" aria-live="polite">
          <b id="trf-num"><?= (int)$totalOffers ?></b>
          <span id="trf-word" data-one="<?= e($wordOne) ?>" data-many="<?= e($wordMany) ?>"><?= e($totalOffers > 1 ? $wordMany : $wordOne) ?></span>
        </p>
        <span class="trf-ht-pill"><?= e(t('trf.ht_pill')) ?></span>
      </div>

      <div class="trf-groups" id="trf-groups">
        <?php $orderIdx = 0; foreach ($services as $k => $s):
          [$unit, $offers] = $tarifs[$k] ?? ['', []];
          if (!$offers) continue; ?>
        <section class="trf-group" id="<?= e($k) ?>" data-group="<?= e($k) ?>">
          <header class="trf-ghead" data-r>
            <div class="trf-gtitle">
              <span class="trf-gic"><?= icon($ico[$k] ?? 'spark') ?></span>
              <div>
                <p class="trf-geyebrow"><?= e($eyebrows[$k] ?? match ($trfLang) { 'en' => 'Specialty', 'it' => 'Competenza', default => 'Expertise' }) ?></p>
                <h2><?= e($s[0]) ?></h2>
              </div>
            </div>
            <?php if (isset($slugs[$k])): ?>
            <a class="trf-glink" href="/<?= e($slugs[$k]) ?>">
              <span><?= e(t('trf.discover_btn', 'Découvrir le service')) ?></span>
              <span class="sr"> : <?= e($trfLang !== 'fr' ? $s[0] : (mb_strtolower(mb_substr($s[0], 0, 1)).mb_substr($s[0], 1))) ?></span>
              <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
            <?php endif; ?>
            <p class="trf-glead"><?= e($s[1]) ?></p>
            <?php if (!empty($s[2]) && is_array($s[2])): ?>
            <ul class="trf-gpillars" aria-label="<?= match ($trfLang) { 'en' => 'Included in '.e($s[0]), 'it' => 'Incluso in '.e($s[0]), default => 'Inclus dans notre approche '.e(mb_strtolower($s[0])) } ?>">
              <?php foreach ($s[2] as $pt): ?>
              <li><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12l4 4 10-10"/></svg><span><?= e($pt) ?></span></li>
              <?php endforeach; ?>
            </ul>
            <?php endif; ?>
          </header>

          <div class="trf-cards">
            <?php foreach ($offers as $j => $o):
              $isFeat = !empty($o[4]);
              $price  = (int)$o[1];
              $delay  = (string)$o[2];
              $pts    = is_array($o[3] ?? null) ? $o[3] : [];
              $bucket = $unit !== '' ? 'mth' : ($price <= 1500 ? 's' : ($price <= 4000 ? 'm' : 'l'));
              $qText  = mb_strtolower(implode(' ', [$s[0], $s[1], $o[0], (string)$price, $delay, implode(' ', $pts)]));
            ?>
            <article class="trf-card<?= $isFeat ? ' is-feat' : '' ?>"
              data-r style="--i:<?= (int)($j % 3) ?>"
              data-service="<?= e($k) ?>"
              data-order="<?= $orderIdx++ ?>"
              data-price="<?= $price ?>"
              data-budget="<?= e($bucket) ?>"
              data-pop="<?= $isFeat ? '1' : '0' ?>"
              data-q="<?= e($qText) ?>">

              <div class="trf-ctop">
                <span class="trf-svc-tag"><?= icon($ico[$k] ?? 'spark') ?><span><?= e($s[0]) ?></span></span>
                <span class="trf-tier"><?= e(t('trf.pkg_lbl', 'Formule')) ?> 0<?= (int)$j + 1 ?></span>
                <?php if ($isFeat): ?>
                <span class="trf-badge">
                  <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3l2 6 6 2-6 2-2 6-2-6-6-2 6-2z"/></svg>
                  <span><?= e(t('svcp.popular', 'Le plus demandé')) ?></span>
                </span>
                <?php endif; ?>
              </div>

              <h3><?= e($o[0]) ?></h3>

              <div class="trf-price-wrap">
                <span class="trf-from"><?= e(t('home.exp.from', 'À partir de')) ?></span>
                <p class="trf-price">
                  <span><?= e(euro($price)) ?></span>
                  <small class="trf-ht"><?= e($unit) ?> <?= e(t('ct.s1.ht', 'HT')) ?></small>
                </p>
                <p class="trf-delay">
                  <?php if ($delay !== ''): ?>
                  <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                  <span><?= e(t('trf.delay_lbl', 'Délai :')) ?> <b><?= e($delay) ?></b></span>
                  <?php else: ?>
                  <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/></svg>
                  <span><b><?= e(t('svcp.no_commit', 'Sans durée minimale')) ?></b></span>
                  <?php endif; ?>
                </p>
              </div>

              <div class="trf-sep" aria-hidden="true"></div>

              <ul class="trf-list">
                <?php foreach ($pts as $f): ?>
                <li>
                  <span class="trf-ck" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M5 12l4 4 10-10"/></svg></span>
                  <span><?= e($f) ?></span>
                </li>
                <?php endforeach; ?>
              </ul>

              <a class="btn trf-cta-btn<?= $isFeat ? '' : ' alt' ?>" href="/contact?service=<?= e($k) ?>&amp;offre=<?= urlencode($o[0]) ?>">
                <span><?= e(t('nav.cta', 'Demander un devis')) ?></span>
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                <span class="sr"> — <?= e($s[0]) ?>, <?= e($o[0]) ?></span>
              </a>
            </article>
            <?php endforeach; ?>
          </div>
        </section>
        <?php endforeach; ?>
      </div>

      <div class="trf-sorted" id="trf-sorted" hidden></div>

      <div class="trf-empty" id="trf-empty" hidden>
        <h2><?= e(t('trf.empty_h2', 'Aucune offre ne correspond')) ?></h2>
        <p><?= e(t('trf.empty_p', 'Essayez une autre catégorie, un autre budget ou retirez vos filtres.')) ?></p>
        <button type="button" class="btn" data-trf-reset><?= e(t('trf.empty_btn', 'Voir toutes les offres')) ?></button>
      </div>
    </div>

  </div>
</section>

<section class="band dark trf-factors">
  <div class="wrap">
    <p class="trf-eyebrow" data-r><?= e(t('trf.fac.eye')) ?></p>
    <h2 data-r><?= e(t('trf.fac.h2')) ?></h2>
    <p class="lead" data-r style="--i:1"><?= e(t('trf.fac.lead')) ?></p>
    <div class="trf-fgrid">
      <?php foreach ($factors as $fi => [$fic, $ft, $fd]): ?>
      <article class="trf-fcard" data-r style="--i:<?= $fi % 4 ?>">
        <span class="trf-fic"><?= icon($fic) ?></span>
        <h3><?= e($ft) ?></h3>
        <p><?= e($fd) ?></p>
      </article>
      <?php endforeach; ?>
    </div>
    <div class="trf-note-bar" data-r>
      <p><?= e(t('trf.note')) ?></p>
      <a class="btn" href="/contact"><?= e(t('nav.cta')) ?></a>
    </div>
  </div>
</section>

<section class="band trf-faq-sec">
  <div class="wrap trf-faq-wrap">
    <div class="trf-faq-intro" data-r>
      <p class="trf-eyebrow"><?= e(t('home.faq.h2')) ?></p>
      <h2><?= e(t('trf.faq.h2')) ?></h2>
      <p><?= e(t('trf.faq.p', 'Une hésitation entre deux formules ou une question sur le déroulement ? Échangeons simplement avant tout engagement.')) ?></p>
      <div class="actions">
        <a class="btn alt" href="/contact"><?= e(t('trf.faq.btn', 'Nous poser une question')) ?></a>
      </div>
      <div style="margin-top:1.5rem;border-radius:14px;overflow:hidden">
        <?= photo('tarifs', match ($trfLang) {
          'en' => 'Transparent starting price grid for website creation, custom apps and AI',
          'it' => 'Griglia prezzi trasparente per creazione siti web, applicazioni e IA',
          default => 'Grille de tarif création site internet, application sur mesure et maintenance Prime Vision',
        }, 'illus') ?>
      </div>
    </div>
    <div class="faq trf-faq" data-r style="--i:1">
      <?php foreach ($pricingFaq as $qi => [$qq, $qa]): ?>
      <details<?= $qi === 0 ? ' open' : '' ?>>
        <summary><?= e($qq) ?></summary>
        <p><?= e($qa) ?></p>
      </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="band cta-band dark center">
  <?= parallax_img('parallax-2', '-.05') ?>
  <div class="wrap">
    <h2 data-r><?= e(t('trf.cta.h2', 'Besoin d’un prix précis ?')) ?></h2>
    <p class="lead" data-r style="--i:1"><?= e(t('trf.cta.lead', 'Tous les tarifs sont indicatifs et hors taxes. Décrivez votre projet en quelques lignes : nous vous répondons avec un devis écrit détaillé.')) ?></p>
    <div class="actions" data-r style="--i:2">
      <a class="btn" href="/contact"><?= e(t('nav.cta', 'Demander un devis')) ?></a>
      <a class="btn alt" href="/realisations"><?= e(t('home.rz.cta', 'Voir nos réalisations')) ?></a>
    </div>
  </div>
</section>

<script src="/assets/js/tarifs.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/tarifs.js') ?>" defer></script>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
