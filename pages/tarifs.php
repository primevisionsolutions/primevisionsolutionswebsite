<?php
// Tarifs : sidebar de filtres (comme /realisations et /blog), cartes tarifaires premium,
// critères de chiffrage et FAQ structurée. Sans JavaScript, toutes les offres restent visibles.
$page    = 'tarifs';
$webType = 'CollectionPage';
$title   = 'Tarifs création site web, application et chatbot IA | Prime Vision';
$desc    = 'Consultez nos tarifs indicatifs HT : création de site internet professionnel, boutique en ligne, application sur mesure, chatbot IA et maintenance. Devis gratuit.';
$extraCss = ['/assets/css/tarifs.css', '/assets/css/simulator.css'];

$ico = ['web'=>'globe', 'shop'=>'cart', 'app'=>'bolt', 'ai'=>'spark', 'ux'=>'user', 'maint'=>'shield'];
$eyebrows = [
  'web'   => 'Présence & acquisition',
  'app'   => 'Outils métiers',
  'shop'  => 'Vente en ligne',
  'ai'    => 'Gain de temps & IA',
  'ux'    => 'Expérience utilisateur',
  'maint' => 'Suivi & sécurité',
];
$factors = [
  ['layers',  'L’ampleur du projet',      'Nombre de pages, d’écrans, de gabarits sur mesure ou de références produits à prévoir dans votre catalogue.'],
  ['bolt',    'Les fonctions spécifiques', 'Paiement en ligne, comptes et droits d’accès, espace client ou connexions à vos logiciels existants.'],
  ['message', 'Les contenus',              'Textes et visuels fournis par vos soins, ou rédigés, structurés et préparés avec notre accompagnement.'],
  ['spark',   'Les délais souhaités',      'Un calendrier standard planifié ensemble, ou une échéance serrée demandant une organisation dédiée.'],
];
$pricingFaq = [
  ['Pourquoi les prix sont-ils indiqués « à partir de » ?', 'Chaque projet est différent. Le prix de départ correspond au périmètre de base détaillé dans la formule ; le devis écrit fixe ensuite le prix exact après un premier échange.'],
  ['Le devis est-il gratuit et sans engagement ?', 'Oui, intégralement. Vous recevez une première analyse et un devis écrit détaillé avant tout démarrage, puis vous décidez librement.'],
  ['Les prix affichés incluent-ils la TVA ?', 'Non, tous les montants publiés sur cette page sont indiqués hors taxes (HT). Le devis précise le montant HT et TTC.'],
  ['Comment choisir entre deux formules ?', 'Décrivez simplement votre besoin : nous vous orientons vers la formule la plus juste, ou vers une proposition sur mesure si votre projet sort du cadre standard.'],
  ['La maintenance est-elle obligatoire après la mise en ligne ?', 'Non. Vous êtes propriétaire du code et des accès : vous pouvez gérer votre outil en interne ou nous confier son suivi via un forfait mensuel sans durée minimale imposée.'],
];

$totalOffers = 0;
foreach ($services as $sk => $_s) {
  $totalOffers += count($tarifs[$sk][1] ?? []);
}

$siteUrl = 'https://primevisionsolutions.fr';
$extraSchema = [
  '@type'      => 'FAQPage',
  '@id'        => $siteUrl.'/tarifs#faq',
  'mainEntity' => array_map(
    static fn(array $qa): array => [
      '@type'          => 'Question',
      'name'           => $qa[0],
      'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]],
    ],
    $pricingFaq
  ),
];

include TEMPLATES_PATH.'/header.php'; ?>

<section class="band dark center trf-hero">
  <span class="orb o1" data-par="-.08"></span>
  <span class="orb o2" data-par=".06"></span>
  <span class="orb o3" data-par="-.04"></span>
  <div class="wrap" style="position:relative">
    <p class="trf-kicker" data-r>Grille tarifaire</p>
    <h1 class="post-h1" data-r style="--i:1">Tarifs de création de site web, boutique en ligne, application et <span class="trf-grad">chatbot IA</span></h1>
    <p class="lead" data-r style="--i:2">Des prix clairs, dès le départ. Chaque formule indique un prix de départ HT et un délai indicatif. Votre devis écrit fixe le prix exact, sans engagement.</p>
    <ul class="trf-badges" data-r style="--i:3" aria-label="Nos garanties tarifaires">
      <li><?= icon('tag') ?><span>Tarifs publics hors taxes</span></li>
      <li><?= icon('check') ?><span>Devis gratuit &amp; sans engagement</span></li>
      <li><?= icon('layers') ?><span>Validation étape par étape</span></li>
      <li><?= icon('shield') ?><span>Code &amp; accès 100 % à vous</span></li>
    </ul>
    <div class="actions" data-r style="--i:4" style="justify-content:center;margin-top:1.8rem">
      <a class="btn" href="#simulateur">Simuler mon budget en direct</a>
      <a class="btn alt" href="#catalogue">Parcourir toutes les formules</a>
    </div>
  </div>
</section>

<section class="trf-sec" id="catalogue">
  <div class="trf-bg" aria-hidden="true"><span class="trf-aura a1"></span><span class="trf-aura a2"></span></div>
  <div class="wrap trf-layout">

    <aside class="trf-side" aria-label="Filtrer les offres et tarifs">
      <div class="trf-panel">
        <label class="trf-search">
          <span class="sr">Rechercher une offre ou une fonctionnalité</span>
          <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
          <input type="search" id="trf-q" placeholder="Rechercher une offre…" autocomplete="off">
        </label>

        <p class="trf-h" id="trf-hc">Catégories</p>
        <div class="trf-cats" role="group" aria-labelledby="trf-hc">
          <button type="button" class="trf-cat" data-cat="all" aria-pressed="true">
            <span class="trf-ic"><?= icon('layers') ?></span>
            <span class="trf-lab">Toutes les offres</span>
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

        <p class="trf-h" id="trf-hb">Budget &amp; formule</p>
        <div class="trf-chips" role="group" aria-labelledby="trf-hb">
          <button type="button" class="trf-chip" data-pop="1" aria-pressed="false">
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3l2.4 5.4 5.9.6-4.4 3.9 1.3 5.8L12 15.7 6.8 18.7l1.3-5.8-4.4-3.9 5.9-.6z"/></svg>
            <span>Le plus demandé</span>
          </button>
          <button type="button" class="trf-chip" data-budget="s" aria-pressed="false">≤ <?= e(euro(1500)) ?></button>
          <button type="button" class="trf-chip" data-budget="m" aria-pressed="false"><?= e(euro(1500)) ?> – <?= e(euro(4000)) ?></button>
          <button type="button" class="trf-chip" data-budget="l" aria-pressed="false">+ <?= e(euro(4000)) ?></button>
          <button type="button" class="trf-chip" data-budget="mth" aria-pressed="false">Forfaits mensuels</button>
        </div>

        <label class="trf-h" for="trf-sort" style="display:block">Trier par</label>
        <select id="trf-sort">
          <option value="def">Par catégorie (recommandé)</option>
          <option value="asc">Prix croissant</option>
          <option value="desc">Prix décroissant</option>
        </select>

        <button type="button" class="btn alt trf-reset" data-trf-reset hidden>Réinitialiser les filtres</button>
      </div>

      <div class="trf-cta">
        <h2>Simuler votre budget</h2>
        <p>Configurez vos options en direct, téléchargez votre devis estimatif en PDF ou envoyez-le en 1 clic.</p>
        <a class="btn" href="#simulateur">Ouvrir le simulateur</a>
      </div>
    </aside>

    <div class="trf-main">
      <div class="trf-bar">
        <p class="trf-count" role="status" aria-live="polite">
          <b id="trf-num"><?= (int)$totalOffers ?></b>
          <span id="trf-word">offre<?= $totalOffers > 1 ? 's' : '' ?></span>
          <span class="trf-sub" id="trf-sub">réparties sur <?= count($services) ?> expertises</span>
        </p>
        <span class="trf-ht-pill">Prix de départ hors taxes (HT)</span>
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
                <p class="trf-geyebrow"><?= e($eyebrows[$k] ?? 'Expertise') ?></p>
                <h2><?= e($s[0]) ?></h2>
              </div>
            </div>
            <?php if (isset($slugs[$k])): ?>
            <a class="trf-glink" href="/<?= e($slugs[$k]) ?>">
              <span>Découvrir le service</span>
              <span class="sr"> : <?= e(mb_strtolower(mb_substr($s[0], 0, 1)).mb_substr($s[0], 1)) ?></span>
              <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
            <?php endif; ?>
            <p class="trf-glead"><?= e($s[1]) ?></p>
            <?php if (!empty($s[2]) && is_array($s[2])): ?>
            <ul class="trf-gpillars" aria-label="Inclus dans notre approche <?= e(mb_strtolower($s[0])) ?>">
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
                <span class="trf-tier">Formule 0<?= (int)$j + 1 ?></span>
                <?php if ($isFeat): ?>
                <span class="trf-badge">
                  <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3l2 6 6 2-6 2-2 6-2-6-6-2 6-2z"/></svg>
                  <span>Le plus demandé</span>
                </span>
                <?php endif; ?>
              </div>

              <h3><?= e($o[0]) ?></h3>

              <div class="trf-price-wrap">
                <span class="trf-from">À partir de</span>
                <p class="trf-price">
                  <span><?= e(euro($price)) ?></span>
                  <small class="trf-ht"><?= e($unit) ?> HT</small>
                </p>
                <p class="trf-delay">
                  <?php if ($delay !== ''): ?>
                  <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                  <span>Délai : <b><?= e($delay) ?></b></span>
                  <?php else: ?>
                  <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/></svg>
                  <span><b>Sans durée minimale</b></span>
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
                <span>Demander un devis</span>
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                <span class="sr"> pour <?= e($s[0]) ?>, offre <?= e($o[0]) ?></span>
              </a>
            </article>
            <?php endforeach; ?>
          </div>
        </section>
        <?php endforeach; ?>
      </div>

      <div class="trf-sorted" id="trf-sorted" hidden></div>

      <div class="trf-empty" id="trf-empty" hidden>
        <h2>Aucune offre ne correspond</h2>
        <p>Essayez une autre catégorie, un autre budget ou retirez vos filtres.</p>
        <button type="button" class="btn" data-trf-reset>Voir toutes les offres</button>
      </div>
    </div>

  </div>
</section>

<?php include TEMPLATES_PATH.'/budget-simulator.php'; ?>

<section class="band dark trf-factors">
  <div class="wrap">
    <p class="trf-eyebrow" data-r>Transparence</p>
    <h2 data-r>Ce qui fait varier le prix d’un projet</h2>
    <p class="lead" data-r style="--i:1">Les prix affichés sont des tarifs de départ correspondant à un périmètre précis. Votre devis tient compte de quatre éléments principaux.</p>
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
      <p><strong>Bon à savoir :</strong> tous les prix sont indiqués hors taxes. Les frais de tiers éventuels (nom de domaine, hébergement, licences, commissions de paiement) sont systématiquement précisés dans le devis.</p>
      <a class="btn" href="/contact">Chiffrer mon projet</a>
    </div>
  </div>
</section>

<section class="band trf-faq-sec">
  <div class="wrap trf-faq-wrap">
    <div class="trf-faq-intro" data-r>
      <p class="trf-eyebrow">Questions fréquentes</p>
      <h2>Tout savoir sur nos tarifs</h2>
      <p>Une hésitation entre deux formules ou une question sur le déroulement ? Échangeons simplement avant tout engagement.</p>
      <div class="actions">
        <a class="btn alt" href="/contact">Nous poser une question</a>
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
    <h2 data-r>Besoin d’un prix précis ?</h2>
    <p class="lead" data-r style="--i:1">Tous les tarifs sont indicatifs et hors taxes. Décrivez votre projet en quelques lignes : nous vous répondons avec un devis écrit détaillé.</p>
    <div class="actions" data-r style="--i:2">
      <a class="btn" href="/contact">Demander un devis</a>
      <a class="btn alt" href="/realisations">Voir nos réalisations</a>
    </div>
  </div>
</section>

<script src="/assets/js/tarifs.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/tarifs.js') ?>" defer></script>
<script src="/assets/js/simulator.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/simulator.js') ?>" defer></script>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
