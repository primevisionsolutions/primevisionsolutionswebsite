<?php
pvs_session_start();
if (empty($_SESSION['pvs_sim_csrf'])) {
  $_SESSION['pvs_sim_csrf'] = bin2hex(random_bytes(32));
}
require_once SRC_PATH.'/Cms/simulator.php';

$simLang    = pvs_current_lang();
$LS         = static fn(string $fr, string $en, string $it): string => match ($simLang) {
  'en'    => $en,
  'it'    => $it,
  default => $fr,
};
$simSchema  = pvs_sim_schema($services, $tarifs, $slugs);
$simDefSvc  = (isset($_GET['service']) && is_string($_GET['service']) && isset($simSchema['services'][$_GET['service']])) ? $_GET['service'] : 'web';
$simDefTier = (int)($simSchema['services'][$simDefSvc]['default_tier'] ?? 1);
$simDefPgs  = (int)($simSchema['services'][$simDefSvc]['pages_def'] ?? 5);
$simDefault = pvs_sim_compute(['service' => $simDefSvc, 'tier' => $simDefTier, 'pages' => $simDefPgs, 'options' => [], 'urgency' => 'standard', 'maintenance' => 'none'], $services, $tarifs, $slugs);
$simInitRef = 'EST-'.date('Ymd').'-'.strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
$simHeadingTag = $simHeadingTag ?? 'h2';
$htWord  = $LS('HT', 'ex-VAT', 'IVA escl.');
$ttcWord = $LS('TTC', 'incl. VAT', 'IVA incl.');
?>
<section class="sim-sec" id="simulateur" data-pvs-simulator data-endpoint="/simulateur-lead" data-csrf="<?= e($_SESSION['pvs_sim_csrf']) ?>" data-ref="<?= e($simInitRef) ?>">
  <div class="sim-ambient" aria-hidden="true">
    <span class="sim-glow g1"></span>
    <span class="sim-glow g2"></span>
  </div>

  <div class="wrap">
    <?php if (empty($simHideIntro)): ?>
    <header class="sim-intro" data-r>
      <p class="trf-kicker"><?= $LS('Estimation instantanée', 'Instant Estimate', 'Stima istantanea') ?></p>
      <<?= $simHeadingTag ?> class="sim-title"><?= $LS(
        'Simulateur interactif de <span class="trf-grad">budget &amp; délai</span> en temps réel',
        'Interactive real-time <span class="trf-grad">budget &amp; timeline</span> estimator',
        'Simulatore interattivo di <span class="trf-grad">budget &amp; tempistiche</span> in tempo reale'
      ) ?></<?= $simHeadingTag ?>>
      <p class="lead sim-lead"><?= $LS(
        'Configurez votre projet en quelques clics à partir de notre catalogue officiel : visualisez immédiatement votre fourchette budgétaire, téléchargez votre devis estimatif en <strong>PDF</strong> ou transmettez-le en un clic à notre équipe.',
        'Configure your project in a few clicks from our official catalog: preview your live budget range, download your branded <strong>PDF</strong> estimate or send it to our team in one click.',
        'Configura il tuo progetto in pochi clic a partire dal nostro catalogo ufficiale: visualizza subito la fascia di budget, scarica il preventivo estimativo in <strong>PDF</strong> o invialo con un clic al nostro team.'
      ) ?></p>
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
              <h3><?= $LS('Quel est votre besoin principal ?', 'What is your primary project?', 'Qual è il tuo progetto principale?') ?></h3>
              <p><?= $LS('Sélectionnez la nature du projet à chiffrer.', 'Select the type of digital project you want to estimate.', 'Seleziona la tipologia di progetto digitale da stimare.') ?></p>
            </div>
          </div>

          <div class="sim-svc-grid" role="radiogroup" aria-label="<?= $LS('Choix du besoin principal', 'Primary project type', 'Tipologia di progetto principale') ?>" data-sim-services>
            <?php foreach ($simSchema['services'] as $sCode => $sCfg):
              $isDef = ($sCode === $simDefSvc);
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
                <span class="sim-svc-from"><?= $LS('Dès ', 'From ', 'Da ') ?><?= e(euro($startMin)) ?> <?= e($htWord) ?></span>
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
              <h3><?= $LS('Ampleur &amp; périmètre du projet', 'Project scope & volume', 'Portata &amp; volume del progetto') ?></h3>
              <p><?= $LS('Choisissez le palier le plus proche de votre cible, puis affinez le volume.', 'Pick the tier closest to your target, then fine-tune the volume.', 'Scegli il livello più vicino al tuo obiettivo, poi affina il volume.') ?></p>
            </div>
          </div>

          <div class="sim-tier-grid" role="radiogroup" aria-label="<?= $LS('Palier du projet', 'Project tier', 'Livello del progetto') ?>" data-sim-tiers>
            <?php foreach ($simSchema['services'][$simDefSvc]['tiers'] as $tIdx => $tCfg):
              $tActive = ($tIdx === $simDefTier);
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
                <span class="sim-tier-price"><?= $LS('Dès ', 'From ', 'Da ') ?><?= e(euro((int)$tCfg['min'])) ?></span>
              </span>
              <small><?= e($tCfg['sub']) ?></small>
            </button>
            <?php endforeach; ?>
          </div>

          <div class="sim-pages-box" data-sim-pages-wrap<?= empty($simSchema['services'][$simDefSvc]['has_pages']) ? ' hidden' : '' ?>>
            <div class="sim-pages-top">
              <label for="sim-pages-range" data-sim-pages-label><?= e($simSchema['services'][$simDefSvc]['pages_label']) ?></label>
              <output for="sim-pages-range" class="sim-pages-val" data-sim-pages-out><?= (int)$simDefPgs ?> <?= $LS('pages', 'pages', 'pagine') ?></output>
            </div>
            <input
              type="range"
              id="sim-pages-range"
              class="sim-range"
              min="<?= (int)$simSchema['services'][$simDefSvc]['pages_min'] ?>"
              max="<?= (int)$simSchema['services'][$simDefSvc]['pages_max'] ?>"
              step="1"
              value="<?= (int)$simDefPgs ?>"
              data-sim-pages
            >
            <p class="sim-pages-hint" data-sim-pages-hint><?= $LS(
              'Jusqu’à 6 pages sont déjà incluses sans surcoût dans ce palier.',
              'Up to 6 pages are already included at no extra cost in this tier.',
              'Fino a 6 pagine sono già incluse senza costi aggiuntivi in questo livello.'
            ) ?></p>
          </div>
        </article>

        <!-- ÉTAPE 3 : OPTIONS FONCTIONNELLES -->
        <article class="sim-step-card" data-r>
          <div class="sim-step-head">
            <span class="sim-step-num">03</span>
            <div>
              <h3><?= $LS('Fonctionnalités &amp; options à la carte', 'Optional features &amp; add-ons', 'Funzionalità &amp; moduli opzionali') ?></h3>
              <p><?= $LS('Activez uniquement les briques utiles à votre activité.', 'Enable only the capabilities that matter for your business.', 'Attiva solo le funzionalità utili per la tua azienda.') ?></p>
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
              <h3><?= $LS('Cadence souhaitée &amp; suivi mensuel', 'Delivery pace & monthly care', 'Ritmo di consegna &amp; assistenza mensile') ?></h3>
              <p><?= $LS(
                'Vous êtes 100 % propriétaire du code : la maintenance reste libre et sans engagement.',
                'You own 100% of your code: ongoing maintenance is optional and contract-free.',
                'Sei proprietario al 100% del codice: la manutenzione continua è facoltativa e senza vincoli.'
              ) ?></p>
            </div>
          </div>

          <p class="sim-sub-label" id="sim-urg-lbl"><?= $LS('Rythme de réalisation', 'Delivery schedule', 'Pianificazione di consegna') ?></p>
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

          <p class="sim-sub-label" id="sim-maint-lbl"><?= $LS('Maintenance, sécurité &amp; évolutions (optionnel)', 'Maintenance, security & updates (optional)', 'Manutenzione, sicurezza &amp; aggiornamenti (opzionale)') ?></p>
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
                <span class="sim-maint-price"><?= $mCfg['price'] > 0 ? e(euro((int)$mCfg['price'])).' '.$LS('HT/mois', 'ex-VAT/mo', 'IVA escl./mese') : $LS('0 € / mois', '€0 / mo', '0 € / mese') ?></span>
              </span>
              <small><?= e($mCfg['desc']) ?></small>
            </button>
            <?php endforeach; ?>
          </div>
        </article>

      </div>

      <!-- COLONNE DROITE : COCKPIT TEMPS RÉEL, ENVOI 1 CLIC & EXPORT PDF -->
      <aside class="sim-cockpit" aria-label="<?= $LS('Estimation en temps réel', 'Real-time estimate', 'Stima in tempo reale') ?>">
        <div class="sim-summary-card">
          <div class="sim-sum-head">
            <div class="sim-sum-toprow">
              <span class="sim-live-pill"><i aria-hidden="true"></i> <?= $LS('Calcul en direct', 'Live calculation', 'Calcolo in tempo reale') ?></span>
              <div class="sim-tax-switch" role="group" aria-label="<?= $LS('Affichage HT ou TTC', 'Display ex-VAT or incl. VAT', 'Visualizza IVA escl. o IVA incl.') ?>">
                <button type="button" class="is-active" data-sim-tax="ht" aria-pressed="true"><?= e($htWord) ?></button>
                <button type="button" data-sim-tax="ttc" aria-pressed="false"><?= e($ttcWord) ?></button>
              </div>
            </div>

            <p class="sim-sum-kicker" data-sim-svc-summary><?= e($simDefault['service_label'].' · '.$LS('Palier ', 'Tier ', 'Livello ').$simDefault['tier_name']) ?></p>
            <p class="sim-price-range" aria-live="polite">
              <span data-sim-min><?= e(euro((int)$simDefault['min_ht'])) ?></span>
              <span class="sim-price-sep">–</span>
              <span data-sim-max><?= e(euro((int)$simDefault['max_ht'])) ?></span>
              <small data-sim-tax-unit><?= e($htWord) ?></small>
            </p>
            <p class="sim-tax-sub" data-sim-tax-sub>
              <?= $LS(
                'Soit '.e(euro((int)$simDefault['min_ttc'])).' à '.e(euro((int)$simDefault['max_ttc'])).' TTC (TVA 20 %)',
                'i.e. '.e(euro((int)$simDefault['min_ttc'])).' to '.e(euro((int)$simDefault['max_ttc'])).' incl. VAT (20% VAT)',
                'Ovvero da '.e(euro((int)$simDefault['min_ttc'])).' a '.e(euro((int)$simDefault['max_ttc'])).' IVA incl. (IVA 20%)'
              ) ?>
            </p>

            <div class="sim-kpis">
              <div class="sim-kpi">
                <span class="sim-kpi-lbl"><?= $LS('Délai estimatif', 'Estimated timeline', 'Tempistiche stimate') ?></span>
                <strong data-sim-delay><?= e($simDefault['delay_label']) ?></strong>
              </div>
              <div class="sim-kpi">
                <span class="sim-kpi-lbl"><?= $LS('Maintenance', 'Maintenance', 'Manutenzione') ?></span>
                <strong data-sim-maint-summary><?= $LS('Autonomie (0 €)', 'Self-managed (€0)', 'Autonomia (0 €)') ?></strong>
              </div>
            </div>
          </div>

          <div class="sim-sum-body">
            <div class="sim-breakdown-head">
              <span><?= $LS('Récapitulatif de votre sélection', 'Your selected breakdown', 'Riepilogo della tua selezione') ?></span>
              <button type="button" class="sim-reset-link" data-sim-reset><?= $LS('Réinitialiser', 'Reset', 'Reimposta') ?></button>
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
                <strong><?= $LS('Recevoir mon devis définitif &amp; personnaliser le PDF', 'Receive my exact quote &amp; personalize my PDF', 'Ricevi il preventivo definitivo &amp; personalizza il PDF') ?></strong>
                <small><?= $LS(
                  'Vos coordonnées pré-remplissent votre PDF et nous permettent de valider le chiffrage exact sous 24 h.',
                  'Your details personalize your PDF and let our team confirm an exact fixed quote within 24h.',
                  'I tuoi recapiti personalizzano il PDF e permettono al nostro team di confermare il preventivo esatto entro 24h.'
                ) ?></small>
              </div>

              <label class="sim-hp" aria-hidden="true">Leave blank <input type="text" name="website" tabindex="-1" autocomplete="off"></label>

              <div class="sim-fields-2">
                <label class="sim-field">
                  <span><?= e(t('cnt.f_name', 'Nom & prénom')) ?> <em>*</em></span>
                  <input type="text" name="name" maxlength="190" autocomplete="name" placeholder="<?= $LS('Claire Martin', 'Alex Morgan', 'Marco Rossi') ?>" required>
                </label>
                <label class="sim-field">
                  <span><?= e(t('ct.f_comp', 'Entreprise')) ?> <i class="sim-opt"><?= e(t('ct.opt_lbl', 'Optionnel')) ?></i></span>
                  <input type="text" name="company" maxlength="190" autocomplete="organization" placeholder="<?= $LS('Nom de votre société', 'Your company name', 'Nome della tua azienda') ?>">
                </label>
              </div>

              <div class="sim-fields-2">
                <label class="sim-field">
                  <span><?= $LS('E-mail professionnel', 'Work email', 'E-mail aziendale') ?> <em>*</em></span>
                  <input type="email" name="email" maxlength="254" autocomplete="email" placeholder="<?= $LS('vous@entreprise.fr', 'you@company.com', 'nome@azienda.it') ?>" required>
                </label>
                <label class="sim-field">
                  <span><?= e(t('cnt.f_phone', 'Téléphone')) ?> <i class="sim-opt"><?= e(t('ct.opt_lbl', 'Optionnel')) ?></i></span>
                  <input type="tel" name="phone" maxlength="30" autocomplete="tel" placeholder="<?= $LS('06 12 34 56 78', '+33 6 12 34 56 78', '+39 333 123 4567') ?>">
                </label>
              </div>

              <label class="sim-field">
                <span><?= $LS('Précisions sur votre projet', 'Project notes', 'Note sul progetto') ?> <i class="sim-opt"><?= e(t('ct.opt_lbl', 'Optionnel')) ?></i></span>
                <textarea name="note" rows="2" maxlength="1200" placeholder="<?= $LS('Activité, site existant, objectifs particuliers…', 'Industry, current website, key objectives…', 'Settore, sito attuale, obiettivi specifici…') ?>"></textarea>
              </label>

              <label class="sim-consent">
                <input type="checkbox" name="consent" value="1" required>
                <span><?= $LS(
                  'J’accepte d’être recontacté par Prime Vision Solutions au sujet de cette estimation (<a href="/confidentialite" target="_blank" rel="noopener noreferrer">confidentialité</a>).',
                  'I agree to be contacted by Prime Vision Solutions regarding this estimate (<a href="/confidentialite" target="_blank" rel="noopener noreferrer">privacy policy</a>).',
                  'Accetto di essere ricontattato da Prime Vision Solutions in merito a questa stima (<a href="/confidentialite" target="_blank" rel="noopener noreferrer">privacy</a>).'
                ) ?></span>
              </label>

              <div class="sim-cta-stack">
                <button type="submit" class="btn sim-submit-btn" data-sim-submit>
                  <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg>
                  <span><?= $LS('Envoyer mon estimation en 1 clic', 'Send my estimate in 1 click', 'Invia la mia stima in 1 clic') ?></span>
                </button>

                <button type="button" class="btn alt sim-pdf-btn" data-sim-pdf-btn>
                  <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M12 18v-6"/><path d="M9 15l3 3 3-3"/></svg>
                  <span><?= $LS('Télécharger le devis en PDF', 'Download PDF estimate', 'Scarica il preventivo in PDF') ?></span>
                </button>
              </div>

              <p class="sim-status" data-sim-status role="status" aria-live="polite" hidden></p>

              <p class="sim-full-contact">
                <?= $LS('Vous préférez détailler votre cahier des charges ?', 'Prefer to share a detailed project brief?', 'Preferisci inviare un capitolato dettagliato?') ?>
                <a href="/contact?service=<?= e($simDefSvc) ?>&amp;budget=m&amp;delai=court" data-sim-contact-link><?= $LS('Ouvrir le formulaire complet pré-rempli →', 'Open pre-filled full quote form →', 'Apri il modulo completo precompilato →') ?></a>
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
      <strong data-sim-mob-range><?= e(euro((int)$simDefault['min_ht']).' – '.euro((int)$simDefault['max_ht']).' '.$htWord) ?></strong>
    </div>
    <div class="sim-mob-btns">
      <button type="button" class="sim-mob-pdf" data-sim-mob-pdf aria-label="<?= $LS('Télécharger le devis PDF', 'Download PDF estimate', 'Scarica il preventivo PDF') ?>" title="<?= $LS('Télécharger le devis PDF', 'Download PDF estimate', 'Scarica il preventivo PDF') ?>">PDF</button>
      <a href="#sim-lead-anchor" class="btn sim-mob-cta" data-sim-mob-go><?= $LS('Valider', 'Confirm', 'Conferma') ?></a>
    </div>
  </div>

  <script type="application/json" data-sim-schema><?= json_encode($simSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</section>
