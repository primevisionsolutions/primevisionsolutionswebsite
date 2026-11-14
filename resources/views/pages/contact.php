<?php
// Page « Demander un devis » : formulaire de qualification en 3 étapes (service, projet, coordonnées).
// Fonctionnement conservé : jeton de session, honeypot, Turnstile ou calcul anti-robot, enregistrement MySQL, e-mail.
// Sans JavaScript, les 3 étapes restent affichées ensemble : le formulaire fonctionne comme avant.
// Après envoi : redirection (POST/redirect/GET) vers /contact?envoye=1 pour éviter les doubles envois.

pvs_session_start();
if (empty($_SESSION['t'])) $_SESSION['t'] = bin2hex(random_bytes(16));

// Options de qualification (stockées dans le message : aucune modification du schéma SQL).
$htSfx   = t('ct.s1.ht', 'HT');
$types   = ['new'=>t('ct.qt.new'), 'refonte'=>t('ct.qt.refonte'), 'evol'=>t('ct.qt.evol'), 'nsp'=>t('ct.qt.nsp')];
$budgets = ['s'=>t('ct.qb.lt').' '.euro(1500).' '.$htSfx, 'm'=>euro(1500).' '.t('ct.qb.to').' '.euro(4000).' '.$htSfx, 'l'=>euro(4000).' '.t('ct.qb.to').' '.euro(10000).' '.$htSfx, 'xl'=>t('ct.qb.gt').' '.euro(10000).' '.$htSfx, 'nsp'=>t('ct.qb.nsp')];
$delais  = ['asap'=>t('ct.qd.asap'), 'court'=>t('ct.qd.court'), 'long'=>t('ct.qd.long'), 'flex'=>t('ct.qd.flex')];
$defaults = ['type'=>'nsp', 'budget'=>'nsp', 'delai'=>'flex'];

$post = fn(string $k): string => isset($_POST[$k]) && is_scalar($_POST[$k]) ? (string)$_POST[$k] : '';
$qget = fn(string $k): string => isset($_GET[$k]) && is_scalar($_GET[$k]) ? (string)$_GET[$k] : '';
$one  = fn(string $s): string => trim((string)preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $s));

$v = ['nom'=>'','email'=>'','tel'=>'','entreprise'=>'','service'=>'','message'=>'','site'=>'','offre'=>''] + $defaults;
$g = $qget('service');
if (isset($services[$g]) || $g === 'autre') $v['service'] = $g;
if ($qget('offre') !== '') $v['offre'] = mb_substr(trim(strip_tags($one($qget('offre')))), 0, 60);
if (isset($budgets[$qget('budget')])) $v['budget'] = $qget('budget');
if (isset($delais[$qget('delai')]))   $v['delai']  = $qget('delai');
if ($qget('msg') !== '' && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
  $v['message'] = mb_substr(trim((string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', str_replace("\r\n", "\n", $qget('msg')))), 0, 1500);
}
$err = []; $ok = null;
$go = function (): never { header('Location: '.PVS_BASE.'/contact?envoye=1', true, 303); exit; };

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  foreach (['nom','email','tel','entreprise','service','site','offre'] as $k) $v[$k] = $one($post($k));
  $v['message'] = trim((string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', str_replace("\r\n", "\n", $post('message'))));
  $v['offre'] = mb_substr(trim(strip_tags($v['offre'])), 0, 60);
  foreach (['type'=>$types, 'budget'=>$budgets, 'delai'=>$delais] as $k => $opts) { $x = $post($k); $v[$k] = isset($opts[$x]) ? $x : $defaults[$k]; }
  if ($v['site'] !== '' && !preg_match('#^https?://#i', $v['site'])) $v['site'] = 'https://'.$v['site'];

  if (!hash_equals((string)$_SESSION['t'], $post('t'))) $err['form'] = t('ct.e.session', 'Votre session a expiré. Rechargez la page puis renvoyez le message.');
  elseif (!empty($_POST['website'])) { $_SESSION['ct_ok'] = ['svc'=>'', 'email'=>'', 'mail'=>true]; $go(); } // robot : on ignore silencieusement
  elseif (!Security::rateLimit('contact-form', 6, 600)) $err['form'] = t('ct.e.rate', 'Trop de demandes envoyées récemment. Veuillez patienter quelques minutes avant de réessayer.');
  else {
    if ($v['nom'] === '') $err['nom'] = t('ct.e.nom');
    elseif (mb_strlen($v['nom']) > 190) $err['nom'] = t('ct.e.nom');
    if (mb_strlen($v['email']) > 254 || !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err['email'] = t('ct.e.email');
    if ($v['tel'] !== '' && !preg_match('/^[0-9 +().\-]{6,25}$/', $v['tel'])) $err['tel'] = t('ct.e.tel');
    if (mb_strlen($v['entreprise']) > 190) $err['entreprise'] = '190 max';
    if (!isset($services[$v['service']]) && $v['service'] !== 'autre') $err['service'] = t('ct.e.service');
    if (mb_strlen($v['message']) < 10) $err['message'] = t('ct.e.msg_min');
    elseif (mb_strlen($v['message']) > 3000) $err['message'] = t('ct.e.msg_max');
    if ($v['site'] !== '' && (mb_strlen($v['site']) > 200 || !preg_match('#^https?://[^\s/]+\.[^\s/]{2,}(/\S*)?$#i', $v['site']))) $err['site'] = t('ct.e.site');
    if (empty($_POST['consent'])) $err['consent'] = t('ct.e.consent');
    if (TURNSTILE_SITE !== '') {
      if (!turnstile_verify($post('cf-turnstile-response'))) $err['captcha'] = t('ct.e.captcha');
    } else {
      $ans = trim($post('captcha'));
      if (!isset($_SESSION['ca']) || !ctype_digit($ans) || (int)$ans !== (int)$_SESSION['ca']) $err['captcha'] = t('ct.e.captcha');
      unset($_SESSION['ca']); // défi à usage unique
    }

    if (!$err) {
      $svc = $services[$v['service']][0] ?? 'Autre';
      $qual = [
        'Type de projet : '.$types[$v['type']],
        'Budget indicatif : '.$budgets[$v['budget']],
        'Délai souhaité : '.$delais[$v['delai']],
      ];
      if ($v['site'] !== '')  $qual[] = 'Site actuel : '.$v['site'];
      if ($v['offre'] !== '') $qual[] = 'Offre qui m’intéresse : '.$v['offre'];
      $dbMessage = $v['message']."\n\n---\n".implode("\n", $qual);
      $safeFrom  = Security::cleanEmailHeader(MAIL);
      $safeReply = Security::cleanEmailHeader($v['email']);
      $body = "Nom : {$v['nom']}\nE-mail : {$safeReply}\nTéléphone : {$v['tel']}\nEntreprise : {$v['entreprise']}\nService : $svc\n".implode("\n", $qual)."\n\n".$v['message'];
      $headers = "From: ".$safeFrom."\r\nReply-To: {$safeReply}\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8";
      $subject = mb_encode_mimeheader(Security::cleanEmailHeader("Demande de devis : $svc"), 'UTF-8');
      $dbOn = function_exists('cms_db_enabled') && cms_db_enabled(); $stored = true;
      if ($dbOn) {
        try {
          $db = Database::connection();
          $stmt = $db->prepare('INSERT INTO contact_requests (name,email,phone,company,subject,message,service_code,status,consent_at) VALUES (:name,:email,:phone,:company,:subject,:message,:service,:status,NOW())');
          $stmt->execute(['name'=>$v['nom'],'email'=>$v['email'],'phone'=>$v['tel'] ?: null,'company'=>$v['entreprise'] ?: null,'subject'=>'Demande de devis : '.$svc,'message'=>$dbMessage,'service'=>$v['service'],'status'=>'new']);
        } catch (Throwable $e) { error_log('Contact request DB insert failed: '.$e->getMessage()); $stored = false; }
      }
      if (!$stored) $err['form'] = t('ct.e.db', 'Votre demande n’a pas pu être enregistrée. Réessayez dans quelques instants ou écrivez-nous directement.') . ' (' . MAIL . ')';
      else {
        $mailSent = @mail(MAIL, $subject, $body, $headers);
        if (!$mailSent) error_log('Contact request: mail() failed.');
        if (!$dbOn && !$mailSent) $err['form'] = t('ct.e.db', 'L’envoi a échoué. Écrivez-nous directement.') . ' (' . MAIL . ')';
        else {
          $_SESSION['t'] = bin2hex(random_bytes(16));
          $_SESSION['ct_ok'] = ['svc'=>$svc, 'email'=>$v['email'], 'mail'=>$mailSent];
          $go();
        }
      }
    }
  }
}

// Confirmation affichée une seule fois après la redirection.
if (!empty($_GET['envoye']) && !empty($_SESSION['ct_ok'])) { $ok = $_SESSION['ct_ok']; unset($_SESSION['ct_ok']); }
$sent = $ok !== null;

// Question de calcul (utilisée seulement si Turnstile n'est pas configuré), renouvelée à chaque affichage.
if (!$sent && TURNSTILE_SITE === '') { $qa = random_int(2, 9); $qb = random_int(2, 9); $_SESSION['ca'] = $qa + $qb; }

$page  = 'contact';
$title = t('ct.seo.title');
$desc  = t('ct.seo.desc');
$extraCss = ['/assets/css/contact.css'];
if (!empty($faq)) {
  $extraSchema = [
    '@type'      => 'FAQPage',
    '@id'        => pvs_canonical_for_lang('https://primevisionsolutions.fr/contact', pvs_current_lang()).'#faq',
    'mainEntity' => array_map(
      static fn(array $qa): array => [
        '@type'          => 'Question',
        'name'           => $qa[0],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]],
      ],
      $faq
    ),
  ];
}

// Aides d'affichage
$ico = ['web'=>'globe', 'shop'=>'cart', 'app'=>'bolt', 'mobile'=>'smartphone', 'ai'=>'spark', 'data'=>'database', 'ux'=>'user', 'maint'=>'shield'];
$anchor = ['nom'=>'f-nom', 'email'=>'f-email', 'tel'=>'f-tel', 'entreprise'=>'f-entreprise', 'service'=>'ct-g-service', 'message'=>'f-message', 'site'=>'f-site', 'consent'=>'f-consent', 'captcha'=>TURNSTILE_SITE !== '' ? 'ct-captcha' : 'f-captcha'];
$inv = fn(string $k): string => isset($err[$k]) ? ' class="invalid" aria-invalid="true"' : '';
$em  = fn(string $k): string => '<p class="ct-err" id="e-'.$k.'"'.(isset($err[$k]) ? ' role="alert">'.e($err[$k]) : ' hidden>').'</p>';
$arrow = '<svg class="ct-i" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
$back  = '<svg class="ct-i" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>';
$optLbl = t('ct.opt_lbl');
$chips = function (string $name, string $label, array $opts, string $cur) use ($optLbl): void { ?>
  <div class="ct-field"><span class="ct-lab" id="ct-l-<?= e($name) ?>"><?= e($label) ?> <i class="ct-opt"><?= e($optLbl) ?></i></span>
    <div class="ct-chips" role="radiogroup" aria-labelledby="ct-l-<?= e($name) ?>"><?php foreach ($opts as $val => $txt): ?><label class="ct-chip"><input type="radio" name="<?= e($name) ?>" value="<?= e($val) ?>"<?= $cur === (string)$val ? ' checked' : '' ?>><span><?= e($txt) ?></span></label><?php endforeach; ?></div></div>
<?php };
$socialOn = array_filter($social, fn($s) => $s[1] !== '');
$why = [['tag',t('ct.why.1.t'),t('ct.why.1.d')], ['layers',t('ct.why.2.t'),t('ct.why.2.d')], ['shield',t('ct.why.3.t'),t('ct.why.3.d')]];
$reqNoteRaw = e(t('ct.req_note'));
$reqNoteHtml = str_replace('*', '<span class="ct-star">*</span>', $reqNoteRaw);
$ctI18n = [
  'service'  => t('ct.e.service'),
  'msg_min'  => t('ct.e.msg_min'),
  'msg_max'  => t('ct.e.msg_max'),
  'site'     => t('ct.e.site'),
  'nom'      => t('ct.e.nom'),
  'email'    => t('ct.e.email'),
  'tel'      => t('ct.e.tel'),
  'captcha'  => t('ct.e.captcha'),
  'consent'  => t('ct.e.consent'),
  'names'    => [t('ct.st.1'), t('ct.st.2'), t('ct.st.3')],
  'step_tpl' => t('ct.step_live', 'Étape {i} sur {n} : {name}'),
];

include TEMPLATES_PATH.'/header.php'; ?>

<section class="band dark center ct-hero"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
<div class="wrap" style="position:relative">
  <p class="ct-kicker" data-r><?= e(t('ct.kicker')) ?></p>
  <h1 class="post-h1" data-r style="--i:1"><?= e(t('ct.h1')) ?></h1>
  <p class="lead" data-r style="--i:2"><?= e(t('ct.lead')) ?></p>
  <ul class="ct-badges" data-r style="--i:3"><li><?= icon('check') ?><?= e(t('ct.bdg.1')) ?></li><li><?= icon('shield') ?><?= e(t('ct.bdg.2')) ?></li><li><?= icon('user') ?><?= e(t('ct.bdg.3')) ?></li></ul>
  <?php if (!$sent): ?><div class="actions" data-r style="--i:4"><a class="btn" href="#devis"><?= e(t('nav.cta')) ?></a><a class="btn alt" href="/tarifs"><?= e(t('home.hero.cta2')) ?></a></div><?php endif; ?>
</div></section>

<section class="ct-sec" id="devis"><div class="ct-bg" aria-hidden="true"><span class="ct-aura a1"></span><span class="ct-aura a2"></span></div>
<div class="wrap ct-layout">

  <div class="ct-card" data-r>
  <?php if ($sent): ?>
    <div class="ct-done" id="ct-done" role="status" tabindex="-1">
      <span class="ct-done-ic"><svg viewBox="0 0 52 52" aria-hidden="true" focusable="false"><circle class="ct-done-c" cx="26" cy="26" r="24"/><path class="ct-done-k" d="M15 27l8 8 14-16"/></svg></span>
      <h2><?= e(t('ct.done_h2')) ?></h2>
      <p><?php if ($ok['svc'] !== ''): ?><?= e(t('ct.done_svc')) ?> « <?= e($ok['svc']) ?> ». <?php endif; ?><?= e(t('ct.done_p')) ?></p>
      <?php if ($ok['email'] !== ''): ?><ul class="ct-recap"><li><span><?= e(t('cnt.f_email')) ?></span><b><?= e($ok['email']) ?></b></li></ul><?php endif; ?>
      <div class="actions"><a class="btn" href="/"><?= e(t('e404.home')) ?></a><a class="btn alt" href="/blog"><?= e(t('nav.blog')) ?></a></div>
    </div>
  <?php else: ?>
    <header class="ct-head">
      <div><h2><?= e(t('ct.form_h2')) ?></h2><p><?= $reqNoteHtml ?></p></div>
      <div class="ct-prog" id="ct-prog" aria-hidden="true"><span class="ct-pct" id="ct-pct">0 %</span><span class="ct-track"><span class="ct-fill"></span></span></div>
    </header>

    <ol class="ct-stepper" id="ct-stepper" aria-label="<?= e(t('ct.st_aria')) ?>" data-wiz hidden>
      <li><button type="button" class="ct-sp" data-go="0" aria-current="step"><span class="ct-sp-n">1</span><span class="ct-sp-l"><?= e(t('ct.st.1')) ?></span></button></li>
      <li><button type="button" class="ct-sp" data-go="1"><span class="ct-sp-n">2</span><span class="ct-sp-l"><?= e(t('ct.st.2')) ?></span></button></li>
      <li><button type="button" class="ct-sp" data-go="2"><span class="ct-sp-n">3</span><span class="ct-sp-l"><?= e(t('ct.st.3')) ?></span></button></li>
    </ol>
    <p class="sr" id="ct-live" aria-live="polite"></p>

    <div class="ct-alert" id="ct-sum" role="alert" tabindex="-1"<?= $err ? '' : ' hidden' ?>><p class="ct-alert-t"><?= e(t('ct.err_sum')) ?></p><ul>
      <?php foreach ($err as $k => $m): ?><li><?= isset($anchor[$k]) ? '<a href="#'.e($anchor[$k]).'">'.e($m).'</a>' : e($m) ?></li><?php endforeach; ?></ul></div>

    <form id="ct-form" class="ct-form" method="post" action="/contact" novalidate>
      <input type="hidden" name="t" value="<?= e($_SESSION['t']) ?>">
      <input type="hidden" name="offre" value="<?= e($v['offre']) ?>">
      <?php if ($v['offre'] !== ''): ?><p class="ct-offer"><svg class="ct-i" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12l4 4 10-10"/></svg><?= e(t('ct.offer_sel')) ?> <b><?= e($v['offre']) ?></b></p><?php endif; ?>

      <div class="ct-step" id="ct-s1" data-step="1">
        <h3 class="ct-t" id="ct-t1" tabindex="-1"><span class="ct-n">1</span><?= e(t('ct.s1.h3')) ?> <span class="ct-star">*</span></h3>
        <div class="ct-svcs" id="ct-g-service" role="radiogroup" aria-labelledby="ct-t1" aria-describedby="e-service" aria-required="true" tabindex="-1">
          <?php foreach ($services as $code => $s): $first = $tarifs[$code][1][0] ?? null; ?>
          <label class="ct-svc"><input type="radio" name="service" value="<?= e($code) ?>"<?= $v['service'] === $code ? ' checked' : '' ?>><span class="ct-svc-in"><span class="ct-svc-ic"><?= icon($ico[$code] ?? 'spark') ?></span><span class="ct-svc-n"><?= e($s[0]) ?></span><?php if ($first): ?><span class="ct-svc-p"><?= e(t('ct.s1.from')) ?> <?= euro((int)$first[1]) ?><?= e($tarifs[$code][0]) ?> <?= e($htSfx) ?></span><?php endif; ?></span></label>
          <?php endforeach; ?>
          <label class="ct-svc"><input type="radio" name="service" value="autre"<?= $v['service'] === 'autre' ? ' checked' : '' ?>><span class="ct-svc-in"><span class="ct-svc-ic"><?= icon('message') ?></span><span class="ct-svc-n"><?= e(t('ct.s1.other')) ?></span><span class="ct-svc-p"><?= e(t('ct.s1.advise')) ?></span></span></label>
        </div>
        <?= $em('service') ?>
        <div class="ct-nav" data-wiz hidden>
          <p class="ct-hint"><?= e(t('ct.s1.hint')) ?></p>
          <button type="button" class="btn ct-nx" data-next><span><?= e(t('ct.btn.next')) ?></span><?= $arrow ?></button>
        </div>
      </div>

      <div class="ct-step" id="ct-s2" data-step="2">
        <h3 class="ct-t" id="ct-t2" tabindex="-1"><span class="ct-n">2</span><?= e(t('ct.s2.h3')) ?></h3>
        <div class="ct-field">
          <label for="f-message"><?= e(t('ct.f_msg')) ?> <span class="ct-star">*</span></label>
          <textarea id="f-message" name="message" rows="6" maxlength="3000" required placeholder="<?= e(t('ct.f_msg_ph')) ?>" aria-describedby="e-message"<?= $inv('message') ?>><?= e($v['message']) ?></textarea>
          <div class="ct-meta"><span><?= e(t('ct.f_msg_hint')) ?></span><span id="ct-count"><?= mb_strlen($v['message']) ?> / 3000</span></div>
          <?= $em('message') ?>
        </div>
        <?php $chips('type', t('ct.q.type'), $types, $v['type']); $chips('budget', t('ct.q.budget'), $budgets, $v['budget']); $chips('delai', t('ct.q.delai'), $delais, $v['delai']); ?>
        <div class="ct-field">
          <label for="f-site"><?= e(t('ct.f_site')) ?> <i class="ct-opt"><?= e($optLbl) ?></i></label>
          <input id="f-site" name="site" type="text" inputmode="url" autocomplete="url" placeholder="<?= e(t('ct.f_site_ph', 'https://www.monsite.fr')) ?>" maxlength="200" value="<?= e($v['site']) ?>" aria-describedby="e-site"<?= $inv('site') ?>>
          <?= $em('site') ?>
        </div>
        <div class="ct-nav" data-wiz hidden>
          <button type="button" class="btn alt ct-pv" data-prev><?= $back ?><span><?= e(t('ct.btn.prev')) ?></span></button>
          <button type="button" class="btn ct-nx" data-next><span><?= e(t('ct.btn.next')) ?></span><?= $arrow ?></button>
        </div>
      </div>

      <div class="ct-step" id="ct-s3" data-step="3">
        <h3 class="ct-t" id="ct-t3" tabindex="-1"><span class="ct-n">3</span><?= e(t('ct.s3.h3')) ?></h3>
        <div class="ct-row">
          <div class="ct-field"><label for="f-nom"><?= e(t('cnt.f_name')) ?> <span class="ct-star">*</span></label><input id="f-nom" name="nom" autocomplete="name" maxlength="190" required value="<?= e($v['nom']) ?>" aria-describedby="e-nom"<?= $inv('nom') ?>><?= $em('nom') ?></div>
          <div class="ct-field"><label for="f-email"><?= e(t('cnt.f_email')) ?> <span class="ct-star">*</span></label><input id="f-email" name="email" type="email" autocomplete="email" inputmode="email" maxlength="254" placeholder="<?= e(t('ct.f_email_ph', 'nom@entreprise.fr')) ?>" required value="<?= e($v['email']) ?>" aria-describedby="e-email"<?= $inv('email') ?>><?= $em('email') ?></div>
        </div>
        <div class="ct-row">
          <div class="ct-field"><label for="f-tel"><?= e(t('cnt.f_phone')) ?> <i class="ct-opt"><?= e($optLbl) ?></i></label><input id="f-tel" name="tel" type="tel" autocomplete="tel" maxlength="25" value="<?= e($v['tel']) ?>" aria-describedby="e-tel"<?= $inv('tel') ?>><?= $em('tel') ?></div>
          <div class="ct-field"><label for="f-entreprise"><?= e(t('ct.f_comp')) ?> <i class="ct-opt"><?= e($optLbl) ?></i></label><input id="f-entreprise" name="entreprise" autocomplete="organization" maxlength="190" value="<?= e($v['entreprise']) ?>" aria-describedby="e-entreprise"<?= $inv('entreprise') ?>><?= $em('entreprise') ?></div>
        </div>

        <div class="ct-foot">
          <?php if (TURNSTILE_SITE !== ''): ?>
          <div class="ct-field" id="ct-captcha" tabindex="-1">
            <div class="cf-turnstile" data-sitekey="<?= e(TURNSTILE_SITE) ?>" data-language="<?= e(pvs_current_lang()) ?>" data-theme="auto"></div>
            <noscript><p class="notice err">JavaScript — <?= e(MAIL) ?>.</p></noscript>
            <?= $em('captcha') ?>
          </div>
          <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
          <?php else: ?>
          <div class="ct-field ct-cap"><label for="f-captcha"><?= e(t('ct.cap_lbl')) ?> <span class="ct-star">*</span> <span class="ct-q"><?= e(t('ct.cap_q')) ?> <?= $qa ?> + <?= $qb ?> ?</span></label>
            <input id="f-captcha" name="captcha" inputmode="numeric" pattern="[0-9]*" autocomplete="off" required aria-describedby="e-captcha"<?= $inv('captcha') ?>><?= $em('captcha') ?></div>
          <?php endif; ?>

          <div class="ct-field">
            <label class="ct-consent"><input type="checkbox" id="f-consent" name="consent" value="1" required aria-describedby="e-consent"<?= $inv('consent') ?>><span><?= e(t('ct.consent_1')) ?> (<a href="/confidentialite"><?= e(t('ct.consent_lnk')) ?></a>).</span></label>
            <?= $em('consent') ?>
          </div>

          <div class="ct-actions">
            <button type="button" class="btn alt ct-pv" data-prev data-wiz hidden><?= $back ?><span><?= e(t('ct.btn.prev')) ?></span></button>
            <button class="btn ct-submit" type="submit"><span class="ct-submit-t"><?= e(t('ct.btn.send')) ?></span><span class="ct-submit-l"><?= e(t('ct.btn.sending')) ?></span><?= $arrow ?><span class="ct-spin" aria-hidden="true"></span></button>
            <p class="ct-secure"><svg class="ct-i" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/></svg><?= e(t('ct.secure')) ?></p>
          </div>
        </div>
      </div>

      <div class="hp" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
    </form>
  <?php endif; ?>
  </div>

  <aside class="ct-aside" aria-label="<?= e(t('ct.side.coord')) ?>">
    <?php if (ADDR_STREET !== '' || ADDR_CITY !== '' || MAIL !== '' || PHONE !== '' || $socialOn): ?>
    <div class="ct-box" data-r style="--i:1">
      <h2 class="ct-bt"><?= e(t('ct.side.coord')) ?></h2>
      <address class="ct-addr">
        <?php if (ADDR_STREET !== '' || ADDR_CITY !== ''): ?>
        <a class="ct-line" href="https://www.google.com/maps/search/?api=1&amp;query=<?= urlencode(ADDR_STREET.', '.ADDR_CITY) ?>" target="_blank" rel="noopener noreferrer"><span class="ct-ico" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M12 21s7-6.1 7-11.5A7 7 0 005 9.5C5 14.9 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg></span><span class="ct-txt"><?= e(ADDR_STREET) ?><br><?= e(ADDR_CITY) ?></span></a>
        <?php endif; ?>
        <?php if (MAIL !== ''): ?>
        <a class="ct-line" href="mailto:<?= e(MAIL) ?>"><span class="ct-ico" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg></span><span class="ct-txt"><span class="sr"><?= e(t('cnt.f_email')) ?> : </span><?= e(MAIL) ?></span></a>
        <?php endif; ?>
        <?php if (PHONE !== ''): ?>
        <a class="ct-line" href="tel:<?= e(preg_replace('/[^+\d]/', '', PHONE)) ?>"><span class="ct-ico" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/></svg></span><span class="ct-txt"><span class="sr"><?= e(t('cnt.f_phone')) ?> : </span><?= e(PHONE) ?></span></a>
        <?php endif; ?>
      </address>
      <?php if ($socialOn): ?>
      <ul class="ct-social" aria-label="Social">
        <?php foreach ($socialOn as $sk => [$sl, $su]): ?><li><a class="ct-s ct-s-<?= e($sk) ?>" href="<?= e($su) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($sl) ?>" title="<?= e($sl) ?>"><?= social_icon($sk) ?></a></li><?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="ct-next" data-r style="--i:2">
      <h2 class="ct-bt"><?= e(t('ct.side.next')) ?></h2>
      <ol class="ct-steps">
        <li><h3><?= e(t('ct.nx.1.t')) ?></h3><p><?= e(t('ct.nx.1.d')) ?></p></li>
        <li><h3><?= e(t('ct.nx.2.t')) ?></h3><p><?= e(t('ct.nx.2.d')) ?></p></li>
        <li><h3><?= e(t('ct.nx.3.t')) ?></h3><p><?= e(t('ct.nx.3.d')) ?></p></li>
      </ol>
    </div>

    <p class="ct-priv" data-r style="--i:3"><svg class="ct-i" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/></svg><span><?= e(t('ct.priv_note')) ?> <a href="/confidentialite"><?= e(t('ct.priv_more')) ?></a></span></p>
  </aside>
</div></section>

<section class="band" style="padding-top:0"><div class="wrap">
  <h2 data-r><?= e(t('ct.why.h2')) ?></h2>
  <div class="feats"><?php foreach ($why as $i => [$ic, $t, $d]): ?><div class="feat" data-r style="--i:<?= $i ?>"><div class="ic"><?= icon($ic) ?></div><h3><?= e($t) ?></h3><p><?= e($d) ?></p></div><?php endforeach; ?></div>
</div></section>

<?php if (!empty($faq)): ?>
<section class="band" style="padding-top:0"><div class="wrap"><h2 class="center" data-r><?= e(t('ct.faq.h2')) ?></h2>
  <div class="faq" data-r><?php foreach ($faq as [$q, $a]): ?><details><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details><?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<script<?= Security::nonceAttr() ?>>window.PVS_CT_I18N=<?= json_encode($ctI18n, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP) ?>;</script>
<script src="/assets/js/contact.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/contact.js') ?>" defer></script>
<?php include TEMPLATES_PATH.'/footer.php'; ?>