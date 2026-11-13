<?php
declare(strict_types=1);

require_once SRC_PATH.'/Cms/careers.php';
require_once SRC_PATH.'/Admin/users.php';

pvs_session_start();
if (empty($_SESSION['car_csrf'])) {
  $_SESSION['car_csrf'] = bin2hex(random_bytes(16));
}

$curLang  = pvs_current_lang();
$slugReq  = isset($_GET['j']) && is_scalar($_GET['j']) ? careers_clean_slug((string)$_GET['j']) : '';
$pubAdmin = pvs_public_admin();
$canPreviewDraft = !empty($pubAdmin);

$offer = $slugReq !== '' ? careers_offer_find($slugReq, !$canPreviewDraft, $curLang) : null;
if (!$offer || (!$canPreviewDraft && ($offer['status'] ?? '') !== 'published')) {
  http_response_code(404);
  require ROOT_PATH.'/pages/404.php';
  return;
}

// Offre de référence (FR) pour conserver l'intitulé officiel dans la base RH tout en localisant l'affichage
$offerFr = careers_offer_raw_find($offer['slug']) ?? $offer;

$post = static fn(string $k): string => isset($_POST[$k]) && is_scalar($_POST[$k]) ? (string)$_POST[$k] : '';
$one  = static fn(string $s): string => trim((string)preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $s));

$v = [
  'civility'   => '',
  'last_name'  => '',
  'first_name' => '',
  'phone'      => '',
  'email'      => '',
  'message'    => '',
];
$err = [];
$okData = null;

// Messages d'erreur localisés (FR / EN / IT)
$msgErr = [
  'session' => match ($curLang) {
    'en' => 'Your session expired. Please reload the page and submit your application again.',
    'it' => 'La sessione è scaduta. Ricarica la pagina e invia nuovamente la candidatura.',
    default => 'Votre session a expiré. Rechargez la page puis renvoyez votre candidature.',
  },
  'rate' => match ($curLang) {
    'en' => 'Too many applications submitted recently. Please wait a few minutes before trying again.',
    'it' => 'Troppe candidature inviate di recente. Attendi qualche minuto prima di riprovare.',
    default => 'Trop de candidatures envoyées récemment. Veuillez patienter quelques minutes.',
  },
  'closed' => match ($curLang) {
    'en' => 'This position is currently closed to new applications.',
    'it' => 'Questa posizione non accetta più nuove candidature.',
    default => 'Cette offre est actuellement clôturée aux nouvelles candidatures.',
  },
  'last_name' => match ($curLang) {
    'en' => 'Please enter your last name.',
    'it' => 'Inserisci il tuo cognome.',
    default => 'Veuillez indiquer votre nom.',
  },
  'first_name' => match ($curLang) {
    'en' => 'Please enter your first name.',
    'it' => 'Inserisci il tuo nome.',
    default => 'Veuillez indiquer votre prénom.',
  },
  'phone' => match ($curLang) {
    'en' => 'Please enter a valid phone number.',
    'it' => 'Inserisci un numero di telefono valido.',
    default => 'Veuillez indiquer un numéro de téléphone valide.',
  },
  'email' => match ($curLang) {
    'en' => 'Please enter a valid email address.',
    'it' => 'Inserisci un indirizzo email valido.',
    default => 'Veuillez indiquer une adresse e-mail valide.',
  },
  'cv_missing' => match ($curLang) {
    'en' => 'Please attach your resume / CV (PDF, DOC or DOCX).',
    'it' => 'Allega il tuo CV (PDF, DOC o DOCX).',
    default => 'Veuillez joindre votre CV (format PDF, DOC ou DOCX).',
  },
  'cv_size' => match ($curLang) {
    'en' => 'Your CV exceeds the 5 MB maximum size.',
    'it' => 'Il file del CV supera la dimensione massima consentita di 5 MB.',
    default => 'Votre CV dépasse la taille maximale autorisée (5 Mo).',
  },
  'cv_format' => match ($curLang) {
    'en' => 'Unsupported file format. Please upload a valid PDF, DOC or DOCX file.',
    'it' => 'Formato non supportato. Carica un file PDF, DOC o DOCX valido.',
    default => 'Format non accepté. Veuillez déposer un fichier PDF, DOC ou DOCX valide.',
  },
  'cv_upload' => match ($curLang) {
    'en' => 'An error occurred while uploading your CV. Please select the file again.',
    'it' => 'Errore durante il caricamento del CV. Seleziona nuovamente il file.',
    default => 'Le téléversement du CV a échoué. Veuillez sélectionner à nouveau votre fichier.',
  },
  'captcha' => match ($curLang) {
    'en' => 'Incorrect verification answer. Please solve the new math check.',
    'it' => 'Risposta di verifica non corretta. Risolvi il nuovo calcolo.',
    default => 'Réponse anti-robot incorrecte. Veuillez résoudre le nouveau calcul.',
  },
  'consent' => match ($curLang) {
    'en' => 'Please check the consent box to submit your application.',
    'it' => 'Spunta la casella di consenso per inviare la candidatura.',
    default => 'Veuillez cocher la case de consentement RGPD pour envoyer votre candidature.',
  },
  'save' => match ($curLang) {
    'en' => 'Unable to save your application right now. Please try again shortly.',
    'it' => 'Impossibile registrare la candidatura in questo momento. Riprova tra poco.',
    default => 'Votre candidature n’a pas pu être enregistrée. Réessayez dans quelques instants.',
  },
];

$redirectSuccess = static function () use ($offer): never {
  header('Location: '.PVS_BASE.'/carrieres/'.$offer['slug'].'?candidature=1#postuler', true, 303);
  exit;
};

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  $v['civility']   = in_array($post('civility'), ['M.', 'Mme'], true) ? $post('civility') : '';
  $v['last_name']  = $one($post('last_name'));
  $v['first_name'] = $one($post('first_name'));
  $v['phone']      = $one($post('phone'));
  $v['email']      = strtolower($one($post('email')));
  $v['message']    = trim((string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', str_replace("\r\n", "\n", $post('message'))));

  if (!hash_equals((string)$_SESSION['car_csrf'], $post('csrf'))) {
    $err['form'] = $msgErr['session'];
  } elseif (!empty($_POST['website'])) {
    // Honeypot anti-robot : retour silencieux
    $_SESSION['car_ok'] = ['ref' => 'CAND-OK', 'email' => $v['email'], 'job' => $offer['title']];
    $redirectSuccess();
  } elseif (($offerFr['status'] ?? 'published') === 'closed') {
    $err['form'] = $msgErr['closed'];
  } elseif (!Security::rateLimit('career-apply', 6, 900)) {
    $err['form'] = $msgErr['rate'];
  } else {
    if ($v['last_name'] === '' || mb_strlen($v['last_name']) > 100) {
      $err['last_name'] = $msgErr['last_name'];
    }
    if ($v['first_name'] === '' || mb_strlen($v['first_name']) > 100) {
      $err['first_name'] = $msgErr['first_name'];
    }
    if ($v['phone'] === '' || !preg_match('/^[0-9 +().\-]{6,30}$/', $v['phone'])) {
      $err['phone'] = $msgErr['phone'];
    }
    if ($v['email'] === '' || mb_strlen($v['email']) > 254 || !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
      $err['email'] = $msgErr['email'];
    }
    if (empty($_POST['consent'])) {
      $err['consent'] = $msgErr['consent'];
    }

    if (TURNSTILE_SITE !== '') {
      if (!turnstile_verify($post('cf-turnstile-response'))) {
        $err['captcha'] = $msgErr['captcha'];
      }
    } else {
      $ans = trim($post('captcha'));
      if (!isset($_SESSION['car_ca']) || !ctype_digit($ans) || (int)$ans !== (int)$_SESSION['car_ca']) {
        $err['captcha'] = $msgErr['captcha'];
      }
      unset($_SESSION['car_ca']);
    }

    // Validation stricte du CV (PDF / DOC / DOCX)
    $cvCheck = careers_validate_cv($_FILES['cv'] ?? []);
    if (!$cvCheck['ok']) {
      $code = $cvCheck['error'] ?? 'upload';
      $err['cv'] = $msgErr['cv_'.$code] ?? $msgErr['cv_upload'];
    }

    if (!$err) {
      $storedCv = careers_store_cv($cvCheck);
      if ($storedCv === null) {
        $err['cv'] = $msgErr['cv_upload'];
      } else {
        $created = careers_submit_application([
          'civility'         => $v['civility'],
          'last_name'        => $v['last_name'],
          'first_name'       => $v['first_name'],
          'phone'            => $v['phone'],
          'email'            => $v['email'],
          'message'          => $v['message'],
          'cv_original_name' => $cvCheck['orig_name'],
          'cv_stored_name'   => $storedCv,
          'cv_mime'          => $cvCheck['mime'],
          'cv_size'          => $cvCheck['size'],
          'lang_code'        => $curLang,
        ], array_merge($offerFr, ['title' => $offer['title']]));

        if (!$created) {
          @unlink(careers_cv_dir().'/'.$storedCv);
          $err['form'] = $msgErr['save'];
        } else {
          $_SESSION['car_ok'] = [
            'ref'   => $created['reference'],
            'email' => $created['email'],
            'job'   => $offer['title'],
            'name'  => trim(($created['civility'] ? $created['civility'].' ' : '').$created['first_name'].' '.$created['last_name']),
          ];
          if (defined('PVS_NO_EXIT_ON_REDIRECT') && PVS_NO_EXIT_ON_REDIRECT === true) {
            $okData = $_SESSION['car_ok'];
          } else {
            $redirectSuccess();
          }
        }
      }
    }
  }
}

if (isset($_GET['candidature']) && !empty($_SESSION['car_ok']) && is_array($_SESSION['car_ok'])) {
  $okData = $_SESSION['car_ok'];
  unset($_SESSION['car_ok']);
}

// Préparation du défi anti-robot mathématique si Turnstile n'est pas configuré
$capA = 0;
$capB = 0;
if (TURNSTILE_SITE === '' && !$okData) {
  $capA = random_int(2, 8);
  $capB = random_int(1, 7);
  $_SESSION['car_ca'] = $capA + $capB;
}

// Métadonnées SEO & Schema.org JobPosting
$siteUrl       = 'https://primevisionsolutions.fr';
$page          = 'carrieres';
$canonicalPath = '/carrieres/'.$offer['slug'];
$noindex       = ($offerFr['status'] ?? 'published') !== 'published';
$title         = careers_seo_title($offer, $curLang);
$desc          = $offer['summary'] !== '' ? $offer['summary'] : ($offer['title'].' ('.$offer['contract_type'].' · '.$offer['location'].' · '.$offer['work_hours'].')');
$extraCss      = ['/assets/css/careers.css'];
$crumbTrail    = [
  [t('nav.careers', 'Carrières'), $siteUrl.'/carrieres'],
  [$offer['title'], $siteUrl.$canonicalPath],
];

$empTypeMap = [
  'CDI'        => 'FULL_TIME',
  'CDD'        => 'TEMPORARY',
  'Freelance'  => 'CONTRACTOR',
  'Alternance' => 'INTERN',
  'Stage'      => 'INTERN',
];
$schemaEmpType = $empTypeMap[$offerFr['contract_type'] ?? 'CDI'] ?? 'FULL_TIME';
$validThrough  = date('Y-m-d', strtotime(($offer['published_at'] ?: date('Y-m-d')).' +120 days'));
$isRemote      = stripos($offer['remote_policy'], 'télétravail') !== false
              || stripos($offer['remote_policy'], 'remote') !== false
              || stripos($offer['remote_policy'], 'smart') !== false
              || stripos($offer['remote_policy'], 'hybride') !== false;

$plainDesc = trim(strip_tags(
  $offer['description'].' '
  .implode('. ', $offer['missions']).' '
  .implode('. ', $offer['profile_reqs'])
));

$jobSchema = [
  '@type'              => 'JobPosting',
  '@id'                => pvs_canonical_for_lang($siteUrl.$canonicalPath, $curLang).'#jobposting',
  'title'              => $offer['title'],
  'description'        => $plainDesc !== '' ? $plainDesc : $offer['summary'],
  'datePosted'         => $offer['published_at'],
  'validThrough'       => $validThrough.'T23:59:59+01:00',
  'employmentType'     => $schemaEmpType,
  'workHours'          => $offer['work_hours'],
  'hiringOrganization' => [
    '@type'  => 'Organization',
    '@id'    => $siteUrl.'/#organization',
    'name'   => SITE,
    'sameAs' => $siteUrl.'/',
    'logo'   => $siteUrl.'/assets/img/logo-full.png',
  ],
  'jobLocation' => [
    '@type'   => 'Place',
    'address' => [
      '@type'           => 'PostalAddress',
      'streetAddress'   => defined('ADDR_STR') ? ADDR_STR : '25 rue de Ponthieu',
      'addressLocality' => 'Paris',
      'postalCode'      => '75008',
      'addressRegion'   => 'Île-de-France',
      'addressCountry'  => 'FR',
    ],
  ],
  'directApply' => true,
];
if ($offer['reference'] !== '') {
  $jobSchema['identifier'] = [
    '@type' => 'PropertyValue',
    'name'  => SITE,
    'value' => $offer['reference'],
  ];
}
if ($isRemote) {
  $jobSchema['jobLocationType'] = 'TELECOMMUTE';
  $jobSchema['applicantLocationRequirements'] = [
    '@type' => 'Country',
    'name'  => 'France',
  ];
}
$extraSchema = $jobSchema;

// Nettoyage HTML léger de défense en profondeur pour la présentation riche
$safeDescHtml = strip_tags($offer['description'], '<p><br><strong><b><em><i><ul><ol><li><h3><h4>');
// strip_tags conserve les attributs des balises autorisées (ex. <p onmouseover=…>) : on les retire tous,
// aucune de ces balises n'en a besoin pour la mise en forme.
$safeDescHtml = (string)preg_replace('#<(p|br|strong|b|em|i|ul|ol|li|h3|h4)\b[^>]*?(/?)>#i', '<$1$2>', $safeDescHtml);

include TEMPLATES_PATH.'/header.php';
?>

<!-- EN-TÊTE DE L'OFFRE D'EMPLOI -->
<section class="car-job-hero">
  <div class="wrap">
    <nav class="car-crumbs" aria-label="Fil d’Ariane">
      <a href="/"><?= e(t('nav.home', 'Accueil')) ?></a>
      <span aria-hidden="true">/</span>
      <a href="/carrieres"><?= e(t('nav.careers', 'Carrières')) ?></a>
      <span aria-hidden="true">/</span>
      <span><?= e($offer['title']) ?></span>
    </nav>

    <?php if (($offerFr['status'] ?? 'published') !== 'published'): ?>
    <div class="car-draft-banner">
      Aperçu administrateur — Statut actuel : <?= e(strtoupper((string)$offerFr['status'])) ?>
    </div>
    <?php endif; ?>

    <div class="car-card-top">
      <span class="car-badge"><?= e($offer['department']) ?></span>
      <?php if ($offer['reference'] !== ''): ?>
      <span class="car-ref" style="color:#9FB0D4">Réf. <?= e($offer['reference']) ?></span>
      <?php endif; ?>
    </div>

    <h1><?= e($offer['title']) ?></h1>

    <ul class="car-job-specs">
      <li>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-5.4-7-11a7 7 0 1 1 14 0c0 5.6-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
        <span><?= e($offer['location']) ?></span>
      </li>
      <li>
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
        <span><?= e($offer['contract_type']) ?></span>
      </li>
      <li>
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        <span><?= e($offer['work_hours']) ?></span>
      </li>
      <li>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>
        <span><?= e($offer['remote_policy']) ?></span>
      </li>
      <li>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10h12M4 14h9M19 6a7.7 7.7 0 0 0-5.2-2A7.9 7.9 0 0 0 6 12c0 4.4 3.5 8 7.8 8 2 0 3.8-.8 5.2-2"/></svg>
        <span><?= e($offer['salary']) ?></span>
      </li>
      <?php if ($offer['experience'] !== ''): ?>
      <li>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        <span><?= e($offer['experience']) ?></span>
      </li>
      <?php endif; ?>
    </ul>

    <div class="actions">
      <a class="btn" href="#postuler"><?= e(t('car.btn_apply', 'Postuler')) ?> ↓</a>
      <a class="btn alt car-back-btn" href="/carrieres">← <?= e(t('car.back_all', 'Toutes les offres d’emploi')) ?></a>
    </div>
  </div>
</section>

<!-- CONTENU DE L'OFFRE + FORMULAIRE DE CANDIDATURE INTÉGRÉ -->
<section class="band">
  <div class="wrap car-detail-grid">

    <!-- COLONNE GAUCHE : DESCRIPTIF COMPLET -->
    <div class="car-content-box">
      <section class="car-content-sec">
        <h2><?= e(t('car.sec_desc', 'Présentation du poste')) ?></h2>
        <div class="car-prose">
          <?php if ($safeDescHtml !== ''): ?>
            <?= $safeDescHtml ?>
          <?php else: ?>
            <p><?= e($offer['summary']) ?></p>
          <?php endif; ?>
        </div>
      </section>

      <?php if (!empty($offer['missions'])): ?>
      <section class="car-content-sec">
        <h2><?= e(t('car.sec_miss', 'Vos missions principales')) ?></h2>
        <ul class="car-bullet-list">
          <?php foreach ($offer['missions'] as $mItem): ?>
          <li><?= e($mItem) ?></li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php endif; ?>

      <?php if (!empty($offer['profile_reqs'])): ?>
      <section class="car-content-sec">
        <h2><?= e(t('car.sec_prof', 'Profil & compétences recherchés')) ?></h2>
        <ul class="car-bullet-list">
          <?php foreach ($offer['profile_reqs'] as $pItem): ?>
          <li><?= e($pItem) ?></li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php endif; ?>

      <?php if (!empty($offer['benefits'])): ?>
      <section class="car-content-sec">
        <h2><?= e(t('car.sec_ben', 'Cadre de travail & avantages')) ?></h2>
        <ul class="car-bullet-list">
          <?php foreach ($offer['benefits'] as $bItem): ?>
          <li><?= e($bItem) ?></li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php endif; ?>

      <?php if (!empty($offer['skills_list'])): ?>
      <section class="car-content-sec">
        <h2><?= match ($curLang) { 'en' => 'Tech stack & keywords', 'it' => 'Competenze & tecnologie', default => 'Compétences & environnement' } ?></h2>
        <ul class="car-tags">
          <?php foreach ($offer['skills_list'] as $sk): ?>
          <li><?= e($sk) ?></li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php endif; ?>
    </div>

    <!-- COLONNE DROITE : FORMULAIRE DE CANDIDATURE -->
    <aside class="car-apply-panel" id="postuler" aria-labelledby="carFormTitle">
      <?php if ($okData): ?>
        <div class="car-success" role="status" aria-live="polite">
          <div class="car-success-ic" aria-hidden="true">
            <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
          </div>
          <span class="car-success-ref"><?= e((string)($okData['ref'] ?? '')) ?></span>
          <h2 id="carFormTitle"><?= e(t('car.ok_h2', 'Candidature bien envoyée !')) ?></h2>
          <p><?= e(t('car.ok_body')) ?></p>
          <div style="margin-top:1.4rem">
            <a class="btn alt" href="/carrieres">← <?= e(t('car.back_all', 'Toutes les offres d’emploi')) ?></a>
          </div>
        </div>
      <?php else: ?>
        <h2 id="carFormTitle"><?= e(t('car.form_h2', 'Postuler à cette offre')) ?></h2>
        <p class="car-apply-sub"><?= e(t('car.form_sub')) ?></p>

        <!-- Bandeau d'offre détectée automatiquement -->
        <div class="car-detected">
          <div class="car-detected-ic" aria-hidden="true">
            <svg viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
          </div>
          <div>
            <div class="car-detected-lbl"><?= e(t('car.f_detected', 'Poste sélectionné automatiquement')) ?></div>
            <div class="car-detected-title"><?= e($offer['title']) ?></div>
            <div class="car-detected-meta">
              <?= e($offer['contract_type']) ?> · <?= e($offer['location']) ?> · <?= e($offer['work_hours']) ?>
              <?= $offer['reference'] !== '' ? ' · Réf. '.e($offer['reference']) : '' ?>
            </div>
          </div>
        </div>

        <?php if (!empty($err['form'])): ?>
        <div class="notice err" role="alert" style="margin-bottom:1rem"><?= e($err['form']) ?></div>
        <?php endif; ?>

        <form class="car-form" id="carApplyForm" method="post"
              action="/carrieres/<?= e($offer['slug']) ?>#postuler"
              enctype="multipart/form-data" novalidate>
          <input type="hidden" name="csrf" value="<?= e((string)$_SESSION['car_csrf']) ?>">
          <input type="hidden" name="offer_slug" value="<?= e($offer['slug']) ?>">

          <!-- Honeypot anti-spam invisible -->
          <div class="hp" aria-hidden="true">
            <label>Site web <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
          </div>

          <fieldset class="car-civ-fieldset">
            <legend class="car-civ-legend"><?= e(t('car.f_civ', 'Civilité')) ?></legend>
            <label class="car-civ-opt">
              <input type="radio" name="civility" value="Mme" <?= $v['civility'] === 'Mme' ? 'checked' : '' ?>>
              <span><?= match ($curLang) { 'en' => 'Ms.', 'it' => 'Sig.ra', default => 'Mme' } ?></span>
            </label>
            <label class="car-civ-opt">
              <input type="radio" name="civility" value="M." <?= $v['civility'] === 'M.' ? 'checked' : '' ?>>
              <span><?= match ($curLang) { 'en' => 'Mr.', 'it' => 'Sig.', default => 'M.' } ?></span>
            </label>
          </fieldset>

          <div class="car-row-2">
            <label>
              <span><?= e(t('car.f_last', 'Nom')) ?> *</span>
              <input type="text" name="last_name" required maxlength="100" autocomplete="family-name"
                     value="<?= e($v['last_name']) ?>"
                     class="<?= isset($err['last_name']) ? 'invalid' : '' ?>">
              <?php if (isset($err['last_name'])): ?><small class="msg-err"><?= e($err['last_name']) ?></small><?php endif; ?>
            </label>

            <label>
              <span><?= e(t('car.f_first', 'Prénom')) ?> *</span>
              <input type="text" name="first_name" required maxlength="100" autocomplete="given-name"
                     value="<?= e($v['first_name']) ?>"
                     class="<?= isset($err['first_name']) ? 'invalid' : '' ?>">
              <?php if (isset($err['first_name'])): ?><small class="msg-err"><?= e($err['first_name']) ?></small><?php endif; ?>
            </label>
          </div>

          <label>
            <span><?= e(t('car.f_phone', 'Numéro de téléphone')) ?> *</span>
            <input type="tel" name="phone" required maxlength="30" autocomplete="tel"
                   placeholder="+33 6 12 34 56 78"
                   value="<?= e($v['phone']) ?>"
                   class="<?= isset($err['phone']) ? 'invalid' : '' ?>">
            <?php if (isset($err['phone'])): ?><small class="msg-err"><?= e($err['phone']) ?></small><?php endif; ?>
          </label>

          <label>
            <span><?= e(t('car.f_email', 'Adresse e-mail')) ?> *</span>
            <input type="email" name="email" required maxlength="254" autocomplete="email"
                   placeholder="prenom.nom@email.com"
                   value="<?= e($v['email']) ?>"
                   class="<?= isset($err['email']) ? 'invalid' : '' ?>">
            <?php if (isset($err['email'])): ?><small class="msg-err"><?= e($err['email']) ?></small><?php endif; ?>
          </label>

          <div>
            <label for="carCvInput" style="margin-bottom:.35rem">
              <span><?= e(t('car.f_cv', 'Votre CV (PDF, DOC ou DOCX · max 5 Mo)')) ?> *</span>
            </label>
            <div class="car-cv-drop<?= isset($err['cv']) ? ' is-invalid' : '' ?>" id="carCvDrop">
              <input type="file" id="carCvInput" name="cv" required
                     accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
              <div class="car-cv-ic" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
              </div>
              <span class="car-cv-hint"><?= e(t('car.f_cv_drop', 'Glissez votre CV ici ou cliquez pour parcourir vos fichiers')) ?></span>
              <span class="car-cv-sub">PDF, DOC, DOCX — 5 Mo max</span>
              <span class="car-cv-picked" id="carCvPicked" hidden></span>
            </div>
            <small class="msg-err" id="carCvClientErr" <?= isset($err['cv']) ? '' : 'hidden' ?>><?= e($err['cv'] ?? '') ?></small>
          </div>

          <label>
            <span><?= e(t('car.f_msg', 'Message ou lien LinkedIn / Portfolio (facultatif)')) ?></span>
            <textarea name="message" maxlength="2500" rows="3"
                      placeholder="https://www.linkedin.com/in/..."><?= e($v['message']) ?></textarea>
          </label>

          <?php if (TURNSTILE_SITE !== ''): ?>
          <div>
            <div class="cf-turnstile" data-sitekey="<?= e(TURNSTILE_SITE) ?>"></div>
            <?php if (isset($err['captcha'])): ?><small class="msg-err"><?= e($err['captcha']) ?></small><?php endif; ?>
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
          </div>
          <?php else: ?>
          <label class="captcha">
            <span><?= match ($curLang) {
              'en' => "Anti-spam check: how much is {$capA} + {$capB}? *",
              'it' => "Controllo anti-spam: quanto fa {$capA} + {$capB}? *",
              default => "Vérification anti-robot : combien font {$capA} + {$capB} ? *",
            } ?></span>
            <input type="text" name="captcha" inputmode="numeric" pattern="[0-9]*" required autocomplete="off"
                   class="<?= isset($err['captcha']) ? 'invalid' : '' ?>">
            <?php if (isset($err['captcha'])): ?><small class="msg-err"><?= e($err['captcha']) ?></small><?php endif; ?>
          </label>
          <?php endif; ?>

          <div>
            <label class="check">
              <input type="checkbox" name="consent" value="1" <?= !empty($_POST['consent']) ? 'checked' : '' ?> required>
              <span><?= e(t('car.f_consent')) ?> (<a href="/confidentialite"><?= e(t('prv.h1', 'Politique de confidentialité')) ?></a>) *</span>
            </label>
            <?php if (isset($err['consent'])): ?><small class="msg-err"><?= e($err['consent']) ?></small><?php endif; ?>
          </div>

          <button type="submit" class="btn car-submit-btn">
            <span data-submit-label><?= e(t('car.f_submit', 'Envoyer ma candidature')) ?></span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
          </button>
        </form>
      <?php endif; ?>
    </aside>

  </div>
</section>

<script type="application/json" id="pvs-careers-i18n"><?= json_encode([
  'errFormat' => $msgErr['cv_format'],
  'errSize'   => $msgErr['cv_size'],
  'sending'   => match ($curLang) { 'en' => 'Sending application…', 'it' => 'Invio candidatura…', default => 'Envoi de votre candidature…' },
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="/assets/js/careers.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/careers.js') ?>" defer></script>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
