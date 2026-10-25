<?php
pvs_session_start();
if (empty($_SESSION['pvs_sim_csrf'])) {
  $_SESSION['pvs_sim_csrf'] = bin2hex(random_bytes(32));
}
require_once SRC_PATH.'/Cms/simulator.php';

$simSchema  = pvs_sim_schema($services, $tarifs, $slugs);
$simDefSvc  = (isset($_GET['service']) && is_string($_GET['service']) && isset($simSchema['services'][$_GET['service']])) ? $_GET['service'] : 'web';
$simDefault = pvs_sim_compute(['service' => $simDefSvc, 'tier' => (int)($simSchema['services'][$simDefSvc]['default_tier'] ?? 1), 'pages' => (int)($simSchema['services'][$simDefSvc]['pages_def'] ?? 5), 'options' => [], 'urgency' => 'standard', 'maintenance' => 'none'], $services, $tarifs, $slugs);
$simInitRef = 'EST-'.date('Ymd').'-'.strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
$simHeadingTag = $simHeadingTag ?? 'h2';
?>
<section class="sim-sec" id="simulateur" data-pvs-simulator data-endpoint="/simulateur-lead" data-csrf="<?= e($_SESSION['pvs_sim_csrf']) ?>" data-ref="<?= e($simInitRef) ?>">
  <div class="sim-ambient" aria-hidden="true">
    <span class="sim-glow g1"></span>
    <span class="sim-glow g2"></span>
  </div>

  <div class="wrap">
    <?php if (empty($simHideIntro)): ?>
    <header class="sim-intro" data-r>
      <p class="trf-kicker">Estimation instantanée</p>
      <<?= $simHeadingTag ?> class="sim-title">Simulateur interactif de <span class="trf-grad">budget &amp; délai</span> en temps réel</<?= $simHeadingTag ?>>
      <p class="lead sim-lead">Configurez votre projet en quelques clics à partir de notre catalogue officiel : visualisez immédiatement votre fourchette budgétaire, téléchargez votre devis estimatif en <strong>PDF</strong> ou transmettez-le en un clic à notre équipe.</p>
    </header>
    <?php endif; ?>

    <div class="sim-grid">
      <!-- COLONNE GAUCHE : CONFIGURATEUR EN 4 ÉTAPES -->
      <div class="sim-steps">

        <!-- ÉTAPE 1 : TYPE DE BESOIN -->
        <article class="sim-step-card" data-r>
          <div class="sim-step-head">
            <span class="sim-step-num">01</span>
            <div>
              <h3>Quel est votre besoin principal ?</h3>
              <p>Sélectionnez la nature du projet à chiffrer.</p>
            </div>
          </div>

          <div class="sim-svc-grid" role="radiogroup" aria-label="Choix du besoin principal" data-sim-services>
            <?php foreach ($simSchema['services'] as $sCode => $sCfg):
              $isDef = ($sCode === 'web');
              $startMin = (int)($sCfg['tiers'][0]['min'] ?? 0);
            ?>
            <button
              type="button"
              class="sim-svc-btn<?= $isDef ? ' is-active' : '' ?>"
              role="radio"
              aria-checked="<?= $isDef ? 'true' : 'false' ?>"
              data-sim-svc="<?= e($sCode) ?>"
            >
              <span class="sim-svc-ic"><?= icon($sCfg['icon']) ?></span>
              <span class="sim-svc-body">
                <strong><?= e($sCfg['short_label']) ?></strong>
                <small><?= e($sCfg['tagline']) ?></small>
                <span class="sim-svc-from">Dès <?= e(euro($startMin)) ?> HT</span>
              </span>
              <span class="sim-svc-check" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M5 12l4 4 10-10"/></svg>
              </span>
            </button>
            <?php endforeach; ?>
          </div>
        </article>

        <!-- ÉTAPE 2 : AMPLEUR & VOLUME -->
        <article class="sim-step-card" data-r>
          <div class="sim-step-head">
            <span class="sim-step-num">02</span>
            <div>
              <h3>Ampleur &amp; périmètre du projet</h3>
              <p>Choisissez le palier le plus proche de votre cible, puis affinez le volume.</p>
            </div>
          </div>

          <div class="sim-tier-grid" role="radiogroup" aria-label="Palier du projet" data-sim-tiers>
            <?php foreach ($simSchema['services']['web']['tiers'] as $tIdx => $tCfg):
              $tActive = ($tIdx === 1);
            ?>
            <button
              type="button"
              class="sim-tier-btn<?= $tActive ? ' is-active' : '' ?>"
              role="radio"
              aria-checked="<?= $tActive ? 'true' : 'false' ?>"
              data-sim-tier="<?= (int)$tIdx ?>"
            >
              <span class="sim-tier-top">
                <strong><?= e(trim($tCfg['name'])) ?></strong>
                <span class="sim-tier-price">Dès <?= e(euro((int)$tCfg['min'])) ?></span>
              </span>
              <small><?= e($tCfg['sub']) ?></small>
            </button>
            <?php endforeach; ?>
          </div>

          <div class="sim-pages-box" data-sim-pages-wrap>
            <div class="sim-pages-top">
              <label for="sim-pages-range" data-sim-pages-label><?= e($simSchema['services']['web']['pages_label']) ?></label>
              <output for="sim-pages-range" class="sim-pages-val" data-sim-pages-out>5 pages</output>
            </div>
            <input
              type="range"
              id="sim-pages-range"
              class="sim-range"
              min="1"
              max="20"
              step="1"
              value="5"
              data-sim-pages
            >
            <p class="sim-pages-hint" data-sim-pages-hint>Jusqu’à 6 pages sont déjà incluses sans surcoût dans ce palier.</p>
          </div>
        </article>

        <!-- ÉTAPE 3 : OPTIONS FONCTIONNELLES -->
        <article class="sim-step-card" data-r>
          <div class="sim-step-head">
            <span class="sim-step-num">03</span>
            <div>
              <h3>Fonctionnalités &amp; options à la carte</h3>
              <p>Activez uniquement les briques utiles à votre activité.</p>
            </div>
          </div>

          <div class="sim-opt-grid" data-sim-options>
            <?php foreach ($simSchema['options'] as $optKey => $optCfg):
              $optHidden = !empty($optCfg['only_for']) && is_array($optCfg['only_for']) && !in_array($simDefSvc, $optCfg['only_for'], true);
            ?>
            <button
              type="button"
              class="sim-opt-btn"
              aria-pressed="false"
              data-sim-opt="<?= e($optKey) ?>"<?= $optHidden ? ' hidden' : '' ?>
            >
              <span class="sim-opt-box" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M5 12l4 4 10-10"/></svg>
              </span>
              <span class="sim-opt-body">
                <span class="sim-opt-row">
                  <strong><?= e($optCfg['label']) ?></strong>
                  <span class="sim-opt-badge" data-sim-opt-badge>+<?= e(euro((int)$optCfg['min'])) ?></span>
                </span>
                <small><?= e($optCfg['desc']) ?></small>
              </span>
            </button>
            <?php endforeach; ?>
          </div>
        </article>

        <!-- ÉTAPE 4 : DÉLAI & MAINTENANCE MENSUELLE -->
        <article class="sim-step-card" data-r>
          <div class="sim-step-head">
            <span class="sim-step-num">04</span>
            <div>
              <h3>Cadence souhaitée &amp; suivi mensuel</h3>
              <p>Vous êtes 100 % propriétaire du code : la maintenance reste libre et sans engagement.</p>
            </div>
          </div>

          <p class="sim-sub-label" id="sim-urg-lbl">Rythme de réalisation</p>
          <div class="sim-urg-row" role="radiogroup" aria-labelledby="sim-urg-lbl" data-sim-urgencies>
            <?php foreach ($simSchema['urgencies'] as $uKey => $uCfg):
              $uAct = ($uKey === 'standard');
            ?>
            <button
              type="button"
              class="sim-urg-btn<?= $uAct ? ' is-active' : '' ?>"
              role="radio"
              aria-checked="<?= $uAct ? 'true' : 'false' ?>"
              data-sim-urg="<?= e($uKey) ?>"
            >
              <strong><?= e($uCfg['label']) ?></strong>
              <small><?= e($uCfg['sub']) ?></small>
            </button>
            <?php endforeach; ?>
          </div>

          <p class="sim-sub-label" id="sim-maint-lbl">Maintenance, sécurité &amp; évolutions (optionnel)</p>
          <div class="sim-maint-grid" role="radiogroup" aria-labelledby="sim-maint-lbl" data-sim-maint>
            <?php foreach ($simSchema['maintenance'] as $mIdx => $mCfg):
              $mAct = ($mCfg['id'] === 'none');
            ?>
            <button
              type="button"
              class="sim-maint-btn<?= $mAct ? ' is-active' : '' ?>"
              role="radio"
              aria-checked="<?= $mAct ? 'true' : 'false' ?>"
              data-sim-maint-id="<?= e($mCfg['id']) ?>"
            >
              <span class="sim-maint-top">
                <strong><?= e($mCfg['name']) ?></strong>
                <span class="sim-maint-price"><?= $mCfg['price'] > 0 ? e(euro((int)$mCfg['price'])).' HT/mois' : '0 € / mois' ?></span>
              </span>
              <small><?= e($mCfg['desc']) ?></small>
            </button>
            <?php endforeach; ?>
          </div>
        </article>

      </div>

      <!-- COLONNE DROITE : COCKPIT TEMPS RÉEL, ENVOI 1 CLIC & EXPORT PDF -->
      <aside class="sim-cockpit" aria-label="Estimation en temps réel">
        <div class="sim-summary-card">
          <div class="sim-sum-head">
            <div class="sim-sum-toprow">
              <span class="sim-live-pill"><i aria-hidden="true"></i> Calcul en direct</span>
              <div class="sim-tax-switch" role="group" aria-label="Affichage HT ou TTC">
                <button type="button" class="is-active" data-sim-tax="ht" aria-pressed="true">HT</button>
                <button type="button" data-sim-tax="ttc" aria-pressed="false">TTC</button>
              </div>
            </div>

            <p class="sim-sum-kicker" data-sim-svc-summary><?= e($simDefault['service_label'].' · Palier '.$simDefault['tier_name']) ?></p>
            <p class="sim-price-range" aria-live="polite">
              <span data-sim-min><?= e(euro((int)$simDefault['min_ht'])) ?></span>
              <span class="sim-price-sep">–</span>
              <span data-sim-max><?= e(euro((int)$simDefault['max_ht'])) ?></span>
              <small data-sim-tax-unit>HT</small>
            </p>
            <p class="sim-tax-sub" data-sim-tax-sub>
              Soit <?= e(euro((int)$simDefault['min_ttc'])) ?> à <?= e(euro((int)$simDefault['max_ttc'])) ?> TTC (TVA 20 %)
            </p>

            <div class="sim-kpis">
              <div class="sim-kpi">
                <span class="sim-kpi-lbl">Délai estimatif</span>
                <strong data-sim-delay><?= e($simDefault['delay_label']) ?></strong>
              </div>
              <div class="sim-kpi">
                <span class="sim-kpi-lbl">Maintenance</span>
                <strong data-sim-maint-summary>Autonomie (0 €)</strong>
              </div>
            </div>
          </div>

          <div class="sim-sum-body">
            <div class="sim-breakdown-head">
              <span>Récapitulatif de votre sélection</span>
              <button type="button" class="sim-reset-link" data-sim-reset>Réinitialiser</button>
            </div>
            <ul class="sim-lines" data-sim-lines>
              <?php foreach ($simDefault['lines'] as $l): ?>
              <li>
                <span><?= e($l['title']) ?></span>
                <b><?= e(euro((int)$l['min']).' – '.euro((int)$l['max'])) ?></b>
              </li>
              <?php endforeach; ?>
            </ul>

            <!-- Coordonnées pour l'envoi 1 clic en Demandes de devis ET personnalisation du PDF -->
            <form class="sim-lead-form" id="sim-lead-anchor" data-sim-lead-form novalidate>
              <div class="sim-form-head">
                <strong>Recevoir mon devis définitif &amp; personnaliser le PDF</strong>
                <small>Vos coordonnées pré-remplissent votre PDF et nous permettent de valider le chiffrage exact sous 24 h.</small>
              </div>

              <label class="sim-hp" aria-hidden="true">Ne pas remplir <input type="text" name="website" tabindex="-1" autocomplete="off"></label>

              <div class="sim-fields-2">
                <label class="sim-field">
                  <span>Nom &amp; prénom <em>*</em></span>
                  <input type="text" name="name" maxlength="190" autocomplete="name" placeholder="Claire Martin" required>
                </label>
                <label class="sim-field">
                  <span>Entreprise <i class="sim-opt">Optionnel</i></span>
                  <input type="text" name="company" maxlength="190" autocomplete="organization" placeholder="Nom de votre société">
                </label>
              </div>

              <div class="sim-fields-2">
                <label class="sim-field">
                  <span>E-mail professionnel <em>*</em></span>
                  <input type="email" name="email" maxlength="254" autocomplete="email" placeholder="vous@entreprise.fr" required>
                </label>
                <label class="sim-field">
                  <span>Téléphone <i class="sim-opt">Optionnel</i></span>
                  <input type="tel" name="phone" maxlength="30" autocomplete="tel" placeholder="06 12 34 56 78">
                </label>
              </div>

              <label class="sim-field">
                <span>Précisions sur votre projet <i class="sim-opt">Optionnel</i></span>
                <textarea name="note" rows="2" maxlength="1200" placeholder="Activité, site existant, objectifs particuliers…"></textarea>
              </label>

              <label class="sim-consent">
                <input type="checkbox" name="consent" value="1" required>
                <span>J’accepte d’être recontacté par Prime Vision Solutions au sujet de cette estimation (<a href="/confidentialite" target="_blank" rel="noopener noreferrer">confidentialité</a>).</span>
              </label>

              <div class="sim-cta-stack">
                <button type="submit" class="btn sim-submit-btn" data-sim-submit>
                  <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg>
                  <span>Envoyer mon estimation en 1 clic</span>
                </button>

                <button type="button" class="btn alt sim-pdf-btn" data-sim-pdf-btn>
                  <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M12 18v-6"/><path d="M9 15l3 3 3-3"/></svg>
                  <span>Télécharger le devis en PDF</span>
                </button>
              </div>

              <p class="sim-status" data-sim-status role="status" aria-live="polite" hidden></p>

              <p class="sim-full-contact">
                Vous préférez détailler votre cahier des charges ?
                <a href="/contact?service=web&amp;budget=m&amp;delai=court" data-sim-contact-link>Ouvrir le formulaire complet pré-rempli →</a>
              </p>
            </form>

            <!-- Formulaire natif invisible pour le téléchargement direct du binaire PDF -->
            <form method="post" action="/simulateur-pdf" class="sim-hp" data-sim-pdf-form>
              <input type="hidden" name="csrf" value="<?= e($_SESSION['pvs_sim_csrf']) ?>" data-sim-pdf-csrf>
              <input type="hidden" name="payload" value="" data-sim-pdf-payload>
            </form>
          </div>
        </div>
      </aside>
    </div>
  </div>

  <!-- Barre flottante mobile de synthèse temps réel -->
  <div class="sim-mobile-bar" data-sim-mobile-bar>
    <div class="sim-mob-info">
      <small data-sim-mob-delay><?= e($simDefault['delay_label']) ?></small>
      <strong data-sim-mob-range><?= e(euro((int)$simDefault['min_ht']).' – '.euro((int)$simDefault['max_ht']).' HT') ?></strong>
    </div>
    <div class="sim-mob-btns">
      <button type="button" class="sim-mob-pdf" data-sim-mob-pdf aria-label="Télécharger le devis PDF" title="Télécharger le devis PDF">PDF</button>
      <a href="#sim-lead-anchor" class="btn sim-mob-cta" data-sim-mob-go>Valider</a>
    </div>
  </div>

  <script type="application/json" data-sim-schema><?= json_encode($simSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</section>
